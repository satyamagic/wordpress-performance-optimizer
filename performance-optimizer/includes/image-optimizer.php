<?php
/**
 * Image Optimizer
 *
 * Handles image optimization including lazy loading and emoji removal.
 * Focuses on improving Largest Contentful Paint (LCP) metrics.
 *
 * @package PerformanceOptimizer
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PerfOpt_Image_Optimizer
 *
 * Optimizes image loading and removes unnecessary image-related scripts.
 */
class PerfOpt_Image_Optimizer {

	/**
	 * Plugin options.
	 *
	 * @var array
	 */
	private $options;

	/**
	 * Constructor.
	 *
	 * @param array $options Plugin options.
	 */
	public function __construct( $options ) {
		$this->options = $options;

		// Enable native lazy loading enhancements.
		if ( ! empty( $options['lazy_load_images'] ) ) {
			add_filter( 'wp_lazy_loading_enabled', array( $this, 'enable_lazy_loading' ), 10, 2 );
			add_filter( 'wp_img_tag_add_loading_attr', array( $this, 'add_loading_attribute' ), 10, 3 );
		}

		// Remove emoji scripts and styles.
		if ( ! empty( $options['remove_emoji_scripts'] ) ) {
			$this->remove_emoji_scripts();
		}

		// Add fetchpriority attribute to LCP images.
		add_filter( 'wp_img_tag_add_loading_attr', array( $this, 'add_fetchpriority_attribute' ), 10, 3 );
	}

	/**
	 * Enable lazy loading for images and iframes.
	 *
	 * WordPress has native lazy loading support since 5.5.
	 * This method ensures it's enabled and working correctly.
	 *
	 * @param bool   $default  Default lazy loading value.
	 * @param string $tag_name Tag name (img or iframe).
	 * @return bool
	 */
	public function enable_lazy_loading( $default, $tag_name ) {
		// Enable for images and iframes.
		if ( 'img' === $tag_name || 'iframe' === $tag_name ) {
			return true;
		}

		return $default;
	}

	/**
	 * Add loading="lazy" attribute to images.
	 *
	 * Ensures the loading attribute is added to images in content.
	 * WordPress handles this automatically for most images, but this provides
	 * additional control and consistency.
	 *
	 * @param string $value   The 'loading' attribute value.
	 * @param string $image   The HTML img tag.
	 * @param string $context Context for the image (the_content, widget_text, etc.).
	 * @return string
	 */
	public function add_loading_attribute( $value, $image, $context ) {
		// Don't lazy-load if in admin area.
		if ( is_admin() ) {
			return $value;
		}

		// Don't lazy-load the first image (likely LCP element).
		static $first_image = true;
		if ( 'the_content' === $context && $first_image ) {
			$first_image = false;
			return false; // Don't add loading attribute to first content image.
		}

		// Add lazy loading for subsequent images.
		return 'lazy';
	}

	/**
	 * Add fetchpriority="high" to LCP images.
	 *
	 * The first content image is often the LCP element.
	 * Adding fetchpriority="high" tells the browser to prioritize loading it.
	 *
	 * @param string $value   The 'loading' attribute value.
	 * @param string $image   The HTML img tag.
	 * @param string $context Context for the image.
	 * @return string
	 */
	public function add_fetchpriority_attribute( $value, $image, $context ) {
		// Only for content images.
		if ( 'the_content' !== $context ) {
			return $value;
		}

		// Add to first image only.
		static $first_image_priority = true;
		if ( $first_image_priority ) {
			$first_image_priority = false;

			// Add fetchpriority="high" to the image tag.
			add_filter( 'the_content', array( $this, 'add_fetchpriority_to_first_image' ), 10 );
		}

		return $value;
	}

	/**
	 * Add fetchpriority attribute to the first image in content.
	 *
	 * @param string $content Post content.
	 * @return string Modified content.
	 */
	public function add_fetchpriority_to_first_image( $content ) {
		// Remove this filter after first run.
		remove_filter( 'the_content', array( $this, 'add_fetchpriority_to_first_image' ), 10 );

		// Find first img tag.
		$pattern = '/<img([^>]*)>/i';
		if ( preg_match( $pattern, $content, $matches ) ) {
			$img_tag     = $matches[0];
			$img_attrs   = $matches[1];

			// Don't add if already has fetchpriority.
			if ( strpos( $img_attrs, 'fetchpriority' ) !== false ) {
				return $content;
			}

			// Add fetchpriority="high" and remove loading="lazy" from first image.
			$new_img_tag = str_replace( '<img', '<img fetchpriority="high"', $img_tag );
			$new_img_tag = str_replace( ' loading="lazy"', '', $new_img_tag );

			// Replace in content.
			$content = str_replace( $img_tag, $new_img_tag, $content );
		}

		return $content;
	}

