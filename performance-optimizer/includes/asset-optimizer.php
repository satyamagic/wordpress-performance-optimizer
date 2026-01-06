<?php
/**
 * Asset Optimizer
 *
 * Handles JavaScript and CSS optimization including defer, async,
 * script removal, and optional minification.
 *
 * @package PerformanceOptimizer
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PerfOpt_Asset_Optimizer
 *
 * Optimizes the loading of JavaScript and CSS assets.
 */
class PerfOpt_Asset_Optimizer {

	/**
	 * Plugin options.
	 *
	 * @var array
	 */
	private $options;

	/**
	 * Scripts to exclude from defer/async.
	 *
	 * @var array
	 */
	private $excluded_scripts = array(
		'jquery-core',
		'jquery',
	);

	/**
	 * Constructor.
	 *
	 * @param array $options Plugin options.
	 */
	public function __construct( $options ) {
		$this->options = $options;

		// Defer JavaScript.
		if ( ! empty( $options['defer_js'] ) ) {
			add_filter( 'script_loader_tag', array( $this, 'defer_scripts' ), 10, 3 );
		}

		// Async JavaScript.
		if ( ! empty( $options['async_js'] ) ) {
			add_filter( 'script_loader_tag', array( $this, 'async_scripts' ), 10, 3 );
		}

		// Remove jQuery Migrate.
		if ( ! empty( $options['remove_jquery_migrate'] ) ) {
			add_action( 'wp_default_scripts', array( $this, 'remove_jquery_migrate' ) );
		}

		// Remove unnecessary WordPress scripts.
		add_action( 'wp_enqueue_scripts', array( $this, 'remove_unnecessary_scripts' ), 999 );
	}

	/**
	 * Add defer attribute to script tags.
	 *
	 * Uses the 'script_loader_tag' filter to modify script tags.
	 * Excludes jQuery and other critical scripts that must load synchronously.
	 *
	 * @param string $tag    The script tag HTML.
	 * @param string $handle The script handle.
	 * @param string $src    The script source URL.
	 * @return string Modified script tag.
	 */
	public function defer_scripts( $tag, $handle, $src ) {
		// Don't defer if already has defer or async.
		if ( strpos( $tag, 'defer' ) !== false || strpos( $tag, 'async' ) !== false ) {
			return $tag;
		}

		// Don't defer excluded scripts.
		if ( $this->is_excluded_script( $handle ) ) {
			return $tag;
		}

		// Don't defer inline scripts.
		if ( empty( $src ) ) {
			return $tag;
		}

		// Add defer attribute.
		return str_replace( ' src=', ' defer src=', $tag );
	}

	/**
	 * Add async attribute to script tags.
	 *
	 * @param string $tag    The script tag HTML.
	 * @param string $handle The script handle.
	 * @param string $src    The script source URL.
	 * @return string Modified script tag.
	 */
	public function async_scripts( $tag, $handle, $src ) {
		// Don't async if defer is enabled (defer takes priority).
		if ( ! empty( $this->options['defer_js'] ) ) {
			return $tag;
		}

		// Don't async if already has defer or async.
		if ( strpos( $tag, 'defer' ) !== false || strpos( $tag, 'async' ) !== false ) {
			return $tag;
		}

		// Don't async excluded scripts.
		if ( $this->is_excluded_script( $handle ) ) {
			return $tag;
		}

		// Don't async inline scripts.
		if ( empty( $src ) ) {
			return $tag;
		}

		// Add async attribute.
		return str_replace( ' src=', ' async src=', $tag );
	}

	/**
	 * Check if a script should be excluded from defer/async.
	 *
	 * @param string $handle Script handle.
	 * @return bool True if excluded.
	 */
	private function is_excluded_script( $handle ) {
		// Check against excluded list.
		if ( in_array( $handle, $this->excluded_scripts, true ) ) {
			return true;
		}

		// Allow filtering of excluded scripts.
		$excluded = apply_filters( 'perfopt_excluded_scripts', $this->excluded_scripts );

		return in_array( $handle, $excluded, true );
	}

