<?php
namespace Decorchi\Builder\Elementor\Widgets;

use Decorchi\Builder\Collections;
use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/** Product carousel by collection, category, tag, IDs, sale, featured, newest or best selling. Uses the theme's own product card. */
class ProductCarousel extends Base {

	public function get_name() { return 'dcb_product_carousel'; }
	public function get_title() { return __( 'Product carousel', 'decorchi-builder' ); }
	public function get_icon() { return 'eicon-products'; }

	protected function register_controls() {
		$this->start_controls_section( 'content', array( 'label' => __( 'Products', 'decorchi-builder' ) ) );
		$this->add_control( 'title', array( 'label' => __( 'Title', 'decorchi-builder' ), 'type' => Controls_Manager::TEXT, 'default' => __( 'Best sellers', 'decorchi-builder' ) ) );
		$this->add_control( 'source', array( 'label' => __( 'Source', 'decorchi-builder' ), 'type' => Controls_Manager::SELECT, 'default' => 'newest', 'options' => array(
			'collection' => __( 'Collection', 'decorchi-builder' ), 'category' => __( 'Category', 'decorchi-builder' ), 'tag' => __( 'Tag', 'decorchi-builder' ), 'ids' => __( 'Product IDs', 'decorchi-builder' ),
			'newest' => __( 'Newest', 'decorchi-builder' ), 'sale' => __( 'On sale', 'decorchi-builder' ), 'featured' => __( 'Featured', 'decorchi-builder' ), 'bestselling' => __( 'Best selling', 'decorchi-builder' ),
		) ) );
		$this->add_control( 'collection', array( 'label' => __( 'Collection', 'decorchi-builder' ), 'type' => Controls_Manager::SELECT2, 'options' => Collections::options(), 'condition' => array( 'source' => 'collection' ) ) );
		$cats = array();
		foreach ( (array) get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) as $t ) {
			if ( is_object( $t ) ) { $cats[ $t->slug ] = $t->name; }
		}
		$tags = array();
		foreach ( (array) get_terms( array( 'taxonomy' => 'product_tag', 'hide_empty' => false ) ) as $t ) {
			if ( is_object( $t ) ) { $tags[ $t->slug ] = $t->name; }
		}
		$this->add_control( 'category', array( 'label' => __( 'Category', 'decorchi-builder' ), 'type' => Controls_Manager::SELECT2, 'options' => $cats, 'condition' => array( 'source' => 'category' ) ) );
		$this->add_control( 'tag', array( 'label' => __( 'Tag', 'decorchi-builder' ), 'type' => Controls_Manager::SELECT2, 'options' => $tags, 'condition' => array( 'source' => 'tag' ) ) );
		$this->add_control( 'ids', array( 'label' => __( 'Product IDs (comma separated)', 'decorchi-builder' ), 'type' => Controls_Manager::TEXT, 'condition' => array( 'source' => 'ids' ) ) );
		$this->add_control( 'limit', array( 'label' => __( 'Number of products', 'decorchi-builder' ), 'type' => Controls_Manager::NUMBER, 'default' => 8, 'min' => 1, 'max' => 24 ) );
		$this->add_control( 'columns', array( 'label' => __( 'Visible columns (desktop)', 'decorchi-builder' ), 'type' => Controls_Manager::NUMBER, 'default' => 4, 'min' => 1, 'max' => 6 ) );
		$this->add_control( 'hide_oos', array( 'label' => __( 'Hide out of stock', 'decorchi-builder' ), 'type' => Controls_Manager::SWITCHER, 'default' => '' ) );
		$this->add_control( 'autoplay', array( 'label' => __( 'Auto scroll', 'decorchi-builder' ), 'type' => Controls_Manager::SWITCHER, 'default' => '' ) );
		$this->add_control( 'more_url', array( 'label' => __( 'View all link', 'decorchi-builder' ), 'type' => Controls_Manager::URL ) );
		$this->end_controls_section();
	}

	private function query_args( $s ) {
		$args = array( 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => max( 1, min( 24, (int) $s['limit'] ) ), 'ignore_sticky_posts' => true, 'no_found_rows' => true, 'tax_query' => array( array( 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => array( 'exclude-from-catalog' ), 'operator' => 'NOT IN' ) ) );
		switch ( $s['source'] ) {
			case 'collection':
				$args['tax_query'][] = array( 'taxonomy' => Collections::TAX, 'field' => 'slug', 'terms' => (array) $s['collection'] );
				break;
			case 'category':
				$args['tax_query'][] = array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => (array) $s['category'] );
				break;
			case 'tag':
				$args['tax_query'][] = array( 'taxonomy' => 'product_tag', 'field' => 'slug', 'terms' => (array) $s['tag'] );
				break;
			case 'ids':
				$args['post__in'] = array_filter( array_map( 'absint', explode( ',', (string) $s['ids'] ) ) );
				$args['orderby']  = 'post__in';
				if ( ! $args['post__in'] ) { $args['post__in'] = array( 0 ); }
				break;
			case 'sale':
				$args['post__in'] = array_merge( array( 0 ), wc_get_product_ids_on_sale() );
				break;
			case 'featured':
				$args['tax_query'][] = array( 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => 'featured' );
				break;
			case 'bestselling':
				$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery
				$args['orderby']  = 'meta_value_num';
				break;
		}
		if ( ! empty( $s['hide_oos'] ) ) {
			$args['meta_query'] = array( array( 'key' => '_stock_status', 'value' => 'outofstock', 'compare' => '!=' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		return $args;
	}

	protected function render() {
		$s    = $this->get_settings_for_display();
		$cols = max( 1, min( 6, (int) $s['columns'] ) );
		$q    = new \WP_Query( $this->query_args( $s ) );
		echo '<div class="woocommerce dcb-carousel" data-autoplay="' . ( ! empty( $s['autoplay'] ) ? '1' : '0' ) . '" style="--dcb-cols:' . esc_attr( $cols ) . '">';
		echo '<div class="dcb-head">';
		$this->title_html( $s );
		echo '<div class="dcb-nav"><button type="button" class="dcb-prev" aria-label="' . esc_attr__( 'Previous', 'decorchi-builder' ) . '">&rarr;</button><button type="button" class="dcb-next" aria-label="' . esc_attr__( 'Next', 'decorchi-builder' ) . '">&larr;</button></div></div>';
		if ( $q->have_posts() ) {
			wc_setup_loop( array( 'columns' => $cols, 'name' => 'dcb' ) );
			echo '<ul class="products dcb-track">';
			while ( $q->have_posts() ) {
				$q->the_post();
				wc_get_template_part( 'content', 'product' );
			}
			echo '</ul>';
			wc_reset_loop();
			wp_reset_postdata();
		} elseif ( $this->in_editor() ) {
			echo '<p class="dcb-empty">' . esc_html__( 'No products match this source yet.', 'decorchi-builder' ) . '</p>';
		}
		if ( ! empty( $s['more_url']['url'] ) ) {
			$this->add_link_attributes( 'more', $s['more_url'] );
			echo '<p class="dcb-more"><a class="dc-btn dc-btn--ghost" ' . $this->get_render_attribute_string( 'more' ) . '>' . esc_html__( 'View all', 'decorchi-builder' ) . '</a></p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>';
	}
}
