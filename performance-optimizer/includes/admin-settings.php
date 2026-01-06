<?php
/**
 * Admin Settings Interface
 *
 * Provides the settings page interface for Performance Optimizer.
 * Creates a clean, WordPress-native admin UI with proper nonce protection
 * and capability checks.
 *
 * @package PerformanceOptimizer
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PerfOpt_Admin_Settings
 *
 * Manages the plugin's settings page in WordPress admin.
 */
class PerfOpt_Admin_Settings {

	/**
	 * Constructor - Set up admin hooks.
	 */
	public function __construct() {
		// Add settings page to admin menu.
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );

		// Register settings and fields.
		add_action( 'admin_init', array( $this, 'register_settings' ) );

		// Enqueue admin styles.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		// Handle manual database cleanup AJAX request.
		add_action( 'wp_ajax_perfopt_manual_cleanup', array( $this, 'handle_manual_cleanup' ) );

		// Add settings link on plugins page.
		add_filter( 'plugin_action_links_' . PERFOPT_PLUGIN_BASENAME, array( $this, 'add_settings_link' ) );
	}

	/**
	 * Add settings page to WordPress admin menu.
	 *
	 * Adds the page under Settings menu for easier discovery.
	 */
	public function add_settings_page() {
		add_options_page(
			__( 'Performance Optimizer Settings', 'performance-optimizer' ),
			__( 'Performance Optimizer', 'performance-optimizer' ),
			'manage_options',
			'performance-optimizer',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register plugin settings with WordPress Settings API.
	 *
	 * Uses WordPress's built-in settings system for security and validation.
	 */
	public function register_settings() {
		// Register the main settings option.
		register_setting(
			'perfopt_settings_group',
			'perfopt_settings',
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
			)
		);
	}

	/**
	 * Sanitize and validate settings before saving.
	 *
	 * @param array $input Raw input from the settings form.
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// Checkbox fields (convert to 0 or 1).
		$checkbox_fields = array(
			'defer_js',
			'async_js',
			'remove_jquery_migrate',
			'remove_emoji_scripts',
			'minify_css',
			'minify_js',
			'lazy_load_images',
			'clean_html_head',
			'disable_oembed',
			'remove_generator_tag',
			'enable_db_cleanup',
			'cleanup_revisions',
			'cleanup_drafts',
			'cleanup_spam',
			'cleanup_transients',
		);

		foreach ( $checkbox_fields as $field ) {
			$sanitized[ $field ] = ! empty( $input[ $field ] ) ? '1' : '0';
		}

		// Select field for cleanup schedule.
		$allowed_schedules = array( 'daily', 'weekly', 'monthly' );
		if ( ! empty( $input['cleanup_schedule'] ) && in_array( $input['cleanup_schedule'], $allowed_schedules, true ) ) {
			$sanitized['cleanup_schedule'] = sanitize_text_field( $input['cleanup_schedule'] );
		} else {
			$sanitized['cleanup_schedule'] = 'weekly';
		}

		// If database cleanup settings changed, reschedule cron.
		$old_settings = get_option( 'perfopt_settings', array() );
		if ( $sanitized['enable_db_cleanup'] !== ( $old_settings['enable_db_cleanup'] ?? '0' ) ||
			 $sanitized['cleanup_schedule'] !== ( $old_settings['cleanup_schedule'] ?? 'weekly' ) ) {
			$this->reschedule_cleanup( $sanitized );
		}

		return $sanitized;
	}

	/**
	 * Reschedule database cleanup cron job.
	 *
	 * @param array $settings Plugin settings.
	 */
	private function reschedule_cleanup( $settings ) {
		// Clear existing schedule.
		$timestamp = wp_next_scheduled( 'perfopt_database_cleanup' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'perfopt_database_cleanup' );
		}

		// Schedule new event if cleanup is enabled.
		if ( ! empty( $settings['enable_db_cleanup'] ) ) {
			$schedule = ! empty( $settings['cleanup_schedule'] ) ? $settings['cleanup_schedule'] : 'weekly';
			wp_schedule_event( time(), $schedule, 'perfopt_database_cleanup' );
		}
	}

	/**
	 * Enqueue admin stylesheets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		// Only load on our settings page.
		if ( 'settings_page_performance-optimizer' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'perfopt-admin',
			PERFOPT_PLUGIN_URL . 'assets/admin.css',
			array(),
			PERFOPT_VERSION
		);
	}

	/**
	 * Add Settings link to plugins page.
	 *
	 * @param array $links Existing plugin action links.
	 * @return array Modified links.
	 */
	public function add_settings_link( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			admin_url( 'options-general.php?page=performance-optimizer' ),
			__( 'Settings', 'performance-optimizer' )
		);

		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Render the settings page HTML.
	 */
	public function render_settings_page() {
		// Check user permissions.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'performance-optimizer' ) );
		}

		// Get current settings.
		$options = get_option( 'perfopt_settings', array() );
		?>
		<div class="wrap perfopt-settings">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Configure performance optimizations for your WordPress site. Enable features carefully and test thoroughly.', 'performance-optimizer' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php
				settings_fields( 'perfopt_settings_group' );
				?>

				<!-- Asset Optimization Section -->
				<div class="perfopt-section">
					<h2><?php esc_html_e( 'Asset Optimization', 'performance-optimizer' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Optimize how JavaScript and CSS files are loaded to improve page load speed.', 'performance-optimizer' ); ?>
					</p>

					<table class="form-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Defer JavaScript', 'performance-optimizer' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="perfopt_settings[defer_js]" value="1" <?php checked( $options['defer_js'] ?? '0', '1' ); ?> />
									<?php esc_html_e( 'Defer non-critical JavaScript to improve render time', 'performance-optimizer' ); ?>
								</label>
								<p class="description">
									<?php esc_html_e( 'Recommended. Prevents JavaScript from blocking page rendering.', 'performance-optimizer' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Async JavaScript', 'performance-optimizer' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="perfopt_settings[async_js]" value="1" <?php checked( $options['async_js'] ?? '0', '1' ); ?> />
									<?php esc_html_e( 'Load JavaScript files asynchronously', 'performance-optimizer' ); ?>
								</label>
								<p class="description">
									<?php esc_html_e( 'Use with caution. May cause issues with scripts that depend on load order.', 'performance-optimizer' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Remove jQuery Migrate', 'performance-optimizer' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="perfopt_settings[remove_jquery_migrate]" value="1" <?php checked( $options['remove_jquery_migrate'] ?? '0', '1' ); ?> />
									<?php esc_html_e( 'Remove jQuery Migrate script', 'performance-optimizer' ); ?>
								</label>
								<p class="description">
									<?php esc_html_e( 'Test carefully. Some older themes and plugins may need jQuery Migrate.', 'performance-optimizer' ); ?>
								</p>
							</td>
						</tr>
					</table>
				</div>

				<!-- Image Optimization Section -->
				<div class="perfopt-section">
					<h2><?php esc_html_e( 'Image Optimization', 'performance-optimizer' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Optimize image loading to improve Largest Contentful Paint (LCP).', 'performance-optimizer' ); ?>
					</p>

					<table class="form-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Lazy Load Images', 'performance-optimizer' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="perfopt_settings[lazy_load_images]" value="1" <?php checked( $options['lazy_load_images'] ?? '0', '1' ); ?> />
									<?php esc_html_e( 'Enable native lazy loading for images', 'performance-optimizer' ); ?>
								</label>
								<p class="description">
									<?php esc_html_e( 'Recommended. Uses browser-native lazy loading (loading="lazy" attribute).', 'performance-optimizer' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Remove Emoji Scripts', 'performance-optimizer' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="perfopt_settings[remove_emoji_scripts]" value="1" <?php checked( $options['remove_emoji_scripts'] ?? '0', '1' ); ?> />
									<?php esc_html_e( 'Disable WordPress emoji scripts', 'performance-optimizer' ); ?>
								</label>
								<p class="description">
									<?php esc_html_e( 'Recommended. Removes unnecessary emoji detection scripts (saves HTTP requests).', 'performance-optimizer' ); ?>
								</p>
							</td>
						</tr>
					</table>
				</div>

				<!-- HTML Optimization Section -->
				<div class="perfopt-section">
					<h2><?php esc_html_e( 'HTML Optimization', 'performance-optimizer' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Clean up WordPress HTML output to reduce page weight.', 'performance-optimizer' ); ?>
					</p>

					<table class="form-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Clean HTML Head', 'performance-optimizer' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="perfopt_settings[clean_html_head]" value="1" <?php checked( $options['clean_html_head'] ?? '0', '1' ); ?> />
									<?php esc_html_e( 'Remove unnecessary meta tags from &lt;head&gt;', 'performance-optimizer' ); ?>
								</label>
								<p class="description">
									<?php esc_html_e( 'Removes RSD link, WLW manifest, shortlink, and other unnecessary tags.', 'performance-optimizer' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Disable oEmbed', 'performance-optimizer' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="perfopt_settings[disable_oembed]" value="1" <?php checked( $options['disable_oembed'] ?? '0', '1' ); ?> />
									<?php esc_html_e( 'Disable oEmbed discovery links', 'performance-optimizer' ); ?>
								</label>
								<p class="description">
									<?php esc_html_e( 'Removes oEmbed-related code from &lt;head&gt; section.', 'performance-optimizer' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Remove Generator Tag', 'performance-optimizer' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="perfopt_settings[remove_generator_tag]" value="1" <?php checked( $options['remove_generator_tag'] ?? '0', '1' ); ?>/>
									<?php esc_html_e( 'Remove WordPress version meta tag', 'performance-optimizer' ); ?>
								</label>
								<p class="description">
									<?php esc_html_e( 'Minor security improvement and reduces HTML size.', 'performance-optimizer' ); ?>
								</p>
							</td>
						</tr>
					</table>
				</div>

				<!-- Database Optimization Section -->
				<div class="perfopt-section">
					<h2><?php esc_html_e( 'Database Optimization', 'performance-optimizer' ); ?></h2>
					<p class="description">
						<?php esc_html_e( 'Keep your database clean and optimized with automated maintenance.', 'performance-optimizer' ); ?>
					</p>

					<table class="form-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Database Cleanup', 'performance-optimizer' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="perfopt_settings[enable_db_cleanup]" value="1" <?php checked( $options['enable_db_cleanup'] ?? '0', '1' ); ?> />
									<?php esc_html_e( 'Enable scheduled database cleanup', 'performance-optimizer' ); ?>
								</label>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Cleanup Schedule', 'performance-optimizer' ); ?></th>
							<td>
								<select name="perfopt_settings[cleanup_schedule]">
									<option value="daily" <?php selected( $options['cleanup_schedule'] ?? 'weekly', 'daily' ); ?>>
										<?php esc_html_e( 'Daily', 'performance-optimizer' ); ?>
									</option>
									<option value="weekly" <?php selected( $options['cleanup_schedule'] ?? 'weekly', 'weekly' ); ?>>
										<?php esc_html_e( 'Weekly', 'performance-optimizer' ); ?>
									</option>
									<option value="monthly" <?php selected( $options['cleanup_schedule'] ?? 'weekly', 'monthly' ); ?>>
										<?php esc_html_e( 'Monthly', 'performance-optimizer' ); ?>
									</option>
								</select>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'What to Clean', 'performance-optimizer' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="perfopt_settings[cleanup_revisions]" value="1" <?php checked( $options['cleanup_revisions'] ?? '0', '1' ); ?> />
									<?php esc_html_e( 'Post revisions', 'performance-optimizer' ); ?>
								</label><br />

								<label>
									<input type="checkbox" name="perfopt_settings[cleanup_drafts]" value="1" <?php checked( $options['cleanup_drafts'] ?? '0', '1' ); ?> />
									<?php esc_html_e( 'Auto-drafts', 'performance-optimizer' ); ?>
								</label><br />

								<label>
									<input type="checkbox" name="perfopt_settings[cleanup_spam]" value="1" <?php checked( $options['cleanup_spam'] ?? '0', '1' ); ?> />
									<?php esc_html_e( 'Spam and trashed comments', 'performance-optimizer' ); ?>
								</label><br />

								<label>
									<input type="checkbox" name="perfopt_settings[cleanup_transients]" value="1" <?php checked( $options['cleanup_transients'] ?? '0', '1' ); ?> />
									<?php esc_html_e( 'Expired transients', 'performance-optimizer' ); ?>
								</label>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Manual Cleanup', 'performance-optimizer' ); ?></th>
							<td>
								<button type="button" class="button button-secondary" id="perfopt-manual-cleanup">
									<?php esc_html_e( 'Clean Database Now', 'performance-optimizer' ); ?>
								</button>
								<span id="perfopt-cleanup-result"></span>
								<p class="description">
									<?php esc_html_e( 'Run database cleanup immediately (uses settings above).', 'performance-optimizer' ); ?>
								</p>
							</td>
						</tr>
					</table>
				</div>

				<?php submit_button( __( 'Save Changes', 'performance-optimizer' ) ); ?>
			</form>

			<!-- Diagnostics Panel -->
			<?php $this->render_diagnostics_panel(); ?>

		</div>

		<script>
		jQuery(document).ready(function($) {
			$('#perfopt-manual-cleanup').on('click', function() {
				var button = $(this);
				var result = $('#perfopt-cleanup-result');

				button.prop('disabled', true).text('<?php esc_html_e( 'Cleaning...', 'performance-optimizer' ); ?>');
				result.html('<span style="color: #999;"><?php esc_html_e( 'Working...', 'performance-optimizer' ); ?></span>');

				$.post(ajaxurl, {
					action: 'perfopt_manual_cleanup',
					nonce: '<?php echo esc_js( wp_create_nonce( 'perfopt_manual_cleanup' ) ); ?>'
				}, function(response) {
					button.prop('disabled', false).text('<?php esc_html_e( 'Clean Database Now', 'performance-optimizer' ); ?>');

					if (response.success) {
						result.html('<span style="color: green;">✓ ' + response.data.message + '</span>');
						setTimeout(function() {
							result.fadeOut();
						}, 5000);
					} else {
						result.html('<span style="color: red;">✗ ' + response.data.message + '</span>');
					}
				});
			});
		});
		</script>
		<?php
	}

	/**
	 * Render the diagnostics panel.
	 */
	private function render_diagnostics_panel() {
		$diagnostics = new PerfOpt_Diagnostics( get_option( 'perfopt_settings', array() ) );
		$stats       = $diagnostics->get_stats();
		?>
		<div class="perfopt-diagnostics">
			<h2><?php esc_html_e( 'Performance Diagnostics', 'performance-optimizer' ); ?></h2>

			<div class="perfopt-stats-grid">
				<div class="perfopt-stat-box">
					<div class="perfopt-stat-value"><?php echo esc_html( $stats['scripts_count'] ); ?></div>
					<div class="perfopt-stat-label"><?php esc_html_e( 'Enqueued Scripts', 'performance-optimizer' ); ?></div>
				</div>

				<div class="perfopt-stat-box">
					<div class="perfopt-stat-value"><?php echo esc_html( $stats['styles_count'] ); ?></div>
					<div class="perfopt-stat-label"><?php esc_html_e( 'Enqueued Styles', 'performance-optimizer' ); ?></div>
				</div>

				<div class="perfopt-stat-box">
					<div class="perfopt-stat-value"><?php echo esc_html( $stats['optimizations_active'] ); ?></div>
					<div class="perfopt-stat-label"><?php esc_html_e( 'Active Optimizations', 'performance-optimizer' ); ?></div>
				</div>

				<div class="perfopt-stat-box">
					<div class="perfopt-stat-value"><?php echo esc_html( $stats['db_size'] ); ?></div>
					<div class="perfopt-stat-label"><?php esc_html_e( 'Database Size', 'performance-optimizer' ); ?></div>
				</div>
			</div>

			<div class="perfopt-recommendations">
				<h3><?php esc_html_e( 'Core Web Vitals Tips', 'performance-optimizer' ); ?></h3>
				<ul>
					<li><?php esc_html_e( 'Enable JavaScript deferring to improve First Input Delay (FID)', 'performance-optimizer' ); ?></li>
					<li><?php esc_html_e( 'Use lazy loading for images to improve Largest Contentful Paint (LCP)', 'performance-optimizer' ); ?></li>
					<li><?php esc_html_e( 'Remove unnecessary scripts to reduce Total Blocking Time (TBT)', 'performance-optimizer' ); ?></li>
					<li><?php esc_html_e( 'Run database cleanup regularly to maintain optimal performance', 'performance-optimizer' ); ?></li>
				</ul>
			</div>
		</div>
		<?php
	}

	/**
	 * Handle manual database cleanup AJAX request.
	 */
	public function handle_manual_cleanup() {
		// Verify nonce.
		check_ajax_referer( 'perfopt_manual_cleanup', 'nonce' );

		// Check permissions.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'performance-optimizer' ) ) );
		}

		// Run cleanup.
		$cleaner = new PerfOpt_Database_Cleaner( get_option( 'perfopt_settings', array() ) );
		$results = $cleaner->run_cleanup();

		// Send response.
		$message = sprintf(
			/* translators: %d: number of items cleaned */
			__( 'Cleanup complete! Removed %d items.', 'performance-optimizer' ),
			$results['total']
		);

		wp_send_json_success( array( 'message' => $message, 'results' => $results ) );
	}
}
