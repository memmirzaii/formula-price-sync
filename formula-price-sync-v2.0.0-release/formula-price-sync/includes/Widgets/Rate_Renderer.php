<?php
/**
 * Shared renderer for RateMatic shortcodes and Elementor widgets.
 *
 * @package FormulaPriceSync
 */

namespace FormulaPriceSync\Widgets;

use FormulaPriceSync\API\API_Manager;
use FormulaPriceSync\Admin\Settings_API;
use FormulaPriceSync\Engine\Calculator;
use FormulaPriceSync\Engine\Rounding;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders public rate widgets using the existing cached API and calculator.
 */
class Rate_Renderer {

	/** @var array<string, string> */
	private const RATE_KEYS = array(
		'gold'     => 'gold_18k',
		'coin'     => 'coin',
		'gold_24k' => 'gold_24k',
	);

	/**
	 * Render one display using the existing API_Manager cache.
	 *
	 * @param string     $type    Display type.
	 * @param array      $options Display options.
	 * @param array|null $input Optional calculator input, primarily for tests.
	 * @return string
	 */
	public static function render( string $type, array $options = array(), ?array $input = null ): string {
		$api                     = new API_Manager();
		$rates                   = $api->get_rates();
		$source                  = isset( $rates['source'] ) ? (string) $rates['source'] : API_Manager::get_last_source();
		$updated                 = isset( $rates['timestamp'] ) ? (string) $rates['timestamp'] : API_Manager::get_last_updated();
		$options['rate_divisor'] = Settings_API::get_rate_divisor();

		return self::render_from_rates( $type, $options, $rates, $source, $updated, $input );
	}

	/**
	 * Render from a supplied normalized-rate snapshot.
	 *
	 * @param string     $type    Display type.
	 * @param array      $options Display options.
	 * @param array      $rates   Normalized rates from API_Manager.
	 * @param string     $source  Provider label.
	 * @param string     $updated Last accepted update timestamp.
	 * @param array|null $input   Calculator values; null reads the public GET form.
	 * @return string
	 */
	public static function render_from_rates(
		string $type,
		array $options,
		array $rates,
		string $source = '',
		string $updated = '',
		?array $input = null
	): string {
		$options = self::normalize_options( $options );

		switch ( $type ) {
			case 'gold':
				return self::render_rate_card( 'gold_18k', $options, $rates, $source, $updated );
			case 'coin':
				return self::render_rate_card( 'coin', $options, $rates, $source, $updated );
			case 'currency':
				$currency = isset( $options['currency'] ) ? $options['currency'] : 'usd';
				if ( ! in_array( $currency, array( 'usd', 'eur' ), true ) ) {
					return '<div class="fps-rate-card fps-rate-error"><p>' . esc_html__( 'واحد ارز پشتیبانی نمی‌شود.', 'formula-price-sync' ) . '</p></div>';
				}
				return self::render_rate_card( $currency, $options, $rates, $source, $updated );
			case 'calculator':
				return self::render_calculator( $options, $rates, $source, $updated, $input );
			case 'rates_table':
				return self::render_rates_table( $options, $rates, $source, $updated );
			default:
				return '';
		}
	}

	/**
	 * Normalize only the display settings used by renderers.
	 *
	 * @param array $options Raw options.
	 * @return array<string, mixed>
	 */
	private static function normalize_options( array $options ): array {
		$title = isset( $options['title'] ) && is_scalar( $options['title'] )
			? sanitize_text_field( (string) $options['title'] )
			: '';
		$unit  = isset( $options['unit'] ) && is_scalar( $options['unit'] )
			? sanitize_key( (string) $options['unit'] )
			: 'store';
		if ( ! in_array( $unit, array( 'store', 'rial', 'toman' ), true ) ) {
			$unit = 'store';
		}
		$decimals = isset( $options['decimals'] ) && is_scalar( $options['decimals'] )
			? absint( $options['decimals'] )
			: 0;
		$divisor  = isset( $options['rate_divisor'] ) && is_numeric( $options['rate_divisor'] )
			? (float) $options['rate_divisor']
			: 1.0;
		if ( ! in_array( $divisor, array( 1.0, 10.0 ), true ) ) {
			$divisor = 1.0;
		}

		return array(
			'title'        => $title,
			'unit'         => $unit,
			'decimals'     => min( 4, $decimals ),
			'show_source'  => ! isset( $options['show_source'] ) || self::is_enabled( $options['show_source'] ),
			'show_time'    => ! isset( $options['show_time'] ) || self::is_enabled( $options['show_time'] ),
			'currency'     => isset( $options['currency'] ) && is_scalar( $options['currency'] ) ? sanitize_key( (string) $options['currency'] ) : 'usd',
			'rate_divisor' => $divisor,
			'form_page'    => isset( $options['form_page'] ) && is_scalar( $options['form_page'] ) ? sanitize_key( (string) $options['form_page'] ) : '',
		);
	}

