<?php
/**
 * OrderStatus tests: which WooCommerce emails go out around the custom status.
 *
 * WordPress is not loaded, so the few functions the class calls are defined
 * in its own namespace and record what happened.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Wp {

	use AsimSaleem\WooCodOtp\Tests\Unit\Wp\FakeShop;

	function add_filter( $hook, $callback ) {
		FakeShop::$hooks[ $hook ][] = $callback;
	}

	function add_action( $hook, $callback ) {
		FakeShop::$hooks[ $hook ][] = $callback;
	}

	function WC() {
		return new FakeShop();
	}
}

namespace AsimSaleem\WooCodOtp\Tests\Unit\Wp {

	use AsimSaleem\WooCodOtp\Wp\OrderStatus;
	use PHPUnit\Framework\TestCase;

	final class FakeShop {

		public static $hooks  = array();
		public static $emails = array();
		public static $sent   = array();

		public static function change_status( $order_id, $from, $to ) {
			$hook = "woocommerce_order_status_{$from}_to_{$to}";
			foreach ( self::$hooks[ $hook ] ?? array() as $callback ) {
				$callback( $order_id );
			}
		}

		public function mailer() {
			return $this;
		}

		public function get_emails() {
			$out = array();
			foreach ( self::$emails as $name ) {
				$out[ $name ] = new FakeEmail( $name );
			}
			return $out;
		}
	}

	final class FakeEmail {

		private $name;

		public function __construct( $name ) {
			$this->name = $name;
		}

		public function trigger( $order_id ) {
			FakeShop::$sent[] = array( $this->name, $order_id );
		}
	}

	final class OrderStatusTest extends TestCase {

		protected function setUp(): void {
			FakeShop::$hooks  = array();
			FakeShop::$sent   = array();
			FakeShop::$emails = array( 'WC_Email_New_Order', 'WC_Email_Customer_Processing_Order' );
			( new OrderStatus() )->register();
		}

		public function test_staff_get_the_new_order_email_when_an_order_waits() {
			FakeShop::change_status( 1042, 'pending', 'awaiting-confirm' );
			$this->assertSame( array( array( 'WC_Email_New_Order', 1042 ) ), FakeShop::$sent );
		}

		public function test_customer_gets_the_processing_email_after_confirmation() {
			FakeShop::change_status( 1042, 'awaiting-confirm', 'processing' );
			$this->assertSame( array( array( 'WC_Email_Customer_Processing_Order', 1042 ) ), FakeShop::$sent );
		}

		public function test_no_second_email_where_woocommerce_sends_it_itself() {
			FakeShop::change_status( 1042, 'pending', 'processing' );
			FakeShop::change_status( 1042, 'awaiting-confirm', 'cancelled' );
			$this->assertSame( array(), FakeShop::$sent );
		}

		public function test_an_email_removed_by_another_plugin_is_skipped() {
			FakeShop::$emails = array();
			FakeShop::change_status( 1042, 'awaiting-confirm', 'processing' );
			$this->assertSame( array(), FakeShop::$sent );
		}
	}
}
