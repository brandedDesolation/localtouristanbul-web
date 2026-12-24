<?php
/**
 * Site footer: company, contact, policies, social links and the skyline.
 *
 * @package LocalTourChild
 */

defined( 'ABSPATH' ) || exit;

$ltist_phone  = ltist_company( 'phone' );
$ltist_phone2 = ltist_company( 'phone2' );
$ltist_email  = ltist_company( 'email' );
$ltist_about  = class_exists( 'LTIST_Languages' ) ? LTIST_Languages::page( 'about' ) : null;
$ltist_social = array_filter(
	array(
		'Instagram' => ltist_company( 'instagram' ),
		'Facebook'  => ltist_company( 'facebook' ),
		'YouTube'   => ltist_company( 'youtube' ),
	)
);
if ( class_exists( 'LTIST_Requests' ) && ! ( function_exists( 'is_checkout' ) && ( is_cart() || is_checkout() || is_account_page() ) ) ) {
	LTIST_Requests::form();
}
?>
<footer class="ltist-footer" id="contact">
	<div class="ltist-container">
		<div class="ltist-footer__grid">
			<div class="ltist-footer__company">
				<p class="ltist-footer__brand"><?php ltist_wordmark( true ); ?></p>
				<p><?php echo esc_html( ltist_company_address() ); ?></p>
				<p>
					<?php
					echo esc_html( ltist_company( 'legal_name' ) ) . ' · ';
					/* translators: %s: licence number. */
					printf( esc_html__( 'TÜRSAB A Group licence %s', 'localtour' ), esc_html( ltist_company( 'licence_no' ) ) );
					?>
				</p>
				<?php if ( $ltist_about && 'publish' === $ltist_about->post_status ) : ?>
					<p><a class="ltist-footer__about" href="<?php echo esc_url( get_permalink( $ltist_about ) ); ?>"><?php echo esc_html( get_the_title( $ltist_about ) ); ?></a></p>
				<?php endif; ?>
			</div>
			<div>
				<h2><?php esc_html_e( 'Contact', 'localtour' ); ?></h2>
				<ul>
					<li><a href="<?php echo esc_url( ltist_whatsapp_url( $ltist_phone ) ); ?>">WhatsApp</a></li>
					<?php if ( $ltist_phone2 ) : ?>
						<li><a href="<?php echo esc_url( ltist_whatsapp_url( $ltist_phone2 ) ); ?>"><?php esc_html_e( 'WhatsApp (second number)', 'localtour' ); ?></a></li>
					<?php endif; ?>
					<li><a href="<?php echo esc_url( ltist_tel_url( $ltist_phone ) ); ?>"><?php echo esc_html( $ltist_phone ); ?></a></li>
					<?php if ( $ltist_phone2 ) : ?>
						<li><a href="<?php echo esc_url( ltist_tel_url( $ltist_phone2 ) ); ?>"><?php echo esc_html( $ltist_phone2 ); ?></a></li>
					<?php endif; ?>
					<li><a href="<?php echo esc_url( 'mailto:' . $ltist_email ); ?>"><?php echo esc_html( $ltist_email ); ?></a></li>
				</ul>
			</div>
			<?php if ( has_nav_menu( 'ltist_policies' ) ) : ?>
				<div>
					<h2><?php esc_html_e( 'Policies', 'localtour' ); ?></h2>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'ltist_policies',
							'container'      => false,
							'items_wrap'     => '<ul>%3$s</ul>',
							'depth'          => 1,
						)
					);
					?>
				</div>
			<?php endif; ?>
			<?php if ( $ltist_social ) : ?>
				<div>
					<h2><?php esc_html_e( 'Follow us', 'localtour' ); ?></h2>
					<ul class="ltist-social">
						<?php foreach ( $ltist_social as $ltist_name => $ltist_url ) : ?>
							<li><a href="<?php echo esc_url( $ltist_url ); ?>" rel="me noopener" target="_blank"><?php ltist_icon( 'logo-' . strtolower( $ltist_name ), 'ltist-social__logo' ); ?><span class="ltist-visually-hidden"><?php echo esc_html( $ltist_name ); ?></span></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>
		<div class="ltist-footer__base">
			<p>© <?php echo esc_html( wp_date( 'Y' ) . ' ' . ltist_company( 'brand' ) ); ?></p>
			<?php ltist_payment_logos(); ?>
		</div>
		<div class="ltist-footer__stage" aria-hidden="true" data-ltist-stage>
			<p class="ltist-footer__wordmark"><?php ltist_wordmark( true ); ?></p>
			<?php get_template_part( 'template-parts/skyline' ); ?>
		</div>
	</div>
</footer>
<a class="ltist-fab" href="<?php echo esc_url( ltist_whatsapp_url( $ltist_phone ) ); ?>"><?php ltist_icon( 'i-whatsapp', 'ltist-brand-icon' ); ?>WhatsApp</a>
<?php wp_footer(); ?>
</body>
</html>
