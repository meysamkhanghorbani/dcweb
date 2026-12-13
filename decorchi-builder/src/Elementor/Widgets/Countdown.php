<?php
namespace Decorchi\Builder\Elementor\Widgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Timed offer banner. The timer is visual: real discounts must end on the server, so the "Discount rule" mode
 * reads the end date of a Decorchi Core discount rule and the banner always matches it.
 */
class Countdown extends Base {

	public function get_name() { return 'dcb_countdown'; }
	public function get_title() { return __( 'Countdown offer', 'decorchi-builder' ); }
	public function get_icon() { return 'eicon-countdown'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Offer', 'decorchi-builder' ) ) );
		$this->add_control( 'mode', array( 'label' => __( 'Timer', 'decorchi-builder' ), 'type' => Controls_Manager::SELECT, 'default' => 'fixed', 'options' => array( 'fixed' => __( 'Fixed end date', 'decorchi-builder' ), 'rule' => __( 'End date of a discount rule', 'decorchi-builder' ), 'evergreen' => __( 'Per-visitor countdown (restarts)', 'decorchi-builder' ) ) ) );
		$this->add_control( 'end', array( 'label' => __( 'Ends at (site time)', 'decorchi-builder' ), 'type' => Controls_Manager::DATE_TIME, 'condition' => array( 'mode' => 'fixed' ) ) );
		$rules = array();
		foreach ( get_posts( array( 'post_type' => 'dc_discount', 'post_status' => 'publish', 'numberposts' => 100 ) ) as $p ) {
			$rules[ $p->ID ] = $p->post_title;
		}
		$this->add_control( 'rule', array( 'label' => __( 'Discount rule', 'decorchi-builder' ), 'type' => Controls_Manager::SELECT, 'options' => array( '' => __( '— choose —', 'decorchi-builder' ) ) + $rules, 'condition' => array( 'mode' => 'rule' ), 'description' => __( 'Requires Decorchi Core.', 'decorchi-builder' ) ) );
		$this->add_control( 'hours', array( 'label' => __( 'Hours', 'decorchi-builder' ), 'type' => Controls_Manager::NUMBER, 'default' => 24, 'min' => 1, 'condition' => array( 'mode' => 'evergreen' ) ) );
		$this->add_control( 'title', array( 'label' => __( 'Headline', 'decorchi-builder' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Limited-time offer', 'decorchi-builder' ) ) );
		$this->add_control( 'text', array( 'label' => __( 'Text', 'decorchi-builder' ), 'type' => Controls_Manager::TEXTAREA ) );
		$this->add_control( 'btn', array( 'label' => __( 'Button text', 'decorchi-builder' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Shop the offer', 'decorchi-builder' ) ) );
		$this->add_control( 'url', array( 'label' => __( 'Button link', 'decorchi-builder' ), 'type' => Controls_Manager::URL ) );
		$this->add_control( 'expired', array( 'label' => __( 'Text when ended', 'decorchi-builder' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'This offer has ended.', 'decorchi-builder' ) ) );
		$this->end_controls_section();
	}

	private function end_ts( $s ) {
		if ( 'fixed' === $s['mode'] && ! empty( $s['end'] ) ) {
			try {
				return ( new \DateTime( $s['end'], wp_timezone() ) )->getTimestamp();
			} catch ( \Exception $e ) {
				return 0;
			}
		}
		if ( 'rule' === $s['mode'] && ! empty( $s['rule'] ) ) {
			$raw = json_decode( (string) get_post_meta( (int) $s['rule'], '_dc_rule', true ), true );
			if ( is_array( $raw ) && ! empty( $raw['end'] ) ) {
				try {
					return ( new \DateTime( $raw['end'] . ' 23:59:59', wp_timezone() ) )->getTimestamp();
				} catch ( \Exception $e ) {
					return 0;
				}
			}
		}
		return 0;
	}

	protected function render() {
		$s   = $this->get_settings_for_display();
		$end = $this->end_ts( $s );
		$ev  = 'evergreen' === $s['mode'] ? max( 1, (int) $s['hours'] ) : 0;
		if ( ! $end && ! $ev && ! $this->in_editor() ) {
			return;
		}
		echo '<div class="dcb-countdown" data-end="' . esc_attr( $end ) . '" data-ev="' . esc_attr( $ev ) . '" data-id="' . esc_attr( $this->get_id() ) . '" data-expired="' . esc_attr( $s['expired'] ) . '">';
		echo '<div class="dcb-cd-text">';
		if ( $s['title'] ) { echo '<h3>' . esc_html( $s['title'] ) . '</h3>'; }
		if ( $s['text'] ) { echo '<p>' . esc_html( $s['text'] ) . '</p>'; }
		echo '</div><div class="dcb-cd-clock" role="timer" aria-live="off">';
		foreach ( array( 'd' => __( 'days', 'decorchi-builder' ), 'h' => __( 'hours', 'decorchi-builder' ), 'm' => __( 'min', 'decorchi-builder' ), 's' => __( 'sec', 'decorchi-builder' ) ) as $k => $l ) {
			echo '<div><b data-u="' . esc_attr( $k ) . '">00</b><span>' . esc_html( $l ) . '</span></div>';
		}
		echo '</div>';
		if ( ! empty( $s['url']['url'] ) && $s['btn'] ) {
			$this->add_link_attributes( 'btn', $s['url'] );
			echo '<a class="dc-btn dc-btn--neon" ' . $this->get_render_attribute_string( 'btn' ) . '>' . esc_html( $s['btn'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>';
	}
}
