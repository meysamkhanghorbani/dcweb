<?php
/**
 * Template Name: Full width (no container)
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="dc-main dc-main--builder">
	<?php
	while ( have_posts() ) {
		the_post();
		the_content();
	}
	?>
</main>
<?php
get_footer();
