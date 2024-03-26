<?php

/*
	Plugin Name:		Disable Unused Block Editor Blocks
	Plugin URI:			https://wp-speedup.eu/shop/wordpress-plugins/pro-plugins/disable-unused-block-editor-blocks-pro/
	Description:		Remove unused or unwanted blocks from Gutenberg block editor
	Requires at least:	5.6
	Requires PHP:		5.6
	Version:			5.6
	Author:				KubiQ
	Author URI:			https://kubiq.sk
	License:			GPL-2.0-or-later
	License URI:		https://www.gnu.org/licenses/gpl-2.0.html
	Text Domain:		dubeb
	Domain Path:		/languages
*/

defined('ABSPATH') || exit;

class Disable_Unused_Block_Editor_Blocks{

	var $plugin_admin_page;
	var $usage_statuses;

	private static $instance = null;

	public static function instance(){
		if( is_null( self::$instance ) ){
			self::$instance = new self();
			self::$instance->init();
		}
		return self::$instance;
	}

	private function __construct(){
		load_plugin_textdomain( 'dubeb', FALSE, basename( __DIR__ ) . '/languages/' );
	}

	public function init(){
		$this->usage_statuses = array( 'publish', 'private', 'pending', 'future', 'draft' );

		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue' ) );
		add_action( 'admin_menu', array( $this, 'plugin_menu_link' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue' ) );
		
		add_action( 'wp_ajax_is_block_used', array( $this, 'is_block_used' ) );
		add_action( 'wp_ajax_enable_blocks', array( $this, 'enable_blocks' ) );
		add_action( 'wp_ajax_disable_blocks', array( $this, 'disable_blocks' ) );

		add_action( 'wp_ajax_dubeb_notice_dismissed', array( $this, 'dubeb_notice_dismissed' ) );
		add_action( 'admin_notices', function(){
			if( ! get_option( 'dubeb_notice_dismissed', false ) ){
				if( function_exists('get_current_screen') && isset( get_current_screen()->id ) && in_array( get_current_screen()->id, array( 'plugins', 'plugin-install' ) ) ){ ?>
					<div class="dubeb-notice notice notice-success is-dismissible">
						<p><?php printf( esc_html__( 'Thank you for using Disable Unused Block Editor Blocks plugin! Please, %scheck out our PRO version%s, it might interest you and make you more efficient.', 'dubeb' ), '<a href="https://wp-speedup.eu/shop/wordpress-plugins/pro-plugins/disable-unused-block-editor-blocks-pro/?self-promo" target="_blank">', '</a>' ) ?></p>
					</div>
					<script>
					jQuery(document).ready(function($){
						$(document).on('click', '.dubeb-notice .notice-dismiss', function(){
							$.post( ajaxurl, { action: 'dubeb_notice_dismissed', _wpnonce: '<?php echo wp_create_nonce('dubeb_notice_dismissed') ?>' });
						});
					});
					</script><?php
				}
			}
		});
	}

	function dubeb_notice_dismissed(){
		if( defined('DOING_AJAX') && DOING_AJAX && check_ajax_referer('dubeb_notice_dismissed') ){
			add_option( 'dubeb_notice_dismissed', 1 );
		}
	}

	function plugin_menu_link(){
		$this->plugin_admin_page = add_submenu_page(
			'tools.php',
			esc_html__( 'Disable Unused Blocks', 'dubeb' ),
			esc_html__( 'Disable Unused Blocks', 'dubeb' ),
			'manage_options',
			basename( __FILE__ ),
			array( $this, 'admin_options_page' )
		);
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'filter_plugin_actions' ), 10, 2 );
	}

	function filter_plugin_actions( $links, $file ){
		array_unshift( $links, '<a href="tools.php?page=' . basename( __FILE__ ) . '">' . esc_html__( 'Manage blocks', 'dubeb' ) . '</a>' );
		array_unshift( $links, '<a href="https://wp-speedup.eu/shop/wordpress-plugins/pro-plugins/disable-unused-block-editor-blocks-pro/" target="_blank" style="font-weight:bold;color:#f00">' . esc_html__( 'PRO version', 'dubeb' ) . '</a>' );
		return $links;
	}

	function implode_but_last( $glue = ', ', $pieces = array(), $last_glue = ' and ' ){
		$last = array_pop( $pieces );
		if( $pieces ){
			return implode( $glue, $pieces ) . $last_glue . $last;
		}
		return $last;
	}

