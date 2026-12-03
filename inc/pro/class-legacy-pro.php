<?php
/**
 * Retires the separate Style Kits Pro plugin, whose features now ship in Style Kits.
 *
 * Loaded from the main plugin file, before `plugins_loaded`, so it can stop
 * Pro from booting in the same request.
 *
 * @package Analog\Pro
 * @since 2.8.0
 */

namespace Analog\Pro;

defined( 'ABSPATH' ) || exit;

/**
 * Stops and deactivates old Style Kits Pro, then tells the admin once.
 */
final class Legacy_Pro {
	/**
	 * Option (site option on multisite network deactivation) that queues the notice.
	 */
	const NOTICE_OPTION = 'ang_pro_merged_notice';

	/**
	 * Whether the notice was printed on this page load.
	 *
	 * @var bool
	 */
	public static $notice_shown = false;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'plugins_loaded', array( __CLASS__, 'stop' ), 1 );
		add_action( 'admin_init', array( __CLASS__, 'deactivate' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'network_admin_notices', array( __CLASS__, 'notice' ) );
	}

	/**
	 * Whether any Style Kits Pro version was loaded in this request.
	 *
	 * Every Pro release defines ANG_PRO_PLUGIN_BASE in its main file.
	 *
	 * @return bool
	 */
	private static function pro_loaded(): bool {
		return defined( 'ANG_PRO_PLUGIN_BASE' );
	}

	/**
	 * Keep Pro from booting. Every Pro release loads itself through
	 * `ang_pro_load_plugin` on `plugins_loaded`.
	 *
	 * @return void
	 */
	public static function stop() {
		if ( ! self::pro_loaded() ) {
			return;
		}

		remove_action( 'plugins_loaded', 'ang_pro_load_plugin' );
		remove_action( 'admin_notices', 'ang_pro_fail_load' );
	}

	/**
	 * Deactivate Pro silently (no deactivation hooks), network-wide if it is network active.
	 *
	 * Runs again if someone reactivates Pro.
	 *
	 * @return void
	 */
	public static function deactivate() {
		if ( ! self::pro_loaded() ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$plugin  = ANG_PRO_PLUGIN_BASE;
		$network = is_multisite() && is_plugin_active_for_network( $plugin );

		if ( ! $network && ! is_plugin_active( $plugin ) ) {
			return;
		}

		deactivate_plugins( $plugin, true, $network );

		// Pro's Freemius adds links (e.g. "Activate License") later in this admin_init; drop them after it runs.
		add_action( 'admin_init', array( __CLASS__, 'remove_action_links' ), PHP_INT_MAX );

		if ( $network ) {
			update_site_option( self::NOTICE_OPTION, 1 );
		} else {
			update_option( self::NOTICE_OPTION, 1, false );
		}
	}

	/**
	 * Keep only WordPress's own links (Activate, Delete) on the Pro row for the
	 * request that deactivated it, since Pro's code already loaded in that request.
	 *
	 * @return void
	 */
	public static function remove_action_links() {
		remove_all_filters( 'plugin_action_links_' . ANG_PRO_PLUGIN_BASE );
		remove_all_filters( 'network_admin_plugin_action_links_' . ANG_PRO_PLUGIN_BASE );
	}

	/**
	 * One-time notice on the Plugins screen.
	 *
	 * @return void
	 */
	public static function notice() {
		$screen = get_current_screen();

		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'plugins-network' ), true ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$site    = (bool) get_option( self::NOTICE_OPTION );
		$network = is_multisite() && (bool) get_site_option( self::NOTICE_OPTION );

		if ( ! $site && ! $network ) {
			return;
		}

		if ( $site ) {
			delete_option( self::NOTICE_OPTION );
		}

		if ( $network ) {
			delete_site_option( self::NOTICE_OPTION );
		}

		self::$notice_shown = true;

		printf(
			'<div class="notice notice-info is-dismissible"><p><strong>%1$s</strong> %2$s</p><p><strong>%3$s</strong> %4$s</p></div>',
			esc_html__( 'Style Kits Pro has been deactivated.', 'analogwp-templates' ),
			esc_html__( 'All of its features are now part of Style Kits, so you can safely delete the Pro plugin.', 'analogwp-templates' ),
			esc_html( self::sunset_headline() ),
			esc_html( self::sunset_details() )
		);
	}

	/**
	 * Sunset sentence, matching Analog\Sunset::headline().
	 *
	 * @return string
	 */
	private static function sunset_headline() {
		if ( ang_library_retired() ) {
			/* translators: %s: date the cloud library was retired. */
			return sprintf( __( 'The Style Kits cloud library was retired on %s.', 'analogwp-templates' ), ang_library_sunset_date() );
		}

		/* translators: %s: date the cloud library is retired. */
		return sprintf( __( 'The Style Kits cloud library will be retired on %s.', 'analogwp-templates' ), ang_library_sunset_date() );
	}

	/**
	 * Follow-up sentence, matching Analog\Sunset::details().
	 *
	 * @return string
	 */
	private static function sunset_details() {
		if ( ang_library_retired() ) {
			return __( 'Your imported templates, blocks, patterns and Style Kits keep working.', 'analogwp-templates' );
		}

		return __( 'Until then you can keep importing templates, blocks, patterns and Style Kits. Anything you\'ve already imported stays on your site and keeps working after that date.', 'analogwp-templates' );
	}
}
