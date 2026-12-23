<?php
/**
 * Tour carousel with filter chips. The cards come from the products.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Widget_Tours extends LTIST_Widget {

	public function get_name() {
		return 'ltist-tours';
	}

	public function get_title() {
		return __( 'Tour carousel', 'localtour' );
	}

	protected function register_controls() {
		$this->start();
		$this->control( 'title', __( 'Title', 'localtour' ), 'text', __( 'Tours', 'localtour' ) );
		$this->control( 'limit', __( 'Tours shown before a filter is chosen', 'localtour' ), 'number', 10 );
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$title = $this->dom_id( 'title' );
		$track = $this->dom_id( 'track' );
		$tours = LTIST_Tours::all();
		$limit = max( 1, (int) $s['limit'] );
		$page  = LTIST_Languages::page( 'tours' );
		?>
		<section class="ltist-section" aria-labelledby="<?php echo esc_attr( $title ); ?>">
			<div class="ltist-container">
				<div class="ltist-section__head">
					<h2 id="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( $s['title'] ); ?></h2>
					<div class="ltist-carousel__controls" data-ltist-controls="<?php echo esc_attr( $track ); ?>">
						<button class="ltist-icon-btn" type="button" data-ltist-prev aria-controls="<?php echo esc_attr( $track ); ?>"><svg class="ltist-icon" aria-hidden="true"><use href="#i-prev"/></svg><span class="ltist-visually-hidden"><?php esc_html_e( 'Previous tours', 'localtour' ); ?></span></button>
						<button class="ltist-icon-btn" type="button" data-ltist-next aria-controls="<?php echo esc_attr( $track ); ?>"><svg class="ltist-icon" aria-hidden="true"><use href="#i-next"/></svg><span class="ltist-visually-hidden"><?php esc_html_e( 'Next tours', 'localtour' ); ?></span></button>
					</div>
				</div>
				<ul class="ltist-chips" data-ltist-chips="<?php echo esc_attr( $track ); ?>" aria-label="<?php esc_attr_e( 'Filter tours', 'localtour' ); ?>">
					<li><button class="ltist-chip" type="button" data-filter="" aria-pressed="true"><?php esc_html_e( 'All tours', 'localtour' ); ?></button></li>
					<?php foreach ( LTIST_Tours::categories() as $term ) : ?>
						<li><button class="ltist-chip" type="button" data-filter="<?php echo esc_attr( LTIST_Languages::term_key( $term ) ); ?>" aria-pressed="false"><?php echo esc_html( $term->name ); ?></button></li>
					<?php endforeach; ?>
					<li><button class="ltist-chip" type="button" data-max-price="150" aria-pressed="false"><?php esc_html_e( 'Under $150', 'localtour' ); ?></button></li>
				</ul>
				<div class="ltist-carousel">
					<ul class="ltist-carousel__track" id="<?php echo esc_attr( $track ); ?>" data-limit="<?php echo esc_attr( $limit ); ?>" aria-label="<?php esc_attr_e( 'Tours', 'localtour' ); ?>" tabindex="0">
						<?php
						foreach ( $tours as $i => $tour ) {
							LTIST_Tours::card( $tour, array( 'hidden' => $i >= $limit ) );
						}
						?>
					</ul>
				</div>
				<?php if ( $page && $tours ) : ?>
					<p><a class="ltist-link-arrow" href="<?php echo esc_url( get_permalink( $page ) ); ?>"><span>
						<?php
						/* translators: %d: number of tours. */
						echo esc_html( sprintf( _n( 'See %d tour', 'See all %d tours', count( $tours ), 'localtour' ), count( $tours ) ) );
						?>
					</span><svg class="ltist-icon" aria-hidden="true"><use href="#i-next"/></svg></a></p>
				<?php endif; ?>
			</div>
		</section>
		<?php
	}
}
