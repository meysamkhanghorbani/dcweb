<?php
namespace Decorchi\Builder\Elementor\Widgets;

use Elementor\Controls_Manager;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

/** Partner / customer logo strip, optionally scrolling. */
class Logos extends Base {

	public function get_name() { return 'dcb_logos'; }
	public function get_title() { return __( 'Partner logos', 'decorchi-builder' ); }
	public function get_icon() { return 'eicon-logo'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Logos', 'decorchi-builder' ) ) );
		$this->add_control( 'title', array( 'label' => __( 'Title', 'decorchi-builder' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Our partners', 'decorchi-builder' ) ) );
		$r = new Repeater();
		$r->add_control( 'image', array( 'label' => __( 'Logo', 'decorchi-builder' ), 'type' => Controls_Manager::MEDIA ) );
		$r->add_control( 'name', array( 'label' => __( 'Name', 'decorchi-builder' ), 'type' => Controls_Manager::TEXT ) );
		$r->add_control( 'link', array( 'label' => __( 'Link', 'decorchi-builder' ), 'type' => Controls_Manager::URL ) );
		$this->add_control( 'items', array( 'label' => __( 'Logos', 'decorchi-builder' ), 'type' => Controls_Manager::REPEATER, 'fields' => $r->get_controls(), 'title_field' => '{{{ name }}}' ) );
		$this->add_control( 'marquee', array( 'label' => __( 'Scroll automatically', 'decorchi-builder' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		if ( empty( $s['items'] ) ) {
			return;
		}
		$this->title_html( $s );
		$one = '';
		foreach ( $s['items'] as $i => $it ) {
			if ( empty( $it['image']['url'] ) ) { continue; }
			$img = '<img src="' . esc_url( $it['image']['url'] ) . '" alt="' . esc_attr( $it['name'] ) . '" loading="lazy">';
			if ( ! empty( $it['link']['url'] ) ) {
				$key = 'l' . $i;
				$this->add_link_attributes( $key, $it['link'] );
				$img = '<a ' . $this->get_render_attribute_string( $key ) . '>' . $img . '</a>';
			}
			$one .= '<div class="dcb-logo">' . $img . '</div>';
		}
		$m = 'yes' === $s['marquee'];
		echo '<div class="dcb-logos' . ( $m ? ' is-marquee' : '' ) . '"><div class="dcb-logos-track">' . $one . ( $m ? $one : '' ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
	}
}
