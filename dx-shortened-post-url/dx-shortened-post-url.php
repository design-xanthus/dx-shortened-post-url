<?php
/*
Plugin Name:dX Shortened Post URL
Plugin URI:
Description: ブロックエディタで短縮URLを表示、コピーができるだけのシンプル軽量なプラグイン。
Version: 1.0
Author: design Xanthus
Author URI:
Text Domain: dx-shortened-post-url
Domain Path: /languages/
License: GPLv2 or later
*/

/* 注
file-consultant_exプラグインと併用しない
*/

if ( ! defined( 'ABSPATH' ) ) exit;

/** ============================================================================
 * 事前関数
============================================================================ **/

/**
	スクリプト読み込み
----------------------------------------------------- **/

/* 投稿編集ページスクリプト
----------------------------- */
if ( !function_exists('dx_enqueue_admin_page_script') ) {
	function dx_enqueue_admin_page_script( $hook ) {
	// 投稿類の編集画面・新規追加画面のみに限定
		if ( $hook === 'post.php' || $hook === 'post-new.php' ) {
			wp_enqueue_script('dx_admin_page_scripts', plugins_url('js/admin_page_btn_script.js', __FILE__), array('jquery'),false,true);

		}
	}
	add_action( 'admin_enqueue_scripts', 'dx_enqueue_admin_page_script' );
}

/**
	その他関数
----------------------------------------------------- **/

/* マルチチェックボックス サニタイズ関数
----------------------------- */
// 値を配列で保存
if ( !function_exists('dx_sanitize_multiple_checkbox') ) {
	function dx_sanitize_multiple_checkbox( $values ) {
		$multi_values = !is_array( $values ) ? explode( ',', $values ) : $values;
		return !empty( $multi_values ) ? array_map( 'sanitize_text_field', $multi_values ) : array();
	}
}

//登録カスタムポスト配列
if ( !function_exists('dx_custom_post_array') ) {
	function dx_custom_post_array(){
		$args = array(
						  'public'   => true, // 公開されているもの.
						  '_builtin' => false, // カスタム投稿タイプ.
						);
		$post_types = get_post_types( $args, 'objects', 'and' ); // 投稿タイプ名の配列.
		$post_array = array( 'post' => '投稿' );
		$page_array = array( 'page' => '固定ページ' );
		$cp_array = [];
		foreach ( $post_types as $value) {
			$key = $value->name;
			$cp_array[$key] = $value->label;
		}
		$set_array = array_merge( $post_array, $page_array, $cp_array );//array_mergeで配列を結合
		return $set_array;
	}
}


/** ============================================================================
 * オプションページ（設定子ページ）関連
============================================================================ **/

/**
	プラグイン一覧での設定ページへのリンク
----------------------------------------------------- **/
if ( !function_exists('dx_shortpost_url_setpage_link') ) {
	function dx_shortpost_url_setpage_link( $links ){
		$url = add_query_arg( 'page', 'shortpost-url-plugin-settings', admin_url( 'options-general.php' ) );
		$settings_link = '<a href="' . esc_url( $url ) . '">' . esc_html__( '設定', 'my-plugin' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ),'dx_shortpost_url_setpage_link' );
}

/**
	オプションページをメニューに追加する関数
----------------------------------------------------- **/
if ( !function_exists('dx_shortpost_url_plugin_menu') ) {
	function dx_shortpost_url_plugin_menu() {
		add_options_page(
			'短縮ポストURLの設定',// ページタイトル
			'短縮ポストURL',// メニュータイトル
			'manage_options',// 権限
			'shortpost-url-plugin-settings',// ページスラッグ
			'dx_shortpost_url_settings_page'// コールバック関数
		);
	}
	add_action('admin_menu', 'dx_shortpost_url_plugin_menu');
}

