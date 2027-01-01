<?php
/**
 * Historical rates / sync history dashboard tab with CSV export.
 *
 * @package FormulaPriceSync
 */

namespace FormulaPriceSync\Admin;

use FormulaPriceSync\API\API_Manager;
use FormulaPriceSync\API\Circuit_Breaker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class History_Page
 *
 * Shows last accepted rates, recent sync summary, and provides CSV export.
 */
class History_Page {

	/**
	 * Render history view.
	 *
	 * @return void
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'شما دسترسی لازم را ندارید.', 'formula-price-sync' ) );
		}

		$last_rates = get_option( Circuit_Breaker::LAST_ACCEPTED_OPTION, array() );
		if ( ! is_array( $last_rates ) ) {
			$last_rates = array();
		}

		$api    = new API_Manager();
		$cached = $api->get_rates();

			// Enqueue history-only calendar and CSV assets.
			$today_parts  = explode( '-', current_time( 'Y-m-d' ) );
			$today_jalali = History_Export_Helper::gregorian_to_jalali(
				(int) $today_parts[0],
				(int) $today_parts[1],
				(int) $today_parts[2]
			);
			wp_enqueue_style(
				'fps-history-calendar',
				FPS_URL . 'assets/css/history-calendar.css',
				array(),
				FPS_VERSION
			);
			wp_enqueue_script(
				'fps-history-calendar',
				FPS_URL . 'assets/js/history-calendar.js',
				array(),
				FPS_VERSION,
				true
			);
			wp_localize_script(
				'fps-history-calendar',
				'FPSHistoryCalendar',
				array(
					'currentYear' => is_array( $today_jalali ) ? $today_jalali[0] : ( (int) $today_parts[0] - 621 ),
					'i18n'        => array(
						'year'      => esc_html__( 'سال', 'formula-price-sync' ),
						'month'     => esc_html__( 'ماه', 'formula-price-sync' ),
						'day'       => esc_html__( 'روز', 'formula-price-sync' ),
						'choose'    => esc_html__( 'انتخاب کنید', 'formula-price-sync' ),
						'invalid'   => esc_html__( 'تاریخ انتخاب‌شده معتبر نیست.', 'formula-price-sync' ),
						'january'   => esc_html__( 'فروردین', 'formula-price-sync' ),
						'february'  => esc_html__( 'اردیبهشت', 'formula-price-sync' ),
						'march'     => esc_html__( 'خرداد', 'formula-price-sync' ),
						'april'     => esc_html__( 'تیر', 'formula-price-sync' ),
						'may'       => esc_html__( 'مرداد', 'formula-price-sync' ),
						'june'      => esc_html__( 'شهریور', 'formula-price-sync' ),
						'july'      => esc_html__( 'مهر', 'formula-price-sync' ),
						'august'    => esc_html__( 'آبان', 'formula-price-sync' ),
						'september' => esc_html__( 'آذر', 'formula-price-sync' ),
						'october'   => esc_html__( 'دی', 'formula-price-sync' ),
						'november'  => esc_html__( 'بهمن', 'formula-price-sync' ),
						'december'  => esc_html__( 'اسفند', 'formula-price-sync' ),
					),
				)
			);
			wp_enqueue_script(
				'fps-history',
				FPS_URL . 'assets/js/history-page.js',
				array( 'fps-history-calendar' ),
				FPS_VERSION,
				true
			);
			wp_localize_script(
				'fps-history',
				'FPSHistory',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'fps_history_csv' ),
					'i18n'    => array(
						'exporting'  => esc_html__( 'در حال تولید خروجی CSV...', 'formula-price-sync' ),
						'done'       => esc_html__( 'فایل آماده دانلود است.', 'formula-price-sync' ),
						'error'      => esc_html__( 'خطا در تولید فایل', 'formula-price-sync' ),
						'rangeError' => esc_html__( 'تاریخ شروع نباید پس از تاریخ پایان باشد.', 'formula-price-sync' ),
					),
				)
			);
		?>
		<div class="wrap fps-admin-wrap">
			<div class="fps-page-header">
				<div class="fps-logo-icon">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--fps-color-accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
				</div>
				<h1><?php esc_html_e( 'تاریخچه نرخ و همگام‌سازی', 'formula-price-sync' ); ?></h1>
			</div>

			<div class="fps-grid" style="margin-top: var(--fps-gap-lg);">
				<div class="fps-card">
					<div class="fps-card-header">
						<h2><?php esc_html_e( 'آخرین نرخ پذیرفته‌شده (Circuit Breaker)', 'formula-price-sync' ); ?></h2>
					</div>
					<?php self::render_rate_list( $last_rates ); ?>
				</div>
				<div class="fps-card">
					<div class="fps-card-header">
						<h2><?php esc_html_e( 'نرخ فعلی کش‌شده', 'formula-price-sync' ); ?></h2>
					</div>
					<?php self::render_rate_list( $cached ); ?>
				</div>
			</div>

			<div class="fps-card" style="margin-top: var(--fps-gap-lg);">
				<div class="fps-card-header">
					<h2><?php esc_html_e( 'خروجی CSV تاریخچه قیمت‌ها', 'formula-price-sync' ); ?></h2>
					<div class="fps-card-actions">
						<button type="button"
							id="fps-export-csv"
							class="fps-btn fps-btn-primary"
							data-action="fps_export_history_csv">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-left: 4px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
							<?php esc_html_e( 'دانلود CSV کامل', 'formula-price-sync' ); ?>
						</button>
					</div>
				</div>

					<div id="fps-csv-filters" class="fps-csv-filters" style="margin-top: var(--fps-gap-md); padding: var(--fps-gap-md); background: var(--fps-color-bg); border-radius: var(--fps-radius-md);">
					<h3><?php esc_html_e( 'فیلترهای خروجی', 'formula-price-sync' ); ?></h3>
					<div class="fps-form-row">
						<label for="fps_csv_start_date" class="fps-form-label"><?php esc_html_e( 'از تاریخ', 'formula-price-sync' ); ?></label>
						<div class="fps-form-field">
							<input type="date" id="fps_csv_start_date" name="start_date" class="regular-text fps-history-fallback-date" data-fps-jalali-date aria-describedby="fps_csv_start_date_help">
							<p id="fps_csv_start_date_help" class="description"><?php esc_html_e( 'بدون جاوااسکریپت از انتخابگر تاریخ مرورگر استفاده کنید؛ برای تولید CSV جاوااسکریپت را فعال کنید.', 'formula-price-sync' ); ?></p>
						</div>
					</div>
					<div class="fps-form-row">
						<label for="fps_csv_end_date" class="fps-form-label"><?php esc_html_e( 'تا تاریخ', 'formula-price-sync' ); ?></label>
						<div class="fps-form-field">
					<input type="date" id="fps_csv_end_date" name="end_date" class="regular-text fps-history-fallback-date" data-fps-jalali-date aria-describedby="fps_csv_end_date_help">
					<p id="fps_csv_end_date_help" class="description"><?php esc_html_e( 'بدون جاوااسکریپت از انتخابگر تاریخ مرورگر استفاده کنید؛ برای تولید CSV جاوااسکریپت را فعال کنید.', 'formula-price-sync' ); ?></p>
						</div>
					</div>
					<div class="fps-form-row">
						<label for="fps_csv_trigger_type" class="fps-form-label"><?php esc_html_e( 'نوع تراکنش', 'formula-price-sync' ); ?></label>
						<div class="fps-form-field">
							<select id="fps_csv_trigger_type" name="trigger_type">
								<option value=""><?php esc_html_e( 'همه موارد', 'formula-price-sync' ); ?></option>
								<option value="scheduled"><?php esc_html_e( 'برنامه‌ریزی‌شده', 'formula-price-sync' ); ?></option>
								<option value="manual"><?php esc_html_e( 'دستی', 'formula-price-sync' ); ?></option>
								<option value="api_webhook"><?php esc_html_e( 'به‌روزرسانی وب‌هوک', 'formula-price-sync' ); ?></option>
							</select>
						</div>
					</div>
					<div class="fps-form-row">
						<label for="fps_csv_product_id" class="fps-form-label"><?php esc_html_e( 'شناسه محصول (اختیاری)', 'formula-price-sync' ); ?></label>
						<div class="fps-form-field">
							<input type="number" id="fps_csv_product_id" name="product_id" min="1" class="regular-text" placeholder="شناسه محصول">
						</div>
					</div>
					<div class="fps-form-row">
						<div class="fps-form-field" style="margin-right: auto;">
							<button type="button"
								id="fps-confirm-export-csv"
								class="fps-btn fps-btn-primary">
								<?php esc_html_e( 'تولید و دانلود', 'formula-price-sync' ); ?>
							</button>
							<span id="fps-csv-status" class="fps-desc" style="display: none; margin-right: var(--fps-gap-md);"></span>
						</div>
					</div>
				</div>
			</div>

			<p class="fps-desc" style="margin-top: var(--fps-gap-lg);">
				<?php esc_html_e( 'برای مشاهده تغییرات قیمت محصولات به منوی «تاریخچه قیمت» مراجعه کنید.', 'formula-price-sync' ); ?>
			</p>
		</div>
		<?php
	}

		/**
		 * Render a safe table of current rate values.
		 *
		 * @param array $rates Rates.
		 * @return void
		 */
	private static function render_rate_list( array $rates ): void {
		if ( empty( $rates ) ) {
			echo '<p class="fps-desc">' . esc_html__( 'داده‌ای موجود نیست.', 'formula-price-sync' ) . '</p>';
			return;
		}
		$labels = array(
			'usd'       => 'USD',
			'eur'       => 'EUR',
			'gold_18k'  => esc_html__( 'طلا ۱۸', 'formula-price-sync' ),
			'gold_24k'  => esc_html__( 'طلا ۲۴', 'formula-price-sync' ),
			'coin'      => esc_html__( 'سکه', 'formula-price-sync' ),
			'source'    => esc_html__( 'منبع', 'formula-price-sync' ),
			'timestamp' => esc_html__( 'زمان', 'formula-price-sync' ),
		);
		echo '<table class="widefat striped fps-rates-table"><tbody>';
		foreach ( $labels as $key => $label ) {
			if ( ! isset( $rates[ $key ] ) ) {
				continue;
			}
			$val = $rates[ $key ];
			if ( 'timestamp' === $key && is_numeric( $val ) ) {
				$val = date_i18n( 'Y/m/d H:i', (int) $val );
			} elseif ( is_numeric( $val ) && 'source' !== $key ) {
				$val = number_format_i18n( (float) $val, 0 );
			}
			echo '<tr><th>' . esc_html( $label ) . '</th><td>' . esc_html( (string) $val ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * AJAX handler to export price history as CSV.
	 */
	public static function ajax_export_history_csv() {
		check_ajax_referer( 'fps_history_csv', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'دسترسی ندارید.', 'formula-price-sync' ) ) );
		}
		foreach ( array( 'start_date', 'end_date', 'trigger_type', 'product_id' ) as $filter_key ) {
			if ( isset( $_POST[ $filter_key ] ) && ! is_scalar( $_POST[ $filter_key ] ) ) {
				wp_send_json_error( array( 'message' => esc_html__( 'مقدار فیلتر معتبر نیست.', 'formula-price-sync' ) ), 400 );
			}
		}

		$raw_start_date = isset( $_POST['start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['start_date'] ) ) : '';
		$raw_end_date   = isset( $_POST['end_date'] ) ? sanitize_text_field( wp_unslash( $_POST['end_date'] ) ) : '';
		$start_date     = History_Export_Helper::validate_gregorian_date( $raw_start_date );
		$end_date       = History_Export_Helper::validate_gregorian_date( $raw_end_date );
		if ( false === $start_date || false === $end_date ) {
			wp_send_json_error( array( 'message' => esc_html__( 'قالب تاریخ معتبر نیست؛ تاریخ را به‌صورت YYYY-MM-DD انتخاب کنید.', 'formula-price-sync' ) ), 400 );
		}
		if ( null !== $start_date && null !== $end_date && $start_date > $end_date ) {
			wp_send_json_error( array( 'message' => esc_html__( 'تاریخ شروع نباید پس از تاریخ پایان باشد.', 'formula-price-sync' ) ), 400 );
		}
		$trigger_type = isset( $_POST['trigger_type'] ) ? sanitize_key( wp_unslash( $_POST['trigger_type'] ) ) : '';
		$product_id   = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		if ( ! in_array( $trigger_type, array( '', 'scheduled', 'manual', 'api_webhook' ), true ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'نوع تراکنش معتبر نیست.', 'formula-price-sync' ) ), 400 );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'fps_price_logs';

			$results = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT id, product_id, variation_id, old_price, new_price, source_rate, trigger_type, created_at
					FROM %i
					WHERE ( %d = 0 OR DATE(created_at) >= %s )
					  AND ( %d = 0 OR DATE(created_at) <= %s )
					  AND ( %d = 0 OR trigger_type = %s )
					  AND ( %d = 0 OR product_id = %d )
					ORDER BY created_at DESC',
					$table,
					null === $start_date ? 0 : 1,
					null === $start_date ? '' : $start_date,
					null === $end_date ? 0 : 1,
					null === $end_date ? '' : $end_date,
					'' === $trigger_type ? 0 : 1,
					$trigger_type,
					$product_id > 0 ? 1 : 0,
					$product_id
				),
				ARRAY_A
			);
		if ( ! is_array( $results ) ) {
			$results = array();
		}

