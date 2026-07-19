<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_Activator {

	/**
	 * Activate plugin.
	 *
	 * @return void
	 */
	public static function activate() {
		global $wp_version;

		if ( version_compare( PHP_VERSION, EMP_MIN_PHP, '<' ) ) {
			wp_die( esc_html__( 'نسخه PHP سرور براي افزونه مديريت کارمندان مناسب نيست.', 'employee-management' ) );
		}

		if ( version_compare( (string) $wp_version, EMP_MIN_WP, '<' ) ) {
			wp_die( esc_html__( 'نسخه وردپرس براي افزونه مديريت کارمندان مناسب نيست.', 'employee-management' ) );
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			wp_die( esc_html__( 'براي فعال‌سازي افزونه مديريت کارمندان بايد ووکامرس فعال باشد.', 'employee-management' ) );
		}

		if ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, EMP_MIN_WC, '<' ) ) {
			wp_die( esc_html__( 'نسخه ووکامرس براي افزونه مديريت کارمندان مناسب نيست.', 'employee-management' ) );
		}

		require_once EMP_PATH . 'includes/class-emp-db.php';
		require_once EMP_PATH . 'includes/class-emp-roles.php';
		require_once EMP_PATH . 'includes/class-emp-post-types.php';

		EMP_DB::create_tables();
		EMP_Roles::add_roles();
		self::create_required_pages();
		EMP_Post_Types::add_rewrite_rules();
		flush_rewrite_rules();
	}

	/**
	 * Create required frontend pages.
	 *
	 * @return void
	 */
	private static function create_required_pages() {
		$pages = array(
			'emp_panel_page_id'            => array(
				'title'     => 'پنل کارمندان',
				'slug'      => 'employee-panel',
				'shortcode' => '[emp_panel]',
			),
			'emp_chat_page_id'             => array(
				'title'     => 'چت',
				'slug'      => 'employee-chat',
				'shortcode' => '[emp_chat]',
			),
			'emp_employee_info_page_id'    => array(
				'title'     => 'اطلاعات کارمند',
				'slug'      => 'employee-info',
				'shortcode' => '[emp_employee_info]',
			),
			'emp_project_progress_page_id' => array(
				'title'     => 'پيشرفت پروژه',
				'slug'      => 'project-progress',
				'shortcode' => '[emp_project_progress]',
			),
		);

		foreach ( $pages as $option_key => $page_data ) {
			$existing_id = (int) get_option( $option_key );

			if ( $existing_id > 0 && 'trash' !== get_post_status( $existing_id ) ) {
				continue;
			}

			$existing_page = get_page_by_path( $page_data['slug'] );

			if ( $existing_page instanceof WP_Post ) {
				update_option( $option_key, (int) $existing_page->ID );
				continue;
			}

			$page_id = wp_insert_post(
				array(
					'post_title'   => $page_data['title'],
					'post_name'    => $page_data['slug'],
					'post_content' => $page_data['shortcode'],
					'post_status'  => 'publish',
					'post_type'    => 'page',
				),
				true
			);

			if ( ! is_wp_error( $page_id ) ) {
				update_option( $option_key, (int) $page_id );
			}
		}
	}
}
