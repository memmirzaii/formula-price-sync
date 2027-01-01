<?php
/**
 * Quick Edit controls for automatic product pricing.
 *
 * @package FormulaPriceSync
 */

namespace FormulaPriceSync\Admin;

use FormulaPriceSync\Engine\Rounding;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds secure, partial-update Quick Edit controls to the WooCommerce product list.
 */
class Quick_Edit {

	const COLUMN_ID    = 'fps_auto_pricing';
	const NONCE_ACTION = 'fps_quick_edit';
	const NONCE_FIELD  = '_fps_quick_edit_nonce';
	const POST_FIELDS  = '_fps_qe';
	const PRESENT_KEY  = '_fps_qe_present';

	/**
	 * Register product-list and save hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_filter( 'manage_edit-product_columns', array( __CLASS__, 'register_column' ), 99 );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
		add_action( 'quick_edit_custom_box', array( __CLASS__, 'render_quick_edit' ), 10, 2 );
		add_action( 'save_post_product', array( __CLASS__, 'save_product' ), 10, 3 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_scripts' ) );
	}

	/**
	 * Add a product-list column that also carries row data for Quick Edit.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public static function register_column( array $columns ): array {
		$columns[ self::COLUMN_ID ] = esc_html__( 'قیمت‌گذاری خودکار', 'formula-price-sync' );
		return $columns;
	}

	/**
	 * Render status and escaped values used to preload the Quick Edit row.
	 *
	 * @param string $column  Column ID.
	 * @param int    $post_id Product ID.
	 * @return void
	 */
	public static function render_column( string $column, int $post_id ): void {
		if ( self::COLUMN_ID !== $column ) {
			return;
		}

		$values = self::get_product_values( $post_id );
		$active = 'yes' === $values['_fps_enable'];
		$locked = 'yes' === $values['_fps_price_locked'];

		echo '<span class="fps-qe-status">';
		echo esc_html( $active ? __( 'فعال', 'formula-price-sync' ) : __( 'غیرفعال', 'formula-price-sync' ) );
		if ( $locked ) {
			echo ' · ' . esc_html__( 'قفل', 'formula-price-sync' );
		}
		echo '</span>';
		echo '<span class="fps-qe-data" hidden';
		foreach ( $values as $key => $value ) {
			$attribute = str_replace( '_fps_', '', $key );
			$attribute = str_replace( '_', '-', $attribute );
			echo ' data-' . esc_attr( $attribute ) . '="' . esc_attr( (string) $value ) . '"';
		}
		echo '></span>';
	}

