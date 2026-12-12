<?php
namespace Decorchi\Builder\Elementor\Widgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/** Reward bar: "Spend X more to get the prize", based on the current cart subtotal (updates when the cart changes). */
class Reward extends Base {

	public function get_name() { return 'dcb_reward'; }
	public function get_title() { return __( 'Reward progress', 'decorchi-builder' ); }
	public function get_icon() { return 'eicon-progress-tracker'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Reward', 'decorchi-builder' ) ) );
		$this->add_control( 'threshold', array( 'label' => __( 'Cart total needed', 'decorchi-builder' ), 'type' => Controls_Manager::NUMBER, 'default' => 1000000, 'min' => 1 ) );
		$this->add_control( 'prize', array( 'label' => __( 'Prize', 'decorchi-builder' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'a free gift', 'decorchi-builder' ) ) );
		$this->add_control( 'url', array( 'label' => __( 'Link (optional)', 'decorchi-builder' ), 'type' => Controls_Manager::URL ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$thr = max( 1, (float) $s['threshold'] );
		$sub = ( function_exists( 'WC' ) && WC()->cart ) ? (float) WC()->cart->get_subtotal() : 0.0;
		$pct = (int) min( 100, round( $sub / $thr * 100 ) );
		echo '<div class="dcb-reward" data-threshold="' . esc_attr( $thr ) . '"><div class="dcb-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( $pct ) . '"><i style="width:' . esc_attr( $pct ) . '%"></i></div><p>';
		if ( $sub >= $thr ) {
			/* translators: %s: prize */
			echo esc_html( sprintf( __( 'You unlocked %s!', 'decorchi-builder' ), $s['prize'] ) );
		} else {
			/* translators: 1: amount, 2: prize */
			echo wp_kses_post( sprintf( __( 'Add %1$s more to get %2$s', 'decorchi-builder' ), wc_price( $thr - $sub ), esc_html( $s['prize'] ) ) );
		}
		echo '</p></div>';
	}
}
