<?php
/**
 * Template helpers for the theme.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * One company detail (Settings > Local Tour), e.g. ltist_company( 'phone' ).
 *
 * @param string $key Field key, see LTIST_Company::fields().
 */
function ltist_company( string $key ): string {
	return LTIST_Company::get( $key );
}

/** Full company address on one line. */
function ltist_company_address(): string {
	return LTIST_Company::address();
}

/**
 * WhatsApp link for a phone number as written in the settings.
 *
 * @param string $phone Phone number with country code.
 */
function ltist_whatsapp_url( string $phone ): string {
	return 'https://wa.me/' . preg_replace( '/\D/', '', $phone );
}

/**
 * Link for calling a phone number as written in the settings.
 *
 * @param string $phone Phone number with country code.
 */
function ltist_tel_url( string $phone ): string {
	return 'tel:+' . preg_replace( '/\D/', '', $phone );
}
