<?php
/**
 * Uninstall cleanup for Shigezone ShortURL for Woo/WP.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'szswp_options' );
delete_option( 'szswp_redirect_map' );