/**
	設定ページのコンテンツを表示する関数
----------------------------------------------------- **/
//tr出力関数
if ( !function_exists('dx_su_table_tr') ) {
	function dx_su_table_tr( $th, $td, $tr_class = false ){
		$set_th = '<th>'.$th.'</th>';
		$set_td = '<td>'.$td.'</td>';
		$set_ckass = ( $tr_class )? ' class="'.$tr_class.'"': null;
		return '<tr'.$set_ckass.'>'.$set_th.$set_td.'</tr>';
	}
}

// 設定ページのコンテンツを表示する関数
if ( !function_exists('dx_shortpost_url_settings_page') ) {
	function dx_shortpost_url_settings_page() {
		wp_enqueue_media();

		//表示の有無td
		$short_op = get_option('short_url_check');
		$url_checkbox = '<label><input id="short_url_check" type="checkbox" name="short_url_check[]" value="1" '.checked( !empty($short_op) && in_array('1', $short_op),true,false ).'> 短縮URLを表示</label>';
		$url_checkbox .= '<p>投稿にて短縮URLを使用するならチェック</p>';

		//表示位置td
		$potision_op = get_option('cf_potision_radio');
		$potision_radio = '<label><input type="radio" name="cf_potision_radio" value="normal" '.checked( $potision_op, 'normal', false ).'> 通常（コンテンツ後）</label>';
		$potision_radio .= '<label><input type="radio" name="cf_potision_radio" value="side" '.checked( $potision_op, 'side', false ).'> サイド</label>';
		$potision_radio .= '<p>短縮URLフィールドの表示位置を選択</p>';

		//投稿タイプtd
		$posttype_checkbox = null;
		$check_list = null;
		$set_array = dx_custom_post_array();
		if ( $set_array ) {
			foreach ( $set_array as $key => $value ) {
				$target_op = get_option('short_url_target_post');
				$check_list .= '<li><label><input type="checkbox" name="short_url_target_post[]" value="'.$key.'" '.checked( !empty($target_op) && in_array($key, $target_op),true,false ).'>'.$value.'</label></li>';
			}
			$posttype_checkbox = '<ul style="list-style: none; padding: 0; margin: 0;">'.$check_list.'</ul>';
		}

		//tableタグ
		$set_table = sprintf('<table class="form-table"><tbody>%1$s %2$s %3$s</tbody></table>',
										dx_su_table_tr( '表示の有無',$url_checkbox ),
										dx_su_table_tr( 'フィールドの表示位置', $potision_radio, 'su_on_field' ),
										dx_su_table_tr( '使用する投稿タイプ', $posttype_checkbox, 'su_on_field' )
									);
		//settings_fieldsを出力バッファリング
		ob_start();
		settings_fields( 'dx_shortpost_url_settings_group' );
		$settings_html = ob_get_clean();
		//formタグ
		$set_form = sprintf('<form method="post" action="options.php">%1$s %2$s %3$s</form>',
									$settings_html,
									$set_table,
									get_submit_button()
								);
		//html出力
		echo sprintf('<div class="wrap">%1$s %2$s</div>',
					'<h2>短縮ポストURLの設定</h2>',
					$set_form
				);
		//オプションページスクリプト
		wp_enqueue_script('dx_shortpost_scripts', plugins_url('js/shortpost_url_op_script.js', __FILE__), array('jquery'),false,true);
	}
	// 設定ページを追加するアクションフック
	add_action('admin_menu', 'dx_shortpost_url_plugin_menu');
}

/**
	設定フィールドを登録する関数
----------------------------------------------------- **/
if ( !function_exists('dx_shortpost_url_register_settings') ) {
	function dx_shortpost_url_register_settings() {
		register_setting('dx_shortpost_url_settings_group', 'short_url_check');
		register_setting('dx_shortpost_url_settings_group', 'cf_potision_radio');
		register_setting('dx_shortpost_url_settings_group', 'short_url_target_post');
	}
	add_action('admin_init', 'dx_shortpost_url_register_settings');
}