	/**
	 * Interpret common checkbox/shortcode truth values.
	 *
	 * @param mixed $value Candidate value.
	 * @return bool
	 */
	private static function is_enabled( $value ): bool {
		return in_array( $value, array( true, 1, '1', 'yes', 'true', 'on' ), true );
	}

	/**
	 * Render a single rate card.
	 *
	 * @param string $rate_key Rate key.
	 * @param array  $options Display options.
	 * @param array  $rates   Normalized rates.
	 * @param string $source  Provider label.
	 * @param string $updated Timestamp.
	 * @return string
	 */
	private static function render_rate_card( string $rate_key, array $options, array $rates, string $source, string $updated ): string {
		$labels = array(
			'gold_18k' => __( 'نرخ طلا ۱۸ عیار', 'formula-price-sync' ),
			'gold_24k' => __( 'نرخ طلا ۲۴ عیار', 'formula-price-sync' ),
			'coin'     => __( 'نرخ سکه', 'formula-price-sync' ),
			'usd'      => __( 'نرخ دلار آمریکا', 'formula-price-sync' ),
			'eur'      => __( 'نرخ یورو', 'formula-price-sync' ),
		);
		$label  = isset( $labels[ $rate_key ] ) ? $labels[ $rate_key ] : '';
		$title  = '' !== $options['title'] ? $options['title'] : $label;
		$value  = isset( $rates[ $rate_key ] ) && is_numeric( $rates[ $rate_key ] ) ? (float) $rates[ $rate_key ] : 0.0;

		$html = '<div class="fps-rate-card fps-rate-card--' . esc_attr( sanitize_html_class( $rate_key ) ) . '">';
		if ( '' !== $title ) {
			$html .= '<h3 class="fps-rate-card__title">' . esc_html( $title ) . '</h3>';
		}
		if ( ! is_finite( $value ) || $value <= 0 ) {
			$html .= '<p class="fps-rate-card__unavailable">' . esc_html__( 'نرخ در دسترس نیست', 'formula-price-sync' ) . '</p>';
			return $html . self::render_metadata( $options, $source, $updated ) . '</div>';
		}

		$unit_label    = self::get_unit_label( $options['unit'], $options['rate_divisor'] );
		$display_value = self::convert_unit( $value, $options['unit'], $options['rate_divisor'] );
		$html         .= '<p class="fps-rate-card__value"><span>' . esc_html( self::format_number( $display_value, $options['decimals'] ) ) . '</span> <span class="fps-rate-card__unit">' . esc_html( $unit_label ) . '</span></p>';
		$html         .= self::render_metadata( $options, $source, $updated );

		return $html . '</div>';
	}

	/**
	 * Render all known rates as a compact table.
	 *
	 * @param array  $options Display options.
	 * @param array  $rates   Normalized rates.
	 * @param string $source  Provider label.
	 * @param string $updated Timestamp.
	 * @return string
	 */
	private static function render_rates_table( array $options, array $rates, string $source, string $updated ): string {
		$labels = array(
			'gold_18k' => __( 'طلا ۱۸ عیار', 'formula-price-sync' ),
			'gold_24k' => __( 'طلا ۲۴ عیار', 'formula-price-sync' ),
			'coin'     => __( 'سکه', 'formula-price-sync' ),
			'usd'      => __( 'دلار آمریکا', 'formula-price-sync' ),
			'eur'      => __( 'یورو', 'formula-price-sync' ),
		);
		$rows   = '';
		foreach ( $labels as $key => $label ) {
			if ( ! isset( $rates[ $key ] ) || ! is_numeric( $rates[ $key ] ) || (float) $rates[ $key ] <= 0 || ! is_finite( (float) $rates[ $key ] ) ) {
				continue;
			}
			$value = self::convert_unit( (float) $rates[ $key ], $options['unit'], $options['rate_divisor'] );
			$rows .= '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( self::format_number( $value, $options['decimals'] ) ) . '</td></tr>';
		}

		$title = '' !== $options['title'] ? $options['title'] : __( 'جدول نرخ‌ها', 'formula-price-sync' );
		$html  = '<div class="fps-rates-table"><h3>' . esc_html( $title ) . '</h3>';
		if ( '' === $rows ) {
			$html .= '<p class="fps-rate-card__unavailable">' . esc_html__( 'نرخ در دسترس نیست', 'formula-price-sync' ) . '</p>';
		} else {
			$html .= '<table><thead><tr><th>' . esc_html__( 'دارایی', 'formula-price-sync' ) . '</th><th>' . esc_html( self::get_unit_label( $options['unit'], $options['rate_divisor'] ) ) . '</th></tr></thead><tbody>' . $rows . '</tbody></table>';
		}
		$html .= self::render_metadata( $options, $source, $updated );

		return $html . '</div>';
	}

