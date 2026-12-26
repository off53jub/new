<?php
/**
 * アクターページの出演履歴を年月順に並び替える。
 *
 * 履歴は自由記述のテキストなので、各行から年月を読み取って並べます。
 *   - 「2025年6月 舞台…」「2005 …」「作品名（1995年 …）」のどの書き方にも対応
 *   - 年のない行は、すぐ上の行と同じ時期として扱う
 *   - 「2004～2015年」「■第一夜 1992年6月7日公演■」のような見出し行は、続く行とまとめて動かす
 *   - 年の書かれた行が少ない一覧は、順番を決められないので入力順のまま
 *
 * 最初に表示する順番は「外観 → カスタマイズ → 出演履歴」で選べます。
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function audubon_credit_default_order() {
    return get_theme_mod( 'audubon_credit_order', 'desc' ) === 'asc' ? 'asc' : 'desc';
}

add_action( 'customize_register', 'audubon_credit_customizer' );
function audubon_credit_customizer( $wp_customize ) {
    $wp_customize->add_section( 'audubon_credits', array( 'title' => '出演履歴' ) );
    $wp_customize->add_setting( 'audubon_credit_order', array(
        'default'           => 'desc',
        'sanitize_callback' => 'audubon_sanitize_credit_order',
    ) );
    $wp_customize->add_control( 'audubon_credit_order', array(
        'label'       => '最初に表示する順番',
        'description' => 'アクターページを開いたときの順番です。見る人はページのボタンで切り替えられます。',
        'section'     => 'audubon_credits',
        'type'        => 'radio',
        'choices'     => array( 'desc' => '新しい順', 'asc' => '古い順' ),
    ) );
}
function audubon_sanitize_credit_order( $value ) {
    return $value === 'asc' ? 'asc' : 'desc';
}

/** 比較用に、タグを除き、全角の数字と空白を半角にそろえる。 */
function audubon_credit_text( $html ) {
    $text = html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' );
    $text = str_replace(
        array( '０', '１', '２', '３', '４', '５', '６', '７', '８', '９', '　', "\xC2\xA0" ),
        array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', ' ', ' ' ),
        $text
    );
    return trim( $text );
}

/** 1行から年月を読み取る。array( 年, 月（なければ0） )。年がなければ null。 */
function audubon_credit_date( $text ) {
    $date = '((?:19|20)\d\d)(?!\d)(?:年\s*(1[0-2]|0?[1-9])月)?';
    if ( preg_match( '/^' . $date . '/u', $text, $m ) ) {
        // 行頭の年
    } elseif ( preg_match_all( '/[（(][^（()）]*?(?<!\d)' . $date . '/u', $text, $all, PREG_SET_ORDER ) ) {
        $m = end( $all ); // カッコの中の年
    } elseif ( ! preg_match( '/(?<!\d)(?=\d{4}年)' . $date . '/u', $text, $m ) ) {
        return null;
    }
    return array( (int) $m[1], isset( $m[2] ) ? (int) $m[2] : 0 );
}

/**
 * 一覧を「まとめて動かす単位」に分ける。並び替えられない一覧は null。
 * 単位: array( 'date' => 年月|null, 'rows' => 行番号の配列, 'range' => 期間の見出しか )
 */
function audubon_credit_units( $rows ) {
    $units = array();
    $open  = ''; // いま続いている見出しの種類: '' | 'range' | 'event'
    foreach ( array_values( $rows ) as $i => $html ) {
        $text = audubon_credit_text( $html );
        $date = audubon_credit_date( $text );
        $last = count( $units ) - 1;

        if ( preg_match( '/^((?:19|20)\d\d)年?\s*[～〜~\-－–—]\s*((?:19|20)\d\d)年?$/u', $text, $m ) ) {
            $units[] = array( 'date' => array( min( (int) $m[1], (int) $m[2] ), 0 ), 'rows' => array( $i ), 'range' => true );
            $open    = 'range';
        } elseif ( preg_match( '/^([■◆●]).+\1$/u', $text ) ) {
            if ( ! $date ) {
                return null; // 年のない見出しで分類された一覧
            }
            $units[] = array( 'date' => $date, 'rows' => array( $i ), 'range' => false );
            $open    = 'event';
        } elseif ( $open === 'event' || ( $open === 'range' && ! $date ) ) {
            $units[ $last ]['rows'][] = $i;
        } else {
            $units[] = array( 'date' => $date, 'rows' => array( $i ), 'range' => false );
            $open    = '';
        }
    }

    $dated = 0;
    foreach ( $units as $unit ) {
        $dated += $unit['date'] ? 1 : 0;
    }
    return ( $dated >= 2 && $dated * 3 >= count( $units ) ) ? $units : null;
}

/** いまの並びの向き。正なら古い順、負なら新しい順。 */
function audubon_credit_direction( $units ) {
    $score = 0;
    $prev  = null;
    foreach ( $units as $unit ) {
        if ( ! $unit['date'] ) {
            continue;
        }
        if ( $prev && $unit['date'][0] !== $prev[0] ) {
            $score += $unit['date'][0] > $prev[0] ? 1 : -1;
        } elseif ( $prev && $unit['date'][1] && $prev[1] && $unit['date'][1] !== $prev[1] ) {
            $score += $unit['date'][1] > $prev[1] ? 1 : -1;
        }
        $prev = $unit['date'];
    }
    return $score;
}

