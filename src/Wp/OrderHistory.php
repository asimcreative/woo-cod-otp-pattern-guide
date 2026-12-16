<?php
/**
 * Order counts per phone.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Wp;

use AsimSaleem\WooCodOtp\Phone\PhoneNormalizer;

defined( 'ABSPATH' ) || exit;

/**
 * Looks up earlier orders by the normalised phone this plugin saves as
 * "_wcop_phone" order meta. wc_get_orders() with a meta_query works with both
 * High-Performance Order Storage and the legacy posts table.
 *
 * Orders placed before the plugin was installed have no "_wcop_phone" and
 * are not counted.
 */
final class OrderHistory {

	const META_PHONE = '_wcop_phone';

	/**
	 * Counts for a phone.
	 *
	 * @param string $phone          Phone in any format.
	 * @param int    $window_hours   Hours that count as "recent".
	 * @param int    $exclude_order  Order id to leave out (the current one).
	 * @return array{previous_orders:int, completed_orders:int, failed_orders:int, recent_orders:int}
	 */
	public static function counts( $phone, $window_hours = 24, $exclude_order = 0 ) {
		$empty = array(
			'previous_orders'  => 0,
			'completed_orders' => 0,
			'failed_orders'    => 0,
			'recent_orders'    => 0,
		);
		$e164  = PhoneNormalizer::normalize( (string) $phone );
		if ( null === $e164 || ! function_exists( 'wc_get_orders' ) ) {
			return $empty;
		}

		/**
		 * Statuses that count as a refused or fake order.
		 *
		 * @param string[] $statuses Status slugs without "wc-".
		 */
		$failed = (array) apply_filters( 'wcop_failed_statuses', array( 'failed', 'cancelled', 'refunded' ) );

		$orders = wc_get_orders(
			array(
				'limit'      => 200,
				'type'       => 'shop_order',
				'status'     => array_keys( wc_get_order_statuses() ),
				'exclude'    => $exclude_order ? array( (int) $exclude_order ) : array(),
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => self::META_PHONE,
						'value' => $e164,
					),
				),
			)
		);

		$since  = time() - max( 1, (int) $window_hours ) * HOUR_IN_SECONDS;
		$counts = $empty;
		foreach ( $orders as $order ) {
			++$counts['previous_orders'];
			$status = $order->get_status();
			if ( 'completed' === $status ) {
				++$counts['completed_orders'];
			} elseif ( in_array( $status, $failed, true ) ) {
				++$counts['failed_orders'];
			}
			$created = $order->get_date_created();
			if ( $created && $created->getTimestamp() >= $since ) {
				++$counts['recent_orders'];
			}
		}
		return $counts;
	}
}
