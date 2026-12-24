<?php
/**
 * Shared parts of the page section widgets.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;

abstract class LTIST_Widget extends \Elementor\Widget_Base {

	public function get_categories() {
		return array( 'ltist' );
	}

	public function get_icon() {
		return 'eicon-section';
	}

	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/** Open the only panel section. */
	protected function start(): void {
		$this->start_controls_section( 'content', array( 'label' => __( 'Content', 'localtour' ) ) );
	}

	/**
	 * Add a simple control.
	 *
	 * @param string $id       Control id.
	 * @param string $label    Label.
	 * @param string $kind     text, textarea, wysiwyg, media, url or number.
	 * @param mixed  $fallback Default value.
	 */
	protected function control( string $id, string $label, string $kind = 'text', $fallback = '' ): void {
		$this->add_control( $id, self::field( $label, $kind, $fallback ) );
	}

	/** Control settings, also used inside repeaters. */
	protected static function field( string $label, string $kind = 'text', $fallback = '' ): array {
		$types = array(
			'text'     => Controls_Manager::TEXT,
			'textarea' => Controls_Manager::TEXTAREA,
			'wysiwyg'  => Controls_Manager::WYSIWYG,
			'media'    => Controls_Manager::MEDIA,
			'url'      => Controls_Manager::URL,
			'number'   => Controls_Manager::NUMBER,
		);
		$field = array(
			'label'       => $label,
			'type'        => $types[ $kind ],
			'label_block' => 'number' !== $kind,
		);
		if ( '' !== $fallback ) {
			$field['default'] = $fallback;
		}
		return $field;
	}

	/** Id for aria-labelledby, unique per widget on the page. */
	protected function dom_id( string $name ): string {
		return 'ltist-' . $name . '-' . $this->get_id();
	}

	/** Text where <em> gives the italic phrase and links are allowed, with the numbers from the settings. */
	protected static function rich( ?string $text ): string {
		return wp_kses(
			LTIST_Company::fill( (string) $text ),
			array(
				'em'  => array(),
				'a'   => array( 'href' => array() ),
				'br'  => array(),
				'wbr' => array(),
			)
		);
	}

	/** Image chosen in a media control. */
	protected static function image( $media, string $size, array $attr = array() ): string {
		$id = is_array( $media ) ? (int) ( $media['id'] ?? 0 ) : 0;
		return $id ? wp_get_attachment_image( $id, $size, false, $attr + array( 'loading' => 'lazy' ) ) : '';
	}
}
