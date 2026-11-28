<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Persists import queue items and log rows in custom tables (not wp_options).
 */
class WPRestI_Queue_Store {

	public const DB_VERSION     = 2;
	public const OPTION_DB_VER  = 'wpresti_db_version';
	public const REST_PAGE_SIZE = 25;
	public const STATUS_PENDING    = 'pending';
	public const STATUS_PROCESSING = 'processing';
	public const STATUS_FAILED     = 'failed';

	/**
	 * Create or upgrade custom tables.
	 */
	public static function install_tables(): void {
		global $wpdb;

		$charset = $wpdb->get_charset_collate();
		$queue   = $wpdb->prefix . 'wpresti_queue';
		$log     = $wpdb->prefix . 'wpresti_log';

		$sql = "CREATE TABLE {$queue} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			session_id varchar(32) NOT NULL,
			post_type varchar(64) NOT NULL,
			source_parent bigint(20) unsigned NOT NULL DEFAULT 0,
			source_id bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'pending',
			attempts tinyint(3) unsigned NOT NULL DEFAULT 0,
			claimed_at int(10) unsigned NOT NULL DEFAULT 0,
			payload longtext NOT NULL,
			PRIMARY KEY  (id),
			KEY session_sort (session_id, status, source_parent, source_id)
		) {$charset};
		CREATE TABLE {$log} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			session_id varchar(32) NOT NULL,
			title varchar(500) NOT NULL DEFAULT '',
			item_type varchar(64) NOT NULL DEFAULT '',
			format varchar(50) NOT NULL DEFAULT '',
			status varchar(255) NOT NULL DEFAULT '',
			action varchar(20) NOT NULL DEFAULT '',
			logged_at varchar(20) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY session_log (session_id, id)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( self::OPTION_DB_VER, self::DB_VERSION, false );
	}

	public static function ensure_tables(): void {
		if ( (int) get_option( self::OPTION_DB_VER, 0 ) < self::DB_VERSION ) {
			self::install_tables();
		}
	}

	public function queue_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'wpresti_queue';
	}

	public function log_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'wpresti_log';
	}

	public function clear_session( string $session_id ): void {
		global $wpdb;

		if ( '' === $session_id ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin queue/log tables.
		$wpdb->delete( $this->queue_table(), [ 'session_id' => $session_id ], [ '%s' ] );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin queue/log tables.
		$wpdb->delete( $this->log_table(), [ 'session_id' => $session_id ], [ '%s' ] );
	}

	/**
	 * @param string                         $session_id Session key.
	 * @param array<int,array<string,mixed>> $items      Each: data, post_type.
	 */
	public function enqueue_many( string $session_id, array $items ): int {
		global $wpdb;

		if ( '' === $session_id || empty( $items ) ) {
			return 0;
		}

		$table  = $this->queue_table();
		$insert = 0;

		foreach ( $items as $wrapper ) {
			$data      = $wrapper['data'] ?? [];
			$post_type = $wrapper['post_type'] ?? 'post';
			$payload   = wp_json_encode( $data );

			if ( ! $payload ) {
				continue;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom plugin queue table insert.
			$inserted = $wpdb->insert(
				$table,
				[
					'session_id'    => $session_id,
					'post_type'     => mb_substr( (string) $post_type, 0, 64 ),
					'source_parent' => (int) ( $data['parent'] ?? 0 ),
					'source_id'     => (int) ( $data['id'] ?? 0 ),
					'status'        => self::STATUS_PENDING,
					'attempts'      => 0,
					'claimed_at'    => 0,
					'payload'       => $payload,
				],
				[ '%s', '%s', '%d', '%d', '%s', '%d', '%d', '%s' ]
			);

			if ( false !== $inserted ) {
				$insert++;
			}
		}

		return $insert;
	}

	public function count_pending( string $session_id ): int {
		global $wpdb;

		if ( '' === $session_id ) {
			return 0;
		}

		$table = $this->queue_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin queue table name.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom plugin queue table name.
				"SELECT COUNT(*) FROM {$table} WHERE session_id = %s AND status IN ('pending','processing')",
				$session_id
			)
		);
	}

	/**
	 * Reset items stuck in processing (crash/timeout recovery).
	 */
	public function reset_stale_processing( string $session_id, int $max_age_seconds = 300 ): void {
		global $wpdb;

		if ( '' === $session_id ) {
			return;
		}

		$cutoff = time() - max( 60, $max_age_seconds );
		$table  = $this->queue_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin queue table name.
		$wpdb->query(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom plugin queue table name.
				"UPDATE {$table} SET status = %s, claimed_at = 0
				WHERE session_id = %s AND status = %s AND claimed_at > 0 AND claimed_at < %d",
				self::STATUS_PENDING,
				$session_id,
				self::STATUS_PROCESSING,
				$cutoff
			)
		);
	}

	/**
	 * @return array<int,array{row_id:int, data:array<string,mixed>, post_type:string}>
	 */
	public function claim_batch( string $session_id, int $limit ): array {
		global $wpdb;

		if ( '' === $session_id || $limit < 1 ) {
			return [];
		}

		$this->reset_stale_processing( $session_id );

		$table = $this->queue_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin queue table name.
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom plugin queue table name.
				"SELECT id, post_type, payload FROM {$table}
				WHERE session_id = %s AND status = %s
				ORDER BY source_parent ASC, source_id ASC
				LIMIT %d",
				$session_id,
				self::STATUS_PENDING,
				$limit
			),
			ARRAY_A
		);

		if ( empty( $rows ) ) {
			return [];
		}

		$batch = [];
		$now   = time();

		foreach ( $rows as $row ) {
			$row_id = (int) $row['id'];
			$data   = json_decode( $row['payload'], true );

			if ( ! is_array( $data ) ) {
				$this->complete_item( $row_id );
				continue;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin queue table update.
			$wpdb->update(
				$table,
				[
					'status'     => self::STATUS_PROCESSING,
					'claimed_at' => $now,
				],
				[ 'id' => $row_id ],
				[ '%s', '%d' ],
				[ '%d' ]
			);

			$batch[] = [
				'row_id'    => $row_id,
				'data'      => $data,
				'post_type' => $row['post_type'],
			];
		}

		return $batch;
	}

	public function complete_item( int $row_id ): void {
		global $wpdb;

		if ( $row_id < 1 ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin queue table delete.
		$wpdb->delete( $this->queue_table(), [ 'id' => $row_id ], [ '%d' ] );
	}

	public function release_item( int $row_id, bool $permanent_failure = false ): void {
		global $wpdb;

		if ( $row_id < 1 ) {
			return;
		}

		$table = $this->queue_table();
		$max   = max( 1, (int) WPRestI_Settings::get( 'max_queue_attempts' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin queue table name.
		$row = $wpdb->get_row(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom plugin queue table name.
			$wpdb->prepare( "SELECT attempts FROM {$table} WHERE id = %d", $row_id ),
			ARRAY_A
		);

		if ( ! $row ) {
			return;
		}

		$attempts = (int) ( $row['attempts'] ?? 0 ) + 1;

		if ( $permanent_failure || $attempts >= $max ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin queue table update.
			$wpdb->update(
				$table,
				[
					'status'     => self::STATUS_FAILED,
					'attempts'   => $attempts,
					'claimed_at' => 0,
				],
				[ 'id' => $row_id ],
				[ '%s', '%d', '%d' ],
				[ '%d' ]
			);
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom plugin queue table update.
		$wpdb->update(
			$table,
			[
				'status'     => self::STATUS_PENDING,
				'attempts'   => $attempts,
				'claimed_at' => 0,
			],
			[ 'id' => $row_id ],
			[ '%s', '%d', '%d' ],
			[ '%d' ]
		);
	}

	/**
	 * @param array<string,mixed> $entry Importer result row.
	 */
	public function insert_log( string $session_id, array $entry ): void {
		global $wpdb;

		if ( '' === $session_id ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom plugin log table insert.
		$wpdb->insert(
			$this->log_table(),
			[
				'session_id' => $session_id,
				'title'      => mb_substr( (string) ( $entry['title'] ?? '' ), 0, 500 ),
				'item_type'  => (string) ( $entry['type'] ?? '' ),
				'format'     => (string) ( $entry['format'] ?? '' ),
				'status'     => mb_substr( (string) ( $entry['status'] ?? '' ), 0, 255 ),
				'action'     => (string) ( $entry['action'] ?? '' ),
				'logged_at'  => (string) ( $entry['time'] ?? current_time( 'H:i:s' ) ),
			],
			[ '%s', '%s', '%s', '%s', '%s', '%s', '%s' ]
		);
	}

	public function count_logs( string $session_id ): int {
		global $wpdb;

		if ( '' === $session_id ) {
			return 0;
		}

		$table = $this->log_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin log table name.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom plugin log table name.
				"SELECT COUNT(*) FROM {$table} WHERE session_id = %s",
				$session_id
			)
		);
	}

	/**
	 * Newest entries first.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function get_logs( string $session_id, int $offset, int $limit ): array {
		global $wpdb;

		if ( '' === $session_id || $limit < 1 ) {
			return [];
		}

		$table = $this->log_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin log table name.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom plugin log table name.
				"SELECT title, item_type AS type, format, status, action, logged_at AS time
				FROM {$table}
				WHERE session_id = %s
				ORDER BY id DESC
				LIMIT %d OFFSET %d",
				$session_id,
				$limit,
				max( 0, $offset )
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : [];
	}

	/**
	 * Export all log rows for a session as CSV string.
	 */
	public function export_log_csv( string $session_id ): string {
		global $wpdb;

		if ( '' === $session_id ) {
			return '';
		}

		$table = $this->log_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Custom plugin log table name.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Custom plugin log table name.
				"SELECT title, item_type, format, status, action, logged_at
				FROM {$table}
				WHERE session_id = %s
				ORDER BY id ASC",
				$session_id
			),
			ARRAY_A
		);

		$lines   = [];
		$lines[] = self::format_csv_row( [ 'Title', 'Type', 'Format', 'Status', 'Action', 'Time' ] );

		foreach ( (array) $rows as $row ) {
			$lines[] = self::format_csv_row(
				[
					self::sanitize_csv_cell( (string) ( $row['title'] ?? '' ) ),
					self::sanitize_csv_cell( (string) ( $row['item_type'] ?? '' ) ),
					self::sanitize_csv_cell( (string) ( $row['format'] ?? '' ) ),
					self::sanitize_csv_cell( (string) ( $row['status'] ?? '' ) ),
					self::sanitize_csv_cell( (string) ( $row['action'] ?? '' ) ),
					self::sanitize_csv_cell( (string) ( $row['logged_at'] ?? '' ) ),
				]
			);
		}

		return implode( "\r\n", $lines ) . "\r\n";
	}

	/**
	 * Format a single RFC 4180 CSV row without stream fopen/fclose calls.
	 *
	 * @param string[] $fields
	 */
	private static function format_csv_row( array $fields ): string {
		$escaped = [];
		foreach ( $fields as $field ) {
			$escaped[] = '"' . str_replace( '"', '""', $field ) . '"';
		}
		return implode( ',', $escaped );
	}

	/**
	 * Neutralize leading spreadsheet formula characters in exported CSV cells.
	 */
	private static function sanitize_csv_cell( string $value ): string {
		if ( '' !== $value && in_array( $value[0], [ '=', '+', '-', '@', "\t", "\r" ], true ) ) {
			return "'" . $value;
		}
		return $value;
	}
}
