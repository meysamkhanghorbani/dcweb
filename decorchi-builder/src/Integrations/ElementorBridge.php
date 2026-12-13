<?php
namespace Decorchi\Builder\Integrations;

use Decorchi\Builder\Home\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Registers every registry section as an Elementor widget.
 */
class ElementorBridge {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action(
			'elementor/widgets/register',
			array( __CLASS__, 'register_widgets' ),
			20
		);
	}

	/**
	 * Register one widget per registered section.
	 *
	 * @param object $manager Elementor widgets manager.
	 * @return void
	 */
	public static function register_widgets( $manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}

		foreach ( Registry::all() as $type => $definition ) {
			if ( empty( $definition['render'] ) ) {
				continue;
			}

			$manager->register(
				new ElementorSection(
					array(),
					array( 'dcb_type' => $type )
				)
			);
		}
	}
}