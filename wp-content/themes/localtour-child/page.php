<?php
/**
 * Plain pages, such as the checkout. Pages built in Elementor use their own template.
 *
 * @package LocalTourChild
 */

defined( 'ABSPATH' ) || exit;

get_header();
the_post();
?>
<main id="content">
	<div class="ltist-container ltist-page">
		<header class="ltist-page-head">
			<h1><?php the_title(); ?></h1>
		</header>
		<?php the_content(); ?>
	</div>
</main>
<?php
get_footer();
