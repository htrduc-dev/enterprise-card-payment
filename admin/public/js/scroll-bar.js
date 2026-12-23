$(function () {
	$('.scrollbar-top').width($('table').width());
    $('.table').width($('.table').width());

    $('.wrapper-scrollbar-top').on('scroll', function (e) {
        $('.table-responsive').scrollLeft($('.wrapper-scrollbar-top').scrollLeft());
    });

    $('.table-responsive').on('scroll', function (e) {
        $('.wrapper-scrollbar-top').scrollLeft($('.table-responsive').scrollLeft());
    });
});
