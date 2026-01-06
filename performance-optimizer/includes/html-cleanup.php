<?php
/**
 * HTML Cleanup
 *
 * Removes unnecessary HTML elements from WordPress output to reduce
 * page weight and improve performance.
 *
 * @package PerformanceOptimizer
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PerfOpt_HTML_Cleanup
 *
 * Cleans up WordPress HTML output by removing unnecessary tags and links.
 */
class PerfOpt_HTML_Cleanup {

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

		// Clean HTML head.
		if ( ! empty( $options['clean_html_head'] ) ) {
			$this->clean_html_head();
		}

		// Disable oEmbed.
		if ( ! empty( $options['disable_oembed'] ) ) {
			$this->disable_oembed();
		}

		// Remove generator tag.
		if ( ! empty( $options['remove_generator_tag'] ) ) {
			$this->remove_generator_tag();
		}
	}

	/**
	 * Clean HTML head section.
	 *
	 * Removes various unnecessary meta tags and links that WordPress
	 * adds to the <head> section by default.
	 */
	private function clean_html_head() {
		// Remove RSD (Really Simple Discovery) link.
		// Used by XML-RPC clients, rarely needed.
		remove_action( 'wp_head', 'rsd_link' );

		// Remove Windows Live Writer manifest link.
		// Ancient blogging tool, no longer relevant.
		remove_action( 'wp_head', 'wlwmanifest_link' );

		// Remove shortlink tag.
		// WordPress adds this for shorter post URLs, but it's rarely used.
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );

		// Remove adjacent post links (prev/next).
		// Can cause issues with SEO and pagination.
		remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head' );

		// Remove REST API link tag.
		// The REST API still works without this tag in the head.
		remove_action( 'wp_head', 'rest_output_link_wp_head' );

		// Remove oEmbed discovery links (handled separately below if option is enabled).
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );

		// Remove feed links (optional - some sites may want these).
		// Uncomment if you want to remove feed links.
		// remove_action( 'wp_head', 'feed_links', 2 );
		// remove_action( 'wp_head', 'feed_links_extra', 3 );
	}

	/**
	 * Remove WordPress generator meta tag.
	 *
	 * The generator tag exposes the WordPress version.
	 * Removing it provides a minor security improvement and reduces HTML size.
	 */
	private function remove_generator_tag() {
		// Remove from HTML head.
		remove_action( 'wp_head', 'wp_generator' );

		// Remove from RSS feeds.
		add_filter( 'the_generator', '__return_empty_string' );
	}

	/**
	 * Disable oEmbed functionality.
	 *
	 * oEmbed allows WordPress to embed content from other sites (YouTube, Twitter, etc.).
	 * If you don't use embeds, disabling this saves HTTP requests and reduces code.
	 */
	private function disable_oembed() {
		// Remove oEmbed discovery links from head.
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );

		// Remove oEmbed-specific JavaScript.
		remove_action( 'wp_head', 'wp_oembed_add_host_js' );

		// Remove REST API endpoint for oEmbed.
		add_filter( 'rest_endpoints', array( $this, 'remove_oembed_rest_endpoint' ) );

		// Disable oEmbed auto-discovery.
		add_filter( 'embed_oembed_discover', '__return_false' );

		// Remove oEmbed route from rewrite rules.
		add_filter( 'rewrite_rules_array', array( $this, 'remove_oembed_rewrite_rules' ) );

		// Remove oEmbed provider.
		remove_filter( 'oembed_dataparse', 'wp_filter_oembed_result', 10 );
	}

	/**
	 * Remove oEmbed REST API endpoint.
	 *
	 * @param array $endpoints REST API endpoints.
	 * @return array Modified endpoints.
	 */
	public function remove_oembed_rest_endpoint( $endpoints ) {
		unset( $endpoints['/oembed/1.0/embed'] );
		return $endpoints;
	}

	/**
	 * Remove oEmbed rewrite rules.
	 *
	 * @param array $rules Rewrite rules.
	 * @return array Modified rules.
	 */
	public function remove_oembed_rewrite_rules( $rules ) {
		foreach ( $rules as $rule => $rewrite ) {
			if ( strpos( $rewrite, 'embed=true' ) !== false ) {
				unset( $rules[ $rule ] );
			}
		}
		return $rules;
	}

	/**
	 * Remove query strings from static resources.
	 *
	 * Some optimization guides recommend removing query strings (?ver=1.0)
	 * from CSS/JS files for better caching. However, this can cause cache
	 * issues when files are updated.
	 *
	 * This method is provided but not enabled by default.
	 *
	 * @param string $src Resource URL.
	 * @return string Modified URL.
	 */
	public function remove_query_strings( $src ) {
		if ( strpos( $src, '?ver=' ) !== false ) {
			$src = remove_query_arg( 'ver', $src );
		}
		return $src;
	}

	/**
	 * Remove type attribute from script and style tags.
	 *
	 * HTML5 doesn't require type="text/javascript" or type="text/css".
	 * Removing these reduces HTML size slightly.
	 *
	 * @param string $tag    HTML tag.
	 * @param string $handle Script/style handle.
	 * @return string Modified tag.
	 */
	public function remove_type_attr( $tag, $handle ) {
		// Remove type='text/javascript'.
		$tag = str_replace( " type='text/javascript'", '', $tag );
		$tag = str_replace( ' type="text/javascript"', '', $tag );

		// Remove type='text/css'.
		$tag = str_replace( " type='text/css'", '', $tag );
		$tag = str_replace( ' type="text/css"', '', $tag );

		return $tag;
	}

	/**
	 * Remove WordPress version from script and style URLs.
	 *
	 * WordPress adds version numbers to enqueued assets (?ver=6.0).
	 * Some prefer to remove these for cleaner URLs, but it can impact caching.
	 *
	 * This method is provided but should be used carefully.
	 *
	 * @param string $src Asset URL.
	 * @return string Modified URL.
	 */
	public function remove_wp_version_from_assets( $src ) {
		// Only remove from WordPress core assets.
		if ( strpos( $src, ABSPATH . WPINC . '/' ) === 0 ) {
			$src = remove_query_arg( 'ver', $src );
		}
		return $src;
	}

	/**
	 * Remove DNS prefetch for s.w.org.
	 *
	 * WordPress adds a DNS prefetch for s.w.org (emoji CDN).
	 * If emojis are disabled, this prefetch is unnecessary.
	 *
	 * @param array  $urls          URLs to prefetch.
	 * @param string $relation_type Relation type.
	 * @return array Modified URLs.
	 */
	public function remove_dns_prefetch( $urls, $relation_type ) {
		if ( 'dns-prefetch' === $relation_type ) {
			// Remove s.w.org.
			$urls = array_filter(
				$urls,
				function ( $url ) {
					return strpos( $url, 's.w.org' ) === false;
				}
			);
		}
		return $urls;
	}

	/**
	 * Defer parsing of JavaScript.
	 *
	 * This is a helper method that can be used to add defer attribute
	 * to specific scripts. The main defer functionality is in asset-optimizer.php.
	 *
	 * @param string $tag    Script tag.
	 * @param string $handle Script handle.
	 * @return string Modified tag.
	 */
	public function defer_specific_scripts( $tag, $handle ) {
		// List of script handles to defer.
		$defer_scripts = array(
			'comment-reply',
			'wp-embed',
		);

		if ( in_array( $handle, $defer_scripts, true ) ) {
			return str_replace( ' src', ' defer src', $tag );
		}

		return $tag;
	}

	/**
	 * Remove default WordPress widgets.
	 *
	 * Removes built-in WordPress widgets that are rarely used.
	 * This reduces the widget selection clutter in the admin.
	 *
	 * Note: This affects the admin area, not frontend performance.
	 */
	public function remove_default_widgets() {
		unregister_widget( 'WP_Widget_Calendar' );
		unregister_widget( 'WP_Widget_Meta' );
		unregister_widget( 'WP_Widget_Search' );
		unregister_widget( 'WP_Widget_Recent_Comments' );
		unregister_widget( 'WP_Widget_RSS' );
		unregister_widget( 'WP_Widget_Tag_Cloud' );
	}

	/**
	 * Clean up body class.
	 *
	 * WordPress adds many classes to the body tag. This method allows
	 * filtering out unnecessary ones to reduce HTML size.
	 *
	 * @param array $classes Body classes.
	 * @return array Filtered classes.
	 */
	public function clean_body_class( $classes ) {
		// Remove classes you don't need.
		$remove_classes = array(
			'home',
			'blog',
			'admin-bar',
			'customize-support',
		);

		// Allow filtering the list of classes to remove.
		$remove_classes = apply_filters( 'perfopt_remove_body_classes', $remove_classes );

		// Remove unwanted classes.
		$classes = array_diff( $classes, $remove_classes );

		return $classes;
	}

	/**
	 * Remove WordPress REST API links from HTTP headers.
	 *
	 * WordPress adds REST API links to HTTP headers.
	 * If you're not using the REST API publicly, these can be removed.
	 */
	public function remove_rest_api_links() {
		remove_action( 'xmlrpc_rsd_apis', 'rest_output_rsd' );
		remove_action( 'wp_head', 'rest_output_link_wp_head' );
		remove_action( 'template_redirect', 'rest_output_link_header', 11 );
	}

	/**
	 * Disable XML-RPC.
	 *
	 * XML-RPC is an older API for WordPress that's often targeted by attacks.
	 * Most modern sites don't need it.
	 *
	 * @param bool $enabled Whether XML-RPC is enabled.
	 * @return bool
	 */
	public function disable_xmlrpc( $enabled ) {
		return false;
	}

	/**
	 * Remove WordPress version from RSS feeds.
	 *
	 * @return string Empty string.
	 */
	public function remove_version_from_rss() {
		return '';
	}
}
