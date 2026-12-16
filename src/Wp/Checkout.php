<?php
/**
 * Checkout glue: risk check, OTP step, COD availability and fee.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Wp;

use AsimSaleem\WooCodOtp\Cod\CodAvailability;
use AsimSaleem\WooCodOtp\Otp\SendResult;
use AsimSaleem\WooCodOtp\Otp\VerifyResult;
use AsimSaleem\WooCodOtp\Phone\PhoneNormalizer;
use AsimSaleem\WooCodOtp\Risk\Decision;
use AsimSaleem\WooCodOtp\Services;
use AsimSaleem\WooCodOtp\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Thin layer between WooCommerce hooks and the pure services.
 *
 * Classic checkout flow for a COD order:
 * 1. woocommerce_after_checkout_validation: assess the order. Block COD,
 *    or ask for the OTP when the decision requires it.
 * 2. The customer clicks "Send code" (AJAX), types the code and places the
 *    order again. The code is checked in the same validation hook.
 * 3. woocommerce_checkout_create_order: save phone, score, decision and
 *    reasons as order meta (HPOS-safe, through WC_Order).
 * 4. woocommerce_cod_process_payment_order_status: orders that need a human
 *    check go to "Awaiting confirmation" instead of "Processing".
 *
 * Cart and checkout blocks (Store API) get the same assessment, but without
 * an OTP step: an order that would need a code goes to "Awaiting
 * confirmation" instead.
 */
final class Checkout {

	const GATEWAY      = 'cod';
	const SESSION_KEY  = 'wcop_assessment';
	const SESSION_FAIL = 'wcop_otp_unavailable';
	const NONCE        = 'wcop_send_otp';
	const FIELD        = 'wcop_otp_code';