/**
 * 複数の一覧をまとめて並び替える。
 *
 * @param array $lists 一覧の配列。各一覧は行のテキスト（HTML可）の配列。
 * @return array $lists と同じ添字で、array( 'asc' => 行番号の配列, 'desc' => 同 ) または null（並び替え不可）
 */
function audubon_sort_credit_lists( $lists ) {
    $all   = array();
    $total = 0;
    foreach ( $lists as $key => $rows ) {
        $all[ $key ] = audubon_credit_units( $rows );
        $total      += $all[ $key ] ? audubon_credit_direction( $all[ $key ] ) : 0;
    }

    $result = array();
    foreach ( $all as $key => $units ) {
        if ( ! $units ) {
            $result[ $key ] = null;
            continue;
        }
        // 全部同じ年などで向きが分からない一覧は、同じ人のほかの一覧に合わせる
        $score    = audubon_credit_direction( $units );
        $reversed = ( $score !== 0 ? $score : $total ) < 0;

        // 年のない行は前の行（先頭なら次の行）の時期を引き継ぐ。月は全部にあるときだけ使う
        $first     = null;
        $use_month = true;
        foreach ( $units as $unit ) {
            if ( $unit['date'] ) {
                $first     = $first ? $first : $unit['date'];
                $use_month = $use_month && $unit['date'][1] > 0;
            }
        }
        $current = $first;
        foreach ( $units as $i => $unit ) {
            $current             = $unit['date'] ? $unit['date'] : $current;
            $units[ $i ]['key']  = $current[0] * 100 + ( $use_month ? $current[1] : 0 );
            $units[ $i ]['tie']  = $reversed ? -$i : $i;
        }
        usort( $units, 'audubon_compare_credit_units' );

        $asc  = array();
        $desc = array();
        foreach ( $units as $unit ) {
            $flipped = $unit['rows'];
            if ( $unit['range'] ) { // 期間の見出しは先頭のまま、中の行だけ逆にする
                $flipped = array_merge( array( $flipped[0] ), array_reverse( array_slice( $flipped, 1 ) ) );
            }
            $asc  = array_merge( $asc, $reversed ? $flipped : $unit['rows'] );
            $desc = array_merge( $reversed ? $unit['rows'] : $flipped, $desc );
        }
        $result[ $key ] = array( 'asc' => $asc, 'desc' => $desc );
    }
    return $result;
}
function audubon_compare_credit_units( $a, $b ) {
    return $a['key'] !== $b['key'] ? $a['key'] - $b['key'] : $a['tie'] - $b['tie'];
}

/** 並び替えボタン。JSが動かないときは表示しない。 */
function audubon_render_credit_sort_control() {
    $order = audubon_credit_default_order();
    ?>
    <div class="audubon-credit-sort" role="group" aria-label="出演履歴の並び替え" hidden>
        <?php foreach ( array( 'desc' => '新しい順', 'asc' => '古い順' ) as $value => $label ) : ?>
            <button type="button" data-credit-order="<?php echo esc_attr( $value ); ?>" aria-pressed="<?php echo $order === $value ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
        <?php endforeach; ?>
    </div>
    <?php
}

/**
 * ACF「more_details」の出演履歴を出力。single-actor.php から呼び出します。
 */
function audubon_render_actor_history() {
    $titles = array();
    $lists  = array();
    if ( have_rows( 'more_details' ) ) {
        while ( have_rows( 'more_details' ) ) {
            the_row();
            $titles[] = get_sub_field( 'group_title' );
            $rows     = array();
            if ( have_rows( 'group_details' ) ) {
                while ( have_rows( 'group_details' ) ) {
                    the_row();
                    $content = (string) get_sub_field( 'content' );
                    if ( audubon_credit_text( $content ) !== '' || strpos( $content, '<img' ) !== false ) {
                        $rows[] = $content; // 空の行は出さない
                    }
                }
            }
            $lists[] = $rows;
        }
    }

    $sorted  = audubon_sort_credit_lists( $lists );
    $default = audubon_credit_default_order();
    if ( array_filter( $sorted ) ) {
        echo '<div class="col-xl-12 mt-3">';
        audubon_render_credit_sort_control();
        echo '</div>';
    }

    foreach ( $lists as $key => $rows ) :
        $orders = $sorted[ $key ];
        $asc    = $orders ? array_flip( $orders['asc'] ) : array();
        $desc   = $orders ? array_flip( $orders['desc'] ) : array();
        ?>
          <div class="col-xl-12 mt-3 mb-3">
              <h4 class="actor-work-heading mt-3 mb-4"><?php echo $titles[ $key ]; ?></h4>
              <ul class="list-group"<?php echo $orders ? ' data-credit-list' : ''; ?>>
              <?php foreach ( $orders ? $orders[ $default ] : array_keys( $rows ) as $i ) : ?>
                <li class="list-group-item"<?php if ( $orders ) { printf( ' data-asc="%d" data-desc="%d"', $asc[ $i ], $desc[ $i ] ); } ?>><?php echo $rows[ $i ]; ?></li>
              <?php endforeach; ?>
              </ul>
          </div>
        <?php
    endforeach;
}
