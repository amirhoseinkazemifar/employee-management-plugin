<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_Admin {

	/**
	 * Component instances.
	 *
	 * @var array<string,object>
	 */
	private $components = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->init();
	}

	/**
	 * Initialize admin area.
	 *
	 * @return void
	 */
	public function init() {
		require_once EMP_PATH . 'admin/class-emp-admin-menu.php';
		require_once EMP_PATH . 'admin/class-emp-admin-employees.php';
		require_once EMP_PATH . 'admin/class-emp-admin-projects.php';
		require_once EMP_PATH . 'admin/class-emp-admin-orders.php';
		require_once EMP_PATH . 'admin/class-emp-admin-settings.php';
		require_once EMP_PATH . 'admin/class-emp-admin-reports.php';
		require_once EMP_PATH . 'admin/class-emp-admin-logs.php';

		$this->components['menu']      = new EMP_Admin_Menu();
		$this->components['employees'] = new EMP_Admin_Employees();
		$this->components['projects']  = new EMP_Admin_Projects();
		$this->components['orders']    = new EMP_Admin_Orders();
		$this->components['settings']  = new EMP_Admin_Settings();
		$this->components['reports']   = new EMP_Admin_Reports();
		$this->components['logs']      = new EMP_Admin_Logs();

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_head', array( $this, 'render_inline_styles' ) );
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$screen = get_current_screen();
		$post_type = $screen ? (string) $screen->post_type : '';

		if ( false === strpos( (string) $hook_suffix, 'emp_admin_' ) && 'product' !== $post_type && 'shop_order' !== $post_type && 'woocommerce_page_wc-orders' !== ( $screen ? $screen->id : '' ) ) {
			return;
		}

		wp_enqueue_style( 'emp-admin', EMP_URL . 'admin/assets/css/emp-admin.css', array(), EMP_VERSION );
		wp_enqueue_script( 'jquery-ui-sortable' );
		wp_enqueue_script( 'emp-admin', EMP_URL . 'admin/assets/js/emp-admin.js', array( 'jquery', 'jquery-ui-sortable' ), EMP_VERSION, true );
		wp_localize_script(
			'emp-admin',
			'empAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'emp_admin_nonce' ),
				'page'    => $page,
				'i18n'    => array(
					'confirmDelete' => __( 'آيا از انجام اين عمل مطمئن هستيد؟', 'employee-management' ),
					'assigning'     => __( 'در حال ثبت تغييرات...', 'employee-management' ),
				),
			)
		);
	}

	/**
	 * Render small inline styles.
	 *
	 * @return void
	 */
	public function render_inline_styles() {
		$current_screen = get_current_screen();

		if ( ! $current_screen ) {
			return;
		}

		if ( false === strpos( (string) $current_screen->id, 'emp_admin_' ) ) {
			return;
		}

		echo '<style>body.toplevel_page_emp_admin_dashboard,.employee-management_page_emp_admin_employees,.employee-management_page_emp_admin_projects,.employee-management_page_emp_admin_orders,.employee-management_page_emp_admin_reports,.employee-management_page_emp_admin_settings,.employee-management_page_emp_admin_logs{background:#10151b}.emp-admin-wrap{direction:rtl}</style>';
	}
}
