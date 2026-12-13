<?php
namespace Decorchi\Builder\Elementor\Widgets;

defined( 'ABSPATH' ) || exit;

/** Shared bits for Decorchi widgets. */
abstract class Base extends \Elementor\Widget_Base {

	public function get_categories() {
		return array( 'decorchi' );
	}

	public function get_style_depends() {
		return array( 'dcb-builder' );
	}

	public function get_script_depends() {
		return array( 'dcb-builder' );
	}

	protected function in_editor() {
		return class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor && \Elementor\Plugin::$instance->editor->is_edit_mode();
	}

	protected function title_html( $s, $key = 'title' ) {
		if ( ! empty( $s[ $key ] ) ) {
			echo '<h2 class="dcb-title">' . esc_html( $s[ $key ] ) . '</h2>';
		}
	}
}
