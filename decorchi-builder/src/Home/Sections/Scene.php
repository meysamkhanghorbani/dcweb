<?php
namespace Decorchi\Builder\Home\Sections;

defined( 'ABSPATH' ) || exit;

/**
 * Hero capsule scene fallback.
 *
 * The theme may define decorchi_hero_scene() itself. This class only
 * provides the function when the active theme does not, so the dynamic
 * hero never renders empty.
 */
class Scene {

	/**
	 * Register the fallback after the theme has loaded.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'after_setup_theme', array( __CLASS__, 'maybe_define' ), 20 );
	}

	/**
	 * Define the fallback function when the theme has none.
	 *
	 * @return void
	 */
	public static function maybe_define() {
		if ( function_exists( 'decorchi_hero_scene' ) ) {
			return;
		}

		/**
		 * Render the hero capsule scene.
		 *
		 * @return void
		 */
		function decorchi_hero_scene() {
			\Decorchi\Builder\Home\Sections\Scene::render();
		}
	}

	/**
	 * Output the capsule scene markup.
	 *
	 * @return void
	 */
	public static function render() {
		Helpers::art_sprite();

		?>
		<div class="dch-capsule">
			<svg class="dch-room" viewBox="0 0 330 420" aria-hidden="true">
				<defs>
					<radialGradient id="dcb-gl">
						<stop offset="0" stop-color="#FFE9A8" stop-opacity=".95"/>
						<stop offset="1" stop-color="#FFE9A8" stop-opacity="0"/>
					</radialGradient>
				</defs>
				<path d="M-10 0 L130 0 L50 420 L-10 420Z" fill="#fff" opacity=".28"/>
				<path d="M150 0 L210 0 L140 420 L100 420Z" fill="#fff" opacity=".14"/>
				<rect y="332" width="330" height="90" fill="#235347" opacity=".2"/>
				<g transform="translate(196 36)">
					<use href="#a-panel-tree" width="108" height="108"/>
				</g>
				<rect x="18" y="286" width="294" height="12" rx="6" fill="#6B4A33" stroke="#051F20" stroke-width="3"/>
				<path d="M60 298 v22 M270 298 v22" stroke="#051F20" stroke-width="3" stroke-linecap="round"/>
				<circle class="glow" cx="262" cy="236" r="62" fill="url(#dcb-gl)"/>
				<g class="sway">
					<use href="#a-planter-round" x="26" y="206" width="92" height="92"/>
				</g>
				<use href="#a-tealight-stack" x="118" y="196" width="104" height="104"/>
				<use href="#a-lamp-lattice" x="216" y="206" width="92" height="92"/>
			</svg>
		</div>
		<?php
	}
}