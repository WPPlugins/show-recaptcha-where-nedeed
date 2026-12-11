<?php
/**
 * Plugin Name:       Show Recaptcha Where Nedeed
 * Plugin URI:        https://www.getwebsolution.it/mostra-recaptcha-dove-necessario/
 * Description:       Loads the Contact Form 7 reCAPTCHA v3 scripts only on pages that actually contain a contact form.
 * Version:           1.4.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  contact-form-7
 * Author:            Ermald Billa
 * Author URI:        https://getwebsolution.it
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       show-recaptcha-where-nedeed
 *
 * @package ShowRecaptchaWhereNedeed
 */

defined( 'ABSPATH' ) || exit;

define( 'SRRW_VERSION', '1.4.0' );
define( 'SRRW_OPTION_ENABLED', 'srrw_recaptcha_cf7_enabled' );
define( 'SRRW_OPTION_LEGACY_DONATE', 'srrw_recaptcha_cf7_donate_link' );
define( 'SRRW_SETTINGS_GROUP', 'srrw_recaptcha_cf7_settings' );
define( 'SRRW_SETTINGS_PAGE', 'srrw_recaptcha_cf7' );
define( 'SRRW_DONATE_URL', 'https://paypal.me/akaicanbe' );

/*
 * -------------------------------------------------------------------------
 * Frontend: keep reCAPTCHA only where a Contact Form 7 form is present.
 * -------------------------------------------------------------------------
 */

/**
 * Whether a piece of post content contains a Contact Form 7 form.
 *
 * Detects the current shortcode, the legacy shortcode and the CF7 block.
 *
 * @param string $content Raw post content.
 * @return bool
 */
function srrw_content_has_cf7_form( $content ) {
	if ( ! is_string( $content ) || '' === $content ) {
		return false;
	}

	return false !== strpos( $content, '[contact-form-7' )
		|| false !== strpos( $content, '[contact-form ' )
		|| false !== strpos( $content, '<!-- wp:contact-form-7/' );
}

/**
 * Whether the current frontend request renders a Contact Form 7 form.
 *
 * Singular views check the queried post; archives check every post of the
 * main query. Developers can override the result (for forms placed in
 * widgets, theme templates or page builders) with the
 * `srrw_page_has_cf7_form` filter.
 *
 * @return bool
 */
function srrw_request_has_cf7_form() {
	$has_form = false;

	if ( is_singular() ) {
		$queried = get_queried_object();
		$has_form = $queried instanceof WP_Post && srrw_content_has_cf7_form( $queried->post_content );
	} else {
		global $wp_query;

		if ( $wp_query instanceof WP_Query && ! empty( $wp_query->posts ) ) {
			foreach ( $wp_query->posts as $queried_post ) {
				if ( $queried_post instanceof WP_Post && srrw_content_has_cf7_form( $queried_post->post_content ) ) {
					$has_form = true;
					break;
				}
			}
		}
	}

	/**
	 * Filters whether the current request contains a Contact Form 7 form.
	 *
	 * Return true to keep the reCAPTCHA scripts on the current request.
	 *
	 * @since 1.4.0
	 *
	 * @param bool $has_form Whether a form was detected in the post content.
	 */
	return (bool) apply_filters( 'srrw_page_has_cf7_form', $has_form );
}

/**
 * Unhooks the CF7 reCAPTCHA loader on requests without a form.
 *
 * Runs at priority 9, before CF7 enqueues its reCAPTCHA scripts (priority 20).
 *
 * @return void
 */
function srrw_maybe_disable_recaptcha() {
	if ( '1' !== get_option( SRRW_OPTION_ENABLED, '0' ) ) {
		return;
	}

	if ( srrw_request_has_cf7_form() ) {
		return;
	}

	remove_action( 'wp_enqueue_scripts', 'wpcf7_recaptcha_enqueue_scripts', 20 );
	remove_action( 'wp_enqueue_scripts', 'wpcf7_recaptcha_enqueue_scripts', 10 );

	// Safety net in case a future CF7 release changes the hook priority.
	add_action( 'wp_enqueue_scripts', 'srrw_dequeue_recaptcha_scripts', PHP_INT_MAX );
}
add_action( 'wp_enqueue_scripts', 'srrw_maybe_disable_recaptcha', 9 );

/**
 * Dequeues the CF7 reCAPTCHA scripts if they were enqueued anyway.
 *
 * The generic `google-recaptcha` handle is only removed together with the
 * CF7-specific one, so reCAPTCHA loaded by other plugins is left untouched.
 *
 * @return void
 */
function srrw_dequeue_recaptcha_scripts() {
	if ( ! wp_script_is( 'wpcf7-recaptcha', 'enqueued' ) ) {
		return;
	}

	wp_dequeue_script( 'wpcf7-recaptcha' );
	wp_dequeue_script( 'google-recaptcha' );
}

/*
 * -------------------------------------------------------------------------
 * Admin: settings page.
 * -------------------------------------------------------------------------
 */

