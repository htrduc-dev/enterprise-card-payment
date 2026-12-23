// JavaScript Document

$(function () {
  	'use strict'
	
	$("#card_partner_id").select2({
		placeholder: 'Tìm đối tác...',
		minimumInputLength: 2,
        ajax: {
            url: '/card/search-partner',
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
    	getInfoCardPartner(selectedData.id);
	});
	
});

function getInfoCardPartner(card_partner_id)
{
	$.ajax({
		url: "/card/info-partner?card_partner_id=" + card_partner_id,
		dataType: "json",
		method: "GET",
	}).done(function( data ) {
		if ( typeof data.customer_code != 'undefined' ) {
			$("#frmAddCard input[name=customer_code]").val(data.customer_code);
			$("#frmAddCard input[name=customer_name]").val(data.name);
			$("#frmAddCard input[name=address]").val(data.address);
		}
		else {
			$("#frmAddCard input[name=customer_code]").val('');
			$("#frmAddCard input[name=customer_name]").val('');
			$("#frmAddCard input[name=address]").val('');
		}
	});
}