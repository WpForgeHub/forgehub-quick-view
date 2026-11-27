<?php
/**
 * Frontend Shop/Category Quick View Button, Modal Container & AJAX Handler.
 *
 * @package ForgeHub_Quick_View
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_QV_Frontend
 */
class WPFH_QV_Frontend {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_QV_Frontend|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_QV_Frontend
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
		$settings = WPFH_QV_Settings::get_all();
		if ( ! empty( $settings['enabled'] ) ) {
			$this->register_button_hook( $settings );
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
			add_action( 'wp_footer', array( $this, 'render_modal_shell' ) );
		}

		add_action( 'wp_ajax_wpfh_qv_load_product', array( $this, 'ajax_load_product' ) );
		add_action( 'wp_ajax_nopriv_wpfh_qv_load_product', array( $this, 'ajax_load_product' ) );
	}

	/**
	 * Attach Quick View button hook based on Free default or Pro placement setting.
	 *
	 * @param array $settings Plugin settings.
	 * @return void
	 */
	private function register_button_hook( $settings ) {
		$placement = 'after_add_to_cart';
		if ( wpfh_qv_is_pro() && ! empty( $settings['button_placement'] ) ) {
			$placement = $settings['button_placement'];
		}

		switch ( $placement ) {
			case 'before_add_to_cart':
				add_action( 'woocommerce_after_shop_loop_item', array( $this, 'render_button' ), 5 );
				break;
			case 'image_overlay':
				add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'render_overlay_button' ), 15 );
				break;
			case 'after_title':
				add_action( 'woocommerce_shop_loop_item_title', array( $this, 'render_button' ), 15 );
				break;
			case 'after_add_to_cart':
			default:
				add_action( 'woocommerce_after_shop_loop_item', array( $this, 'render_button' ), 15 );
				break;
		}
	}

	/**
	 * Check whether current page should load Quick View assets.
	 *
	 * @return bool
	 */
	private function should_enqueue() {
		if ( is_admin() ) {
			return false;
		}
		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_category() || is_product_tag() || is_product_taxonomy() || is_front_page() || is_woocommerce() ) ) {
			return true;
		}
		return (bool) apply_filters( 'wpfh_qv_should_enqueue', false );
	}

	/**
	 * Enqueue lightweight frontend CSS and JS.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->should_enqueue() ) {
			return;
		}

		$settings = WPFH_QV_Settings::get_all();
		$css_file = WPFH_QV_PATH . 'assets/css/quick-view.css';
		$js_file  = WPFH_QV_PATH . 'assets/js/quick-view.js';

		wp_enqueue_style(
			'wpfh-qv-modal',
			WPFH_QV_URL . 'assets/css/quick-view.css',
			array(),
			file_exists( $css_file ) ? (string) filemtime( $css_file ) : WPFH_QV_VERSION
		);

		$accent = sanitize_hex_color( $settings['accent_color'] );
		if ( $accent ) {
			wp_add_inline_style( 'wpfh-qv-modal', ':root{--wpfh-qv-accent:' . $accent . ';}' );
		}

		wp_enqueue_script(
			'wpfh-qv-modal',
			WPFH_QV_URL . 'assets/js/quick-view.js',
			array(),
			file_exists( $js_file ) ? (string) filemtime( $js_file ) : WPFH_QV_VERSION,
			true
		);

		$is_pro = wpfh_qv_is_pro();
		wp_localize_script(
			'wpfh-qv-modal',
			'wpfhQvData',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'wpfh_qv_nonce' ),
				'isPro'          => $is_pro,
				'enableAjaxCart' => $is_pro && ! empty( $settings['enable_ajax_cart'] ),
				'enableGallery'  => $is_pro && ! empty( $settings['enable_gallery'] ),
				'enableKeyboard' => $is_pro && ! empty( $settings['enable_keyboard'] ),
				'cartUrl'        => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
				'i18n'           => array(
					'loading'        => __( 'Loading product…', 'forgehub-quick-view' ),
					'error'          => __( 'Could not load product details.', 'forgehub-quick-view' ),
					'viewFull'       => __( 'View Full Product', 'forgehub-quick-view' ),
					'addToCart'      => __( 'Add to Cart', 'forgehub-quick-view' ),
					'adding'         => __( 'Adding…', 'forgehub-quick-view' ),
					'addedToCart'    => __( 'Added to cart!', 'forgehub-quick-view' ),
					'viewCart'       => __( 'View Cart', 'forgehub-quick-view' ),
					'chooseOption'   => __( 'Choose an option', 'forgehub-quick-view' ),
					'selectVariant'  => __( 'Please select all product options.', 'forgehub-quick-view' ),
					'outOfStock'     => __( 'Out of stock', 'forgehub-quick-view' ),
					'inStock'        => __( 'In stock', 'forgehub-quick-view' ),
					'close'          => __( 'Close Quick View', 'forgehub-quick-view' ),
					'prevProduct'    => __( 'Previous product', 'forgehub-quick-view' ),
					'nextProduct'    => __( 'Next product', 'forgehub-quick-view' ),
					'skuLabel'       => __( 'SKU:', 'forgehub-quick-view' ),
					'categoriesLabel' => __( 'Categories:', 'forgehub-quick-view' ),
					'quantityLabel'  => __( 'Quantity', 'forgehub-quick-view' ),
				),
			)
		);
	}

	/**
	 * Render standard Quick View trigger button on product card.
	 *
	 * @return void
	 */
	public function render_button() {
		global $product;
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return;
		}
		$settings = WPFH_QV_Settings::get_all();
		printf(
			'<button type="button" class="button wpfh-qv-trigger" data-product-id="%d" aria-haspopup="dialog">%s</button>',
			absint( $product->get_id() ),
			esc_html( $settings['button_label'] )
		);
	}

	/**
	 * Render image-overlay Quick View button (Pro placement option).
	 *
	 * @return void
	 */
	public function render_overlay_button() {
		global $product;
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return;
		}
		$settings = WPFH_QV_Settings::get_all();
		printf(
			'<button type="button" class="wpfh-qv-trigger wpfh-qv-trigger--overlay" data-product-id="%d" aria-haspopup="dialog">%s</button>',
			absint( $product->get_id() ),
			esc_html( $settings['button_label'] )
		);
	}

	/**
	 * Render accessible modal shell in wp_footer.
	 *
	 * @return void
	 */
	public function render_modal_shell() {
		if ( ! $this->should_enqueue() ) {
			return;
		}
		?>
		<div id="wpfh-qv-modal" class="wpfh-qv-backdrop" role="dialog" aria-modal="true" aria-labelledby="wpfh-qv-title" hidden>
			<div class="wpfh-qv-dialog">
				<button type="button" class="wpfh-qv-close" aria-label="<?php esc_attr_e( 'Close Quick View', 'forgehub-quick-view' ); ?>">&times;</button>
				<button type="button" class="wpfh-qv-nav wpfh-qv-nav--prev" aria-label="<?php esc_attr_e( 'Previous product', 'forgehub-quick-view' ); ?>" hidden>&#8249;</button>
				<button type="button" class="wpfh-qv-nav wpfh-qv-nav--next" aria-label="<?php esc_attr_e( 'Next product', 'forgehub-quick-view' ); ?>" hidden>&#8250;</button>
				<div class="wpfh-qv-body" aria-live="polite"></div>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX handler: Return lightweight product payload for Quick View modal.
	 *
	 * @return void
	 */
	public function ajax_load_product() {
		check_ajax_referer( 'wpfh_qv_nonce', 'nonce' );

		$product_id = isset( $_REQUEST['product_id'] ) ? absint( $_REQUEST['product_id'] ) : 0;
		if ( ! $product_id || ! function_exists( 'wc_get_product' ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid product.', 'forgehub-quick-view' ) ), 400 );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product || 'publish' !== $product->get_status() ) {
			wp_send_json_error( array( 'message' => __( 'Product not found.', 'forgehub-quick-view' ) ), 404 );
		}

		$settings = WPFH_QV_Settings::get_all();
		$img_id   = $product->get_image_id();
		$img_url  = $img_id ? wp_get_attachment_image_url( $img_id, 'large' ) : wc_placeholder_img_src( 'large' );
		$img_alt  = $img_id ? get_post_meta( $img_id, '_wp_attachment_image_alt', true ) : $product->get_name();

		$short_desc = '';
		if ( ! empty( $settings['show_short_desc'] ) ) {
			$raw_desc   = $product->get_short_description();
			$short_desc = $raw_desc ? wp_kses_post( wpautop( $raw_desc ) ) : '';
		}

		$categories = '';
		if ( ! empty( $settings['show_sku'] ) && function_exists( 'wc_get_product_category_list' ) ) {
			$raw_cats   = wc_get_product_category_list( $product->get_id(), ', ' );
			$categories = $raw_cats ? trim( wp_strip_all_tags( $raw_cats ) ) : '';
		}

		$payload = array(
			'id'            => $product->get_id(),
			'type'          => $product->get_type(),
			'title'         => $product->get_name(),
			'permalink'     => get_permalink( $product->get_id() ),
			'price_html'    => wp_kses_post( $product->get_price_html() ),
			'image_url'     => esc_url_raw( $img_url ),
			'image_alt'     => $img_alt ? $img_alt : $product->get_name(),
			'short_desc'    => $short_desc,
			'in_stock'      => $product->is_in_stock(),
			'show_stock'    => ! empty( $settings['show_stock_status'] ),
			'sku'           => ! empty( $settings['show_sku'] ) ? $product->get_sku() : '',
			'categories'    => $categories,
			'add_to_cart'   => $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ? $product->add_to_cart_url() : '',
			'gallery'       => array(),
			'attributes'    => array(),
			'variations'    => array(),
		);

		$payload = apply_filters( 'wpfh_qv_product_payload', $payload, $product, $settings );

		wp_send_json_success( $payload );
	}
}
