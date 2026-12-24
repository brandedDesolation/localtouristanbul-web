<?php
/**
 * Long text in sections with fixed addresses, for the terms page (/terms/#privacy) and the legal pages.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Widget_Terms extends LTIST_Widget {

	public function get_name() {
		return 'ltist-terms';
	}

	public function get_title() {
		return __( 'Terms', 'localtour' );
	}

	protected function register_controls() {
		$this->start();
		$this->control( 'title', __( 'Title', 'localtour' ), 'text', __( 'Terms and conditions', 'localtour' ) );
		$this->control( 'text', __( 'Text under the title', 'localtour' ) );
		$sections = new \Elementor\Repeater();
		$sections->add_control( 'title', self::field( __( 'Title', 'localtour' ) ) );
		$sections->add_control( 'text', self::field( __( 'Text', 'localtour' ), 'wysiwyg' ) );
		$sections->add_control( 'anchor', self::field( __( 'Link name (links use it, do not change)', 'localtour' ) ) );
		$this->add_control(
			'sections',
			array(
				'label'       => __( 'Sections', 'localtour' ),
				'type'        => \Elementor\Controls_Manager::REPEATER,
				'fields'      => $sections->get_controls(),
				'title_field' => '{{{ title }}}',
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		?>
		<div class="ltist-container">
			<header class="ltist-page-head">
				<h1><?php echo esc_html( $s['title'] ); ?></h1>
				<?php if ( $s['text'] ) : ?>
					<p><?php echo esc_html( $s['text'] ); ?></p>
				<?php endif; ?>
			</header>
			<div class="ltist-terms ltist-prose">
				<?php foreach ( (array) $s['sections'] as $section ) : ?>
					<section<?php echo $section['anchor'] ? ' id="' . esc_attr( sanitize_title( $section['anchor'] ) ) . '"' : ''; ?>>
						<?php if ( $section['title'] ) : ?>
							<h2><?php echo esc_html( $section['title'] ); ?></h2>
						<?php endif; ?>
						<?php echo wp_kses_post( $this->parse_text_editor( $section['text'] ) ); ?>
					</section>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
