<?php
/**
 * Guide profile. Name, bio, photo and languages are edited under Guides in the admin.
 *
 * @package LocalTourChild
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();

$ltist_name      = get_the_title();
$ltist_languages = (string) get_post_meta( get_the_ID(), '_ltist_languages', true );
$ltist_page      = get_page_by_path( 'guides' );
$ltist_tours     = array();
if ( class_exists( 'LTIST_Tours' ) && class_exists( 'WooCommerce' ) ) {
	$ltist_tours = array_values( array_filter( LTIST_Tours::all(), static fn( WC_Product $tour ): bool => 'no' !== $tour->get_meta( '_ltist_guide' ) ) );
}
/* translators: %s: guide name. */
$ltist_ask = add_query_arg( 'text', rawurlencode( sprintf( __( 'I would like a tour with %s. Date and group size:', 'localtour' ), $ltist_name ) ), ltist_whatsapp_url( ltist_company( 'phone' ) ) );
?>
<main id="content">
	<div class="ltist-container">
		<nav class="ltist-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'localtour' ); ?>">
			<ol>
				<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'localtour' ); ?></a></li>
				<?php if ( $ltist_page ) : ?>
					<li><a href="<?php echo esc_url( get_permalink( $ltist_page ) ); ?>"><?php esc_html_e( 'Guides', 'localtour' ); ?></a></li>
				<?php endif; ?>
			</ol>
		</nav>
		<article class="ltist-profile">
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="ltist-profile__photo">
					<div class="ltist-guide__photo ltist-guide__photo--img">
						<?php
						the_post_thumbnail(
							'ltist-square',
							array(
								'sizes'         => '14rem',
								'loading'       => 'eager',
								'fetchpriority' => 'high',
							)
						);
						?>
					</div>
				</div>
			<?php endif; ?>
			<div class="ltist-profile__text">
				<h1><?php echo esc_html( $ltist_name ); ?></h1>
				<?php if ( $ltist_languages ) : ?>
					<p class="ltist-meta ltist-profile__meta"><span><?php ltist_icon( 'i-lang' ); ?><?php echo esc_html( $ltist_languages ); ?></span></p>
				<?php endif; ?>
				<div class="ltist-profile__bio ltist-prose"><?php the_content(); ?></div>
				<div class="ltist-profile__actions">
					<a class="ltist-btn ltist-btn--primary" href="<?php echo esc_url( $ltist_ask ); ?>"><?php ltist_icon( 'i-whatsapp', 'ltist-brand-icon' ); ?><?php esc_html_e( 'Request this guide', 'localtour' ); ?></a>
				</div>
			</div>
		</article>
	</div>

	<?php if ( $ltist_tours ) : ?>
		<section class="ltist-section" aria-labelledby="guide-tours-title">
			<div class="ltist-container">
				<div class="ltist-section__head">
					<h2 id="guide-tours-title"><?php esc_html_e( 'Tours', 'localtour' ); ?></h2>
					<?php if ( $ltist_languages ) : ?>
						<?php /* translators: 1: guide name, 2: languages. */ ?>
						<p><?php echo esc_html( sprintf( __( '%1$s leads every tour in %2$s.', 'localtour' ), $ltist_name, wp_sprintf( '%l', array_map( 'trim', explode( ',', $ltist_languages ) ) ) ) ); ?></p>
					<?php endif; ?>
				</div>
				<ul class="ltist-grid">
					<?php
					foreach ( array_slice( $ltist_tours, 0, 6 ) as $ltist_tour ) {
						LTIST_Tours::card( $ltist_tour, array( 'sizes' => '(min-width: 72rem) 24rem, (min-width: 48rem) 45vw, 92vw' ) );
					}
					?>
				</ul>
				<p><a class="ltist-link-arrow" href="<?php echo esc_url( LTIST_Tours::list_url() ); ?>"><span><?php esc_html_e( 'See all tours', 'localtour' ); ?></span><?php ltist_icon( 'i-next' ); ?></a></p>
			</div>
		</section>
	<?php endif; ?>
</main>
<?php
$ltist_schema = array(
	'@context'      => 'https://schema.org',
	'@type'         => 'Person',
	'name'          => $ltist_name,
	'jobTitle'      => 'Tour guide',
	'url'           => get_permalink(),
	'image'         => (string) get_the_post_thumbnail_url( null, 'ltist-square' ),
	'knowsLanguage' => array_values( array_filter( array_map( 'trim', explode( ',', $ltist_languages ) ) ) ),
	'worksFor'      => array(
		'@type' => 'TravelAgency',
		'name'  => ltist_company( 'brand' ),
		'url'   => home_url( '/' ),
	),
);
echo '<script type="application/ld+json">' . wp_json_encode( array_filter( $ltist_schema ), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';
get_footer();
