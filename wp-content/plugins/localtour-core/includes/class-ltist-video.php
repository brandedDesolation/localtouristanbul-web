<?php
/**
 * YouTube videos. Only our own photo is shown until the visitor presses play, so YouTube gets no data before that
 * and the page stays fast. Without JavaScript the photo is a link to the video.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Video {

	/** Video number in any YouTube link, or an empty string. */
	public static function id( string $url ): string {
		return preg_match( '#(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:[^\s]*&)?v=|embed/|shorts/|live/))([\w-]{11})#', $url, $m ) ? $m[1] : '';
	}

	/** Address of the player. A part of the video is chosen in the link: ?t=260 for the start, &end=390 for the end (seconds). */
	private static function player( string $url, string $id ): string {
		wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		$args = array(
			'autoplay'    => 1,
			'rel'         => 0,
			'playsinline' => 1,
			'start'       => absint( $query['t'] ?? $query['start'] ?? 0 ),
			'end'         => absint( $query['end'] ?? 0 ),
			'hl'          => substr( determine_locale(), 0, 2 ),
		);
		return add_query_arg( array_filter( $args, static fn( $value, $key ): bool => $value || 'rel' === $key, ARRAY_FILTER_USE_BOTH ), 'https://www.youtube-nocookie.com/embed/' . $id );
	}

	/**
	 * Print a video. Nothing without a valid link.
	 *
	 * @param string $url   YouTube link.
	 * @param string $title Title, read out for the button and the player.
	 * @param int    $photo Attachment ID of the cover.
	 */
	public static function show( string $url, string $title, int $photo ): void {
		$id = self::id( $url );
		if ( ! $id ) {
			return;
		}
		$image = array(
			'sizes'   => '(min-width: 72rem) 36rem, 100vw',
			'loading' => 'lazy',
			'alt'     => '', // The link has its own label.
		);
		printf(
			'<a class="ltist-video" href="%1$s" target="_blank" rel="noopener" data-ltist-video="%2$s" data-title="%3$s" aria-label="%4$s">%5$s<svg class="ltist-video__play" viewBox="0 0 64 64" aria-hidden="true" focusable="false"><circle cx="32" cy="32" r="32"/><path d="M26 20v24l20-12Z"/></svg></a>',
			esc_url( $url ),
			esc_url( self::player( $url, $id ) ),
			esc_attr( $title ),
			/* translators: %s: title of the video. */
			esc_attr( sprintf( __( 'Play video: %s', 'localtour' ), $title ) ),
			// phpcs:ignore WordPress.Security.EscapeOutput -- from wp_get_attachment_image().
			$photo ? wp_get_attachment_image( $photo, 'ltist-feature', false, $image ) : ''
		);
	}
}
