<?php
/**
 * Local Tour Istanbul child theme.
 * Keep this file small: custom functionality belongs in the localtour-core plugin.
 *
 * @package LocalTourChild
 */

defined( 'ABSPATH' ) || exit;

// Without localtour-core the site still loads, only without the contact details.
if ( ! function_exists( 'ltist_company' ) ) {
	// phpcs:disable
	function ltist_company( $key ) { return ''; }
	function ltist_company_address() { return ''; }
	function ltist_whatsapp_url( $phone ) { return ''; }
	function ltist_tel_url( $phone ) { return ''; }
	// phpcs:enable
}

// The design comes from this theme; Hello Elementor only provides the templates.
add_filter( 'hello_elementor_enqueue_style', '__return_false' );
add_filter( 'hello_elementor_enqueue_theme_style', '__return_false' );
add_filter( 'hello_elementor_header_footer', '__return_false' );
add_filter( 'hello_elementor_register_menus', '__return_false' );

add_action( 'after_setup_theme', 'ltist_child_setup' );
add_action( 'wp_enqueue_scripts', 'ltist_child_enqueue_styles', 100 ); // After Elementor, so our link and image styles win.
add_filter( 'woocommerce_enqueue_styles', 'ltist_child_shop_styles' );
add_filter( 'wp_preload_resources', 'ltist_child_preload_fonts' );
add_filter( 'elementor/fonts/groups', 'ltist_child_font_group' );
add_filter( 'elementor/fonts/additional_fonts', 'ltist_child_fonts' );

/**
 * Menu locations.
 */
function ltist_child_setup() {
	register_nav_menus(
		array(
			'ltist_main'     => __( 'Main menu', 'localtour' ),
			'ltist_policies' => __( 'Footer: policies', 'localtour' ),
		)
	);
}

/**
 * Styles and script. Versions follow the file date, so changes show up at once.
 */
function ltist_child_enqueue_styles() {
	$deps = array();
	foreach ( array( 'fonts', 'tokens', 'site' ) as $name ) {
		$file = "/assets/css/$name.css";
		wp_enqueue_style( "ltist-$name", get_stylesheet_directory_uri() . $file, $deps, filemtime( get_stylesheet_directory() . $file ) );
		$deps = array( "ltist-$name" );
	}
	wp_enqueue_script(
		'ltist-site',
		get_stylesheet_directory_uri() . '/assets/js/site.js',
		array(),
		filemtime( get_stylesheet_directory() . '/assets/js/site.js' ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}

/**
 * Load the shop styles only on shop pages.
 *
 * @param array $styles WooCommerce styles.
 */
function ltist_child_shop_styles( $styles ) {
	return is_woocommerce() || is_cart() || is_checkout() || is_account_page() ? $styles : array();
}

/**
 * Preload the fonts the first screen shows.
 *
 * @param array $resources Resources to preload.
 */
function ltist_child_preload_fonts( $resources ) {
	foreach ( array( 'spectral-latin-300-normal', 'spectral-latin-300-italic', 'hanken-grotesk-latin-wght-normal' ) as $font ) {
		$resources[] = array(
			'href'        => get_stylesheet_directory_uri() . "/assets/fonts/$font.woff2",
			'as'          => 'font',
			'type'        => 'font/woff2',
			'crossorigin' => 'anonymous',
		);
	}
	return $resources;
}

/**
 * Offer our own fonts in Elementor without loading them from Google.
 *
 * @param array $groups Font groups.
 */
function ltist_child_font_group( $groups ) {
	return array( 'ltist' => 'Local Tour' ) + $groups;
}

/**
 * Fonts in the Local Tour group.
 *
 * @param array $fonts Fonts as name => group.
 */
function ltist_child_fonts( $fonts ) {
	return array(
		'Spectral'       => 'ltist',
		'Hanken Grotesk' => 'ltist',
	) + $fonts;
}

/**
 * Print an icon from template-parts/icons.php.
 *
 * @param string $name  Symbol id, e.g. i-menu.
 * @param string $css  CSS class.
 */
function ltist_icon( $name, $css = 'ltist-icon' ) {
	printf( '<svg class="%s" aria-hidden="true" focusable="false"><use href="#%s"/></svg>', esc_attr( $css ), esc_attr( $name ) );
}

/**
 * Text wordmark until the client's vector logo arrives.
 */
function ltist_wordmark() {
	echo 'local<em>tour</em>istanbul';
}

/**
 * Language switcher with flags. Shows only when WPML has more than one language.
 */
function ltist_language_switcher() {
	$languages = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
	if ( ! is_array( $languages ) || count( $languages ) < 2 ) {
		return;
	}
	$flags = array(
		'en' => 'us',
		'es' => 'es',
		'de' => 'de',
		'pt' => 'br',
		'ja' => 'jp',
	);
	echo '<ul class="ltist-lang" aria-label="' . esc_attr__( 'Language', 'localtour' ) . '">';
	foreach ( $languages as $language ) {
		$code = substr( $language['language_code'], 0, 2 );
		printf(
			'<li><a href="%1$s" lang="%2$s" hreflang="%2$s" title="%3$s"%4$s>',
			esc_url( $language['url'] ),
			esc_attr( $language['language_code'] ),
			esc_attr( $language['native_name'] ),
			$language['active'] ? ' aria-current="true"' : ''
		);
		if ( isset( $flags[ $code ] ) ) {
			ltist_icon( 'flag-' . $flags[ $code ], 'ltist-flag' );
			echo '<span class="ltist-visually-hidden">' . esc_html( $language['native_name'] ) . '</span>';
		} else {
			echo esc_html( $language['native_name'] );
		}
		echo '</a></li>';
	}
	echo '</ul>';
}

/**
 * "Second number if we do not answer" line. Prints nothing without a second number.
 */
function ltist_backup_number() {
	$phone = ltist_company( 'phone2' );
	if ( ! $phone ) {
		return;
	}
	echo '<p class="ltist-backup">';
	printf(
		/* translators: 1: phone number link, 2: WhatsApp link. */
		esc_html__( 'Second number if we do not answer: %1$s (%2$s)', 'localtour' ),
		'<a href="' . esc_url( ltist_tel_url( $phone ) ) . '">' . esc_html( $phone ) . '</a>',
		'<a href="' . esc_url( ltist_whatsapp_url( $phone ) ) . '">WhatsApp</a>'
	);
	echo '</p>';
}
