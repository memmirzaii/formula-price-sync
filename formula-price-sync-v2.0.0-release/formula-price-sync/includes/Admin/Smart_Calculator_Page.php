<?php
/**
 * Smart Calculator admin submenu.
 *
 * @package FormulaPriceSync
 */

namespace FormulaPriceSync\Admin;

use FormulaPriceSync\Widgets\Rate_Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin-only entry point for read-only price previews.
 */
class Smart_Calculator_Page {

	/**
	 * Register the submenu hook.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
	}

	/**
	 * Register the calculator under the existing RateMatic menu.
	 *
	 * @return void
	 */
	public static function register_menu(): void {
		add_submenu_page(
			'formula-price-sync',
			__( 'ماشین‌حساب هوشمند', 'formula-price-sync' ),
			__( 'ماشین‌حساب هوشمند', 'formula-price-sync' ),
			'manage_woocommerce',
			'fps-smart-calculator',
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Render a preview-only calculation page.
	 *
	 * @return void
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'شما دسترسی لازم برای مشاهدهٔ ماشین‌حساب را ندارید.', 'formula-price-sync' ), '', array( 'response' => 403 ) );
		}

		echo '<div class="wrap"><h1>' . esc_html__( 'ماشین‌حساب هوشمند', 'formula-price-sync' ) . '</h1>';
		echo '<p>' . esc_html__( 'این ابزار فقط پیش‌نمایش محاسبه است و قیمت یا اطلاعات محصولات را تغییر نمی‌دهد.', 'formula-price-sync' ) . '</p>';
		echo Rate_Renderer::render(
			'calculator',
			array(
				'title'     => __( 'پیش‌نمایش قیمت', 'formula-price-sync' ),
				'form_page' => 'fps-smart-calculator',
			)
		);
		echo '</div>';
	}
}
