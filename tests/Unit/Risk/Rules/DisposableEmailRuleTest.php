<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Risk\Rules;

use AsimSaleem\WooCodOtp\Risk\Rules\DisposableEmailRule;

final class DisposableEmailRuleTest extends RuleTestCase {

	public function test_built_in_domains_and_subdomains() {
		$rule = new DisposableEmailRule();
		$this->assertNull( $rule->evaluate( $this->ctx() ) );
		$this->assertNull( $rule->evaluate( $this->ctx( array( 'email' => '' ) ) ) );
		$this->assertScore( 20, $rule, $this->ctx( array( 'email' => 'Someone@Mailinator.com' ) ) );
		$this->assertScore( 20, $rule, $this->ctx( array( 'email' => 'a@inbox.yopmail.com.' ) ) );
		$this->assertNull( $rule->evaluate( $this->ctx( array( 'email' => 'a@notmailinator.com' ) ) ) );
	}

	public function test_custom_list() {
		$rule = new DisposableEmailRule( array( ' Example.org ' ), 35 );
		$this->assertScore( 35, $rule, $this->ctx( array( 'email' => 'x@example.org' ) ) );
		$this->assertNull( $rule->evaluate( $this->ctx( array( 'email' => 'x@mailinator.com' ) ) ) );
	}
}
