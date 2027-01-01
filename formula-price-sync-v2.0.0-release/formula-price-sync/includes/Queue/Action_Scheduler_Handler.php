<?php
/**
 * Action Scheduler batch price synchronization.
 *
 * @package FormulaPriceSync
 */

namespace FormulaPriceSync\Queue;

use FormulaPriceSync\API\API_Manager;
use FormulaPriceSync\Core\Cache_Purger;
use FormulaPriceSync\Core\Logger;
use FormulaPriceSync\Engine\Calculator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Action_Scheduler_Handler
 *
 * Handles background bulk price updates via Action Scheduler in chunks of 50.
 */
class Action_Scheduler_Handler {

	/**
	 * Action hook name for processing a chunk.
	 *
	 * @var string
	 */
	const CHUNK_ACTION = 'fps_process_product_chunk';

	/**
	 * Chunk size.
	 *
	 * @var int
	 */
	const CHUNK_SIZE = 50;

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public static function init(): void {
		// Register the worker.
		add_action( self::CHUNK_ACTION, array( __CLASS__, 'process_chunk' ), 10, 2 );

		// Optional: schedule periodic rate check (can be controlled from settings later).
		add_action( 'fps_scheduled_rate_sync', array( __CLASS__, 'on_rates_updated' ) );
	}

	/**
	 * Check whether Action Scheduler is available.
	 *
	 * @return bool
	 */
	public static function is_available(): bool {
		return function_exists( 'as_schedule_single_action' );
	}

	/**
	 * Entry point when rates have been updated.
	 *
	 * Fetches all products/variations with `_fps_enable = yes` and schedules
	 * background chunks of 50 IDs each.
	 *
	 * @param string $trigger_type How the update was triggered (scheduled|manual|api_webhook).
	 * @param array  $filters      Optional. { product_cats: int[], product_tags: int[] }.
	 * @return int Number of scheduled chunks.
	 */
	public static function on_rates_updated( string $trigger_type = 'scheduled', array $filters = array() ): int {
		if ( ! self::is_available() ) {
			// Fallback: process synchronously in smaller batches if AS is missing.
			return self::process_synchronously( $trigger_type, $filters );
		}

		$ids = self::get_enabled_product_ids( $filters );

		if ( empty( $ids ) ) {
			return 0;
		}

		$chunks          = array_chunk( $ids, self::CHUNK_SIZE );
		$scheduled_count = 0;
		$timestamp       = time();

		foreach ( $chunks as $index => $chunk ) {
			// Stagger slightly so we don't hammer the DB at the exact same second.
			$run_at = $timestamp + ( $index * 5 );

			as_schedule_single_action(
				$run_at,
				self::CHUNK_ACTION,
				array(
					'product_ids'  => $chunk,
					'trigger_type' => $trigger_type,
				),
				'fps-price-sync'
			);

			++$scheduled_count;
		}

		return $scheduled_count;
	}

	/**
	 * Update price for a single product or variation.
	 *
	 * @param int    $product_id   Product or variation ID.
	 * @param array  $rates        Current rates from API_Manager.
	 * @param string $trigger_type Audit trigger.
	 * @return bool True if price was changed.
	 */
	public static function update_single_product( int $product_id, array $rates, string $trigger_type = 'scheduled' ): bool {
		$enable = get_post_meta( $product_id, '_fps_enable', true );
		if ( 'yes' !== $enable ) {
			return false;
		}

		$locked = get_post_meta( $product_id, '_fps_price_locked', true );
		if ( 'yes' === $locked ) {
			return false;
		}

		$source_type = get_post_meta( $product_id, '_fps_source_type', true );
		if ( empty( $source_type ) ) {
			$source_type = 'gold_18k';
		}

		$currency_code = (string) get_post_meta( $product_id, '_fps_currency_code', true );
		if ( '' === $currency_code ) {
			$currency_code = 'usd';
		}

		// Resolve the correct rate for this source type.
		$source_rate = self::resolve_rate( $source_type, $rates, $currency_code );
		if ( $source_rate <= 0 ) {
			Logger::get_instance()->warning(
				'Price sync skipped: required source rate is unavailable.',
				array(
					'product_id'    => $product_id,
					'reason'        => 'required_rate_unavailable',
					'source_type'   => $source_type,
					'currency_code' => $currency_code,
				)
			);
			return false;
		}

		$tax_percent   = get_post_meta( $product_id, '_fps_tax_percent', true );
		$rounding_rule = get_post_meta( $product_id, '_fps_rounding_rule', true );
		$meta_data     = array(
			'source_type'        => $source_type,
			'currency_code'      => $currency_code,
			'weight'             => (float) get_post_meta( $product_id, '_fps_base_foreign_price', true ),
			'base_foreign_price' => (float) get_post_meta( $product_id, '_fps_base_foreign_price', true ),
			'wage_percent'       => (float) get_post_meta( $product_id, '_fps_wage_percent', true ),
			'profit_percent'     => (float) get_post_meta( $product_id, '_fps_profit_percent', true ),
			'tax_percent'        => is_numeric( $tax_percent ) ? (float) $tax_percent : Calculator::DEFAULT_TAX_PERCENT,
			'fixed_fee'          => (float) get_post_meta( $product_id, '_fps_fixed_fee', true ),
			'rounding_rule'      => $rounding_rule ? $rounding_rule : 'none',
			'custom_formula'     => (string) get_post_meta( $product_id, '_fps_custom_formula', true ),
		);

		$calculation = Calculator::calculate_price( $meta_data, $source_rate );
		$new_price   = $calculation['final_price'];

		if ( $new_price <= 0 ) {
			return false;
		}

		// Prefer WC CRUD for HPOS / lookup-table compatibility.
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return false;
		}

