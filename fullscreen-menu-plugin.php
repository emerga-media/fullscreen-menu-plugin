<?php
/**
 * Plugin Name:       Fullscreen Elementor Menu
 * Description:       Advanced animated fullscreen menu widget for Elementor with GSAP animations, typography controls, social icons and license protection.
 * Version:           1.0.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Emerga Media
 * License:           Proprietary
 * Text Domain:       fullscreen-menu
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'FEM_VERSION',       '1.0.1' );
define( 'FEM_FILE',          __FILE__ );
define( 'FEM_PATH',          plugin_dir_path( __FILE__ ) );
define( 'FEM_URL',           plugin_dir_url( __FILE__ ) );
define( 'FEM_MIN_ELEMENTOR', '3.5.0' );
define( 'FEM_MIN_PHP',       '7.4' );

// PHP version gate
if ( version_compare( PHP_VERSION, FEM_MIN_PHP, '<' ) ) {
	add_action( 'admin_notices', static function () {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( sprintf(
				/* translators: %s: minimum required PHP version */
				__( 'Fullscreen Menu requires PHP %s or higher. Please upgrade your PHP version.', 'fullscreen-menu' ),
				FEM_MIN_PHP
			) )
		);
	} );
	return;
}

require_once FEM_PATH . 'includes/class-plugin.php';
FEM_Plugin::instance();