	/**
	 * Render an anonymous, read-only calculator form and optional preview.
	 *
	 * @param array      $options Display options.
	 * @param array      $rates   Normalized rates.
	 * @param string     $source  Provider label.
	 * @param string     $updated Timestamp.
	 * @param array|null $input   Explicit input for tests, or public GET input.
	 * @return string
	 */
	private static function render_calculator( array $options, array $rates, string $source, string $updated, ?array $input ): string {
		if ( null === $input ) {
			$input = isset( $_GET['fps_calc'] ) && is_array( $_GET['fps_calc'] )
				? map_deep( wp_unslash( $_GET['fps_calc'] ), 'sanitize_text_field' )
				: array();
		}
		if ( ! is_array( $input ) ) {
			$input = array();
		}
		$title = '' !== $options['title'] ? $options['title'] : __( 'ماشین‌حساب هوشمند', 'formula-price-sync' );
		$html  = '<div class="fps-smart-calculator"><h3>' . esc_html( $title ) . '</h3>';
		$html .= '<form method="get" class="fps-smart-calculator__form">';
		$html .= '<input type="hidden" name="fps_calc[submit]" value="1">';
		if ( '' !== $options['form_page'] ) {
			$html .= '<input type="hidden" name="page" value="' . esc_attr( $options['form_page'] ) . '">';
		}
		$html .= '<label><span>' . esc_html__( 'نوع محاسبه', 'formula-price-sync' ) . '</span><select name="fps_calc[source_type]">';
		$types = array(
			'gold_18k'       => __( 'طلا ۱۸ عیار', 'formula-price-sync' ),
			'gold_24k'       => __( 'طلا ۲۴ عیار', 'formula-price-sync' ),
			'coin'           => __( 'سکه', 'formula-price-sync' ),
			'currency'       => __( 'ارز', 'formula-price-sync' ),
			'custom_formula' => __( 'فرمول سفارشی', 'formula-price-sync' ),
		);
		foreach ( $types as $value => $label ) {
			$selected = isset( $input['source_type'] ) && $input['source_type'] === $value ? ' selected' : '';
			$html    .= '<option value="' . esc_attr( $value ) . '"' . $selected . '>' . esc_html( $label ) . '</option>';
		}
		$html .= '</select></label>';
		$html .= self::calculator_input( 'currency_code', __( 'واحد ارز', 'formula-price-sync' ), isset( $input['currency_code'] ) ? $input['currency_code'] : 'usd', 'text' );
		$html .= self::calculator_input( 'weight', __( 'مقدار پایه / وزن', 'formula-price-sync' ), isset( $input['weight'] ) ? $input['weight'] : '', 'number' );
		$html .= self::calculator_input( 'wage_percent', __( 'درصد اجرت', 'formula-price-sync' ), isset( $input['wage_percent'] ) ? $input['wage_percent'] : '0', 'number' );
		$html .= self::calculator_input( 'profit_percent', __( 'درصد سود', 'formula-price-sync' ), isset( $input['profit_percent'] ) ? $input['profit_percent'] : '0', 'number' );
		$html .= self::calculator_input( 'tax_percent', __( 'درصد مالیات', 'formula-price-sync' ), isset( $input['tax_percent'] ) ? $input['tax_percent'] : (string) Calculator::DEFAULT_TAX_PERCENT, 'number' );
		$html .= self::calculator_input( 'fixed_fee', __( 'هزینه ثابت', 'formula-price-sync' ), isset( $input['fixed_fee'] ) ? $input['fixed_fee'] : '0', 'number' );
		$html .= self::calculator_input( 'custom_formula', __( 'فرمول سفارشی', 'formula-price-sync' ), isset( $input['custom_formula'] ) ? $input['custom_formula'] : '', 'text' );
		$html .= '<button type="submit">' . esc_html__( 'محاسبهٔ پیش‌نمایش', 'formula-price-sync' ) . '</button></form>';

		$should_calculate = isset( $input['submit'] );
		if ( $should_calculate && ! empty( $input ) ) {
			$result = self::calculate_preview( $input, $rates );
			if ( ! $result['success'] ) {
				$html .= '<p class="fps-smart-calculator__error" role="alert">' . esc_html( $result['message'] ) . '</p>';
			} else {
				$value = self::convert_unit( $result['price'], $options['unit'], $options['rate_divisor'] );
				$html .= '<output class="fps-smart-calculator__result">' . esc_html__( 'قیمت پیش‌نمایش:', 'formula-price-sync' ) . ' ' . esc_html( self::format_number( $value, $options['decimals'] ) ) . ' ' . esc_html( self::get_unit_label( $options['unit'], $options['rate_divisor'] ) ) . '</output>';
			}
		}

		$html .= self::render_metadata( $options, $source, $updated );
		return $html . '</div>';
	}