	/**
	 * Render the custom fields in WordPress's inline-edit row.
	 *
	 * @param string $column   Column ID.
	 * @param string $post_type Post type.
	 * @return void
	 */
	public static function render_quick_edit( string $column, string $post_type ): void {
		if ( self::COLUMN_ID !== $column || 'product' !== $post_type ) {
			return;
		}

		$source_options   = array(
			'gold_18k'       => __( 'طلا ۱۸ عیار', 'formula-price-sync' ),
			'gold_24k'       => __( 'طلا ۲۴ عیار', 'formula-price-sync' ),
			'coin'           => __( 'سکه', 'formula-price-sync' ),
			'currency'       => __( 'ارز', 'formula-price-sync' ),
			'custom_formula' => __( 'فرمول سفارشی', 'formula-price-sync' ),
		);
		$rounding_options = Rounding::get_rule_labels();

		echo '<fieldset class="inline-edit-col-right fps-quick-edit-fields"><div class="inline-edit-col">';
		echo '<h4>' . esc_html__( 'قیمت‌گذاری خودکار', 'formula-price-sync' ) . '</h4>';
		echo '<input type="hidden" name="' . esc_attr( self::NONCE_FIELD ) . '" value="' . esc_attr( wp_create_nonce( self::NONCE_ACTION ) ) . '">';
		echo '<input type="hidden" name="' . esc_attr( self::PRESENT_KEY ) . '[_fps_enable]" value="1">';
		echo '<label class="alignleft"><input type="checkbox" name="' . esc_attr( self::POST_FIELDS ) . '[_fps_enable]" value="yes"> ' . esc_html__( 'فعال‌سازی خودکار', 'formula-price-sync' ) . '</label>';
		echo '<input type="hidden" name="' . esc_attr( self::PRESENT_KEY ) . '[_fps_price_locked]" value="1">';
		echo '<label class="alignleft"><input type="checkbox" name="' . esc_attr( self::POST_FIELDS ) . '[_fps_price_locked]" value="yes"> ' . esc_html__( 'قفل قیمت', 'formula-price-sync' ) . '</label>';

		self::render_select( '_fps_source_type', __( 'منبع محاسبه', 'formula-price-sync' ), $source_options );
		self::render_select(
			'_fps_currency_code',
			__( 'واحد ارز', 'formula-price-sync' ),
			array(
				'usd' => __( 'دلار آمریکا (USD)', 'formula-price-sync' ),
				'eur' => __( 'یورو (EUR)', 'formula-price-sync' ),
			)
		);

		self::render_number( '_fps_base_foreign_price', __( 'مقدار پایه / وزن', 'formula-price-sync' ), 'any' );
		self::render_number( '_fps_wage_percent', __( 'درصد اجرت', 'formula-price-sync' ), '0.01' );
		self::render_number( '_fps_profit_percent', __( 'درصد سود', 'formula-price-sync' ), '0.01' );
		self::render_number( '_fps_tax_percent', __( 'درصد مالیات', 'formula-price-sync' ), '0.01' );
		self::render_number( '_fps_fixed_fee', __( 'هزینه ثابت', 'formula-price-sync' ), 'any' );
		self::render_select( '_fps_rounding_rule', __( 'قانون گرد کردن', 'formula-price-sync' ), $rounding_options );
		echo '<label class="fps-qe-formula-label"><span>' . esc_html__( 'فرمول سفارشی', 'formula-price-sync' ) . '</span>';
		echo '<textarea name="' . esc_attr( self::POST_FIELDS ) . '[_fps_custom_formula]" rows="2"></textarea></label>';
		echo '</div></fieldset>';
	}

	/**
	 * Save only fields present in the Quick Edit request.
	 *
	 * @param int      $post_id Product ID.
	 * @param \WP_Post $post    Post object.
	 * @param bool     $update  Whether this is an existing post.
	 * @return void
	 */
	public static function save_product( int $post_id, $post = null, bool $update = true ): void {
		$has_quick_edit_data = isset( $_POST[ self::POST_FIELDS ] ) || isset( $_POST[ self::PRESENT_KEY ] );
		if ( ! $has_quick_edit_data && ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}

		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			self::reject_request( __( 'درخواست ویرایش سریع نامعتبر است.', 'formula-price-sync' ) );
		}
		if ( ! is_scalar( $_POST[ self::NONCE_FIELD ] ) ) {
			self::reject_request( __( 'درخواست ویرایش سریع نامعتبر است.', 'formula-price-sync' ) );
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			self::reject_request( __( 'اعتبار امنیتی درخواست ویرایش سریع تأیید نشد.', 'formula-price-sync' ) );
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			self::reject_request( __( 'اجازهٔ ویرایش این محصول را ندارید.', 'formula-price-sync' ) );
		}
		if ( 'product' !== get_post_type( $post_id ) ) {
			return;
		}

		$posted  = isset( $_POST[ self::POST_FIELDS ] ) && is_array( $_POST[ self::POST_FIELDS ] )
			? map_deep( wp_unslash( $_POST[ self::POST_FIELDS ] ), 'sanitize_text_field' )
			: array();
		$present = isset( $_POST[ self::PRESENT_KEY ] ) && is_array( $_POST[ self::PRESENT_KEY ] )
			? map_deep( wp_unslash( $_POST[ self::PRESENT_KEY ] ), 'sanitize_text_field' )
			: array();
		$updates = array();

