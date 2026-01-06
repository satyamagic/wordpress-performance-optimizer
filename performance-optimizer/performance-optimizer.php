<?php
/**
 * Plugin Name: Performance Optimizer
 * Plugin URI: https://github.com/satyanagara/performance-optimizer
 * Description: Lightweight WordPress performance optimization plugin focused on Core Web Vitals, asset optimization, and database hygiene.
 * Version: 1.0.0
 * Author: Satya Nagara
 * Author URI: https://github.com/satyanagara
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: performance-optimizer
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 *
 * @package PerformanceOptimizer
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'PERFOPT_VERSION', '1.0.0' );
define( 'PERFOPT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PERFOPT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PERFOPT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class - Performance Optimizer
 *
 * Initializes all plugin components and manages the lifecycle of the plugin.
 * This class follows the singleton pattern to ensure only one instance exists.
 */
class Performance_Optimizer {

	/**
	 * Single instance of the plugin.
	 *
	 * @var Performance_Optimizer|null
	 */
	private static $instance = null;

	/**
	 * Plugin options stored in wp_options table.
	 *
	 * @var array
	 */
	private $options = array();

	/**
	 * Get the singleton instance of the plugin.
	 *
	 * @return Performance_Optimizer
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor - Initialize the plugin.
	 *
	 * Private constructor to enforce singleton pattern.
	 */
	private function __construct() {
		// Load plugin text domain for translations.
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );

		// Load plugin options.
		$this->options = get_option( 'perfopt_settings', array() );

		// Include required files.
		$this->includes();

		// Register activation and deactivation hooks.
		register_activation_hook( __FILE__, array( $this, 'activate' ) );
		register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

		// Initialize plugin components.
		add_action( 'init', array( $this, 'init' ) );
	}

	/**
	 * Load plugin text domain for internationalization.
	 *
	 * Loads translations from the /languages directory.
	 * Translation files should follow the format: performance-optimizer-{locale}.mo
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'performance-optimizer',
			false,
			dirname( PERFOPT_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Include required plugin files.
	 *
	 * Loads all component files that make up the plugin functionality.
	 * Files are organized by feature area for better maintainability.
	 */
	private function includes() {
		// Admin settings interface (only load in admin area).
		if ( is_admin() ) {
			require_once PERFOPT_PLUGIN_DIR . 'includes/admin-settings.php';
		}

		// Core optimization components.
		require_once PERFOPT_PLUGIN_DIR . 'includes/asset-optimizer.php';
		require_once PERFOPT_PLUGIN_DIR . 'includes/image-optimizer.php';
		require_once PERFOPT_PLUGIN_DIR . 'includes/database-cleaner.php';
		require_once PERFOPT_PLUGIN_DIR . 'includes/html-cleanup.php';
		require_once PERFOPT_PLUGIN_DIR . 'includes/diagnostics.php';
	}

	/**
	 * Initialize plugin components.
	 *
	 * Called on the 'init' hook to ensure WordPress is fully loaded.
	 * Initializes each optimization component based on user settings.
	 */
	public function init() {
		// Initialize admin settings interface.
		if ( is_admin() ) {
			new PerfOpt_Admin_Settings();
		}

		// Initialize frontend optimization components.
		if ( ! is_admin() ) {
			// Asset optimization (defer JS, async loading, etc.).
			new PerfOpt_Asset_Optimizer( $this->options );

			// Image optimization (lazy-loading, emoji removal).
			new PerfOpt_Image_Optimizer( $this->options );

			// HTML cleanup (remove unnecessary meta tags, oEmbed, etc.).
			new PerfOpt_HTML_Cleanup( $this->options );
		}

		// Database cleaner (works in both admin and cron contexts).
		new PerfOpt_Database_Cleaner( $this->options );

		// Diagnostics (admin only, but initialized here for consistency).
		if ( is_admin() ) {
			new PerfOpt_Diagnostics( $this->options );
		}
	}

	/**
	 * Plugin activation hook.
	 *
	 * Sets up default options and schedules database cleanup cron job.
	 * This only runs once when the plugin is first activated.
	 */
	public function activate() {
		// Set default options if they don't exist.
		$default_options = array(
			// Asset optimization defaults.
			'defer_js'              => '1',
			'remove_jquery_migrate' => '0',
			'remove_emoji_scripts'  => '1',

			// Image optimization defaults.
			'lazy_load_images'      => '1',

			// HTML cleanup defaults.
			'clean_html_head'       => '1',
			'disable_oembed'        => '1',

			// Database cleanup defaults.
			'enable_db_cleanup'     => '0',
			'cleanup_schedule'      => 'weekly',
			'cleanup_revisions'     => '1',
			'cleanup_drafts'        => '1',
			'cleanup_spam'          => '1',
			'cleanup_transients'    => '1',
		);

		// Only set defaults if options don't exist (preserve existing settings on reactivation).
		if ( ! get_option( 'perfopt_settings' ) ) {
			add_option( 'perfopt_settings', $default_options );
		}

		// Schedule database cleanup cron job.
		$this->schedule_cleanup();

		// Flush rewrite rules (just in case).
		flush_rewrite_rules();
	}

	/**
	 * Plugin deactivation hook.
	 *
	 * Cleans up scheduled cron jobs.
	 * Note: Options are preserved so settings aren't lost on deactivation.
	 */
	public function deactivate() {
		// Clear scheduled database cleanup.
		$timestamp = wp_next_scheduled( 'perfopt_database_cleanup' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'perfopt_database_cleanup' );
		}

		// Flush rewrite rules.
		flush_rewrite_rules();
	}

	/**
	 * Schedule database cleanup cron job.
	 *
	 * Sets up WP-Cron to automatically run database cleanup based on user settings.
	 * Uses WordPress's built-in cron system for reliability.
	 */
	private function schedule_cleanup() {
		$options = get_option( 'perfopt_settings', array() );

		// Only schedule if database cleanup is enabled.
		if ( empty( $options['enable_db_cleanup'] ) ) {
			return;
		}

		// Determine schedule frequency.
		$schedule = ! empty( $options['cleanup_schedule'] ) ? $options['cleanup_schedule'] : 'weekly';

		// Unschedule existing event if it exists.
		$timestamp = wp_next_scheduled( 'perfopt_database_cleanup' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'perfopt_database_cleanup' );
		}

		// Schedule new event.
		if ( ! wp_next_scheduled( 'perfopt_database_cleanup' ) ) {
			wp_schedule_event( time(), $schedule, 'perfopt_database_cleanup' );
		}
	}

	/**
	 * Get plugin options.
	 *
	 * Provides access to plugin settings for other components.
	 *
	 * @param string $key     Optional. Specific option key to retrieve.
	 * @param mixed  $default Optional. Default value if key doesn't exist.
	 * @return mixed
	 */
	public function get_option( $key = '', $default = false ) {
		if ( empty( $key ) ) {
			return $this->options;
		}

		return isset( $this->options[ $key ] ) ? $this->options[ $key ] : $default;
	}
}

/**
 * Initialize the plugin.
 *
 * Returns the singleton instance of the plugin.
 * Use this function to access plugin methods: Performance_Optimizer()->get_option().
 *
 * @return Performance_Optimizer
 */
function Performance_Optimizer() {
	return Performance_Optimizer::get_instance();
}

// Start the plugin.
Performance_Optimizer();
