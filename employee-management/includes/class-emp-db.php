<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_DB {

	/**
	 * Database schema version.
	 *
	 * @return string
	 */
	public static function get_db_version() {
		return '1.1.0';
	}

	/**
	 * Create or update plugin tables.
	 *
	 * @return void
	 */
	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$prefix          = $wpdb->prefix;

		$tables = array();

		$tables[] = "CREATE TABLE {$prefix}emp_employees (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'active',
			commission_percent decimal(5,2) NOT NULL DEFAULT '0.00',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY user_id (user_id)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$prefix}emp_projects (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			order_id bigint(20) NOT NULL,
			order_item_id bigint(20) NOT NULL DEFAULT 0,
			product_id bigint(20) NOT NULL,
			title varchar(500) NOT NULL,
			status varchar(30) NOT NULL DEFAULT 'pending',
			employee_id bigint(20) DEFAULT NULL,
			assigned_at datetime DEFAULT NULL,
			assigned_by bigint(20) DEFAULT NULL,
			delivery_requested_at datetime DEFAULT NULL,
			delivered_at datetime DEFAULT NULL,
			support_ends_at datetime DEFAULT NULL,
			project_type varchar(20) NOT NULL DEFAULT 'single',
			support_days int(11) NOT NULL DEFAULT 30,
			progress_percent tinyint(3) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY order_id (order_id),
			KEY employee_id (employee_id),
			KEY status (status)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$prefix}emp_project_tasks (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			project_id bigint(20) NOT NULL,
			title varchar(500) NOT NULL,
			is_done tinyint(1) NOT NULL DEFAULT 0,
			sort_order int(11) NOT NULL DEFAULT 0,
			done_at datetime DEFAULT NULL,
			done_by bigint(20) DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY project_id (project_id)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$prefix}emp_project_queue (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			requested_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			status varchar(20) NOT NULL DEFAULT 'waiting',
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY status (status)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$prefix}emp_chat_messages (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			project_id bigint(20) NOT NULL,
			sender_id bigint(20) NOT NULL,
			receiver_id bigint(20) NOT NULL,
			message longtext NOT NULL,
			is_read tinyint(1) NOT NULL DEFAULT 0,
			read_at datetime DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY project_id (project_id),
			KEY sender_id (sender_id),
			KEY is_read (is_read)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$prefix}emp_chat_attachments (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			message_id bigint(20) NOT NULL DEFAULT 0,
			project_id bigint(20) NOT NULL DEFAULT 0,
			sender_id bigint(20) NOT NULL DEFAULT 0,
			attachment_id bigint(20) NOT NULL,
			file_name varchar(255) NOT NULL,
			file_type varchar(100) NOT NULL DEFAULT '',
			file_url varchar(500) NOT NULL DEFAULT '',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY message_id (message_id),
			KEY project_id (project_id)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$prefix}emp_otp_tokens (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL DEFAULT 0,
			identifier varchar(100) NOT NULL,
			token_hash varchar(255) NOT NULL,
			type varchar(10) NOT NULL DEFAULT 'phone',
			attempts tinyint(3) NOT NULL DEFAULT 0,
			expires_at datetime NOT NULL,
			used_at datetime DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY identifier (identifier),
			KEY user_id (user_id),
			KEY expires_at (expires_at)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$prefix}emp_bank_info (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			card_number varchar(255) NOT NULL,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY user_id (user_id)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$prefix}emp_notifications (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			user_id bigint(20) NOT NULL,
			type varchar(50) NOT NULL,
			subject_id bigint(20) NOT NULL DEFAULT 0,
			subject_type varchar(50) NOT NULL DEFAULT '',
			message text NOT NULL,
			is_read tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY is_read (is_read)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$prefix}emp_logs (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			actor_id bigint(20) NOT NULL,
			action varchar(100) NOT NULL,
			subject_type varchar(50) NOT NULL DEFAULT '',
			subject_id bigint(20) NOT NULL DEFAULT 0,
			meta longtext DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY actor_id (actor_id),
			KEY action (action)
		) {$charset_collate};";

		foreach ( $tables as $sql ) {
			dbDelta( $sql );
		}

		update_option( 'emp_db_version', self::get_db_version() );
	}

	/**
	 * Upgrade schema when needed.
	 *
	 * @return void
	 */
	public static function maybe_upgrade() {
		$current = (string) get_option( 'emp_db_version', '' );

		if ( self::get_db_version() !== $current ) {
			self::create_tables();
		}
	}
}