		foreach ( array( '_fps_enable', '_fps_price_locked' ) as $toggle_key ) {
			if ( ! isset( $present[ $toggle_key ] ) ) {
				continue;
			}
			if ( ! is_scalar( $present[ $toggle_key ] ) || '1' !== (string) $present[ $toggle_key ] ) {
				self::reject_request( __( 'یکی از گزینه‌های ویرایش سریع نامعتبر است.', 'formula-price-sync' ) );
			}
			if ( isset( $posted[ $toggle_key ] ) && ( ! is_scalar( $posted[ $toggle_key ] ) || 'yes' !== sanitize_key( (string) $posted[ $toggle_key ] ) ) ) {
				self::reject_request( __( 'مقدار یکی از گزینه‌های ویرایش سریع نامعتبر است.', 'formula-price-sync' ) );
			}
			$updates[ $toggle_key ] = isset( $posted[ $toggle_key ] ) ? 'yes' : 'no';
		}

		if ( array_key_exists( '_fps_source_type', $posted ) ) {
			if ( ! is_scalar( $posted['_fps_source_type'] ) ) {
				self::reject_request( __( 'منبع محاسبه انتخاب‌شده معتبر نیست.', 'formula-price-sync' ) );
			}
			$source = sanitize_key( (string) $posted['_fps_source_type'] );
			if ( ! in_array( $source, array( 'gold_18k', 'gold_24k', 'coin', 'currency', 'custom_formula' ), true ) ) {
				self::reject_request( __( 'منبع محاسبه انتخاب‌شده معتبر نیست.', 'formula-price-sync' ) );
			}
			$updates['_fps_source_type'] = $source;
		}

		if ( array_key_exists( '_fps_currency_code', $posted ) ) {
			if ( ! is_scalar( $posted['_fps_currency_code'] ) ) {
				self::reject_request( __( 'واحد ارز انتخاب‌شده معتبر نیست.', 'formula-price-sync' ) );
			}
			$currency = sanitize_key( (string) $posted['_fps_currency_code'] );
			if ( ! in_array( $currency, array( 'usd', 'eur' ), true ) ) {
				self::reject_request( __( 'واحد ارز انتخاب‌شده معتبر نیست.', 'formula-price-sync' ) );
			}
			$updates['_fps_currency_code'] = $currency;
		}

		foreach ( array( '_fps_base_foreign_price', '_fps_wage_percent', '_fps_profit_percent', '_fps_tax_percent', '_fps_fixed_fee' ) as $numeric_key ) {
			if ( ! array_key_exists( $numeric_key, $posted ) ) {
				continue;
			}
			if ( ! is_scalar( $posted[ $numeric_key ] ) ) {
				self::reject_request( __( 'یکی از مقادیر عددی نامعتبر است.', 'formula-price-sync' ) );
			}
			$value = trim( (string) $posted[ $numeric_key ] );
			if ( '' === $value ) {
				continue;
			}
			if ( ! is_numeric( $value ) || ! is_finite( (float) $value ) || (float) $value < 0 ) {
				self::reject_request( __( 'یکی از مقادیر عددی نامعتبر است.', 'formula-price-sync' ) );
			}
			$updates[ $numeric_key ] = (float) $value;
		}

		if ( array_key_exists( '_fps_rounding_rule', $posted ) ) {
			if ( ! is_scalar( $posted['_fps_rounding_rule'] ) ) {
				self::reject_request( __( 'قانون گرد کردن انتخاب‌شده معتبر نیست.', 'formula-price-sync' ) );
			}
			$rounding = sanitize_key( (string) $posted['_fps_rounding_rule'] );
			if ( ! Rounding::is_valid_rule( $rounding ) ) {
				self::reject_request( __( 'قانون گرد کردن انتخاب‌شده معتبر نیست.', 'formula-price-sync' ) );
			}
			$updates['_fps_rounding_rule'] = $rounding;
		}

