<?php
/**
 * テーマの土台（CSS/JSの読み込み・https切り替え・SNSリンク）
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * ファイルの更新日時をバージョン番号にする。
 * ファイルを上げ直すと番号が変わり、訪問者のブラウザも新しいものを読み込みます。
 */
function audubon_asset_version( $path ) {
    $file = get_template_directory() . '/' . $path;
    return file_exists( $file ) ? (string) filemtime( $file ) : null;
}

/**
 * CSS / JS の読み込み。
 * CSSは後から読むものが優先されるため、順番を変えると見た目が変わります。
 */
add_action( 'wp_enqueue_scripts', 'audubon_theme_assets', 5 );
function audubon_theme_assets() {
    $base = get_template_directory_uri() . '/';
    $cdn  = 'https://cdnjs.cloudflare.com/ajax/libs/';

    wp_enqueue_style( 'audubon-fonts',
        'https://fonts.googleapis.com/css2?family=EB+Garamond:wght@400;500&family=Noto+Sans+JP:wght@400;700&display=swap',
        array(), null );
    wp_enqueue_style( 'audubon-style', get_stylesheet_uri(), array(), audubon_asset_version( 'style.css' ) );
    wp_enqueue_style( 'audubon-reset', $base . 'css/reset-min.css', array(), audubon_asset_version( 'css/reset-min.css' ) );
    wp_enqueue_style( 'fontawesome', 'https://use.fontawesome.com/releases/v5.1.0/css/all.css', array(), null );
    wp_enqueue_style( 'bootstrap', $cdn . 'twitter-bootstrap/4.1.3/css/bootstrap.min.css', array(), null );
    wp_enqueue_style( 'luminous', $base . 'css/luminous-basic.min.css', array(), audubon_asset_version( 'css/luminous-basic.min.css' ) );
    wp_enqueue_style( 'drawer', $base . 'css/drawer.min.css', array(), audubon_asset_version( 'css/drawer.min.css' ) );

    // jQuery は WordPress 同梱版。テンプレートや固定ページの $( ... ) もそのまま動くようにする。
    wp_enqueue_script( 'jquery' );
    wp_add_inline_script( 'jquery-core', 'window.$ = window.$ || window.jQuery;' );

    // 以下は本文の後ろで読み込み、表示を待たせない。
    wp_enqueue_script( 'popper', $cdn . 'popper.js/1.14.7/umd/popper.min.js', array(), null, true );
    wp_enqueue_script( 'bootstrap', 'https://stackpath.bootstrapcdn.com/bootstrap/4.3.0/js/bootstrap.min.js',
        array( 'jquery', 'popper' ), null, true );
    wp_enqueue_script( 'luminous', $base . 'js/Luminous.min.js', array(), audubon_asset_version( 'js/Luminous.min.js' ), true );
    wp_enqueue_script( 'iscroll', $base . 'js/iscroll.js', array(), audubon_asset_version( 'js/iscroll.js' ), true );
    wp_enqueue_script( 'drawer', $base . 'js/drawer.min.js', array( 'jquery', 'iscroll' ),
        audubon_asset_version( 'js/drawer.min.js' ), true );
    wp_enqueue_script( 'audubon-theme', $base . 'assets/js/theme.js', array( 'jquery', 'drawer', 'luminous' ),
        audubon_asset_version( 'assets/js/theme.js' ), true );

    // 写真の拡大表示はアクターページだけで使う。
    if ( is_singular( 'actor' ) ) {
        wp_enqueue_style( 'ekko-lightbox', $cdn . 'ekko-lightbox/5.3.0/ekko-lightbox.css', array(), null );
        wp_enqueue_script( 'ekko-lightbox', $cdn . 'ekko-lightbox/5.3.0/ekko-lightbox.js', array( 'jquery', 'bootstrap' ), null, true );
    }
}

/**
 * http:// で開かれたら https:// に切り替える。
 * 本番のドメインだけで動きます（テスト用の環境では何もしません）。
 * 管理画面のサイトURL設定は http:// のままなので、設定値ではなくドメインで判断しています。
 */
add_action( 'template_redirect', 'audubon_force_https', 1 );
function audubon_force_https() {
    $host      = 'studio-audubon.jp';
    $forwarded = isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) ? $_SERVER['HTTP_X_FORWARDED_PROTO'] : '';
    if ( is_ssl() || $forwarded === 'https' || wp_parse_url( get_option( 'home' ), PHP_URL_HOST ) !== $host ) {
        return;
    }
    $method = isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : 'GET';
    if ( $method !== 'GET' && $method !== 'HEAD' ) {
        return; // 送信中のフォームの内容を失わないようにする
    }
    wp_safe_redirect( 'https://' . $host . wp_unslash( $_SERVER['REQUEST_URI'] ), 301 );
    exit;
}

/**
 * フッターのSNSリンク。
 * 管理画面の「外観 → カスタマイズ → SNSリンク」でURLを変更できます。
 * URLが空のものは表示しません。
 */
function audubon_sns_services() {
    return array(
        'instagram' => array( 'label' => 'Instagram', 'icon' => 'fa-instagram', 'default' => '' ),
        'x'         => array( 'label' => 'X（Twitter）', 'icon' => 'fa-twitter', 'default' => 'https://x.com/studio_audubon' ),
        'facebook'  => array( 'label' => 'Facebook', 'icon' => 'fa-facebook-f', 'default' => '' ),
    );
}

add_action( 'customize_register', 'audubon_sns_customizer' );
function audubon_sns_customizer( $wp_customize ) {
    $wp_customize->add_section( 'audubon_sns', array(
        'title'       => 'SNSリンク',
        'description' => 'フッターのアイコンのリンク先です。空欄にすると、そのアイコンは表示されません。',
    ) );
    foreach ( audubon_sns_services() as $key => $sns ) {
        $wp_customize->add_setting( 'audubon_sns_' . $key, array(
            'default'           => $sns['default'],
            'sanitize_callback' => 'esc_url_raw',
        ) );
        $wp_customize->add_control( 'audubon_sns_' . $key, array(
            'label'   => $sns['label'] . ' のURL',
            'section' => 'audubon_sns',
            'type'    => 'url',
        ) );
    }
}

function audubon_render_sns_links() {
    foreach ( audubon_sns_services() as $key => $sns ) {
        $url = get_theme_mod( 'audubon_sns_' . $key, $sns['default'] );
        if ( ! $url ) {
            continue;
        }
        printf( '<a href="%s" target="_blank" rel="noopener noreferrer" aria-label="%s"><i class="fab %s" aria-hidden="true"></i></a>',
            esc_url( $url ), esc_attr( $sns['label'] ), esc_attr( $sns['icon'] ) );
    }
}
