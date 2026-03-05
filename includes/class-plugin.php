<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Core plugin singleton. Bootstraps all components.
 */
final class FEM_Plugin {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	public function init() {
		// Elementor must be active
		if ( ! did_action( 'elementor/loaded' ) ) {
			add_action( 'admin_notices', array( $this, 'notice_elementor_missing' ) );
			return;
		}

		// Elementor version gate
		if ( ! version_compare( ELEMENTOR_VERSION, FEM_MIN_ELEMENTOR, '>=' ) ) {
			add_action( 'admin_notices', array( $this, 'notice_elementor_outdated' ) );
			return;
		}

		require_once FEM_PATH . 'admin/class-license.php';
		require_once FEM_PATH . 'includes/class-updater.php';

		new FEM_License();
		new FEM_Updater();

		add_action( 'elementor/widgets/register',          array( $this, 'register_widget' ) );
		add_action( 'wp_enqueue_scripts',                  array( $this, 'register_assets' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'editor_styles' ) );
	}

	public function register_widget( $manager ) {
		// Load widget file here — only at this point are all Elementor classes available
		require_once FEM_PATH . 'includes/class-widget.php';
		$manager->register( new FEM_Menu_Widget() );
	}

	public function register_assets() {
		wp_register_style(
			'fem-css',
			FEM_URL . 'assets/menu.css',
			array(),
			FEM_VERSION
		);

		if ( ! wp_script_is( 'gsap', 'registered' ) ) {
			wp_register_script(
				'gsap',
				'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js',
				array(),
				null,
				true
			);
		}

		wp_register_script(
			'fem-js',
			FEM_URL . 'assets/menu.js',
			array( 'gsap' ),
			FEM_VERSION,
			true
		);
	}

	/**
	 * Injects the custom widget icon CSS into the Elementor editor.
	 * The icon appears in the widget panel next to "Fullscreen Menu".
	 */
	public function editor_styles() {
		$icon_url = esc_url( FEM_URL . 'assets/icon.svg' );
		wp_add_inline_style(
			'elementor-editor',
			".fem-widget-icon { display:inline-block; width:28px; height:28px; background:url('{$icon_url}') center/contain no-repeat; filter:opacity(0.7); }"
		);
	}

	public function notice_elementor_missing() {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'Fullscreen Menu requires Elementor to be installed and activated.', 'fullscreen-menu' )
		);
	}

	public function notice_elementor_outdated() {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( sprintf(
				/* translators: %s: minimum required Elementor version */
				__( 'Fullscreen Menu requires Elementor %s or higher. Please update Elementor.', 'fullscreen-menu' ),
				FEM_MIN_ELEMENTOR
			) )
		);
	}
}
