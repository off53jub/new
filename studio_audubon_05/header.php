<!doctype html>
<html lang="ja">

<head>
  <meta charset="utf-8" />
  <meta name="keywords" content="俳優マネジメント, 文化人マネジメント, 舞台公演企画, イベント制作, 渋谷区, スタジオオーデュボン">
  <meta name="description" content="東京都渋谷区に拠点を置くスタジオオーデュボンは、俳優・文化人のマネジメントおよび舞台・イベントの企画制作を手がけています。クリエイター支援や舞台公演、朗読劇まで幅広くプロデュース。">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php wp_title('|', true, 'right'); ?>
    <?php bloginfo('name'); ?>
  </title>

  <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php if ( is_front_page() || is_home() ) : ?>
  <!-- ホームページ用スプラッシュ（ローディング画面） -->
  <div class="audubon-splash" id="audubon-splash" role="presentation" aria-hidden="true">
    <img src="<?php echo get_template_directory_uri(); ?>/images/audubon_top_keyvisual.jpg"
         alt="" class="audubon-splash__image">
  </div>
<?php endif; ?>

  <div id="wrap" class="drawer drawer--right">

    <header>
      <div class="header-inner">
        <div class="header-image">
          <a href="<?php echo esc_url(home_url('/')); ?>"><img
              src="<?php echo get_template_directory_uri(); ?>/images/header_logo.png"></a>
        </div>
        <nav class="global-navi header-navi">
          <div id="global-navi">
            <?php wp_nav_menu( array( 'menu_id' => 'menu-global' ) ); ?>
          </div>
        </nav>
      </div>

      <div id="fixed-inner">
        <nav id="fixed-header">
          <div class="fixed-header-image">
            <a href="<?php echo esc_url(home_url('/')); ?>" rel="home"><img
                src="<?php echo get_template_directory_uri(); ?>/images/header_logo.png"></a>
          </div>
          <nav class="global-navi header-navi">
            <div>
              <?php wp_nav_menu( array( 'menu_id' => 'menu-fixed' ) ); ?>
            </div>
          </nav>
        </nav>
      </div>

      <div id="smart-head">
        <div class="smart-head-image">
          <a href="<?php echo esc_url(home_url('/')); ?>" rel="home"><img
              src="<?php echo get_template_directory_uri(); ?>/images/header_logo.png"></a>
        </div>
        <button type="button" class="drawer-toggle drawer-hamburger">
          <span class="sr-only">toggle navigation</span>
          <span class="drawer-hamburger-icon"></span>
        </button>

        <nav class="drawer-nav">
          <div class="drawer-menu">
            <?php wp_nav_menu( array( 'menu_id' => 'menu-drawer' ) ); ?>
          </div>
        </nav>
      </div>

    </header>