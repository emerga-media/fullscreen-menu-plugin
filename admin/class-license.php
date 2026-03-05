<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * License system — domain-tied key validation (no external server required).
 *
 * KEY FORMAT:  FEM-XXXXXXX-XXXXXXX-XXXXXXX-XXXXXXX  (28 hex chars + prefix)
 * GENERATION:  Key is HMAC-SHA256 of the site's hostname against SALT.
 *              Use the WP_DEBUG helper on the license page to get the key for any domain.
 *
 * CHANGE THE SALT before distributing the plugin. Keep it private.
 */
class FEM_License {

	/**
	 * Secret salt — change this to your own value before distribution.
	 * Never commit the real value to a public repository.
	 */
	private const SALT = 'FEM_2024_S3CR3T_SALT_REPLACE_ME';

	public function __construct() {
		add_action( 'admin_menu',                       array( $this, 'add_menu_page' ) );
		add_action( 'admin_post_fem_save_license',      array( $this, 'save_license' ) );
		add_action( 'admin_notices',                    array( $this, 'license_notice' ) );
		add_action( 'admin_enqueue_scripts',            array( $this, 'enqueue_admin_styles' ) );
	}

	/**
	 * Returns true when a valid license key is stored for the current domain.
	 */
	public static function is_active() {
		$key = get_option( 'fem_license_key', '' );
		return self::validate( $key );
	}

	private static function validate( $key ) {
		if ( empty( $key ) ) return false;
		$expected = self::generate_key( get_site_url() );
		return hash_equals( strtoupper( trim( $key ) ), $expected );
	}

	/**
	 * Generates the expected license key for a given site URL.
	 * Used both for validation and for the debug helper in WP_DEBUG mode.
	 */
	public static function generate_key( $site_url ) {
		$host  = strtolower( parse_url( $site_url, PHP_URL_HOST ) );
		$host  = $host ? $host : strtolower( $site_url );
		$hash  = hash_hmac( 'sha256', $host, self::SALT );
		$raw   = strtoupper( substr( $hash, 0, 28 ) );
		$parts = str_split( $raw, 7 );
		return 'FEM-' . implode( '-', $parts );
	}

	public function add_menu_page() {
		add_options_page(
			__( 'Fullscreen Menu License', 'fullscreen-menu' ),
			__( 'Fullscreen Menu', 'fullscreen-menu' ),
			'manage_options',
			'fem-license',
			array( $this, 'render_page' )
		);
	}

	public function enqueue_admin_styles( $hook ) {
		if ( 'settings_page_fem-license' !== $hook ) return;
		wp_enqueue_style( 'fem-admin', FEM_URL . 'assets/admin.css', array(), FEM_VERSION );
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) return;

		$active     = self::is_active();
		$saved_key  = esc_attr( get_option( 'fem_license_key', '' ) );
		$status_cls = $active ? 'fem-status--active' : 'fem-status--inactive';
		$status_txt = $active
			? esc_html__( 'Active', 'fullscreen-menu' )
			: esc_html__( 'Inactive', 'fullscreen-menu' );

		$saved = isset( $_GET['fem_saved'] ) ? sanitize_key( $_GET['fem_saved'] ) : null;
		?>
		<div class="wrap fem-license-wrap">

			<div class="fem-license-header">
				<img src="<?php echo esc_url( FEM_URL . 'assets/icon.svg' ); ?>" alt="" width="36" height="36">
				<h1><?php esc_html_e( 'Fullscreen Menu', 'fullscreen-menu' ); ?></h1>
			</div>

			<?php if ( '1' === $saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'License activated successfully.', 'fullscreen-menu' ); ?></p></div>
			<?php elseif ( '0' === $saved ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Invalid license key. Please check and try again.', 'fullscreen-menu' ); ?></p></div>
			<?php endif; ?>

			<div class="fem-license-card">
				<div class="fem-license-status <?php echo esc_attr( $status_cls ); ?>">
					<span class="fem-status-dot"></span>
					<?php echo $status_txt; ?>
				</div>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'fem_license_nonce', '_fem_nonce' ); ?>
					<input type="hidden" name="action" value="fem_save_license">

					<label for="fem_key"><?php esc_html_e( 'License Key', 'fullscreen-menu' ); ?></label>
					<input
						type="text"
						id="fem_key"
						name="fem_license_key"
						value="<?php echo $saved_key; ?>"
						placeholder="FEM-XXXXXXX-XXXXXXX-XXXXXXX-XXXXXXX"
						class="regular-text"
						autocomplete="off"
					>
					<?php submit_button( __( 'Save & Activate', 'fullscreen-menu' ) ); ?>
				</form>

				<div class="fem-license-info">
					<p><?php esc_html_e( 'Your license key is tied to this domain. Contact support if you need to transfer your license.', 'fullscreen-menu' ); ?></p>
					<p><strong><?php esc_html_e( 'Domain:', 'fullscreen-menu' ); ?></strong> <?php echo esc_html( parse_url( get_site_url(), PHP_URL_HOST ) ); ?></p>
				</div>

				<?php if ( defined( 'WP_DEBUG' ) && WP_DEBUG && current_user_can( 'manage_options' ) ) : ?>
					<details class="fem-debug">
						<summary><?php esc_html_e( 'Developer: expected key for this domain', 'fullscreen-menu' ); ?></summary>
						<code><?php echo esc_html( self::generate_key( get_site_url() ) ); ?></code>
					</details>
				<?php endif; ?>
			</div>

		</div>
		<?php
	}

	public function save_license() {
		if (
			! current_user_can( 'manage_options' ) ||
			! check_admin_referer( 'fem_license_nonce', '_fem_nonce' )
		) {
			wp_die( esc_html__( 'Unauthorized.', 'fullscreen-menu' ) );
		}

		$key = sanitize_text_field( wp_unslash( $_POST['fem_license_key'] ?? '' ) );
		update_option( 'fem_license_key', $key );

		$redirect = add_query_arg(
			array(
				'page'      => 'fem-license',
				'fem_saved' => self::validate( $key ) ? '1' : '0',
			),
			admin_url( 'options-general.php' )
		);

		wp_safe_redirect( $redirect );
		exit;
	}

	public function license_notice() {
		if ( self::is_active() ) return;

		// Don't show on the license page itself
		$screen = get_current_screen();
		if ( $screen && 'settings_page_fem-license' === $screen->id ) return;

		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'Fullscreen Menu is not activated. The widget will not render on the front end.', 'fullscreen-menu' ),
			esc_url( admin_url( 'options-general.php?page=fem-license' ) ),
			esc_html__( 'Enter license key →', 'fullscreen-menu' )
		);
	}
}
