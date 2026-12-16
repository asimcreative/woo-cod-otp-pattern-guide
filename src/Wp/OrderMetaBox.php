<?php
/**
 * Order screen: risk summary and confirmation actions.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Wp;

use AsimSaleem\WooCodOtp\Confirmation\ConfirmationLink;
use AsimSaleem\WooCodOtp\Phone\PhoneNormalizer;
use AsimSaleem\WooCodOtp\Services;
use AsimSaleem\WooCodOtp\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Side box on the edit order screen (HPOS and legacy) with the risk score,
 * the reasons, "WhatsApp" and "Call" buttons, and two actions:
 * "Confirmed" (to Processing) and "Fake order" (to Cancelled, and the phone
 * goes on the blacklist).
 */
final class OrderMetaBox {

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'add_meta_boxes', array( $this, 'add' ) );
		add_action( 'admin_post_wcop_order_action', array( $this, 'handle' ) );
		add_action( 'admin_notices', array( $this, 'notice' ) );
	}

	/**
	 * Register the box on whichever order screen is in use.
	 *
	 * @return void
	 */
	public function add() {
		$screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
		add_meta_box( 'wcop-risk', __( 'COD check', 'woo-cod-otp-pattern-guide' ), array( $this, 'render' ), $screen, 'side', 'high' );
	}

	/**
	 * Box content.
	 *
	 * @param \WP_Post|\WC_Order $post_or_order Post (legacy) or order (HPOS).
	 * @return void
	 */
	public function render( $post_or_order ) {
		$order = $post_or_order instanceof \WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
		if ( ! $order ) {
			return;
		}

		$phone    = $order->get_billing_phone();
		$score    = $order->get_meta( Checkout::META_SCORE );
		$decision = (string) $order->get_meta( Checkout::META_DECISION );
		$reasons  = (array) $order->get_meta( Checkout::META_REASONS );
		$verified = 'yes' === $order->get_meta( Checkout::META_VERIFIED );

		if ( '' === $score ) {
			echo '<p>' . esc_html__( 'No COD check was recorded for this order.', 'woo-cod-otp-pattern-guide' ) . '</p>';
		} else {
			printf(
				'<p><strong>%s</strong> %d / 100<br><strong>%s</strong> %s<br><strong>%s</strong> %s</p>',
				esc_html__( 'Risk score:', 'woo-cod-otp-pattern-guide' ),
				(int) $score,
				esc_html__( 'Decision:', 'woo-cod-otp-pattern-guide' ),
				esc_html( str_replace( '_', ' ', $decision ) ),
				esc_html__( 'Phone verified:', 'woo-cod-otp-pattern-guide' ),
				$verified ? esc_html__( 'yes (OTP)', 'woo-cod-otp-pattern-guide' ) : esc_html__( 'no', 'woo-cod-otp-pattern-guide' )
			);
			if ( $reasons ) {
				echo '<ul style="list-style:disc;margin-left:1.2em">';
				foreach ( $reasons as $reason ) {
					echo '<li>' . esc_html( $reason ) . '</li>';
				}
				echo '</ul>';
			}
		}

		if ( Services::blacklist()->contains( $phone ) ) {
			echo '<p style="color:#b32d2e"><strong>' . esc_html__( 'This phone is on the blacklist.', 'woo-cod-otp-pattern-guide' ) . '</strong></p>';
		}

		$template = (string) Settings::get( 'whatsapp_template' );
		$message  = ConfirmationLink::message( '' !== trim( $template ) ? $template : ConfirmationLink::DEFAULT_TEMPLATE, self::placeholders( $order ) );
		$whatsapp = ConfirmationLink::whatsapp_url( $phone, $message );
		$tel      = ConfirmationLink::tel_url( $phone );

		echo '<p>';
		if ( $whatsapp ) {
			echo '<a class="button" target="_blank" rel="noopener noreferrer" href="' . esc_url( $whatsapp ) . '">' . esc_html__( 'WhatsApp', 'woo-cod-otp-pattern-guide' ) . '</a> ';
		}
		if ( $tel ) {
			echo '<a class="button" href="' . esc_url( $tel, array( 'tel' ) ) . '">' . esc_html( sprintf( /* translators: %s: phone */ __( 'Call %s', 'woo-cod-otp-pattern-guide' ), PhoneNormalizer::to_local( $phone ) ) ) . '</a>';
		}
		echo '</p>';

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}
		$base    = array(
			'action'   => 'wcop_order_action',
			'order_id' => $order->get_id(),
		);
		$confirm = wp_nonce_url( add_query_arg( $base + array( 'do' => 'confirm' ), admin_url( 'admin-post.php' ) ), 'wcop_order_action_' . $order->get_id() );
		$fake    = wp_nonce_url( add_query_arg( $base + array( 'do' => 'fake' ), admin_url( 'admin-post.php' ) ), 'wcop_order_action_' . $order->get_id() );

		echo '<p>';
		if ( $order->has_status( OrderStatus::SLUG ) ) {
			echo '<a class="button button-primary" href="' . esc_url( $confirm ) . '">' . esc_html__( 'Confirmed', 'woo-cod-otp-pattern-guide' ) . '</a> ';
		}
		if ( ! $order->has_status( array( 'completed', 'cancelled', 'refunded' ) ) ) {
			echo '<a class="button" style="color:#b32d2e" href="' . esc_url( $fake ) . '" onclick="return confirm(\'' . esc_js( __( 'Cancel this order and add the phone to the blacklist?', 'woo-cod-otp-pattern-guide' ) ) . '\');">' . esc_html__( 'Fake order', 'woo-cod-otp-pattern-guide' ) . '</a>';
		}
		echo '</p>';
	}

	/**
	 * Handle "Confirmed" and "Fake order".
	 *
	 * @return void
	 */
	public function handle() {
		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		check_admin_referer( 'wcop_order_action_' . $order_id );
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'You are not allowed to edit orders.', 'woo-cod-otp-pattern-guide' ), 403 );
		}
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			wp_die( esc_html__( 'Order not found.', 'woo-cod-otp-pattern-guide' ), 404 );
		}

		$do   = isset( $_GET['do'] ) ? sanitize_key( $_GET['do'] ) : '';
		$user = wp_get_current_user()->display_name;
		$done = '';

		if ( 'confirm' === $do && $order->has_status( OrderStatus::SLUG ) ) {
			/* translators: %s: staff member name */
			$order->update_status( 'processing', sprintf( __( 'Order confirmed with the customer by %s.', 'woo-cod-otp-pattern-guide' ), $user ) );
			$done = 'confirmed';
		} elseif ( 'fake' === $do ) {
			$phone = $order->get_billing_phone();
			if ( null !== PhoneNormalizer::normalize( $phone ) ) {
				/* translators: 1: order number, 2: date */
				$note = sprintf( __( 'order #%1$s marked fake on %2$s', 'woo-cod-otp-pattern-guide' ), $order->get_order_number(), wp_date( 'Y-m-d' ) );
				update_option( Settings::PREFIX . 'blacklist', Services::blacklist()->with( $phone, $note )->to_text(), false );
				Services::reset();
			}
			/* translators: %s: staff member name */
			$order->update_status( 'cancelled', sprintf( __( 'Marked as a fake order by %s. Phone added to the blacklist.', 'woo-cod-otp-pattern-guide' ), $user ) );
			$done = 'fake';
		}

		wp_safe_redirect( add_query_arg( 'wcop_done', $done, $order->get_edit_order_url() ) );
		exit;
	}

	/**
	 * Result notice after an action.
	 *
	 * @return void
	 */
	public function notice() {
		$done = isset( $_GET['wcop_done'] ) ? sanitize_key( $_GET['wcop_done'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'confirmed' === $done ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Order confirmed and moved to Processing.', 'woo-cod-otp-pattern-guide' ) . '</p></div>';
		} elseif ( 'fake' === $done ) {
			echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'Order cancelled and phone added to the blacklist.', 'woo-cod-otp-pattern-guide' ) . '</p></div>';
		}
	}

	/**
	 * Template values for the WhatsApp message.
	 *
	 * @param \WC_Order $order Order.
	 * @return array<string, string>
	 */
	public static function placeholders( $order ) {
		$items = array();
		foreach ( $order->get_items() as $item ) {
			$items[] = $item->get_name() . ' x ' . $item->get_quantity();
		}
		return array(
			'name'  => $order->get_billing_first_name(),
			'order' => $order->get_order_number(),
			'total' => html_entity_decode( wp_strip_all_tags( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' ),
			'shop'  => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'items' => implode( ', ', $items ),
			'city'  => $order->get_billing_city(),
		);
	}
}
