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
	}

	/**
	 * Fields as key => array( label, type, default ).
	 * Defaults come from the operating licence and tax certificate; 34218 is the public postcode of Göztepe Mah.
	 */
	public static function fields(): array {
		return array(
			'brand'       => array( __( 'Brand name', 'localtour' ), 'text', 'Local Tour Istanbul' ),
			'phone'       => array( __( 'Phone and WhatsApp', 'localtour' ), 'text', '+90 536 450 30 19' ),
			'phone2'      => array( __( 'Second phone and WhatsApp', 'localtour' ), 'text', '+90 532 325 15 57' ),
			'email'       => array( __( 'Email', 'localtour' ), 'email', 'info@localtouristanbul.com' ),
			'instagram'   => array( 'Instagram', 'url', 'https://instagram.com/ramsesezar/' ),
			'facebook'    => array( 'Facebook', 'url', 'https://facebook.com/profile.php?id=61577687071787' ),
			'youtube'     => array( 'YouTube', 'url', 'https://youtube.com/@localtouristanbul' ),
			'legal_name'  => array( __( 'Company name', 'localtour' ), 'text', 'Enes Tur Turizm ve Seyahat Acentası Ltd. Şti.' ),
			'agency_name' => array( __( 'Licensed agency name', 'localtour' ), 'text', 'B.A.L. TUR Turizm Seyahat Acentası' ),
			'licence_no'  => array( __( 'TÜRSAB licence no. (A Group)', 'localtour' ), 'text', '1384' ),
			'street'      => array( __( 'Street', 'localtour' ), 'text', 'Göztepe Mah. Karanfil Cad. No: 51-53/A' ),
			'postcode'    => array( __( 'Postcode', 'localtour' ), 'text', '34218' ),
			'district'    => array( __( 'District', 'localtour' ), 'text', 'Bağcılar' ),
			'city'        => array( __( 'City', 'localtour' ), 'text', 'İstanbul' ),
			'tax_office'  => array( __( 'Tax office', 'localtour' ), 'text', 'Güneşli V.D.' ),
			'tax_no'      => array( __( 'Tax no.', 'localtour' ), 'text', '1270039521' ),
			'mersis'      => array( __( 'MERSİS no.', 'localtour' ), 'text', '0127003952100011' ),
		);
	}

	/** A saved field, including one saved empty on purpose; the default only when it was never saved. */
	public static function get( string $key ): string {
		$fields = self::fields();
		if ( ! isset( $fields[ $key ] ) ) {
			return '';
		}
		$saved = get_option( self::OPTION, array() );
		return is_array( $saved ) && isset( $saved[ $key ] ) ? (string) $saved[ $key ] : $fields[ $key ][2];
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
		printf(
			'<input class="regular-text" type="%1$s" id="%2$s" name="%3$s" value="%4$s">',
			esc_attr( $args['type'] ),
			esc_attr( $args['label_for'] ),
			esc_attr( self::OPTION . '[' . $args['key'] . ']' ),
			esc_attr( self::get( $args['key'] ) )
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
			<p><?php esc_html_e( 'Shown in the menu, the footer and the contact links. WhatsApp buttons open the first number.', 'localtour' ); ?></p>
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
