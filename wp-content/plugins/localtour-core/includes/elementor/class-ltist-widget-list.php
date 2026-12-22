<?php
/**
 * All tours with filters and sorting. The cards come from the products.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Widget_List extends LTIST_Widget {

	public function get_name() {
		return 'ltist-list';
	}

	public function get_title() {
		return __( 'Tour list', 'localtour' );
	}

	/** The filter comes from the address, so the page must not be cached per widget. */
	protected function is_dynamic_content(): bool {
		return true;
	}

	protected function register_controls() {
		$this->start();
		$this->control( 'title', __( 'Title', 'localtour' ), 'text', __( 'All tours', 'localtour' ) );
		$this->control( 'text', __( 'Text', 'localtour' ), 'textarea' );
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$list  = $this->dom_id( 'list' );
		$terms = LTIST_Tours::categories();
		$tours = LTIST_Tours::all();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public filter, changes nothing.
		$type = isset( $_GET['type'] ) ? sanitize_title( wp_unslash( $_GET['type'] ) ) : '';
		$max  = isset( $_GET['max'] ) ? absint( $_GET['max'] ) : 0;
		// phpcs:enable
		$chosen = 0;
		foreach ( $terms as $term ) {
			if ( LTIST_Languages::term_key( $term ) === $type ) {
				$chosen = $term->term_id;
			}
		}
		$type  = $chosen ? $type : '';
		$shown = array();
		foreach ( $tours as $tour ) {
			$in_type = ! $type || in_array( $chosen, $tour->get_category_ids(), true );
			if ( $in_type && ( ! $max || (float) $tour->get_price() < $max ) ) {
				$shown[] = $tour->get_id();
			}
		}
		$count = count( $shown );
		$sorts = array(
			'featured'      => __( 'Recommended', 'localtour' ),
			'price-asc'     => __( 'Price: low to high', 'localtour' ),
			'price-desc'    => __( 'Price: high to low', 'localtour' ),
			'duration-asc'  => __( 'Duration: shortest first', 'localtour' ),
			'duration-desc' => __( 'Duration: longest first', 'localtour' ),
		);
		?>
		<div class="ltist-container">
			<header class="ltist-page-head">
				<h1><?php echo esc_html( $s['title'] ); ?></h1>
				<?php if ( $s['text'] ) : ?>
					<p><?php echo self::rich( $s['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<?php endif; ?>
			</header>
			<ul class="ltist-chips" data-ltist-chips="<?php echo esc_attr( $list ); ?>" data-ltist-url aria-label="<?php esc_attr_e( 'Filter tours', 'localtour' ); ?>">
				<li><button class="ltist-chip" type="button" data-filter="" aria-pressed="<?php echo $type || $max ? 'false' : 'true'; ?>"><?php esc_html_e( 'All tours', 'localtour' ); ?></button></li>
				<?php foreach ( $terms as $term ) : ?>
					<li><button class="ltist-chip" type="button" data-filter="<?php echo esc_attr( LTIST_Languages::term_key( $term ) ); ?>" aria-pressed="<?php echo $chosen === $term->term_id ? 'true' : 'false'; ?>"><?php echo esc_html( $term->name ); ?></button></li>
				<?php endforeach; ?>
				<li><button class="ltist-chip" type="button" data-max-price="150" aria-pressed="<?php echo ! $type && 150 === $max ? 'true' : 'false'; ?>"><?php esc_html_e( 'Under $150', 'localtour' ); ?></button></li>
			</ul>
			<div class="ltist-toolbar">
				<?php /* translators: %d: number of tours. */ ?>
				<p class="ltist-muted" data-ltist-count="<?php echo esc_attr( $list ); ?>" data-one="<?php esc_attr_e( '1 tour', 'localtour' ); ?>" data-many="<?php esc_attr_e( '%d tours', 'localtour' ); ?>" aria-live="polite"><?php echo esc_html( sprintf( _n( '%d tour', '%d tours', $count, 'localtour' ), $count ) ); ?></p>
				<label><span><?php esc_html_e( 'Sort by', 'localtour' ); ?></span>
					<select class="ltist-select" data-ltist-sort="<?php echo esc_attr( $list ); ?>" autocomplete="off">
						<?php foreach ( $sorts as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
			<ul class="ltist-grid" id="<?php echo esc_attr( $list ); ?>" aria-label="<?php esc_attr_e( 'Tours', 'localtour' ); ?>">
				<?php
				foreach ( $tours as $tour ) {
					LTIST_Tours::card(
						$tour,
						array(
							'heading' => 'h2',
							'hidden'  => ! in_array( $tour->get_id(), $shown, true ),
							'first'   => ( $shown[0] ?? 0 ) === $tour->get_id(),
							'sizes'   => '(min-width: 72rem) 24rem, (min-width: 48rem) 45vw, 88vw',
						)
					);
				}
				?>
			</ul>
		</div>
		<?php
	}
}
