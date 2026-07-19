<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_Helpers {

	/**
	 * Generate OTP code.
	 *
	 * @param int $length Length.
	 * @return string
	 */
	public static function generate_otp( $length = 6 ) {
		$length = max( 4, (int) $length );
		$otp    = '';

		for ( $i = 0; $i < $length; $i++ ) {
			$otp .= (string) random_int( 0, 9 );
		}

		return $otp;
	}

	/**
	 * Hash OTP.
	 *
	 * @param string $otp OTP string.
	 * @return string
	 */
	public static function hash_otp( $otp ) {
		return hash( 'sha256', wp_salt( 'auth' ) . '|' . (string) $otp );
	}

	/**
	 * Verify OTP.
	 *
	 * @param string $otp  OTP string.
	 * @param string $hash Hash.
	 * @return bool
	 */
	public static function verify_otp( $otp, $hash ) {
		return hash_equals( (string) $hash, self::hash_otp( $otp ) );
	}

	/**
	 * Get employee status badge slug.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	public static function get_employee_status( $user_id ) {
		global $wpdb;

		$user_id       = (int) $user_id;
		$projects_table = $wpdb->prefix . 'emp_projects';
		$queue_table    = $wpdb->prefix . 'emp_project_queue';

		$delivering = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$projects_table} WHERE employee_id = %d AND status = %s",
				$user_id,
				'delivery_requested'
			)
		);

		if ( $delivering > 0 ) {
			return 'delivering';
		}

		$waiting = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$queue_table} WHERE user_id = %d AND status = %s",
				$user_id,
				'waiting'
			)
		);

		if ( $waiting > 0 ) {
			return 'waiting';
		}

		$working = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$projects_table} WHERE employee_id = %d AND status IN (%s,%s,%s)",
				$user_id,
				'assigned',
				'in_progress',
				'review'
			)
		);

		if ( $working > 0 ) {
			return 'working';
		}

		return 'idle';
	}

	/**
	 * Calculate project progress.
	 *
	 * @param int $project_id Project ID.
	 * @return int
	 */
	public static function get_project_progress( $project_id ) {
		global $wpdb;

		$project_id   = (int) $project_id;
		$tasks_table  = $wpdb->prefix . 'emp_project_tasks';
		$project_table = $wpdb->prefix . 'emp_projects';

		$task_stats = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS total_tasks, SUM(is_done) AS done_tasks FROM {$tasks_table} WHERE project_id = %d",
				$project_id
			)
		);

		$progress = 0;

		if ( $task_stats && ! empty( $task_stats->total_tasks ) ) {
			$progress = (int) round( ( (int) $task_stats->done_tasks / (int) $task_stats->total_tasks ) * 100 );
		}

		$wpdb->update(
			$project_table,
			array( 'progress_percent' => $progress ),
			array( 'id' => $project_id ),
			array( '%d' ),
			array( '%d' )
		);

		return $progress;
	}

	/**
	 * Format a date for Persian UI.
	 *
	 * @param string|int $date Date string or timestamp.
	 * @return string
	 */
	public static function format_persian_date( $date ) {
		if ( empty( $date ) ) {
			return '';
		}

		$timestamp = is_numeric( $date ) ? (int) $date : strtotime( (string) $date );

		if ( ! $timestamp ) {
			return '';
		}

		$formatted = wp_date( 'Y/m/d H:i', $timestamp );
		$persian   = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );

		return str_replace( range( '0', '9' ), $persian, $formatted );
	}

	/**
	 * Encrypt card number using AES-256-CBC with random IV.
	 *
	 * @param string $card Card number.
	 * @return string Base64-encoded iv:ciphertext string.
	 */
	public static function encrypt_card( $card ) {
		$card = preg_replace( '/\D+/', '', (string) $card );
		$key  = hash( 'sha256', AUTH_KEY, true );
		$iv   = random_bytes( 16 );

		$encrypted = openssl_encrypt( $card, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );

		if ( false === $encrypted ) {
			return '';
		}

		return base64_encode( $iv . $encrypted ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Decrypt card number.
	 *
	 * @param string $encrypted Base64-encoded iv:ciphertext string.
	 * @return string
	 */
	public static function decrypt_card( $encrypted ) {
		$raw = base64_decode( (string) $encrypted, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( false === $raw || strlen( $raw ) < 17 ) {
			return '';
		}

		$key       = hash( 'sha256', AUTH_KEY, true );
		$iv        = substr( $raw, 0, 16 );
		$ciphertext = substr( $raw, 16 );

		$decrypted = openssl_decrypt( $ciphertext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );

		return false !== $decrypted ? $decrypted : '';
	}

	/**
	 * Mask card number.
	 *
	 * @param string $card Card number.
	 * @return string
	 */
	public static function mask_card( $card ) {
		$card = preg_replace( '/\D+/', '', (string) $card );

		if ( strlen( $card ) < 4 ) {
			return $card;
		}

		return '****-****-****-' . substr( $card, -4 );
	}

	/**
	 * Get avatar URL.
	 *
	 * @param int $user_id User ID.
	 * @param int $size Avatar size.
	 * @return string
	 */
	public static function get_avatar_url( $user_id, $size = 96 ) {
		return get_avatar_url( (int) $user_id, array( 'size' => (int) $size ) );
	}

	/**
	 * Insert an audit log record.
	 *
	 * @param int    $actor_id     Actor ID.
	 * @param string $action       Action key.
	 * @param string $subject_type Subject type.
	 * @param int    $subject_id   Subject ID.
	 * @param array  $meta         Meta data.
	 * @return void
	 */
	public static function log_action( $actor_id, $action, $subject_type, $subject_id, $meta = array() ) {
		global $wpdb;

		$wpdb->insert(
			$wpdb->prefix . 'emp_logs',
			array(
				'actor_id'     => (int) $actor_id,
				'action'       => sanitize_key( $action ),
				'subject_type' => sanitize_key( $subject_type ),
				'subject_id'   => (int) $subject_id,
				'meta'         => ! empty( $meta ) ? wp_json_encode( $meta, JSON_UNESCAPED_UNICODE ) : null,
			),
			array( '%d', '%s', '%s', '%d', '%s' )
		);
	}

	/**
	 * Send transactional SMS through Melipayamak.
	 *
	 * @param string $phone     Phone number.
	 * @param string $event_key Event key.
	 * @param array  $params    Parameters.
	 * @return bool
	 */
	public static function send_sms( $phone, $event_key, $params = array() ) {
		$enabled = wc_string_to_bool( (string) get_option( 'emp_sms_enabled', 'no' ) );

		if ( ! $enabled ) {
			return false;
		}

		$username = (string) get_option( 'emp_sms_username', '' );
		$password = (string) get_option( 'emp_sms_password', '' );
		$from     = (string) get_option( 'emp_sms_from', '' );
		$body_id  = (string) get_option( 'emp_sms_' . sanitize_key( $event_key ), '' );
		$phone    = preg_replace( '/\D+/', '', (string) $phone );

		if ( empty( $username ) || empty( $password ) || empty( $from ) || empty( $body_id ) || empty( $phone ) ) {
			return false;
		}

		$payload = array(
			'username' => $username,
			'password' => $password,
			'to'       => $phone,
			'from'     => $from,
			'bodyId'   => $body_id,
			'text'     => array_values( array_map( 'wp_strip_all_tags', $params ) ),
		);

		$response = wp_remote_post(
			'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber',
			array(
				'timeout' => 15,
				'headers' => array(
					'Content-Type' => 'application/json; charset=utf-8',
				),
				'body'    => wp_json_encode( $payload, JSON_UNESCAPED_UNICODE ),
			)
		);

		if ( is_wp_error( $response ) ) {
			self::log_action( get_current_user_id(), 'sms_failed', 'sms', 0, array( 'error' => $response->get_error_message(), 'event' => $event_key ) );
			return false;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( $code < 200 || $code >= 300 ) {
			self::log_action( get_current_user_id(), 'sms_failed', 'sms', 0, array( 'event' => $event_key, 'status_code' => $code ) );
			return false;
		}

		self::log_action( get_current_user_id(), 'sms_sent', 'sms', 0, array( 'event' => $event_key, 'phone' => self::mask_card( $phone ) ) );
		return true;
	}
}
