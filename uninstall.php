<?php
/**
 * Removes the plugin options when the plugin is deleted.
 *
 * @package ShowRecaptchaWhereNedeed
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$srrw_options = array(
	'srrw_recaptcha_cf7_enabled',
	'srrw_recaptcha_cf7_donate_link',
);

if ( is_multisite() ) {
	$srrw_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $srrw_site_ids as $srrw_site_id ) {
		switch_to_blog( $srrw_site_id );
		foreach ( $srrw_options as $srrw_option ) {
			delete_option( $srrw_option );
		}
		restore_current_blog();
	}
} else {
	foreach ( $srrw_options as $srrw_option ) {
		delete_option( $srrw_option );
	}
}
