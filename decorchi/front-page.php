<?php
/**
 * Front page template.
 *
 * 1. A static front page built with Elementor or WPBakery renders itself.
 * 2. Otherwise the active Decorchi Builder homepage template renders.
 * 3. Otherwise the standard page or blog template is used.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

$decorchi_front = '\Decorchi\Builder\Home\FrontPage';

if (
	class_exists( $decorchi_front ) &&
	! $decorchi_front::front_is_builder_page() &&
	$decorchi_front::has_template()
) {
	get_header();

	echo '<main id="primary" class="dc-main dc-main--home">';
	$decorchi_front::render();
	echo '</main>';

	get_footer();
	return;
}

if ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) {
	get_header();

	echo '<main id="primary" class="dc-main">';

	while ( have_posts() ) {
		the_post();
		the_content();
	}

	echo '</main>';

	get_footer();
	return;
}

get_template_part( 'index' );