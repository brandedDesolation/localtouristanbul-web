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

add_action( 'after_setup_theme', 'ltist_child_setup', 20 ); // After the parent theme.
add_action( 'wp_enqueue_scripts', 'ltist_child_enqueue_styles', 100 ); // After Elementor, so our link and image styles win.
add_filter( 'styles_inline_size_limit', static fn(): int => 80000 );
add_filter( 'woocommerce_enqueue_styles', 'ltist_child_shop_styles' );
add_filter( 'body_class', 'ltist_child_body_class' );
add_filter( 'wp_preload_resources', 'ltist_child_preload_fonts' );
add_action( 'woocommerce_review_order_after_submit', 'ltist_payment_logos' );
add_action( 'woocommerce_pay_order_after_submit', 'ltist_payment_logos' );
add_action( 'wp_head', 'ltist_child_icon' );
add_filter( 'elementor/fonts/groups', 'ltist_child_font_group' );
add_filter( 'elementor/fonts/additional_fonts', 'ltist_child_fonts' );

/**
 * Menu locations and WooCommerce features.
 */
function ltist_child_setup() {
	// Our tour page has its own photo grid.
	remove_theme_support( 'wc-product-gallery-zoom' );
	remove_theme_support( 'wc-product-gallery-lightbox' );
	remove_theme_support( 'wc-product-gallery-slider' );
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
		// With a path WordPress puts the styles into the page, which saves phones a round trip before the first paint.
		wp_style_add_data( "ltist-$name", 'path', get_stylesheet_directory() . $file );
		$deps = array( "ltist-$name" );
	}
	if ( class_exists( 'WooCommerce' ) && ! is_cart() && ! is_checkout() && ! is_account_page() ) {
		foreach ( array( 'wc-add-to-cart', 'wc-single-product', 'woocommerce', 'wc-cart-fragments' ) as $script ) {
			wp_dequeue_script( $script );
		}
	}
	if ( function_exists( 'is_product' ) && is_product() ) {
		wp_enqueue_script(
			'ltist-booking',
			get_stylesheet_directory_uri() . '/assets/js/booking.js',
			array(),
			filemtime( get_stylesheet_directory() . '/assets/js/booking.js' ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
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
 * Load the shop styles only where WooCommerce prints its own templates.
 *
 * @param array $styles WooCommerce styles.
 */
function ltist_child_shop_styles( $styles ) {
	return is_cart() || is_checkout() || is_account_page() ? $styles : array();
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
 * Room for the booking bar at the bottom of tour pages on phones.
 *
 * @param array $classes Body classes.
 */
function ltist_child_body_class( $classes ) {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$classes[] = 'ltist-has-bookbar';
	}
	return $classes;
}

/**
 * Tour name with the part after the first colon in italics.
 *
 * @param string $name Tour name.
 */
function ltist_tour_title( $name ) {
	if ( ! preg_match( '/^(.+?)(: |：)(.+)$/u', $name, $m ) ) {
		return esc_html( $name );
	}
	return esc_html( $m[1] . $m[2] ) . '<em>' . esc_html( $m[3] ) . '</em>';
}

/**
 * List with an icon before each item.
 *
 * @param array  $items Items.
 * @param string $icon  i-check or i-minus.
 */
function ltist_checklist( $items, $icon = 'i-check' ) {
	echo '<ul class="ltist-checklist' . ( 'i-minus' === $icon ? ' ltist-checklist--no' : '' ) . '">';
	foreach ( $items as $item ) {
		echo '<li>';
		ltist_icon( $icon );
		echo '<span>' . esc_html( $item ) . '</span></li>';
	}
	echo '</ul>';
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
 * Logos of iyzico and the cards it takes, in the footer and under the pay button.
 * The files are cut from the images in iyzico's own WooCommerce plugin and must keep their colours and shape.
 */
function ltist_payment_logos() {
	echo '<ul class="ltist-payments" aria-label="' . esc_attr__( 'Payment methods', 'localtour' ) . '">';
	foreach ( array(
		'iyzico'     => array( 'iyzico', 206, 72 ),
		'visa'       => array( 'Visa', 124, 40 ),
		'mastercard' => array( 'Mastercard', 78, 61 ),
	) as $file => $logo ) {
		printf(
			'<li><img src="%s" alt="%s" width="%d" height="%d" loading="lazy"></li>',
			esc_url( get_stylesheet_directory_uri() . "/assets/img/payment/$file.webp" ),
			esc_attr( $logo[0] ),
			(int) $logo[1],
			(int) $logo[2]
		);
	}
	echo '</ul>';
}

/**
 * Logo.
 *
 * @param bool $light One light colour, for the footer.
 */
function ltist_wordmark( $light = false ) {
	printf(
		'<img class="ltist-logo" src="%s" alt="localtouristanbul" width="988" height="203"%s>',
		esc_url( get_stylesheet_directory_uri() . '/assets/img/' . ( $light ? 'logo-light.svg' : 'logo.svg' ) ),
		$light ? ' loading="lazy"' : ''
	);
}

/**
 * The tea glass of the logo as the browser icon, unless one is chosen under Settings > General.
 */
function ltist_child_icon() {
	if ( has_site_icon() ) {
		return;
	}
	$path = get_stylesheet_directory_uri() . '/assets/img/';
	echo '<link rel="icon" href="' . esc_url( $path . 'icon-48.png' ) . '" sizes="48x48">' . "\n";
	echo '<link rel="icon" href="' . esc_url( $path . 'icon.svg' ) . '" type="image/svg+xml">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . esc_url( $path . 'icon-180.png' ) . '">' . "\n";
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

/** Whether the footer of this page has the custom tour form. Cart, checkout and account pages do not. */
function ltist_has_custom_form() {
	return class_exists( 'LTIST_Requests' ) && ! ( function_exists( 'is_checkout' ) && ( is_cart() || is_checkout() || is_account_page() ) );
}

/**
 * On pages without the form, "Custom tour" in the menu opens the form on the home page.
 *
 * @param array $atts Attributes of a menu link.
 */
function ltist_custom_tour_link( $atts ) {
	if ( '#custom-tour' === ( $atts['href'] ?? '' ) && ! ltist_has_custom_form() ) {
		$atts['href'] = ( class_exists( 'LTIST_Languages' ) ? LTIST_Languages::home() : home_url( '/' ) ) . '#custom-tour';
	}
	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'ltist_custom_tour_link' );
