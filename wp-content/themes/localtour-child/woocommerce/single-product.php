<?php
/**
 * Tour page. Overrides the WooCommerce template; the content is edited on the product screen.
 *
 * @package LocalTourChild
 * @version 1.6.4
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$ltist_tour = wc_get_product( get_the_ID() );
if ( ! $ltist_tour || ! class_exists( 'LTIST_Tours' ) ) {
	echo '<main id="content" class="site-main">';
	the_content();
	echo '</main>';
	get_footer();
	return;
}

$ltist_name     = $ltist_tour->get_name();
$ltist_url      = $ltist_tour->get_permalink();
$ltist_phone    = ltist_company( 'phone' );
$ltist_email    = ltist_company( 'email' );
$ltist_duration = LTIST_Tours::duration( $ltist_tour );
$ltist_group    = LTIST_Tours::group( $ltist_tour );
$ltist_spoken   = 'no' === $ltist_tour->get_meta( '_ltist_guide' ) ? '' : LTIST_Guides::languages();
$ltist_only     = $ltist_spoken ? (string) $ltist_tour->get_meta( '_ltist_spoken' ) : '';
$ltist_vehicle  = 'yes' === $ltist_tour->get_meta( '_ltist_vehicle' );
$ltist_stops    = LTIST_Tours::rows( $ltist_tour, '_ltist_stops' );
$ltist_faq      = LTIST_Tours::rows( $ltist_tour, '_ltist_faq' );
$ltist_reviews  = LTIST_Reviews::of( $ltist_tour );
$ltist_included = LTIST_Tours::lines( $ltist_tour, '_ltist_included' );
$ltist_excluded = LTIST_Tours::lines( $ltist_tour, '_ltist_excluded' );
$ltist_meeting  = LTIST_Tours::lines( $ltist_tour, '_ltist_meeting' );
$ltist_bring    = LTIST_Tours::lines( $ltist_tour, '_ltist_bring' );
$ltist_know     = LTIST_Tours::lines( $ltist_tour, '_ltist_know' );
$ltist_cancel   = LTIST_Tours::split( ltist_company( 'cancel' ) );
$ltist_photos   = array_values( array_filter( array_merge( array( $ltist_tour->get_image_id() ), $ltist_tour->get_gallery_image_ids() ) ) );
$ltist_terms    = wc_get_product_terms( $ltist_tour->get_id(), 'product_cat', array( 'orderby' => 'menu_order' ) );
$ltist_related  = LTIST_Tours::related( $ltist_tour );
$ltist_policy   = LTIST_Legal::url( 'cancellation' );
/* translators: %s: tour name. */
$ltist_message = sprintf( __( '%s: date and group size', 'localtour' ), $ltist_name );
$ltist_open    = LTIST_Booking::open( $ltist_tour );
$ltist_ask     = add_query_arg( 'text', rawurlencode( $ltist_message ), ltist_whatsapp_url( $ltist_phone ) );

$ltist_crumbs = array(
	array( __( 'Home', 'localtour' ), LTIST_Languages::home() ),
	array( __( 'Tours', 'localtour' ), LTIST_Tours::list_url() ),
);
if ( $ltist_terms ) {
	$ltist_crumbs[] = array( $ltist_terms[0]->name, LTIST_Tours::list_url( $ltist_terms[0]->slug ) );
}

