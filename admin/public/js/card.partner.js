// JavaScript Document

$(function () {
	
  	'use strict'
	
	$("#frmsearch_card_partner_id").select2({
		allowClear: true,
		placeholder: 'Tìm khách hàng...',
		minimumInputLength: 2,
        ajax: {
            url: '/card-partner/frm-search-partner',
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
	
	
	$("#frmupdate_card_partner_parent").select2({
        allowClear: true,
        placeholder: 'Tìm khách hàng...',
        minimumInputLength: 2,
        ajax: {
            url: '/card-partner/filter-data/search-parent-partner',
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
		$.ajax({
			url: "/card-partner/info-partner?card_partner_id=" + selectedData.id,
			dataType: "json",
			method: "GET",
		}).done(function( data ) {
			if ( typeof data.customer_code != 'undefined' ) {
				$("#frmCardPartner input[name=partner_code_type]").val(data.tax_code);
			}
			else {
				$("#frmCardPartner input[name=partner_code_type]").val('');
			}
		});
	});
	
	
});

function showInfoEnterprise(card_partner_id) 
{	
	$.ajax({
        type: 'POST',
        url: '/card-partner/enterprise/view',
		data: {	
			card_partner_id: card_partner_id
		},
        dataType: 'html',
        success: function(response) {
			if ( response == 'error' || response == -1 ){
				Swal.fire({
					icon: 'warning',					
					text: 'Bạn không có quyền cập nhật chức năng này!'
				});
			}
			else{				
				$('#modal-card-partner-info .modal-content').html(response);
				$('#modal-card-partner-info').modal();
			}
        },
        error:function(request, status, error) {
            console.log("ajax call went wrong:" + request.responseText);
        }
    });
}

function showInfoPersonal(card_partner_id) 
{	
	$.ajax({
        type: 'POST',
        url: '/card-partner/persional/view',
		data: {	
			card_partner_id: card_partner_id
		},
        dataType: 'html',
        success: function(response) {
			if ( response == 'error' || response == -1 ){
				Swal.fire({
					icon: 'warning',					
					text: 'Bạn không có quyền cập nhật chức năng này!'
				});
			}
			else{				
				$('#modal-card-partner-info .modal-content').html(response);
				$('#modal-card-partner-info').modal();
			}
        },
        error:function(request, status, error) {
            console.log("ajax call went wrong:" + request.responseText);
        }
    });
}

function showInfoCommon(card_partner_id) 
{	
	$.ajax({
        type: 'POST',
        url: '/card-partner/cpcommon/view',
		data: {	
			card_partner_id: card_partner_id
		},
        dataType: 'html',
        success: function(response) {
			if ( response == 'error' || response == -1 ){
				Swal.fire({
					icon: 'warning',					
					text: 'Bạn không có quyền cập nhật chức năng này!'
				});
			}
			else{				
				$('#modal-card-partner-info .modal-content').html(response);
				$('#modal-card-partner-info').modal();
			}
        },
        error:function(request, status, error) {
            console.log("ajax call went wrong:" + request.responseText);
        }
    });
}

function showInfoHO(card_partner_id) 
{	
	$.ajax({
        type: 'POST',
        url: '/head-office/card-partner/view',
		data: {	
			card_partner_id: card_partner_id
		},
        dataType: 'html',
        success: function(response) {
			if ( response == 'error' || response == -1 ){
				Swal.fire({
					icon: 'warning',					
					text: 'Bạn không có quyền cập nhật chức năng này!'
				});
			}
			else{				
				$('#modal-card-partner-info .modal-content').html(response);
				$('#modal-card-partner-info').modal();
			}
        },
        error:function(request, status, error) {
            console.log("ajax call went wrong:" + request.responseText);
        }
    });
}

function showInfoContract(contract_id) 
{	
	$.ajax({
        type: 'POST',
        url: '/card-partner/contract/view',
		data: {	
			contract_id: contract_id
		},
        dataType: 'html',
        success: function(response) {
			if ( response == 'error' || response == -1 ){
				Swal.fire({
					icon: 'warning',					
					text: 'Bạn không có quyền cập nhật chức năng này!'
				});
			}
			else{				
				$('#modal-cp-contract-info .modal-content').html(response);
				$('#modal-cp-contract-info').modal();
			}
        },
        error:function(request, status, error) {
            console.log("ajax call went wrong:" + request.responseText);
        }
    });
}

function showInfoContractHO(contract_id) 
{	
	$.ajax({
        type: 'POST',
        url: '/head-office/card-partner-contract/view',
		data: {	
			contract_id: contract_id
		},
        dataType: 'html',
        success: function(response) {
			if ( response == 'error' || response == -1 ){
				Swal.fire({
					icon: 'warning',					
					text: 'Bạn không có quyền cập nhật chức năng này!'
				});
			}
			else{				
				$('#modal-cp-contract-info .modal-content').html(response);
				$('#modal-cp-contract-info').modal();
			}
        },
        error:function(request, status, error) {
            console.log("ajax call went wrong:" + request.responseText);
        }
    });
}

function checkPartnerCode(partner_id)
{	
	var partner_type = $('#frmCardPartner select[name="partner_type"]').val();
	var partner_code = $('#frmCardPartner input[name="partner_code_type"]').val();
	
	$.ajax({
        type: 'POST',
        url: '/card-partner/check-partner-code',
		data: {	
			partner_id: partner_id,
			partner_type: partner_type,
			partner_code: partner_code
		},
        dataType: 'json',
        success: function(response) {
			
			if ( response.result != 0 ) {
				$('.error-partner-code-type').html('<li>' + response.message + '</li>');
				$('.error-partner-code-type').show();
			}		
			else {
				$('.error-partner-code-type').hide();
			}
        },
        error:function(request, status, error) {
            console.log("ajax call went wrong:" + request.responseText);
        }
    });
}

function changePartnerType()
{
	var partner_type = $('#frmCardPartner select[name="partner_type"]').val();
	
	if ( partner_type == 4 ) { // Doanh nghiệp phụ thuộc
		$('#container-partner-parent').hide();
		$('#container-partner-dependent').show();
	}
	else {
		$('#container-partner-parent').show();
		$('#container-partner-dependent').hide();
		if ( partner_type == 1 ) { // Khách hàng cá nhân
			$('#frmCardPartner .label-partner-code-type').html('CMND');
			$('#frmCardPartner .label-partner-email').html('Email cá nhân');
		}
		else {
			$('#frmCardPartner .label-partner-code-type').html('Mã số thuế');
			$('#frmCardPartner .label-partner-email').html('Email doanh nghiệp');
		}
	}
	
}