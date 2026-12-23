<?php
/**
 * Test site (WP_ENVIRONMENT_TYPE "staging"): visitors need a password. Does nothing on other sites.
 *
 * The password is set under Settings > Local Tour. Without one only logged-in users see the site.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Staging {

	const COOKIE = 'ltist_test_site';

	/**
	 * GoDaddy's cache ignores our headers and would show a page opened with the password to everybody.
	 * It leaves visitors with this cookie alone, so nobody gets in without it.
	 */
	const NO_CACHE = 'wordpress_no_cache';

	public static function on(): bool {
		return 'staging' === wp_get_environment_type();
	}

	public static function init(): void {
		if ( ! self::on() ) {
			return;
		}
		add_action( 'init', array( __CLASS__, 'gate' ), 1 );
		// Our password page takes the place of GoDaddy's "coming soon" page, which guests with the password would see too.
		add_filter( 'gdl_site_published_state', static fn( $published ) => $published ? $published : time(), 20 );
		// Neither the host nor a browser may keep pages: they would be shown without the password.
		add_filter( 'wp_headers', array( __CLASS__, 'headers' ), 1000 );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
	}

	public static function headers( array $headers ): array {
		$private = wp_get_nocache_headers();
		unset( $private['Last-Modified'] );
		return array_merge( $headers, $private, array( 'X-Robots-Tag' => 'noindex, nofollow' ) );
	}

	/** Show the password page to everybody who has not given it. */
	public static function gate(): void {
		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron() || is_admin() || is_user_logged_in() || 'wp-login.php' === ( $GLOBALS['pagenow'] ?? '' ) ) {
			return;
		}
		// Guests come back from iyzico without cookies; that address only accepts a valid order key and token.
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
		if ( '/wc-api/ltist_iyzico' === untrailingslashit( $path ) ) {
			return;
		}
		$password = LTIST_Company::get( 'test_password' );
		$ticket   = $password ? wp_hash( 'ltist-test-site|' . $password ) : '';
		$cookie   = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		if ( $ticket && hash_equals( $ticket, $cookie ) && ! empty( $_COOKIE[ self::NO_CACHE ] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- a password, compared and never printed.
		$given = isset( $_POST['ltist_test_password'] ) && is_string( $_POST['ltist_test_password'] ) ? wp_unslash( $_POST['ltist_test_password'] ) : null;
		if ( null !== $given ) {
			if ( $password && hash_equals( $password, trim( $given ) ) ) {
				$options = array(
					'expires'  => time() + MONTH_IN_SECONDS,
					'path'     => '/',
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				);
				setcookie( self::NO_CACHE, '1', $options );
				setcookie( self::COOKIE, $ticket, $options );
				nocache_headers();
				wp_safe_redirect( home_url( $path ? $path : '/' ) );
				exit;
			}
			sleep( 1 ); // Slows down guessing.
		}
		self::page( null !== $given );
	}

	private static function page( bool $wrong ): void {
		status_header( 401 );
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?php esc_html_e( 'Test site', 'localtour' ); ?></title>
	<style>
		body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #F3ECE1; color: #1F1D1A; font: 16px/1.5 system-ui, sans-serif; }
		form { width: min(20rem, 86vw); display: grid; gap: 0.75rem; }
		h1 { margin: 0; font: 300 2rem/1.2 Georgia, serif; }
		input, button { font: inherit; padding: 0.75rem 1rem; border-radius: 0.5rem; border: 1px solid #5E5A54; box-sizing: border-box; width: 100%; }
		button { background: #1F1D1A; color: #FBF8F3; border-radius: 99px; cursor: pointer; }
		p { margin: 0; color: #A94D2B; font-weight: 600; }
	</style>
</head>
<body>
	<form method="post">
		<h1>localtouristanbul</h1>
		<label for="pw"><?php esc_html_e( 'This is the test site. Password:', 'localtour' ); ?></label>
		<input id="pw" name="ltist_test_password" type="password" autocomplete="current-password" required autofocus>
		<?php if ( $wrong ) : ?>
			<p role="alert"><?php esc_html_e( 'That is not the password.', 'localtour' ); ?></p>
		<?php endif; ?>
		<button type="submit"><?php esc_html_e( 'Open', 'localtour' ); ?></button>
	</form>
</body>
</html>
		<?php
		exit;
	}
}
