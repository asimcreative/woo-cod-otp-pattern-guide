<?php
/**
 * PHPUnit bootstrap.
 *
 * Only the framework-free classes (phone, OTP, blacklist, risk engine, COD
 * rules) are tested, so the WordPress test suite is not needed. ABSPATH is
 * defined so the "defined( 'ABSPATH' ) || exit;" guard in each class passes.
 *
 * @package AsimSaleem\WooCodOtp
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__ ) . '/vendor/autoload.php';
