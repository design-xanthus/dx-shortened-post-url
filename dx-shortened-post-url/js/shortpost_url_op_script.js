jQuery(function($){
	function checkon_field(){
		const isChecked = $('#short_url_check').prop('checked');
		$('.su_on_field').each(function(){
			if ( true == isChecked ) {
				$('.su_on_field').show();
			} else {
				$('.su_on_field').hide();
			}
			$('#short_url_check').change(function(){
				const isChecked = $('#short_url_check').prop('checked');
				if ( true == isChecked ) {
					$('.su_on_field').show();
				} else {
					$('.su_on_field').hide();
				}
			});
		});
	}
	checkon_field();
});