<?php
/**
 * Analog General >> Manage SK Panels Subtab.
 *
 * @package Analog\Pro\Settings
 * @subpackage Analog/Admin
 */

namespace Analog\Pro\Settings;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Analog\Settings\Admin_Settings' ) && ! class_exists( '\Analog\Settings\General' ) ) {
	return;
}

/**
 * Manage SK Panels Subtab Settings.
 */
class Manage_SK_Panels {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'ang_get_sections_general', array( $this, 'update_sections' ) );
		add_filter( 'ang_get_settings_general', array( $this, 'get_settings' ) );
	}

	/**
	 * Update sections array.
	 *
	 * @param array $sections Sections array data.
	 * @return array
	 */
	public function update_sections( $sections ) {
		$sections['manage_sk_panels'] = __( 'Deactivate SK Panels', 'analogwp-templates' );
		return $sections;
	}

	/**
	 * Get settings array.
	 *
	 * @param array $settings Settings.
	 * @return array
	 */
	public function get_settings( $settings = array() ) {
		global $ang_current_section;

		if ( 'manage_sk_panels' === $ang_current_section ) {
			$settings = array(
				array(
					'title' => __( 'Deactivate Style Kits panels', 'analogwp-templates' ),
					'desc'  => sprintf(
						'%1$s <a href="https://analogwp.com/docs/selectively-deactivate-disable-style-kit-panels/" target="_blank">%2$s</a>',
						__( 'Below you can manage the visibility of each Style Kits panel individually. Any existing values in a disabled Style Kit panel will lose its values.', 'analogwp-templates' ),
						__( 'Learn more', 'analogwp-templates' ),
					),
					'class' => 'ang-manage-sk-heading',
					'type'  => 'content',
					'id'    => 'ang-manage-sk',
				),
				array(
					'type' => 'title',
					'id'   => 'ang_sk_panels',
				),
				array(
					'title'   => '',
					'id'      => 'manage_sk_panels',
					'default' => true,
					'type'    => 'multi-checkbox',
					'options' => array(
						'global_colors'         => __( 'Style Kit Colors', 'analogwp-templates' ),
						'global_fonts'          => __( 'Style Kit Fonts', 'analogwp-templates' ),
						'bg_color_classes'      => __( 'Background Color Classes', 'analogwp-templates' ),
						'button_sizes'          => __( 'Button Sizes', 'analogwp-templates' ),
						'heading_sizes'         => __( 'Typographic Sizes', 'analogwp-templates' ),
						'forms'                 => __( 'Elementor Forms', 'analogwp-templates' ),
						'shadows'               => __( 'Shadows', 'analogwp-templates' ),
						'container_spacing'     => __( 'Container Spacing', 'analogwp-templates' ),
						'tools'                 => __( 'Manage Style Kit', 'analogwp-templates' ),
						// Legacy features - to be removed.
						'column_gaps'           => __( 'Column Gaps (Legacy)', 'analogwp-templates' ),
						'outer_section_padding' => __( 'Outer Section Padding (Legacy)', 'analogwp-templates' ),
						'accent_colors'         => __( 'Accent Colors (Legacy)', 'analogwp-templates' ),

					),
				),
				array(
					'type' => 'sectionend',
					'id'   => 'ang_sk_panels',
				),
				array(
					/* translators: 1: opening link tag to the User Roles tab, 2: closing link tag. */
					'desc'  => sprintf( __( 'If you are looking to hide Style Kits for your clients, you can also make use of the %1$sUser Roles Management%2$s.', 'analogwp-templates' ), '<a href="' . admin_url( 'admin.php?page=ang-settings&tab=uroles' ) . '">', '</a>' ),
					'class' => 'ang-manage-sk-notice',
					'type'  => 'content',
					'id'    => 'ang-manage-sk-notice',
				),
			);
		}
		return $settings;
	}
}

new Manage_SK_Panels();
