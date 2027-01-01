<?php

/**
 * Bootstrap file for running PHPUnit tests with WordPress and Brain\Monkey.
 */

namespace Brain {
    /**
     * Compatibility adapter for the function-based Brain Monkey API.
     */
    class Monkey
    {
        public static function setUp(): void
        {
            \Brain\Monkey\setUp();
        }

        public static function tearDown(): void
        {
            \Brain\Monkey\tearDown();
        }
    }
}


namespace Brain\Monkey {
    /**
     * Compatibility adapter for function stubs and expectations.
     */
    class Functions
    {
        public static function when($function_name)
        {
            return new LegacyFunctionStub($function_name);
        }

        public static function expect($function_name)
        {
            return \Brain\Monkey\Functions\expect($function_name);
        }
    }

    /**
     * Compatibility wrapper for the legacy fluent Functions::when() test API.
     */
    class LegacyFunctionStub
    {
        private $function_name;
        private $expectation;

        public function __construct($function_name)
        {
            $this->function_name = $function_name;
        }

        public function with(...$args)
        {
            $this->expectation = \Brain\Monkey\Functions\expect($this->function_name)->with(...$args);
            return $this;
        }

        public function thenReturn(...$values)
        {
            return $this->returnValues($values);
        }

        public function willReturn(...$values)
        {
            return $this->returnValues($values);
        }

        public function returnValue(...$values)
        {
            return $this->returnValues($values);
        }

        public function returnArg($arg_num = 1)
        {
            if ($this->expectation) {
                $this->expectation->andReturnUsing(
                    static function (...$args) use ($arg_num) {
                        return $args[ $arg_num - 1 ] ?? null;
                    }
                );
            } else {
                \Brain\Monkey\Functions\when($this->function_name)->returnArg($arg_num);
            }
            return $this;
        }

        public function willReturnCallback(callable $callback)
        {
            if ($this->expectation) {
                $this->expectation->andReturnUsing($callback);
            } else {
                \Brain\Monkey\Functions\when($this->function_name)->alias($callback);
            }
            return $this;
        }

        private function returnValues(array $values)
        {
            if ($this->expectation) {
                $this->expectation->andReturn(...$values);
            } else {
                \Brain\Monkey\Functions\when($this->function_name)->justReturn($values[0] ?? null);
            }
            return $this;
        }
    }

    /**
     * Compatibility adapter retained for the existing test-case setup call.
     */
    class Hooks
    {
        public static function setUp(): void
        {
            // Monkey::setUp() loads the action and filter APIs for each test.
        }
    }
}

namespace Brain\Monkey\Functions {
    /**
     * Compatibility adapter for Mockery's any-argument matcher.
     */
    class Expectation
    {
        public static function any()
        {
            return \Mockery::any();
        }
    }
}

namespace {
    if (! defined('ABSPATH')) {
        define('ABSPATH', dirname(__DIR__) . '/');
    }

    if (! class_exists('WP_Error')) {
        class WP_Error
        {
            public function get_error_message($code = '')
            {
                return '';
            }

            public function get_error_code()
            {
                return '';
            }
        }
    }

    if (! class_exists('wpdb')) {
        #[\AllowDynamicProperties]
        class wpdb
        {
            public $prefix = 'wp_';
            public $posts = 'wp_posts';
            public $postmeta = 'wp_postmeta';
            public $options = 'wp_options';

            public function prepare($query, ...$args)
            {
                return $query;
            }

            public function get_col($query)
            {
                return array();
            }

            public function get_results($query)
            {
                return array();
            }

            public function query($query)
            {
                return 0;
            }

            public function insert($table, $data, $format = null)
            {
                return 1;
            }
        }
    }

    if (! class_exists('WC_Product')) {
        class WC_Product
        {
            public function get_price()
            {
                return '';
            }
            public function get_regular_price()
            {
                return '';
            }
            public function get_sale_price()
            {
                return '';
            }
            public function set_price($price)
            {
            }
            public function set_regular_price($price)
            {
            }
            public function set_sale_price($price)
            {
            }
            public function save()
            {
                return 0;
            }
        }
    }

    foreach (array( 'MINUTE_IN_SECONDS' => 60, 'HOUR_IN_SECONDS' => 3600, 'DAY_IN_SECONDS' => 86400 ) as $name => $value) {
        if (! defined($name)) {
            define($name, $value);
        }
    }

    $GLOBALS['wpdb'] = $GLOBALS['wpdb'] ?? new wpdb();
    $GLOBALS['fps_test_options'] = $GLOBALS['fps_test_options'] ?? array();
    $GLOBALS['fps_test_transients'] = $GLOBALS['fps_test_transients'] ?? array();

    require_once dirname(__DIR__) . '/vendor/autoload.php';
    require_once __DIR__ . '/TestCase.php';

    function __return_true()
    {
        return true;
    }

    function __return_false()
    {
        return false;
    }

    function __return_empty_array()
    {
        return array();
    }

    function __return_zero()
    {
        return 0;
    }

    function __return_empty_string()
    {
        return '';
    }

    function __compress_whitespace($str)
    {
        return preg_replace('/\s+/', ' ', trim($str));
    }
}
