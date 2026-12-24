<?php
/**
 * Page not found.
 *
 * @package LocalTourChild
 */

defined( 'ABSPATH' ) || exit;

get_header();
$ltist_home  = class_exists( 'LTIST_Languages' ) ? LTIST_Languages::home() : home_url( '/' );
$ltist_tours = class_exists( 'LTIST_Tours' ) ? LTIST_Tours::list_url() : '';
?>
<main id="content">
	<div class="ltist-container ltist-lost">
		<h1><?php esc_html_e( 'Page not found', 'localtour' ); ?></h1>
		<p><?php esc_html_e( 'This address does not exist, or the page has moved. Our tours are one click away.', 'localtour' ); ?></p>
		<div class="ltist-lost__links">
			<?php if ( $ltist_tours ) : ?>
				<a class="ltist-btn ltist-btn--primary ltist-btn--lg" href="<?php echo esc_url( $ltist_tours ); ?>"><?php esc_html_e( 'All tours', 'localtour' ); ?></a>
			<?php endif; ?>
			<a class="ltist-btn ltist-btn--secondary ltist-btn--lg" href="<?php echo esc_url( $ltist_home ); ?>"><?php esc_html_e( 'Home', 'localtour' ); ?></a>
		</div>
	</div>
</main>
<?php
get_footer();