		$old_price          = (float) $product->get_price( 'edit' );
		$old_regular_price  = (string) $product->get_regular_price( 'edit' );
		$current_price      = (string) $product->get_price( 'edit' );
		$sale_price         = $product->get_sale_price( 'edit' );
		$sale_price_present = '' !== $sale_price && null !== $sale_price;
		$clear_sale_price   = $sale_price_present
			&& ( ! is_numeric( $sale_price ) || (float) $sale_price <= 0 || (float) $sale_price >= $new_price );

		if ( (string) $new_price !== $old_regular_price ) {
			$product->set_regular_price( $new_price );
		}

		if ( $clear_sale_price ) {
			$product->set_sale_price( '' );
			$sale_price = '';
		}

		$target_price = $new_price;
		if ( is_numeric( $sale_price ) && (float) $sale_price > 0 && (float) $sale_price < $new_price && $product->is_on_sale( 'edit' ) ) {
			$target_price = (float) $sale_price;
		}

		// Skip the write only when regular, active, and sale-price state already match.
		if ( (string) $new_price === $old_regular_price
			&& (string) $target_price === $current_price
			&& ! $clear_sale_price ) {
			update_post_meta( $product_id, '_fps_last_synced', current_time( 'mysql' ) );
			return false;
		}

		$product->set_price( $target_price );

		if ( false === $product->save() ) {
			return false;
		}

		update_post_meta( $product_id, '_fps_last_synced', current_time( 'mysql' ) );

		// Audit log.
		self::insert_audit_log(
			$product_id,
			(float) $old_price,
			$new_price,
			$source_rate,
			$trigger_type
		);

		// Clear product-specific caches.
		Cache_Purger::purge_product( $product_id );

		/**
		 * Fires after a single product price has been updated.
		 *
	 * @param int   $product_id Product ID.
	 * @param float $old_price  Previous price.
	 * @param float $new_price  New price.
	 * @param array $calculation Full calculation result.
		 */
		do_action( 'fps_product_price_updated', $product_id, (float) $old_price, $new_price, $calculation );

