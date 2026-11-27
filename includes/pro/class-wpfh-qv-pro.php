<?php
/**
 * Pro Module: In-Modal Variation Selector, AJAX Add to Cart, Gallery Slider, Keyboard Navigation & Custom Placement.
 *
 * @package ForgeHub_Quick_View
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_QV_Pro
 */
class WPFH_QV_Pro {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_QV_Pro|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_QV_Pro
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
		add_action( 'wpfh_qv_render_pro_settings_rows', array( $this, 'render_pro_settings_rows' ) );
		add_filter( 'wpfh_qv_product_payload', array( $this, 'enrich_product_payload' ), 10, 3 );
		add_action( 'wp_ajax_wpfh_qv_add_to_cart', array( $this, 'ajax_add_to_cart' ) );
		add_action( 'wp_ajax_nopriv_wpfh_qv_add_to_cart', array( $this, 'ajax_add_to_cart' ) );
	}

	/**
	 * Enrich Quick View product payload with gallery images and variation data.
	 *
	 * @param array      $payload  Base product payload.
	 * @param WC_Product $product  Product object.
	 * @param array      $settings Plugin settings.
	 * @return array
	 */
	public function enrich_product_payload( $payload, $product, $settings ) {
		// 1. Product Gallery Slider images.
		if ( ! empty( $settings['enable_gallery'] ) ) {
			$gallery   = array();
			$main_id   = $product->get_image_id();
			$image_ids = array_filter( array_merge( array( $main_id ), $product->get_gallery_image_ids() ) );
			$image_ids = array_values( array_unique( array_map( 'absint', $image_ids ) ) );

			foreach ( $image_ids as $att_id ) {
				$full  = wp_get_attachment_image_url( $att_id, 'large' );
				$thumb = wp_get_attachment_image_url( $att_id, 'woocommerce_gallery_thumbnail' );
				if ( $full ) {
					$gallery[] = array(
						'url'   => esc_url_raw( $full ),
						'thumb' => esc_url_raw( $thumb ? $thumb : $full ),
						'alt'   => get_post_meta( $att_id, '_wp_attachment_image_alt', true ) ? get_post_meta( $att_id, '_wp_attachment_image_alt', true ) : $product->get_name(),
					);
				}
			}
			$payload['gallery'] = $gallery;
		}

		// 2. Variable product attributes & available variations.
		if ( $product->is_type( 'variable' ) && method_exists( $product, 'get_variation_attributes' ) ) {
			$raw_attrs  = $product->get_variation_attributes();
			$attributes = array();
			foreach ( $raw_attrs as $attr_name => $options ) {
				$is_taxonomy = taxonomy_exists( $attr_name );
				$opt_items   = array();
				foreach ( array_values( $options ) as $opt_val ) {
					$opt_label = $opt_val;
					if ( $is_taxonomy ) {
						$term = get_term_by( 'slug', $opt_val, $attr_name );
						if ( $term && ! is_wp_error( $term ) ) {
							$opt_label = $term->name;
						}
					}
					$opt_items[] = array(
						'value' => (string) $opt_val,
						'label' => (string) $opt_label,
					);
				}
				$attributes[] = array(
					'name'    => 'attribute_' . sanitize_title( $attr_name ),
					'label'   => wc_attribute_label( $attr_name, $product ),
					'options' => $opt_items,
				);
			}
			$payload['attributes'] = $attributes;

			$raw_vars   = $product->get_available_variations();
			$variations = array();
			foreach ( $raw_vars as $var ) {
				$variations[] = array(
					'variation_id' => absint( $var['variation_id'] ),
					'attributes'   => isset( $var['attributes'] ) && is_array( $var['attributes'] ) ? $var['attributes'] : array(),
					'price_html'   => isset( $var['price_html'] ) ? wp_kses_post( $var['price_html'] ) : $payload['price_html'],
					'is_in_stock'  => ! empty( $var['is_in_stock'] ),
					'image_url'    => ! empty( $var['image']['url'] ) ? esc_url_raw( $var['image']['url'] ) : $payload['image_url'],
				);
			}
			$payload['variations'] = $variations;
		}

		return $payload;
	}

	/**
	 * AJAX handler: Add simple or variable product to WooCommerce cart without page reload.
	 *
	 * @return void
	 */
	public function ajax_add_to_cart() {
		check_ajax_referer( 'wpfh_qv_nonce', 'nonce' );

		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			wp_send_json_error( array( 'message' => __( 'Cart is unavailable.', 'forgehub-quick-view' ) ), 400 );
		}

		$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
		$quantity     = isset( $_POST['quantity'] ) ? max( 1, absint( $_POST['quantity'] ) ) : 1;

		$variation = array();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( isset( $_POST['variation'] ) && is_array( $_POST['variation'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			foreach ( wp_unslash( $_POST['variation'] ) as $k => $v ) {
				$variation[ sanitize_key( (string) $k ) ] = sanitize_text_field( (string) $v );
			}
		}

		if ( ! $product_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid product.', 'forgehub-quick-view' ) ), 400 );
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WooCommerce validation filter.
		$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variation );
		if ( ! $passed ) {
			wp_send_json_error( array( 'message' => __( 'Product could not be added to cart.', 'forgehub-quick-view' ) ), 400 );
		}

		$added = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation );
		if ( ! $added ) {
			wp_send_json_error( array( 'message' => __( 'Could not add item to cart. Please check stock or options.', 'forgehub-quick-view' ) ), 400 );
		}

		wp_send_json_success(
			array(
				'cart_key'   => $added,
				'cart_count' => WC()->cart->get_cart_contents_count(),
				'cart_url'   => wc_get_cart_url(),
			)
		);
	}

	/**
	 * Render Pro settings rows inside Settings > Quick View.
	 *
	 * @param array $settings Current settings.
	 * @return void
	 */
	public function render_pro_settings_rows( $settings ) {
		?>
		<tr>
			<th scope="row"><label for="wpfh-qv-placement"><?php esc_html_e( 'Button Placement (Pro)', 'forgehub-quick-view' ); ?></label></th>
			<td>
				<select id="wpfh-qv-placement" name="wpfh_qv[button_placement]">
					<option value="after_add_to_cart" <?php selected( $settings['button_placement'], 'after_add_to_cart' ); ?>><?php esc_html_e( 'After Add to Cart Button (Default)', 'forgehub-quick-view' ); ?></option>
					<option value="before_add_to_cart" <?php selected( $settings['button_placement'], 'before_add_to_cart' ); ?>><?php esc_html_e( 'Before Add to Cart Button', 'forgehub-quick-view' ); ?></option>
					<option value="image_overlay" <?php selected( $settings['button_placement'], 'image_overlay' ); ?>><?php esc_html_e( 'Product Image Overlay Pill', 'forgehub-quick-view' ); ?></option>
					<option value="after_title" <?php selected( $settings['button_placement'], 'after_title' ); ?>><?php esc_html_e( 'Directly Below Product Title', 'forgehub-quick-view' ); ?></option>
				</select>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Pro Modal Experience', 'forgehub-quick-view' ); ?></th>
			<td>
				<label style="display:block;margin-bottom:6px;">
					<input type="checkbox" name="wpfh_qv[enable_ajax_cart]" value="1" <?php checked( 1, (int) $settings['enable_ajax_cart'] ); ?> />
					<?php esc_html_e( 'In-modal variation selector & AJAX Add to Cart (no page reload)', 'forgehub-quick-view' ); ?>
				</label>
				<label style="display:block;margin-bottom:6px;">
					<input type="checkbox" name="wpfh_qv[enable_gallery]" value="1" <?php checked( 1, (int) $settings['enable_gallery'] ); ?> />
					<?php esc_html_e( 'Product image gallery slider with thumbnails', 'forgehub-quick-view' ); ?>
				</label>
				<label style="display:block;">
					<input type="checkbox" name="wpfh_qv[enable_keyboard]" value="1" <?php checked( 1, (int) $settings['enable_keyboard'] ); ?> />
					<?php esc_html_e( 'Keyboard arrow navigation (Left / Right arrows for previous & next product)', 'forgehub-quick-view' ); ?>
				</label>
			</td>
		</tr>
		<?php
	}
}
