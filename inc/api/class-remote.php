<?php
/**
 * APIs.
 *
 * @package AnalogWP
 */

namespace Analog\API;

use \Analog\Base;
use Analog\Options;
use Analog\Utils;

defined( 'ABSPATH' ) || exit;

/**
 * Handle Remote API requests.
 *
 * @package Analog\API
 */
class Remote extends Base {
	/**
	 * Default library API host. Change with the `analog/api/store_url` filter.
	 */
	const STORE_URL = 'https://preview.analogwp.com/';

	/**
	 * Common API call args.
	 *
	 * @var array
	 */
	public static $api_call_args = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'ang_loaded_templates', array( $this, 'set_templates_info' ) );

		self::$api_call_args = array(
			'plugin_version' => ANG_VERSION,
			'url'            => home_url(),
		);
	}

	/**
	 * Transient key for library data, changes if container experiment is active.
	 *
	 * @return string
	 */
	public static function transient_key() {
		$key = 'analogwp_template_info';

		if ( Utils::is_container() ) {
			$key .= '_v3';
		}

		return $key;
	}

	/**
	 * Full URL for a library API route.
	 *
	 * @param string $route Route under wp-json/analogwp/, e.g. `v1/blocks/12`.
	 * @return string
	 */
	public static function url( $route ) {
		/**
		 * Filters the library API host.
		 *
		 * @param string $store_url Base URL, with trailing slash.
		 */
		$store_url = apply_filters( 'analog/api/store_url', self::STORE_URL ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores

		return trailingslashit( $store_url ) . 'wp-json/analogwp/' . $route;
	}

	/**
	 * Library listing with no items, served once the library is retired.
	 *
	 * @return array
	 */
	public static function empty_library() {
		return array(
			'timestamp' => time(),
			'library'   => array(
				'templates'     => array(),
				'blocks'        => array(),
				'stylekits'     => array(),
				'template_kits' => array(),
			),
		);
	}

	/**
	 * Error returned for imports once the library is retired.
	 *
	 * @return \WP_Error
	 */
	public static function retired_error() {
		return new \WP_Error( 'library_retired', \Analog\Sunset::headline() );
	}

	/**
	 * Returns API endpoint for remote library, changes if container experiment is active.
	 *
	 * @return string
	 */
	public static function api_endpoint() {
		return self::url( Utils::is_container() ? 'v3/info/' : 'v2/info/' );
	}

	/**
	 * Retrieve template library and save as a transient.
	 *
	 * @param boolean $force_update Force new info from remote API.
	 * @return void
	 */
	public static function set_templates_info( $force_update = false ) {
		if ( ang_library_retired() ) {
			delete_transient( self::transient_key() );
			return;
		}

		$transient = get_transient( self::transient_key() );

		if ( ! $transient || $force_update ) {
			$info = self::request_remote_templates_info( $force_update );
			set_transient( self::transient_key(), $info, DAY_IN_SECONDS );
		}
	}

	/**
	 * Get template info.
	 *
	 * @param boolean $force_update Force new info from remote API.
	 *
	 * @return array
	 */
	public function get_templates_info( $force_update = false ) {
		if ( ang_library_retired() ) {
			return self::empty_library();
		}

		if ( ! get_transient( self::transient_key() ) || $force_update ) {
			self::set_templates_info( true );
		}
		return get_transient( self::transient_key() );
	}

	/**
	 * Fetch remote template library info.
	 *
	 * @param boolean $force_update Force update.
	 * @return array $response AnalogWP Templates library.
	 */
	public static function request_remote_templates_info( $force_update ) {
		global $wp_version;

		if ( ang_library_retired() ) {
			return self::empty_library();
		}

		$body_args = apply_filters( 'analog/api/get_templates/body_args', self::$api_call_args ); // @codingStandardsIgnoreLine

		if ( $force_update ) {
			$body_args['force_update'] = $force_update;
		}

		$request = wp_remote_get(
			self::api_endpoint(),
			array(
				'timeout'    => $force_update ? 25 : 10,
				'user-agent' => 'WordPress/' . $wp_version . '; ' . home_url(),
				'body'       => $body_args,
			)
		);

		return json_decode( wp_remote_retrieve_body( $request ), true );
	}

	/**
	 * Get Block content.
	 *
	 * @param int      $block_id    Block ID.
	 * @param string   $license     Unused, kept for compatibility.
	 * @param string   $method      Whether being imported from Elementor, or library.
	 * @param int|bool $site_id     Site ID to fetch Remote template from.
	 * @return mixed|\WP_Error
	 */
	public function get_block_content( $block_id, $license, $method, $site_id ) {
		if ( ang_library_retired() ) {
			return self::retired_error();
		}

		$block_id = absint( $block_id );
		$url      = self::url( ( Utils::is_container() ? 'v1/patterns/' : 'v1/blocks/' ) . $block_id );

		$body_args = apply_filters( 'analog/api/get_block_content/body_args', self::$api_call_args ); // @codingStandardsIgnoreLine
		$body_args = array_merge(
			$body_args,
			array(
				'url'     => home_url(),
				'method'  => $method,
				'site_id' => $site_id,
			)
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 40,
				'body'    => $body_args,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$response_code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $response_code ) {
			$error = json_decode( wp_remote_retrieve_body( $response ), true );

			return new \WP_Error( $error['code'], $error['message'] );
		}

		$block_content = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( isset( $block_content['error'] ) ) {
			return new \WP_Error( 'response_error', $block_content['error'] );
		}

		if ( empty( $block_content['content'] ) ) {
			return new \WP_Error( 'block_data_error', 'An invalid data was returned.' );
		}

		return $block_content;
	}

	/**
	 * Get Style Kit tokens data from remote server.
	 *
	 * @since 1.3.4
	 * @param array $kit Style Kit details.
	 *
	 * @return array|mixed|object
	 */
	public function get_stylekit_data( $kit ) {
		if ( ang_library_retired() ) {
			return self::retired_error();
		}

		$url = self::url( 'v2/stylekits/' . absint( $kit['id'] ) );

		global $wp_version;
		$body_args = apply_filters( 'analog/api/get_stylekits_data/body_args', self::$api_call_args ); // @codingStandardsIgnoreLine
		$body_args = array_merge(
			$body_args,
			array(
				'url'     => home_url(),
				'site_id' => $kit['site_id'],
			)
		);

		$request = wp_remote_get(
			$url,
			array(
				'timeout'    => 10,
				'user-agent' => 'WordPress/' . $wp_version . '; ' . home_url(),
				'body'       => $body_args,
			)
		);

		if ( is_wp_error( $request ) ) {
			return new \WP_Error( 'kit_remote_error', $request->get_error_messages() );
		}

		return json_decode( wp_remote_retrieve_body( $request ), true );
	}

	/**
	 * Get a single template content.
	 *
	 * @param int      $template_id Template ID.
	 * @param string   $license Unused, kept for compatibility.
	 * @param string   $method Whether being imported from Elementor, library, or page.
	 * @param int|bool $site_id Site ID to fetch Remote template from.
	 * @return mixed|\WP_Error
	 */
	public function get_template_content( $template_id, $license, $method = 'elementor', $site_id = false ) {
		if ( ang_library_retired() ) {
			return self::retired_error();
		}

		$url = self::url( 'v1/templates/' . absint( $template_id ) );

		$body_args = apply_filters( 'analog/api/get_template_content/body_args', self::$api_call_args ); // @codingStandardsIgnoreLine
		$body_args = array_merge(
			$body_args,
			array(
				'url'     => home_url(),
				'method'  => $method,
				'site_id' => $site_id,
			)
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 40,
				'body'    => $body_args,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$response_code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $response_code ) {
			$error = json_decode( wp_remote_retrieve_body( $response ), true );

			return new \WP_Error( $error['code'], $error['message'] );
		}

		$template_content = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( isset( $template_content['error'] ) ) {
			return new \WP_Error( 'response_error', $template_content['error'] );
		}

		if ( empty( $template_content['data'] ) && empty( $template_content['content'] ) ) {
			return new \WP_Error( 'template_data_error', 'An invalid data was returned.' );
		}

		return $template_content;
	}

}

new Remote();
