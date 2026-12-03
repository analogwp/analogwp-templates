<?php
/**
 * Features that used to ship in Style Kits Pro.
 *
 * Ported from Style Kits Pro 2.3.0 (never released on its own). Option keys,
 * control IDs, widget and tag names are unchanged, so existing settings and
 * content keep working.
 *
 * @package Analog\Pro
 * @since 2.8.0
 */

namespace Analog\Pro;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the former Pro features.
 */
final class Features {
	/**
	 * Boot the features.
	 *
	 * @return void
	 */
	public static function load() {
		// Old Style Kits Pro is still set to boot (or already booted) in this request,
		// e.g. a build Legacy_Pro::stop() didn't catch; let it run alone until it is deactivated.
		if ( has_action( 'plugins_loaded', 'ang_pro_load_plugin' ) || class_exists( '\AnalogPRO\Plugin', false ) ) {
			return;
		}

		$dir = ANG_PLUGIN_DIR . 'inc/pro/';

		require_once $dir . 'elementor/sections/global-colors.php';
		require_once $dir . 'elementor/sections/global-fonts.php';
		require_once $dir . 'elementor/sections/global-form.php';
		require_once $dir . 'elementor/sections/global-shadows.php';
		require_once $dir . 'elementor/sections/background-color-classes.php';
		require_once $dir . 'elementor/sections/shortcuts.php';
		require_once $dir . 'elementor/sections/page-tools.php';
		require_once $dir . 'elementor/sections/custom-container-spacing.php';

		require_once $dir . 'elementor/Elementor.php';

		require_once $dir . 'settings/role-rest-access.php';

		add_action( 'init', array( __CLASS__, 'admin_includes' ) );
		add_action( 'elementor/editor/before_enqueue_scripts', array( __CLASS__, 'enqueue_editor_styles' ) );
		add_action( 'elementor/preview/enqueue_styles', array( __CLASS__, 'enqueue_editor_styles' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widgets' ) );
	}

	/**
	 * Admin-only settings screens.
	 *
	 * @return void
	 */
	public static function admin_includes() {
		if ( ! is_admin() ) {
			return;
		}

		$dir = ANG_PLUGIN_DIR . 'inc/pro/settings/';

		require_once $dir . 'settings-helpers.php';
		require_once $dir . 'role-manager.php';
		require_once $dir . 'manage-sk-panels.php';
	}

	/**
	 * Editor and preview styles.
	 *
	 * @return void
	 */
	public static function enqueue_editor_styles() {
		wp_enqueue_style( 'ang-pro-elementor', ANG_PLUGIN_URL . 'assets/pro/css/elementor.css', array( 'dashicons' ), filemtime( ANG_PLUGIN_DIR . 'assets/pro/css/elementor.css' ) );
	}

	/**
	 * Register the Kit Switcher widget.
	 *
	 * @return void
	 */
	public static function register_widgets() {
		require_once ANG_PLUGIN_DIR . 'inc/pro/elementor/widgets/kit-switcher/kit-switcher.php';

		\Elementor\Plugin::$instance->widgets_manager->register( new Elementor\Widget\Kit_Switcher() );
	}
}
