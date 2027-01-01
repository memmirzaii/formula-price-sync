<?php

/**
 * Regression tests for the legacy settings page integration.
 */

namespace FormulaPriceSync\Tests\Unit;

use Brain\Monkey\Functions;
use FormulaPriceSync\API\API_Manager;
use FormulaPriceSync\Admin\Settings_API;
use FormulaPriceSync\Tests\TestCase;

class SettingsApiPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! defined('FPS_URL')) {
            define('FPS_URL', 'https://example.test/wp-content/plugins/formula-price-sync/');
        }

        $GLOBALS['fps_test_options'][Settings_API::OPTION_NAME] = array_merge(
            Settings_API::get_defaults(),
            array('rate_divisor' => 1)
        );
        $GLOBALS['fps_test_transients'][API_Manager::CACHE_KEY] = array(
            'gold_18k' => 50000000,
            'usd' => 72000,
            'source' => 'manual',
        );
        $GLOBALS['fps_test_localized'] = array();

        Functions::when('get_current_screen')
            ->thenReturn((object) array('id' => 'toplevel_page_formula-price-sync'));
        Functions::when('wp_enqueue_style')->thenReturn(true);
        Functions::when('wp_enqueue_script')->thenReturn(true);
        Functions::when('admin_url')->thenReturn('https://example.test/wp-admin/admin-ajax.php');
        Functions::when('wp_create_nonce')->thenReturn('test-nonce');
        Functions::when('wp_localize_script')->willReturnCallback(
            static function ($handle, $object_name, $data) {
                $GLOBALS['fps_test_localized'][$object_name] = $data;
                return true;
            }
        );
        Functions::when('esc_html_e')->willReturnCallback(
            static function ($text) {
                echo esc_html($text);
            }
        );
        Functions::when('settings_errors')->thenReturn(null);
        Functions::when('settings_fields')->thenReturn(null);
        Functions::when('do_settings_sections')->thenReturn(null);
    }

    public function testEnqueueAssetsLocalizesTheCachedPrimaryUsdRate(): void
    {
        Settings_API::enqueue_assets('toplevel_page_formula-price-sync');

        $this->assertArrayHasKey('fpsData', $GLOBALS['fps_test_localized']);
        $this->assertSame(72000.0, $GLOBALS['fps_test_localized']['fpsData']['rate']);
    }

    public function testRenderSettingsFormOutputsTheCachedPrimaryUsdRate(): void
    {
        ob_start();
        Settings_API::render_settings_form();
        $html = ob_get_clean();

        $this->assertStringContainsString('id="fps_stat_rate">۷۲٬۰۰۰</span>', $html);
    }
}
