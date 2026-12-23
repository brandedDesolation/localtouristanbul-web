<?php
/**
 * Site header: navigation, languages, WhatsApp and the mobile menu.
 *
 * @package LocalTourChild
 */

defined( 'ABSPATH' ) || exit;

$ltist_phone = ltist_company( 'phone' );
$ltist_menu  = array(
	'theme_location' => 'ltist_main',
	'container'      => false,
	'items_wrap'     => '<ul>%3$s</ul>',
	'depth'          => 1,
	'fallback_cb'    => false,
);
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#F3ECE1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php
wp_body_open();
get_template_part( 'template-parts/icons' );
?>
<a class="ltist-skip-link" href="#content"><?php esc_html_e( 'Skip to content', 'localtour' ); ?></a>
<header class="ltist-header">
	<div class="ltist-container ltist-header__inner">
		<a class="ltist-wordmark" href="<?php echo esc_url( class_exists( 'LTIST_Languages' ) ? LTIST_Languages::home() : home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'localtouristanbul, home', 'localtour' ); ?>"><?php ltist_wordmark(); ?></a>
		<nav class="ltist-nav" aria-label="<?php esc_attr_e( 'Main', 'localtour' ); ?>">
			<?php wp_nav_menu( $ltist_menu ); ?>
		</nav>
		<div class="ltist-header__actions">
			<?php ltist_language_switcher(); ?>
			<a class="ltist-btn ltist-btn--secondary ltist-whatsapp" aria-label="WhatsApp" href="<?php echo esc_url( ltist_whatsapp_url( $ltist_phone ) ); ?>"><?php ltist_icon( 'i-whatsapp', 'ltist-brand-icon' ); ?><span class="ltist-whatsapp__label">WhatsApp</span></a>
			<button class="ltist-menu-btn" type="button" aria-haspopup="dialog" aria-expanded="false" aria-controls="ltist-menu" data-ltist-menu-open><?php ltist_icon( 'i-menu' ); ?><span class="ltist-visually-hidden"><?php esc_html_e( 'Menu', 'localtour' ); ?></span></button>
		</div>
	</div>
</header>
<dialog class="ltist-sheet" id="ltist-menu" aria-label="<?php esc_attr_e( 'Menu', 'localtour' ); ?>">
	<div class="ltist-sheet__top">
		<span class="ltist-wordmark"><?php ltist_wordmark(); ?></span>
		<button class="ltist-menu-btn" type="button" data-ltist-menu-close><?php ltist_icon( 'i-close' ); ?><span class="ltist-visually-hidden"><?php esc_html_e( 'Close menu', 'localtour' ); ?></span></button>
	</div>
	<nav aria-label="<?php esc_attr_e( 'Main', 'localtour' ); ?>">
		<?php wp_nav_menu( array( 'item_spacing' => 'discard' ) + $ltist_menu ); ?>
	</nav>
	<?php ltist_language_switcher(); ?>
	<div class="ltist-sheet__contact">
		<a class="ltist-btn ltist-btn--primary ltist-btn--lg" href="<?php echo esc_url( ltist_whatsapp_url( $ltist_phone ) ); ?>"><?php ltist_icon( 'i-whatsapp', 'ltist-brand-icon' ); ?><?php esc_html_e( 'Message us on WhatsApp', 'localtour' ); ?></a>
		<a class="ltist-btn ltist-btn--secondary ltist-btn--lg" href="<?php echo esc_url( ltist_tel_url( $ltist_phone ) ); ?>"><?php ltist_icon( 'i-phone' ); ?><?php echo esc_html( $ltist_phone ); ?></a>
		<?php ltist_backup_number(); ?>
	</div>
</dialog>
