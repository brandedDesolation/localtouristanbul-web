<?php
/**
 * YouTube videos with our own cover photos.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Widget_Videos extends LTIST_Widget {

	public function get_name() {
		return 'ltist-videos';
	}

	public function get_title() {
		return __( 'Videos', 'localtour' );
	}

	protected function register_controls() {
		$this->start();
		$this->control( 'title', __( 'Title', 'localtour' ) );
		$items = new \Elementor\Repeater();
		$items->add_control( 'title', self::field( __( 'Title', 'localtour' ) ) );
		$items->add_control( 'link', self::field( __( 'YouTube link. For a part of the video add ?t=260&end=390 (seconds)', 'localtour' ) ) );
		$items->add_control( 'image', self::field( __( 'Cover photo', 'localtour' ), 'media' ) );
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Videos', 'localtour' ),
				'type'        => \Elementor\Controls_Manager::REPEATER,
				'fields'      => $items->get_controls(),
				'title_field' => '{{{ title }}}',
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$title = $this->dom_id( 'title' );
		$items = array_filter( (array) $s['items'], static fn( array $item ): bool => '' !== LTIST_Video::id( (string) ( $item['link'] ?? '' ) ) );
		if ( ! $items ) {
			return;
		}
		?>
		<section class="ltist-section" aria-labelledby="<?php echo esc_attr( $title ); ?>">
			<div class="ltist-container">
				<div class="ltist-section__head">
					<h2 id="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( $s['title'] ); ?></h2>
				</div>
				<ul class="ltist-videos">
					<?php foreach ( $items as $item ) : ?>
						<li>
							<?php LTIST_Video::show( (string) $item['link'], (string) $item['title'], (int) ( $item['image']['id'] ?? 0 ) ); ?>
							<?php if ( $item['title'] !== $s['title'] ) : ?>
								<h3><?php echo esc_html( $item['title'] ); ?></h3>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
		<?php
	}
}
