<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_Admin_Reports {

	/**
	 * Instance.
	 *
	 * @var EMP_Admin_Reports|null
	 */
	private static $instance = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		self::$instance = $this;
	}

	/**
	 * Static render.
	 *
	 * @return void
	 */
	public static function render_page() {
		$instance = self::$instance instanceof self ? self::$instance : new self();
		$instance->render_screen();
	}

	/**
	 * Render screen.
	 *
	 * @return void
	 */
	private function render_screen() {
		global $wpdb;

		$employees = get_users( array( 'role__in' => array( 'seller', 'ticket_manager' ) ) );
		$statuses  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT status, COUNT(*) AS total FROM {$wpdb->prefix}emp_projects WHERE %d = %d GROUP BY status",
				1,
				1
			)
		);
		$logs      = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}emp_logs ORDER BY created_at DESC LIMIT %d",
				10
			)
		);
		$total_projects = 0;
		foreach ( $statuses as $status_row ) {
			$total_projects += (int) $status_row->total;
		}
		?>
		<div class="wrap emp-admin-wrap">
			<h1><?php esc_html_e( 'گزارش‌ها', 'employee-management' ); ?></h1>
			<div class="emp-admin-grid">
				<div class="emp-admin-section">
					<h2><?php esc_html_e( 'آمار کارمندان', 'employee-management' ); ?></h2>
					<table class="widefat striped emp-admin-table"><thead><tr><th><?php esc_html_e( 'کارمند', 'employee-management' ); ?></th><th><?php esc_html_e( 'کل پروژه‌ها', 'employee-management' ); ?></th><th><?php esc_html_e( 'تکميل‌شده', 'employee-management' ); ?></th><th><?php esc_html_e( 'در حال انجام', 'employee-management' ); ?></th></tr></thead><tbody>
					<?php foreach ( $employees as $employee ) : ?>
						<tr>
							<td><?php echo esc_html( $employee->display_name ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $this->count_projects( $employee->ID ) ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $this->count_projects( $employee->ID, 'completed' ) ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $this->count_projects( $employee->ID, 'in_progress' ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody></table>
				</div>
				<div class="emp-admin-section">
					<h2><?php esc_html_e( 'وضعيت پروژه‌ها', 'employee-management' ); ?></h2>
					<div class="emp-chart-list">
						<?php foreach ( $statuses as $status_row ) : ?>
							<?php $percent = $total_projects > 0 ? round( ( (int) $status_row->total / $total_projects ) * 100 ) : 0; ?>
							<div class="emp-chart-item"><span><?php echo esc_html( $this->get_status_label( $status_row->status ) ); ?></span><div class="emp-chart-bar"><span style="width: <?php echo esc_attr( (string) $percent ); ?>%"></span></div><strong><?php echo esc_html( (string) $status_row->total ); ?></strong></div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
			<div class="emp-admin-section">
				<h2><?php esc_html_e( 'فعاليت‌هاي اخير', 'employee-management' ); ?></h2>
				<ul class="emp-activity-feed">
					<?php foreach ( $logs as $log ) : ?>
						<li><strong><?php echo esc_html( get_the_author_meta( 'display_name', (int) $log->actor_id ) ?: __( 'سيستم', 'employee-management' ) ); ?></strong> - <?php echo esc_html( $log->action ); ?> <span><?php echo esc_html( EMP_Helpers::format_persian_date( $log->created_at ) ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
		<?php
	}

	/**
	 * Count projects.
	 *
	 * @param int         $employee_id Employee ID.
	 * @param string|null $status Status.
	 * @return int
	 */
	private function count_projects( $employee_id, $status = null ) {
		global $wpdb;

		$query  = "SELECT COUNT(*) FROM {$wpdb->prefix}emp_projects WHERE employee_id = %d";
		$params = array( (int) $employee_id );

		if ( null !== $status ) {
			$query   .= ' AND status = %s';
			$params[] = $status;
		}

		return (int) $wpdb->get_var( $wpdb->prepare( $query, $params ) );
	}

	/**
	 * Get label.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	private function get_status_label( $status ) {
		$labels = array(
			'pending'            => __( 'منتظر تخصيص', 'employee-management' ),
			'assigned'           => __( 'تخصيص داده شده', 'employee-management' ),
			'in_progress'        => __( 'در حال انجام', 'employee-management' ),
			'review'             => __( 'نياز به بازبيني', 'employee-management' ),
			'delivery_requested' => __( 'درخواست تحويل', 'employee-management' ),
			'completed'          => __( 'تکميل شده', 'employee-management' ),
		);
		return $labels[ $status ] ?? $status;
	}
}
