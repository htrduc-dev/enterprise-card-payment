// JavaScript Document

$(function () {

    'use strict';

    $("#select_search_card_partner_id").select2({
        allowClear: true,
        placeholder: 'Tìm khách hàng...',
        minimumInputLength: 2,
        ajax: {
            url: '/card-partner/search-select',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                var query = {
                    keyword: params.term
                }
                return query;
            },
            processResults: function (data, params) {
                return {
                    results: $.map(data, function (item) {
                        return {
                            text: item.name,
                            id: item.id
                        }
                    })
                };
            },
            cache: true
        }
    });


    $("#select_search_card_batch_id").select2({
        allowClear: true,
        placeholder: 'Tìm lô thẻ...',
        minimumInputLength: 2,
        ajax: {
            url: '/card/batch/search-select',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                var query = {
                    keyword: params.term
                }
                return query;
            },
            processResults: function (data, params) {
                return {
                    results: $.map(data, function (item) {
                        return {
                            text: item.name,
                            id: item.id
                        }
                    })
                };
            },
            cache: true
        }
    });


    $("#ss_voucher_campaign_id").select2({
        allowClear: true,
        placeholder: 'Tên lô voucher...',
        minimumInputLength: 2,
        ajax: {
            url: '/voucher/campaign/search-select',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                var query = {
                    keyword: params.term
                }
                return query;
            },
            processResults: function (data, params) {
                return {
                    results: $.map(data, function (item) {
                        return {
                            text: item.name,
                            id: item.id
                        }
                    })
                };
            },
            cache: true
        }
    });

    $("#select_search_agency_bra").select2({
        allowClear: true,
        placeholder: 'Nhân viên quản lý...',
        minimumInputLength: 2,
        ajax: {
            url: '/account/filter-data/search-agency-bra',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                var query = {
                    keyword: params.term
                }
                return query;
            },
            processResults: function (data, params) {
                return {
                    results: $.map(data, function (item) {
                        return {
                            text: item.fullname,
                            id: item.id
                        }
                    })
                };
            },
            cache: true
        }
    });
	

    $("#select_search_agency_com").select2({
        allowClear: true,
        placeholder: 'Nhân viên quản lý...',
        minimumInputLength: 2,
        ajax: {
            url: '/account/filter-data/search-agency-com',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                var query = {
                    keyword: params.term
                }
                return query;
            },
            processResults: function (data, params) {
                return {
                    results: $.map(data, function (item) {
                        return {
                            text: item.fullname,
                            id: item.id
                        }
                    })
                };
            },
            cache: true
        }
    });
	

    $("#select_search_function").select2({
        allowClear: true,
        placeholder: 'Chức năng...',
        minimumInputLength: 2,
        ajax: {
            url: '/setting/log-system/search-select',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                var query = {
                    keyword: params.term
                }
                return query;
            },
            processResults: function (data, params) {
                return {
                    results: $.map(data, function (item) {
                        return {
                            text: item.name,
                            id: item.id
                        }
                    })
                };
            },
            cache: true
        }
    });
	
	$("#ss_card_partner_id_v1").select2({
        allowClear: true,
        placeholder: 'Tìm khách hàng...',
        minimumInputLength: 2,
        ajax: {
            url: '/card-partner/filter-data/search-partner-v1',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                var query = {
                    keyword: params.term
                }
                return query;
            },
            processResults: function (data, params) {
                return {
                    results: $.map(data, function (item) {
                        return {
                            text: item.name,
                            id: item.id
                        }
                    })
                };
            },
            cache: true
        }
    }).on('select2:select', function (e) {
		var selectedData = e.params.data;			
		$("#frmSearch input[name='select_partner_name']").val(selectedData.text);
	});
	
	
	

});