		if ( array_key_exists( '_fps_custom_formula', $posted ) ) {
			if ( ! is_scalar( $posted['_fps_custom_formula'] ) ) {
				self::reject_request( __( 'فرمول سفارشی واردشده معتبر نیست.', 'formula-price-sync' ) );
			}
			$updates['_fps_custom_formula'] = sanitize_textarea_field( $posted['_fps_custom_formula'] );
		}

		foreach ( $updates as $meta_key => $value ) {
			update_post_meta( $post_id, $meta_key, $value );
		}
	}

	/**
	 * Enqueue the Quick Edit row-preload script on the product list.
	 *
	 * @param string $hook Current admin hook.
	 * @return void
	 */
	public static function enqueue_scripts( string $hook ): void {
		if ( 'edit.php' !== $hook ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'edit-product' !== $screen->id ) {
			return;
		}

		wp_enqueue_script(
			'fps-quick-edit',
			FPS_URL . 'assets/js/quick-edit.js',
			array( 'jquery', 'inline-edit-post' ),
			FPS_VERSION,
			true
		);
	}

	/**
	 * Load current meta values with safe defaults for the inline-edit form.
	 *
	 * @param int $post_id Product ID.
	 * @return array<string, string>
	 */
	private static function get_product_values( int $post_id ): array {
		$values   = array();
		$defaults = array(
			'_fps_enable'             => 'no',
			'_fps_price_locked'       => 'no',
			'_fps_source_type'        => 'gold_18k',
			'_fps_currency_code'      => 'usd',
			'_fps_base_foreign_price' => '',
			'_fps_wage_percent'       => '',
			'_fps_profit_percent'     => '',
			'_fps_tax_percent'        => (string) \FormulaPriceSync\Engine\Calculator::DEFAULT_TAX_PERCENT,
			'_fps_fixed_fee'          => '',
			'_fps_rounding_rule'      => 'none',
			'_fps_custom_formula'     => '',
		);
		foreach ( $defaults as $key => $default ) {
			$value          = get_post_meta( $post_id, $key, true );
			$values[ $key ] = ( '' === $value || null === $value ) ? $default : (string) $value;
		}
		return $values;
	}

	/**
	 * Render a validated select field.
	 *
	 * @param string $key     Meta key.
	 * @param string $label   Field label.
	 * @param array  $options Allowed options.
	 * @return void
	 */
	private static function render_select( string $key, string $label, array $options ): void {
		echo '<label class="fps-qe-field"><span>' . esc_html( $label ) . '</span><select name="' . esc_attr( self::POST_FIELDS ) . '[' . esc_attr( $key ) . ']">';
		foreach ( $options as $value => $text ) {
			echo '<option value="' . esc_attr( (string) $value ) . '">' . esc_html( $text ) . '</option>';
		}
		echo '</select></label>';
	}

	/**
	 * Render a numeric Quick Edit field.
	 *
	 * @param string $key  Meta key.
	 * @param string $label Field label.
	 * @param string $step Input step.
	 * @return void
	 */
	private static function render_number( string $key, string $label, string $step ): void {
		echo '<label class="fps-qe-field"><span>' . esc_html( $label ) . '</span><input type="number" min="0" step="' . esc_attr( $step ) . '" name="' . esc_attr( self::POST_FIELDS ) . '[' . esc_attr( $key ) . ']" value=""></label>';
	}

	/**
	 * Stop an invalid inline-edit request before it writes any product metadata.
	 *
	 * @param string $message Error message.
	 * @return void
	 */
	private static function reject_request( string $message ): void {
		wp_die( esc_html( $message ), esc_html__( 'خطای ویرایش سریع', 'formula-price-sync' ), array( 'response' => 403 ) );
	}
}
