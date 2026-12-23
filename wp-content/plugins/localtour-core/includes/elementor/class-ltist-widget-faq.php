<?php
/**
 * Questions and answers, with FAQPage schema.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Widget_Faq extends LTIST_Widget {

	public function get_name() {
		return 'ltist-faq';
	}

	public function get_title() {
		return __( 'FAQ', 'localtour' );
	}

	protected function register_controls() {
		$this->start();
		$this->control( 'title', __( 'Title', 'localtour' ), 'text', __( 'FAQ', 'localtour' ) );
		$items = new \Elementor\Repeater();
		$items->add_control( 'question', self::field( __( 'Question', 'localtour' ) ) );
		$items->add_control( 'answer', self::field( __( 'Answer', 'localtour' ), 'textarea' ) );
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Questions', 'localtour' ),
				'type'        => \Elementor\Controls_Manager::REPEATER,
				'fields'      => $items->get_controls(),
				'title_field' => '{{{ question }}}',
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$title = $this->dom_id( 'title' );
		$items = array_filter( (array) $s['items'], static fn( array $item ): bool => ! empty( $item['question'] ) && ! empty( $item['answer'] ) );
		?>
		<section class="ltist-section" aria-labelledby="<?php echo esc_attr( $title ); ?>">
			<div class="ltist-container ltist-faq">
				<h2 id="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( $s['title'] ); ?></h2>
				<div class="ltist-faq__list">
					<?php foreach ( $items as $item ) : ?>
						<details>
							<summary><?php echo esc_html( $item['question'] ); ?></summary>
							<div><p><?php echo self::rich( $item['answer'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p></div>
						</details>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
		<?php
		if ( ! $items || \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return;
		}
		$schema = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => array_map(
				static fn( array $item ): array => array(
					'@type'          => 'Question',
					'name'           => $item['question'],
					'acceptedAnswer' => array(
						'@type' => 'Answer',
						'text'  => self::rich( $item['answer'] ),
					),
				),
				array_values( $items )
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>';
	}
}