	/**
	 * Remove WordPress emoji scripts and styles.
	 *
	 * WordPress includes emoji detection scripts by default, which add
	 * unnecessary HTTP requests and JavaScript execution.
	 * Modern browsers support emojis natively, so these scripts are rarely needed.
	 */
	private function remove_emoji_scripts() {
		// Remove emoji detection script from frontend.
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );

		// Remove emoji script from admin area.
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );

		// Remove emoji from feeds.
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );

		// Remove emoji from emails.
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

		// Remove TinyMCE emoji plugin.
		add_filter( 'tiny_mce_plugins', array( $this, 'disable_tinymce_emoji' ) );

		// Remove emoji DNS prefetch.
		add_filter( 'wp_resource_hints', array( $this, 'remove_emoji_dns_prefetch' ), 10, 2 );
	}

	/**
	 * Remove emoji plugin from TinyMCE.
	 *
	 * @param array $plugins TinyMCE plugins.
	 * @return array Modified plugins array.
	 */
	public function disable_tinymce_emoji( $plugins ) {
		if ( is_array( $plugins ) ) {
			return array_diff( $plugins, array( 'wpemoji' ) );
		}

		return $plugins;
	}

	/**
	 * Remove emoji DNS prefetch from resource hints.
	 *
	 * @param array  $urls          URLs to prefetch.
	 * @param string $relation_type Relation type (dns-prefetch, preconnect, etc.).
	 * @return array Modified URLs array.
	 */
	public function remove_emoji_dns_prefetch( $urls, $relation_type ) {
		if ( 'dns-prefetch' === $relation_type ) {
			// Remove s.w.org (WordPress emoji CDN).
			$emoji_svg_url = apply_filters( 'emoji_svg_url', 'https://s.w.org/images/core/emoji/2/svg/' );

			$urls = array_filter(
				$urls,
				function ( $url ) use ( $emoji_svg_url ) {
					return strpos( $url, $emoji_svg_url ) === false;
				}
			);
		}

		return $urls;
	}

	/**
	 * Add width and height attributes to images.
	 *
	 * Prevents Cumulative Layout Shift (CLS) by ensuring browsers
	 * reserve space for images before they load.
	 *
	 * Note: WordPress handles this automatically since 5.5, but this
	 * method can be used for additional control if needed.
	 *
	 * @param string $html    Image HTML.
	 * @param int    $post_id Post ID.
	 * @param int    $img_id  Image attachment ID.
	 * @return string Modified image HTML.
	 */
	public function add_image_dimensions( $html, $post_id, $img_id ) {
		// Get image metadata.
		$meta = wp_get_attachment_metadata( $img_id );

		if ( ! $meta ) {
			return $html;
		}

		// Check if width and height are already set.
		if ( strpos( $html, 'width=' ) !== false && strpos( $html, 'height=' ) !== false ) {
			return $html;
		}

		// Add width and height.
		if ( isset( $meta['width'] ) && isset( $meta['height'] ) ) {
			$html = str_replace(
				'<img',
				sprintf( '<img width="%d" height="%d"', $meta['width'], $meta['height'] ),
				$html
			);
		}

		return $html;
	}

	/**
	 * Optimize image quality for uploads.
	 *
	 * WordPress default JPEG quality is 82. This method allows customization.
	 * Lower quality = smaller file size, but may reduce image quality.
	 *
	 * @param int    $quality Image quality (0-100).
	 * @param string $context Context (usually 'image_resize').
	 * @return int Modified quality value.
	 */
	public function optimize_image_quality( $quality, $context ) {
		// You can customize this based on options.
		// For now, we return WordPress default (82).
		// Lower values like 75 or 80 can significantly reduce file size.
		return 82;
	}
}
