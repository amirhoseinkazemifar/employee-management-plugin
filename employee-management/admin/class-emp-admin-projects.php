<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_Admin_Projects {

	/**
	 * Instance.
	 *
	 * @var EMP_Admin_Projects|null
	 */
	private static $instance = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		self::$instance = $this;
		add_action( 'admin_post_emp_save_project', array( $this, 'handle_save_project' ) );
		add_action( 'admin_post_emp_delete_project', array( $this, 'handle_delete_project' ) );
		add_action( 'wp_ajax_emp_assign_project', array( $this, 'ajax_assign_project' ) );
	}

	/**
	 * Page callback.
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
		if ( ! current_user_can( 'emp_manage_projects' ) ) {
			wp_die( esc_html__( 'شما اجازه دسترسي به اين بخش را نداريد.', 'employee-management' ) );
		}

		$edit_project_id = isset( $_GET['project_id'] ) ? absint( wp_unslash( $_GET['project_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="wrap emp-admin-wrap">
			<h1><?php esc_html_e( 'مديريت پروژه‌ها', 'employee-management' ); ?></h1>
			<?php if ( $edit_project_id > 0 ) : ?>
				<?php $this->render_edit_form( $edit_project_id ); ?>
			<?php endif; ?>
			<div class="emp-admin-grid emp-projects-grid">
				<div class="emp-admin-section">
					<h2><?php esc_html_e( 'فهرست پروژه‌ها', 'employee-management' ); ?></h2>
					<?php $this->render_projects_table(); ?>
				</div>
				<div class="emp-admin-section">
					<h2><?php esc_html_e( 'مديريت صف انتظار', 'employee-management' ); ?></h2>
					<?php $this->render_queue_table(); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render project editor.
	 *
	 * @param int $project_id Project ID.
	 * @return void
	 */
	private function render_edit_form( $project_id ) {
		global $wpdb;

		$project = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}emp_projects WHERE id = %d",
				$project_id
			)
		);

		if ( ! $project ) {
			return;
		}

		$employees = get_users( array( 'role__in' => array( 'seller', 'ticket_manager' ), 'orderby' => 'display_name' ) );
		$tasks     = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}emp_project_tasks WHERE project_id = %d ORDER BY sort_order ASC, id ASC",
				$project_id
			)
		);
		?>
		<div class="emp-admin-section">
			<h2><?php esc_html_e( 'ويرايش پروژه', 'employee-management' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'emp_save_project_action', 'emp_nonce' ); ?>
				<input type="hidden" name="action" value="emp_save_project">
				<input type="hidden" name="project_id" value="<?php echo esc_attr( (string) $project_id ); ?>">
				<table class="form-table"><tbody>
					<tr><th><label for="project_status"><?php esc_html_e( 'وضعيت', 'employee-management' ); ?></label></th><td><select id="project_status" name="project_status">
						<?php foreach ( $this->get_status_options() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $project->status, $value ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select></td></tr>
					<tr><th><label for="employee_id"><?php esc_html_e( 'کارمند مسئول', 'employee-management' ); ?></label></th><td><select id="employee_id" name="employee_id"><option value="0"><?php esc_html_e( 'بدون تخصيص', 'employee-management' ); ?></option><?php foreach ( $employees as $employee ) : ?><option value="<?php echo esc_attr( (string) $employee->ID ); ?>" <?php selected( (int) $project->employee_id, (int) $employee->ID ); ?>><?php echo esc_html( $employee->display_name ); ?></option><?php endforeach; ?></select></td></tr>
				</tbody></table>
				<h3><?php esc_html_e( 'مراحل پروژه', 'employee-management' ); ?></h3>
				<ul class="emp-task-sortable">
					<?php foreach ( $tasks as $task ) : ?>
						<li><label><input type="checkbox" disabled <?php checked( (int) $task->is_done, 1 ); ?>> <?php echo esc_html( $task->title ); ?></label></li>
					<?php endforeach; ?>
				</ul>
				<?php submit_button( __( 'ذخيره تغييرات پروژه', 'employee-management' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Save project.
	 *
	 * @return void
	 */
	public function handle_save_project() {
		if ( ! current_user_can( 'emp_manage_projects' ) ) {
			wp_die( esc_html__( 'دسترسي غيرمجاز.', 'employee-management' ) );
		}

		check_admin_referer( 'emp_save_project_action', 'emp_nonce' );

		global $wpdb;
		$project_id  = absint( wp_unslash( $_POST['project_id'] ?? 0 ) );
		$employee_id = absint( wp_unslash( $_POST['employee_id'] ?? 0 ) );
		$status      = sanitize_key( wp_unslash( $_POST['project_status'] ?? 'pending' ) );

		$data = array(
			'status'      => $status,
			'employee_id' => $employee_id > 0 ? $employee_id : null,
			'updated_at'  => current_time( 'mysql' ),
		);

		$formats = array( '%s', '%d', '%s' );

		if ( $employee_id > 0 ) {
			$data['assigned_at'] = current_time( 'mysql' );
			$data['assigned_by'] = get_current_user_id();
			$formats[]           = '%s';
			$formats[]           = '%d';
		}

		$wpdb->update( $wpdb->prefix . 'emp_projects', $data, array( 'id' => $project_id ), $formats, array( '%d' ) );

		if ( $employee_id > 0 ) {
			EMP_Notifications::add_notification( $employee_id, 'project_assigned', $project_id, 'project', __( 'پروژه جديدي به شما تخصيص داده شد.', 'employee-management' ) );
		}

		EMP_Helpers::log_action( get_current_user_id(), 'project_saved', 'project', $project_id, array( 'employee_id' => $employee_id, 'status' => $status ) );
		wp_safe_redirect( admin_url( 'admin.php?page=emp_admin_projects' ) );
		exit;
	}

	/**
	 * Delete project.
	 *
	 * @return void
	 */
	public function handle_delete_project() {
		if ( ! current_user_can( 'emp_manage_projects' ) ) {
			wp_die( esc_html__( 'دسترسي غيرمجاز.', 'employee-management' ) );
		}

		check_admin_referer( 'emp_delete_project_action', 'emp_nonce' );

		global $wpdb;
		$project_id = absint( wp_unslash( $_GET['project_id'] ?? 0 ) );
		$wpdb->delete( $wpdb->prefix . 'emp_project_tasks', array( 'project_id' => $project_id ), array( '%d' ) );
		$wpdb->delete( $wpdb->prefix . 'emp_projects', array( 'id' => $project_id ), array( '%d' ) );

		EMP_Helpers::log_action( get_current_user_id(), 'project_deleted', 'project', $project_id );
		wp_safe_redirect( admin_url( 'admin.php?page=emp_admin_projects' ) );
		exit;
	}

	/**
	 * Ajax assignment.
	 *
	 * @return void
	 */
	public function ajax_assign_project() {
		check_ajax_referer( 'emp_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'emp_manage_projects' ) ) {
			wp_send_json_error( array( 'message' => __( 'دسترسي غيرمجاز.', 'employee-management' ) ), 403 );
		}

		global $wpdb;
		$project_id  = absint( wp_unslash( $_POST['project_id'] ?? 0 ) );
		$employee_id = absint( wp_unslash( $_POST['employee_id'] ?? 0 ) );

		$wpdb->update(
			$wpdb->prefix . 'emp_projects',
			array(
				'employee_id' => $employee_id,
				'status'      => $employee_id > 0 ? 'assigned' : 'pending',
				'assigned_at' => current_time( 'mysql' ),
				'assigned_by' => get_current_user_id(),
			),
			array( 'id' => $project_id ),
			array( '%d', '%s', '%s', '%d' ),
			array( '%d' )
		);

		EMP_Helpers::log_action( get_current_user_id(), 'project_assigned', 'project', $project_id, array( 'employee_id' => $employee_id ) );
		wp_send_json_success( array( 'message' => __( 'تخصيص پروژه انجام شد.', 'employee-management' ) ) );
	}

	/**
	 * Projects table.
	 *
	 * @return void
	 */
	private function render_projects_table() {
		global $wpdb;
		$status   = isset( $_GET['status_filter'] ) ? sanitize_key( wp_unslash( $_GET['status_filter'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$query    = "SELECT * FROM {$wpdb->prefix}emp_projects";
		$params   = array();

		if ( ! empty( $status ) ) {
			$query   .= ' WHERE status = %s';
			$params[] = $status;
		}

		$projects = empty( $params ) ? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}emp_projects WHERE %d = %d ORDER BY created_at DESC", 1, 1 ) ) : $wpdb->get_results( $wpdb->prepare( $query . ' ORDER BY created_at DESC', $params ) );
		?>
		<form method="get" class="emp-filter-form">
			<input type="hidden" name="page" value="emp_admin_projects">
			<select name="status_filter">
				<option value=""><?php esc_html_e( 'همه وضعيت‌ها', 'employee-management' ); ?></option>
				<?php foreach ( $this->get_status_options() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $status, $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( 'فيلتر', 'employee-management' ), 'secondary', '', false ); ?>
		</form>
		<table class="widefat striped emp-admin-table"><thead><tr><th><?php esc_html_e( 'شناسه', 'employee-management' ); ?></th><th><?php esc_html_e( 'عنوان', 'employee-management' ); ?></th><th><?php esc_html_e( 'وضعيت', 'employee-management' ); ?></th><th><?php esc_html_e( 'کارمند', 'employee-management' ); ?></th><th><?php esc_html_e( 'پيشرفت', 'employee-management' ); ?></th><th><?php esc_html_e( 'عمليات', 'employee-management' ); ?></th></tr></thead><tbody>
		<?php foreach ( $projects as $project ) : ?>
			<tr>
				<td>#<?php echo esc_html( (string) $project->id ); ?></td>
				<td><?php echo esc_html( $project->title ); ?></td>
				<td><span class="emp-status-badge emp-status-<?php echo esc_attr( $project->status ); ?>"><?php echo esc_html( $this->get_status_options()[ $project->status ] ?? $project->status ); ?></span></td>
				<td><?php echo esc_html( $project->employee_id ? get_the_author_meta( 'display_name', (int) $project->employee_id ) : __( 'تخصيص نشده', 'employee-management' ) ); ?></td>
				<td><?php echo esc_html( EMP_Helpers::get_project_progress( (int) $project->id ) ); ?>%</td>
				<td><a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=emp_admin_projects&project_id=' . (int) $project->id ) ); ?>"><?php esc_html_e( 'ويرايش', 'employee-management' ); ?></a> <a class="button button-small emp-confirm-action" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=emp_delete_project&project_id=' . (int) $project->id ), 'emp_delete_project_action', 'emp_nonce' ) ); ?>"><?php esc_html_e( 'حذف', 'employee-management' ); ?></a></td>
			</tr>
		<?php endforeach; ?>
		</tbody></table>
		<?php
	}

	/**
	 * Queue table.
	 *
	 * @return void
	 */
	private function render_queue_table() {
		global $wpdb;
		$queue = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}emp_project_queue WHERE status = %s ORDER BY requested_at ASC",
				'waiting'
			)
		);

		echo '<table class="widefat striped emp-admin-table"><thead><tr><th>' . esc_html__( 'کارمند', 'employee-management' ) . '</th><th>' . esc_html__( 'زمان درخواست', 'employee-management' ) . '</th><th>' . esc_html__( 'وضعيت فعلي', 'employee-management' ) . '</th></tr></thead><tbody>';
		foreach ( $queue as $item ) {
			echo '<tr><td>' . esc_html( get_the_author_meta( 'display_name', (int) $item->user_id ) ) . '</td><td>' . esc_html( EMP_Helpers::format_persian_date( $item->requested_at ) ) . '</td><td><span class="emp-status-badge emp-status-waiting">' . esc_html__( 'منتظر تخصيص', 'employee-management' ) . '</span></td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Get status options.
	 *
	 * @return array
	 */
	private function get_status_options() {
		return array(
			'pending'            => __( 'منتظر تخصيص', 'employee-management' ),
			'assigned'           => __( 'تخصيص داده شده', 'employee-management' ),
			'in_progress'        => __( 'در حال انجام', 'employee-management' ),
			'review'             => __( 'نياز به بازبيني', 'employee-management' ),
			'delivery_requested' => __( 'درخواست تحويل', 'employee-management' ),
			'completed'          => __( 'تکميل شده', 'employee-management' ),
		);
	}
}
