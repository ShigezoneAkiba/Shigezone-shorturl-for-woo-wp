<?php
/**
 * Plugin Name: Shigezone ShortURL for Woo/WP
 * Plugin URI: https://shigezone.com/
 * Description: Safely shortens WooCommerce product and WordPress post/page slugs. WooCommerce products can use SKU-based slugs, with optional SKU auto-fill and built-in old URL redirects.
 * Version: 1.1.0-beta.1
 * Author: Shigezone
 * Author URI: https://shigezone.com/
 * Text Domain: shigezone-shorturl-for-woo-wp
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SZSWP_VERSION', '1.1.0-beta.1' );
define( 'SZSWP_OPTION_KEY', 'szswp_options' );
define( 'SZSWP_REDIRECT_MAP_KEY', 'szswp_redirect_map' );

final class Shigezone_ShortURL_For_Woo_WP {
	private static $instance = null;
	private $last_error = '';

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_admin_actions' ) );
		add_action( 'template_redirect', array( $this, 'maybe_redirect_old_url' ), 1 );

		add_action( 'save_post', array( $this, 'auto_short_slug_on_save_post' ), 99, 3 );
		add_action( 'woocommerce_after_product_object_save', array( $this, 'auto_short_slug_on_wc_product_save' ), 99, 1 );
	}


	public function load_textdomain() {
		load_plugin_textdomain( 'shigezone-shorturl-for-woo-wp', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}

	public static function activate() {
		$defaults = self::default_options();
		$current  = get_option( SZSWP_OPTION_KEY, array() );
		update_option( SZSWP_OPTION_KEY, wp_parse_args( $current, $defaults ), false );
		if ( false === get_option( SZSWP_REDIRECT_MAP_KEY, false ) ) {
			add_option( SZSWP_REDIRECT_MAP_KEY, array(), '', false );
		}
	}

	public static function default_options() {
		return array(
			'prefix'              => 'p',
			'enable_redirects'    => 1,
			'auto_on_save'        => 0,
			'auto_fill_empty_sku' => 1,
			'wp_post_types'       => array( 'post', 'page' ),
		);
	}

	private function get_options() {
		$options = get_option( SZSWP_OPTION_KEY, array() );
		return wp_parse_args( is_array( $options ) ? $options : array(), self::default_options() );
	}

	private function update_options( $new_options ) {
		$options = $this->get_options();
		$options['prefix']              = isset( $new_options['prefix'] ) ? $this->clean_slug_text( $new_options['prefix'] ) : $options['prefix'];
		$options['prefix']              = '' !== $options['prefix'] ? $options['prefix'] : 'p';
		$options['enable_redirects']    = empty( $new_options['enable_redirects'] ) ? 0 : 1;
		$options['auto_on_save']        = empty( $new_options['auto_on_save'] ) ? 0 : 1;
		$options['auto_fill_empty_sku'] = empty( $new_options['auto_fill_empty_sku'] ) ? 0 : 1;

		$post_types = isset( $new_options['wp_post_types'] ) && is_array( $new_options['wp_post_types'] ) ? $new_options['wp_post_types'] : array();
		$post_types = array_values( array_intersect( array_map( 'sanitize_key', $post_types ), array_keys( $this->get_supported_wp_post_types() ) ) );
		$options['wp_post_types'] = $post_types;

		update_option( SZSWP_OPTION_KEY, $options, false );
	}

	public function admin_menu() {
		add_management_page(
			__( 'Shigezone ShortURL', 'shigezone-shorturl-for-woo-wp' ),
			__( 'Shigezone ShortURL', 'shigezone-shorturl-for-woo-wp' ),
			'manage_options',
			'shigezone-shorturl-for-woo-wp',
			array( $this, 'render_admin_page' )
		);
	}

	public function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$options       = $this->get_options();
		$woo_active    = function_exists( 'wc_get_product' );
		$supported_pts = $this->get_supported_wp_post_types();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Shigezone ShortURL for Woo/WP', 'shigezone-shorturl-for-woo-wp' ); ?></h1>

			<div class="notice notice-warning">
				<p><strong><?php echo esc_html__( 'Important:', 'shigezone-shorturl-for-woo-wp' ); ?></strong> <?php echo esc_html__( 'This plugin changes slugs, which changes URLs. Run a backup first. Start with Dry Run. No existing URLs are changed automatically just by activating this plugin.', 'shigezone-shorturl-for-woo-wp' ); ?></p>
			</div>

			<?php if ( isset( $_GET['szswp_message'] ) ) : ?>
				<div class="notice notice-success"><p><?php echo esc_html( wp_unslash( $_GET['szswp_message'] ) ); ?></p></div>
			<?php endif; ?>

			<h2><?php echo esc_html__( 'Settings', 'shigezone-shorturl-for-woo-wp' ); ?></h2>
			<form method="post">
				<?php wp_nonce_field( 'szswp_save_settings' ); ?>
				<input type="hidden" name="szswp_action" value="save_settings" />
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="szswp_prefix"><?php echo esc_html__( 'Fallback prefix', 'shigezone-shorturl-for-woo-wp' ); ?></label></th>
						<td>
							<input type="text" id="szswp_prefix" name="prefix" value="<?php echo esc_attr( $options['prefix'] ); ?>" class="regular-text" />
							<p class="description"><?php echo esc_html__( 'Used when SKU is empty or for normal WordPress posts/pages. Example: p12345.', 'shigezone-shorturl-for-woo-wp' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Safety options', 'shigezone-shorturl-for-woo-wp' ); ?></th>
						<td>
							<label><input type="checkbox" name="enable_redirects" value="1" <?php checked( $options['enable_redirects'], 1 ); ?> /> <?php echo esc_html__( 'Enable built-in 301 redirects from old URLs changed by this plugin', 'shigezone-shorturl-for-woo-wp' ); ?></label><br />
							<label><input type="checkbox" name="auto_on_save" value="1" <?php checked( $options['auto_on_save'], 1 ); ?> /> <?php echo esc_html__( 'Automatically shorten slugs when posts/products are saved', 'shigezone-shorturl-for-woo-wp' ); ?></label><br />
							<label><input type="checkbox" name="auto_fill_empty_sku" value="1" <?php checked( $options['auto_fill_empty_sku'], 1 ); ?> /> <?php echo esc_html__( 'WooCommerce: auto-fill empty product SKU with fallback prefix + product ID', 'shigezone-shorturl-for-woo-wp' ); ?></label>
							<p class="description"><?php echo esc_html__( 'For minimum risk, automatic slug changes are OFF by default. Bulk operations below only run when you click a button.', 'shigezone-shorturl-for-woo-wp' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'WordPress post types', 'shigezone-shorturl-for-woo-wp' ); ?></th>
						<td>
							<?php foreach ( $supported_pts as $pt => $label ) : ?>
								<label style="display:block;"><input type="checkbox" name="wp_post_types[]" value="<?php echo esc_attr( $pt ); ?>" <?php checked( in_array( $pt, $options['wp_post_types'], true ) ); ?> /> <?php echo esc_html( $label . ' (' . $pt . ')' ); ?></label>
							<?php endforeach; ?>
							<p class="description"><?php echo esc_html__( 'WooCommerce products are handled separately with SKU-based slugs.', 'shigezone-shorturl-for-woo-wp' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save Settings', 'shigezone-shorturl-for-woo-wp' ) ); ?>
			</form>

			<hr />
			<h2><?php echo esc_html__( 'Dry Run / Preview', 'shigezone-shorturl-for-woo-wp' ); ?></h2>
			<p><?php echo esc_html__( 'Preview shows what would change without changing anything.', 'shigezone-shorturl-for-woo-wp' ); ?></p>
			<form method="post" style="display:inline-block;margin-right:12px;">
				<?php wp_nonce_field( 'szswp_dry_run' ); ?>
				<input type="hidden" name="szswp_action" value="dry_run" />
				<?php submit_button( __( 'Dry Run: Preview Changes', 'shigezone-shorturl-for-woo-wp' ), 'secondary', 'submit', false ); ?>
			</form>

			<hr />
			<h2><?php echo esc_html__( 'Bulk Operations', 'shigezone-shorturl-for-woo-wp' ); ?></h2>
			<p><?php echo esc_html__( 'These operations modify existing slugs. Built-in redirect records are created before each slug is changed.', 'shigezone-shorturl-for-woo-wp' ); ?></p>
			<form method="post" style="display:inline-block;margin-right:12px;">
				<?php wp_nonce_field( 'szswp_apply_woo' ); ?>
				<input type="hidden" name="szswp_action" value="apply_woo" />
				<?php submit_button( __( 'Apply to WooCommerce Products', 'shigezone-shorturl-for-woo-wp' ), 'primary', 'submit', false, $woo_active ? array() : array( 'disabled' => 'disabled' ) ); ?>
			</form>
			<form method="post" style="display:inline-block;margin-right:12px;">
				<?php wp_nonce_field( 'szswp_apply_wp' ); ?>
				<input type="hidden" name="szswp_action" value="apply_wp" />
				<?php submit_button( __( 'Apply to WordPress Posts/Pages', 'shigezone-shorturl-for-woo-wp' ), 'primary', 'submit', false ); ?>
			</form>
			<?php if ( ! $woo_active ) : ?>
				<p class="description"><?php echo esc_html__( 'WooCommerce is not active, so WooCommerce product operations are disabled. WordPress post/page shortening can still be used.', 'shigezone-shorturl-for-woo-wp' ); ?></p>
			<?php endif; ?>

			<hr />
			<h2><?php echo esc_html__( 'Redirects and Risk Control', 'shigezone-shorturl-for-woo-wp' ); ?></h2>
			<p><?php echo esc_html__( 'When this plugin changes a slug, it stores the old path and redirects it to the current permalink with HTTP 301. This only covers URLs changed by this plugin while redirect tracking is enabled.', 'shigezone-shorturl-for-woo-wp' ); ?></p>
			<p><?php echo esc_html__( 'For more advanced redirect management, use a dedicated free plugin such as Redirection and export/import important old-to-new URL pairs manually.', 'shigezone-shorturl-for-woo-wp' ); ?></p>
		</div>
		<?php
	}

	public function handle_admin_actions() {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) || empty( $_POST['szswp_action'] ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['szswp_action'] ) );

		if ( 'save_settings' === $action ) {
			check_admin_referer( 'szswp_save_settings' );
			$this->update_options( $_POST );
			$this->redirect_admin( __( 'Settings saved.', 'shigezone-shorturl-for-woo-wp' ) );
		}

		if ( 'dry_run' === $action ) {
			check_admin_referer( 'szswp_dry_run' );
			$this->render_report_and_exit( $this->collect_changes_preview() );
		}

		if ( 'apply_woo' === $action ) {
			check_admin_referer( 'szswp_apply_woo' );
			$this->render_report_and_exit( $this->bulk_apply( 'woo' ) );
		}

		if ( 'apply_wp' === $action ) {
			check_admin_referer( 'szswp_apply_wp' );
			$this->render_report_and_exit( $this->bulk_apply( 'wp' ) );
		}
	}

	private function redirect_admin( $message ) {
		wp_safe_redirect( add_query_arg( array( 'page' => 'shigezone-shorturl-for-woo-wp', 'szswp_message' => rawurlencode( $message ) ), admin_url( 'tools.php' ) ) );
		exit;
	}

	private function render_report_and_exit( $report ) {
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Shigezone ShortURL Report', 'shigezone-shorturl-for-woo-wp' ); ?></h1>
			<p><a class="button" href="<?php echo esc_url( add_query_arg( array( 'page' => 'shigezone-shorturl-for-woo-wp' ), admin_url( 'tools.php' ) ) ); ?>"><?php echo esc_html__( 'Back to settings', 'shigezone-shorturl-for-woo-wp' ); ?></a></p>
			<p><?php echo esc_html( sprintf( __( 'Checked: %d / Would change or changed: %d / Errors: %d', 'shigezone-shorturl-for-woo-wp' ), $report['checked'], $report['changed'], $report['errors'] ) ); ?></p>
			<?php if ( ! empty( $report['rows'] ) ) : ?>
				<table class="widefat striped">
					<thead><tr><th><?php echo esc_html__( 'ID', 'shigezone-shorturl-for-woo-wp' ); ?></th><th><?php echo esc_html__( 'Type', 'shigezone-shorturl-for-woo-wp' ); ?></th><th><?php echo esc_html__( 'Title', 'shigezone-shorturl-for-woo-wp' ); ?></th><th><?php echo esc_html__( 'Old slug', 'shigezone-shorturl-for-woo-wp' ); ?></th><th><?php echo esc_html__( 'New slug', 'shigezone-shorturl-for-woo-wp' ); ?></th><th><?php echo esc_html__( 'Status', 'shigezone-shorturl-for-woo-wp' ); ?></th><th><?php echo esc_html__( 'Old URL', 'shigezone-shorturl-for-woo-wp' ); ?></th><th><?php echo esc_html__( 'New URL', 'shigezone-shorturl-for-woo-wp' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $report['rows'] as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row['id'] ); ?></td>
							<td><?php echo esc_html( $row['type'] ); ?></td>
							<td><?php echo esc_html( $row['title'] ); ?></td>
							<td><?php echo esc_html( $row['old_slug'] ); ?></td>
							<td><?php echo esc_html( $row['new_slug'] ); ?></td>
							<td><?php echo esc_html( $row['status'] ); ?></td>
							<td><?php echo esc_html( $row['old_url'] ); ?></td>
							<td><?php echo esc_html( $row['new_url'] ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
		exit;
	}

	private function get_supported_wp_post_types() {
		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		unset( $post_types['attachment'], $post_types['product'], $post_types['product_variation'] );
		$out = array();
		foreach ( $post_types as $pt => $obj ) {
			$out[ $pt ] = $obj->labels->singular_name;
		}
		return $out;
	}

	private function get_ids_for_scope( $scope ) {
		$options = $this->get_options();
		if ( 'woo' === $scope ) {
			if ( ! function_exists( 'wc_get_product' ) ) {
				return array();
			}
			$post_types = array( 'product' );
		} else {
			$post_types = ! empty( $options['wp_post_types'] ) ? $options['wp_post_types'] : array();
		}

		if ( empty( $post_types ) ) {
			return array();
		}

		return get_posts( array(
			'post_type'      => $post_types,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
		) );
	}

	private function collect_changes_preview() {
		$report = array( 'checked' => 0, 'changed' => 0, 'errors' => 0, 'rows' => array() );
		foreach ( array( 'woo', 'wp' ) as $scope ) {
			foreach ( $this->get_ids_for_scope( $scope ) as $post_id ) {
				$report['checked']++;
				$row = $this->build_row( $post_id, true );
				if ( $row && $row['old_slug'] !== $row['new_slug'] ) {
					$report['changed']++;
					if ( count( $report['rows'] ) < 200 ) {
						$report['rows'][] = $row;
					}
				}
			}
		}
		return $report;
	}

	private function bulk_apply( $scope ) {
		$report = array( 'checked' => 0, 'changed' => 0, 'errors' => 0, 'rows' => array() );
		foreach ( $this->get_ids_for_scope( $scope ) as $post_id ) {
			$report['checked']++;
			$result = $this->shorten_one( $post_id, false );
			if ( $result['changed'] ) {
				$report['changed']++;
			}
			if ( $result['error'] ) {
				$report['errors']++;
			}
			if ( count( $report['rows'] ) < 200 && ( $result['changed'] || $result['error'] ) ) {
				$report['rows'][] = $result['row'];
			}
		}
		flush_rewrite_rules();
		return $report;
	}

	private function build_row( $post_id, $dry_run ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return null;
		}
		$old_url = get_permalink( $post_id );
		$new_slug = $this->target_slug_for_post( $post_id );
		$new_url = $this->replace_last_path_segment( $old_url, $new_slug );
		return array(
			'id'       => $post_id,
			'type'     => $post->post_type,
			'title'    => get_the_title( $post_id ),
			'old_slug' => $post->post_name,
			'new_slug' => $new_slug,
			'status'   => $dry_run ? __( 'Preview only', 'shigezone-shorturl-for-woo-wp' ) : '',
			'old_url'  => $old_url,
			'new_url'  => $new_url,
		);
	}

	private function shorten_one( $post_id, $from_auto_save = false ) {
		$row = $this->build_row( $post_id, false );
		if ( ! $row ) {
			return array( 'changed' => false, 'error' => true, 'row' => array() );
		}

		if ( $row['old_slug'] === $row['new_slug'] ) {
			$row['status'] = __( 'Already short', 'shigezone-shorturl-for-woo-wp' );
			return array( 'changed' => false, 'error' => false, 'row' => $row );
		}

		$this->store_redirect_for_post( $post_id, $row['old_url'] );
		update_post_meta( $post_id, '_szswp_old_slug', $row['old_slug'] );

		remove_action( 'save_post', array( $this, 'auto_short_slug_on_save_post' ), 99 );
		$result = wp_update_post( array( 'ID' => $post_id, 'post_name' => $row['new_slug'] ), true );
		add_action( 'save_post', array( $this, 'auto_short_slug_on_save_post' ), 99, 3 );

		if ( is_wp_error( $result ) ) {
			$row['status'] = $result->get_error_message();
			return array( 'changed' => false, 'error' => true, 'row' => $row );
		}

		clean_post_cache( $post_id );
		if ( 'product' === get_post_type( $post_id ) && function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients( $post_id );
		}

		$row['status']  = $from_auto_save ? __( 'Auto changed', 'shigezone-shorturl-for-woo-wp' ) : __( 'Changed', 'shigezone-shorturl-for-woo-wp' );
		$row['new_url'] = get_permalink( $post_id );
		return array( 'changed' => true, 'error' => false, 'row' => $row );
	}

	public function auto_short_slug_on_save_post( $post_id, $post, $update ) {
		$options = $this->get_options();
		if ( empty( $options['auto_on_save'] ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! $post ) {
			return;
		}
		if ( 'product' === $post->post_type || 'product_variation' === $post->post_type ) {
			return;
		}
		if ( in_array( $post->post_type, $options['wp_post_types'], true ) ) {
			$this->shorten_one( $post_id, true );
		}
	}

	public function auto_short_slug_on_wc_product_save( $product ) {
		$options = $this->get_options();
		if ( empty( $options['auto_on_save'] ) || ! $product || ! is_a( $product, 'WC_Product' ) || $product->is_type( 'variation' ) ) {
			return;
		}
		$product_id = $product->get_id();
		if ( ! empty( $options['auto_fill_empty_sku'] ) ) {
			$this->maybe_fill_product_sku( $product_id );
		}
		$this->shorten_one( $product_id, true );
	}

	private function maybe_fill_product_sku( $product_id ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return false;
		}
		$product = wc_get_product( $product_id );
		if ( ! $product || $product->get_sku() ) {
			return false;
		}
		$options = $this->get_options();
		$sku = $this->unique_sku( $options['prefix'] . intval( $product_id ), $product_id );
		$product->set_sku( $sku );
		$product->save();
		return true;
	}

	private function unique_sku( $base, $product_id ) {
		$sku = $base;
		$i   = 2;
		while ( function_exists( 'wc_get_product_id_by_sku' ) ) {
			$existing = wc_get_product_id_by_sku( $sku );
			if ( empty( $existing ) || intval( $existing ) === intval( $product_id ) ) {
				return $sku;
			}
			$sku = $base . '-' . $i;
			$i++;
		}
		return $sku;
	}

	private function target_slug_for_post( $post_id ) {
		$post = get_post( $post_id );
		$options = $this->get_options();
		$base = '';

		if ( $post && 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $post_id );
			if ( $product ) {
				$sku = $product->get_sku();
				if ( empty( $sku ) && ! empty( $options['auto_fill_empty_sku'] ) ) {
					$sku = $options['prefix'] . intval( $post_id );
				}
				$base = $sku;
			}
		}

		if ( '' === $base ) {
			$base = $options['prefix'] . intval( $post_id );
		}

		$base = $this->clean_slug_text( $base );
		if ( '' === $base ) {
			$base = 'p' . intval( $post_id );
		}
		return $this->unique_post_slug( $base, $post_id );
	}

	private function unique_post_slug( $base_slug, $post_id ) {
		global $wpdb;
		$post = get_post( $post_id );
		$post_type = $post ? $post->post_type : 'post';
		$slug = $base_slug;
		$i = 2;
		while ( true ) {
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_name = %s AND post_type = %s AND ID != %d LIMIT 1", $slug, $post_type, $post_id ) );
			if ( empty( $exists ) ) {
				return $slug;
			}
			$slug = $base_slug . '-' . $i;
			$i++;
		}
	}

	private function clean_slug_text( $text ) {
		$text = strtolower( (string) $text );
		$text = preg_replace( '/[^a-z0-9\-]+/', '-', $text );
		$text = preg_replace( '/-+/', '-', $text );
		return trim( $text, '-' );
	}

	private function store_redirect_for_post( $post_id, $old_url ) {
		$options = $this->get_options();
		if ( empty( $options['enable_redirects'] ) || empty( $old_url ) ) {
			return;
		}
		$path = $this->normalize_path_from_url( $old_url );
		if ( '' === $path ) {
			return;
		}
		$map = get_option( SZSWP_REDIRECT_MAP_KEY, array() );
		if ( ! is_array( $map ) ) {
			$map = array();
		}
		$map[ $path ] = intval( $post_id );
		update_option( SZSWP_REDIRECT_MAP_KEY, $map, false );
	}

	public function maybe_redirect_old_url() {
		$options = $this->get_options();
		if ( empty( $options['enable_redirects'] ) || is_admin() ) {
			return;
		}
		$path = $this->current_request_path();
		if ( '' === $path ) {
			return;
		}
		$map = get_option( SZSWP_REDIRECT_MAP_KEY, array() );
		if ( ! is_array( $map ) || empty( $map[ $path ] ) ) {
			return;
		}
		$post_id = intval( $map[ $path ] );
		$new_url = get_permalink( $post_id );
		if ( $new_url ) {
			wp_safe_redirect( $new_url, 301 );
			exit;
		}
	}

	private function current_request_path() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = wp_parse_url( $uri, PHP_URL_PATH );
		return trim( rawurldecode( (string) $path ), '/' );
	}

	private function normalize_path_from_url( $url ) {
		$path = wp_parse_url( $url, PHP_URL_PATH );
		return trim( rawurldecode( (string) $path ), '/' );
	}

	private function replace_last_path_segment( $url, $new_slug ) {
		$parts = wp_parse_url( $url );
		if ( empty( $parts['path'] ) ) {
			return $url;
		}
		$path = trim( $parts['path'], '/' );
		$segments = '' === $path ? array() : explode( '/', $path );
		if ( empty( $segments ) ) {
			return $url;
		}
		$segments[ count( $segments ) - 1 ] = $new_slug;
		$scheme = isset( $parts['scheme'] ) ? $parts['scheme'] . '://' : '';
		$host = isset( $parts['host'] ) ? $parts['host'] : '';
		$port = isset( $parts['port'] ) ? ':' . $parts['port'] : '';
		return $scheme . $host . $port . '/' . implode( '/', $segments ) . '/';
	}
}

register_activation_hook( __FILE__, array( 'Shigezone_ShortURL_For_Woo_WP', 'activate' ) );
Shigezone_ShortURL_For_Woo_WP::instance();
