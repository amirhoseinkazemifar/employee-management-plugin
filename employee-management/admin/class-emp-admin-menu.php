<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_Admin_Menu {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
	}

	/**
	 * Register menu pages.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_menu_page(
			__( 'مديريت کارمندان', 'employee-management' ),
			__( 'مديريت کارمندان', 'employee-management' ),
			'emp_manage_employees',
			'emp_admin_dashboard',
			array( $this, 'render_dashboard' ),
			'dashicons-groups',
			56
		);

		add_submenu_page( 'emp_admin_dashboard', __( 'داشبورد', 'employee-management' ), __( 'داشبورد', 'employee-management' ), 'emp_manage_employees', 'emp_admin_dashboard', array( $this, 'render_dashboard' ) );
		add_submenu_page( 'emp_admin_dashboard', __( 'کارمندان', 'employee-management' ), __( 'کارمندان', 'employee-management' ), 'emp_manage_employees', 'emp_admin_employees', array( 'EMP_Admin_Employees', 'render_page' ) );
		add_submenu_page( 'emp_admin_dashboard', __( 'پروژه‌ها', 'employee-management' ), __( 'پروژه‌ها', 'employee-management' ), 'emp_manage_projects', 'emp_admin_projects', array( 'EMP_Admin_Projects', 'render_page' ) );
		add_submenu_page( 'emp_admin_dashboard', __( 'سفارشات', 'employee-management' ), __( 'سفارشات', 'employee-management' ), 'emp_manage_projects', 'emp_admin_orders', array( 'EMP_Admin_Orders', 'render_page' ) );
		add_submenu_page( 'emp_admin_dashboard', __( 'چت‌ها', 'employee-management' ), __( 'چت‌ها', 'employee-management' ), 'emp_manage_employees', 'emp_admin_chat', array( 'EMP_Admin_Chat', 'render_page' ) );
		add_submenu_page( 'emp_admin_dashboard', __( 'گزارش‌ها', 'employee-management' ), __( 'گزارش‌ها', 'employee-management' ), 'emp_view_reports', 'emp_admin_reports', array( 'EMP_Admin_Reports', 'render_page' ) );
		add_submenu_page( 'emp_admin_dashboard', __( 'تنظيمات', 'employee-management' ), __( 'تنظيمات', 'employee-management' ), 'emp_manage_settings', 'emp_admin_settings', array( 'EMP_Admin_Settings', 'render_page' ) );
		add_submenu_page( 'emp_admin_dashboard', __( 'گزارش فعاليت', 'employee-management' ), __( 'گزارش فعاليت', 'employee-management' ), 'emp_view_reports', 'emp_admin_logs', array( 'EMP_Admin_Logs', 'render_page' ) );
	}

	/**
	 * Render dashboard.
	 *
	 * @return void
	 */
	public function render_dashboard() {
		global $wpdb;

		$employees_count = count( get_users( array( 'role__in' => array( 'seller', 'ticket_manager' ), 'fields' => 'ID' ) ) );
		$projects_table  = $wpdb->prefix . 'emp_projects';
		$chat_table      = $wpdb->prefix . 'emp_chat_messages';

		$active_projects = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$projects_table} WHERE status IN (%s,%s,%s)",
				'assigned',
				'in_progress',
				'review'
			)
		);
		$pending_assignments = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$projects_table} WHERE status = %s OR employee_id IS NULL",
				'pending'
			)
		);
		$delivery_requests = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$projects_table} WHERE status = %s",
				'delivery_requested'
			)
		);
		$active_chats = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT project_id) FROM {$chat_table} WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)",
				30
			)
		);

		$cards = array(
			array( 'label' => __( 'تعداد کل کارمندان', 'employee-management' ), 'value' => $employees_count ),
			array( 'label' => __( 'تعداد پروژه‌هاي فعال', 'employee-management' ), 'value' => $active_projects ),
			array( 'label' => __( 'تعداد پروژه‌هاي منتظر تخصيص', 'employee-management' ), 'value' => $pending_assignments ),
			array( 'label' => __( 'تعداد درخواست‌هاي تحويل', 'employee-management' ), 'value' => $delivery_requests ),
			array( 'label' => __( 'تعداد چت‌هاي فعال', 'employee-management' ), 'value' => $active_chats ),
		);
		?>
		<div class="wrap emp-admin-wrap">
			<h1><?php esc_html_e( 'داشبورد مديريت کارمندان', 'employee-management' ); ?></h1>
			<div class="emp-admin-cards">
				<?php foreach ( $cards as $card ) : ?>
					<div class="emp-admin-card">
						<div class="emp-admin-card__label"><?php echo esc_html( $card['label'] ); ?></div>
						<div class="emp-admin-card__value"><?php echo esc_html( number_format_i18n( (int) $card['value'] ) ); ?></div>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="emp-admin-section">
				<h2><?php esc_html_e( 'نماي سريع', 'employee-management' ); ?></h2>
				<p><?php esc_html_e( 'از منوهاي سمت راست براي مديريت کارمندان، پروژه‌ها، سفارشات، گزارش‌ها و تنظيمات استفاده کنيد.', 'employee-management' ); ?></p>
			</div>
		</div>
		<?php
	}
}
