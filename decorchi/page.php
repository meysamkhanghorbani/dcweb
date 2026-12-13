<?php
/**
 * Default page template. Works with Elementor (locations or page content) and WooCommerce pages (cart, checkout, account).
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( ! decorchi_elementor_location( 'single' ) ) {
	while ( have_posts() ) {
		the_post();
		$builder = decorchi_is_elementor_page();
		?>
		<main id="primary" class="dc-main<?php echo $builder ? ' dc-main--builder' : ''; ?>">
			<?php if ( $builder ) : ?>
				<?php the_content(); ?>
			<?php else : ?>
				<div class="<?php echo esc_attr( decorchi_container_class() ); ?>">
					<?php do_action( 'decorchi_before_content' ); ?>
					<?php decorchi_breadcrumbs(); ?>
					<article id="post-<?php the_ID(); ?>" <?php post_class( 'dc-entry' ); ?>>
						<h1 class="dc-title"><?php the_title(); ?></h1>
						<div class="dc-content"><?php the_content(); ?></div>
						<?php wp_link_pages(); ?>
					</article>
					<?php
					if ( comments_open() || get_comments_number() ) {
						comments_template();
					}
					do_action( 'decorchi_after_content' );
					?>
				</div>
			<?php endif; ?>
		</main>
		<?php
	}
}

get_footer();
