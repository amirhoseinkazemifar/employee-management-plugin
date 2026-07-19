<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_Admin_Chat {

	/**
	 * Instance.
	 *
	 * @var EMP_Admin_Chat|null
	 */
	private static $instance = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		self::$instance = $this;
	}

	/**
	 * Static page callback.
	 *
	 * @return void
	 */
	public static function render_page() {
		$instance = self::$instance instanceof self ? self::$instance : new self();
		$instance->render_screen();
	}

	/**
	 * Render admin chat viewer screen.
	 *
	 * @return void
	 */
	private function render_screen() {
		if ( ! current_user_can( 'emp_manage_employees' ) ) {
			wp_die( esc_html__( 'شما اجازه دسترسي به اين بخش را نداريد.', 'employee-management' ) );
		}

		global $wpdb;

		// Nonce verification for filter form submissions.
		$nonce_action = 'emp_admin_chat_filter';
		$filter_submitted = ! empty( $_GET['filter_action'] );

		if ( $filter_submitted ) {
			if ( ! isset( $_GET['emp_chat_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['emp_chat_nonce'] ) ), $nonce_action ) ) {
				wp_die( esc_html__( 'درخواست نامعتبر است.', 'employee-management' ) );
			}
		}

		$selected_project_id = isset( $_GET['project_id'] ) ? absint( wp_unslash( $_GET['project_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$selected_employee_id = isset( $_GET['employee_id'] ) ? absint( wp_unslash( $_GET['employee_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		// Get all projects with at least one chat message.
		$projects = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.id, p.title, p.order_id, p.employee_id,
				        (SELECT COUNT(*) FROM {$wpdb->prefix}emp_chat_messages m WHERE m.project_id = p.id) AS message_count
				 FROM {$wpdb->prefix}emp_projects p
				 HAVING message_count > 0
				 ORDER BY p.id DESC
				 LIMIT %d",
				200
			)
		);

		// If no filter, pick the first project.
		if ( 0 === $selected_project_id && ! empty( $projects ) ) {
			$selected_project_id = (int) $projects[0]->id;
		}

		// Apply employee filter to project list if needed.
		$all_employees = get_users( array( 'role__in' => array( 'seller', 'ticket_manager' ), 'orderby' => 'display_name' ) );

		?>
		<div class="wrap emp-admin-wrap">
			<h1><?php esc_html_e( 'مشاهده چت‌ها', 'employee-management' ); ?></h1>
			<form method="get" class="emp-filter-form">
				<input type="hidden" name="page" value="emp_admin_chat">
				<?php wp_nonce_field( $nonce_action, 'emp_chat_nonce' ); ?>
				<select name="employee_id">
					<option value="0"><?php esc_html_e( 'همه کارمندان', 'employee-management' ); ?></option>
					<?php foreach ( $all_employees as $emp ) : ?>
						<option value="<?php echo esc_attr( (string) $emp->ID ); ?>" <?php selected( $selected_employee_id, (int) $emp->ID ); ?>><?php echo esc_html( $emp->display_name ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="project_id">
					<option value="0"><?php esc_html_e( '— انتخاب پروژه —', 'employee-management' ); ?></option>
					<?php foreach ( $projects as $proj ) :
						if ( $selected_employee_id > 0 && (int) $proj->employee_id !== $selected_employee_id ) {
							continue;
						}
					?>
						<option value="<?php echo esc_attr( (string) $proj->id ); ?>" <?php selected( $selected_project_id, (int) $proj->id ); ?>>
							#<?php echo esc_html( (string) $proj->id ); ?> — <?php echo esc_html( $proj->title ); ?> (<?php echo esc_html( (string) $proj->message_count ); ?> <?php esc_html_e( 'پيام', 'employee-management' ); ?>)
						</option>
					<?php endforeach; ?>
				</select>
				<?php submit_button( __( 'مشاهده', 'employee-management' ), 'secondary', 'filter_action', false ); ?>
			</form>
			<?php if ( $selected_project_id > 0 ) : ?>
				<div class="emp-admin-section">
					<?php $this->render_conversation( $selected_project_id ); ?>
				</div>
			<?php else : ?>
				<div class="emp-admin-section">
					<p><?php esc_html_e( 'هيچ مکالمه‌اي يافت نشد يا پروژه‌اي انتخاب نشده است.', 'employee-management' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render a single project's full conversation.
	 *
	 * @param int $project_id Project ID.
	 * @return void
	 */
	private function render_conversation( $project_id ) {
		global $wpdb;

		$project = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}emp_projects WHERE id = %d",
				$project_id
			)
		);

		if ( ! $project ) {
			echo '<p>' . esc_html__( 'پروژه يافت نشد.', 'employee-management' ) . '</p>';
			return;
		}

		$employee  = $project->employee_id ? get_userdata( (int) $project->employee_id ) : null;
		$messages  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.*, a.file_url, a.file_name
				 FROM {$wpdb->prefix}emp_chat_messages m
				 LEFT JOIN {$wpdb->prefix}emp_chat_attachments a ON a.message_id = m.id
				 WHERE m.project_id = %d
				 ORDER BY m.id ASC",
				$project_id
			),
			ARRAY_A
		);

		// Group attachments per message.
		$grouped = array();
		foreach ( $messages as $row ) {
			$mid = (int) $row['id'];
			if ( ! isset( $grouped[ $mid ] ) ) {
				$grouped[ $mid ] = array(
					'id'          => $mid,
					'sender_id'   => (int) $row['sender_id'],
					'receiver_id' => (int) $row['receiver_id'],
					'message'     => $row['message'],
					'created_at'  => $row['created_at'],
					'is_read'     => (bool) $row['is_read'],
					'attachments' => array(),
				);
			}
			if ( ! empty( $row['file_url'] ) ) {
				$grouped[ $mid ]['attachments'][] = array(
					'name' => $row['file_name'],
					'url'  => $row['file_url'],
				);
			}
		}

		?>
		<h2>
			<?php echo esc_html( sprintf( __( 'مکالمه پروژه #%d: %s', 'employee-management' ), $project->id, $project->title ) ); ?>
		</h2>
		<table class="widefat striped emp-admin-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'شناسه', 'employee-management' ); ?></th>
					<th><?php esc_html_e( 'فرستنده', 'employee-management' ); ?></th>
					<th><?php esc_html_e( 'گيرنده', 'employee-management' ); ?></th>
					<th><?php esc_html_e( 'پيام', 'employee-management' ); ?></th>
					<th><?php esc_html_e( 'پيوست', 'employee-management' ); ?></th>
					<th><?php esc_html_e( 'زمان', 'employee-management' ); ?></th>
					<th><?php esc_html_e( 'خوانده شده', 'employee-management' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $grouped ) ) : ?>
					<tr><td colspan="7"><?php esc_html_e( 'هيچ پيامي وجود ندارد.', 'employee-management' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $grouped as $msg ) : ?>
						<?php
						$sender   = get_userdata( $msg['sender_id'] );
						$receiver = get_userdata( $msg['receiver_id'] );
						$sender_name   = $sender ? $sender->display_name : __( 'ناشناس', 'employee-management' );
						$receiver_name = $receiver ? $receiver->display_name : __( 'ناشناس', 'employee-management' );
						?>
						<tr>
							<td><?php echo esc_html( (string) $msg['id'] ); ?></td>
							<td>
								<?php echo esc_html( $sender_name ); ?>
								<?php if ( $sender && EMP_Roles::is_employee( $sender ) ) : ?>
									<span class="emp-status-badge emp-status-working"><?php esc_html_e( 'کارمند', 'employee-management' ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $receiver_name ); ?></td>
							<td><?php echo nl2br( esc_html( $msg['message'] ) ); ?></td>
							<td>
								<?php if ( ! empty( $msg['attachments'] ) ) : ?>
									<?php foreach ( $msg['attachments'] as $att ) : ?>
										<a href="<?php echo esc_url( $att['url'] ); ?>" target="_blank" rel="noopener noreferrer">
											<?php echo esc_html( $att['name'] ); ?>
										</a><br>
									<?php endforeach; ?>
								<?php else : ?>
									—
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( EMP_Helpers::format_persian_date( $msg['created_at'] ) ); ?></td>
							<td><?php echo $msg['is_read'] ? '<span style="color:green">&#10003;</span>' : '<span style="color:#aaa">&mdash;</span>'; ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
		<p>
			<small>
				<?php if ( $employee ) : ?>
					<?php echo esc_html( sprintf( __( 'کارمند مسئول: %s', 'employee-management' ), $employee->display_name ) ); ?> &nbsp;|&nbsp;
				<?php endif; ?>
				<?php echo esc_html( sprintf( __( 'سفارش: #%d', 'employee-management' ), $project->order_id ) ); ?>
				&nbsp;|&nbsp;
				<?php echo esc_html( sprintf( __( 'وضعيت: %s', 'employee-management' ), $project->status ) ); ?>
			</small>
		</p>
		<?php
	}
}
