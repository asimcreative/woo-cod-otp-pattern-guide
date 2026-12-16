<?php
/**
 * Rule runner.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Risk;

defined( 'ABSPATH' ) || exit;

/**
 * Runs every rule, adds up the scores (clamped to 0..100) and maps the total
 * to a decision with three thresholds:
 *
 *   score <  require_otp           => allow
 *   score >= require_otp           => require_otp
 *   score >= require_confirmation  => require_confirmation (OTP + call/WhatsApp)
 *   score >= block_cod             => block_cod (other payment methods only)
 *
 * A rule that throws is skipped, so one broken custom rule never blocks
 * every checkout.
 */
final class RiskEngine {

	/**
	 * Default thresholds.
	 *
	 * @var array<string, int>
	 */
	const DEFAULT_THRESHOLDS = array(
		Decision::REQUIRE_OTP          => 20,
		Decision::REQUIRE_CONFIRMATION => 50,
		Decision::BLOCK_COD            => 80,
	);

	/**
	 * Rules.
	 *
	 * @var RuleInterface[]
	 */
	private $rules = array();

	/**
	 * Thresholds.
	 *
	 * @var array<string, int>
	 */
	private $thresholds;

	/**
	 * Errors from rules that threw, for logging.
	 *
	 * @var string[]
	 */
	private $errors = array();

	/**
	 * Constructor.
	 *
	 * @param RuleInterface[]    $rules      Rules.
	 * @param array<string, int> $thresholds Overrides for DEFAULT_THRESHOLDS.
	 *
	 * @throws \InvalidArgumentException When a rule is not a RuleInterface or thresholds are not ascending.
	 */
	public function __construct( array $rules, array $thresholds = array() ) {
		foreach ( $rules as $rule ) {
			if ( ! $rule instanceof RuleInterface ) {
				throw new \InvalidArgumentException( 'Every rule must implement RuleInterface.' );
			}
			$this->rules[ $rule->id() ] = $rule;
		}

		$this->thresholds = array_map( 'intval', array_merge( self::DEFAULT_THRESHOLDS, array_intersect_key( $thresholds, self::DEFAULT_THRESHOLDS ) ) );
		if ( ! ( $this->thresholds[ Decision::REQUIRE_OTP ] <= $this->thresholds[ Decision::REQUIRE_CONFIRMATION ]
			&& $this->thresholds[ Decision::REQUIRE_CONFIRMATION ] <= $this->thresholds[ Decision::BLOCK_COD ] ) ) {
			throw new \InvalidArgumentException( 'Thresholds must be ascending: require_otp <= require_confirmation <= block_cod.' );
		}
	}

	/**
	 * Assess an order.
	 *
	 * @param OrderContext $context Order data.
	 * @return Assessment
	 */
	public function assess( OrderContext $context ) {
		$this->errors = array();
		$results      = array();
		$total        = 0;

		foreach ( $this->rules as $id => $rule ) {
			try {
				$result = $rule->evaluate( $context );
			} catch ( \Throwable $e ) {
				$this->errors[] = $id . ': ' . $e->getMessage();
				continue;
			}
			if ( $result instanceof RuleResult && 0 !== $result->score ) {
				$results[] = $result;
				$total    += $result->score;
			}
		}

		$score = max( 0, min( 100, $total ) );
		return new Assessment( $score, $this->decide( $score ), $results );
	}

	/**
	 * Map a score to a decision.
	 *
	 * @param int $score Score.
	 * @return string
	 */
	public function decide( $score ) {
		if ( $score >= $this->thresholds[ Decision::BLOCK_COD ] ) {
			return Decision::BLOCK_COD;
		}
		if ( $score >= $this->thresholds[ Decision::REQUIRE_CONFIRMATION ] ) {
			return Decision::REQUIRE_CONFIRMATION;
		}
		if ( $score >= $this->thresholds[ Decision::REQUIRE_OTP ] ) {
			return Decision::REQUIRE_OTP;
		}
		return Decision::ALLOW;
	}

	/**
	 * Registered rule ids.
	 *
	 * @return string[]
	 */
	public function rule_ids() {
		return array_keys( $this->rules );
	}

	/**
	 * Errors from the last assess() call.
	 *
	 * @return string[]
	 */
	public function errors() {
		return $this->errors;
	}
}
