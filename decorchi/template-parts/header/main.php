<?php
/**
 * Main header: top bar, logo, primary navigation, actions, search bar and mobile drawer.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

$sticky = (bool) decorchi_opt( 'sticky_header', true );
?>
<header id="masthead" class="dc-header<?php echo $sticky ? ' is-sticky' : ''; ?>">
	<?php get_template_part( 'template-parts/header/topbar' ); ?>
	<div class="dc-header__main dc-container">
		<div class="dc-header__brand"><?php decorchi_logo(); ?></div>
		<nav class="dc-nav" aria-label="<?php esc_attr_e( 'Primary', 'decorchi' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'dc-menu',
					'fallback_cb'    => 'decorchi_fallback_menu',
					'depth'          => 3,
				)
			);
			?>
		</nav>
		<div class="dc-header__actions">
			<?php if ( decorchi_opt( 'show_search', 1 ) ) : ?>
			<button type="button" class="dc-action dc-search-toggle" aria-expanded="false" aria-controls="dc-search" aria-label="<?php esc_attr_e( 'Search', 'decorchi' ); ?>"><?php echo decorchi_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<?php endif; ?>
			<?php
			if ( decorchi_opt( 'show_lang', 1 ) ) {
				decorchi_language_switcher();
			}
			do_action( 'decorchi_header_actions' );
			?>
			<button type="button" class="dc-action dc-burger" aria-expanded="false" aria-controls="dc-drawer" aria-label="<?php esc_attr_e( 'Menu', 'decorchi' ); ?>"><span></span><span></span><span></span></button>
		</div>
	</div>
	<?php if ( decorchi_opt( 'show_search', 1 ) ) : ?>
	<div id="dc-search" class="dc-searchbar" hidden>
		<div class="dc-container"><?php get_search_form(); ?></div>
	</div>
	<?php endif; ?>
	<?php get_template_part( 'template-parts/header/drawer' ); ?>
</header>
