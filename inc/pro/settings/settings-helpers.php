<?php
/**
 * Settings helpers.
 *
 * @package Analog\Pro\Settings
 */

namespace Analog\Pro\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Get Current User Roles.
 *
 * @return array
 * @since 1.0.3
 */
function get_user_roles() {
	if ( ! function_exists( 'get_editable_roles' ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
	}
	$roles = array();
	foreach ( \get_editable_roles() as $role_slug => $role_data ) {
		$roles[ $role_slug ] = $role_data['name'];
	}
	return $roles;
}