	/**
	 * Validate calculator fields and run Calculator without touching product data.
	 *
	 * @param array $input Request data.
	 * @param array $rates Normalized rates.
	 * @return array{success:bool,price:float,message:string}
	 */
	private static function calculate_preview( array $input, array $rates ): array {
		$source_type   = isset( $input['source_type'] ) && is_scalar( $input['source_type'] ) ? sanitize_key( (string) $input['source_type'] ) : '';
		$allowed_types = array( 'gold_18k', 'gold_24k', 'coin', 'currency', 'custom_formula' );
		if ( ! in_array( $source_type, $allowed_types, true ) ) {
			return self::calculator_error();
		}

		$currency = isset( $input['currency_code'] ) && is_scalar( $input['currency_code'] ) ? sanitize_key( (string) $input['currency_code'] ) : 'usd';
		if ( 'currency' === $source_type && ! in_array( $currency, array( 'usd', 'eur' ), true ) ) {
			return self::calculator_error( __( 'واحد ارز پشتیبانی نمی‌شود.', 'formula-price-sync' ) );
		}
		$weight = self::read_nonnegative_number( $input, 'weight', 0.0 );
		$wage   = self::read_nonnegative_number( $input, 'wage_percent', 0.0 );
		$profit = self::read_nonnegative_number( $input, 'profit_percent', 0.0 );
		$tax    = self::read_nonnegative_number( $input, 'tax_percent', Calculator::DEFAULT_TAX_PERCENT );
		$fee    = self::read_nonnegative_number( $input, 'fixed_fee', 0.0 );
		if ( null === $weight || null === $wage || null === $profit || null === $tax || null === $fee || $weight <= 0 ) {
			return self::calculator_error();
		}

		$rate_key = 'currency' === $source_type ? $currency : ( 'custom_formula' === $source_type ? 'gold_18k' : $source_type );
		$rate     = isset( $rates[ $rate_key ] ) && is_numeric( $rates[ $rate_key ] ) ? (float) $rates[ $rate_key ] : 0.0;
		if ( ! is_finite( $rate ) || $rate <= 0 ) {
			return self::calculator_error( __( 'نرخ موردنیاز در دسترس نیست.', 'formula-price-sync' ) );
		}
		$rounding = isset( $input['rounding_rule'] ) && is_scalar( $input['rounding_rule'] ) ? sanitize_key( (string) $input['rounding_rule'] ) : 'none';
		if ( ! Rounding::is_valid_rule( $rounding ) ) {
			return self::calculator_error();
		}
		$formula = isset( $input['custom_formula'] ) && is_scalar( $input['custom_formula'] ) ? sanitize_text_field( (string) $input['custom_formula'] ) : '';
		$meta    = array(
			'source_type'        => $source_type,
			'weight'             => $weight,
			'base_foreign_price' => $weight,
			'wage_percent'       => $wage,
			'profit_percent'     => $profit,
			'tax_percent'        => $tax,
			'fixed_fee'          => $fee,
			'rounding_rule'      => $rounding,
			'custom_formula'     => $formula,
		);
		if ( 'currency' === $source_type ) {
			$meta['currency_code'] = $currency;
		}

		try {
			$calculation = Calculator::calculate_price( $meta, $rate );
		} catch ( \Throwable $exception ) {
			return self::calculator_error( __( 'فرمول یا ورودی محاسبه معتبر نیست.', 'formula-price-sync' ) );
		}
		$price = (float) $calculation['final_price'];
		if ( ! is_finite( $price ) || $price <= 0 || ! empty( $calculation['breakdown']['error'] ) ) {
			return self::calculator_error( __( 'فرمول یا ورودی محاسبه معتبر نیست.', 'formula-price-sync' ) );
		}

		return array(
			'success' => true,
			'price'   => $price,
			'message' => '',
		);
	}

