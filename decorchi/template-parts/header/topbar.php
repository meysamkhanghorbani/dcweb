<?php
/**
 * Top bar: phone, WhatsApp, optional menu and the decorchi_topbar slot.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

if ( ! decorchi_opt( 'show_topbar', 1 ) ) {
	return;
}
$phone = decorchi_opt( 'phone', '' );
$wa    = decorchi_whatsapp_url();
if ( ! $phone && ! $wa && ! has_nav_menu( 'topbar' ) && ! has_action( 'decorchi_topbar' ) ) {
	return;
}
?>
<div class="dc-topbar">
	<div class="dc-container dc-topbar__inner">
		<div class="dc-topbar__start">
			<?php if ( $phone ) : ?>
				<a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $phone ) ); ?>"><?php echo decorchi_icon( 'phone', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $phone ); ?></span></a>
			<?php endif; ?>
			<?php if ( $wa ) : ?>
				<a href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener"><?php echo decorchi_icon( 'chat', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php esc_html_e( 'WhatsApp', 'decorchi' ); ?></span></a>
			<?php endif; ?>
		</div>
		<div class="dc-topbar__end">
			<?php
			if ( has_nav_menu( 'topbar' ) ) {
				wp_nav_menu( array( 'theme_location' => 'topbar', 'container' => false, 'menu_class' => 'dc-topmenu', 'depth' => 1 ) );
			}
			do_action( 'decorchi_topbar' );
			?>
		</div>
	</div>
</div>
