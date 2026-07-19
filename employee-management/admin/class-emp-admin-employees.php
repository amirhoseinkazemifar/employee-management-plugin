<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class EMP_Admin_Employees {

	/**
	 * Shared instance.
	 *
	 * @var EMP_Admin_Employees|null
	 */
	private static $instance = null;

	/**
	 * Guard flag to prevent infinite recursion in pre_get_users.
	 *
	 * @var bool
	 */
	private static $in_users_query = false;

	/**
	 * Constructor.
	 */
	public function __construct() {
		self::$instance = $this;
		add_filter( 'manage_users_columns', array( $this, 'add_users_column' ) );
		add_filter( 'manage_users_custom_column', array( $this, 'render_users_column' ), 10, 3 );
		add_action( 'pre_get_users', array( $this, 'customize_users_query' ) );
		add_action( 'admin_notices', array( $this, 'render_pending_projects_notice' ) );
		add_action( 'admin_post_emp_save_employee', array( $this, 'handle_save_employee' ) );
		add_action( 'show_user_profile', array( $this, 'render_user_profile_fields' ) );
		add_action( 'edit_user_profile', array( $this, 'render_user_profile_fields' ) );
		add_action( 'personal_options_update', array( $this, 'save_user_profile_fields' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_user_profile_fields' ) );
	}

	/**
	 * Render page callback.
	 *
	 * @return void
	 */
	public static function render_page() {
		$instance = self::$instance instanceof self ? self::$instance : new self();
		$instance->render_screen();
	}

	/**
	 * Render admin screen.
	 *
	 * @return void
	 */
	private function render_screen() {
		if ( ! current_user_can( 'emp_manage_employees' ) ) {
			wp_die( esc_html__( 'شما اجازه دسترسي به اين بخش را نداريد.', 'employee-management' ) );
		}

		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		echo '<div class="wrap emp-admin-wrap"><h1>' . esc_html__( 'مديريت کارمندان', 'employee-management' ) . '</h1>';

		if ( 'add' === $action || 'edit' === $action ) {
			$this->render_form();
		} else {
			printf(
				'<a href="%s" class="page-title-action">%s</a>',
				esc_url( admin_url( 'admin.php?page=emp_admin_employees&action=add' ) ),
				esc_html__( 'افزودن / ويرايش کارمند', 'employee-management' )
			);
			$list = new EMP_Admin_Employees_List_Table();
			$list->prepare_items();
			echo '<form method="get">';
			echo '<input type="hidden" name="page" value="emp_admin_employees">';
			$list->search_box( __( 'جستجوي کارمند', 'employee-management' ), 'emp-employee' );
			$list->display();
			echo '</form>';
		}

		echo '</div>';
	}

	/**
	 * Render add/edit form.
	 *
	 * @return void
	 */
	private function render_form() {
		$user_id = isset( $_GET['user_id'] ) ? absint( wp_unslash( $_GET['user_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$user    = $user_id ? get_userdata( $user_id ) : false;
		?>
		<div class="emp-admin-section">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'emp_save_employee_action', 'emp_nonce' ); ?>
				<input type="hidden" name="action" value="emp_save_employee">
				<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user_id ); ?>">
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="existing_user_id"><?php esc_html_e( 'کاربر موجود', 'employee-management' ); ?></label></th>
							<td>
								<select name="existing_user_id" id="existing_user_id">
									<option value="0"><?php esc_html_e( 'انتخاب کاربر', 'employee-management' ); ?></option>
									<?php foreach ( get_users( array( 'orderby' => 'display_name', 'order' => 'ASC' ) ) as $existing_user ) : ?>
										<option value="<?php echo esc_attr( (string) $existing_user->ID ); ?>" <?php selected( $user_id, (int) $existing_user->ID ); ?>><?php echo esc_html( $existing_user->display_name . ' (' . $existing_user->user_email . ')' ); ?></option>
									<?php endforeach; ?>
								</select>
								<p class="description"><?php esc_html_e( 'اگر کاربر از قبل وجود دارد، او را انتخاب کنيد.', 'employee-management' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="new_user_name"><?php esc_html_e( 'نام نمايشي', 'employee-management' ); ?></label></th>
							<td><input name="new_user_name" id="new_user_name" type="text" class="regular-text" value="<?php echo esc_attr( $user ? $user->display_name : '' ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="new_user_email"><?php esc_html_e( 'ايميل', 'employee-management' ); ?></label></th>
							<td><input name="new_user_email" id="new_user_email" type="email" class="regular-text" value="<?php echo esc_attr( $user ? $user->user_email : '' ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="new_user_phone"><?php esc_html_e( 'شماره تماس', 'employee-management' ); ?></label></th>
							<td><input name="new_user_phone" id="new_user_phone" type="text" class="regular-text" value="<?php echo esc_attr( $user ? get_user_meta( $user->ID, 'billing_phone', true ) : '' ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="emp_role"><?php esc_html_e( 'نقش کارمند', 'employee-management' ); ?></label></th>
							<td>
								<select name="emp_role" id="emp_role">
									<option value="seller" <?php selected( $user && in_array( 'seller', (array) $user->roles, true ) ); ?>><?php esc_html_e( 'فروشنده', 'employee-management' ); ?></option>
									<option value="ticket_manager" <?php selected( $user && in_array( 'ticket_manager', (array) $user->roles, true ) ); ?>><?php esc_html_e( 'مدير تيکت', 'employee-management' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="emp_commission_percent"><?php esc_html_e( 'درصد کميسيون (%)', 'employee-management' ); ?></label></th>
							<td>
								<?php
								$commission = 0.0;
								if ( $user_id > 0 ) {
									global $wpdb;
									$row = $wpdb->get_row( $wpdb->prepare( "SELECT commission_percent FROM {$wpdb->prefix}emp_employees WHERE user_id = %d", $user_id ) );
									if ( $row ) {
										$commission = (float) $row->commission_percent;
									}
								}
								?>
								<input name="emp_commission_percent" id="emp_commission_percent" type="number" min="0" max="100" step="0.01" class="small-text" value="<?php echo esc_attr( number_format( $commission, 2, '.', '' ) ); ?>">
								<p class="description"><?php esc_html_e( 'درصد کميسيون اين کارمند از هر پروژه (0 تا 100).', 'employee-management' ); ?></p>
							</td>
						</tr>
					</tbody>
				</table>
				<?php submit_button( __( 'ذخيره کارمند', 'employee-management' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Save employee.
	 *
	 * @return void
	 */
	public function handle_save_employee() {
		if ( ! current_user_can( 'emp_manage_employees' ) ) {
			wp_die( esc_html__( 'دسترسي غيرمجاز.', 'employee-management' ) );
		}

		check_admin_referer( 'emp_save_employee_action', 'emp_nonce' );

		$user_id          = absint( wp_unslash( $_POST['user_id'] ?? 0 ) );
		$existing_user_id = absint( wp_unslash( $_POST['existing_user_id'] ?? 0 ) );
		$role             = sanitize_key( wp_unslash( $_POST['emp_role'] ?? 'seller' ) );
		$name             = sanitize_text_field( wp_unslash( $_POST['new_user_name'] ?? '' ) );
		$email            = sanitize_email( wp_unslash( $_POST['new_user_email'] ?? '' ) );
		$phone            = sanitize_text_field( wp_unslash( $_POST['new_user_phone'] ?? '' ) );
		$commission       = min( 100.0, max( 0.0, (float) ( isset( $_POST['emp_commission_percent'] ) ? wp_unslash( $_POST['emp_commission_percent'] ) : 0 ) ) );

		if ( $existing_user_id > 0 ) {
			$user_id = $existing_user_id;
		}

		if ( $user_id <= 0 ) {
			$password = wp_generate_password( 12, true );
			$username = sanitize_user( current( explode( '@', $email ) ) );
			$user_id  = wp_insert_user(
				array(
					'user_login'   => $username . wp_rand( 10, 999 ),
					'user_pass'    => $password,
					'user_email'   => $email,
					'display_name' => $name,
				)
			);
		}

		if ( is_wp_error( $user_id ) || $user_id <= 0 ) {
			wp_safe_redirect( admin_url( 'admin.php?page=emp_admin_employees' ) );
			exit;
		}

		$user = new WP_User( $user_id );
		$user->set_role( $role );

		if ( ! empty( $name ) ) {
			wp_update_user(
				array(
					'ID'           => $user_id,
					'display_name' => $name,
				)
			);
		}

		if ( ! empty( $phone ) ) {
			update_user_meta( $user_id, 'billing_phone', $phone );
		}

		global $wpdb;
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$wpdb->prefix}emp_employees WHERE user_id = %d",
				$user_id
			)
		);

		if ( $exists ) {
			$wpdb->update(
				$wpdb->prefix . 'emp_employees',
				array( 'status' => 'active', 'commission_percent' => $commission, 'updated_at' => current_time( 'mysql' ) ),
				array( 'user_id' => $user_id ),
				array( '%s', '%f', '%s' ),
				array( '%d' )
			);
		} else {
			$wpdb->insert(
				$wpdb->prefix . 'emp_employees',
				array(
					'user_id'            => $user_id,
					'status'             => 'active',
					'commission_percent' => $commission,
				),
				array( '%d', '%s', '%f' )
			);
		}

		EMP_Helpers::log_action( get_current_user_id(), 'employee_saved', 'user', $user_id, array( 'role' => $role ) );
		wp_safe_redirect( admin_url( 'admin.php?page=emp_admin_employees' ) );
		exit;
	}

	/**
	 * Add users table column.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function add_users_column( $columns ) {
		$columns['emp_status'] = __( 'وضعيت کارمندان', 'employee-management' );
		return $columns;
	}

	/**
	 * Render custom users column.
	 *
	 * @param string $output  Current output.
	 * @param string $column  Column key.
	 * @param int    $user_id User ID.
	 * @return string
	 */
	public function render_users_column( $output, $column, $user_id ) {
		if ( 'emp_status' !== $column ) {
			return $output;
		}

		if ( ! EMP_Roles::is_employee( $user_id ) ) {
			return '—';
		}

		$status = EMP_Helpers::get_employee_status( $user_id );
		return '<span class="emp-status-badge emp-status-' . esc_attr( $status ) . '">' . esc_html( $this->get_status_label( $status ) ) . '</span>';
	}

	/**
	 * Order users list.
	 *
	 * @param WP_User_Query $query Query object.
	 * @return void
	 */
	public function customize_users_query( $query ) {
		// Guard against infinite recursion: this method itself calls get_users()
		// which fires pre_get_users again.
		if ( self::$in_users_query ) {
			return;
		}

		if ( ! is_admin() || 'users.php' !== $GLOBALS['pagenow'] ) {
			return;
		}

		self::$in_users_query = true;

		$user_ids = get_users(
			array(
				'role__in'      => array( 'seller', 'ticket_manager' ),
				'fields'        => 'ID',
				'no_found_rows' => true,
			)
		);

		self::$in_users_query = false;

		if ( empty( $user_ids ) ) {
			return;
		}

		$weights = array(
			'delivering' => 1,
			'waiting'    => 2,
			'working'    => 3,
			'idle'       => 4,
		);

		usort(
			$user_ids,
			function ( $left, $right ) use ( $weights ) {
				$left_weight  = $weights[ EMP_Helpers::get_employee_status( $left ) ] ?? 99;
				$right_weight = $weights[ EMP_Helpers::get_employee_status( $right ) ] ?? 99;
				return $left_weight <=> $right_weight;
			}
		);

		$query->set( 'include', $user_ids );
		$query->set( 'orderby', 'include' );
	}

	/**
	 * Show pending notice on users page.
	 *
	 * @return void
	 */
	public function render_pending_projects_notice() {
		if ( ! is_admin() || 'users.php' !== $GLOBALS['pagenow'] ) {
			return;
		}

		global $wpdb;
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}emp_projects WHERE status = %s OR employee_id IS NULL",
				'pending'
			)
		);

		echo '<div class="notice notice-info"><p>' . esc_html( sprintf( __( 'پروژه‌هاي منتظر تخصيص: %d', 'employee-management' ), $count ) ) . '</p></div>';
	}

	/**
	 * Translate status.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	private function get_status_label( $status ) {
		$labels = array(
			'waiting'    => __( 'منتظر پروژه', 'employee-management' ),
			'working'    => __( 'در حال انجام', 'employee-management' ),
			'delivering' => __( 'در انتظار تحويل', 'employee-management' ),
			'idle'       => __( 'آزاد', 'employee-management' ),
		);
		return $labels[ $status ] ?? __( 'نامشخص', 'employee-management' );
	}

	/**
	 * Render bank card and commission fields on WP user profile page.
	 *
	 * @param WP_User $user Profile user.
	 * @return void
	 */
	public function render_user_profile_fields( $user ) {
		if ( ! current_user_can( 'emp_manage_employees' ) && get_current_user_id() !== (int) $user->ID ) {
			return;
		}

		if ( ! EMP_Roles::is_employee( $user ) && ! current_user_can( 'emp_manage_employees' ) ) {
			return;
		}

		global $wpdb;
		$row            = $wpdb->get_row( $wpdb->prepare( "SELECT card_number, updated_at FROM {$wpdb->prefix}emp_bank_info WHERE user_id = %d", $user->ID ) );
		$masked_card    = $row ? EMP_Helpers::mask_card( EMP_Helpers::decrypt_card( $row->card_number ) ) : '';
		$emp_row        = $wpdb->get_row( $wpdb->prepare( "SELECT commission_percent FROM {$wpdb->prefix}emp_employees WHERE user_id = %d", $user->ID ) );
		$commission     = $emp_row ? (float) $emp_row->commission_percent : 0.0;
		?>
		<h2><?php esc_html_e( 'اطلاعات مالي کارمند', 'employee-management' ); ?></h2>
		<table class="form-table" role="presentation">
			<tbody>
				<tr>
					<th scope="row"><label for="emp_card_number"><?php esc_html_e( 'شماره کارت بانکي', 'employee-management' ); ?></label></th>
					<td>
						<?php wp_nonce_field( 'emp_save_profile_' . $user->ID, 'emp_profile_nonce' ); ?>
						<input type="text" id="emp_card_number" name="emp_card_number" class="regular-text" maxlength="19" placeholder="XXXX-XXXX-XXXX-XXXX" value="">
						<?php if ( $masked_card ) : ?>
							<p class="description"><?php echo esc_html( sprintf( __( 'شماره کارت فعلي: %s (به‌روزرساني: %s)', 'employee-management' ), $masked_card, EMP_Helpers::format_persian_date( $row->updated_at ) ) ); ?></p>
						<?php else : ?>
							<p class="description"><?php esc_html_e( 'شماره کارت ثبت نشده است.', 'employee-management' ); ?></p>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'براي تغيير شماره کارت، شماره جديد را وارد کنيد. در صورت خالي بودن، تغييري اعمال نمي‌شود.', 'employee-management' ); ?></p>
					</td>
				</tr>
				<?php if ( current_user_can( 'emp_manage_employees' ) ) : ?>
				<tr>
					<th scope="row"><label for="emp_commission_profile"><?php esc_html_e( 'درصد کميسيون (%)', 'employee-management' ); ?></label></th>
					<td>
						<input type="number" id="emp_commission_profile" name="emp_commission_profile" class="small-text" min="0" max="100" step="0.01" value="<?php echo esc_attr( number_format( $commission, 2, '.', '' ) ); ?>">
						<p class="description"><?php esc_html_e( 'درصد کميسيون اين کارمند از هر پروژه (0 تا 100).', 'employee-management' ); ?></p>
					</td>
				</tr>
				<?php endif; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Save bank card and commission fields from WP user profile.
	 *
	 * @param int $user_id User ID being saved.
	 * @return void
	 */
	public function save_user_profile_fields( $user_id ) {
		if ( ! isset( $_POST['emp_profile_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['emp_profile_nonce'] ) ), 'emp_save_profile_' . $user_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		global $wpdb;

		// Save bank card (only if a new non-empty value is provided).
		$raw_card = isset( $_POST['emp_card_number'] ) ? sanitize_text_field( wp_unslash( $_POST['emp_card_number'] ) ) : '';
		$card     = preg_replace( '/\D+/', '', $raw_card );

		if ( ! empty( $card ) ) {
			if ( strlen( $card ) < 16 || strlen( $card ) > 19 ) {
				// Invalid card length; skip silently.
			} else {
				$encrypted = EMP_Helpers::encrypt_card( $card );
				$existing  = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}emp_bank_info WHERE user_id = %d", $user_id ) );

				if ( $existing ) {
					$wpdb->update(
						$wpdb->prefix . 'emp_bank_info',
						array( 'card_number' => $encrypted, 'updated_at' => current_time( 'mysql' ) ),
						array( 'user_id' => $user_id ),
						array( '%s', '%s' ),
						array( '%d' )
					);
				} else {
					$wpdb->insert(
						$wpdb->prefix . 'emp_bank_info',
						array( 'user_id' => $user_id, 'card_number' => $encrypted, 'updated_at' => current_time( 'mysql' ) ),
						array( '%d', '%s', '%s' )
					);
				}

				EMP_Helpers::log_action( get_current_user_id(), 'bank_card_updated', 'user', $user_id );
			}
		}

		// Save commission (admin only).
		if ( current_user_can( 'emp_manage_employees' ) && isset( $_POST['emp_commission_profile'] ) ) {
			$commission = min( 100.0, max( 0.0, (float) wp_unslash( $_POST['emp_commission_profile'] ) ) );
			$emp_exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}emp_employees WHERE user_id = %d", $user_id ) );

			if ( $emp_exists ) {
				$wpdb->update(
					$wpdb->prefix . 'emp_employees',
					array( 'commission_percent' => $commission, 'updated_at' => current_time( 'mysql' ) ),
					array( 'user_id' => $user_id ),
					array( '%f', '%s' ),
					array( '%d' )
				);
				EMP_Helpers::log_action( get_current_user_id(), 'commission_updated', 'user', $user_id, array( 'commission' => $commission ) );
			}
		}
	}
}

class EMP_Admin_Employees_List_Table extends WP_List_Table {

	/**
	 * Prepare rows.
	 *
	 * @return void
	 */
	public function prepare_items() {
		$search = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
		$role   = isset( $_REQUEST['role_filter'] ) ? sanitize_key( wp_unslash( $_REQUEST['role_filter'] ) ) : '';
		$users  = get_users(
			array(
				'role__in' => array( 'seller', 'ticket_manager' ),
				'search'   => ! empty( $search ) ? '*' . $search . '*' : '',
			)
		);

		$items = array();

		foreach ( $users as $user ) {
			if ( ! empty( $role ) && ! in_array( $role, (array) $user->roles, true ) ) {
				continue;
			}

			$items[] = array(
				'ID'              => $user->ID,
				'avatar'          => get_avatar( $user->ID, 40 ),
				'name'            => $user->display_name,
				'role'            => in_array( 'ticket_manager', (array) $user->roles, true ) ? __( 'مدير تيکت', 'employee-management' ) : __( 'فروشنده', 'employee-management' ),
				'phone'           => get_user_meta( $user->ID, 'billing_phone', true ),
				'active_projects' => $this->get_active_projects_count( $user->ID ),
				'status'          => EMP_Helpers::get_employee_status( $user->ID ),
			);
		}

		$orderby = isset( $_REQUEST['orderby'] ) ? sanitize_key( wp_unslash( $_REQUEST['orderby'] ) ) : 'name';
		$order   = isset( $_REQUEST['order'] ) ? sanitize_key( wp_unslash( $_REQUEST['order'] ) ) : 'asc';

		usort(
			$items,
			function ( $left, $right ) use ( $orderby, $order ) {
				$value = strnatcasecmp( (string) $left[ $orderby ], (string) $right[ $orderby ] );
				return 'desc' === $order ? -$value : $value;
			}
		);

		$per_page     = 20;
		$current_page = $this->get_pagenum();
		$total_items  = count( $items );

		$this->items = array_slice( $items, ( $current_page - 1 ) * $per_page, $per_page );
		$this->set_pagination_args( array( 'total_items' => $total_items, 'per_page' => $per_page ) );
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'avatar'          => __( 'آواتار', 'employee-management' ),
			'name'            => __( 'نام', 'employee-management' ),
			'role'            => __( 'نقش', 'employee-management' ),
			'phone'           => __( 'تلفن', 'employee-management' ),
			'active_projects' => __( 'پروژه‌هاي فعال', 'employee-management' ),
			'status'          => __( 'وضعيت', 'employee-management' ),
			'actions'         => __( 'عمليات', 'employee-management' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'name'            => array( 'name', true ),
			'role'            => array( 'role', false ),
			'active_projects' => array( 'active_projects', false ),
			'status'          => array( 'status', false ),
		);
	}

	/**
	 * Table nav.
	 *
	 * @param string $which Position.
	 * @return void
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		$role = isset( $_REQUEST['role_filter'] ) ? sanitize_key( wp_unslash( $_REQUEST['role_filter'] ) ) : '';
		echo '<div class="alignleft actions"><select name="role_filter"><option value="">' . esc_html__( 'همه نقش‌ها', 'employee-management' ) . '</option>';
		echo '<option value="seller" ' . selected( $role, 'seller', false ) . '>' . esc_html__( 'فروشنده', 'employee-management' ) . '</option>';
		echo '<option value="ticket_manager" ' . selected( $role, 'ticket_manager', false ) . '>' . esc_html__( 'مدير تيکت', 'employee-management' ) . '</option>';
		echo '</select>';
		submit_button( __( 'فيلتر', 'employee-management' ), '', 'filter_action', false );
		echo '</div>';
	}

	/**
	 * Default column renderer.
	 *
	 * @param array  $item Row.
	 * @param string $column_name Column.
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		if ( 'status' === $column_name ) {
			return '<span class="emp-status-badge emp-status-' . esc_attr( $item['status'] ) . '">' . esc_html( $this->get_status_label( $item['status'] ) ) . '</span>';
		}

		if ( 'actions' === $column_name ) {
			$url = admin_url( 'admin.php?page=emp_admin_employees&action=edit&user_id=' . (int) $item['ID'] );
			return '<a class="button button-small" href="' . esc_url( $url ) . '">' . esc_html__( 'ويرايش', 'employee-management' ) . '</a>';
		}

		return (string) $item[ $column_name ];
	}

	/**
	 * Active project count.
	 *
	 * @param int $user_id User ID.
	 * @return int
	 */
	private function get_active_projects_count( $user_id ) {
		global $wpdb;

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}emp_projects WHERE employee_id = %d AND status IN (%s,%s,%s,%s)",
				(int) $user_id,
				'assigned',
				'in_progress',
				'review',
				'delivery_requested'
			)
		);
	}

	/**
	 * Status label.
	 *
	 * @param string $status Status.
	 * @return string
	 */
	private function get_status_label( $status ) {
		$labels = array(
			'waiting'    => __( 'منتظر پروژه', 'employee-management' ),
			'working'    => __( 'در حال انجام', 'employee-management' ),
			'delivering' => __( 'در انتظار تحويل', 'employee-management' ),
			'idle'       => __( 'آزاد', 'employee-management' ),
		);
		return $labels[ $status ] ?? __( 'نامشخص', 'employee-management' );
	}
}