	/**
	 * Read a finite, non-negative numeric input with a safe upper bound.
	 *
	 * @param array  $input   Input map.
	 * @param string $key     Field name.
	 * @param float  $default Default value.
	 * @return float|null
	 */
	private static function read_nonnegative_number( array $input, string $key, float $default ): ?float {
		if ( ! array_key_exists( $key, $input ) ) {
			return $default;
		}
		if ( ! is_scalar( $input[ $key ] ) ) {
			return null;
		}
		$value = trim( (string) $input[ $key ] );
		if ( '' === $value || ! is_numeric( $value ) ) {
			return null;
		}
		$number = (float) $value;
		if ( ! is_finite( $number ) || $number < 0 || $number > 1000000000000 ) {
			return null;
		}
		return $number;
	}

	/**
	 * Return a translated safe calculator error.
	 *
	 * @param string|null $message Message.
	 * @return array{success:bool,price:float,message:string}
	 */
	private static function calculator_error( ?string $message = null ): array {
		return array(
			'success' => false,
			'price'   => 0.0,
			'message' => null === $message ? __( 'لطفاً مقادیر معتبر و غیرمنفی وارد کنید.', 'formula-price-sync' ) : $message,
		);
	}

	/**
	 * Render a calculator input with scalar-only values.
	 *
	 * @param string $key Field key.
	 * @param string $label Label.
	 * @param mixed  $value Value.
	 * @param string $type Input type.
	 * @return string
	 */
	private static function calculator_input( string $key, string $label, $value, string $type ): string {
		$value      = is_scalar( $value ) ? (string) $value : '';
		$input_type = 'number' === $type ? 'number' : 'text';
		$step       = 'number' === $input_type ? ' step="any" min="0"' : '';
		return '<label><span>' . esc_html( $label ) . '</span><input type="' . esc_attr( $input_type ) . '" name="fps_calc[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '"' . $step . '></label>';
	}

	/**
	 * Render escaped provider and timestamp metadata.
	 *
	 * @param array  $options Display options.
	 * @param string $source Provider.
	 * @param string $updated Timestamp.
	 * @return string
	 */
	private static function render_metadata( array $options, string $source, string $updated ): string {
		$items = array();
		if ( $options['show_source'] && '' !== $source && 'unknown' !== $source ) {
			$items[] = '<span class="fps-rate-card__source">' . esc_html__( 'منبع:', 'formula-price-sync' ) . ' ' . esc_html( $source ) . '</span>';
		}
		if ( $options['show_time'] && '' !== $updated ) {
			$items[] = '<time class="fps-rate-card__updated">' . esc_html( $updated ) . '</time>';
		}
		return empty( $items ) ? '' : '<p class="fps-rate-card__meta">' . implode( ' · ', $items ) . '</p>';
	}

	/**
	 * Convert from the currently configured storage unit to requested display unit.
	 *
	 * @param float  $value Rate or calculated amount.
	 * @param string $unit Requested unit.
	 * @param float  $divisor Storage divisor.
	 * @return float
	 */
	private static function convert_unit( float $value, string $unit, float $divisor ): float {
		if ( 'store' === $unit ) {
			return $value;
		}
		$canonical_rial = $value * $divisor;
		return 'toman' === $unit ? $canonical_rial / 10 : $canonical_rial;
	}

	/**
	 * Resolve unit label for the selected or configured unit.
	 *
	 * @param string $unit Requested unit.
	 * @param float  $divisor Storage divisor.
	 * @return string
	 */
	private static function get_unit_label( string $unit, float $divisor ): string {
		if ( 'store' === $unit ) {
			return 10.0 === $divisor ? __( 'تومان', 'formula-price-sync' ) : __( 'ریال', 'formula-price-sync' );
		}
		return 'toman' === $unit ? __( 'تومان', 'formula-price-sync' ) : __( 'ریال', 'formula-price-sync' );
	}

	/**
	 * Format a finite amount using the selected decimal precision.
	 *
	 * @param float $value Amount.
	 * @param int   $decimals Decimals.
	 * @return string
	 */
	private static function format_number( float $value, int $decimals ): string {
		if ( ! is_finite( $value ) ) {
			return '0';
		}
		return number_format( $value, min( 4, max( 0, $decimals ) ), '.', ',' );
	}
}