/** ============================================================================
 * カスタムフィールド関連
============================================================================ **/

//短縮URL_使用設定取得
if ( !function_exists('dx_is_shortpost_url_switch') ) {
	function dx_is_shortpost_url_switch(){
		$checkbox_values = get_option('short_url_check', array());
		$short_check = ( $checkbox_values )? $checkbox_values[0]: 0;
		return $short_check;
	}
}

/**
	ブロックエディター 短縮URL表示カスタムフィールド
----------------------------------------------------- **/

//メタボックス内の内容を表示するコールバック関数
//wp_get_shortlink() 短縮 URL取得関数
if ( !function_exists('dx_short_url_callback') ) {
	function dx_short_url_callback( $post ) {
		// ノンスの生成
		wp_nonce_field('custom_meta_box_nonce_action', 'custom_meta_box_nonce');
		$cf_input = sprintf('<p class="psu-body">%1$s %2$s</p>',
													'<label for="post-short-url">URL:</label>',
													'<input type="text" id="post-short-url" name="post-short-url" value="'.esc_attr( wp_get_shortlink() ).'" readonly/>'
												);
		$cf_btn = '<p class=" class="psu-btnarea""><button id="copy-btn">短縮URLを取得</button><span id="msg" style="margin-left: 10px; color: green;"></span></p>';

		$cf_html = sprintf('<div id="short-urlarea">%1$s %2$s</div>',
													$cf_input,
													$cf_btn
												);
		$cf_html .= '<style>
									#short-urlarea > * {
										display: inline-block;
										margin: 8px 8px 8px 0;
										vertical-align: middle;
									}
									.psu-body {
										width: 100%;
										max-width: 400px;
									}
									#post-short-url { width: calc( 100% - 3em ); }
									#copy-btn {
										color: #3858e9;
										padding: 8px 8px;
										border: 1px solid;
										border-radius: 4px;
										background: #fff;
									}
									#copy-btn:hover { background: rgba(56,88,233,0.04); }
								</style>';
		echo $cf_html;
	}
}

// カスタムフィールドを追加する関数
if ( !function_exists('dx_short_url_custom_meta_box') ) {
	function dx_short_url_custom_meta_box() {
		$cf_on_check = dx_is_shortpost_url_switch();
		$cf_potision = get_option('cf_potision_radio');
		$set_potision = ( $cf_potision )? $cf_potision: 'side';
		//対象ポスト配列化
		$set_posts = null;
		$set_array = get_option('short_url_target_post');
		if ( $set_array ) {
			foreach ( $set_array as $value ) {
				$set_posts[] = $value;
			}
		}
		if ( 1 == $cf_on_check && isset($set_posts) ) {
			add_meta_box(
				'custom_meta_box',				// メタボックスのID
				'短縮URL',									// メタボックスのタイトル
				'dx_short_url_callback',	// コールバック関数
				$set_posts,								// どの投稿タイプに表示するか
				$set_potision,						// メタボックスの位置
				'default'									// 優先度
			);
		}
	}
	add_action('add_meta_boxes', 'dx_short_url_custom_meta_box');
}

// カスタムフィールドを保存する関数
if ( !function_exists('dx_short_url_save_data') ) {
	function dx_short_url_save_data( $post_id ) {
		// 自動保存を無視
		if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) return;

		// セキュリティチェック（nonceを利用）
		if ( !isset($_POST['custom_meta_box_nonce'] ) || !wp_verify_nonce($_POST['custom_meta_box_nonce'], 'custom_meta_box_nonce_action') ) {
			return;
		}

		// カスタムフィールドの値を保存
		if (isset($_POST['custom_field'])) {
			update_post_meta($post_id, '_custom_field_key', sanitize_text_field($_POST['custom_field']));
		}
	}
	add_action('save_post', 'dx_short_url_save_data');
}

?>