	public function admin_options_page(){
		if( get_current_screen()->id != $this->plugin_admin_page ) return; ?>
		<div id="dubeb_wrap" class="wrap">

			<h2><?php esc_html_e( 'Disable Unused Blocks', 'dubeb' ) ?></h2>

			<div class="notice notice-info">
				<p>
					• <?php esc_html_e( 'see a detailed usage report - where exactly is the block used', 'dubeb' ) ?><br>
					• <?php esc_html_e( 'enable or disable all blocks in a group with a single click', 'dubeb' ) ?><br>
					• <?php esc_html_e( 'search by name, title or description', 'dubeb' ) ?><br>
					• <?php esc_html_e( 'group blocks by category, activation status or usage status', 'dubeb' ) ?><br>
					• <?php printf( esc_html__( 'change post statuses applied for usage status detection - currently it is %s', 'dubeb' ), '<code>' . $this->implode_but_last( '</code>, <code>', $this->usage_statuses, '</code> and <code>' ) . '</code>' ) ?><br>
					• <?php esc_html_e( 'export and import settings', 'dubeb' ) ?><br>
					• <?php esc_html_e( 'force disable blocks defined in theme disabled_blocks.json file', 'dubeb' ) ?><br>
					• <?php esc_html_e( 'manage core/embed variations as separate blocks', 'dubeb' ) ?><br>
				</p>
				<p>
					<?php printf( esc_html__( '%s to get all these amazing features!', 'dubeb' ), '<a href="https://wp-speedup.eu/shop/wordpress-plugins/pro-plugins/disable-unused-block-editor-blocks-pro/" target="_blank" class="button">' . esc_html__( 'GET PRO VERSION', 'dubeb' ) . '</a>&nbsp;&nbsp;' ) ?>
				</p>
			</div>

			<div>
				<label id="show_core_blocks_label">
					<div class="switch">
						<input type="checkbox" name="show_core_blocks" value="1" checked>
						<span></span>
					</div>
					<?php esc_html_e( 'show core blocks', 'dubeb' ) ?>
				</label>
			</div>

			<p class="block-count"><?php esc_html_e( 'Searching for blocks...', 'dubeb' ) ?></p>

			<div id="react_icon" style="display:none"></div>

			<div id="your-blocks"></div>

		</div><?php
	}

	public function enqueue(){
		$dubeb_disabled_blocks = array_values( get_option( 'dubeb_disabled_blocks', array() ) );
		if( count( $dubeb_disabled_blocks ) ){
			$dependencies = array( 'wp-blocks', 'wp-dom-ready' );
			if( is_object( get_current_screen() ) ){
				if( get_current_screen()->id == 'site-editor' ){
					$dependencies[] = 'wp-edit-site';
				}elseif( get_current_screen()->id == 'widgets' ){
					$dependencies[] = 'wp-edit-widgets';
				}else{
					$dependencies[] = 'wp-edit-post';
				}
			}else{
				$dependencies[] = 'wp-edit-post';
			}
			wp_enqueue_script( 'dubeb', plugins_url( 'js/script.js', __FILE__ ), $dependencies, 1, false );
			wp_localize_script( 'dubeb', 'dubeb_blocks', $dubeb_disabled_blocks );
		}
	}

	public function admin_enqueue( $hook ){
		if( get_current_screen()->id != $this->plugin_admin_page ) return;

		wp_enqueue_style( 'dubeb-admin', plugins_url( 'css/style.css', __FILE__ ), array(), 1 );

		$block_categories = array();
		if( function_exists( 'gutenberg_get_block_categories' ) ){
			$block_categories = gutenberg_get_block_categories( get_post() );
		} elseif( function_exists( 'get_block_categories' ) ){
			$block_categories = get_block_categories( get_post() );
		}

		wp_add_inline_script(
			'wp-blocks',
			sprintf( 'wp.blocks.setCategories( %s );', wp_json_encode( $block_categories ) ),
			'after'
		);

		do_action( 'enqueue_block_editor_assets' );
		wp_dequeue_script( 'dubeb' );

		wp_add_inline_script( 'wp-blocks', 'wp.blocks.unstable__bootstrapServerSideBlockDefinitions(' . wp_json_encode( get_block_editor_server_block_settings() ) . ');' );

		$block_types = WP_Block_Type_Registry::get_instance()->get_all_registered();
		foreach( $block_types as $block_name => $block_type ){
			if( ! empty( $block_type->editor_script ) ){
				wp_enqueue_script( $block_type->editor_script );
			}
		}

		wp_enqueue_script( 'dubeb-admin', plugins_url( 'js/admin.js', __FILE__ ), array( 'jquery', 'wp-blocks', 'wp-element', 'wp-data', 'wp-components', 'wp-block-library' ), 1 );
		wp_localize_script( 'dubeb-admin', 'dubeb_data', array(
			'categories' => $block_categories,
			'disabled' => array_values( get_option( 'dubeb_disabled_blocks', array() ) ),
			'nonce' => wp_create_nonce( 'dubeb_nonce_' . get_current_user_id() ),
		));
		wp_localize_script( 'dubeb-admin', 'dubeb_strings', array(
			'in_use' => esc_html__( 'in use', 'dubeb' ),
			'not_used' => esc_html__( 'not used', 'dubeb' ),
			'enable_disable_block' => esc_html__( 'enable / disable block', 'dubeb' ),
			'loading' => esc_html__( 'loading...', 'dubeb' ),
			'usage' => esc_html__( 'Usage:', 'dubeb' ),
			'name' => esc_html__( 'Name:', 'dubeb' ),
			'category' => esc_html__( 'Category:', 'dubeb' ),
		));
	}

