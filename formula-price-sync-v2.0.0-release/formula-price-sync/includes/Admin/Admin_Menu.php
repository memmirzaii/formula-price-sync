<?php
/**
 * Admin top-level menu and dashboard page.
 *
 * @package FormulaPriceSync
 */

namespace FormulaPriceSync\Admin;

use FormulaPriceSync\API\API_Manager;
use FormulaPriceSync\Queue\Action_Scheduler_Handler;
use FormulaPriceSync\Helpers\Formatter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Admin_Menu
 */
class Admin_Menu {

	const MENU_SLUG = 'formula-price-sync';

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'wp_ajax_fps_export_history_csv', array( History_Page::class, 'ajax_export_history_csv' ) );
	}

	/**
	 * Register menus and submenus.
	 *
	 * @return void
	 */
	public static function register_menu(): void {
		add_menu_page(
			__( 'طلا ارز پرو', 'formula-price-sync' ),
			__( 'طلا ارز پرو', 'formula-price-sync' ),
			'manage_woocommerce',
			self::MENU_SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-chart-line',
			56
		);

		add_submenu_page( self::MENU_SLUG, __( 'داشبورد', 'formula-price-sync' ), __( 'داشبورد', 'formula-price-sync' ), 'manage_woocommerce', self::MENU_SLUG, array( __CLASS__, 'render_page' ) );
		add_submenu_page( self::MENU_SLUG, __( 'همگام‌سازی دسته‌ای', 'formula-price-sync' ), __( 'همگام‌سازی دسته‌ای', 'formula-price-sync' ), 'manage_woocommerce', 'fps-bulk', array( Bulk_Form_Page::class, 'render' ) );
		add_submenu_page( self::MENU_SLUG, __( 'تاریخچه قیمت', 'formula-price-sync' ), __( 'تاریخچه قیمت', 'formula-price-sync' ), 'manage_woocommerce', 'fps-logs', array( Log_List_Page::class, 'render' ) );
		add_submenu_page( self::MENU_SLUG, __( 'تاریخچه نرخ', 'formula-price-sync' ), __( 'تاریخچه نرخ', 'formula-price-sync' ), 'manage_woocommerce', 'fps-history', array( History_Page::class, 'render' ) );
		add_submenu_page( self::MENU_SLUG, __( 'وضعیت سیستم', 'formula-price-sync' ), __( 'وضعیت سیستم', 'formula-price-sync' ), 'manage_woocommerce', 'fps-health', array( '\FormulaPriceSync\Admin\System_Health_Page', 'render' ) );
		add_submenu_page( self::MENU_SLUG, __( 'تنظیمات', 'formula-price-sync' ), __( 'تنظیمات', 'formula-price-sync' ), 'manage_woocommerce', 'fps-settings', array( __CLASS__, 'render_settings_page' ) );
		Smart_Calculator_Page::register_menu();
	}

	/**
	 * Enqueue assets on plugin admin pages.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public static function enqueue_assets( string $hook ): void {
		$is_fps     = ( false !== strpos( $hook, 'formula-price-sync' ) || false !== strpos( $hook, 'fps-' ) );
		$screen     = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$is_product = $screen && 'product' === $screen->id;

		if ( ! $is_fps && ! $is_product ) {
			return;
		}

		wp_enqueue_style( 'fps-admin', FPS_URL . 'assets/css/admin.css', array(), FPS_VERSION );
		wp_enqueue_script( 'fps-admin-app', FPS_URL . 'assets/js/admin-app.js', array( 'jquery' ), FPS_VERSION, true );
		wp_localize_script(
			'fps-admin-app',
			'FPS',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'fps_admin_ajax' ),
				'displayUnit' => (int) Settings_API::get_display_unit(),
				'rateDivisor' => (float) Settings_API::get_rate_divisor(),
				'currencyApi' => Settings_API::get( 'currency_api', 'tgju' ),
				'i18n'        => array(
					'calculating' => __( 'در حال محاسبه...', 'formula-price-sync' ),
					'error'       => __( 'خطا در محاسبه', 'formula-price-sync' ),
					'syncing'     => __( 'در حال همگام‌سازی...', 'formula-price-sync' ),
					'syncDone'    => __( 'همگام‌سازی آغاز شد.', 'formula-price-sync' ),
					'syncFail'    => __( 'خطا در همگام‌سازی', 'formula-price-sync' ),
					'loadingLogs' => __( 'در حال بارگذاری لاگ‌ها...', 'formula-price-sync' ),
				),
			)
		);
	}

	/**
	 * Rate limit for form posts.
	 *
	 * @return bool
	 */
	private static function check_rate_limit(): bool {
		$user_id  = get_current_user_id();
		$key      = 'fps_ajax_throttle_' . $user_id;
		$attempts = (int) get_transient( $key );
		if ( $attempts >= 5 ) {
			return false;
		}
		set_transient( $key, $attempts + 1, 30 );
		return true;
	}

	/**
	 * Handle classic manual sync form posts.
	 *
	 * @return void
	 */
	public static function handle_actions(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		if ( isset( $_POST['fps_manual_sync'] ) && check_admin_referer( 'fps_manual_sync_action', 'fps_manual_sync_nonce' ) ) {
			if ( ! self::check_rate_limit() ) {
				add_settings_error( 'fps_messages', 'fps_rate_limit', __( 'تعداد درخواست‌ها بیش از حد مجاز است. ۳۰ ثانیه صبر کنید.', 'formula-price-sync' ), 'error' );
			} else {
				$chunks = Action_Scheduler_Handler::trigger_manual_sync();
				add_settings_error(
					'fps_messages',
					'fps_sync_started',
					sprintf(
						/* translators: %d: chunks */
						__( 'به‌روزرسانی قیمت‌ها آغاز شد. تعداد دسته‌های زمان‌بندی‌شده: %d', 'formula-price-sync' ),
						$chunks
					),
					'success'
				);
			}
		}
	}

	/**
	 * Main dashboard.
	 *
	 * @return void
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'شما دسترسی لازم را ندارید.', 'formula-price-sync' ) );
		}

		settings_errors( 'fps_messages' );

		$api    = new API_Manager();
		$rates  = $api->get_rates();
		$source = $api->get_current_source();
		?>
		<div class="wrap fps-admin-wrap">
			<div class="fps-page-header">
				<div class="fps-logo-icon">
					<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--fps-color-accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12l2-2v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10l2 2v8a2 2 0 0 0 2 2M3 12V4a2 2 0 0 1 2-2h6l2 2h6a2 2 0 0 1 2 2v2"/>
					<path d="M5 19V5a2 2 0 0 1 2-2h6l2 2h6a2 2 0 0 1 2 2v2"/>
					<path d="M12 22l-8-8v-2l8-4 8 4v2l-8 8z"/></svg>
				</div>
				<h1><?php esc_html_e( 'طلا ارز پرو – داشبورد', 'formula-price-sync' ); ?></h1>
			</div>

			<?php echo self::render_unit_switcher(); ?>

			<div class="fps-grid">
				<div class="fps-card">
					<h2 class="fps-card-title"><?php esc_html_e( 'نرخ‌های زنده', 'formula-price-sync' ); ?></h2>
					<?php self::render_rates_table( $rates, $source ); ?>
				</div>
				<div class="fps-card">
					<h2 class="fps-card-title"><?php esc_html_e( 'وضعیت سرویس‌دهنده API', 'formula-price-sync' ); ?></h2>
					<?php self::render_provider_status( $source, $rates ); ?>
				</div>
				<div class="fps-card">
					<h2 class="fps-card-title"><?php esc_html_e( 'به‌روزرسانی دستی', 'formula-price-sync' ); ?></h2>
					<form method="post">
						<?php wp_nonce_field( 'fps_manual_sync_action', 'fps_manual_sync_nonce' ); ?>
						<p><?php esc_html_e( 'نرخ‌ها را دریافت و قیمت محصولات فعال را در پس‌زمینه به‌روزرسانی می‌کند.', 'formula-price-sync' ); ?></p>
						<?php submit_button( __( 'به‌روزرسانی فوری همه قیمت‌ها', 'formula-price-sync' ), 'primary', 'fps_manual_sync', false, array( 'class' => 'fps-btn fps-btn-primary' ) ); ?>
					</form>
					<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=fps-bulk' ) ); ?>"><?php esc_html_e( 'همگام‌سازی دسته‌ای (AJAX)', 'formula-price-sync' ); ?></a></p>
				</div>
			</div>
			<div class="fps-card">
				<h2 class="fps-card-title"><?php esc_html_e( 'آمار سریع', 'formula-price-sync' ); ?></h2>
				<div class="fps-dashboard-grid">
					<div class="fps-stat-card">
						<span class="fps-stat-number" id="fps_stat_products">—</span>
						<span class="fps-stat-label"><?php esc_html_e( 'محصولات با فرمول', 'formula-price-sync' ); ?></span>
					</div>
					<div class="fps-stat-card">
						<span class="fps-stat-number" id="fps_stat_variations">—</span>
						<span class="fps-stat-label"><?php esc_html_e( 'تنوع‌های فعال', 'formula-price-sync' ); ?></span>
					</div>
					<div class="fps-stat-card fps-stat-wide">
						<span class="fps-stat-number" id="fps_stat_rate">—</span>
						<span class="fps-stat-label"><?php esc_html_e( 'نرخ جاری', 'formula-price-sync' ); ?></span>
					</div>
				</div>
				<div style="margin-top: var(--fps-gap-md); display: flex; gap: var(--fps-gap-sm); flex-wrap: wrap;">
					<button type="button" class="fps-btn fps-btn-primary" id="fps_manual_update"><?php esc_html_e( 'بروزرسانی نرخ الان', 'formula-price-sync' ); ?></button>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=fps-bulk' ) ); ?>" class="fps-btn fps-btn-secondary"><?php esc_html_e( 'بروزرسانی انبوه قیمت‌ها', 'formula-price-sync' ); ?></a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings page wrapper.
	 *
	 * @return void
	 */
	public static function render_settings_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'شما دسترسی لازم را ندارید.', 'formula-price-sync' ) );
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'تنظیمات طلا ارز پرو', 'formula-price-sync' ) . '</h1>';
		Settings_API::render_settings_form();
		echo '</div>';
	}

	/**
	 * @param array  $rates Rates.
	 * @param string $source Source.
	 * @return void
	 */
	private static function render_rates_table( array $rates, string $source ): void {
		if ( empty( $rates ) ) {
			echo '<p class="fps-muted">' . esc_html__( 'نرخی دریافت نشده است.', 'formula-price-sync' ) . '</p>';
			return;
		}
		$rows       = array(
			'usd'      => __( 'دلار (USD)', 'formula-price-sync' ),
			'eur'      => __( 'یورو (EUR)', 'formula-price-sync' ),
			'gold_18k' => __( 'طلا ۱۸ عیار (گرم)', 'formula-price-sync' ),
			'gold_24k' => __( 'طلا ۲۴ عیار (گرم)', 'formula-price-sync' ),
			'coin'     => __( 'سکه امامی', 'formula-price-sync' ),
		);
		$divisor    = (int) Settings_API::get( 'rate_divisor', 1 );
		$unit_label = ( 10 === $divisor )
			? __( 'نرخ (تومان)', 'formula-price-sync' )
			: __( 'نرخ (ریال)', 'formula-price-sync' );
		echo '<table class="widefat striped fps-rates-table"><thead><tr><th>' . esc_html__( 'نوع', 'formula-price-sync' ) . '</th><th>' . esc_html( $unit_label ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $key => $label ) {
			echo '<tr><td>' . esc_html( $label ) . '</td><td>';
			if ( ! empty( $rates[ $key ] ) && (float) $rates[ $key ] > 0 ) {
				$display = ( 10 === $divisor ) ? (float) $rates[ $key ] / 10 : (float) $rates[ $key ];
				echo esc_html( Formatter::format_price( $display ) );
			} else {
				echo '—';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
		printf(
			'<p class="fps-muted">%s</p>',
			esc_html(
				sprintf(
					/* translators: 1: source 2: time */
					__( 'منبع: %1$s | آخرین بروزرسانی: %2$s', 'formula-price-sync' ),
					$source ?: '—',
					isset( $rates['timestamp'] ) ? date_i18n( 'Y/m/d H:i', (int) $rates['timestamp'] ) : '—'
				)
			)
		);
	}

	/**
	 * @param string $source Source.
	 * @param array  $rates Rates.
	 * @return void
	 */
	private static function render_provider_status( string $source, array $rates ): void {
		$providers = array(
			'tgju'    => 'TGJU (اصلی)',
			'navasan' => 'Navasan',
			'nobitex' => 'Nobitex',
			'manual'  => 'دستی (Manual)',
		);
		$active    = $source ?: 'unknown';
		echo '<ul class="fps-provider-list">';
		foreach ( $providers as $key => $label ) {
			$class = ( $key === $active ) ? 'fps-active' : '';
			echo '<li class="' . esc_attr( $class ) . '"><span class="fps-dot"></span> ' . esc_html( $label );
			if ( $key === $active ) {
				echo ' <strong>(' . esc_html__( 'فعال', 'formula-price-sync' ) . ')</strong>';
			}
			echo '</li>';
		}
		echo '</ul>';
		if ( empty( $rates ) ) {
			echo '<p class="fps-error">' . esc_html__( 'هیچ سرویسی پاسخ نداده است.', 'formula-price-sync' ) . '</p>';
		}
	}

	/**
	 * Render the Rial/Toman display unit switcher.
	 *
	 * @return string
	 */
	private static function render_unit_switcher(): string {
		$current = Settings_API::get_display_unit();
		$nonce   = wp_create_nonce( 'fps_display_unit' );
		$ajax    = admin_url( 'admin-ajax.php' );
		ob_start();
		?>
		<div class="fps-card">
			<h3 class="fps-card-title">واحد نمایش قیمت‌ها</h3>
			<p class="fps-desc"><?php esc_html_e( 'قیمت‌ها همیشه به ریال محاسبه و ذخیره می‌شوند. این گزینه واحد اصلی/برجسته را در نمایش همزمان ریال و تومان تعیین می‌کند.', 'formula-price-sync' ); ?></p>
			<div class="fps-unit-switcher"
				data-nonce="<?php echo esc_attr( $nonce ); ?>"
				data-ajax-url="<?php echo esc_url( $ajax ); ?>">
				<button type="button"
					class="fps-unit-btn <?php echo 1 === $current ? 'active' : ''; ?>"
					data-unit="1">
					ریال
				</button>
				<button type="button"
					class="fps-unit-btn <?php echo 2 === $current ? 'active' : ''; ?>"
					data-unit="2">
					تومان
				</button>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
