<?php

defined('WP_UNINSTALL_PLUGIN') || exit;

function dubeb_free_uninstall(){
	// PRO version uses the same option, keep it if PRO version is installed
	if( ! file_exists( WP_PLUGIN_DIR . '/disable-unused-block-editor-blocks-pro/disable-unused-block-editor-blocks-pro.php' ) ){
		delete_option( 'dubeb_disabled_blocks' );
	}
	delete_option( 'dubeb_notice_dismissed' );
}

if( is_multisite() ){
	foreach( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $dubeb_site_id ){
		switch_to_blog( $dubeb_site_id );
		dubeb_free_uninstall();
		restore_current_blog();
	}
}else{
	dubeb_free_uninstall();
}
