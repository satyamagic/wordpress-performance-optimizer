<?php
/**
 * Database Cleaner
 *
 * Handles automated and manual database cleanup to keep the WordPress
 * database lean and performant.
 *
 * @package PerformanceOptimizer
 */

// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PerfOpt_Database_Cleaner
 *
 * Manages database optimization and cleanup tasks.
 */
class PerfOpt_Database_Cleaner {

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

		// Hook into scheduled cleanup event.
		add_action( 'perfopt_database_cleanup', array( $this, 'run_cleanup' ) );
	}

	/**
	 * Run database cleanup.
	 *
	 * This method is called by WP-Cron on schedule or manually via admin panel.
	 * Returns cleanup statistics.
	 *
	 * @return array Cleanup results with counts.
	 */
	public function run_cleanup() {
		// Only run if cleanup is enabled.
		if ( empty( $this->options['enable_db_cleanup'] ) ) {
			return array(
				'revisions'  => 0,
				'drafts'     => 0,
				'spam'       => 0,
				'transients' => 0,
				'total'      => 0,
			);
		}

		$results = array(
			'revisions'  => 0,
			'drafts'     => 0,
			'spam'       => 0,
			'transients' => 0,
			'total'      => 0,
		);

		// Clean post revisions.
		if ( ! empty( $this->options['cleanup_revisions'] ) ) {
			$results['revisions'] = $this->clean_post_revisions();
		}

		// Clean auto-drafts.
		if ( ! empty( $this->options['cleanup_drafts'] ) ) {
			$results['drafts'] = $this->clean_auto_drafts();
		}

		// Clean spam and trashed comments.
		if ( ! empty( $this->options['cleanup_spam'] ) ) {
			$results['spam'] = $this->clean_spam_comments();
		}

		// Clean expired transients.
		if ( ! empty( $this->options['cleanup_transients'] ) ) {
			$results['transients'] = $this->clean_transients();
		}

		// Calculate total.
		$results['total'] = array_sum( array_values( $results ) ) - $results['total'];

		// Log cleanup results (optional).
		$this->log_cleanup_results( $results );

		return $results;
	}

	/**
	 * Clean post revisions.
	 *
	 * Removes old post revisions to reduce database size.
	 * Keeps the most recent revision for each post for safety.
	 *
	 * @return int Number of revisions deleted.
	 */
	private function clean_post_revisions() {
		global $wpdb;

		// Get all revisions, excluding the most recent one for each post.
		// This query finds revisions that are not the latest for their parent post.
		$query = "
			DELETE p1
			FROM {$wpdb->posts} p1
			INNER JOIN {$wpdb->posts} p2
			WHERE p1.post_type = 'revision'
			AND p1.post_parent = p2.ID
			AND p1.post_modified < (
				SELECT MAX(p3.post_modified)
				FROM {$wpdb->posts} p3
				WHERE p3.post_parent = p2.ID
				AND p3.post_type = 'revision'
			)
		";

		// For safety, we'll use a simpler approach: delete all but the 5 most recent revisions.
		$revisions = $wpdb->get_results(
			"SELECT ID, post_parent
			FROM {$wpdb->posts}
			WHERE post_type = 'revision'
			ORDER BY post_parent, post_modified DESC"
		);

		$deleted      = 0;
		$revision_map = array();

		// Group revisions by parent post.
		foreach ( $revisions as $revision ) {
			if ( ! isset( $revision_map[ $revision->post_parent ] ) ) {
				$revision_map[ $revision->post_parent ] = array();
			}
			$revision_map[ $revision->post_parent ][] = $revision->ID;
		}

		// Delete old revisions (keep 5 most recent per post).
		foreach ( $revision_map as $parent_id => $revision_ids ) {
			if ( count( $revision_ids ) > 5 ) {
				// Keep first 5, delete the rest.
				$to_delete = array_slice( $revision_ids, 5 );
				foreach ( $to_delete as $revision_id ) {
					if ( wp_delete_post_revision( $revision_id ) ) {
						$deleted++;
					}
				}
			}
		}

		return $deleted;
	}

	/**
	 * Clean auto-drafts.
	 *
	 * Removes old auto-draft posts that are no longer needed.
	 * Auto-drafts older than 30 days are considered safe to delete.
	 *
	 * @return int Number of auto-drafts deleted.
	 */
	private function clean_auto_drafts() {
		global $wpdb;

		// Delete auto-drafts older than 30 days.
		$old_date = date( 'Y-m-d H:i:s', strtotime( '-30 days' ) );

		$auto_drafts = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID
				FROM {$wpdb->posts}
				WHERE post_status = 'auto-draft'
				AND post_modified < %s",
				$old_date
			)
		);

		$deleted = 0;
		foreach ( $auto_drafts as $post_id ) {
			// Use wp_delete_post to properly clean up post meta and relationships.
			if ( wp_delete_post( $post_id, true ) ) {
				$deleted++;
			}
		}

		return $deleted;
	}

	/**
	 * Clean spam and trashed comments.
	 *
	 * Permanently removes spam and trashed comments.
	 * These are already marked for deletion by the user, so it's safe to remove them.
	 *
	 * @return int Number of comments deleted.
	 */
	private function clean_spam_comments() {
		global $wpdb;

		// Get spam comments.
		$spam_comments = $wpdb->get_col(
			"SELECT comment_ID
			FROM {$wpdb->comments}
			WHERE comment_approved = 'spam'"
		);

		// Get trashed comments.
		$trashed_comments = $wpdb->get_col(
			"SELECT comment_ID
			FROM {$wpdb->comments}
			WHERE comment_approved = 'trash'"
		);

		$comments = array_merge( $spam_comments, $trashed_comments );
		$deleted  = 0;

		foreach ( $comments as $comment_id ) {
			// Use wp_delete_comment with $force_delete = true.
			if ( wp_delete_comment( $comment_id, true ) ) {
				$deleted++;
			}
		}

		return $deleted;
	}

	/**
	 * Clean expired transients.
	 *
	 * WordPress transients are cached data with expiration times.
	 * This method removes expired transients to free up database space.
	 *
	 * @return int Number of transients deleted.
	 */
	private function clean_transients() {
		global $wpdb;

		// Get current timestamp.
		$current_time = time();

		// Delete expired transients (both regular and site transients for multisite).
		$deleted = $wpdb->query(
			$wpdb->prepare(
				"DELETE a, b
				FROM {$wpdb->options} a
				LEFT JOIN {$wpdb->options} b
					ON a.option_name = REPLACE(b.option_name, '_timeout', '')
				WHERE a.option_name LIKE %s
				AND a.option_value < %d",
				'_transient_timeout_%',
				$current_time
			)
		);

		// Also clean site transients on multisite.
		if ( is_multisite() ) {
			$deleted += $wpdb->query(
				$wpdb->prepare(
					"DELETE a, b
					FROM {$wpdb->sitemeta} a
					LEFT JOIN {$wpdb->sitemeta} b
						ON a.meta_key = REPLACE(b.meta_key, '_timeout', '')
					WHERE a.meta_key LIKE %s
					AND a.meta_value < %d",
					'_site_transient_timeout_%',
					$current_time
				)
			);
		}

		// Return half the number (since we're deleting pairs: transient + timeout).
		return (int) ( $deleted / 2 );
	}

	/**
	 * Optimize database tables.
	 *
	 * Runs OPTIMIZE TABLE on WordPress tables to defragment and improve performance.
	 * This is an optional, more aggressive optimization.
	 *
	 * @return int Number of tables optimized.
	 */
	public function optimize_tables() {
		global $wpdb;

		// Get all WordPress tables.
		$tables = $wpdb->get_col( 'SHOW TABLES LIKE "' . $wpdb->prefix . '%"' );

		$optimized = 0;
		foreach ( $tables as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$result = $wpdb->query( "OPTIMIZE TABLE `{$table}`" );
			if ( $result ) {
				$optimized++;
			}
		}

		return $optimized;
	}

	/**
	 * Get database size.
	 *
	 * Returns the total size of the WordPress database in MB.
	 *
	 * @return float Database size in MB.
	 */
	public function get_database_size() {
		global $wpdb;

		// Get database name.
		$database = DB_NAME;

		// Query to get total size.
		$result = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT SUM(data_length + index_length) / 1024 / 1024
				FROM information_schema.TABLES
				WHERE table_schema = %s
				AND table_name LIKE %s",
				$database,
				$wpdb->prefix . '%'
			)
		);

		return round( $result, 2 );
	}

	/**
	 * Get counts of items that can be cleaned.
	 *
	 * Returns statistics about what can be cleaned from the database.
	 *
	 * @return array Counts of cleanable items.
	 */
	public function get_cleanable_counts() {
		global $wpdb;

		$counts = array(
			'revisions'  => 0,
			'drafts'     => 0,
			'spam'       => 0,
			'transients' => 0,
		);

		// Count revisions.
		$counts['revisions'] = $wpdb->get_var(
			"SELECT COUNT(*)
			FROM {$wpdb->posts}
			WHERE post_type = 'revision'"
		);

		// Count old auto-drafts.
		$old_date = date( 'Y-m-d H:i:s', strtotime( '-30 days' ) );
		$counts['drafts'] = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*)
				FROM {$wpdb->posts}
				WHERE post_status = 'auto-draft'
				AND post_modified < %s",
				$old_date
			)
		);

		// Count spam and trashed comments.
		$counts['spam'] = $wpdb->get_var(
			"SELECT COUNT(*)
			FROM {$wpdb->comments}
			WHERE comment_approved IN ('spam', 'trash')"
		);

		// Count expired transients.
		$current_time = time();
		$counts['transients'] = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*)
				FROM {$wpdb->options}
				WHERE option_name LIKE %s
				AND option_value < %d",
				'_transient_timeout_%',
				$current_time
			)
		);

		return $counts;
	}

	/**
	 * Log cleanup results.
	 *
	 * Stores cleanup results in database for reference.
	 * Can be used for debugging or displaying cleanup history.
	 *
	 * @param array $results Cleanup results.
	 */
	private function log_cleanup_results( $results ) {
		$log_entry = array(
			'timestamp' => current_time( 'mysql' ),
			'results'   => $results,
		);

		// Store in option (keep last 10 entries).
		$log = get_option( 'perfopt_cleanup_log', array() );
		$log[] = $log_entry;

		// Keep only last 10 entries.
		if ( count( $log ) > 10 ) {
			$log = array_slice( $log, -10 );
		}

		update_option( 'perfopt_cleanup_log', $log, false );
	}

	/**
	 * Get cleanup log.
	 *
	 * Returns the history of database cleanup operations.
	 *
	 * @return array Cleanup log entries.
	 */
	public function get_cleanup_log() {
		return get_option( 'perfopt_cleanup_log', array() );
	}
}
