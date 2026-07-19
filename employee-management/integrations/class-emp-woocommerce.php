<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_WooCommerce {

	/**
	 * Constructor.
	 */
	public function __construct() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		add_action( 'add_meta_boxes', array( $this, 'register_product_meta_box' ) );
		add_action( 'save_post_product', array( $this, 'save_product_meta' ), 10, 2 );
		// Hardcoded hooks for the two most common trigger statuses.
		add_action( 'woocommerce_order_status_processing', array( $this, 'create_projects_from_order' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'create_projects_from_order' ) );
		add_action( 'init', array( $this, 'register_configured_status_hook' ) );
		add_action( 'add_meta_boxes', array( $this, 'register_order_meta_box' ) );
		add_action( 'wp_ajax_emp_create_order_projects', array( $this, 'ajax_create_order_projects' ) );
	}

	/**
	 * Hook configured order status (skips processing/completed already registered above).
	 *
	 * @return void
	 */
	public function register_configured_status_hook() {
		$status = sanitize_key( (string) get_option( 'emp_project_trigger_status', 'processing' ) );
		// Avoid duplicate registration for statuses hooked in the constructor.
		if ( in_array( $status, array( 'processing', 'completed' ), true ) ) {
			return;
		}
		add_action( 'woocommerce_order_status_' . $status, array( $this, 'create_projects_from_order' ) );
	}

	/**
	 * Product meta box.
	 *
	 * @return void
	 */
	public function register_product_meta_box() {
		add_meta_box( 'emp-product-project-settings', __( 'تنظيمات پروژه', 'employee-management' ), array( $this, 'render_product_meta_box' ), 'product', 'normal', 'default' );
	}

	/**
	 * Order meta box.
	 *
	 * @return void
	 */
	public function register_order_meta_box() {
		add_meta_box( 'emp-order-project-status', __( 'وضعيت پروژه‌ها', 'employee-management' ), array( $this, 'render_order_meta_box' ), 'shop_order', 'normal', 'default' );
		add_meta_box( 'emp-order-project-status-hpos', __( 'وضعيت پروژه‌ها', 'employee-management' ), array( $this, 'render_order_meta_box' ), 'woocommerce_page_wc-orders', 'normal', 'default' );
	}

	/**
	 * Render product settings box.
	 *
	 * @param WP_Post $post Product post.
	 * @return void
	 */
	public function render_product_meta_box( $post ) {
		$project_type = get_post_meta( $post->ID, '_emp_project_type', true );
		$support_days = (int) get_post_meta( $post->ID, '_emp_support_days', true );
		$tasks        = get_post_meta( $post->ID, '_emp_project_tasks', true );
		$tasks        = is_array( $tasks ) ? $tasks : array();
		$project_type = $project_type ? $project_type : 'single';
		$support_days = $support_days > 0 ? $support_days : 30;
		wp_nonce_field( 'emp_product_meta_action', 'emp_product_meta_nonce' );
		?>
		<p>
			<strong><?php esc_html_e( 'نوع پروژه', 'employee-management' ); ?></strong><br>
			<label><input type="radio" name="emp_project_type" value="single" <?php checked( $project_type, 'single' ); ?>> <?php esc_html_e( 'تک‌پروژه‌اي', 'employee-management' ); ?></label>
			&nbsp;&nbsp;
			<label><input type="radio" name="emp_project_type" value="multi" <?php checked( $project_type, 'multi' ); ?>> <?php esc_html_e( 'چندپروژه‌اي', 'employee-management' ); ?></label>
		</p>
		<p>
			<label for="emp_support_days"><strong><?php esc_html_e( 'مدت پشتيباني رايگان (روز)', 'employee-management' ); ?></strong></label><br>
			<input type="number" min="0" class="small-text" id="emp_support_days" name="emp_support_days" value="<?php echo esc_attr( (string) $support_days ); ?>">
		</p>
		<p><strong><?php esc_html_e( 'مراحل پروژه', 'employee-management' ); ?></strong></p>
		<ul class="emp-task-sortable" id="emp-product-tasks">
			<?php if ( empty( $tasks ) ) : ?>
				<?php $tasks = array( __( 'شروع پروژه', 'employee-management' ), __( 'طراحي و اجرا', 'employee-management' ), __( 'تست و تحويل', 'employee-management' ) ); ?>
			<?php endif; ?>
			<?php foreach ( $tasks as $task ) : ?>
				<li><input type="text" class="regular-text" name="emp_project_tasks[]" value="<?php echo esc_attr( (string) $task ); ?>"> <button type="button" class="button-link-delete emp-remove-task"><?php esc_html_e( 'حذف', 'employee-management' ); ?></button></li>
			<?php endforeach; ?>
		</ul>
		<p><button type="button" class="button" id="emp-add-task"><?php esc_html_e( 'افزودن مرحله', 'employee-management' ); ?></button></p>
		<script>
		jQuery(function($){
			$('#emp-add-task').on('click', function(){
				$('#emp-product-tasks').append('<li><input type="text" class="regular-text" name="emp_project_tasks[]" value=""> <button type="button" class="button-link-delete emp-remove-task"><?php echo esc_js( __( 'حذف', 'employee-management' ) ); ?></button></li>');
			});
			$(document).on('click','.emp-remove-task',function(){ $(this).closest('li').remove(); });
		});
		</script>
		<?php
	}

	/**
	 * Save product settings.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public function save_product_meta( $post_id, $post ) {
		if ( ! isset( $_POST['emp_product_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['emp_product_meta_nonce'] ) ), 'emp_product_meta_action' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( 'product' !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$project_type = isset( $_POST['emp_project_type'] ) && 'multi' === sanitize_key( wp_unslash( (string) $_POST['emp_project_type'] ) ) ? 'multi' : 'single';
		$support_days = max( 0, (int) ( isset( $_POST['emp_support_days'] ) ? wp_unslash( $_POST['emp_support_days'] ) : 30 ) );
		$tasks        = isset( $_POST['emp_project_tasks'] ) ? (array) wp_unslash( $_POST['emp_project_tasks'] ) : array();
		$tasks        = array_values( array_filter( array_map( 'sanitize_text_field', $tasks ) ) );

		update_post_meta( $post_id, '_emp_project_type', $project_type );
		update_post_meta( $post_id, '_emp_support_days', $support_days );
		update_post_meta( $post_id, '_emp_project_tasks', $tasks );
	}

	/**
	 * Create projects from order.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public function create_projects_from_order( $order_id ) {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		global $wpdb;
		$projects_table = $wpdb->prefix . 'emp_projects';
		$tasks_table    = $wpdb->prefix . 'emp_project_tasks';
		$auto_assign    = wc_string_to_bool( (string) get_option( 'emp_auto_assign', 'yes' ) );

		foreach ( $order->get_items() as $item_id => $item ) {
			$product_id = (int) $item->get_product_id();
			$existing   = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$projects_table} WHERE order_id = %d AND order_item_id = %d",
					(int) $order_id,
					(int) $item_id
				)
			);

			if ( $existing > 0 ) {
				// Project exists; attempt auto-assign if still unassigned.
				if ( $auto_assign ) {
					$unassigned = (int) $wpdb->get_var(
						$wpdb->prepare(
							"SELECT id FROM {$projects_table} WHERE id = %d AND (employee_id IS NULL OR employee_id = 0) AND status = %s",
							$existing,
							'pending'
						)
					);
					if ( $unassigned > 0 ) {
						$this->auto_assign_project( $existing );
					}
				}
				continue;
			}

			$project_type = get_post_meta( $product_id, '_emp_project_type', true );
			$support_days = (int) get_post_meta( $product_id, '_emp_support_days', true );
			$project_type = $project_type ? $project_type : 'single';
			$support_days = $support_days > 0 ? $support_days : 30;

			$wpdb->insert(
				$projects_table,
				array(
					'order_id'      => (int) $order_id,
					'order_item_id' => (int) $item_id,
					'product_id'    => $product_id,
					'title'         => $item->get_name(),
					'status'        => 'pending',
					'project_type'  => $project_type,
					'support_days'  => $support_days,
					'created_at'    => current_time( 'mysql' ),
					'updated_at'    => current_time( 'mysql' ),
				),
				array( '%d', '%d', '%d', '%s', '%s', '%s', '%d', '%s', '%s' )
			);

			$project_id = (int) $wpdb->insert_id;
			$tasks      = get_post_meta( $product_id, '_emp_project_tasks', true );
			$tasks      = is_array( $tasks ) ? $tasks : array();

			foreach ( array_values( $tasks ) as $index => $task_title ) {
				$wpdb->insert(
					$tasks_table,
					array(
						'project_id'  => $project_id,
						'title'       => sanitize_text_field( $task_title ),
						'is_done'     => 0,
						'sort_order'  => $index,
					),
					array( '%d', '%s', '%d', '%d' )
				);
			}

			if ( $auto_assign ) {
				$this->auto_assign_project( $project_id );
			}

			EMP_Helpers::log_action( get_current_user_id(), 'project_created_from_order', 'order', (int) $order_id, array( 'project_id' => $project_id, 'order_item_id' => $item_id ) );
		}
	}

	/**
	 * Auto assign project from queue.
	 *
	 * @param int $project_id Project ID.
	 * @return void
	 */
	private function auto_assign_project( $project_id ) {
		global $wpdb;

		$queue_row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}emp_project_queue WHERE status = %s ORDER BY requested_at ASC LIMIT %d",
				'waiting',
				1
			)
		);

		if ( ! $queue_row ) {
			return;
		}

		$wpdb->update(
			$wpdb->prefix . 'emp_projects',
			array(
				'employee_id' => (int) $queue_row->user_id,
				'status'      => 'assigned',
				'assigned_at' => current_time( 'mysql' ),
				'assigned_by' => get_current_user_id(),
			),
			array( 'id' => $project_id ),
			array( '%d', '%s', '%s', '%d' ),
			array( '%d' )
		);

		$wpdb->update(
			$wpdb->prefix . 'emp_project_queue',
			array( 'status' => 'assigned' ),
			array( 'id' => (int) $queue_row->id ),
			array( '%s' ),
			array( '%d' )
		);

		$phone = (string) get_user_meta( (int) $queue_row->user_id, 'billing_phone', true );
		EMP_Notifications::add_notification( (int) $queue_row->user_id, 'project_assigned', $project_id, 'project', __( 'پروژه جديدي به شما تخصيص داده شد.', 'employee-management' ) );
		EMP_Helpers::send_sms( $phone, 'project_assigned', array( $project_id ) );
	}

	/**
	 * Render order project status metabox.
	 *
	 * @param WP_Post|WC_Order $post Order post or WC_Order (HPOS).
	 * @return void
	 */
	public function render_order_meta_box( $post ) {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return;
		}

		// Under WooCommerce HPOS the argument is a WC_Order, not a WP_Post.
		if ( $post instanceof WC_Order ) {
			$order = $post;
		} else {
			$order = wc_get_order( $post->ID );
		}

		if ( ! $order ) {
			return;
		}

		global $wpdb;
		$employees = get_users( array( 'role__in' => array( 'seller', 'ticket_manager' ) ) );
		$order_id  = (int) $order->get_id();
		$status    = $order->get_status();

		foreach ( $order->get_items() as $item_id => $item ) {
			$project = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}emp_projects WHERE order_id = %d AND order_item_id = %d",
					$order_id,
					(int) $item_id
				)
			);
			echo '<div class="emp-order-line"><strong>' . esc_html( $item->get_name() ) . '</strong>';
			if ( $project ) {
				echo '<p>' . esc_html( sprintf( __( 'وضعيت: %s', 'employee-management' ), $project->status ) ) . '</p>';
				echo '<p>' . esc_html( sprintf( __( 'پيشرفت: %d%%', 'employee-management' ), EMP_Helpers::get_project_progress( (int) $project->id ) ) ) . '</p>';
				echo '<select class="emp-assign-project" data-project-id="' . esc_attr( (string) $project->id ) . '"><option value="0">' . esc_html__( 'انتخاب کارمند', 'employee-management' ) . '</option>';
				foreach ( $employees as $employee ) {
					echo '<option value="' . esc_attr( (string) $employee->ID ) . '" ' . selected( (int) $project->employee_id, (int) $employee->ID, false ) . '>' . esc_html( $employee->display_name ) . '</option>';
				}
				echo '</select>';
			} else {
				echo '<p>' . esc_html__( 'هنوز پروژه ساخته نشده است.', 'employee-management' ) . '</p>';
				if ( in_array( $status, array( 'processing', 'completed' ), true ) && current_user_can( 'emp_manage_projects' ) ) {
					echo '<button type="button" class="button button-small emp-create-order-projects" data-order-id="' . esc_attr( (string) $order_id ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'emp_create_order_projects_' . $order_id ) ) . '">' . esc_html__( 'ايجاد پروژه', 'employee-management' ) . '</button>';
					echo '<script>
					jQuery(function($){
						$(document).on("click",".emp-create-order-projects",function(){
							var btn=$(this),orderId=btn.data("order-id"),nonce=btn.data("nonce");
							btn.prop("disabled",true).text("' . esc_js( __( 'در حال ايجاد...', 'employee-management' ) ) . '");
							$.post(ajaxurl,{action:"emp_create_order_projects",order_id:orderId,nonce:nonce},function(res){
								if(res.success){location.reload();}else{btn.prop("disabled",false).text("' . esc_js( __( 'ايجاد پروژه', 'employee-management' ) ) . '");}
							});
						});
					});
					</script>';
				}
			}
			echo '</div>';
		}
	}

	/**
	 * AJAX: create projects for an existing order on demand.
	 *
	 * @return void
	 */
	public function ajax_create_order_projects() {
		$order_id = absint( wp_unslash( $_POST['order_id'] ?? 0 ) );
		check_ajax_referer( 'emp_create_order_projects_' . $order_id, 'nonce' );

		if ( ! current_user_can( 'emp_manage_projects' ) ) {
			wp_send_json_error( array( 'message' => __( 'دسترسي غيرمجاز.', 'employee-management' ) ), 403 );
		}

		$this->create_projects_from_order( $order_id );
		wp_send_json_success( array( 'message' => __( 'پروژه‌ها ايجاد شدند.', 'employee-management' ) ) );
	}
}
