<?php
namespace Decorchi\Builder\Elementor\Widgets;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/** Latest approved product reviews. */
class Reviews extends Base {

	public function get_name() { return 'dcb_reviews'; }
	public function get_title() { return __( 'Latest reviews', 'decorchi-builder' ); }
	public function get_icon() { return 'eicon-review'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Reviews', 'decorchi-builder' ) ) );
		$this->add_control( 'title', array( 'label' => __( 'Title', 'decorchi-builder' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'What buyers say', 'decorchi-builder' ) ) );
		$this->add_control( 'limit', array( 'label' => __( 'Number', 'decorchi-builder' ), 'type' => Controls_Manager::NUMBER, 'default' => 6, 'min' => 1, 'max' => 20 ) );
		$this->add_control( 'min', array( 'label' => __( 'Minimum rating', 'decorchi-builder' ), 'type' => Controls_Manager::NUMBER, 'default' => 4, 'min' => 1, 'max' => 5 ) );
		$this->add_control( 'layout', array( 'label' => __( 'Layout', 'decorchi-builder' ), 'type' => Controls_Manager::SELECT, 'default' => 'carousel', 'options' => array( 'carousel' => __( 'Carousel', 'decorchi-builder' ), 'grid' => __( 'Grid', 'decorchi-builder' ) ) ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s  = $this->get_settings_for_display();
		$cs = get_comments( array( 'type' => 'review', 'status' => 'approve', 'number' => max( 1, min( 20, (int) $s['limit'] ) ), 'meta_query' => array( array( 'key' => 'rating', 'value' => max( 1, (int) $s['min'] ), 'compare' => '>=', 'type' => 'NUMERIC' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		$this->title_html( $s );
		if ( ! $cs ) {
			if ( $this->in_editor() ) { echo '<p class="dcb-empty">' . esc_html__( 'No reviews yet.', 'decorchi-builder' ) . '</p>'; }
			return;
		}
		echo '<div class="dcb-reviews dcb-reviews--' . esc_attr( $s['layout'] ) . '">';
		foreach ( $cs as $c ) {
			$r = (int) get_comment_meta( $c->comment_ID, 'rating', true );
			echo '<figure class="dcb-review"><div class="dcb-stars" aria-label="' . esc_attr( sprintf( /* translators: %d: rating */ __( '%d of 5', 'decorchi-builder' ), $r ) ) . '">' . esc_html( str_repeat( '★', $r ) . str_repeat( '☆', max( 0, 5 - $r ) ) ) . '</div><blockquote>' . esc_html( wp_trim_words( wp_strip_all_tags( $c->comment_content ), 32 ) ) . '</blockquote><figcaption><b>' . esc_html( $c->comment_author ) . '</b> · <a href="' . esc_url( get_permalink( $c->comment_post_ID ) ) . '">' . esc_html( get_the_title( $c->comment_post_ID ) ) . '</a></figcaption></figure>';
		}
		echo '</div>';
	}
}