	const META_SCORE    = '_wcop_risk_score';
	const META_DECISION = '_wcop_risk_decision';
	const META_REASONS  = '_wcop_risk_reasons';
	const META_VERIFIED = '_wcop_phone_verified';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'woocommerce_after_checkout_billing_form', array( $this, 'render_otp_field' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_wcop_send_otp', array( $this, 'ajax_send' ) );
		add_action( 'wp_ajax_nopriv_wcop_send_otp', array( $this, 'ajax_send' ) );

		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 20, 2 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_meta' ), 10, 2 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'after_order' ), 10, 3 );
		add_filter( 'woocommerce_cod_process_payment_order_status', array( $this, 'cod_status' ), 10, 2 );

		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'filter_gateways' ) );
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'add_fee' ) );

		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'store_api_check' ), 10, 2 );
	}

	/**
	 * OTP box under the billing fields. Hidden until the checkout asks for it.
	 *
	 * @return void
	 */
	public function render_otp_field() {
		$required = WC()->session && WC()->session->get( self::SESSION_KEY . '_needs_otp' );
		?>
		<div id="wcop-otp" class="wcop-otp form-row form-row-wide" data-required="<?php echo $required ? '1' : '0'; ?>" hidden>
			<p class="wcop-otp__intro"><?php esc_html_e( 'To pay cash on delivery, please verify your mobile number. We will send a one-time code to the billing phone.', 'woo-cod-otp-pattern-guide' ); ?></p>
			<label for="<?php echo esc_attr( self::FIELD ); ?>"><?php esc_html_e( 'Verification code', 'woo-cod-otp-pattern-guide' ); ?></label>
			<span class="wcop-otp__row">
				<input type="text" class="input-text" id="<?php echo esc_attr( self::FIELD ); ?>" name="<?php echo esc_attr( self::FIELD ); ?>" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="12">
				<button type="button" class="button wcop-otp__send"><?php esc_html_e( 'Send code', 'woo-cod-otp-pattern-guide' ); ?></button>
			</span>
			<span class="wcop-otp__status" role="status" aria-live="polite"></span>
		</div>
		<?php
	}

	/**
	 * Checkout script.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}
		wp_enqueue_script( 'wcop-checkout-otp', plugins_url( 'assets/js/checkout-otp.js', WCOP_FILE ), array( 'jquery' ), WCOP_VERSION, true );
		wp_localize_script(
			'wcop-checkout-otp',
			'wcopOtp',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE ),
				'gateway' => self::GATEWAY,
				'field'   => self::FIELD,
				'i18n'    => array(
					'sending'  => __( 'Sending...', 'woo-cod-otp-pattern-guide' ),
					'resend'   => __( 'Send again', 'woo-cod-otp-pattern-guide' ),
					'failed'   => __( 'Could not send the code. Please try again.', 'woo-cod-otp-pattern-guide' ),
					'noPhone'  => __( 'Please enter your mobile number first.', 'woo-cod-otp-pattern-guide' ),
					/* translators: %d: seconds */
					'waitSecs' => __( 'Send again in %d s', 'woo-cod-otp-pattern-guide' ),
				),
			)
		);
	}

	/**
	 * AJAX: send a code to the billing phone.
	 *
	 * @return void
	 */
	public function ajax_send() {
		check_ajax_referer( self::NONCE, 'nonce' );

		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			wp_send_json_error( array( 'message' => __( 'Your cart is empty.', 'woo-cod-otp-pattern-guide' ) ), 400 );
		}

		$phone  = isset( $_POST['phone'] ) ? wc_clean( wp_unslash( $_POST['phone'] ) ) : '';
		$result = Services::otp()->send( $phone, \WC_Geolocation::get_ip_address() );

		if ( $result->is_sent() ) {
			wp_send_json_success(
				array(
					'message'    => sprintf(
						/* translators: 1: masked phone, 2: minutes */
						__( 'We sent a code to %1$s. It expires in %2$d minutes.', 'woo-cod-otp-pattern-guide' ),
						PhoneNormalizer::mask( $phone ),
						(int) ceil( $result->expires_in / 60 )
					),
					'retryAfter' => $result->retry_after,
				)
			);
		}

		if ( SendResult::PROVIDER_FAILED === $result->status && WC()->session ) {
			// Fail to manual confirmation, never to "no checks" and never to "no COD".
			WC()->session->set( self::SESSION_FAIL, PhoneNormalizer::normalize( $phone ) );
		}

		wp_send_json_error(
			array(
				'message'    => self::send_message( $result ),
				'retryAfter' => $result->retry_after,
			),
			SendResult::PROVIDER_FAILED === $result->status ? 200 : 429
		);
	}

	/**
	 * Classic checkout validation.
	 *
	 * @param array     $data   Posted checkout data.
	 * @param \WP_Error $errors Errors.
	 * @return void
	 */
	public function validate( $data, $errors ) {
		if ( ! WC()->session ) {
			return;
		}
		WC()->session->set( self::SESSION_KEY, null );
		if ( ! isset( $data['payment_method'] ) || self::GATEWAY !== $data['payment_method'] || $errors->has_errors() ) {
			return;
		}

		$prefix     = ! empty( $data['ship_to_different_address'] ) ? 'shipping_' : 'billing_';
		$phone      = isset( $data['billing_phone'] ) ? (string) $data['billing_phone'] : '';
		$context    = Services::context(
			array(
				'phone'   => $phone,
				'email'   => isset( $data['billing_email'] ) ? $data['billing_email'] : '',
				'city'    => isset( $data[ $prefix . 'city' ] ) ? $data[ $prefix . 'city' ] : '',
				'address' => trim( ( isset( $data[ $prefix . 'address_1' ] ) ? $data[ $prefix . 'address_1' ] : '' ) . ' ' . ( isset( $data[ $prefix . 'address_2' ] ) ? $data[ $prefix . 'address_2' ] : '' ) ),
				'total'   => $this->cart_total_without_fee(),
				'ip'      => \WC_Geolocation::get_ip_address(),
			)
		);
		$assessment = Services::assess( $context );
		$decision   = $assessment->decision;

		$availability = Services::cod_rules()->availability( $context->total, $decision, $context->is_first_order() );
		if ( ! $availability->available ) {
			$errors->add( 'wcop_cod_unavailable', self::availability_message( $availability ) );
			return;
		}

		$verified = false;
		if ( Decision::at_least( $decision, Decision::REQUIRE_OTP ) ) {
			$otp_failed = $context->phone_e164 && WC()->session->get( self::SESSION_FAIL ) === $context->phone_e164;
			if ( ! Services::otp_available() || $otp_failed || ! PhoneNormalizer::is_mobile( $phone ) ) {
				// No way to send a code: a person confirms the order instead.
				$decision = Decision::stricter( $decision, Decision::REQUIRE_CONFIRMATION );
			} elseif ( Services::otp()->is_verified( $phone ) ) {
				$verified = true;
			} else {
				// The WooCommerce checkout nonce was already verified before this hook runs.
				$code = isset( $_POST[ self::FIELD ] ) ? wc_clean( wp_unslash( $_POST[ self::FIELD ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
				WC()->session->set( self::SESSION_KEY . '_needs_otp', true );

				if ( '' === $code ) {
					$errors->add( 'wcop_otp', __( 'To pay cash on delivery, please verify your mobile number: click <strong>Send code</strong> and enter the code you receive.', 'woo-cod-otp-pattern-guide' ), array( 'id' => self::FIELD ) );
					return;
				}
				$result = Services::otp()->verify( $phone, $code );
				if ( ! $result->is_verified() ) {
					$errors->add( 'wcop_otp', self::verify_message( $result ), array( 'id' => self::FIELD ) );
					return;
				}
				$verified = true;
			}
		}

		WC()->session->set(
			self::SESSION_KEY,
			array(
				'score'    => $assessment->score,
				'decision' => $decision,
				'reasons'  => $assessment->reasons(),
				'verified' => $verified,
			)
		);
	}

	/**
	 * Save the normalised phone on every order (so history lookups work) and
	 * the assessment on COD orders.
	 *
	 * @param \WC_Order $order Order being created.
	 * @param array     $data  Posted data.
	 * @return void
	 */
	public function save_meta( $order, $data ) {
		unset( $data ); // Everything needed is already on the order.
		$e164 = PhoneNormalizer::normalize( $order->get_billing_phone() );
		if ( null !== $e164 ) {
			$order->update_meta_data( OrderHistory::META_PHONE, $e164 );
		}
		$saved = WC()->session ? WC()->session->get( self::SESSION_KEY ) : null;
		if ( self::GATEWAY === $order->get_payment_method() && is_array( $saved ) ) {
			self::write_assessment( $order, $saved );
		}
	}

	/**
	 * Clean up after the order is placed.
	 *
	 * @param int       $order_id Order id.
	 * @param array     $posted   Posted data.
	 * @param \WC_Order $order    Order.
	 * @return void
	 */
	public function after_order( $order_id, $posted, $order ) {
		if ( 'yes' === $order->get_meta( self::META_VERIFIED ) ) {
			Services::otp()->consume_verification( $order->get_billing_phone() );
		}
		if ( WC()->session ) {
			WC()->session->set( self::SESSION_KEY, null );
			WC()->session->set( self::SESSION_KEY . '_needs_otp', null );
			WC()->session->set( self::SESSION_FAIL, null );
		}
	}

	/**
	 * Status after "Place order" for COD.
	 *
	 * @param string    $status Default status (processing or on-hold).
	 * @param \WC_Order $order  Order.
	 * @return string
	 */
	public function cod_status( $status, $order ) {
		$decision = (string) $order->get_meta( self::META_DECISION );
		return Decision::at_least( $decision, Decision::REQUIRE_CONFIRMATION ) ? OrderStatus::SLUG : $status;
	}

	/**
	 * Hide COD when the cart is outside the limits or the phone is blocked.
	 * Runs on every checkout refresh, so only cheap checks are done here; the
	 * full assessment runs when the order is placed.
	 *
	 * @param array $gateways Available gateways.
	 * @return array
	 */
	public function filter_gateways( $gateways ) {
		if ( ! isset( $gateways[ self::GATEWAY ] ) || ( is_admin() && ! wp_doing_ajax() ) || ! WC()->cart || ! WC()->customer ) {
			return $gateways;
		}
		$phone    = WC()->customer->get_billing_phone();
		$decision = Services::blacklist()->contains( $phone ) ? Decision::BLOCK_COD : Decision::ALLOW;
		$is_new   = false;
		if ( Settings::number( 'max_total_new_customer' ) > 0 && null !== PhoneNormalizer::normalize( $phone ) ) {
			$counts = OrderHistory::counts( $phone );
			$is_new = 0 === $counts['previous_orders'];
		}
		if ( ! Services::cod_rules()->availability( $this->cart_total_without_fee(), $decision, $is_new )->available ) {
			unset( $gateways[ self::GATEWAY ] );
		}
		return $gateways;
	}

	/**
	 * Add the COD fee when COD is the chosen method.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @return void
	 */
	public function add_fee( $cart ) {
		if ( ( is_admin() && ! wp_doing_ajax() ) || ! WC()->session ) {
			return;
		}
		if ( self::GATEWAY !== WC()->session->get( 'chosen_payment_method' ) ) {
			return;
		}
		$base = (float) $cart->get_cart_contents_total() + (float) $cart->get_shipping_total();
		$fee  = Services::cod_rules()->fee( $base );
		if ( $fee > 0 ) {
			$cart->add_fee( (string) Settings::get( 'fee_label' ), $fee, false );
		}
	}

	/**
	 * Cart and checkout blocks: same assessment, no OTP step.
	 *
	 * @param \WC_Order        $order   Draft order.
	 * @param \WP_REST_Request $request Request.
	 * @return void
	 *
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException When COD is not available.
	 */
	public function store_api_check( $order, $request ) {
		$e164 = PhoneNormalizer::normalize( $order->get_billing_phone() );
		if ( null !== $e164 ) {
			$order->update_meta_data( OrderHistory::META_PHONE, $e164 );
		}
		if ( self::GATEWAY !== (string) $request->get_param( 'payment_method' ) ) {
			return;
		}

		$address      = $order->has_shipping_address()
			? $order->get_shipping_address_1() . ' ' . $order->get_shipping_address_2()
			: $order->get_billing_address_1() . ' ' . $order->get_billing_address_2();
		$context      = Services::context(
			array(
				'phone'   => $order->get_billing_phone(),
				'email'   => $order->get_billing_email(),
				'city'    => $order->has_shipping_address() ? $order->get_shipping_city() : $order->get_billing_city(),
				'address' => trim( $address ),
				'total'   => (float) $order->get_total() - $this->order_fee_total( $order ),
				'ip'      => $order->get_customer_ip_address(),
			),
			$order->get_id()
		);
		$assessment   = Services::assess( $context );
		$availability = Services::cod_rules()->availability( $context->total, $assessment->decision, $context->is_first_order() );
		if ( ! $availability->available ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
				'wcop_cod_unavailable',
				esc_html( wp_strip_all_tags( html_entity_decode( self::availability_message( $availability ), ENT_QUOTES ) ) ),
				400
			);
		}

		$decision = $assessment->decision;
		if ( Decision::at_least( $decision, Decision::REQUIRE_OTP ) ) {
			$decision = Decision::stricter( $decision, Decision::REQUIRE_CONFIRMATION );
		}
		self::write_assessment(
			$order,
			array(
				'score'    => $assessment->score,
				'decision' => $decision,
				'reasons'  => $assessment->reasons(),
				'verified' => false,
			)
		);
	}

	/**
	 * Write assessment meta through WC_Order (works with HPOS).
	 *
	 * @param \WC_Order $order Order.
	 * @param array     $saved score, decision, reasons, verified.
	 * @return void
	 */
	private static function write_assessment( $order, array $saved ) {
		$order->update_meta_data( self::META_SCORE, (int) $saved['score'] );
		$order->update_meta_data( self::META_DECISION, (string) $saved['decision'] );
		$order->update_meta_data( self::META_REASONS, array_map( 'strval', (array) $saved['reasons'] ) );
		$order->update_meta_data( self::META_VERIFIED, ! empty( $saved['verified'] ) ? 'yes' : 'no' );
	}

	/**
	 * Cart total minus the COD fee this plugin added.
	 *
	 * @return float
	 */
	private function cart_total_without_fee() {
		$cart  = WC()->cart;
		$total = (float) $cart->get_total( 'edit' );
		$label = (string) Settings::get( 'fee_label' );
		foreach ( $cart->get_fees() as $fee ) {
			if ( isset( $fee->name ) && $fee->name === $label ) {
				$total -= (float) $fee->amount;
			}
		}
		return max( 0.0, $total );
	}

	/**
	 * Fee lines on an order added by this plugin.
	 *
	 * @param \WC_Order $order Order.
	 * @return float
	 */
	private function order_fee_total( $order ) {
		$sum   = 0.0;
		$label = (string) Settings::get( 'fee_label' );
		foreach ( $order->get_fees() as $fee ) {
			if ( $fee->get_name() === $label ) {
				$sum += (float) $fee->get_total();
			}
		}
		return $sum;
	}

	/**
	 * Customer-facing message for an unavailable COD.
	 *
	 * @param CodAvailability $availability Result.
	 * @return string
	 */
	public static function availability_message( CodAvailability $availability ) {
		switch ( $availability->reason ) {
			case CodAvailability::BELOW_MINIMUM:
				/* translators: %s: amount */
				return sprintf( __( 'Cash on delivery is available for orders of %s or more.', 'woo-cod-otp-pattern-guide' ), wc_price( $availability->limit ) );
			case CodAvailability::ABOVE_MAXIMUM:
				/* translators: %s: amount */
				return sprintf( __( 'Cash on delivery is available for orders up to %s. Please choose another payment method.', 'woo-cod-otp-pattern-guide' ), wc_price( $availability->limit ) );
			case CodAvailability::ABOVE_NEW_CUSTOMER:
				/* translators: %s: amount */
				return sprintf( __( 'On a first order, cash on delivery is available up to %s. Please choose another payment method.', 'woo-cod-otp-pattern-guide' ), wc_price( $availability->limit ) );
			default:
				return __( 'Cash on delivery is not available for this order. Please choose another payment method or contact us.', 'woo-cod-otp-pattern-guide' );
		}
	}

	/**
	 * Customer-facing message for a send result.
	 *
	 * @param SendResult $result Result.
	 * @return string
	 */
	private static function send_message( SendResult $result ) {
		switch ( $result->status ) {
			case SendResult::COOLDOWN:
				/* translators: %d: seconds */
				return sprintf( __( 'Please wait %d seconds before asking for a new code.', 'woo-cod-otp-pattern-guide' ), $result->retry_after );
			case SendResult::RATE_LIMITED:
				/* translators: %d: minutes */
				return sprintf( __( 'Too many codes requested. Please try again in %d minutes.', 'woo-cod-otp-pattern-guide' ), (int) ceil( $result->retry_after / 60 ) );
			case SendResult::INVALID_PHONE:
				return __( 'Please enter a valid Pakistani mobile number (03XX XXXXXXX).', 'woo-cod-otp-pattern-guide' );
			default:
				return __( 'We could not send a code right now. You can still place the order; we will call or WhatsApp you to confirm it.', 'woo-cod-otp-pattern-guide' );
		}
	}

	/**
	 * Customer-facing message for a failed verification.
	 *
	 * @param VerifyResult $result Result.
	 * @return string
	 */
	private static function verify_message( VerifyResult $result ) {
		switch ( $result->status ) {
			case VerifyResult::INVALID_CODE:
				/* translators: %d: attempts left */
				return sprintf( _n( 'That code is not correct. %d attempt left.', 'That code is not correct. %d attempts left.', $result->attempts_left, 'woo-cod-otp-pattern-guide' ), $result->attempts_left );
			case VerifyResult::EXPIRED:
				return __( 'That code has expired. Please send a new code.', 'woo-cod-otp-pattern-guide' );
			case VerifyResult::TOO_MANY_ATTEMPTS:
				return __( 'Too many wrong codes. Please send a new code in a minute.', 'woo-cod-otp-pattern-guide' );
			case VerifyResult::INVALID_PHONE:
				return __( 'Please enter a valid Pakistani mobile number (03XX XXXXXXX).', 'woo-cod-otp-pattern-guide' );
			default:
				return __( 'Please click Send code first.', 'woo-cod-otp-pattern-guide' );
		}
	}
}
