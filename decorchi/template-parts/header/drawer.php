<?php
/**
 * Mobile drawer. Uses the "mobile" menu when assigned, otherwise the primary menu.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="dc-drawer" class="dc-drawer" hidden>
	<div class="dc-drawer__overlay" data-dc-close></div>
	<div class="dc-drawer__panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Menu', 'decorchi' ); ?>">
		<button type="button" class="dc-drawer__close" data-dc-close aria-label="<?php esc_attr_e( 'Close', 'decorchi' ); ?>">&times;</button>
		<?php
		wp_nav_menu(
			array(
				'theme_location' => has_nav_menu( 'mobile' ) ? 'mobile' : 'primary',
				'container'      => false,
				'menu_class'     => 'dc-menu dc-menu--mobile',
				'fallback_cb'    => 'decorchi_fallback_menu',
				'depth'          => 2,
			)
		);
		decorchi_contact_buttons();
		?>
	</div>
</div>
