<?php
/**
 * 404.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="dc-main">
	<div class="dc-container dc-container--narrow dc-404">
		<h1 class="dc-title"><?php esc_html_e( 'Page not found', 'decorchi' ); ?></h1>
		<p class="dc-lead"><?php esc_html_e( 'The page may have moved. Search or return to the shop.', 'decorchi' ); ?></p>
		<?php get_search_form(); ?>
		<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
			<p><a class="dc-btn" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Go to shop', 'decorchi' ); ?></a></p>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
