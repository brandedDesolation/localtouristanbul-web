<?php
/**
 * Guides: name (title), bio (content), photo (featured image) and languages.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Guides {

	const TYPE = 'ltist_guide';

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes_' . self::TYPE, array( __CLASS__, 'meta_box' ) );
		add_action( 'save_post_' . self::TYPE, array( __CLASS__, 'save' ) );
	}

	public static function register(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Guides', 'localtour' ),
					'singular_name' => __( 'Guide', 'localtour' ),
					'add_new_item'  => __( 'Add guide', 'localtour' ),
					'edit_item'     => __( 'Edit guide', 'localtour' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'menu_icon'    => 'dashicons-id-alt',
				'supports'     => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
				'rewrite'      => array(
					'slug'       => 'guides',
					'with_front' => false,
				),
			)
		);
	}

	public static function meta_box(): void {
		add_meta_box( 'ltist-guide', __( 'Languages', 'localtour' ), array( __CLASS__, 'field' ), self::TYPE, 'side' );
	}

	public static function field( WP_Post $post ): void {
		wp_nonce_field( 'ltist_guide', 'ltist_guide_nonce' );
		printf(
			'<label class="screen-reader-text" for="ltist-languages">%1$s</label><input class="widefat" id="ltist-languages" name="ltist_languages" value="%2$s"><p>%3$s</p>',
			esc_html__( 'Languages', 'localtour' ),
			esc_attr( get_post_meta( $post->ID, '_ltist_languages', true ) ),
			esc_html__( 'Separate with commas, e.g. English, Spanish', 'localtour' )
		);
	}

	public static function save( int $post_id ): void {
		$nonce = isset( $_POST['ltist_guide_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ltist_guide_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ltist_guide' ) || ! current_user_can( 'edit_post', $post_id ) || ! isset( $_POST['ltist_languages'] ) ) {
			return;
		}
		update_post_meta( $post_id, '_ltist_languages', sanitize_text_field( wp_unslash( $_POST['ltist_languages'] ) ) );
	}

	/**
	 * Print one guide as a list item.
	 *
	 * @param WP_Post $guide Guide.
	 * @param bool    $full  With the bio and an h2, for the guides page.
	 */
	public static function item( WP_Post $guide, bool $full = false ): void {
		$tag   = $full ? 'h2' : 'h3';
		$photo = array(
			'sizes'   => '11rem',
			'loading' => $full ? 'eager' : 'lazy',
		);
		?>
		<li class="ltist-guide">
			<a class="ltist-guide__link" href="<?php echo esc_url( get_permalink( $guide ) ); ?>">
				<div class="ltist-guide__photo ltist-guide__photo--img"><?php echo get_the_post_thumbnail( $guide, 'ltist-square', $photo ); ?></div>
				<div class="ltist-guide__text">
					<<?php echo esc_html( $tag ); ?> class="ltist-guide__name"><?php echo esc_html( get_the_title( $guide ) ); ?></<?php echo esc_html( $tag ); ?>>
					<p><?php echo esc_html( get_post_meta( $guide->ID, '_ltist_languages', true ) ); ?></p>
					<?php if ( $full ) : ?>
						<p class="ltist-guide__bio"><?php echo esc_html( wp_strip_all_tags( do_blocks( $guide->post_content ), true ) ); ?></p>
					<?php endif; ?>
				</div>
			</a>
		</li>
		<?php
	}

	/** Every language our guides speak, in guide order: "English, Spanish, Portuguese". */
	public static function languages(): string {
		$all = array();
		foreach ( self::all() as $guide ) {
			$all = array_merge( $all, array_map( 'trim', explode( ',', (string) get_post_meta( $guide->ID, '_ltist_languages', true ) ) ) );
		}
		return implode( ', ', array_unique( array_filter( $all ) ) );
	}

	/** Published guides in admin order. */
	public static function all(): array {
		return get_posts(
			array(
				'post_type'        => self::TYPE,
				'numberposts'      => -1,
				'orderby'          => 'menu_order title',
				'order'            => 'ASC',
				'suppress_filters' => false,
			)
		);
	}
}