/**
 * Sanitizes the checkbox value.
 *
 * @param mixed $value Submitted value (null when the box is unchecked).
 * @return string '1' or '0'.
 */
function srrw_sanitize_checkbox( $value ) {
	return ( '1' === $value || 1 === $value || true === $value ) ? '1' : '0';
}

/**
 * Registers the setting, section and field.
 *
 * @return void
 */
function srrw_register_settings() {
	register_setting(
		SRRW_SETTINGS_GROUP,
		SRRW_OPTION_ENABLED,
		array(
			'type'              => 'string',
			'sanitize_callback' => 'srrw_sanitize_checkbox',
			'default'           => '0',
			'show_in_rest'      => false,
		)
	);

	add_settings_section(
		'srrw_recaptcha_cf7_section',
		__( 'reCAPTCHA loading', 'show-recaptcha-where-nedeed' ),
		'srrw_render_section_intro',
		SRRW_SETTINGS_PAGE
	);

	add_settings_field(
		SRRW_OPTION_ENABLED,
		__( 'Optimize reCAPTCHA', 'show-recaptcha-where-nedeed' ),
		'srrw_render_enabled_field',
		SRRW_SETTINGS_PAGE,
		'srrw_recaptcha_cf7_section'
	);

	// Clean up the option removed in 1.4.0 (it was overwritten with an empty value on save).
	if ( false !== get_option( SRRW_OPTION_LEGACY_DONATE, false ) ) {
		delete_option( SRRW_OPTION_LEGACY_DONATE );
	}
}
add_action( 'admin_init', 'srrw_register_settings' );

/**
 * Prints the section introduction.
 *
 * @return void
 */
function srrw_render_section_intro() {
	echo '<p>' . esc_html__( 'Contact Form 7 loads the Google reCAPTCHA v3 scripts on every page of the site. This plugin keeps them only on pages that contain a contact form, so the rest of the site loads faster and sends no data to Google.', 'show-recaptcha-where-nedeed' ) . '</p>';
}

/**
 * Prints the checkbox field, following the core settings markup pattern.
 *
 * @return void
 */
function srrw_render_enabled_field() {
	$enabled = get_option( SRRW_OPTION_ENABLED, '0' );
	?>
	<fieldset>
		<legend class="screen-reader-text"><span><?php esc_html_e( 'Optimize reCAPTCHA', 'show-recaptcha-where-nedeed' ); ?></span></legend>
		<label for="srrw-enabled">
			<input
				type="checkbox"
				id="srrw-enabled"
				name="<?php echo esc_attr( SRRW_OPTION_ENABLED ); ?>"
				value="1"
				aria-describedby="srrw-enabled-description"
				<?php checked( '1', $enabled ); ?>
			/>
			<?php esc_html_e( 'Load reCAPTCHA only on pages with a Contact Form 7 form', 'show-recaptcha-where-nedeed' ); ?>
		</label>
		<p class="description" id="srrw-enabled-description">
			<?php esc_html_e( 'When unchecked, Contact Form 7 keeps its default behavior and loads reCAPTCHA on every page.', 'show-recaptcha-where-nedeed' ); ?>
		</p>
	</fieldset>
	<?php
}

/**
 * Renders the settings page.
 *
 * @return void
 */
function srrw_render_options_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

		<form action="options.php" method="post">
			<?php
			settings_fields( SRRW_SETTINGS_GROUP );
			do_settings_sections( SRRW_SETTINGS_PAGE );
			submit_button();
			?>
		</form>

		<h2><?php esc_html_e( 'Support the plugin', 'show-recaptcha-where-nedeed' ); ?></h2>
		<p>
			<?php esc_html_e( 'This plugin is free and has no ads or tracking. If it helps you, you can support its development.', 'show-recaptcha-where-nedeed' ); ?>
			<a href="<?php echo esc_url( SRRW_DONATE_URL ); ?>"><?php esc_html_e( 'Make a donation via PayPal', 'show-recaptcha-where-nedeed' ); ?></a>
		</p>
	</div>
	<?php
}

/**
 * Adds the settings page under Settings.
 *
 * @return void
 */
function srrw_add_admin_menu() {
	add_options_page(
		__( 'Show reCAPTCHA Where Needed', 'show-recaptcha-where-nedeed' ),
		__( 'Show reCAPTCHA', 'show-recaptcha-where-nedeed' ),
		'manage_options',
		SRRW_SETTINGS_PAGE,
		'srrw_render_options_page'
	);
}
add_action( 'admin_menu', 'srrw_add_admin_menu' );

/**
 * Adds a "Settings" link to the plugin row on the Plugins screen.
 *
 * @param string[] $links Existing action links.
 * @return string[]
 */
function srrw_plugin_action_links( $links ) {
	$settings_link = sprintf(
		'<a href="%1$s">%2$s</a>',
		esc_url( admin_url( 'options-general.php?page=' . SRRW_SETTINGS_PAGE ) ),
		esc_html__( 'Settings', 'show-recaptcha-where-nedeed' )
	);

	array_unshift( $links, $settings_link );

	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'srrw_plugin_action_links' );