$ltist_sections = array_filter(
	array(
		'overview'     => $ltist_tour->get_description() ? __( 'Overview', 'localtour' ) : '',
		'itinerary'    => $ltist_stops ? __( 'Itinerary', 'localtour' ) : '',
		'video'        => LTIST_Video::id( (string) $ltist_tour->get_meta( '_ltist_video' ) ) ? __( 'Video', 'localtour' ) : '',
		'reviews'      => $ltist_reviews ? __( 'Reviews', 'localtour' ) : '',
		'included'     => $ltist_included || $ltist_excluded ? __( 'What’s included', 'localtour' ) : '',
		'pickup'       => $ltist_meeting ? __( 'Meeting and pickup', 'localtour' ) : '',
		'bring'        => $ltist_bring ? __( 'What to bring', 'localtour' ) : '',
		'know'         => $ltist_know ? __( 'Good to know', 'localtour' ) : '',
		'cancellation' => $ltist_cancel ? __( 'Cancellation policy', 'localtour' ) : '',
		'tour-faq'     => $ltist_faq ? __( 'FAQ', 'localtour' ) : '',
	)
);

// Short labels keep the section menu on one line. "What to bring" sits right above "Good to know".
$ltist_nav = array_replace(
	array_diff_key( $ltist_sections, $ltist_know ? array( 'bring' => '' ) : array() ),
	array_intersect_key(
		array(
			'included'     => __( 'Included', 'localtour' ),
			'pickup'       => __( 'Pickup', 'localtour' ),
			'cancellation' => __( 'Cancellation', 'localtour' ),
		),
		$ltist_sections
	)
);

