<?php
/**
 * Settings management for ForgeHub Quick View Product Modal.
 *
 * @package ForgeHub_Quick_View
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_QV_Settings
 */
class WPFH_QV_Settings {

	/**
	 * Option name in wp_options.
	 */
	const OPTION_NAME = 'wpfh_qv_settings';

	/**
	 * Return default settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'enabled'            => 1,
			'button_label'       => 'Quick View',
			'show_short_desc'    => 1,
			'show_stock_status'  => 1,
			'show_sku'           => 1,
			'accent_color'       => '#c2410c',
			// Pro settings.
			'button_placement'   => 'after_add_to_cart',
			'enable_ajax_cart'   => 1,
			'enable_gallery'     => 1,
			'enable_keyboard'    => 1,
		);
	}

	/**
	 * Retrieve merged settings.
	 *
	 * @return array
	 */
	public static function get_all() {
		$saved = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Sanitize incoming settings array.
	 *
	 * @param array $raw Raw input.
	 * @return array
	 */
	public static function sanitize( $raw ) {
		$defaults = self::get_defaults();
		$clean    = array();

		$clean['enabled']           = ! empty( $raw['enabled'] ) ? 1 : 0;
		$label                      = isset( $raw['button_label'] ) ? sanitize_text_field( (string) $raw['button_label'] ) : $defaults['button_label'];
		$clean['button_label']      = '' !== trim( $label ) ? mb_substr( trim( $label ), 0, 40 ) : $defaults['button_label'];
		$clean['show_short_desc']   = ! empty( $raw['show_short_desc'] ) ? 1 : 0;
		$clean['show_stock_status'] = ! empty( $raw['show_stock_status'] ) ? 1 : 0;
		$clean['show_sku']          = ! empty( $raw['show_sku'] ) ? 1 : 0;

		$color                 = isset( $raw['accent_color'] ) ? sanitize_hex_color( (string) $raw['accent_color'] ) : '';
		$clean['accent_color'] = $color ? $color : $defaults['accent_color'];

		$allowed_placements        = array( 'after_add_to_cart', 'before_add_to_cart', 'image_overlay', 'after_title' );
		$placement                 = isset( $raw['button_placement'] ) ? sanitize_key( (string) $raw['button_placement'] ) : $defaults['button_placement'];
		$clean['button_placement'] = in_array( $placement, $allowed_placements, true ) ? $placement : $defaults['button_placement'];

		$clean['enable_ajax_cart'] = ! empty( $raw['enable_ajax_cart'] ) ? 1 : 0;
		$clean['enable_gallery']   = ! empty( $raw['enable_gallery'] ) ? 1 : 0;
		$clean['enable_keyboard']  = ! empty( $raw['enable_keyboard'] ) ? 1 : 0;

		return $clean;
	}
}
