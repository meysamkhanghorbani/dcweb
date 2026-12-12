<?php
/**
 * Single post.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( ! decorchi_elementor_location( 'single' ) ) {
	while ( have_posts() ) {
		the_post();
		?>
		<main id="primary" class="dc-main">
			<div class="dc-container dc-container--narrow">
				<?php do_action( 'decorchi_before_content' ); ?>
				<?php decorchi_breadcrumbs(); ?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'dc-entry' ); ?>>
					<header>
						<h1 class="dc-title"><?php the_title(); ?></h1>
						<p class="dc-meta"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
						<?php if ( has_post_thumbnail() ) : ?><div class="dc-hero-img"><?php the_post_thumbnail( 'decorchi-wide' ); ?></div><?php endif; ?>
					</header>
					<div class="dc-content"><?php the_content(); ?></div>
					<?php wp_link_pages(); ?>
					<footer class="dc-entry__footer"><?php the_tags( '<p class="dc-tags">', ' ', '</p>' ); ?></footer>
				</article>
				<?php
				the_post_navigation();
				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
				do_action( 'decorchi_after_content' );
				?>
			</div>
		</main>
		<?php
	}
}

get_footer();
