<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * GitHub Releases update checker.
 *
 * Set GITHUB_REPO to your repository slug (e.g. 'emerga-media/fullscreen-menu-plugin')
 * once the repository is live. Updates will then appear in the WP Plugins screen automatically.
 *
 * Releases must be tagged as 'v1.0.0' (with 'v' prefix) on GitHub.
 * The release ZIP must be a valid WordPress plugin package.
 */
class FEM_Updater {

	/** @var string GitHub repository slug. Leave empty until repo is set up. */
	private const GITHUB_REPO = 'emerga-media/fullscreen-menu-plugin'; // e.g. 'emerga-media/fullscreen-menu-plugin'

	/** Transient key for caching the release data. */
	private const CACHE_KEY = 'fem_github_release';

	/** Cache lifetime in seconds. */
	private const CACHE_TTL = 6 * HOUR_IN_SECONDS;

	public function __construct() {
		// Skip if repo not configured yet
		if ( empty( self::GITHUB_REPO ) ) return;

		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_for_update' ) );
		add_filter( 'plugins_api',                           array( $this, 'plugin_info' ), 20, 3 );
		add_action( 'upgrader_process_complete',             array( $this, 'clear_cache' ), 10, 2 );
	}

	/**
	 * Fetches the latest release from GitHub, with transient caching.
	 */
	private function get_release() {
		$cached = get_transient( self::CACHE_KEY );
		if ( false !== $cached ) return $cached;

		$response = wp_remote_get(
			'https://api.github.com/repos/' . self::GITHUB_REPO . '/releases/latest',
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept'     => 'application/vnd.github.v3+json',
					'User-Agent' => 'FEM-Updater/' . FEM_VERSION,
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			// Cache the failure briefly so we don't hammer the API on every page load
			set_transient( self::CACHE_KEY, null, 30 * MINUTE_IN_SECONDS );
			return null;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ) );

		if ( empty( $data->tag_name ) ) {
			set_transient( self::CACHE_KEY, null, 30 * MINUTE_IN_SECONDS );
			return null;
		}

		// Find the plugin zip asset (prefer explicit .zip over GitHub's zipball)
		$zip_url = ! empty( $data->zipball_url ) ? $data->zipball_url : '';
		if ( ! empty( $data->assets ) ) {
			foreach ( $data->assets as $asset ) {
				if ( isset( $asset->browser_download_url ) && str_ends_with( $asset->browser_download_url, '.zip' ) ) {
					$zip_url = $asset->browser_download_url;
					break;
				}
			}
		}

		$release = (object) array(
			'version'   => ltrim( $data->tag_name, 'v' ),
			'zip_url'   => $zip_url,
			'changelog' => isset( $data->body ) ? $data->body : '',
			'published' => isset( $data->published_at ) ? $data->published_at : '',
		);

		set_transient( self::CACHE_KEY, $release, self::CACHE_TTL );
		return $release;
	}

	/**
	 * Injects update info into the WordPress update transient when a newer version exists.
	 */
	public function check_for_update( $transient ) {
		if ( empty( $transient->checked ) ) return $transient;

		$release = $this->get_release();
		if ( ! $release ) return $transient;

		if ( version_compare( $release->version, FEM_VERSION, '>' ) ) {
			$plugin_file = plugin_basename( FEM_FILE );
			$transient->response[ $plugin_file ] = (object) array(
				'slug'        => 'fullscreen-menu-plugin',
				'plugin'      => $plugin_file,
				'new_version' => $release->version,
				'url'         => 'https://github.com/' . self::GITHUB_REPO,
				'package'     => $release->zip_url,
			);
		}

		return $transient;
	}

	/**
	 * Provides plugin info for the "View version details" popup in the admin.
	 */
	public function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action ) return $result;
		if ( empty( $args->slug ) || 'fullscreen-menu-plugin' !== $args->slug ) return $result;

		$release = $this->get_release();
		if ( ! $release ) return $result;

		return (object) array(
			'name'          => 'Fullscreen Elementor Menu',
			'slug'          => 'fullscreen-menu-plugin',
			'version'       => $release->version,
			'author'        => '<a href="https://emerga.de">Emerga Media</a>',
			'last_updated'  => $release->published,
			'sections'      => array(
				'changelog' => nl2br( esc_html( $release->changelog ) ),
			),
			'download_link' => $release->zip_url,
		);
	}

	/**
	 * Clears the cached release data after a plugin update.
	 */
	public function clear_cache( $upgrader, $options ) {
		if (
			'update' === $options['action'] &&
			'plugin' === $options['type'] &&
			isset( $options['plugins'] ) &&
			in_array( plugin_basename( FEM_FILE ), $options['plugins'], true )
		) {
			delete_transient( self::CACHE_KEY );
		}
	}
}
