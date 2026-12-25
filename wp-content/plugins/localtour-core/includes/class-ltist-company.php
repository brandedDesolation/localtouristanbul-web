<?php
/**
 * Company details: one settings page that feeds the footer, contact links and schema.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Company {

	const OPTION = 'ltist_company';

	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'wp_head', array( __CLASS__, 'schema' ) );
		add_shortcode( 'ltist_company', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Fields as key => array( label, type, default ).
	 * Defaults come from the operating licence and tax certificate; 34218 is the public postcode of Göztepe Mah.
	 */
	public static function fields(): array {
		$test = LTIST_Staging::on() ? array( 'test_password' => array( __( 'Password for visitors of this test site', 'localtour' ), 'text', '' ) ) : array();
		return $test + array(
			'brand'        => array( __( 'Brand name', 'localtour' ), 'text', 'Local Tour Istanbul' ),
			'phone'        => array( __( 'Phone and WhatsApp', 'localtour' ), 'text', '+90 532 325 15 57' ),
			'phone2'       => array( __( 'Second phone and WhatsApp', 'localtour' ), 'text', '+90 534 556 28 07' ),
			'email'        => array( __( 'Email', 'localtour' ), 'email', 'info@localtouristanbul.com' ),
			'instagram'    => array( 'Instagram', 'url', 'https://instagram.com/ramsesezar/' ),
			'facebook'     => array( 'Facebook', 'url', 'https://facebook.com/profile.php?id=61577687071787' ),
			'youtube'      => array( 'YouTube', 'url', 'https://youtube.com/@localtouristanbul' ),
			'legal_name'   => array( __( 'Company name', 'localtour' ), 'text', 'Enes Tur Turizm ve Seyahat Acentası Ltd. Şti.' ),
			'agency_name'  => array( __( 'Licensed agency name', 'localtour' ), 'text', 'B.A.L. TUR Turizm Seyahat Acentası' ),
			'licence_no'   => array( __( 'TÜRSAB licence no. (A Group)', 'localtour' ), 'text', '1384' ),
			'street'       => array( __( 'Street', 'localtour' ), 'text', 'Göztepe Mah. Karanfil Cad. No: 51-53/A' ),
			'postcode'     => array( __( 'Postcode', 'localtour' ), 'text', '34218' ),
			'district'     => array( __( 'District', 'localtour' ), 'text', 'Bağcılar' ),
			'city'         => array( __( 'City', 'localtour' ), 'text', 'İstanbul' ),
			'tax_office'   => array( __( 'Tax office', 'localtour' ), 'text', 'Güneşli V.D.' ),
			'tax_no'       => array( __( 'Tax no.', 'localtour' ), 'text', '1270039521' ),
			'mersis'       => array( __( 'MERSİS no.', 'localtour' ), 'text', '0127003952100011' ),
			'kep'          => array( __( 'KEP address (registered email); shown once it is filled in', 'localtour' ), 'text', '' ),
			'custom'       => array( __( 'Custom tour form: text beside the form', 'localtour' ), 'textarea', 'Tell us your dates, your group and what you would like to see. We plan a private tour around it, and you can ask for a specific guide.' ),
			'custom_img'   => array( __( 'Custom tour form: photo beside the form', 'localtour' ), 'image', '' ),
			'lead'         => array( __( 'Online booking: earliest day, counted from today (1 = tomorrow)', 'localtour' ), 'text', '1' ),
			'deposit'      => array( __( 'Online booking: deposit in percent; guests pay the rest at the start of the tour (100 = full price online)', 'localtour' ), 'text', '25' ),
			'cancel_days'  => array( __( 'Cancellation: days before the tour until which the deposit is refunded', 'localtour' ), 'text', '7' ),
			'cancel'       => array( __( 'Tour pages: cancellation, one rule per line', 'localtour' ), 'textarea', "{cancel_days} days or more before the tour: full refund of the deposit\nLess than {cancel_days} days before the tour: the deposit is not refunded" ),
			'cancel_short' => array( __( 'Tour pages: cancellation in a few words, in the price box', 'localtour' ), 'text', 'Free cancellation up to {cancel_days} days before the tour' ),
			'cancel_note'  => array( __( 'Tour pages: text under the cancellation rules', 'localtour' ), 'textarea', 'Changes to your booking are possible up to 72 hours before the tour, subject to availability. If we have to cancel for weather or safety, you choose a full refund or another date.' ),
			'vehicle'      => array( __( 'Tour pages: text about our van', 'localtour' ), 'textarea', 'A Mercedes van with leather seats and a dedicated driver, for your group only.' ),
			'vehicle_img'  => array( __( 'Tour pages: photo of our van', 'localtour' ), 'image', '' ),
		);
	}

	/** A field as visitors see it: in their language, with the numbers filled in. */
	public static function get( string $key ): string {
		return self::fill( LTIST_Languages::setting( $key, self::raw( $key ) ) );
	}

	/** Put the current numbers into a text: {deposit} in percent, {cancel_days}. Works in the settings and in our Elementor widgets. */
	public static function fill( string $text ): string {
		return str_contains( $text, '{' ) ? strtr(
			$text,
			array(
				'{deposit}'     => (string) absint( self::raw( 'deposit' ) ),
				'{cancel_days}' => (string) absint( self::raw( 'cancel_days' ) ),
			)
		) : $text;
	}

	/** A field as it is saved, including one saved empty on purpose; the default only when it was never saved. */
	public static function raw( string $key ): string {
		$fields = self::fields();
		if ( ! isset( $fields[ $key ] ) ) {
			return '';
		}
		$saved = get_option( self::OPTION, array() );
		return is_array( $saved ) && isset( $saved[ $key ] ) ? (string) $saved[ $key ] : $fields[ $key ][2];
	}

	/**
	 * [ltist_company] prints the company table, [ltist_company field="email"] one value.
	 *
	 * @param mixed $atts Shortcode attributes.
	 */
	public static function shortcode( $atts ): string {
		$field = shortcode_atts( array( 'field' => '' ), $atts )['field'];
		if ( $field ) {
			return esc_html( 'address' === $field ? self::address() : self::get( $field ) );
		}
		return self::table();
	}

	/** Company details as a list. Empty ones are left out. */
	public static function table(): string {
		$join = static fn( string $between, string ...$keys ): string => implode( $between, array_filter( array_map( array( __CLASS__, 'get' ), $keys ) ) );
		$rows = array(
			__( 'Company', 'localtour' )            => self::get( 'legal_name' ),
			__( 'Licensed agency', 'localtour' )    => self::get( 'agency_name' ),
			/* translators: %s: licence number. */
			__( 'Licence', 'localtour' )            => sprintf( __( 'TÜRSAB A Group licence %s', 'localtour' ), self::get( 'licence_no' ) ),
			__( 'Address', 'localtour' )            => self::address(),
			__( 'Tax office and no.', 'localtour' ) => $join( ', ', 'tax_office', 'tax_no' ),
			__( 'MERSİS no.', 'localtour' )         => self::get( 'mersis' ),
			__( 'Phone and WhatsApp', 'localtour' ) => $join( ', ', 'phone', 'phone2' ),
			__( 'Email', 'localtour' )              => self::get( 'email' ),
			__( 'KEP address', 'localtour' )        => self::get( 'kep' ),
		);
		$html = '<dl class="ltist-company">';
		foreach ( array_filter( $rows ) as $label => $value ) {
			$html .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
		}
		return $html . '</dl>';
	}

	/** Full address on one line. */
	public static function address(): string {
		$parts = array(
			self::get( 'street' ),
			trim( self::get( 'postcode' ) . ' ' . self::get( 'district' ) ),
			self::get( 'city' ),
			__( 'Türkiye', 'localtour' ),
		);
		return implode( ', ', array_filter( $parts ) );
	}

	public static function register(): void {
		register_setting(
			'ltist_company',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
		add_settings_section( 'ltist_company', '', '__return_null', 'ltist-company' );
		foreach ( self::fields() as $key => $field ) {
			add_settings_field(
				'ltist-' . $key,
				$field[0],
				array( __CLASS__, 'field' ),
				'ltist-company',
				'ltist_company',
				array(
					'key'       => $key,
					'type'      => $field[1],
					'label_for' => 'ltist-' . $key,
				)
			);
		}
	}

	/**
	 * Clean the submitted values.
	 *
	 * @param mixed $input Raw option value.
	 */
	public static function sanitize( $input ): array {
		$clean = array();
		foreach ( self::fields() as $key => $field ) {
			if ( ! is_array( $input ) || ! isset( $input[ $key ] ) || ! is_string( $input[ $key ] ) ) {
				continue;
			}
			switch ( $field[1] ) {
				case 'email':
					$clean[ $key ] = sanitize_email( $input[ $key ] );
					break;
				case 'url':
					$clean[ $key ] = esc_url_raw( $input[ $key ] );
					break;
				case 'textarea':
					$clean[ $key ] = sanitize_textarea_field( $input[ $key ] );
					break;
				case 'image':
					$clean[ $key ] = (string) absint( $input[ $key ] );
					break;
				default:
					$clean[ $key ] = sanitize_text_field( $input[ $key ] );
			}
		}
		return $clean;
	}

	/**
	 * Print one input.
	 *
	 * @param array $args Key, type and label_for from add_settings_field().
	 */
	public static function field( array $args ): void {
		$name  = self::OPTION . '[' . $args['key'] . ']';
		$value = self::raw( $args['key'] );
		if ( 'textarea' === $args['type'] ) {
			printf( '<textarea class="large-text" rows="4" id="%1$s" name="%2$s">%3$s</textarea>', esc_attr( $args['label_for'] ), esc_attr( $name ), esc_textarea( $value ) );
			return;
		}
		if ( 'image' === $args['type'] ) {
			printf(
				'<div data-ltist-row><input type="hidden" name="%1$s" value="%2$s" data-ltist-photo><span data-ltist-preview>%3$s</span> <button type="button" class="button" id="%4$s" data-ltist-pick>%5$s</button></div>',
				esc_attr( $name ),
				esc_attr( $value ),
				wp_get_attachment_image( (int) $value, 'ltist-thumb' ),
				esc_attr( $args['label_for'] ),
				esc_html__( 'Choose photo', 'localtour' )
			);
			return;
		}
		printf(
			'<input class="regular-text" type="%1$s" id="%2$s" name="%3$s" value="%4$s">',
			esc_attr( $args['type'] ),
			esc_attr( $args['label_for'] ),
			esc_attr( $name ),
			esc_attr( $value )
		);
	}

	public static function menu(): void {
		add_options_page( __( 'Company details', 'localtour' ), 'Local Tour', 'manage_options', 'ltist-company', array( __CLASS__, 'page' ) );
	}

	public static function page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Company details', 'localtour' ); ?></h1>
			<p><?php esc_html_e( 'Shown in the menu, the footer, the contact links and the tour pages. WhatsApp buttons open the first number. {deposit} and {cancel_days} in a text show the current numbers.', 'localtour' ); ?></p>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'ltist_company' );
				do_settings_sections( 'ltist-company' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/** TravelAgency schema on the front page. No ratings: there is no review data. */
	public static function schema(): void {
		if ( ! is_front_page() ) {
			return;
		}
		$phones = array_values( array_filter( array( self::get( 'phone' ), self::get( 'phone2' ) ) ) );
		$data   = array(
			'@context'     => 'https://schema.org',
			'@type'        => 'TravelAgency',
			'name'         => self::get( 'brand' ),
			'legalName'    => self::get( 'legal_name' ),
			'url'          => home_url( '/' ),
			'logo'         => get_stylesheet_directory_uri() . '/assets/img/logo.png',
			'telephone'    => $phones[0] ?? '',
			'email'        => self::get( 'email' ),
			'contactPoint' => array_map(
				static fn( string $phone ): array => array(
					'@type'       => 'ContactPoint',
					'contactType' => 'customer service',
					'telephone'   => $phone,
				),
				$phones
			),
			'address'      => array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => self::get( 'street' ),
				'postalCode'      => self::get( 'postcode' ),
				'addressLocality' => self::get( 'district' ),
				'addressRegion'   => self::get( 'city' ),
				'addressCountry'  => 'TR',
			),
			'sameAs'       => array_values( array_filter( array( self::get( 'instagram' ), self::get( 'facebook' ), self::get( 'youtube' ) ) ) ),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( array_filter( $data ), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}
}
