<?php

/**
 * Regression tests for history CSV and Jalali/Gregorian helpers.
 */

namespace FormulaPriceSync\Tests\Unit;

use Brain\Monkey\Functions;
use FormulaPriceSync\Admin\History_Export_Helper;
use FormulaPriceSync\Admin\Metaboxes;
use FormulaPriceSync\Tests\TestCase;
use ReflectionMethod;

class HistoryExportHelperTest extends TestCase
{
    public function testCsvCellsHaveBomAndNeutralizeFormulaLikeText(): void
    {
        $this->assertSame("\xEF\xBB\xBF", History_Export_Helper::get_utf8_bom());
        $this->assertSame("'=SUM(A1:A2)", History_Export_Helper::safe_text_cell('=SUM(A1:A2)'));
        $this->assertSame("' +cmd", History_Export_Helper::safe_text_cell(' +cmd'));
        $this->assertSame("'@HYPERLINK(\"https://example.test\")", History_Export_Helper::safe_text_cell('@HYPERLINK("https://example.test")'));
        $this->assertSame('-1200.50', History_Export_Helper::numeric_cell('-1200.50'));
        $this->assertSame("'-1+2", History_Export_Helper::numeric_cell('-1+2'));
    }

    public function testGregorianDateValidationNormalizesDigitsAndAllowsAnEmptyFilter(): void
    {
        $this->assertSame('2025-03-20', History_Export_Helper::validate_gregorian_date('۲۰۲۵-۰۳-۲۰'));
        $this->assertSame('2025-03-20', History_Export_Helper::validate_gregorian_date('2025-03-20'));
        $this->assertNull(History_Export_Helper::validate_gregorian_date(''));
        $this->assertFalse(History_Export_Helper::validate_gregorian_date('2025-02-30'));
    }

    public function testJalaliLeapDayConvertsAndRoundTrips(): void
    {
        $gregorian = History_Export_Helper::jalali_to_gregorian(1403, 12, 30);

        $this->assertSame(array(2025, 3, 20), $gregorian);
        $this->assertSame(array(1403, 12, 30), History_Export_Helper::gregorian_to_jalali(2025, 3, 20));
        $this->assertTrue(History_Export_Helper::jalali_leap(1403));
        $this->assertFalse(History_Export_Helper::jalali_leap(1404));
        $this->assertFalse(History_Export_Helper::jalali_to_gregorian(1404, 12, 30));
    }

    public function testTaxFieldValueKeepsStoredZeroAndDefaultsOnlyMissingMeta(): void
    {
        Functions::when('get_post_meta')->willReturnCallback(
            static function ($object_id, $meta_key, $single) {
                if ('_fps_tax_percent' !== $meta_key || true !== $single) {
                    return '';
                }

                return 101 === $object_id ? '0' : '';
            }
        );

        $method = new ReflectionMethod(Metaboxes::class, 'get_tax_percent_field_value');
        $method->setAccessible(true);

        $this->assertSame('0', $method->invoke(null, 101));
        $this->assertSame('9', $method->invoke(null, 102));
    }
}
