<?php
/**
 * Header: opens <html>, <body> and the site content wrapper.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#primary"><?php esc_html_e( 'Skip to content', 'decorchi' ); ?></a>
<?php
do_action( 'decorchi_before_header' );
if ( ! decorchi_elementor_location( 'header' ) ) {
	get_template_part( 'template-parts/header/main' );
}
do_action( 'decorchi_after_header' );
?>
<div id="content" class="dc-site-content">
