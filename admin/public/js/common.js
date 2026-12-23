// JavaScript Document

$(function () {
	'use strict';
	
	/*
	$('#date_range').change(function() {	
		showFilterDate();
    });
	*/
});

function optionStatementDate(aStatementDate, selected) 
{
	var year_statement = $("#year_statement").val();
	$("select#date_range").html('<option value="">-- Kỳ sao kê --</option>');
	$.each(aStatementDate, function(key, value) {
		let position = value.indexOf(year_statement, 20);		
		if ( position > -1 ) {
			if (key == selected) {
				$("select#date_range").append('<option value="'+ key +'" selected>'+ value +'</option>');
			}
			else {
				$("select#date_range").append('<option value="'+ key +'">'+ value +'</option>');
			}
		}
	});
}

function showFilterDate()
{
	var date_range = $("#date_range").val();
	if (date_range != '') {
		$('#from-date').prop("disabled", true);
		$('#to-date').prop("disabled", true);
	}
	else {
		$('#from-date').prop("disabled", false);
		$('#to-date').prop("disabled", false);
	}
}

function showFilterDateTime()
{
	var date_range = $("#date_range").val();
	if ( date_range != '' ) {
		$('#from-datetime').prop("readonly", true);
		$('#to-datetime').prop("readonly", true);
		
		var text_date_range = $( "#date_range option:selected" ).text();
		text_date_range = $.trim(text_date_range);
		const dtArray = text_date_range.split(" - ");
		var fromDatetime = $.trim(dtArray[0]);
		var toDatetime = $.trim(dtArray[1]);
		
		$('#from-datetime').val(fromDatetime);
		$('#to-datetime').val(toDatetime);
	}
	else {
		$('#from-datetime').prop("readonly", false);
		$('#to-datetime').prop("readonly", false);
	}
}

function onLoadDateTime(date_range_selected)
{
	if ( date_range_selected != '' ) {
		$('#from-datetime').prop("readonly", true);
		$('#to-datetime').prop("readonly", true);
		
		var text_date_range = $( "#date_range option:selected" ).text();
		text_date_range = $.trim(text_date_range);
		const dtArray = text_date_range.split(" - ");
		var fromDatetime = $.trim(dtArray[0]);
		var toDatetime = $.trim(dtArray[1]);
		
		$('#from-datetime').val(fromDatetime);
		$('#to-datetime').val(toDatetime);
	}
	else {
		$('#from-datetime').prop("readonly", false);
		$('#to-datetime').prop("readonly", false);
	}
}