		return true;
	}

	/**
	 * Resolve the numeric rate for a given source type.
	 *
	 * @param string $source_type Source type key.
	 * @param array  $rates       Rates array from API_Manager.
	 * @param string $currency_code Currency code used for currency rates.
	 * @return float
	 */
	private static function resolve_rate( string $source_type, array $rates, string $currency_code = 'usd' ): float {
		switch ( $source_type ) {
			case 'gold_18k':
				return self::positive_finite_rate( $rates['gold_18k'] ?? null );

			case 'gold_24k':
				return self::positive_finite_rate( $rates['gold_24k'] ?? null );

			case 'coin':
				return self::positive_finite_rate( $rates['coin'] ?? null );

			case 'currency':
				if ( ! in_array( $currency_code, array( 'usd', 'eur' ), true ) ) {
					return 0.0;
				}
				return self::positive_finite_rate( $rates[ $currency_code ] ?? null );

			case 'custom_formula':
				// Custom formulas use the same gold-rate basis as the calculator preview.
				return self::positive_finite_rate( $rates['gold_18k'] ?? null );

			default:
				return 0.0;
		}
	}

	/**
	 * Validate a rate before it can be used in product-price calculations.
	 *
	 * @param mixed $rate Rate value supplied by a provider.
	 * @return float Positive finite rate, or zero when invalid.
	 */
	private static function positive_finite_rate( $rate ): float {
		if ( ! is_numeric( $rate ) ) {
			return 0.0;
		}

		$numeric_rate = (float) $rate;
		return is_finite( $numeric_rate ) && $numeric_rate > 0 ? $numeric_rate : 0.0;
	}

	/**
	 * Insert a row into the audit log table.
	 *
	 * @param int    $product_id   Product or variation ID.
	 * @param float  $old_price    Previous price.
	 * @param float  $new_price    New price.
	 * @param float  $source_rate  Rate used for calculation.
	 * @param string $trigger_type Trigger type.
	 * @return void
	 */
	private static function insert_audit_log(
		int $product_id,
		float $old_price,
		float $new_price,
		float $source_rate,
		string $trigger_type
	): void {
		global $wpdb;

		$table = $wpdb->prefix . 'fps_price_logs';

		// Determine if this is a variation.
		$post_type    = get_post_type( $product_id );
		$variation_id = 0;
		$parent_id    = $product_id;

		if ( 'product_variation' === $post_type ) {
			$variation_id = $product_id;
			$parent_id    = wp_get_post_parent_id( $product_id );
			if ( ! $parent_id ) {
				$parent_id = $product_id;
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$table,
			array(
				'product_id'   => $parent_id,
				'variation_id' => $variation_id,
				'old_price'    => $old_price,
				'new_price'    => $new_price,
				'source_rate'  => $source_rate,
				'trigger_type' => sanitize_key( $trigger_type ),
				'created_at'   => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%f', '%f', '%f', '%s', '%s' )
		);
	}

	/**
	 * Get all product and variation IDs that have auto-pricing enabled.
	 *
	 * @param array $args {
	 *     Optional. Filtering arguments.
	 *
	 *     @type int[] $product_cats Product category term IDs to restrict to.
	 *     @type int[] $product_tags Product tag term IDs to restrict to.
	 * }
	 * @return int[]
	 */
	public static function get_enabled_product_ids( array $args = array() ): array {
		global $wpdb;

		$categories = isset( $args['product_cats'] ) && is_array( $args['product_cats'] )
			? array_filter( array_map( 'absint', $args['product_cats'] ) )
			: array();
		$tags       = isset( $args['product_tags'] ) && is_array( $args['product_tags'] )
			? array_filter( array_map( 'absint', $args['product_tags'] ) )
			: array();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		// LEFT JOIN: missing _fps_price_locked meta is treated as unlocked (not locked).
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT e.post_id
				 FROM {$wpdb->postmeta} e
				 LEFT JOIN {$wpdb->postmeta} l
				   ON l.post_id = e.post_id
				  AND l.meta_key = %s
				  AND l.meta_value = %s
				 WHERE e.meta_key = %s
				   AND e.meta_value = %s
				   AND l.post_id IS NULL",
				'_fps_price_locked',
				'yes',
				'_fps_enable',
				'yes'
			)
		);

		$ids = array_map( 'absint', (array) $ids );
		$ids = array_filter( $ids );

		$restricted_ids = array();
		if ( ! empty( $categories ) || ! empty( $tags ) ) {
			$restricted_ids = self::filter_ids_by_taxonomy( $ids, $categories, $tags );
			if ( null === $restricted_ids ) {
				$ids = array();
			} else {
				$ids = $restricted_ids;
			}
		}

		// Keep only existing products/variations.
		$valid = array();
		foreach ( $ids as $id ) {
			$type = get_post_type( $id );
			if ( in_array( $type, array( 'product', 'product_variation' ), true ) ) {
				$valid[] = $id;
			}
		}

		return array_values( array_unique( $valid ) );
	}

	/**
	 * Filter a list of product/variation IDs by category and tag taxonomy.
	 *
	 * For variation IDs, the parent product's taxonomies are used.
	 *
	 * @param int[] $ids        Candidate IDs.
	 * @param int[] $categories Category term IDs (empty = no category filter).
	 * @param int[] $tags       Tag term IDs (empty = no tag filter).
	 * @return int[]|null Filtered IDs, or null when no candidates match.
	 */
	private static function filter_ids_by_taxonomy( array $ids, array $categories, array $tags ): ?array {
		global $wpdb;

		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
		if ( empty( $ids ) ) {
			return array();
		}

		$product_ids = array();
		foreach ( $ids as $id ) {
			$type = get_post_type( $id );
			if ( 'product_variation' === $type ) {
				$parent = wp_get_post_parent_id( $id );
				if ( $parent ) {
					$product_ids[ $parent ] = true;
				}
			} elseif ( 'product' === $type ) {
				$product_ids[ $id ] = true;
			}
		}

		if ( empty( $product_ids ) ) {
			return array();
		}

		$product_id_list = array_keys( $product_ids );
		$taxonomies      = array();
		if ( ! empty( $categories ) ) {
			$taxonomies[] = 'product_cat';
		}
		if ( ! empty( $tags ) ) {
			$taxonomies[] = 'product_tag';
		}

		if ( empty( $taxonomies ) ) {
			return $ids;
		}

		$terms = wp_get_object_terms(
			$product_id_list,
			$taxonomies,
			array( 'fields' => 'all_with_object_id' )
		);
		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return array();
		}

		$matching_products = array();
		foreach ( $terms as $term ) {
			$term_id        = absint( $term->term_id );
			$taxonomy_match = ( 'product_cat' === $term->taxonomy && in_array( $term_id, $categories, true ) )
				|| ( 'product_tag' === $term->taxonomy && in_array( $term_id, $tags, true ) );
			if ( $taxonomy_match && isset( $term->object_id ) ) {
				$matching_products[ absint( $term->object_id ) ] = true;
			}
		}

		$filtered = array();
		foreach ( $ids as $id ) {
			$type = get_post_type( $id );
			if ( 'product_variation' === $type ) {
				$parent = wp_get_post_parent_id( $id );
				if ( $parent && isset( $matching_products[ $parent ] ) ) {
					$filtered[] = $id;
				}
			} elseif ( 'product' === $type ) {
				if ( isset( $matching_products[ $id ] ) ) {
					$filtered[] = $id;
				}
			}
		}

		return $filtered;
	}

	/**
	 * Synchronous fallback when Action Scheduler is not available.
	 *
	 * @param string $trigger_type Trigger type.
	 * @param array  $filters      Optional filter arguments.
	 * @return int Number of chunks processed.
	 */
	private static function process_synchronously( string $trigger_type, array $filters = array() ): int {
		$ids    = self::get_enabled_product_ids( $filters );
		$chunks = array_chunk( $ids, self::CHUNK_SIZE );
		$count  = 0;

		foreach ( $chunks as $chunk ) {
			self::process_chunk( $chunk, $trigger_type, $filters );
			++$count;
		}

		return $count;
	}

	/**
	 * Worker: process one chunk of product IDs.
	 *
	 * @param array  $product_ids  Array of product/variation IDs.
	 * @param string $trigger_type Trigger type for audit log.
	 * @param array  $filters      Optional filter arguments.
	 * @return void
	 */
	public static function process_chunk( array $product_ids, string $trigger_type = 'scheduled', array $filters = array() ): void {
		if ( empty( $product_ids ) ) {
			return;
		}

		$api_manager = new API_Manager();
		$rates       = $api_manager->get_rates();

		if ( empty( $rates ) ) {
			Logger::get_instance()->warning(
				'Price sync batch skipped: no usable rates were returned.',
				array(
					'product_ids'  => array_map( 'absint', $product_ids ),
					'trigger_type' => sanitize_key( $trigger_type ),
					'reason'       => 'rates_unavailable',
				)
			);
			return;
		}

		$updated = 0;

		foreach ( $product_ids as $product_id ) {
			$product_id = absint( $product_id );
			if ( $product_id <= 0 ) {
				continue;
			}

			$result = self::update_single_product( $product_id, $rates, $trigger_type );
			if ( $result ) {
				++$updated;
			}
		}

		// After the whole chunk is done, purge caches once.
		if ( $updated > 0 ) {
			Cache_Purger::purge_all();
		}

		/**
		 * Fires after a chunk has been processed.
		 *
	 * @param array  $product_ids  Processed IDs.
	 * @param int    $updated      How many were actually updated.
	 * @param string $trigger_type Trigger type.
		 */
		do_action( 'fps_chunk_processed', $product_ids, $updated, $trigger_type );
	}

	/**
	 * Manually trigger a full sync (for admin button).
	 *
	 * @param array $filters Optional. { product_cats: int[], product_tags: int[] }.
	 * @return int Number of scheduled/processed chunks.
	 */
	public static function trigger_manual_sync( array $filters = array() ): int {
		// Force a fresh rate fetch first.
		$api = new API_Manager();
		$api->force_refresh();

		return self::on_rates_updated( 'manual', $filters );
	}
}
