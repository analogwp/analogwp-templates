<?php
/**
 * @package Analog
 */

namespace Analog\Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Google_Fonts.
 *
 * Adds Google Fonts that Elementor does not list yet. The list ships with the
 * plugin in google-fonts.json.
 *
 * @since 1.6.0
 */
class Google_Fonts {
	/**
	 * Bundled list of font family names.
	 */
	const FILE = __DIR__ . '/google-fonts.json';

	/**
	 * Registers functionality through WordPress hooks.
	 *
	 * @since 1.8.0
	 */
	public function register() {
		add_filter( 'elementor/fonts/additional_fonts', array( $this, 'add_fonts_to_elementor' ) );
	}

	/**
	 * Font family names from the bundled list.
	 *
	 * @return string[]
	 */
	public static function get_fonts() {
		static $fonts = null;

		if ( null === $fonts ) {
			$data  = is_readable( self::FILE ) ? json_decode( (string) file_get_contents( self::FILE ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$fonts = is_array( $data ) ? array_filter( $data, 'is_string' ) : array();
		}

		return $fonts;
	}

	/**
	 * Add the bundled Google Fonts to Elementor.
	 *
	 * @param array $additional_fonts Fonts keyed by family name.
	 *
	 * @since 1.8.0
	 * @return array
	 */
	public function add_fonts_to_elementor( $additional_fonts ) {
		$fonts = self::get_fonts();

		if ( $fonts ) {
			$additional_fonts = array_merge( $additional_fonts, array_fill_keys( $fonts, 'googlefonts' ) );
		}

		return $additional_fonts;
	}
}