WC()->structured_data->generate_product_data( $ltist_tour );
?>
<main id="content">
	<div class="ltist-print-only ltist-print-head">
		<p class="ltist-wordmark"><?php ltist_wordmark(); ?></p>
		<p><?php echo esc_html( implode( ' · ', array_filter( array( $ltist_phone, $ltist_email, wp_parse_url( home_url(), PHP_URL_HOST ) ) ) ) ); ?></p>
	</div>
	<div class="ltist-container">
		<nav class="ltist-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'localtour' ); ?>">
			<ol>
				<?php foreach ( $ltist_crumbs as $ltist_crumb ) : ?>
					<li><a href="<?php echo esc_url( $ltist_crumb[1] ); ?>"><?php echo esc_html( $ltist_crumb[0] ); ?></a></li>
				<?php endforeach; ?>
			</ol>
		</nav>

		<ul class="ltist-gallery" tabindex="0" data-count="<?php echo esc_attr( min( 5, count( $ltist_photos ) ) ); ?>" aria-label="<?php esc_attr_e( 'Tour photos', 'localtour' ); ?>">
			<?php foreach ( array_slice( $ltist_photos, 0, 5 ) as $ltist_i => $ltist_photo ) : ?>
				<li>
					<?php
					echo wp_get_attachment_image(
						$ltist_photo,
						$ltist_i ? 'ltist-feature-sm' : 'ltist-feature',
						false,
						$ltist_i
							? array(
								'sizes'   => '(min-width: 72rem) 18rem, (min-width: 48rem) 25vw, 88vw',
								'loading' => 'lazy',
							)
							: array(
								'sizes'         => '(min-width: 72rem) 46rem, (min-width: 48rem) 65vw, 88vw', // Wider than its box, because the box is taller than the photo and cuts it.
								'loading'       => 'eager',
								'fetchpriority' => 'high',
							)
					);
					?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( count( $ltist_photos ) > 1 ) : ?>
			<?php /* translators: %d: number of photos. */ ?>
			<p class="ltist-gallery__count"><?php echo esc_html( sprintf( __( '%d photos, swipe to see more', 'localtour' ), min( 5, count( $ltist_photos ) ) ) ); ?></p>
		<?php endif; ?>

		<div class="ltist-tour">
			<header class="ltist-tour__head">
				<h1><?php echo wp_kses( ltist_tour_title( $ltist_name ), array( 'em' => array() ) ); ?></h1>
				<p class="ltist-meta">
					<?php if ( $ltist_duration ) : ?>
						<span><?php ltist_icon( 'i-clock' ); ?><?php echo esc_html( $ltist_duration ); ?></span>
					<?php endif; ?>
					<?php if ( $ltist_group ) : ?>
						<span><?php ltist_icon( 'i-users' ); ?><?php echo esc_html( $ltist_group ); ?></span>
					<?php endif; ?>
					<?php if ( $ltist_spoken ) : ?>
						<?php /* translators: %s: languages, e.g. English, Spanish. */ ?>
						<span><?php ltist_icon( 'i-lang' ); ?><?php echo esc_html( $ltist_only ? $ltist_only : sprintf( __( '%s; other languages on request', 'localtour' ), $ltist_spoken ) ); ?></span>
					<?php endif; ?>
					<?php if ( $ltist_tour->get_meta( '_ltist_pickup' ) ) : ?>
						<span><?php ltist_icon( 'i-pin' ); ?><?php echo esc_html( $ltist_tour->get_meta( '_ltist_pickup' ) ); ?></span>
					<?php endif; ?>
				</p>
				<div class="ltist-tour__price-inline"><?php LTIST_Tours::price_line( $ltist_tour ); ?><?php LTIST_Tours::tier_list( $ltist_tour ); ?></div>
				<p class="ltist-tour__pdf"><button class="ltist-link-arrow" type="button" data-ltist-print><?php ltist_icon( 'i-download' ); ?><?php esc_html_e( 'Save tour details as PDF', 'localtour' ); ?></button></p>
			</header>

			<div class="ltist-tour__body">
				<ul class="ltist-tour__nav" aria-label="<?php esc_attr_e( 'On this page', 'localtour' ); ?>">
					<?php foreach ( $ltist_nav as $ltist_id => $ltist_label ) : ?>
						<li><a href="#<?php echo esc_attr( $ltist_id ); ?>"><?php echo esc_html( $ltist_label ); ?></a></li>
					<?php endforeach; ?>
				</ul>

				<?php if ( isset( $ltist_sections['overview'] ) ) : ?>
					<section id="overview" aria-labelledby="overview-title">
						<h2 id="overview-title"><?php echo esc_html( $ltist_sections['overview'] ); ?></h2>
						<div class="ltist-prose"><?php the_content(); ?></div>
					</section>
				<?php endif; ?>

				<section id="availability" aria-labelledby="availability-title">
					<div class="ltist-availability">
						<?php if ( $ltist_open ) : ?>
							<h2 id="availability-title"><?php esc_html_e( 'Book this tour', 'localtour' ); ?></h2>
							<?php
							wc_print_notices();
							LTIST_Booking::form( $ltist_tour );
							?>
						<?php else : ?>
							<h2 id="availability-title"><?php esc_html_e( 'Check availability', 'localtour' ); ?></h2>
							<p><?php esc_html_e( 'Send us your date and group size and we check availability for you.', 'localtour' ); ?></p>
							<div class="ltist-availability__actions">
								<a class="ltist-btn ltist-btn--primary" data-ltist-ask href="<?php echo esc_url( $ltist_ask ); ?>"><?php ltist_icon( 'i-whatsapp', 'ltist-brand-icon' ); ?><?php esc_html_e( 'Ask on WhatsApp', 'localtour' ); ?></a>
								<a class="ltist-btn ltist-btn--secondary" data-ltist-ask href="<?php echo esc_url( 'mailto:' . $ltist_email . '?subject=' . rawurlencode( $ltist_message ) ); ?>"><?php esc_html_e( 'Email us', 'localtour' ); ?></a>
							</div>
							<?php ltist_backup_number(); ?>
						<?php endif; ?>
					</div>
				</section>

				<?php if ( $ltist_stops ) : ?>
					<section id="itinerary" aria-labelledby="itinerary-title">
						<h2 id="itinerary-title"><?php echo esc_html( $ltist_sections['itinerary'] ); ?></h2>
						<ol class="ltist-timeline">
							<?php foreach ( $ltist_stops as $ltist_stop ) : ?>
								<li>
									<div>
										<h3><?php echo esc_html( $ltist_stop['title'] ); ?></h3>
										<?php if ( ! empty( $ltist_stop['minutes'] ) ) : ?>
											<p class="ltist-timeline__time"><?php ltist_icon( 'i-clock' ); ?><?php echo esc_html( LTIST_Tours::minutes( (int) $ltist_stop['minutes'] ) ); ?></p>
										<?php endif; ?>
										<?php if ( $ltist_stop['text'] ) : ?>
											<p><?php echo esc_html( $ltist_stop['text'] ); ?></p>
										<?php endif; ?>
									</div>
									<?php
									echo wp_get_attachment_image(
										$ltist_stop['photo'],
										'ltist-thumb',
										false,
										array(
											'class'   => 'ltist-timeline__thumb',
											'sizes'   => '7rem',
											'loading' => 'lazy',
										)
									);
									?>
								</li>
							<?php endforeach; ?>
						</ol>
					</section>
				<?php endif; ?>

				<?php if ( isset( $ltist_sections['video'] ) ) : ?>
					<section id="video" class="ltist-tour__video" aria-labelledby="video-title">
						<h2 id="video-title"><?php echo esc_html( $ltist_sections['video'] ); ?></h2>
						<?php LTIST_Video::show( (string) $ltist_tour->get_meta( '_ltist_video' ), $ltist_name, (int) $ltist_tour->get_image_id() ); ?>
					</section>
				<?php endif; ?>

				<?php if ( $ltist_reviews ) : ?>
					<section id="reviews" aria-labelledby="reviews-title">
						<h2 id="reviews-title"><?php echo esc_html( $ltist_sections['reviews'] ); ?></h2>
						<?php LTIST_Tours::review_list( $ltist_reviews ); ?>
						<?php LTIST_Reviews::button( $ltist_tour->get_id() ); ?>
					</section>
				<?php endif; ?>

				<?php if ( isset( $ltist_sections['included'] ) ) : ?>
					<section id="included" aria-labelledby="included-title">
						<h2 id="included-title"><?php echo esc_html( $ltist_sections['included'] ); ?></h2>
						<div class="ltist-includes">
							<?php if ( $ltist_included ) : ?>
								<div>
									<h3><?php esc_html_e( 'Included', 'localtour' ); ?></h3>
									<?php ltist_checklist( $ltist_included ); ?>
								</div>
							<?php endif; ?>
							<?php if ( $ltist_excluded ) : ?>
								<div>
									<h3><?php esc_html_e( 'Not included', 'localtour' ); ?></h3>
									<?php ltist_checklist( $ltist_excluded, 'i-minus' ); ?>
								</div>
							<?php endif; ?>
						</div>
						<?php if ( $ltist_vehicle && ltist_company( 'vehicle' ) ) : ?>
							<figure class="ltist-vehicle">
								<?php echo wp_get_attachment_image( (int) ltist_company( 'vehicle_img' ), 'ltist-thumb', false, array( 'loading' => 'lazy' ) ); ?>
								<figcaption><strong><?php esc_html_e( 'Your vehicle', 'localtour' ); ?></strong><?php echo esc_html( ltist_company( 'vehicle' ) ); ?></figcaption>
							</figure>
						<?php endif; ?>
					</section>
				<?php endif; ?>

				<?php if ( $ltist_meeting ) : ?>
					<section id="pickup" aria-labelledby="pickup-title">
						<h2 id="pickup-title"><?php echo esc_html( $ltist_sections['pickup'] ); ?></h2>
						<div class="ltist-prose"><p><?php echo wp_kses( implode( '</p><p>', array_map( 'esc_html', $ltist_meeting ) ), array( 'p' => array() ) ); ?></p></div>
					</section>
				<?php endif; ?>

				<?php if ( $ltist_bring ) : ?>
					<section id="bring" aria-labelledby="bring-title">
						<h2 id="bring-title"><?php echo esc_html( $ltist_sections['bring'] ); ?></h2>
						<?php ltist_checklist( $ltist_bring ); ?>
					</section>
				<?php endif; ?>

				<?php if ( $ltist_know ) : ?>
					<section id="know" aria-labelledby="know-title">
						<h2 id="know-title"><?php echo esc_html( $ltist_sections['know'] ); ?></h2>
						<ul class="ltist-plain-list">
							<?php foreach ( $ltist_know as $ltist_line ) : ?>
								<li><?php echo esc_html( $ltist_line ); ?></li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>

				<?php if ( $ltist_cancel ) : ?>
					<section id="cancellation" aria-labelledby="cancellation-title">
						<h2 id="cancellation-title"><?php echo esc_html( $ltist_sections['cancellation'] ); ?></h2>
						<ul class="ltist-plain-list">
							<?php foreach ( $ltist_cancel as $ltist_line ) : ?>
								<li><?php echo esc_html( $ltist_line ); ?></li>
							<?php endforeach; ?>
						</ul>
						<p class="ltist-muted">
							<?php echo esc_html( ltist_company( 'cancel_note' ) ); ?>
							<?php if ( $ltist_policy ) : ?>
								<a href="<?php echo esc_url( $ltist_policy ); ?>"><?php esc_html_e( 'Full terms', 'localtour' ); ?></a>
							<?php endif; ?>
						</p>
					</section>
				<?php endif; ?>

				<?php if ( $ltist_faq ) : ?>
					<section id="tour-faq" class="ltist-faq" aria-labelledby="tour-faq-title">
						<h2 id="tour-faq-title"><?php echo esc_html( $ltist_sections['tour-faq'] ); ?></h2>
						<div class="ltist-faq__list">
							<?php foreach ( $ltist_faq as $ltist_item ) : ?>
								<details>
									<summary><?php echo esc_html( $ltist_item['title'] ); ?></summary>
									<div><p><?php echo esc_html( $ltist_item['text'] ); ?></p></div>
								</details>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endif; ?>

				<?php
				if ( ! $ltist_reviews ) {
					LTIST_Reviews::button( $ltist_tour->get_id() );
				}
				?>
			</div>

			<aside class="ltist-booking__aside" aria-label="<?php esc_attr_e( 'Price and booking', 'localtour' ); ?>">
				<div class="ltist-booking">
					<?php LTIST_Tours::price_line( $ltist_tour ); ?>
					<?php LTIST_Tours::tier_list( $ltist_tour ); ?>
					<a class="ltist-btn ltist-btn--primary ltist-btn--lg ltist-btn--block" href="#availability"><?php $ltist_open ? esc_html_e( 'Choose a date', 'localtour' ) : esc_html_e( 'Check availability', 'localtour' ); ?></a>
					<ul class="ltist-booking__facts">
						<?php if ( $ltist_duration ) : ?>
							<li><?php ltist_icon( 'i-clock' ); ?><?php echo esc_html( $ltist_duration ); ?></li>
						<?php endif; ?>
						<?php if ( $ltist_group ) : ?>
							<li><?php ltist_icon( 'i-users' ); ?><?php echo esc_html( $ltist_group ); ?></li>
						<?php endif; ?>
						<?php if ( $ltist_vehicle ) : ?>
							<li><?php ltist_icon( 'i-car' ); ?><?php esc_html_e( 'Van with driver', 'localtour' ); ?></li>
						<?php endif; ?>
						<?php if ( ltist_company( 'cancel_short' ) ) : ?>
							<li><?php ltist_icon( 'i-check' ); ?><?php echo esc_html( ltist_company( 'cancel_short' ) ); ?></li>
						<?php endif; ?>
						<?php if ( ltist_company( 'licence_no' ) ) : ?>
							<?php /* translators: %s: licence number. */ ?>
							<li><?php ltist_icon( 'i-shield' ); ?><?php echo esc_html( sprintf( __( 'TÜRSAB A Group licence %s', 'localtour' ), ltist_company( 'licence_no' ) ) ); ?></li>
						<?php endif; ?>
					</ul>
					<p class="ltist-booking__ask">
						<?php
						printf(
							/* translators: 1: WhatsApp link, 2: phone link. */
							esc_html__( 'Questions first? %1$s or call %2$s.', 'localtour' ),
							'<a data-ltist-ask href="' . esc_url( $ltist_ask ) . '">' . esc_html__( 'Message us on WhatsApp', 'localtour' ) . '</a>',
							'<a href="' . esc_url( ltist_tel_url( $ltist_phone ) ) . '">' . esc_html( $ltist_phone ) . '</a>'
						);
						?>
					</p>
				</div>
			</aside>
		</div>
	</div>

	<?php if ( $ltist_related ) : ?>
		<section class="ltist-section ltist-section--related" aria-labelledby="related-title">
			<div class="ltist-container">
				<div class="ltist-section__head">
					<h2 id="related-title"><?php esc_html_e( 'Related tours', 'localtour' ); ?></h2>
					<div class="ltist-carousel__controls" data-ltist-controls="related-tours">
						<button class="ltist-icon-btn" type="button" data-ltist-prev aria-controls="related-tours"><?php ltist_icon( 'i-prev' ); ?><span class="ltist-visually-hidden"><?php esc_html_e( 'Previous tours', 'localtour' ); ?></span></button>
						<button class="ltist-icon-btn" type="button" data-ltist-next aria-controls="related-tours"><?php ltist_icon( 'i-next' ); ?><span class="ltist-visually-hidden"><?php esc_html_e( 'Next tours', 'localtour' ); ?></span></button>
					</div>
				</div>
				<div class="ltist-carousel">
					<ul class="ltist-carousel__track" id="related-tours" aria-label="<?php esc_attr_e( 'Related tours', 'localtour' ); ?>" tabindex="0">
						<?php array_walk( $ltist_related, static fn( WC_Product $tour ) => LTIST_Tours::card( $tour ) ); ?>
					</ul>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<div class="ltist-print-only ltist-print-foot">
		<p><?php echo esc_html( $ltist_url ); ?></p>
		<?php /* translators: %s: licence number. */ ?>
		<p><?php echo esc_html( ltist_company( 'legal_name' ) . ' · ' . sprintf( __( 'TÜRSAB A Group licence %s', 'localtour' ), ltist_company( 'licence_no' ) ) ); ?></p>
		<p><?php echo esc_html( ltist_company_address() ); ?></p>
	</div>

	<div class="ltist-bookbar">
		<?php LTIST_Tours::price_line( $ltist_tour ); ?>
		<a class="ltist-btn ltist-btn--primary" href="#availability"><?php $ltist_open ? esc_html_e( 'Choose a date', 'localtour' ) : esc_html_e( 'Check availability', 'localtour' ); ?></a>
	</div>
</main>
<?php
$ltist_items = array();
foreach ( array_merge( $ltist_crumbs, array( array( $ltist_name, $ltist_url ) ) ) as $ltist_i => $ltist_crumb ) {
	$ltist_items[] = array(
		'@type'    => 'ListItem',
		'position' => $ltist_i + 1,
		'name'     => $ltist_crumb[0],
		'item'     => $ltist_crumb[1],
	);
}
$ltist_schema = array(
	array(
		'@context'        => 'https://schema.org',
		'@type'           => 'BreadcrumbList',
		'itemListElement' => $ltist_items,
	),
);
if ( $ltist_faq ) {
	$ltist_schema[] = array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => array_map(
			static fn( array $item ): array => array(
				'@type'          => 'Question',
				'name'           => $item['title'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $item['text'],
				),
			),
			$ltist_faq
		),
	);
}
echo '<script type="application/ld+json">' . wp_json_encode( $ltist_schema, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';
get_footer();
