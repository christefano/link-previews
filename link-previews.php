<?php
/**
 * Plugin Name: Link Previews
 * Description: Adds Open Graph tags so shared links show a title, a summary, and a picture. Takes the place of the social tags from All in One SEO.
 * Version:     1.0.0
 * Author:      Christefano Reyes
 * Author URI:  https://github.com/christefano/
 * Text Domain: link-previews
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.7
 * Requires PHP: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Link_Previews {

	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'output' ), 5 );
		add_filter( 'aioseo_meta_views', array( __CLASS__, 'replace_aioseo' ) );
	}

	/** All in One SEO keeps everything but its Open Graph and Twitter tags. */
	public static function replace_aioseo( $views ) {
		if ( ! self::stands_down() ) {
			unset( $views['social'] );
		}
		return $views;
	}

	/** Yoast, Rank Math, and Jetpack print their own tags, and two sets would conflict. */
	private static function stands_down() {
		return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || has_action( 'wp_head', 'jetpack_og_tags' );
	}

	public static function output() {
		if ( self::stands_down() || self::is_hidden() ) {
			return;
		}
		$description = self::description();
		// No og:site_name: iMessage cuts that name out of the title.
		$tags  = array(
			'og:title'       => self::title(),
			'og:description' => $description,
			'og:url'         => self::url(),
			'og:type'        => is_singular( 'post' ) ? 'article' : 'website',
		);
		$tags += self::image();
		foreach ( $tags as $property => $value ) {
			if ( '' === (string) $value ) {
				continue;
			}
			$url = in_array( $property, array( 'og:url', 'og:image' ), true );
			// Titles arrive with entities already in them, and esc_attr() doesn't encode them twice.
			printf( '<meta property="%s" content="%s" />' . "\n", esc_attr( $property ), $url ? esc_url( $value ) : esc_attr( $value ) );
		}
		// All in One SEO prints its own meta description.
		if ( '' !== $description && ! defined( 'AIOSEO_VERSION' ) ) {
			printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );
		}
		printf( '<meta name="twitter:card" content="%s" />' . "\n", isset( $tags['og:image'] ) ? 'summary_large_image' : 'summary' );
	}

	/** Pages that search engines skip, or that visitors can't read, get no preview. */
	private static function is_hidden() {
		if ( is_404() || is_search() ) {
			return true;
		}
		if ( is_singular() ) {
			$post = get_queried_object();
			if ( ! $post instanceof WP_Post || 'publish' !== get_post_status( $post ) || '' !== $post->post_password ) {
				return true;
			}
		}
		// The Events Calendar marks its month and day views noindex to limit crawling. They're public, so they keep their preview.
		if ( is_post_type_archive( 'tribe_events' ) ) {
			return ! get_option( 'blog_public' );
		}
		$robots = apply_filters( 'wp_robots', array() );
		return ! empty( $robots['noindex'] );
	}

	private static function description() {
		$text = '';
		if ( is_singular() ) {
			$post = get_queried_object();
			$text = $post->post_excerpt;
			if ( '' === trim( $text ) ) {
				// Headings read as part of the next sentence once the tags are gone.
				$text = preg_replace( '#<h([1-6])\b.*?</h\1>#is', ' ', excerpt_remove_blocks( $post->post_content ) );
			}
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$text = term_description();
		}
		// Without a space, "<p>One.</p><p>Two.</p>" becomes "One.Two.".
		$text = preg_replace( '#<(?:/?(?:p|div|ul|ol|li|h[1-6]|blockquote|tr|td|th)|br)\b[^>]*>#i', ' $0', (string) $text );
		$text = wp_trim_words( strip_shortcodes( $text ), 30 );
		return '' !== $text ? $text : get_bloginfo( 'description' );
	}

	/**
	 * The document title, with a pipe between non-breaking spaces beside the site name.
	 * iMessage cuts the site name off a title split by ordinary spaces and a dash or pipe.
	 */
	private static function title() {
		$decode    = fn( $text ) => html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
		$name      = $decode( wptexturize( get_bloginfo( 'name' ) ) );
		$separator = trim( $decode( wptexturize( ' ' . apply_filters( 'document_title_separator', '-' ) . ' ' ) ), " \t\n" );
		$pipe      = "\u{a0}|\u{a0}";
		// Only the separator beside the site name changes, so a dash inside a page title stays.
		return str_replace( array( "$name $separator ", " $separator $name" ), array( $name . $pipe, $pipe . $name ), $decode( wp_get_document_title() ) );
	}

	private static function url() {
		if ( is_front_page() ) {
			return home_url( '/' );
		}
		if ( is_singular() ) {
			return (string) wp_get_canonical_url( get_queried_object_id() );
		}
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
		$base = (string) wp_parse_url( home_url(), PHP_URL_PATH );
		if ( '' !== $base && 0 === strpos( $path, $base ) ) {
			$path = substr( $path, strlen( $base ) );
		}
		return home_url( '/' . ltrim( $path, '/' ) );
	}

	private static function image() {
		// The News page is a page too, and it has its own photo. A home page that lists posts has no ID.
		$post_id = is_singular() || is_home() ? (int) get_queried_object_id() : 0;
		$id      = $post_id ? (int) get_post_thumbnail_id( $post_id ) : 0;
		$image   = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
		if ( $image ) {
			$image = array(
				'url'    => $image[0],
				'width'  => $image[1],
				'height' => $image[2],
				'alt'    => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			);
		} else {
			/**
			 * The picture for pages without a featured image.
			 *
			 * @param array $image Keys url, width, height, and alt. Empty for no picture.
			 */
			$image = (array) apply_filters( 'link_previews_fallback_image', array() );
		}
		/**
		 * The picture for any page, for a theme that makes its own.
		 *
		 * @param array  $image       Keys url, width, height, and alt. Empty for no picture.
		 * @param int    $post_id     The post, or 0 for a page that isn't one.
		 * @param string $description The summary printed with the picture.
		 */
		$image = (array) apply_filters( 'link_previews_image', $image, $post_id, self::description() );
		if ( empty( $image['url'] ) ) {
			return array();
		}
		return array(
			'og:image'        => $image['url'],
			'og:image:width'  => $image['width'] ?? '',
			'og:image:height' => $image['height'] ?? '',
			'og:image:alt'    => $image['alt'] ?? '',
		);
	}
}
Link_Previews::init();