	function get_usage_statuses_sql(){
		$statuses = array_map(
			function( $item ){
				return esc_sql( $item );
			},
			$this->usage_statuses
		);
		return "'" . implode( "', '", $statuses ) . "'";
	}

	function is_block_used(){
		if( defined('DOING_AJAX') && DOING_AJAX && isset( $_POST['nonce'] ) && wp_verify_nonce( $_POST['nonce'], 'dubeb_nonce_' . get_current_user_id() ) ){
			global $wpdb;
			$block = sanitize_text_field( $_POST['block'] );
			$block = str_replace( 'core/', '', $block );
			$block = esc_sql( $block );
			$found_in_posts = $wpdb->get_var("SELECT ID FROM {$wpdb->posts} WHERE post_status IN ( {$this->get_usage_statuses_sql()} ) AND post_content LIKE '%<!-- wp:" . $block . "%' LIMIT 1");
			if( ! $found_in_posts && current_theme_supports('widgets') ){
				$found_in_widgets = $wpdb->get_var("SELECT option_id FROM {$wpdb->options} WHERE option_name = 'widget_block' AND option_value LIKE '%<!-- wp:" . $block . "%' LIMIT 1");
				echo $found_in_widgets ? 1 : 0;
				exit;
			}
			echo $found_in_posts ? 1 : 0;
			exit;
		}
		exit;
	}

	function disable_blocks(){
		if( defined('DOING_AJAX') && DOING_AJAX && isset( $_POST['nonce'] ) && wp_verify_nonce( $_POST['nonce'], 'dubeb_nonce_' . get_current_user_id() ) ){
			$blocks = get_option( 'dubeb_disabled_blocks', array() );

			if( ! is_array( $_POST['blocks'] ) ){
				$_POST['blocks'] = array( $_POST['blocks'] );
			}

			foreach( $_POST['blocks'] as $block ){
				$block = sanitize_text_field( $block );
				$block = esc_sql( $block );
				if( ! in_array( $block, $blocks ) ){
					$blocks[] = $block;
				}
			}

			update_option( 'dubeb_disabled_blocks', $blocks );
			echo 1;
			exit;
		}
		exit;
	}

	function enable_blocks(){
		if( defined('DOING_AJAX') && DOING_AJAX && isset( $_POST['nonce'] ) && wp_verify_nonce( $_POST['nonce'], 'dubeb_nonce_' . get_current_user_id() ) ){
			$blocks = get_option( 'dubeb_disabled_blocks', array() );
			
			if( ! is_array( $_POST['blocks'] ) ){
				$_POST['blocks'] = array( $_POST['blocks'] );
			}
			
			foreach( $_POST['blocks'] as $block ){
				$block = sanitize_text_field( $block );
				$block = esc_sql( $block );
				if( in_array( $block, $blocks ) ){
					$blocks = array_diff( $blocks, array( $block ) );
				}
			}

			update_option( 'dubeb_disabled_blocks', $blocks );
			echo 1;
			exit;
		}
		exit;
	}
}

add_action( 'plugins_loaded', function(){
	include_once ABSPATH . 'wp-admin/includes/plugin.php';
	if( is_plugin_active( 'gutenberg/gutenberg.php' ) || version_compare( get_bloginfo('version'), '4.9.9', '>' ) ){
		Disable_Unused_Block_Editor_Blocks::instance();
	}
}, 100 );