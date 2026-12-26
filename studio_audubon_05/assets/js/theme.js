/**
 * サイト共通の動き（スクロール時の固定メニュー・スマホメニュー・画像の拡大）
 */
jQuery(function ($) {
    var navBox = $('#fixed-header');
    $(window).on('scroll', function () {
        if ($(window).scrollTop() > 300) {
            navBox.fadeIn();
        } else {
            navBox.fadeOut();
        }
    });

    $('.drawer').drawer();

    var luminousTrigger = document.querySelectorAll('.luminous');
    if (luminousTrigger.length) {
        new LuminousGallery(luminousTrigger);
    }
});
