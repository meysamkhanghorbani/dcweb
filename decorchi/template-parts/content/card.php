<?php
/**
 * Post card used by blog and search results.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'dc-card' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a class="dc-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'decorchi-card' ); ?></a>
	<?php endif; ?>
	<div class="dc-card__body">
		<h2 class="dc-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<div class="dc-card__excerpt"><?php the_excerpt(); ?></div>
	</div>
</article>
