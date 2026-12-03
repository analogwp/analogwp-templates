<?php
/**
 * Cloud library sunset.
 *
 * @package Analog
 * @since 2.8.0
 */

namespace Analog;

use Analog\Admin\Notice;
use Analog\Pro\Legacy_Pro;

defined( 'ABSPATH' ) || exit;

/**
 * Tells admins when the cloud library will be retired.
 */
final class Sunset {
	/**
	 * Notice slug, also the per-user dismissal key.
	 */
	const NOTICE = 'library_sunset';

	/**
	 * Notice slug after the library is retired, so admins see the change once.
	 */
	const NOTICE_RETIRED = 'library_retired';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_filter( 'analog_admin_notices', array( __CLASS__, 'add_notice' ) );
	}

	/**
	 * Add the dismissible sunset notice.
	 *
	 * @param array $notices Notices.
	 * @return array
	 */
	public static function add_notice( $notices ) {
		$notices[] = new Notice(
			ang_library_retired() ? self::NOTICE_RETIRED : self::NOTICE,
			array(
				'type'            => Notice::TYPE_INFO,
				'dismissible'     => true,
				'active_callback' => array( __CLASS__, 'show_notice' ),
				'content'         => array( __CLASS__, 'notice_content' ),
			)
		);

		return $notices;
	}

	/**
	 * Show on the Dashboard, Plugins and Style Kits screens, to admins.
	 *
	 * Not on the Library page, which shows the same message in its own banner.
	 *
	 * @param string $hook_suffix Current admin screen hook.
	 * @return bool
	 */
	public static function show_notice( $hook_suffix ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}

		// The Pro deactivation notice already gives the date on this page load.
		if ( Legacy_Pro::$notice_shown ) {
			return false;
		}

		return in_array( $hook_suffix, array( 'index.php', 'plugins.php' ), true )
			|| 0 === strpos( $hook_suffix, 'style-kits_page_' );
	}

	/**
	 * Notice HTML.
	 *
	 * @return string
	 */
	public static function notice_content() {
		return sprintf(
			'<p><strong>%1$s</strong> %2$s</p>',
			esc_html( self::headline() ),
			esc_html( self::details() )
		);
	}

	/**
	 * One-line sunset message, also used by the library banner.
	 *
	 * @return string
	 */
	public static function headline() {
		if ( ang_library_retired() ) {
			return sprintf(
				/* translators: %s: date the cloud library was retired. */
				__( 'The Style Kits cloud library was retired on %s.', 'analogwp-templates' ),
				ang_library_sunset_date()
			);
		}

		return sprintf(
			/* translators: %s: date the cloud library is retired. */
			__( 'The Style Kits cloud library will be retired on %s.', 'analogwp-templates' ),
			ang_library_sunset_date()
		);
	}

	/**
	 * Second sentence of the notice.
	 *
	 * @return string
	 */
	public static function details() {
		if ( ang_library_retired() ) {
			return __( 'Your imported templates, blocks, patterns and Style Kits keep working.', 'analogwp-templates' );
		}

		return __( 'Until then you can keep importing templates, blocks, patterns and Style Kits. Anything you\'ve already imported stays on your site and keeps working after that date.', 'analogwp-templates' );
	}
}
