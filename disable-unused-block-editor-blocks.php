<?php

/*
	Plugin Name:		Disable Unused Block Editor Blocks
	Plugin URI:			https://wp-speedup.eu/shop/wordpress-plugins/pro-plugins/disable-unused-block-editor-blocks-pro/
	Description:		Remove unused or unwanted blocks from Gutenberg block editor
	Requires at least:	5.6
	Requires PHP:		5.6
	Version:			5.8
	Author:				KubiQ
	Author URI:			https://kubiq.sk
	License:			GPL-2.0-or-later
	License URI:		https://www.gnu.org/licenses/gpl-2.0.html
	Text Domain:		disable-unused-block-editor-blocks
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

	private function __construct(){}

	public function init(){
		$this->usage_statuses = array( 'publish', 'private', 'pending', 'future', 'draft' );

		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue' ) );
		add_action( 'admin_menu', array( $this, 'plugin_menu_link' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue' ) );
		
		add_action( 'wp_ajax_dubeb_scan_usage', array( $this, 'scan_usage' ) );
		add_action( 'wp_ajax_dubeb_enable_blocks', array( $this, 'enable_blocks' ) );
		add_action( 'wp_ajax_dubeb_disable_blocks', array( $this, 'disable_blocks' ) );

		add_action( 'wp_ajax_dubeb_notice_dismissed', array( $this, 'dubeb_notice_dismissed' ) );
		add_action( 'admin_notices', array( $this, 'pro_notice' ) );
	}

	function pro_notice(){
		if( get_option( 'dubeb_notice_dismissed', false ) || ! current_user_can('activate_plugins') ) return;
		$screen = get_current_screen();
		if( ! $screen || ! in_array( $screen->id, array( 'plugins', 'plugin-install' ), true ) ) return; ?>
		<div class="dubeb-notice notice notice-success is-dismissible">
			<p><?php
				printf(
					/* translators: %1$s: opening link tag, %2$s: closing link tag */
					esc_html__( 'Thank you for using Disable Unused Block Editor Blocks plugin! Please, %1$scheck out our PRO version%2$s, it might interest you and make you more efficient.', 'disable-unused-block-editor-blocks' ),
					'<a href="https://wp-speedup.eu/shop/wordpress-plugins/pro-plugins/disable-unused-block-editor-blocks-pro/?self-promo" target="_blank">',
					'</a>'
				);
			?></p>
		</div>
		<script>
		jQuery(document).ready(function($){
			$(document).on('click', '.dubeb-notice .notice-dismiss', function(){
				$.post( ajaxurl, { action: 'dubeb_notice_dismissed', _wpnonce: '<?php echo esc_js( wp_create_nonce('dubeb_notice_dismissed') ) ?>' });
			});
		});
		</script><?php
	}

	function dubeb_notice_dismissed(){
		check_ajax_referer('dubeb_notice_dismissed');
		if( current_user_can('activate_plugins') ){
			update_option( 'dubeb_notice_dismissed', 1 );
		}
		wp_die();
	}

	function plugin_menu_link(){
		$this->plugin_admin_page = add_submenu_page(
			'tools.php',
			esc_html__( 'Disable Unused Blocks', 'disable-unused-block-editor-blocks' ),
			esc_html__( 'Disable Unused Blocks', 'disable-unused-block-editor-blocks' ),
			'manage_options',
			basename( __FILE__ ),
			array( $this, 'admin_options_page' )
		);
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'filter_plugin_actions' ), 10, 2 );
	}

	function filter_plugin_actions( $links, $file ){
		array_unshift( $links, '<a href="tools.php?page=' . basename( __FILE__ ) . '">' . esc_html__( 'Manage blocks', 'disable-unused-block-editor-blocks' ) . '</a>' );
		array_unshift( $links, '<a href="https://wp-speedup.eu/shop/wordpress-plugins/pro-plugins/disable-unused-block-editor-blocks-pro/" target="_blank" style="font-weight:bold;color:#f00">' . esc_html__( 'PRO version', 'disable-unused-block-editor-blocks' ) . '</a>' );
		return $links;
	}

	public function admin_options_page(){
		if( get_current_screen()->id != $this->plugin_admin_page ) return; ?>
		<div id="dubeb_wrap" class="wrap">

			<h2><?php esc_html_e( 'Disable Unused Blocks', 'disable-unused-block-editor-blocks' ) ?></h2>

			<div class="notice notice-info">
				<p>
					• <?php esc_html_e( 'see a detailed usage report - where exactly is the block used', 'disable-unused-block-editor-blocks' ) ?><br>
					• <?php esc_html_e( 'enable or disable all blocks in a group with a single click', 'disable-unused-block-editor-blocks' ) ?><br>
					• <?php esc_html_e( 'search by name, title or description', 'disable-unused-block-editor-blocks' ) ?><br>
					• <?php esc_html_e( 'filter blocks by status, usage, category, source, variations and styles', 'disable-unused-block-editor-blocks' ) ?><br>
					• <?php esc_html_e( 'group blocks by category, activation status or usage status', 'disable-unused-block-editor-blocks' ) ?><br>
					• <?php
						$statuses = array();
						foreach( $this->usage_statuses as $status ){
							$statuses[] = '<code>' . esc_html( $status ) . '</code>';
						}
						printf(
							/* translators: %s: list of post statuses */
							esc_html__( 'change post statuses applied for usage status detection - currently it is %s', 'disable-unused-block-editor-blocks' ),
							wp_kses( wp_sprintf( '%l', $statuses ), array( 'code' => array() ) )
						);
					?><br>
					• <?php esc_html_e( 'export and import settings', 'disable-unused-block-editor-blocks' ) ?><br>
					• <?php esc_html_e( 'force disable blocks defined in theme disabled_blocks.json file', 'disable-unused-block-editor-blocks' ) ?><br>
					• <?php esc_html_e( 'manage core/embed variations as separate blocks', 'disable-unused-block-editor-blocks' ) ?><br>
				</p>
				<p>
					<?php
						printf(
							/* translators: %s: GET PRO VERSION button */
							esc_html__( '%s to get all these amazing features!', 'disable-unused-block-editor-blocks' ),
							'<a href="https://wp-speedup.eu/shop/wordpress-plugins/pro-plugins/disable-unused-block-editor-blocks-pro/" target="_blank" class="button">' . esc_html__( 'GET PRO VERSION', 'disable-unused-block-editor-blocks' ) . '</a>&nbsp;&nbsp;'
						);
					?>
				</p>
			</div>

			<div>
				<label id="show_core_blocks_label">
					<div class="switch">
						<input type="checkbox" name="show_core_blocks" value="1" checked>
						<span></span>
					</div>
					<?php esc_html_e( 'show core blocks', 'disable-unused-block-editor-blocks' ) ?>
				</label>
			</div>

			<p class="block-count"><?php esc_html_e( 'Searching for blocks...', 'disable-unused-block-editor-blocks' ) ?></p>

			<div id="your-blocks"></div>

		</div><?php
	}

	public function enqueue(){
		$dubeb_disabled_blocks = $this->get_disabled_blocks();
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

		wp_enqueue_style( 'dubeb-admin', plugins_url( 'css/style.css', __FILE__ ), array(), filemtime( __DIR__ . '/css/style.css' ) );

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
		wp_dequeue_script( 'disable-unused-block-editor-blocks' );

		wp_add_inline_script( 'wp-blocks', 'wp.blocks.unstable__bootstrapServerSideBlockDefinitions(' . wp_json_encode( get_block_editor_server_block_settings() ) . ');' );

		$block_types = WP_Block_Type_Registry::get_instance()->get_all_registered();
		foreach( $block_types as $block_name => $block_type ){
			if( ! empty( $block_type->editor_script ) ){
				wp_enqueue_script( $block_type->editor_script );
			}
		}

		wp_enqueue_script( 'dubeb-admin', plugins_url( 'js/admin.js', __FILE__ ), array( 'jquery', 'wp-blocks', 'wp-element', 'wp-data', 'wp-components', 'wp-block-library' ), filemtime( __DIR__ . '/js/admin.js' ), true );
		wp_localize_script( 'dubeb-admin', 'dubeb_data', array(
			'disabled' => $this->get_disabled_blocks(),
			'nonce' => wp_create_nonce( 'dubeb_nonce_' . get_current_user_id() ),
		));
		wp_localize_script( 'dubeb-admin', 'dubeb_strings', array(
			'in_use' => esc_html__( 'in use', 'disable-unused-block-editor-blocks' ),
			'not_used' => esc_html__( 'not used', 'disable-unused-block-editor-blocks' ),
			'enable_disable_block' => esc_html__( 'enable / disable block', 'disable-unused-block-editor-blocks' ),
			'loading' => esc_html__( 'loading...', 'disable-unused-block-editor-blocks' ),
			'usage' => esc_html__( 'Usage:', 'disable-unused-block-editor-blocks' ),
			'name' => esc_html__( 'Name:', 'disable-unused-block-editor-blocks' ),
			'category' => esc_html__( 'Category:', 'disable-unused-block-editor-blocks' ),
			'blocks_found' => esc_html__( '{0} blocks found', 'disable-unused-block-editor-blocks' ),
			'usage_failed' => esc_html__( 'check failed', 'disable-unused-block-editor-blocks' ),
			'save_failed' => esc_html__( 'Changes could not be saved. Please reload the page and try again.', 'disable-unused-block-editor-blocks' ),
		));
	}

	function get_disabled_blocks(){
		$blocks = get_option( 'dubeb_disabled_blocks', array() );
		return is_array( $blocks ) ? array_values( $blocks ) : array();
	}

	function clean_block_names( $names ){
		$clean = array();
		foreach( (array) $names as $name ){
			// namespace/block, or core/embed;variation from PRO version
			if( is_string( $name ) && preg_match( '~^[a-z0-9_-]+/[a-z0-9_-]+(;[a-z0-9_-]+)?$~i', $name ) ){
				$clean[] = $name;
			}
		}
		return array_values( array_unique( $clean ) );
	}

	function check_permissions(){
		if( ! current_user_can('manage_options') ){
			wp_send_json_error( null, 403 );
		}
	}

	// names of all blocks used in the content, including blocks from referenced theme patterns
	function find_blocks( $content, &$seen_patterns = array() ){
		$found = array();

		if( ! is_string( $content ) || ! preg_match_all( '/<!--\s+wp:((?:[a-z][a-z0-9_-]*\/)?[a-z][a-z0-9_-]*)\s/', $content, $matches ) ){
			return $found;
		}

		foreach( array_unique( $matches[1] ) as $name ){
			$found[ strpos( $name, '/' ) === false ? 'core/' . $name : $name ] = true;
		}

		if( isset( $found['core/pattern'] ) && class_exists('WP_Block_Patterns_Registry') ){
			preg_match_all( '/<!--\s+wp:(?:core\/)?pattern\s[^>]*?"slug":"([^"]+)"/', $content, $matches );
			foreach( $matches[1] as $slug ){
				$slug = str_replace( '\/', '/', $slug );
				if( isset( $seen_patterns[ $slug ] ) ) continue;
				$seen_patterns[ $slug ] = true;
				$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( $slug );
				if( $pattern && isset( $pattern['content'] ) ){
					$found += $this->find_blocks( $pattern['content'], $seen_patterns );
				}
			}
		}

		return $found;
	}

	// templates which exist only as files, customized ones are stored as posts
	function get_file_templates(){
		$templates = array();
		if( function_exists('get_block_templates') && ( current_theme_supports('block-templates') || current_theme_supports('block-template-parts') ) ){
			foreach( array( 'wp_template', 'wp_template_part' ) as $type ){
				foreach( get_block_templates( array(), $type ) as $template ){
					if( empty( $template->wp_id ) ){
						$templates[] = $template;
					}
				}
			}
		}
		return $templates;
	}

	function get_widget_blocks(){
		$widgets = current_theme_supports('widgets') ? get_option( 'widget_block', array() ) : array();
		return is_array( $widgets ) ? array_filter( $widgets, function( $widget ){
			return is_array( $widget ) && isset( $widget['content'] );
		}) : array();
	}

	// scan everything in batches, client continues from "next" until it is 0
	function scan_usage(){
		check_ajax_referer( 'dubeb_nonce_' . get_current_user_id(), 'nonce' );
		$this->check_permissions();
		global $wpdb;

		$after = isset( $_POST['after'] ) ? absint( $_POST['after'] ) : 0;
		$used = array();
		$start = microtime( true );
		$batch = 200;
		$placeholders = implode( ', ', array_fill( 0, count( $this->usage_statuses ), '%s' ) );

		if( ! $after ){
			foreach( $this->get_widget_blocks() as $widget ){
				$used += $this->find_blocks( $widget['content'] );
			}
			foreach( $this->get_file_templates() as $template ){
				$used += $this->find_blocks( $template->content );
			}
		}

		do{
			$posts = $wpdb->get_results( $wpdb->prepare(
				"SELECT ID, post_content FROM {$wpdb->posts} WHERE ID > %d AND post_status IN ( {$placeholders} ) AND post_content LIKE %s ORDER BY ID LIMIT %d",
				array_merge(
					array( $after ),
					$this->usage_statuses,
					array( '%' . $wpdb->esc_like('<!-- wp:') . '%', $batch )
				)
			) );
			if( $wpdb->last_error ){
				wp_send_json_error( null, 500 );
			}
			foreach( $posts as $post ){
				$used += $this->find_blocks( $post->post_content );
				$after = (int) $post->ID;
			}
			$has_more = count( $posts ) === $batch;
		}while( $has_more && microtime( true ) - $start < 5 );

		wp_send_json_success( array(
			'used' => array_keys( $used ),
			'next' => $has_more ? $after : 0,
		) );
	}

	function disable_blocks(){
		check_ajax_referer( 'dubeb_nonce_' . get_current_user_id(), 'nonce' );
		$this->check_permissions();
		$blocks = isset( $_POST['blocks'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['blocks'] ) ) : array();
		update_option( 'dubeb_disabled_blocks', array_values( array_unique( array_merge( $this->get_disabled_blocks(), $this->clean_block_names( $blocks ) ) ) ) );
		wp_send_json_success();
	}

	function enable_blocks(){
		check_ajax_referer( 'dubeb_nonce_' . get_current_user_id(), 'nonce' );
		$this->check_permissions();
		$blocks = isset( $_POST['blocks'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['blocks'] ) ) : array();
		update_option( 'dubeb_disabled_blocks', array_values( array_diff( $this->get_disabled_blocks(), $this->clean_block_names( $blocks ) ) ) );
		wp_send_json_success();
	}
}

add_action( 'plugins_loaded', array( 'Disable_Unused_Block_Editor_Blocks', 'instance' ), 100 );
