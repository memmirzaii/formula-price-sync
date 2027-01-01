<?php

/**
 * Regression tests for accessible names on admin settings controls.
 */

namespace FormulaPriceSync\Tests\Unit;

use Brain\Monkey\Functions;
use FormulaPriceSync\Admin\Settings_API;
use FormulaPriceSync\Core\Cron_Manager;
use FormulaPriceSync\Integrations\Notifier;
use FormulaPriceSync\Tests\TestCase;

class AdminAccessibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Functions::when('esc_attr')->returnArg();
        Functions::when('esc_attr__')->returnArg();
        Functions::when('esc_attr_e')->willReturnCallback(
            static function ($text) {
                echo $text;
            }
        );
        Functions::when('esc_html_e')->willReturnCallback(
            static function ($text) {
                echo $text;
            }
        );
        Functions::when('selected')->thenReturn('');
    }

    public function testSettingsCronAndNotificationFieldsHaveAccessibleNames(): void
    {
        ob_start();
        Settings_API::text_field_cb(
            array(
                'name' => 'fps_options[custom_rate]',
                'placeholder' => 'مثلاً 58000',
                'aria_label' => 'نرخ دلخواه (ریال)',
            )
        );
        Settings_API::schedule_field_cb(array());
        Cron_Manager::token_field_cb();
        Notifier::telegram_bot_token_field_cb();
        Notifier::telegram_chat_id_field_cb();
        Notifier::sms_provider_field_cb();
        Notifier::sms_api_key_field_cb();
        Notifier::sms_line_number_field_cb();
        Notifier::sms_recipient_field_cb();
        $html = ob_get_clean();

        $accessible_names = array(
            'نرخ دلخواه (ریال)',
            'زمان‌بندی بروزرسانی',
            'توکن امنیتی',
            'توکن ربات تلگرام',
            'شناسه چت تلگرام',
            'پاراسیور پیامک',
            'کلید API پیامک',
            'شماره خط ارسال (فرازاس‌ام‌اس)',
            'شماره گیرنده پیامک',
        );

        foreach ($accessible_names as $name) {
            $this->assertStringContainsString('aria-label="' . esc_attr($name) . '"', $html, $name);
        }
    }
}
