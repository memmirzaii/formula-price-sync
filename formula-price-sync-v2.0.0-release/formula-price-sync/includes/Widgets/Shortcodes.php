<?php
/**
 * Public shortcodes for RateMatic rate displays.
 *
 * @package FormulaPriceSync
 */

namespace FormulaPriceSync\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the five renderer-backed shortcodes.
 */
class Shortcodes {

	/**
	 * Registered shortcode tags and their renderer types.
	 *
	 * @var array<string, string>
	 */
	private const SHORTCODES = array(
		'fps_gold_rate'        => 'gold',
		'fps_coin_rate'        => 'coin',
		'fps_currency_rate'    => 'currency',
		'fps_smart_calculator' => 'calculator',
		'fps_rates_table'      => 'rates_table',
	);

	/**
	 * Register public shortcodes.
	 *
	 * @return void
	 */
	public static function init(): void {
		$callbacks = array(
			'fps_gold_rate'        => array( __CLASS__, 'render_gold_rate' ),
			'fps_coin_rate'        => array( __CLASS__, 'render_coin_rate' ),
			'fps_currency_rate'    => array( __CLASS__, 'render_currency_rate' ),
			'fps_smart_calculator' => array( __CLASS__, 'render_smart_calculator' ),
			'fps_rates_table'      => array( __CLASS__, 'render_rates_table' ),
		);
		foreach ( self::SHORTCODES as $tag => $unused_type ) {
			add_shortcode( $tag, $callbacks[ $tag ] );
		}
	}

	/**
	 * Render this shortcode using the shared rate renderer.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Rendered shortcode HTML.
	 */
	public static function render_gold_rate( $atts = array() ): string {
		return self::render( 'gold', $atts, 'fps_gold_rate' );
	}

	/**
	 * Render this shortcode using the shared rate renderer.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Rendered shortcode HTML.
	 */
	public static function render_coin_rate( $atts = array() ): string {
		return self::render( 'coin', $atts, 'fps_coin_rate' );
	}

	/**
	 * Render this shortcode using the shared rate renderer.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Rendered shortcode HTML.
	 */
	public static function render_currency_rate( $atts = array() ): string {
		return self::render( 'currency', $atts, 'fps_currency_rate' );
	}

	/**
	 * Render this shortcode using the shared rate renderer.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Rendered shortcode HTML.
	 */
	public static function render_smart_calculator( $atts = array() ): string {
		return self::render( 'calculator', $atts, 'fps_smart_calculator' );
	}

	/**
	 * Render this shortcode using the shared rate renderer.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Rendered shortcode HTML.
	 */
	public static function render_rates_table( $atts = array() ): string {
		return self::render( 'rates_table', $atts, 'fps_rates_table' );
	}

	/**
	 * Enqueue the shared responsive styles on the frontend.
	 *
	 * @return void
	 */
	public static function enqueue_styles(): void {
		wp_enqueue_style( 'fps-rate-widgets', FPS_URL . 'assets/css/rate-widgets.css', array(), FPS_VERSION );
	}

	/**
	 * Normalize the public display attributes and delegate to the common renderer.
	 *
	 * @param string $type Renderer type.
	 * @param mixed  $atts Raw shortcode attributes.
	 * @param string $tag  Shortcode tag.
	 * @return string
	 */
	private static function render( string $type, $atts, string $tag ): string {
		$defaults = array(
			'title'       => '',
			'unit'        => 'store',
			'show_source' => 'yes',
			'show_time'   => 'yes',
			'decimals'    => 0,
			'currency'    => 'usd',
		);
		$atts     = shortcode_atts( $defaults, is_array( $atts ) ? $atts : array(), $tag );

		return Rate_Renderer::render(
			$type,
			array(
				'title'       => $atts['title'],
				'unit'        => $atts['unit'],
				'show_source' => $atts['show_source'],
				'show_time'   => $atts['show_time'],
				'decimals'    => $atts['decimals'],
				'currency'    => $atts['currency'],
			)
		);
	}
}
