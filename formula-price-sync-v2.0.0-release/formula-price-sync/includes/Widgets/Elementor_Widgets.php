<?php
/**
 * Native Elementor widgets for RateMatic.
 *
 * This file is loaded only from Elementor's widget-registration event.
 *
 * @package FormulaPriceSync
 */

namespace FormulaPriceSync\Widgets;

if ( ! defined( 'ABSPATH' ) || ! class_exists( '\\Elementor\\Widget_Base' ) ) {
	return;
}

/**
 * Shared controls and rendering for all RateMatic Elementor widgets.
 */
abstract class Rate_Widget_Base extends \Elementor\Widget_Base {

	/** @return string Renderer type. */
	abstract protected function get_display_type(): string;

	/** @return string */
	public function get_name(): string {
		return 'fps-' . str_replace( '_', '-', $this->get_display_type() );
	}

	/** @return string */
	public function get_title(): string {
		$titles = array(
			'gold'        => __( 'نرخ طلا', 'formula-price-sync' ),
			'coin'        => __( 'نرخ سکه', 'formula-price-sync' ),
			'currency'    => __( 'نرخ ارز', 'formula-price-sync' ),
			'calculator'  => __( 'ماشین‌حساب هوشمند', 'formula-price-sync' ),
			'rates_table' => __( 'جدول نرخ‌ها', 'formula-price-sync' ),
		);
		return isset( $titles[ $this->get_display_type() ] ) ? $titles[ $this->get_display_type() ] : __( 'RateMatic', 'formula-price-sync' );
	}

	/** @return string */
	public function get_icon(): string {
		return 'eicon-chart-bar';
	}

	/** @return string[] */
	public function get_categories(): array {
		return array( 'ratematic' );
	}

	/**
	 * Register the common minimal display controls.
	 *
	 * @return void
	 */
	protected function register_controls(): void {
		$this->start_controls_section(
			'fps_content',
			array( 'label' => __( 'نمایش', 'formula-price-sync' ) )
		);
		$this->add_control(
			'title',
			array(
				'label'       => __( 'عنوان', 'formula-price-sync' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
			)
		);
		$this->add_control(
			'unit',
			array(
				'label'   => __( 'واحد', 'formula-price-sync' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'store',
				'options' => array(
					'store' => __( 'واحد فروشگاه', 'formula-price-sync' ),
					'rial'  => __( 'ریال', 'formula-price-sync' ),
					'toman' => __( 'تومان', 'formula-price-sync' ),
				),
			)
		);
		$this->add_control(
			'show_source',
			array(
				'label'        => __( 'نمایش منبع نرخ', 'formula-price-sync' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __( 'نمایش', 'formula-price-sync' ),
				'label_off'    => __( 'پنهان', 'formula-price-sync' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'show_time',
			array(
				'label'        => __( 'نمایش زمان به‌روزرسانی', 'formula-price-sync' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
		$this->add_control(
			'decimals',
			array(
				'label'   => __( 'تعداد اعشار', 'formula-price-sync' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 0,
				'max'     => 4,
				'step'    => 1,
				'default' => 0,
			)
		);
		if ( 'currency' === $this->get_display_type() ) {
			$this->add_control(
				'currency',
				array(
					'label'   => __( 'ارز', 'formula-price-sync' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => 'usd',
					'options' => array(
						'usd' => 'USD',
						'eur' => 'EUR',
					),
				)
			);
		}
		$this->end_controls_section();
	}

	/**
	 * Render through the same safe service used by shortcodes.
	 *
	 * @return void
	 */
	protected function render(): void {
		echo Rate_Renderer::render( $this->get_display_type(), $this->get_settings_for_display() );
	}
}

final class Gold_Rate_Widget extends Rate_Widget_Base {
	protected function get_display_type(): string {
		return 'gold'; }
}

final class Coin_Rate_Widget extends Rate_Widget_Base {
	protected function get_display_type(): string {
		return 'coin'; }
}

final class Currency_Rate_Widget extends Rate_Widget_Base {
	protected function get_display_type(): string {
		return 'currency'; }
}

final class Smart_Calculator_Widget extends Rate_Widget_Base {
	protected function get_display_type(): string {
		return 'calculator'; }
}

final class Rates_Table_Widget extends Rate_Widget_Base {
	protected function get_display_type(): string {
		return 'rates_table'; }
}
