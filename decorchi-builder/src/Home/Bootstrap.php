<?php
namespace Decorchi\Builder\Home;

use Decorchi\Builder\Home\Sections\Hero;
use Decorchi\Builder\Home\Sections\CategoryGrid;
use Decorchi\Builder\Home\Sections\FeaturedProducts;
use Decorchi\Builder\Home\Sections\SketchStudio;
use Decorchi\Builder\Home\Sections\PartnerBand;
use Decorchi\Builder\Home\Sections\WorkshopFeed;
use Decorchi\Builder\Home\Sections\BlogTeaser;
use Decorchi\Builder\Home\Sections\SocialStrip;
use Decorchi\Builder\Home\Sections\CtaBand;

defined( 'ABSPATH' ) || exit;

/**
 * Registers Decorchi's built-in homepage sections with the registry.
 */
class Bootstrap {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action(
			'dcb_register_home_sections',
			array( __CLASS__, 'register_sections' )
		);
	}

	/**
	 * Section definitions in one table: type => array( class, label,
	 * description, category, styles, scripts ).
	 *
	 * @return array
	 */
	private static function definitions() {
		return array(
			'hero'              => array( Hero::class, __( 'Hero', 'decorchi-builder' ), __( 'Headline, lead text, two CTAs and the hero scene.', 'decorchi-builder' ), 'header', array( 'dcb-sections' ), array() ),
			'category_grid'     => array( CategoryGrid::class, __( 'Category grid', 'decorchi-builder' ), __( 'Bento grid of product categories.', 'decorchi-builder' ), 'catalog', array( 'dcb-sections' ), array() ),
			'featured_products' => array( FeaturedProducts::class, __( 'Products carousel', 'decorchi-builder' ), __( 'A carousel of products from a category, collection or hand-picked list.', 'decorchi-builder' ), 'catalog', array( 'dcb-sections' ), array() ),
			'sketch_studio'     => array( SketchStudio::class, __( 'Sketch studio', 'decorchi-builder' ), __( 'Light product personalization: sketch look, custom engraving text, wood tone and tilt.', 'decorchi-builder' ), 'experience', array( 'dcb-sections', 'dcb-sketch' ), array( 'dcb-sketch' ) ),
			'partner_band'      => array( PartnerBand::class, __( 'Partner band', 'decorchi-builder' ), __( 'Wholesale and affiliate benefits, commission tiers and partner call to action.', 'decorchi-builder' ), 'business', array( 'dcb-sections', 'dcb-partner' ), array() ),
			'workshop_feed'     => array( WorkshopFeed::class, __( 'Workshop diary', 'decorchi-builder' ), __( 'Recent workshop notes: production steps, behind the scenes and packing.', 'decorchi-builder' ), 'content', array( 'dcb-sections', 'dcb-content' ), array() ),
			'blog_teaser'       => array( BlogTeaser::class, __( 'Journal', 'decorchi-builder' ), __( 'Latest blog posts with one lead article.', 'decorchi-builder' ), 'content', array( 'dcb-sections', 'dcb-content' ), array() ),
			'social_strip'      => array( SocialStrip::class, __( 'Social channels', 'decorchi-builder' ), __( 'Instagram, Telegram, Bale, WhatsApp and the sales phone number.', 'decorchi-builder' ), 'content', array( 'dcb-sections', 'dcb-content' ), array() ),
			'cta_band'          => array( CtaBand::class, __( 'Closing CTA', 'decorchi-builder' ), __( 'Final call to action with direct contact and a mobile quick-contact bar.', 'decorchi-builder' ), 'business', array( 'dcb-sections', 'dcb-cta' ), array() ),
		);
	}

	/**
	 * Register all built-in sections.
	 *
	 * @return void
	 */
	public static function register_sections() {
		foreach ( self::definitions() as $type => $def ) {
			list( $class, $label, $description, $category, $styles, $scripts ) = $def;

			Registry::register(
				$type,
				array(
					'label'       => $label,
					'description' => $description,
					'category'    => $category,
					'fields'      => $class::fields(),
					'render'      => array( $class, 'render' ),
					'assets'      => array(
						'styles'  => $styles,
						'scripts' => $scripts,
					),
					'version'     => 1,
				)
			);
		}
	}
}