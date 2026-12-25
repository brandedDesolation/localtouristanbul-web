<?php
/**
 * Reviews written on this site: the button below the reviews with its form, the list in the admin and the email to the agency.
 *
 * Only guests who booked may review a tour, and a booking has to be checked before the review is published
 * (Turkish regulation on commercial advertising, article 28/B). So every review waits until the agency publishes it.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Reviews {

	const TYPE   = 'ltist_review';
	const ACTION = 'ltist_review';
	const META   = '_ltist_review';
	const TOUR   = '_ltist_tour';

	/** Reviews accepted per hour from one address. */
	const LIMIT = 5;

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ) );
		foreach ( array( 'admin_post_', 'admin_post_nopriv_', 'wp_ajax_', 'wp_ajax_nopriv_' ) as $hook ) {
			add_action( $hook . self::ACTION, array( __CLASS__, 'submit' ) );
		}
		add_action( 'add_meta_boxes_' . self::TYPE, array( __CLASS__, 'meta_box' ) );
		add_action( 'admin_menu', array( __CLASS__, 'count' ), 100 );
		add_filter( 'manage_' . self::TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_action( 'transition_post_status', array( __CLASS__, 'refresh' ), 10, 3 );
	}

	/** Not public: the email address is only for the agency. */
	public static function register(): void {
		$cap = 'edit_others_posts';
		register_post_type(
			self::TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Reviews', 'localtour' ),
					'singular_name' => __( 'Review', 'localtour' ),
					'edit_item'     => __( 'Review', 'localtour' ),
					'not_found'     => __( 'No reviews yet.', 'localtour' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => false,
				'menu_icon'    => 'dashicons-format-quote',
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

	/* ---------- On the site ---------- */

	/**
	 * Published reviews as rows like those on the product screen, newest first.
	 *
	 * @param int $tour Tour in any language, 0 for all tours.
	 */
	public static function published( int $tour = 0 ): array {
		$args = array(
			'post_type'        => self::TYPE,
			'post_status'      => 'publish',
			'numberposts'      => $tour ? -1 : 20,
			'orderby'          => 'date',
			'suppress_filters' => true,
		);
		if ( $tour ) {
			$args['meta_key']   = self::TOUR; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$args['meta_value'] = LTIST_Languages::source( $tour ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		}
		return array_map(
			static function ( WP_Post $post ): array {
				$data = (array) get_post_meta( $post->ID, self::META, true );
				return array(
					'title'  => $data['name'] ?? '',
					'text'   => $data['text'] ?? '',
					'date'   => get_the_date( 'Y-m', $post ),
					'source' => '',
				);
			},
			get_posts( $args )
		);
	}

	/** All reviews of a tour: those written here, then those entered on the product screen. */
	public static function of( WC_Product $tour ): array {
		return array_merge( self::published( $tour->get_id() ), LTIST_Tours::rows( $tour, '_ltist_reviews' ) );
	}

	/**
	 * Button that opens the form. The address with #leave-review opens it at once, to send to guests after a tour.
	 *
	 * @param int $tour Tour that is chosen already, 0 for none.
	 */
	public static function button( int $tour = 0 ): void {
		add_action( 'wp_footer', static fn() => self::dialog( $tour ) );
		printf( '<p class="ltist-leave"><a class="ltist-btn ltist-btn--secondary" href="#leave-review" aria-haspopup="dialog" data-ltist-review-open>%s</a></p>', esc_html__( 'Would you like to leave a review?', 'localtour' ) );
	}

	/** The form in a window of its own. Without JavaScript it opens through its address, see site.css. */
	private static function dialog( int $tour ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only chooses a message.
		$state  = isset( $_GET['review'] ) ? sanitize_key( $_GET['review'] ) : '';
		$errors = self::errors();
		$policy = LTIST_Legal::url( 'privacy' );
		$chosen = $tour ? LTIST_Languages::source( $tour ) : 0;
		?>
		<dialog class="ltist-review" id="leave-review" aria-labelledby="leave-review-title">
			<div class="ltist-review__top">
				<h2 id="leave-review-title"><?php esc_html_e( 'Leave a review', 'localtour' ); ?></h2>
				<a class="ltist-review__close" href="#reviews" role="button" data-ltist-review-close><svg class="ltist-icon" aria-hidden="true"><use href="#i-close"/></svg><span class="ltist-visually-hidden"><?php esc_html_e( 'Close', 'localtour' ); ?></span></a>
			</div>
			<p class="ltist-custom__done" role="status" tabindex="-1" data-ltist-review-done<?php echo 'sent' === $state ? '' : ' hidden'; ?>><?php esc_html_e( 'Thank you. We check your booking and then publish your review.', 'localtour' ); ?></p>
			<form class="ltist-custom__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-ltist-review-form data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"<?php echo 'sent' === $state ? ' hidden' : ''; ?>>
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<input type="hidden" name="ltist_nonce" value="<?php echo esc_attr( wp_create_nonce( LTIST_Requests::ACTION ) ); ?>">
				<p class="ltist-visually-hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
				<div class="ltist-field ltist-field--wide">
					<label for="rv-tour"><?php esc_html_e( 'Tour', 'localtour' ); ?></label>
					<select id="rv-tour" name="tour" required>
						<option value=""><?php esc_html_e( 'Choose your tour', 'localtour' ); ?></option>
						<?php foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' ) ) as $item ) : // phpcs:ignore WordPress.Arrays ?>
							<?php $id = LTIST_Languages::source( $item->get_id() ); ?>
							<option value="<?php echo esc_attr( $id ); ?>"<?php selected( $id, $chosen ); ?>><?php echo esc_html( $item->get_name() ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="ltist-field ltist-field--wide">
					<label for="rv-text"><?php esc_html_e( 'Your review', 'localtour' ); ?></label>
					<textarea id="rv-text" name="text" rows="1" maxlength="3000" required></textarea>
				</div>
				<div class="ltist-field ltist-field--wide">
					<label for="rv-date"><?php esc_html_e( 'Tour date', 'localtour' ); ?></label>
					<input id="rv-date" name="date" type="date" max="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" required>
				</div>
				<div class="ltist-field ltist-field--full-sm">
					<label for="rv-name"><?php esc_html_e( 'Name', 'localtour' ); ?></label>
					<input id="rv-name" name="name" type="text" maxlength="100" autocomplete="name" required>
				</div>
				<div class="ltist-field ltist-field--full-sm">
					<label for="rv-email"><?php esc_html_e( 'Email', 'localtour' ); ?></label>
					<input id="rv-email" name="email" type="email" maxlength="150" autocomplete="email" required>
				</div>
				<p class="ltist-custom__error" role="alert" data-ltist-review-error data-messages="<?php echo esc_attr( wp_json_encode( $errors ) ); ?>"<?php echo isset( $errors[ $state ] ) ? '' : ' hidden'; ?>><?php echo esc_html( $errors[ $state ] ?? '' ); ?></p>
				<div class="ltist-custom__actions">
					<button class="ltist-btn ltist-btn--primary ltist-btn--lg" type="submit"><?php esc_html_e( 'Send review', 'localtour' ); ?></button>
				</div>
				<p class="ltist-custom__privacy">
					<?php esc_html_e( 'For guests who booked with us. Your name and review appear on the site, your email address does not.', 'localtour' ); ?>
					<?php if ( $policy ) : ?>
						<a href="<?php echo esc_url( $policy ); ?>"><?php esc_html_e( 'Privacy policy', 'localtour' ); ?></a>
					<?php endif; ?>
				</p>
			</form>
		</dialog>
		<?php
	}

	private static function errors(): array {
		return array(
			'fields'  => __( 'Please fill in every field.', 'localtour' ),
			'email'   => __( 'Please check your email address.', 'localtour' ),
			'date'    => __( 'Please check the date. You can write a review once the tour has taken place.', 'localtour' ),
			'expired' => __( 'This page was open for too long. Please send your review again.', 'localtour' ),
			'limit'   => __( 'Too many reviews from this connection. Please try again later.', 'localtour' ),
			'failed'  => __( 'Your review could not be sent. Please try again or message us on WhatsApp.', 'localtour' ),
		);
	}

	/* ---------- Receiving ---------- */

	public static function submit(): void {
		$nonce = isset( $_POST['ltist_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ltist_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, LTIST_Requests::ACTION ) ) { // Same as the custom tour form, which also fetches a fresh one.
			self::answer( 'expired' );
		}
		// People do not see this field, so whoever fills it in is a bot. It gets a normal answer.
		if ( ! empty( $_POST['website'] ) ) {
			self::answer( 'sent' );
		}

		$raw  = static fn( string $key, int $length ): string => isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? mb_substr( trim( wp_unslash( $_POST[ $key ] ) ), 0, $length ) : ''; // phpcs:ignore WordPress.Security
		$tour = LTIST_Languages::source( absint( $raw( 'tour', 20 ) ) );
		$data = array(
			'text'  => sanitize_textarea_field( $raw( 'text', 3000 ) ),
			'name'  => sanitize_text_field( $raw( 'name', 100 ) ),
			'email' => sanitize_email( $raw( 'email', 150 ) ),
			'date'  => $raw( 'date', 10 ),
		);
		if ( '' === $data['text'] || '' === $data['name'] || '' === $data['date'] || '' === $raw( 'email', 150 ) || 'product' !== get_post_type( $tour ) || 'publish' !== get_post_status( $tour ) ) {
			self::answer( 'fields' );
		}
		if ( ! is_email( $raw( 'email', 150 ) ) ) {
			self::answer( 'email' );
		}
		$day = DateTime::createFromFormat( '!Y-m-d', $data['date'] );
		if ( ! $day || $day->format( 'Y-m-d' ) !== $data['date'] || $data['date'] > wp_date( 'Y-m-d' ) ) {
			self::answer( 'date' );
		}

		$address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$counter = 'ltist_rev_' . substr( wp_hash( $address ), 0, 20 );
		$count   = (int) get_transient( $counter );
		if ( $count >= self::LIMIT ) {
			self::answer( 'limit' );
		}
		set_transient( $counter, $count + 1, HOUR_IN_SECONDS );

		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'   => self::TYPE,
					'post_status' => 'pending',
					'post_title'  => $data['name'],
					'meta_input'  => array(
						self::META => $data,
						self::TOUR => $tour,
					),
				)
			)
		);
		if ( ! $id ) {
			self::answer( 'failed' );
		}
		self::mail( $id, $data, $tour );
		self::answer( 'sent' );
	}

	/** Email to the agency; "reply" writes to the guest. */
	private static function mail( int $id, array $data, int $tour ): void {
		$switched = LTIST_Languages::speak_english();
		$lines    = array(
			$data['text'],
			'',
			$data['name'] . ' · ' . $data['email'],
			html_entity_decode( get_the_title( $tour ), ENT_QUOTES, 'UTF-8' ) . ' · ' . $data['date'],
			self::booking( $data, $tour )[1],
			'',
			__( 'Check the booking, then publish the review here:', 'localtour' ),
			admin_url( 'post.php?post=' . $id . '&action=edit' ),
		);
		/* translators: %s: name of the guest. */
		wp_mail( LTIST_Company::get( 'email' ), sprintf( __( 'New review to check: %s', 'localtour' ), $data['name'] ), implode( "\n", $lines ), array( 'Reply-To: ' . $data['email'] ) );
		LTIST_Languages::restore( $switched );
	}

	/**
	 * Look for a booking of the guest among the orders of this site.
	 *
	 * @return array{0: bool, 1: string} Whether a paid order with this email address and tour exists, and a sentence for the agency.
	 */
	private static function booking( array $data, int $tour ): array {
		$orders = wc_get_orders(
			array(
				'billing_email' => $data['email'],
				'status'        => wc_get_is_paid_statuses(),
				'limit'         => 20,
			)
		);
		$later  = '';
		foreach ( $orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				if ( ! $item instanceof WC_Order_Item_Product || LTIST_Languages::source( $item->get_product_id() ) !== $tour ) {
					continue;
				}
				$day = (string) $item->get_meta( 'ltist_date' );
				if ( $day <= wp_date( 'Y-m-d' ) ) {
					/* translators: 1: order number, 2: date of the tour. */
					return array( true, sprintf( __( 'Found on this site: order %1$s for this tour on %2$s, same email address.', 'localtour' ), $order->get_order_number(), $day ) );
				}
				/* translators: 1: order number, 2: date of the tour. */
				$later = sprintf( __( 'Order %1$s on this site is for this tour, but only on %2$s. Do not publish the review before the tour.', 'localtour' ), $order->get_order_number(), $day );
			}
		}
		return array( false, $later ? $later : __( 'No booking of this tour with this email address on this site. Look for the name and the date on Viator, GetYourGuide or in your own records. Publish the review only if you find the booking.', 'localtour' ) );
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
		wp_safe_redirect( add_query_arg( 'review', $state, $back ? $back : home_url( '/' ) ) . '#leave-review' );
		exit;
	}

	/* ---------- Admin ---------- */

	/** Number of waiting reviews in the menu, as WordPress shows it for comments. */
	public static function count(): void {
		global $menu;
		$waiting = (int) ( wp_count_posts( self::TYPE )->pending ?? 0 );
		foreach ( $waiting ? (array) $menu : array() as $i => $item ) {
			if ( 'edit.php?post_type=' . self::TYPE === ( $item[2] ?? '' ) ) {
				$menu[ $i ][0] .= sprintf( ' <span class="awaiting-mod"><span class="pending-count">%d</span></span>', $waiting ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	}

	public static function meta_box(): void {
		remove_meta_box( 'slugdiv', self::TYPE, 'normal' );
		add_meta_box( 'ltist-review', __( 'Review', 'localtour' ), array( __CLASS__, 'details' ), self::TYPE, 'normal' );
	}

	/** Read only: a review is published word for word or not at all. */
	public static function details( WP_Post $post ): void {
		$data = (array) get_post_meta( $post->ID, self::META, true );
		$tour = (int) get_post_meta( $post->ID, self::TOUR, true );
		if ( empty( $data['text'] ) ) {
			return;
		}
		list( $found, $note ) = self::booking( $data, $tour );
		printf( '<blockquote style="margin:1em 0;font-size:15px;line-height:1.6">%s</blockquote>', wp_kses_post( wpautop( esc_html( $data['text'] ) ) ) );
		echo '<table class="form-table"><tbody>';
		foreach ( array(
			__( 'Name', 'localtour' )      => $data['name'],
			__( 'Email', 'localtour' )     => $data['email'],
			__( 'Tour', 'localtour' )      => html_entity_decode( get_the_title( $tour ), ENT_QUOTES, 'UTF-8' ),
			__( 'Tour date', 'localtour' ) => $data['date'],
			__( 'Received', 'localtour' )  => get_the_date( 'Y-m-d H:i', $post ),
		) as $label => $value ) {
			printf( '<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html( $label ), wp_kses_post( make_clickable( esc_html( $value ) ) ) );
		}
		echo '</tbody></table>';
		printf( '<p><strong style="color:%s">%s</strong></p>', $found ? '#00700b' : '#996800', esc_html( $note ) );
		echo '<p>' . esc_html__( 'Publish good and bad reviews alike: the law does not allow choosing. The words cannot be changed here.', 'localtour' ) . '</p>';
	}

	public static function columns( array $columns ): array {
		return array(
			'cb'         => $columns['cb'] ?? '',
			'title'      => __( 'Name', 'localtour' ),
			'ltist_text' => __( 'Review', 'localtour' ),
			'ltist_tour' => __( 'Tour', 'localtour' ),
			'date'       => __( 'Received', 'localtour' ),
		);
	}

	public static function column( string $column, int $id ): void {
		$data = (array) get_post_meta( $id, self::META, true );
		if ( 'ltist_text' === $column ) {
			echo esc_html( wp_trim_words( $data['text'] ?? '', 24 ) );
		}
		if ( 'ltist_tour' === $column ) {
			echo esc_html( html_entity_decode( get_the_title( (int) get_post_meta( $id, self::TOUR, true ) ), ENT_QUOTES, 'UTF-8' ) . ' · ' . ( $data['date'] ?? '' ) );
		}
	}

	/** A review appears or goes: the pages that show it are renewed in the cache of the host. */
	public static function refresh( string $new, string $old, WP_Post $post ): void {
		if ( self::TYPE !== $post->post_type || $new === $old || ! in_array( 'publish', array( $new, $old ), true ) ) {
			return;
		}
		foreach ( array( (int) get_post_meta( $post->ID, self::TOUR, true ), (int) get_option( 'page_on_front' ) ) as $id ) {
			foreach ( LTIST_Languages::active() ? pll_get_post_translations( $id ) : array( $id ) as $page ) {
				clean_post_cache( (int) $page );
			}
		}
	}
}
