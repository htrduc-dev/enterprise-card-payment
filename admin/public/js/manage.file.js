// JavaScript Document

function ManageFile() {

	this.object_id = 0;
	this.object_table = '';
	
	this.onLoad = function()
	{
		var url = '/manage-file/load?';
		url = url + '?object_id=' + this.object_id;
		url = url + '&object_table=' + this.object_table;
		
		$.ajax({
			type: "GET",
			cache: false,
			url: url
		})
		.done(function( data ) {
			$("div#container-file-list").html(data);	
		});
	}
	
	
	return this;
}

function loadManageFile(object_id, object_table)
{
	var url = '/manage-file/load';
	url = url + '?object_id=' + object_id;
	url = url + '&object_table=' + object_table;

	$.ajax({
		type: "GET",
		cache: false,
		url: url
	})
	.done(function( data ) {
		$("div#container-file-list").html(data);	
	});
}

function loadItemManageFile(data_id)
{
	var url = '/manage-file/load-item';
	url = url + '?data_id=' + data_id;

	$.ajax({
		type: "GET",
		cache: false,
		url: url
	})
	.done(function( data ) {
		$("#container-file-list .media-list").prepend(data);	
	});
}

function deleteManageFile(token_data)
{
	
	Swal.fire({
		title: 'Xác nhận!',
		text: "Bạn muốn thực hiện chức năng này?",			
		showCancelButton: true,
		confirmButtonColor: '#3085d6',
		cancelButtonColor: '#d33',
		confirmButtonText: 'Yes',
		cancelButtonText: "No",
	}).then((result) => {
		if (result.isConfirmed) {			
			
			var url = '/manage-file/delete';
			url = url + '?token_data=' + token_data;
			
			$.ajax({
				type: "GET",
				cache: false,
				url: url
			})
			.done(function( data ) {
				$("div#item-file-" + data).remove();	
			});
			
		}
	});
}

function uploadFile(object_id, object_table)
{
	var file_data = $("#ajx_attached_file").prop("files")[0];
	var csrf_token = $("#fa_csrf_token").val();
	
  	var form_data = new FormData(); 
  	form_data.append("attached_file", file_data);
	form_data.append("object_id", object_id);
	form_data.append("object_table", object_table);
	form_data.append("csrf_token", csrf_token);
	
  	$.ajax({
    	url: "/manage-file/upload",
    	dataType: 'script',
    	cache: false,
    	contentType: false,
    	processData: false,
    	data: form_data, 
    	type: 'POST',
    	success: function( response ) {
			response = $.parseJSON(response);			
      		if ( response.result > 0 ) {
				alert(response.data);
			}
			else if ( response.result == 0 ) {
				loadItemManageFile(response.data);
				document.getElementById('ajx_attached_file').value= null;
				$("#ajx_attached_file").next('.custom-file-label').html('Chọn file upload...');
			}
			
    	}
  	});
}