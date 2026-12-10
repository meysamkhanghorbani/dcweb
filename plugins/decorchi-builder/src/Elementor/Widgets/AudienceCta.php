<?php
namespace Decorchi\Builder\Elementor\Widgets;

use Elementor\Controls_Manager;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

/** Call to action that changes by visitor type: guest, customer, partner, company member, or anyone. */
class AudienceCta extends Base {

	public function get_name() { return 'dcb_audience_cta'; }
	public function get_title() { return __( 'Audience call to action', 'decorchi-builder' ); }
	public function get_icon() { return 'eicon-call-to-action'; }

	private function audiences() {
		return array( 'guest' => __( 'Guest (not signed in)', 'decorchi-builder' ), 'customer' => __( 'Customer', 'decorchi-builder' ), 'partner' => __( 'Partner', 'decorchi-builder' ), 'company' => __( 'Company member', 'decorchi-builder' ), 'any' => __( 'Everyone (fallback)', 'decorchi-builder' ) );
	}

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Blocks', 'decorchi-builder' ) ) );
		$r = new Repeater();
		$r->add_control( 'aud', array( 'label' => __( 'Show to', 'decorchi-builder' ), 'type' => Controls_Manager::SELECT, 'default' => 'guest', 'options' => $this->audiences() ) );
		$r->add_control( 'title', array( 'label' => __( 'Headline', 'decorchi-builder' ), 'type' => Controls_Manager::TEXT ) );
		$r->add_control( 'text', array( 'label' => __( 'Text', 'decorchi-builder' ), 'type' => Controls_Manager::TEXTAREA ) );
		$r->add_control( 'btn', array( 'label' => __( 'Button text', 'decorchi-builder' ), 'type' => Controls_Manager::TEXT ) );
		$r->add_control( 'link', array( 'label' => __( 'Button link', 'decorchi-builder' ), 'type' => Controls_Manager::URL ) );
		$this->add_control(
			'blocks',
			array(
				'label'       => __( 'Blocks', 'decorchi-builder' ),
				'type'        => Controls_Manager::REPEATER,
				'fields'      => $r->get_controls(),
				'title_field' => '{{{ aud }}}: {{{ title }}}',
				'default'     => array(
					array( 'aud' => 'guest', 'title' => __( 'Register and see wholesale prices', 'decorchi-builder' ), 'btn' => __( 'Create account', 'decorchi-builder' ) ),
					array( 'aud' => 'customer', 'title' => __( 'Buying for a business?', 'decorchi-builder' ), 'btn' => __( 'Become a partner', 'decorchi-builder' ) ),
					array( 'aud' => 'partner', 'title' => __( 'Order again in one tap', 'decorchi-builder' ), 'btn' => __( 'My orders', 'decorchi-builder' ) ),
				),
			)
		);
		$this->end_controls_section();
	}

	/** Audience keys the current visitor belongs to, most specific first. */
	private function visitor() {
		if ( ! is_user_logged_in() ) {
			return array( 'guest', 'any' );
		}
		$uid = get_current_user_id();
		$out = array();
		if ( class_exists( '\Decorchi\Core\Helpers' ) ) {
			if ( \Decorchi\Core\Helpers::is_partner( $uid ) ) { $out[] = 'partner'; }
			if ( \Decorchi\Core\Helpers::user_company( $uid ) ) { $out[] = 'company'; }
		}
		$out[] = 'customer';
		$out[] = 'any';
		return $out;
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		if ( empty( $s['blocks'] ) ) {
			return;
		}
		$editor = $this->in_editor();
		$chosen = array();
		if ( $editor ) {
			$chosen = $s['blocks'];
		} else {
			foreach ( $this->visitor() as $aud ) {
				foreach ( $s['blocks'] as $b ) {
					if ( $b['aud'] === $aud ) {
						$chosen = array( $b );
						break 2;
					}
				}
			}
		}
		foreach ( $chosen as $i => $b ) {
			echo '<div class="dcb-cta">' . ( $editor ? '<small class="dcb-tag">' . esc_html( $this->audiences()[ $b['aud'] ] ) . '</small>' : '' );
			if ( $b['title'] ) { echo '<h3>' . esc_html( $b['title'] ) . '</h3>'; }
			if ( $b['text'] ) { echo '<p>' . esc_html( $b['text'] ) . '</p>'; }
			if ( $b['btn'] ) {
				$key = 'c' . $i;
				$this->add_link_attributes( $key, ! empty( $b['link']['url'] ) ? $b['link'] : array( 'url' => '#' ) );
				echo '<a class="dc-btn dc-btn--neon" ' . $this->get_render_attribute_string( $key ) . '>' . esc_html( $b['btn'] ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</div>';
		}
	}
}
