<?php
/**
 * Monthly check that emails still go out. Not on local sites.
 *
 * Brevo switches off an API key that has not been used for 90 days, which could happen in a quiet winter.
 * One email a month keeps the key alive, and the agency notices when it does not arrive.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Mail {

	const HOOK = 'ltist_mail_check';

	public static function init(): void {
		if ( 'local' === wp_get_environment_type() ) {
			return;
		}
		add_action( self::HOOK, array( __CLASS__, 'send' ) );
		add_action( 'wp_loaded', array( __CLASS__, 'schedule' ) );
	}

	/** Next check at 10:00 on the first day of a month, in the time zone of the site. */
	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_single_event( current_datetime()->modify( 'first day of next month' )->setTime( 10, 0 )->getTimestamp(), self::HOOK );
		}
	}

	public static function send(): bool {
		$text = __( "This email is sent on the first day of every month to show that the website can send emails.\n\nIf it does not arrive one month, booking confirmations may not arrive either: please tell the person who looks after the website.\n\nNothing else to do.", 'localtour' );
		return wp_mail( LTIST_Company::get( 'email' ), __( 'Monthly check: website emails work', 'localtour' ), $text );
	}
}
