<?php
/**
 * Admin Settings Page (Settings > Quick View).
 *
 * @package ForgeHub_Quick_View
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_QV_Admin
 */
class WPFH_QV_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_QV_Admin|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_QV_Admin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_wpfh_qv_save_settings', array( $this, 'handle_save_settings' ) );
	}

	/**
	 * Register Settings submenu.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_options_page(
			__( 'ForgeHub Quick View', 'forgehub-quick-view' ),
			__( 'Quick View', 'forgehub-quick-view' ),
			'manage_options',
			'forgehub-quick-view',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue admin CSS on settings screen.
	 *
	 * @param string $hook Admin page hook.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'settings_page_forgehub-quick-view' !== $hook ) {
			return;
		}
		$css_file = WPFH_QV_PATH . 'assets/css/admin.css';
		wp_enqueue_style(
			'wpfh-qv-admin',
			WPFH_QV_URL . 'assets/css/admin.css',
			array(),
			file_exists( $css_file ) ? (string) filemtime( $css_file ) : WPFH_QV_VERSION
		);
	}

	/**
	 * Save settings via admin-post.
	 *
	 * @return void
	 */
	public function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'forgehub-quick-view' ) );
		}

		check_admin_referer( 'wpfh_qv_save_settings_action', 'wpfh_qv_settings_nonce' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw   = isset( $_POST['wpfh_qv'] ) && is_array( $_POST['wpfh_qv'] ) ? wp_unslash( $_POST['wpfh_qv'] ) : array();
		$clean = WPFH_QV_Settings::sanitize( $raw );
		update_option( WPFH_QV_Settings::OPTION_NAME, $clean );

		$nudge = WPFH_Quick_View::get_instance()->get_review_nudge();
		if ( $nudge ) {
			$nudge->record_success();
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'forgehub-quick-view',
					'updated' => '1',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}

	/**
	 * Render Settings > Quick View page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings   = WPFH_QV_Settings::get_all();
		$is_pro     = wpfh_qv_is_pro();
		$woo_active = class_exists( 'WooCommerce' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$saved = isset( $_GET['updated'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['updated'] ) );
		?>
		<div class="wrap wpfh-qv-admin-wrap">
			<div class="wpfh-qv-admin-header">
				<div>
					<h1><?php esc_html_e( 'ForgeHub Quick View Product Modal', 'forgehub-quick-view' ); ?></h1>
					<p class="wpfh-qv-admin-sub">
						<?php esc_html_e( 'Lightweight AJAX product preview modal for WooCommerce shop and category archive cards.', 'forgehub-quick-view' ); ?>
					</p>
				</div>
				<span class="wpfh-qv-version-pill">
					<?php echo $is_pro ? esc_html__( 'Pro Active', 'forgehub-quick-view' ) : esc_html__( 'Free Edition', 'forgehub-quick-view' ); ?>
					&middot; v<?php echo esc_html( WPFH_QV_VERSION ); ?>
				</span>
			</div>

			<?php if ( ! $woo_active ) : ?>
				<div class="notice notice-warning">
					<p><?php esc_html_e( 'WooCommerce is not active. Activate WooCommerce to display Quick View buttons on shop and category archives.', 'forgehub-quick-view' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( $saved ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Quick View settings saved successfully.', 'forgehub-quick-view' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="wpfh-qv-admin-card">
				<h2><?php esc_html_e( 'Modal & Button Settings', 'forgehub-quick-view' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="wpfh_qv_save_settings" />
					<?php wp_nonce_field( 'wpfh_qv_save_settings_action', 'wpfh_qv_settings_nonce' ); ?>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Quick View', 'forgehub-quick-view' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="wpfh_qv[enabled]" value="1" <?php checked( 1, (int) $settings['enabled'] ); ?> />
									<?php esc_html_e( 'Show Quick View button on WooCommerce shop & category product cards', 'forgehub-quick-view' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wpfh-qv-label"><?php esc_html_e( 'Button Label', 'forgehub-quick-view' ); ?></label></th>
							<td>
								<input type="text" id="wpfh-qv-label" name="wpfh_qv[button_label]" value="<?php echo esc_attr( $settings['button_label'] ); ?>" class="regular-text" maxlength="40" />
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Modal Content', 'forgehub-quick-view' ); ?></th>
							<td>
								<label style="display:block;margin-bottom:6px;">
									<input type="checkbox" name="wpfh_qv[show_short_desc]" value="1" <?php checked( 1, (int) $settings['show_short_desc'] ); ?> />
									<?php esc_html_e( 'Display product short description', 'forgehub-quick-view' ); ?>
								</label>
								<label style="display:block;margin-bottom:6px;">
									<input type="checkbox" name="wpfh_qv[show_stock_status]" value="1" <?php checked( 1, (int) $settings['show_stock_status'] ); ?> />
									<?php esc_html_e( 'Display stock availability badge', 'forgehub-quick-view' ); ?>
								</label>
								<label style="display:block;">
									<input type="checkbox" name="wpfh_qv[show_sku]" value="1" <?php checked( 1, (int) $settings['show_sku'] ); ?> />
									<?php esc_html_e( 'Display SKU & category metadata', 'forgehub-quick-view' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wpfh-qv-accent"><?php esc_html_e( 'Primary Accent Color', 'forgehub-quick-view' ); ?></label></th>
							<td>
								<input type="color" id="wpfh-qv-accent" name="wpfh_qv[accent_color]" value="<?php echo esc_attr( $settings['accent_color'] ); ?>" />
								<p class="description"><?php esc_html_e( 'Used for modal primary buttons and active highlights (use a dark/rich shade for WCAG AA contrast with white text).', 'forgehub-quick-view' ); ?></p>
							</td>
						</tr>
						<?php
						// <wpfh-pro-only>
						if ( $is_pro ) {
							do_action( 'wpfh_qv_render_pro_settings_rows', $settings );
						}
						// </wpfh-pro-only>
						?>
					</table>

					<?php submit_button( __( 'Save Settings', 'forgehub-quick-view' ) ); ?>
				</form>
			</div>

			<?php if ( ! $is_pro ) : ?>
				<p class="wpfh-qv-calm-footer">
					<?php esc_html_e( 'Want in-modal variation selector & AJAX Add to Cart, gallery slider, keyboard arrow navigation & custom button placement?', 'forgehub-quick-view' ); ?>
					<a href="<?php echo esc_url( wpfh_qv_get_upgrade_url() ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Priority Support & Pro', 'forgehub-quick-view' ); ?>
					</a>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}
}
