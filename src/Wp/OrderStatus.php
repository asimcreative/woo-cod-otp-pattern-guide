<?php
/**
 * "Awaiting confirmation" order status.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Wp;

defined( 'ABSPATH' ) || exit;

/**
 * Registers wc-awaiting-confirm for COD orders that staff must confirm by
 * call or WhatsApp before packing. Stock is not reduced in this status
 * (WooCommerce reduces it on processing / on-hold), the admin "New order"
 * email is still sent so staff know there is something to confirm, and the
 * customer gets the "Processing order" email once the order is confirmed.
 */
final class OrderStatus {

	const SLUG = 'awaiting-confirm';
	const KEY  = 'wc-awaiting-confirm';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function register() {
		add_filter( 'woocommerce_register_shop_order_post_statuses', array( $this, 'register_status' ) );
		add_filter( 'wc_order_statuses', array( $this, 'add_to_list' ) );
		add_filter( 'woocommerce_valid_order_statuses_for_cancel', array( $this, 'allow' ) );
		add_filter( 'woocommerce_valid_order_statuses_for_payment_complete', array( $this, 'allow' ) );
		add_action( 'woocommerce_order_status_pending_to_' . self::SLUG, array( $this, 'send_new_order_email' ) );
		add_action( 'woocommerce_order_status_' . self::SLUG . '_to_processing', array( $this, 'send_processing_email' ) );
	}

	/**
	 * Register the status (used by both HPOS and the posts table).
	 *
	 * @param array $statuses Statuses.
	 * @return array
	 */
	public function register_status( $statuses ) {
		$statuses[ self::KEY ] = array(
			'label'                     => _x( 'Awaiting confirmation', 'Order status', 'woo-cod-otp-pattern-guide' ),
			'public'                    => false,
			'exclude_from_search'       => false,
			'show_in_admin_all_list'    => true,
			'show_in_admin_status_list' => true,
			/* translators: %s: number of orders */
			'label_count'               => _n_noop( 'Awaiting confirmation <span class="count">(%s)</span>', 'Awaiting confirmation <span class="count">(%s)</span>', 'woo-cod-otp-pattern-guide' ),
		);
		return $statuses;
	}

	/**
	 * Show the status in lists and dropdowns, right after "Pending payment".
	 *
	 * @param array $statuses Key => label.
	 * @return array
	 */
	public function add_to_list( $statuses ) {
		$out = array();
		foreach ( $statuses as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'wc-pending' === $key ) {
				$out[ self::KEY ] = _x( 'Awaiting confirmation', 'Order status', 'woo-cod-otp-pattern-guide' );
			}
		}
		if ( ! isset( $out[ self::KEY ] ) ) {
			$out[ self::KEY ] = _x( 'Awaiting confirmation', 'Order status', 'woo-cod-otp-pattern-guide' );
		}
		return $out;
	}

	/**
	 * Let customers cancel, and let the order move on normally.
	 *
	 * @param string[] $statuses Status slugs.
	 * @return string[]
	 */
	public function allow( $statuses ) {
		$statuses[] = self::SLUG;
		return $statuses;
	}

	/**
	 * Send the admin "New order" email, which WooCommerce does not send for
	 * custom statuses.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function send_new_order_email( $order_id ) {
		$this->send_email( 'WC_Email_New_Order', $order_id );
	}

	/**
	 * Send the customer "Processing order" email after confirmation.
	 * WooCommerce sends it only when an order comes from its own statuses, so
	 * without this a confirmed customer gets no email at all.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function send_processing_email( $order_id ) {
		$this->send_email( 'WC_Email_Customer_Processing_Order', $order_id );
	}

	/**
	 * Trigger a WooCommerce email. Emails turned off in the WooCommerce
	 * settings stay off: trigger() checks that itself.
	 *
	 * @param string $email_class Email class name.
	 * @param int    $order_id    Order id.
	 * @return void
	 */
	private function send_email( $email_class, $order_id ) {
		$emails = WC()->mailer()->get_emails();
		if ( isset( $emails[ $email_class ] ) ) {
			$emails[ $email_class ]->trigger( $order_id );
		}
	}
}
