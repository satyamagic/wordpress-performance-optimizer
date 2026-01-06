<?php
/**
 * Performance Diagnostics
 *
 * Provides diagnostic information and statistics about site performance
 * and optimization status.
 *
 * @package PerformanceOptimizer
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PerfOpt_Diagnostics
 *
 * Collects and displays performance diagnostics.
 */
class PerfOpt_Diagnostics {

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
	}

	/**
	 * Get performance statistics.
	 *
	 * Returns an array of key performance metrics and optimization status.
	 *
	 * @return array Performance statistics.
	 */
	public function get_stats() {
		return array(
			'scripts_count'         => $this->count_enqueued_scripts(),
			'styles_count'          => $this->count_enqueued_styles(),
			'optimizations_active'  => $this->count_active_optimizations(),
			'db_size'               => $this->get_database_size_formatted(),
			'cleanable_items'       => $this->get_cleanable_items_count(),
			'php_version'           => PHP_VERSION,
			'wp_version'            => get_bloginfo( 'version' ),
			'active_plugins'        => $this->count_active_plugins(),
			'theme'                 => $this->get_active_theme(),
		);
	}

	/**
	 * Count enqueued scripts on the frontend.
	 *
	 * @return int Number of enqueued scripts.
	 */
	private function count_enqueued_scripts() {
		// This is called in admin, so we need to simulate frontend.
		// For accurate count, we'd need to check on actual frontend page.
		// For now, return an approximate count.

		// Switch to frontend context temporarily.
		$was_admin = is_admin();
		if ( $was_admin ) {
			// Can't accurately count frontend scripts from admin.
			// Return estimated count or run a quick frontend check.
			return $this->get_approximate_script_count();
		}

		global $wp_scripts;
		if ( ! isset( $wp_scripts->queue ) ) {
			return 0;
		}

		return count( $wp_scripts->queue );
	}

	/**
	 * Get approximate script count.
	 *
	 * Returns an estimate of frontend scripts when called from admin.
	 *
	 * @return int Approximate script count.
	 */
	private function get_approximate_script_count() {
		// Store last known count in transient.
		$count = get_transient( 'perfopt_script_count' );
		if ( false !== $count ) {
			return (int) $count;
		}

		// Default estimate for a typical WordPress site.
		return 8;
	}

	/**
	 * Count enqueued styles on the frontend.
	 *
	 * @return int Number of enqueued styles.
	 */
	private function count_enqueued_styles() {
		// Similar to scripts, this is approximate when called from admin.
		$was_admin = is_admin();
		if ( $was_admin ) {
			return $this->get_approximate_style_count();
		}

		global $wp_styles;
		if ( ! isset( $wp_styles->queue ) ) {
			return 0;
		}

		return count( $wp_styles->queue );
	}

	/**
	 * Get approximate style count.
	 *
	 * @return int Approximate style count.
	 */
	private function get_approximate_style_count() {
		$count = get_transient( 'perfopt_style_count' );
		if ( false !== $count ) {
			return (int) $count;
		}

		// Default estimate.
		return 5;
	}

	/**
	 * Count active optimizations.
	 *
	 * @return int Number of enabled optimization features.
	 */
	private function count_active_optimizations() {
		$count = 0;

		$optimization_options = array(
			'defer_js',
			'async_js',
			'remove_jquery_migrate',
			'remove_emoji_scripts',
			'lazy_load_images',
			'clean_html_head',
			'disable_oembed',
			'remove_generator_tag',
			'enable_db_cleanup',
		);

		foreach ( $optimization_options as $option ) {
			if ( ! empty( $this->options[ $option ] ) ) {
				$count++;
			}
		}

		return $count;
	}

	/**
	 * Get formatted database size.
	 *
	 * @return string Database size with unit (MB).
	 */
	private function get_database_size_formatted() {
		$cleaner = new PerfOpt_Database_Cleaner( $this->options );
		$size    = $cleaner->get_database_size();

		if ( $size >= 1000 ) {
			return round( $size / 1024, 2 ) . ' GB';
		}

		return $size . ' MB';
	}

	/**
	 * Get count of items that can be cleaned from database.
	 *
	 * @return int Total cleanable items.
	 */
	private function get_cleanable_items_count() {
		$cleaner = new PerfOpt_Database_Cleaner( $this->options );
		$counts  = $cleaner->get_cleanable_counts();

		return array_sum( $counts );
	}

	/**
	 * Count active plugins.
	 *
	 * @return int Number of active plugins.
	 */
	private function count_active_plugins() {
		$active_plugins = get_option( 'active_plugins', array() );
		return count( $active_plugins );
	}

	/**
	 * Get active theme information.
	 *
	 * @return string Theme name and version.
	 */
	private function get_active_theme() {
		$theme = wp_get_theme();
		return $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' );
	}

	/**
	 * Get Core Web Vitals recommendations.
	 *
	 * Returns an array of recommendations for improving Core Web Vitals.
	 *
	 * @return array Recommendations.
	 */
	public function get_cwv_recommendations() {
		$recommendations = array();

		// LCP (Largest Contentful Paint) recommendations.
		if ( empty( $this->options['lazy_load_images'] ) ) {
			$recommendations[] = array(
				'metric' => 'LCP',
				'title'  => __( 'Enable Lazy Loading', 'performance-optimizer' ),
				'desc'   => __( 'Lazy loading images can improve LCP by reducing initial page load.', 'performance-optimizer' ),
			);
		}

		if ( empty( $this->options['defer_js'] ) ) {
			$recommendations[] = array(
				'metric' => 'LCP',
				'title'  => __( 'Defer JavaScript', 'performance-optimizer' ),
				'desc'   => __( 'Deferring JS prevents render-blocking and improves LCP.', 'performance-optimizer' ),
			);
		}

		// FID (First Input Delay) recommendations.
		if ( empty( $this->options['remove_jquery_migrate'] ) ) {
			$recommendations[] = array(
				'metric' => 'FID',
				'title'  => __( 'Remove jQuery Migrate', 'performance-optimizer' ),
				'desc'   => __( 'Removing unnecessary scripts improves JavaScript execution time.', 'performance-optimizer' ),
			);
		}

		// CLS (Cumulative Layout Shift) recommendations.
		$recommendations[] = array(
			'metric' => 'CLS',
			'title'  => __( 'Ensure Images Have Dimensions', 'performance-optimizer' ),
			'desc'   => __( 'Always specify width and height attributes on images.', 'performance-optimizer' ),
		);

		// TBT (Total Blocking Time) recommendations.
		if ( ! empty( $this->options['remove_emoji_scripts'] ) ) {
			// Good!
		} else {
			$recommendations[] = array(
				'metric' => 'TBT',
				'title'  => __( 'Remove Emoji Scripts', 'performance-optimizer' ),
				'desc'   => __( 'Emoji detection scripts add unnecessary JavaScript execution.', 'performance-optimizer' ),
			);
		}

		return $recommendations;
	}

	/**
	 * Get server information.
	 *
	 * @return array Server details.
	 */
	public function get_server_info() {
		global $wpdb;

		return array(
			'php_version'        => PHP_VERSION,
			'mysql_version'      => $wpdb->db_version(),
			'server_software'    => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : 'Unknown',
			'max_execution_time' => ini_get( 'max_execution_time' ),
			'memory_limit'       => ini_get( 'memory_limit' ),
			'upload_max_size'    => ini_get( 'upload_max_filesize' ),
			'post_max_size'      => ini_get( 'post_max_size' ),
		);
	}

	/**
	 * Check if caching is enabled.
	 *
	 * Detects common caching plugins and server-level caching.
	 *
	 * @return array Caching status.
	 */
	public function check_caching_status() {
		$status = array(
			'object_cache'   => false,
			'page_cache'     => false,
			'cache_plugins'  => array(),
		);

		// Check for object caching (Redis, Memcached, etc.).
		if ( wp_using_ext_object_cache() ) {
			$status['object_cache'] = true;
		}

		// Check for common caching plugins.
		$cache_plugins = array(
			'w3-total-cache/w3-total-cache.php'       => 'W3 Total Cache',
			'wp-super-cache/wp-cache.php'             => 'WP Super Cache',
			'wp-fastest-cache/wpFastestCache.php'     => 'WP Fastest Cache',
			'litespeed-cache/litespeed-cache.php'     => 'LiteSpeed Cache',
			'wp-rocket/wp-rocket.php'                 => 'WP Rocket',
			'autoptimize/autoptimize.php'             => 'Autoptimize',
			'wp-optimize/wp-optimize.php'             => 'WP-Optimize',
		);

		foreach ( $cache_plugins as $plugin_path => $plugin_name ) {
			if ( is_plugin_active( $plugin_path ) ) {
				$status['cache_plugins'][] = $plugin_name;
				$status['page_cache']      = true;
			}
		}

		return $status;
	}

	/**
	 * Get optimization score.
	 *
	 * Calculates a simple optimization score based on enabled features.
	 *
	 * @return int Score out of 100.
	 */
	public function get_optimization_score() {
		$total_optimizations   = 9; // Total number of optimization options.
		$active_optimizations  = $this->count_active_optimizations();

		// Calculate percentage.
		$score = ( $active_optimizations / $total_optimizations ) * 100;

		return round( $score );
	}

	/**
	 * Export diagnostics data.
	 *
	 * Exports all diagnostic information for debugging or support.
	 *
	 * @return array Complete diagnostics data.
	 */
	public function export_diagnostics() {
		return array(
			'stats'           => $this->get_stats(),
			'server_info'     => $this->get_server_info(),
			'caching_status'  => $this->check_caching_status(),
			'options'         => $this->options,
			'score'           => $this->get_optimization_score(),
			'recommendations' => $this->get_cwv_recommendations(),
			'timestamp'       => current_time( 'mysql' ),
		);
	}
}
