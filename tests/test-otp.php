<?php
/**
 * Tests for DXLEDA_OTP token handling and secret encryption.
 *
 * @package DevXpert_Lead_Dashboard
 */

/**
 * Smoke tests for DXLEDA_OTP (encryption + token lifecycle).
 */
class Test_DXLEDA_OTP extends WP_UnitTestCase {

	/**
	 * Test that encrypt decrypt roundtrip.
	 */
	public function test_encrypt_decrypt_roundtrip() {
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			$this->markTestSkipped( 'OpenSSL is not available.' );
		}

		$secret = 'brevo-SMTP-key_123!@#';
		$stored = DXLEDA_OTP::encrypt_secret( $secret );

		$this->assertStringStartsWith( 'fldenc:', $stored );
		$this->assertNotSame( $secret, $stored );
		$this->assertSame( $secret, DXLEDA_OTP::decrypt_secret( $stored ) );
	}

	/**
	 * Test that decrypt treats unmarked value as legacy plaintext.
	 */
	public function test_decrypt_treats_unmarked_value_as_legacy_plaintext() {
		$this->assertSame( 'old-plain-pw', DXLEDA_OTP::decrypt_secret( 'old-plain-pw' ) );
	}

	/**
	 * Test that encrypt empty returns empty.
	 */
	public function test_encrypt_empty_returns_empty() {
		$this->assertSame( '', DXLEDA_OTP::encrypt_secret( '' ) );
	}

	/**
	 * Test that verify otp then consume token.
	 */
	public function test_verify_otp_then_consume_token() {
		$email   = 'user@example.com';
		$form_id = 12;

		// Emulate a code having been sent (send_otp stores it this way,
		// keyed to the email + form pair).
		set_transient( 'dxleda_otp_' . md5( strtolower( $email ) . '|' . $form_id ), '123456', 600 );

		// The code is bound to the form it was requested for.
		$this->assertFalse( DXLEDA_OTP::verify_otp( $email, '123456', 99 ) );

		$token = DXLEDA_OTP::verify_otp( $email, '123456', $form_id );
		$this->assertNotEmpty( $token );
		$this->assertTrue( DXLEDA_OTP::verify_token( $token, $form_id ) );

		// The token is bound to the same form.
		$this->assertFalse( DXLEDA_OTP::verify_token( $token, 99 ) );

		// Correct code is single-use.
		$this->assertFalse( DXLEDA_OTP::verify_otp( $email, '123456', $form_id ) );

		DXLEDA_OTP::consume_token( $token );
		$this->assertFalse( DXLEDA_OTP::verify_token( $token, $form_id ) );
	}

	/**
	 * Test that verify otp rejects wrong code.
	 */
	public function test_verify_otp_rejects_wrong_code() {
		$email   = 'user2@example.com';
		$form_id = 12;
		set_transient( 'dxleda_otp_' . md5( strtolower( $email ) . '|' . $form_id ), '111111', 600 );

		$this->assertFalse( DXLEDA_OTP::verify_otp( $email, '999999', $form_id ) );
	}

	/**
	 * After GUESS_MAX wrong codes the OTP is burned, so even the right code fails.
	 */
	public function test_verify_otp_burns_code_after_too_many_wrong_guesses() {
		$email   = 'brute@example.com';
		$form_id = 12;
		set_transient( 'dxleda_otp_' . md5( strtolower( $email ) . '|' . $form_id ), '424242', 600 );

		for ( $i = 0; $i < DXLEDA_OTP::GUESS_MAX; $i++ ) {
			$this->assertFalse( DXLEDA_OTP::verify_otp( $email, '000000', $form_id ) );
		}

		$this->assertFalse( DXLEDA_OTP::verify_otp( $email, '424242', $form_id ) );
	}

	/**
	 * A few wrong guesses below the cap still allow the right code.
	 */
	public function test_verify_otp_allows_right_code_below_guess_cap() {
		$email   = 'typo@example.com';
		$form_id = 12;
		set_transient( 'dxleda_otp_' . md5( strtolower( $email ) . '|' . $form_id ), '135790', 600 );

		$this->assertFalse( DXLEDA_OTP::verify_otp( $email, '000000', $form_id ) );
		$this->assertNotEmpty( DXLEDA_OTP::verify_otp( $email, '135790', $form_id ) );
	}

	/**
	 * Client-supplied forwarding headers are ignored unless a site opts in.
	 */
	public function test_client_ip_ignores_forwarded_headers_by_default() {
		$method = new ReflectionMethod( 'DXLEDA_OTP', 'get_client_ip' );
		if ( PHP_VERSION_ID < 80100 ) {
			$method->setAccessible( true ); // Needed on PHP 7.4/8.0; deprecated no-op from 8.5.
		}

		$_SERVER['REMOTE_ADDR']          = '203.0.113.7';
		$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.99';

		$this->assertSame( '203.0.113.7', $method->invoke( null ) );

		$filter = function () {
			return array( 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );
		};
		add_filter( 'dxleda_client_ip_headers', $filter );
		$this->assertSame( '198.51.100.99', $method->invoke( null ) );
		remove_filter( 'dxleda_client_ip_headers', $filter );

		unset( $_SERVER['HTTP_X_FORWARDED_FOR'] );
	}

	/**
	 * Test that form not enabled by default.
	 */
	public function test_form_not_enabled_by_default() {
		$this->assertFalse( DXLEDA_OTP::is_form_enabled( 4242 ) );
	}
}
