<?php
/**
 * Applies User Roles settings to Style Kits REST routes.
 *
 * @package Analog\Pro\Settings
 * @subpackage Analog/Admin
 */

namespace Analog\Pro\Settings;

use Analog\Options;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Check if a User Roles setting includes the current user's role.
 *
 * @param string $option Setting name.
 *
 * @return bool
 */
function is_current_role_restricted( $option ) {
	$roles = Options::get_instance()->get( $option );

	if ( ! is_array( $roles ) ) {
		return false;
	}

	foreach ( wp_get_current_user()->roles as $role ) {
		if ( isset( $roles[ $role ] ) && '1' === $roles[ $role ] ) {
			return true;
		}
	}

	return false;
}

/**
 * Block Style Kits REST routes that the current user's role is restricted from.
 *
 * Dashboard and Elementor editor share some routes, so each setting only blocks
 * the operations of its own screen, and a role with both loses all routes.
 *
 * @param mixed            $result  Response to replace the requested version with.
 * @param \WP_REST_Server  $server  Server instance.
 * @param \WP_REST_Request $request Request used to generate the response.
 *
 * @return mixed
 */
function restrict_rest_routes( $result, $server, $request ) {
	$route = strtolower( untrailingslashit( $request->get_route() ) );

	if ( null !== $result || 0 !== strpos( $route, '/agwp/v1/' ) || current_user_can( 'manage_options' ) ) {
		return $result;
	}

	$dashboard = is_current_role_restricted( 'library_dashboard_roles' );
	$editor    = is_current_role_restricted( 'library_editor_roles' );

	if ( ! $dashboard && ! $editor ) {
		return $result;
	}

	$is_library_block = '/agwp/v1/blocks/insert' === $route && 'library' === $request->get_param( 'method' );
	$is_editor_block  = '/agwp/v1/blocks/insert' === $route && 'library' !== $request->get_param( 'method' );

	if (
		( $dashboard && $editor ) ||
		// The library's Styles tab is on both screens, so either setting blocks Style Kit imports.
		'/agwp/v1/import/kit' === $route ||
		( $dashboard && ( $is_library_block || '/agwp/v1/import/elementor/direct' === $route ) ) ||
		( $editor && ( $is_editor_block || '/agwp/v1/import/elementor' === $route || '/agwp/v1/tokens/save' === $route ) )
	) {
		return new WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to do that.', 'analogwp-templates' ),
			array( 'status' => 403 )
		);
	}

	return $result;
}

add_filter( 'rest_pre_dispatch', __NAMESPACE__ . '\restrict_rest_routes', 10, 3 );
