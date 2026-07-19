<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_Notifications {

	/**
	 * Add a notification.
	 *
	 * @param int    $user_id      User ID.
	 * @param string $type         Notification type.
	 * @param int    $subject_id   Subject ID.
	 * @param string $subject_type Subject type.
	 * @param string $message      Notification message.
	 * @return int|false
	 */
	public static function add_notification( $user_id, $type, $subject_id, $subject_type, $message ) {
		global $wpdb;

		$inserted = $wpdb->insert(
			$wpdb->prefix . 'emp_notifications',
			array(
				'user_id'      => (int) $user_id,
				'type'         => sanitize_key( $type ),
				'subject_id'   => (int) $subject_id,
				'subject_type' => sanitize_key( $subject_type ),
				'message'      => wp_kses_post( $message ),
			),
			array( '%d', '%s', '%d', '%s', '%s' )
		);

		if ( $inserted ) {
			EMP_Helpers::log_action( get_current_user_id(), 'notification_added', 'notification', (int) $wpdb->insert_id, array( 'user_id' => (int) $user_id ) );
			return (int) $wpdb->insert_id;
		}

		return false;
	}

	/**
	 * Get unread count.
	 *
	 * @param int $user_id User ID.
	 * @return int
	 */
	public static function get_unread_count( $user_id ) {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}emp_notifications WHERE user_id = %d AND is_read = %d",
				(int) $user_id,
				0
			)
		);
	}

	/**
	 * Get notification list.
	 *
	 * @param int $user_id User ID.
	 * @param int $limit   Limit.
	 * @param int $offset  Offset.
	 * @return array
	 */
	public static function get_notifications( $user_id, $limit = 20, $offset = 0 ) {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}emp_notifications WHERE user_id = %d ORDER BY created_at DESC LIMIT %d OFFSET %d",
				(int) $user_id,
				max( 1, (int) $limit ),
				max( 0, (int) $offset )
			),
			ARRAY_A
		);
	}

	/**
	 * Mark one notification as read.
	 *
	 * @param int $notification_id Notification ID.
	 * @param int $user_id         User ID.
	 * @return bool
	 */
	public static function mark_read( $notification_id, $user_id ) {
		global $wpdb;

		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}emp_notifications SET is_read = %d WHERE id = %d AND user_id = %d",
				1,
				(int) $notification_id,
				(int) $user_id
			)
		);

		return false !== $updated;
	}

	/**
	 * Mark all notifications as read.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function mark_all_read( $user_id ) {
		global $wpdb;

		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}emp_notifications SET is_read = %d WHERE user_id = %d AND is_read = %d",
				1,
				(int) $user_id,
				0
			)
		);

		return false !== $updated;
	}

	/**
	 * Delete old notifications.
	 *
	 * @param int $days Days age.
	 * @return int|false
	 */
	public static function delete_old_notifications( $days = 30 ) {
		global $wpdb;

		$days = max( 1, (int) $days );

		return $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}emp_notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
				$days
			)
		);
	}
}
