<?php
/**
 * Custom tour requests: the form above the footer, the list in the admin and the email to the agency.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Requests {

	const TYPE   = 'ltist_request';
	const ACTION = 'ltist_request';
	const META   = '_ltist_request';
	const MAIL   = '_ltist_mailed';

	/** Requests accepted per hour from one address. */
	const LIMIT = 10;

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ) );
		foreach ( array( 'admin_post_', 'admin_post_nopriv_' ) as $hook ) {
			add_action( $hook . self::ACTION, array( __CLASS__, 'submit' ) );
		}
		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_' ) as $hook ) {
			add_action( $hook . self::ACTION, array( __CLASS__, 'submit' ) );
			add_action( $hook . 'ltist_nonce', array( __CLASS__, 'nonce' ) );
		}
		add_action( 'add_meta_boxes_' . self::TYPE, array( __CLASS__, 'meta_box' ) );
		add_filter( 'manage_' . self::TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_filter( 'display_post_states', static fn( array $states, WP_Post $post ): array => self::TYPE === $post->post_type ? array() : $states, 10, 2 );
		add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
	}

	/** Only people who may edit everyone's posts see the requests: they hold personal data. */
	public static function register(): void {
		$cap = 'edit_others_posts';
		register_post_type(
			self::TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Tour requests', 'localtour' ),
					'singular_name' => __( 'Tour request', 'localtour' ),
					'edit_item'     => __( 'Tour request', 'localtour' ),
					'not_found'     => __( 'No requests yet.', 'localtour' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => false,
				'menu_icon'    => 'dashicons-email-alt',
				'supports'     => false,
				'can_export'   => false,
				'map_meta_cap' => false,
				'capabilities' => array(
					'edit_post'          => $cap,
					'read_post'          => $cap,
					'delete_post'        => $cap,
					'edit_posts'         => $cap,
					'edit_others_posts'  => $cap,
					'delete_posts'       => $cap,
					'publish_posts'      => $cap,
					'read_private_posts' => $cap,
					'create_posts'       => 'do_not_allow',
				),
			)
		);
	}

	/** Labels of the stored values, in the order they are shown. */
	private static function labels(): array {
		return array(
			'name'     => __( 'Name', 'localtour' ),
			'email'    => __( 'Email', 'localtour' ),
			'phone'    => __( 'WhatsApp or phone', 'localtour' ),
			'date'     => __( 'Date', 'localtour' ),
			'guests'   => __( 'Guests', 'localtour' ),
			'type'     => __( 'Trip type', 'localtour' ),
			'guide'    => __( 'Guide', 'localtour' ),
			'language' => __( 'Tour language', 'localtour' ),
			'message'  => __( 'What would you like to see?', 'localtour' ),
			'page'     => __( 'Sent from', 'localtour' ),
		);
	}

	/** Choices of the selects as English value => label. The agency reads the values, the guest the labels. */
	private static function options(): array {
		$guides = array_unique( array_map( 'get_the_title', LTIST_Guides::all() ) );
		return array(
			'guests'   => array(
				'1–2'       => '1–2',
				'3–4'       => '3–4',
				'5–8'       => '5–8',
				'9 or more' => __( '9 or more', 'localtour' ),
			),
			'type'     => array(
				'Not sure yet'           => __( 'Not sure yet', 'localtour' ),
				'City tour'              => __( 'City tour', 'localtour' ),
				'Cruise shore excursion' => __( 'Cruise shore excursion', 'localtour' ),
				'Airport layover'        => __( 'Airport layover', 'localtour' ),
				'Shopping'               => __( 'Shopping', 'localtour' ),
				'Yacht'                  => __( 'Yacht', 'localtour' ),
				'Multi-day'              => __( 'Multi-day', 'localtour' ),
			),
			'guide'    => array( 'No preference' => __( 'No preference', 'localtour' ) ) + array_combine( $guides, $guides ),
			'language' => array(
				'English'    => 'English',
				'Spanish'    => 'Español',
				'German'     => 'Deutsch',
				'Portuguese' => 'Português',
				'Japanese'   => '日本語',
				'Other'      => __( 'Other', 'localtour' ),
			),
		);
	}

	/* ---------- Form ---------- */

	public static function form(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only chooses a message.
		$state  = isset( $_GET['request'] ) ? sanitize_key( $_GET['request'] ) : '';
		$errors = self::errors();
		$guide  = is_singular( LTIST_Guides::TYPE ) ? get_the_title( get_queried_object_id() ) : '';
		$labels = self::labels();
		$policy = LTIST_Legal::url( 'privacy' );
		?>
		<section class="ltist-custom" id="custom-tour" aria-labelledby="custom-title">
			<div class="ltist-container ltist-custom__grid">
				<div class="ltist-custom__intro">
					<h2 id="custom-title"><?php esc_html_e( 'Custom tour', 'localtour' ); ?></h2>
					<p><?php echo esc_html( LTIST_Company::get( 'custom' ) ); ?></p>
					<?php
					if ( function_exists( 'ltist_backup_number' ) ) {
						ltist_backup_number();
					}
					?>
					<?php if ( LTIST_Company::get( 'custom_img' ) ) : ?>
						<figure class="ltist-custom__photo"><?php echo wp_get_attachment_image( (int) LTIST_Company::get( 'custom_img' ), 'ltist-feature-sm', false, array( 'sizes' => '(min-width: 64rem) 26rem, 100vw', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Arrays ?></figure>
					<?php endif; ?>
				</div>
				<div>
					<p class="ltist-custom__done" role="status" tabindex="-1" data-ltist-done<?php echo 'sent' === $state ? '' : ' hidden'; ?>><?php esc_html_e( 'Thank you, we have your request. We will write or call you back.', 'localtour' ); ?></p>
					<form class="ltist-custom__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-ltist-custom-form data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-whatsapp="<?php echo esc_url( ltist_whatsapp_url( LTIST_Company::get( 'phone' ) ) ); ?>"<?php echo 'sent' === $state ? ' hidden' : ''; ?>>
						<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
						<input type="hidden" name="ltist_nonce" value="<?php echo esc_attr( wp_create_nonce( self::ACTION ) ); ?>">
						<input type="hidden" name="page" value="<?php echo esc_attr( is_singular() ? get_queried_object_id() : 0 ); ?>">
						<p class="ltist-visually-hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
						<div class="ltist-field ltist-field--wide">
							<label for="ct-message"><?php echo esc_html( $labels['message'] ); ?></label>
							<textarea id="ct-message" name="message" rows="1" maxlength="3000"></textarea>
						</div>
						<?php
						self::choice( 'type', $labels['type'], 'ltist-field--wide' );
						self::choice( 'guests', $labels['guests'], 'ltist-field--full-sm' );
						self::input( 'date', $labels['date'], 'date', 'off', 'ltist-field--full-sm', 'min="' . esc_attr( wp_date( 'Y-m-d' ) ) . '"' );
						self::select( 'guide', $labels['guide'], $guide, 'ltist-field--full-sm' );
						self::select( 'language', $labels['language'], self::language(), 'ltist-field--full-sm' );
						self::input( 'name', $labels['name'], 'text', 'name', 'ltist-field--wide ltist-field--third', 'required maxlength="100"' );
						self::input( 'email', $labels['email'], 'email', 'email', 'ltist-field--full-sm ltist-field--third', 'maxlength="150"' );
						self::input( 'phone', $labels['phone'], 'tel', 'tel', 'ltist-field--full-sm ltist-field--third', 'maxlength="40"' );
						?>
						<p class="ltist-custom__error" role="alert" data-ltist-custom-error data-messages="<?php echo esc_attr( wp_json_encode( $errors ) ); ?>"<?php echo isset( $errors[ $state ] ) ? '' : ' hidden'; ?>><?php echo esc_html( $errors[ $state ] ?? '' ); ?></p>
						<div class="ltist-custom__actions">
							<button class="ltist-btn ltist-btn--primary ltist-btn--lg" type="submit"><?php esc_html_e( 'Send request', 'localtour' ); ?></button>
							<button class="ltist-btn ltist-btn--secondary ltist-btn--lg" type="button" data-ltist-send-whatsapp hidden><svg class="ltist-brand-icon" aria-hidden="true" focusable="false"><use href="#i-whatsapp"/></svg><?php esc_html_e( 'Send on WhatsApp', 'localtour' ); ?></button>
						</div>
						<p class="ltist-custom__privacy">
							<?php esc_html_e( 'We use your details only to answer your request.', 'localtour' ); ?>
							<?php if ( $policy ) : ?>
								<a href="<?php echo esc_url( $policy ); ?>"><?php esc_html_e( 'Privacy policy', 'localtour' ); ?></a>
							<?php endif; ?>
						</p>
					</form>
				</div>
			</div>
		</section>
		<?php
	}

	private static function input( string $name, string $label, string $type, string $autocomplete, string $css, string $attr ): void {
		printf(
			'<div class="ltist-field %1$s"><label for="ct-%2$s">%3$s</label><input id="ct-%2$s" name="%2$s" type="%4$s" autocomplete="%5$s" %6$s></div>',
			esc_attr( $css ),
			esc_attr( $name ),
			esc_html( $label ),
			esc_attr( $type ),
			esc_attr( $autocomplete ),
			$attr // phpcs:ignore WordPress.Security.EscapeOutput -- fixed attributes from form().
		);
	}

	/** Choices to tap instead of a list to open. The first one is chosen. */
	private static function choice( string $name, string $label, string $css ): void {
		printf( '<fieldset class="ltist-field %s ltist-choice"><legend>%s</legend><div class="ltist-choice__list">', esc_attr( $css ), esc_html( $label ) );
		foreach ( self::options()[ $name ] as $value => $text ) {
			printf( '<label><input type="radio" name="%s" value="%s"%s><span>%s</span></label>', esc_attr( $name ), esc_attr( $value ), checked( $value, array_key_first( self::options()[ $name ] ), false ), esc_html( $text ) );
		}
		echo '</div></fieldset>';
	}

	private static function select( string $name, string $label, string $selected = '', string $css = '' ): void {
		printf( '<div class="ltist-field %1$s"><label for="ct-%2$s">%3$s</label><select id="ct-%2$s" name="%2$s">', esc_attr( $css ), esc_attr( $name ), esc_html( $label ) );
		foreach ( self::options()[ $name ] as $value => $text ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $value, $selected, false ), esc_html( $text ) );
		}
		echo '</select></div>';
	}

	/** Language of the page, as a value of the language select. */
	private static function language(): string {
		$names = array(
			'es' => 'Spanish',
			'de' => 'German',
			'pt' => 'Portuguese',
			'ja' => 'Japanese',
		);
		return $names[ substr( determine_locale(), 0, 2 ) ] ?? 'English';
	}

	private static function errors(): array {
		return array(
			'contact' => __( 'Please add your name and an email or phone number.', 'localtour' ),
			'email'   => __( 'Please check your email address.', 'localtour' ),
			'expired' => __( 'This page was open for too long. Please send your request again.', 'localtour' ),
			'limit'   => __( 'Too many requests. Please try again later or message us on WhatsApp.', 'localtour' ),
			'failed'  => __( 'Your request could not be sent. Please try again or message us on WhatsApp.', 'localtour' ),
		);
	}

	/* ---------- Receiving ---------- */

	/** Fresh nonce, because the one in the page can be old when the page comes from a cache. */
	public static function nonce(): void {
		nocache_headers();
		wp_send_json_success( wp_create_nonce( self::ACTION ) );
	}

	public static function submit(): void {
		$nonce = isset( $_POST['ltist_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ltist_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::ACTION ) ) {
			self::answer( 'expired' );
		}
		// People do not see this field, so whoever fills it in is a bot. It gets a normal answer.
		if ( ! empty( $_POST['website'] ) ) {
			self::answer( 'sent' );
		}

		$raw = static fn( string $key ): string => isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security
		$cut = static fn( string $text, int $length ): string => mb_substr( trim( $text ), 0, $length );

		$email = $cut( $raw( 'email' ), 150 );
		$data  = array(
			'name'    => $cut( sanitize_text_field( $raw( 'name' ) ), 100 ),
			'email'   => sanitize_email( $email ),
			'phone'   => $cut( sanitize_text_field( $raw( 'phone' ) ), 40 ),
			'date'    => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw( 'date' ) ) ? $raw( 'date' ) : '',
			'message' => $cut( sanitize_textarea_field( $raw( 'message' ) ), 3000 ),
			'page'    => absint( $raw( 'page' ) ),
		);
		foreach ( self::options() as $key => $options ) {
			$value        = sanitize_text_field( $raw( $key ) );
			$data[ $key ] = isset( $options[ $value ] ) ? $value : '';
		}
		if ( '' !== $email && ! is_email( $email ) ) {
			self::answer( 'email' );
		}
		if ( '' === $data['name'] || ( '' === $data['email'] && '' === $data['phone'] ) ) {
			self::answer( 'contact' );
		}

		$address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$counter = 'ltist_req_' . substr( wp_hash( $address ), 0, 20 );
		$count   = (int) get_transient( $counter );
		if ( $count >= self::LIMIT ) {
			self::answer( 'limit' );
		}
		set_transient( $counter, $count + 1, HOUR_IN_SECONDS );

		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'   => self::TYPE,
					'post_status' => 'private',
					'post_title'  => $data['name'],
					'meta_input'  => array( self::META => $data ),
				)
			)
		);
		if ( ! $id ) {
			self::answer( 'failed' );
		}
		update_post_meta( $id, self::MAIL, self::mail( $data ) ? 'yes' : 'no' );
		self::answer( 'sent' );
	}

	/** Email to the agency; "reply" writes to the guest. */
	private static function mail( array $data ): bool {
		$switched = LTIST_Languages::speak_english();
		$lines    = array();
		foreach ( self::readable( $data ) as $label => $value ) {
			$lines[] = "$label: $value";
		}
		$headers = $data['email'] ? array( 'Reply-To: ' . $data['email'] ) : array();
		/* translators: %s: name of the guest. */
		$sent = wp_mail( LTIST_Company::get( 'email' ), sprintf( __( 'Custom tour request: %s', 'localtour' ), $data['name'] ), implode( "\n", $lines ), $headers );
		LTIST_Languages::restore( $switched );
		return $sent;
	}

	/** Filled values as label => text. */
	private static function readable( array $data ): array {
		$out = array();
		foreach ( self::labels() as $key => $label ) {
			$value = $data[ $key ] ?? '';
			if ( 'page' === $key ) {
				$value = $value ? html_entity_decode( get_the_title( $value ), ENT_QUOTES, 'UTF-8' ) . ' ' . get_permalink( $value ) : '';
			}
			if ( '' !== $value ) {
				$out[ $label ] = $value;
			}
		}
		return $out;
	}

	/**
	 * End the request: JSON for the script, a redirect back to the form without it.
	 *
	 * @param string $state "sent" or a key of errors().
	 * @return never
	 */
	private static function answer( string $state ): void {
		if ( wp_doing_ajax() ) {
			wp_send_json( array( 'state' => $state ) );
		}
		$back = wp_get_referer();
		wp_safe_redirect( add_query_arg( 'request', $state, $back ? $back : home_url( '/' ) ) . '#custom-tour' );
		exit;
	}

	/* ---------- Admin ---------- */

	public static function meta_box(): void {
		remove_meta_box( 'submitdiv', self::TYPE, 'side' );
		remove_meta_box( 'slugdiv', self::TYPE, 'normal' );
		add_meta_box( 'ltist-request', __( 'Request', 'localtour' ), array( __CLASS__, 'details' ), self::TYPE, 'normal' );
	}

	public static function details( WP_Post $post ): void {
		$data = (array) get_post_meta( $post->ID, self::META, true );
		echo '<table class="form-table"><tbody>';
		foreach ( self::readable( $data ) as $label => $value ) {
			printf( '<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html( $label ), wp_kses_post( make_clickable( nl2br( esc_html( $value ) ) ) ) );
		}
		printf( '<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html__( 'Received', 'localtour' ), esc_html( get_the_date( 'Y-m-d H:i', $post ) ) );
		echo '</tbody></table>';
		self::mail_note( $post->ID );
	}

	private static function mail_note( int $id ): void {
		if ( 'no' === get_post_meta( $id, self::MAIL, true ) ) {
			echo '<strong style="color:#b32d2e">' . esc_html__( 'The email about this request was not sent.', 'localtour' ) . '</strong>';
		}
	}

	public static function columns( array $columns ): array {
		return array(
			'cb'            => $columns['cb'] ?? '',
			'title'         => __( 'Name', 'localtour' ),
			'ltist_contact' => __( 'Contact', 'localtour' ),
			'ltist_tour'    => __( 'Request', 'localtour' ),
			'date'          => __( 'Received', 'localtour' ),
		);
	}

	public static function column( string $column, int $id ): void {
		$data = (array) get_post_meta( $id, self::META, true );
		if ( 'ltist_contact' === $column ) {
			echo wp_kses_post( make_clickable( esc_html( $data['email'] ?? '' ) ) ) . '<br>' . esc_html( $data['phone'] ?? '' );
		}
		if ( 'ltist_tour' === $column ) {
			echo esc_html( implode( ' · ', array_filter( array( $data['date'] ?? '', $data['guests'] ?? '', $data['type'] ?? '' ) ) ) ) . '<br>';
			self::mail_note( $id );
		}
	}
}
