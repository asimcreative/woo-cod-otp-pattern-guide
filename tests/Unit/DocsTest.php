<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Relative links and #anchors in the guide and README point somewhere real,
 * and every file the guide names under src/ or tests/ exists.
 */
final class DocsTest extends TestCase {

	private static function root() {
		return dirname( __DIR__, 2 );
	}

	public function markdown_files() {
		$files = glob( self::root() . '/docs/*.md' );
		$files[] = self::root() . '/README.md';
		$out   = array();
		foreach ( $files as $file ) {
			if ( is_file( $file ) ) {
				$out[ basename( dirname( $file ) ) . '/' . basename( $file ) ] = array( $file );
			}
		}
		return $out;
	}

	private static function anchors( $file ) {
		$anchors = array();
		preg_match_all( '/^#{1,6}\s+(.+)$/m', (string) file_get_contents( $file ), $m );
		foreach ( $m[1] as $heading ) {
			$slug = strtolower( trim( $heading ) );
			$slug = preg_replace( '/[^\p{L}\p{N}\s\-]/u', '', $slug );
			$anchors[] = preg_replace( '/\s/', '-', $slug );
		}
		return $anchors;
	}

	/**
	 * @dataProvider markdown_files
	 */
	public function test_relative_links_resolve( $file ) {
		$this->addToAssertionCount( 1 );
		$text = (string) file_get_contents( $file );
		$text = preg_replace( '/```.*?```/s', '', $text );
		preg_match_all( '/\]\(([^)\s]+)\)/', $text, $m );

		foreach ( $m[1] as $link ) {
			if ( preg_match( '#^(https?:|mailto:)#', $link ) ) {
				continue;
			}
			$parts  = explode( '#', $link, 2 );
			$target = '' === $parts[0] ? $file : dirname( $file ) . '/' . $parts[0];
			$this->assertFileExists( $target, basename( $file ) . ' links to ' . $link );
			if ( isset( $parts[1] ) && is_file( $target ) ) {
				$this->assertContains( $parts[1], self::anchors( $target ), basename( $file ) . ' links to missing anchor ' . $link );
			}
		}
	}

	/**
	 * @dataProvider markdown_files
	 */
	public function test_mentioned_source_files_exist( $file ) {
		$this->addToAssertionCount( 1 );
		preg_match_all( '#`((?:src|tests)/[A-Za-z0-9_/\.]+\.php)`#', (string) file_get_contents( $file ), $m );
		foreach ( array_unique( $m[1] ) as $path ) {
			$this->assertFileExists( self::root() . '/' . $path, basename( $file ) . ' mentions ' . $path );
		}
	}
}
