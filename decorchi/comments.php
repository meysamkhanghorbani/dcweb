<?php
/**
 * Comments.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="dc-comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="dc-comments__title"><?php echo esc_html( number_format_i18n( get_comments_number() ) ); ?></h2>
		<ol class="dc-comment-list"><?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true, 'avatar_size' => 48 ) ); ?></ol>
		<?php the_comments_navigation(); ?>
	<?php endif; ?>
	<?php comment_form(); ?>
</section>
