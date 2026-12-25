<?php
/**
 * Page sections as Elementor widgets, so the client can edit texts and photos.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Elementor {

	public static function init(): void {
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
	}

	public static function category( $manager ): void {
		$manager->add_category( 'ltist', array( 'title' => 'Local Tour' ) );
	}

	public static function widgets( $manager ): void {
		require_once LTIST_PATH . 'includes/elementor/class-ltist-widget.php';
		foreach ( array( 'hero', 'tours', 'why', 'band', 'guides', 'faq', 'list', 'guidelist', 'terms', 'head', 'contact', 'company', 'steps', 'photos', 'videos', 'reviews' ) as $name ) {
			require_once LTIST_PATH . "includes/elementor/class-ltist-widget-$name.php";
			$class = 'LTIST_Widget_' . ucfirst( $name );
			$manager->register( new $class() );
		}
	}
}
