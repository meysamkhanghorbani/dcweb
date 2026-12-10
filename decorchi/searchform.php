<?php
/**
 * Search form. Searches products when WooCommerce is active.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;
?>
<form role="search" method="get" class="dc-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="dc-s"><?php esc_html_e( 'Search', 'decorchi' ); ?></label>
	<input id="dc-s" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search products and pages', 'decorchi' ); ?>">
	<?php if ( class_exists( 'WooCommerce' ) ) : ?>
		<input type="hidden" name="post_type" value="product">
	<?php endif; ?>
	<button type="submit" class="dc-btn"><?php esc_html_e( 'Search', 'decorchi' ); ?></button>
</form>
