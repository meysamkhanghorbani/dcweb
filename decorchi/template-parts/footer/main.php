<?php
/**
 * Footer: brand column, widget columns / footer menu, contact, extra slot, copyright.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

$text = decorchi_opt( 'footer_text', '' );
$code = decorchi_opt( 'footer_shortcode', '' );
?>
<footer id="colophon" class="dc-footer">
	<div class="dc-container dc-footer__grid">
		<div class="dc-footer__col">
			<div class="dc-footer__brand"><?php decorchi_logo(); ?></div>
			<?php if ( $text ) : ?><p><?php echo esc_html( $text ); ?></p><?php endif; ?>
			<?php decorchi_social_links(); ?>
		</div>
		<?php
		$has_widgets = false;
		foreach ( array( 'footer-1', 'footer-2', 'footer-3' ) as $area ) {
			if ( is_active_sidebar( $area ) ) {
				$has_widgets = true;
				echo '<div class="dc-footer__col">';
				dynamic_sidebar( $area );
				echo '</div>';
			}
		}
		if ( ! $has_widgets && has_nav_menu( 'footer' ) ) {
			echo '<div class="dc-footer__col">';
			wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'menu_class' => 'dc-footer-menu', 'depth' => 1 ) );
			echo '</div>';
		}
		?>
		<div class="dc-footer__col">
			<?php
			$phone   = decorchi_opt( 'phone', '' );
			$address = decorchi_opt( 'address', '' );
			if ( $phone ) {
				echo '<p>' . esc_html( $phone ) . '</p>';
			}
			if ( $address ) {
				echo '<p>' . esc_html( $address ) . '</p>';
			}
			if ( $code ) {
				echo do_shortcode( wp_kses_post( $code ) );
			}
			do_action( 'decorchi_footer_extra' );
			?>
		</div>
	</div>
	<div class="dc-footer__bottom dc-container">
		<?php $dc_copy = decorchi_opt( 'footer_copy', '' ); ?>
		<span><?php echo $dc_copy ? esc_html( $dc_copy ) : '&copy; ' . esc_html( wp_date( 'Y' ) ) . ' ' . esc_html( get_bloginfo( 'name' ) ); ?></span>
	</div>
</footer>
