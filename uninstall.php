<?php
/**
 * Uninstall cleanup for ForgeHub Quick View Product Modal.
 *
 * @package ForgeHub_Quick_View
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wpfh_qv_settings' );
delete_option( 'wpfh_qv_review_nudge' );
