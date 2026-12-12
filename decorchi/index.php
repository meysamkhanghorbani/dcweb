<?php
/**
 * Fallback template: blog home, archives and search results.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="dc-main">
	<div class="dc-container">
		<?php do_action( 'decorchi_before_content' ); ?>
		<header class="dc-archive-header">
			<?php if ( is_search() ) : ?>
				<h1 class="dc-title">
					<?php
					/* translators: %s: search query */
					printf( esc_html__( 'Search results for: %s', 'decorchi' ), '<span>' . esc_html( get_search_query() ) . '</span>' );
					?>
				</h1>
			<?php elseif ( is_archive() ) : ?>
				<?php the_archive_title( '<h1 class="dc-title">', '</h1>' ); ?>
				<?php the_archive_description( '<div class="dc-lead">', '</div>' ); ?>
			<?php else : ?>
				<h1 class="dc-title"><?php echo esc_html( single_post_title( '', false ) ? single_post_title( '', false ) : __( 'Journal', 'decorchi' ) ); ?></h1>
			<?php endif; ?>
		</header>

		<?php if ( have_posts() ) : ?>
			<div class="dc-grid dc-grid--cards">
				<?php
				while ( have_posts() ) {
					the_post();
					get_template_part( 'template-parts/content/card' );
				}
				?>
			</div>
			<?php decorchi_pagination(); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'Nothing found. Try another search.', 'decorchi' ); ?></p>
			<?php get_search_form(); ?>
		<?php endif; ?>
		<?php do_action( 'decorchi_after_content' ); ?>
	</div>
</main>
<?php
get_footer();
