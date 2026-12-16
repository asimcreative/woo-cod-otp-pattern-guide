<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Confirmation;

use AsimSaleem\WooCodOtp\Confirmation\ConfirmationLink;
use PHPUnit\Framework\TestCase;

final class ConfirmationLinkTest extends TestCase {

	public function test_message_fills_placeholders() {
		$message = ConfirmationLink::message(
			ConfirmationLink::DEFAULT_TEMPLATE,
			array(
				'name'  => 'Ayesha',
				'order' => 1042,
				'total' => 'Rs 4,350',
				'shop'  => 'Example Store',
				'items' => "Lawn suit  x 1,\tDupatta x 2",
			)
		);
		$this->assertSame(
			"Assalam o Alaikum Ayesha, thank you for your order #1042 from Example Store.\nTotal: Rs 4,350 (cash on delivery)\nItems: Lawn suit x 1, Dupatta x 2\nPlease reply YES to confirm or NO to cancel. Shukriya!",
			$message
		);
		$this->assertSame( 'Hi {name}', ConfirmationLink::message( 'Hi {name}', array() ) );
	}

	public function test_whatsapp_url() {
		$this->assertSame( 'https://wa.me/923000000001', ConfirmationLink::whatsapp_url( '0300 0000001' ) );
		$this->assertSame(
			'https://wa.me/923000000001?text=Order%20%231042%3A%20reply%20YES%0Aor%20NO%20%26%20thanks',
			ConfirmationLink::whatsapp_url( '+92 300 0000001', "Order #1042: reply YES\nor NO & thanks" )
		);
		$this->assertNull( ConfirmationLink::whatsapp_url( '021 30000001', 'x' ) );
		$this->assertNull( ConfirmationLink::whatsapp_url( 'nope' ) );
	}

	public function test_tel_url() {
		$this->assertSame( 'tel:+922130000001', ConfirmationLink::tel_url( '(021) 3000 0001' ) );
		$this->assertNull( ConfirmationLink::tel_url( '' ) );
	}
}