		$filename = sprintf( 'fps-price-history-%s.csv', gmdate( 'Ymd-His' ) );

		// Discard notices or markup captured before the CSV response begins.
		while ( ob_get_level() > 0 ) {
			if ( ! @ob_end_clean() ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Must discard accidental buffered output.
				break;
			}
		}

		$output = fopen( 'php://output', 'w' );
		if ( false === $output ) {
			wp_die( esc_html__( 'امکان ایجاد خروجی CSV وجود ندارد.', 'formula-price-sync' ) );
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );
		fwrite( $output, History_Export_Helper::get_utf8_bom() );

		$headers = array(
			__( 'شناسه', 'formula-price-sync' ),
			__( 'شناسه محصول', 'formula-price-sync' ),
			__( 'شناسه تنوع', 'formula-price-sync' ),
			__( 'قیمت قبلی (ریال)', 'formula-price-sync' ),
			__( 'قیمت جدید (ریال)', 'formula-price-sync' ),
			__( 'نرخ منبع (ریال)', 'formula-price-sync' ),
			__( 'نوع تراکنش', 'formula-price-sync' ),
			__( 'تاریخ و زمان', 'formula-price-sync' ),
		);
		fputcsv( $output, $headers, ',', '"', '' );

		foreach ( $results as $row ) {
			$trigger_label = self::get_trigger_label( (string) ( $row['trigger_type'] ?? '' ) );
			$line          = array(
				absint( $row['id'] ),
				absint( $row['product_id'] ),
				absint( $row['variation_id'] ),
				History_Export_Helper::numeric_cell( $row['old_price'] ),
				History_Export_Helper::numeric_cell( $row['new_price'] ),
				History_Export_Helper::numeric_cell( $row['source_rate'] ),
				History_Export_Helper::safe_text_cell( $trigger_label ),
				History_Export_Helper::safe_text_cell( $row['created_at'] ),
			);
			fputcsv( $output, $line, ',', '"', '' );
		}

		fclose( $output );
		die();
	}

	/**
	 * Get human-readable label for trigger type.
	 *
	 * @param string $trigger_type
	 * @return string
	 */
	private static function get_trigger_label( string $trigger_type ): string {
		$labels = array(
			'scheduled'   => esc_html__( 'برنامه‌ریزی‌شده', 'formula-price-sync' ),
			'manual'      => esc_html__( 'دستی', 'formula-price-sync' ),
			'api_webhook' => esc_html__( 'به‌روزرسانی وب‌هوک', 'formula-price-sync' ),
		);
		return $labels[ $trigger_type ] ?? $trigger_type;
	}
}