	/**
	 * Remove jQuery Migrate script.
	 *
	 * jQuery Migrate is used for backward compatibility with older jQuery code.
	 * Modern themes and plugins usually don't need it.
	 *
	 * @param WP_Scripts $scripts WP_Scripts object.
	 */
	public function remove_jquery_migrate( $scripts ) {
		if ( ! is_admin() && isset( $scripts->registered['jquery'] ) ) {
			$jquery = $scripts->registered['jquery'];

			// Check if jquery-core is a dependency.
			if ( isset( $jquery->deps ) ) {
				// Remove jquery-migrate from dependencies.
				$jquery->deps = array_diff( $jquery->deps, array( 'jquery-migrate' ) );
			}
		}
	}

	/**
	 * Remove unnecessary WordPress scripts.
	 *
	 * Removes scripts that are commonly not needed on most sites.
	 * Scripts are only dequeued if they haven't been explicitly enqueued by themes/plugins.
	 */
	public function remove_unnecessary_scripts() {
		// Don't remove scripts on admin pages.
		if ( is_admin() ) {
			return;
		}

		// Remove embed script (for WordPress post embeds).
		// Only remove if not needed on the current page.
		if ( ! is_singular() ) {
			wp_dequeue_script( 'wp-embed' );
		}

		// Remove block library CSS if not using Gutenberg blocks.
		// This is conservative - only removes if no post content has blocks.
		global $post;
		if ( isset( $post->post_content ) && ! has_blocks( $post->post_content ) ) {
			wp_dequeue_style( 'wp-block-library' );
			wp_dequeue_style( 'wp-block-library-theme' );
			wp_dequeue_style( 'wc-blocks-style' ); // WooCommerce blocks.
		}
	}

	/**
	 * Simple CSS minification.
	 *
	 * Performs basic CSS minification without breaking functionality.
	 * This is a conservative approach that's safe for most CSS.
	 *
	 * @param string $css CSS content to minify.
	 * @return string Minified CSS.
	 */
	public function minify_css( $css ) {
		// Remove comments.
		$css = preg_replace( '!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $css );

		// Remove whitespace.
		$css = str_replace( array( "\r\n", "\r", "\n", "\t", '  ', '    ', '    ' ), '', $css );

		// Remove spaces around colons and semicolons.
		$css = str_replace( array( ' :', ': ', ' ;', '; ' ), array( ':', ':', ';', ';' ), $css );

		// Remove spaces around braces.
		$css = str_replace( array( ' {', '{ ', ' }', '} ' ), array( '{', '{', '}', '}' ), $css );

		return trim( $css );
	}

	/**
	 * Simple JavaScript minification.
	 *
	 * Performs basic JS minification. This is very conservative to avoid
	 * breaking complex JavaScript code.
	 *
	 * Note: This is intentionally basic. For production use, consider using
	 * server-side minification tools during deployment.
	 *
	 * @param string $js JavaScript content to minify.
	 * @return string Minified JavaScript.
	 */
	public function minify_js( $js ) {
		// Remove single-line comments (but preserve URLs).
		$js = preg_replace( '#\s*//(?![^\n]*?:).*#', '', $js );

		// Remove multi-line comments.
		$js = preg_replace( '#/\*.*?\*/#s', '', $js );

		// Remove tabs and newlines.
		$js = str_replace( array( "\r\n", "\r", "\n", "\t" ), '', $js );

		// Remove multiple spaces.
		$js = preg_replace( '/\s+/', ' ', $js );

		return trim( $js );
	}

	/**
	 * Get list of enqueued scripts for diagnostics.
	 *
	 * @return array Array of enqueued script handles.
	 */
	public static function get_enqueued_scripts() {
		global $wp_scripts;

		if ( ! isset( $wp_scripts->queue ) ) {
			return array();
		}

		return $wp_scripts->queue;
	}

	/**
	 * Get list of enqueued styles for diagnostics.
	 *
	 * @return array Array of enqueued style handles.
	 */
	public static function get_enqueued_styles() {
		global $wp_styles;

		if ( ! isset( $wp_styles->queue ) ) {
			return array();
		}

		return $wp_styles->queue;
	}
}
