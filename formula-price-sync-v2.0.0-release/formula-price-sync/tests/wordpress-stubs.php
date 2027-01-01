<?php

/**
 * Minimal WordPress function shims for isolated PHPUnit tests.
 *
 * This file is loaded after Brain Monkey initializes Patchwork so tests can replace any shim.
 */

if (! function_exists('sanitize_key')) {
    function sanitize_key($key)
    {
        return strtolower(preg_replace('/[^a-z0-9_\-]/', '', (string) $key));
    }
}

if (! function_exists('__')) {
    function __($text, $domain = null)
    {
        return $text;
    }
}

if (! function_exists('esc_html')) {
    function esc_html($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('esc_html__')) {
    function esc_html__($text, $domain = null)
    {
        return esc_html(__($text, $domain));
    }
}

if (! function_exists('apply_filters')) {
    function apply_filters($hook_name, $value, ...$args)
    {
        return $value;
    }
}

if (! function_exists('get_option')) {
    function get_option($option, $default = false)
    {
        return $GLOBALS['fps_test_options'][ $option ] ?? $default;
    }
}

if (! function_exists('update_option')) {
    function update_option($option, $value, $autoload = null)
    {
        $GLOBALS['fps_test_options'][ $option ] = $value;
        return true;
    }
}

if (! function_exists('get_transient')) {
    function get_transient($transient)
    {
        return $GLOBALS['fps_test_transients'][ $transient ] ?? false;
    }
}

if (! function_exists('set_transient')) {
    function set_transient($transient, $value, $expiration = 0)
    {
        $GLOBALS['fps_test_transients'][ $transient ] = $value;
        return true;
    }
}

if (! function_exists('delete_transient')) {
    function delete_transient($transient)
    {
        unset($GLOBALS['fps_test_transients'][ $transient ]);
        return true;
    }
}

if (! function_exists('wp_remote_get')) {
    function wp_remote_get($url, $args = array())
    {
        return new WP_Error('http_request_failed', 'No HTTP configured in unit test.');
    }
}

if (! function_exists('wp_remote_post')) {
    function wp_remote_post($url, $args = array())
    {
        return new WP_Error('http_request_failed', 'No HTTP configured in unit test.');
    }
}

if (! function_exists('wp_remote_retrieve_response_code')) {
    function wp_remote_retrieve_response_code($response)
    {
        return $response['response']['code'] ?? 0;
    }
}

if (! function_exists('wp_remote_retrieve_body')) {
    function wp_remote_retrieve_body($response)
    {
        return $response['body'] ?? '';
    }
}

if (! function_exists('get_bloginfo')) {
    function get_bloginfo($show = 'name')
    {
        return 'Test Site';
    }
}

if (! function_exists('current_time')) {
    function current_time($type, $gmt = 0)
    {
        return gmdate('timestamp' === $type ? 'U' : $type);
    }
}

if (! function_exists('is_wp_error')) {
    function is_wp_error($thing)
    {
        return $thing instanceof WP_Error;
    }
}

if (! function_exists('absint')) {
    function absint($value)
    {
        return abs((int) $value);
    }
}

if (! function_exists('wp_get_object_terms')) {
    function wp_get_object_terms($object_ids, $taxonomies, $args = array())
    {
        return array();
    }
}

if (! function_exists('wp_parse_url')) {
    function wp_parse_url($url, $component = -1)
    {
        return parse_url($url, $component);
    }
}

if (! function_exists('wc_get_product')) {
    function wc_get_product($product_id)
    {
        return null;
    }
}

if (! function_exists('get_post_type')) {
    function get_post_type($post_id = null)
    {
        return $GLOBALS['fps_test_post_types'][ $post_id ] ?? 'product';
    }
}

if (! function_exists('wp_get_post_parent_id')) {
    function wp_get_post_parent_id($post_id)
    {
        return $GLOBALS['fps_test_post_parents'][ $post_id ] ?? 0;
    }
}

if (! function_exists('clean_post_cache')) {
    function clean_post_cache($post_id)
    {
        return;
    }
}

if (! function_exists('as_schedule_single_action')) {
    function as_schedule_single_action($timestamp, $hook, $args = array(), $group = '')
    {
        return true;
    }
}
