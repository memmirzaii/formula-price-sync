<?php
/**
 * Bootstrap for RateMatic shortcodes and optional Elementor widgets.
 *
 * @package FormulaPriceSync
 */

namespace FormulaPriceSync\Widgets;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates the widget module without making Elementor a dependency.
 */
class Module {

	/**
	 * Register module hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		Shortcodes::init();
		add_action( 'wp_enqueue_scripts', array( Shortcodes::class, 'enqueue_styles' ) );
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'register_elementor_category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_elementor_widgets' ) );
	}

	/**
	 * Register the RateMatic category only when Elementor supplied its manager.
	 *
	 * @param object $elements_manager Elementor elements manager.
	 * @return void
	 */
	public static function register_elementor_category( $elements_manager ): void {
		if ( ! class_exists( '\\Elementor\\Widget_Base' ) || ! is_object( $elements_manager ) || ! method_exists( $elements_manager, 'add_category' ) ) {
			return;
		}

		$elements_manager->add_category(
			'ratematic',
			array(
				'title' => __( 'RateMatic', 'formula-price-sync' ),
				'icon'  => 'eicon-chart-bar',
			)
		);
	}

	/**
	 * Register all five native Elementor widgets after Elementor's registration event.
	 *
	 * @param object $widgets_manager Elementor widgets manager.
	 * @return void
	 */
	public static function register_elementor_widgets( $widgets_manager ): void {
		if ( ! class_exists( '\\Elementor\\Widget_Base' ) || ! is_object( $widgets_manager ) || ! method_exists( $widgets_manager, 'register' ) ) {
			return;
		}

		require_once __DIR__ . '/Elementor_Widgets.php';
		foreach (
			array(
				new Gold_Rate_Widget(),
				new Coin_Rate_Widget(),
				new Currency_Rate_Widget(),
				new Smart_Calculator_Widget(),
				new Rates_Table_Widget(),
			) as $widget
		) {
			$widgets_manager->register( $widget );
		}
	}
}
