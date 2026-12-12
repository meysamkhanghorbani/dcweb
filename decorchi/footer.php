<?php
/**
 * Footer: closes the content wrapper, prints the footer, wp_footer().
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;
?>
</div><!-- #content -->
<?php
do_action( 'decorchi_before_footer' );
if ( ! decorchi_elementor_location( 'footer' ) ) {
	get_template_part( 'template-parts/footer/main' );
}
do_action( 'decorchi_after_footer' );
wp_footer();
?>
</body>
</html>
