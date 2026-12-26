/**
 * サイト共通の動き（スクロール時の固定メニュー・スマホメニュー・画像の拡大・出演履歴の並び替え）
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

    // アクターページ: 出演履歴の「古い順 / 新しい順」をまとめて切り替える
    var sortControl = $('.audubon-credit-sort');
    sortControl.prop('hidden', false).on('click', 'button', function (event) {
        var order = this.getAttribute('data-credit-order');
        sortControl.find('button').each(function () {
            this.setAttribute('aria-pressed', this === event.currentTarget ? 'true' : 'false');
        });
        $('[data-credit-list]').each(function () {
            var rows = $(this).children().get().sort(function (a, b) {
                return a.getAttribute('data-' + order) - b.getAttribute('data-' + order);
            });
            $(this).append(rows);
        });
    });
});
