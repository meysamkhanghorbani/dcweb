<?php
/**
 * Front page. If the page has content (e.g. built with Elementor) that content is used,
 * otherwise the default Decorchi layout from template-parts/home renders.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="dc-main dc-main--home">
	<?php
	if ( ! decorchi_elementor_location( 'single' ) ) {
		if ( have_posts() ) {
			the_post();
			if ( '' !== trim( get_the_content() ) ) {
				the_content();
			} else {
				get_template_part( 'template-parts/home/default' );
			}
		} else {
			get_template_part( 'template-parts/home/default' );
		}
	}
	?>
</main>
<?php
get_footer();
