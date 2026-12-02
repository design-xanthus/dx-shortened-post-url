jQuery(function($){
	/**
		短縮URLコピーボタン
	----------------------------------------------------- **/
	$('#copy-btn').on('click', function() {
		// inputの値を取得
		let text = $('#post-short-url').val();

		// クリップボードに書き込み
		navigator.clipboard.writeText(text).then(function() {
			$('#msg').text('コピーしました！').fadeIn().delay(1500).fadeOut();
		}).catch(function(err) {
			console.error('コピー失敗: ', err);
		});
	});
});