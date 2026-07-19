<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_Post_Types {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_components' ) );
		add_action( 'template_redirect', array( $this, 'protect_front_pages' ) );
	}

	/**
	 * Register components.
	 *
	 * @return void
	 */
	public function register_components() {
		self::add_rewrite_rules();
	}

	/**
	 * Add rewrite tags/rules.
	 *
	 * @return void
	 */
	public static function add_rewrite_rules() {
		add_rewrite_tag( '%emp_project_id%', '([0-9]+)' );
		add_rewrite_tag( '%emp_employee_id%', '([0-9]+)' );
		add_rewrite_tag( '%emp_chat_scope%', '([^&]+)' );
	}

	/**
	 * Protect shortcode pages.
	 *
	 * @return void
	 */
	public function protect_front_pages() {
		if ( ! is_page() ) {
			return;
		}

		$page_id = get_queried_object_id();
		$panel   = (int) get_option( 'emp_panel_page_id' );
		$chat    = (int) get_option( 'emp_chat_page_id' );
		$info    = (int) get_option( 'emp_employee_info_page_id' );
		$progress = (int) get_option( 'emp_project_progress_page_id' );

		if ( $page_id === $panel ) {
			if ( ! is_user_logged_in() || ( ! EMP_Roles::is_employee() && ! EMP_Roles::is_manager() ) ) {
				wp_safe_redirect( $this->get_account_redirect_url() );
				exit;
			}
		}

		if ( in_array( $page_id, array( $chat, $info, $progress ), true ) && ! is_user_logged_in() ) {
			auth_redirect();
		}
	}

	/**
	 * Resolve safe account URL.
	 *
	 * @return string
	 */
	private function get_account_redirect_url() {
		if ( function_exists( 'wc_get_page_permalink' ) ) {
			$url = wc_get_page_permalink( 'myaccount' );
			if ( ! empty( $url ) ) {
				return $url;
			}
		}

		return home_url( '/' );
	}
}
