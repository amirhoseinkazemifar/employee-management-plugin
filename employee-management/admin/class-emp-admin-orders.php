<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_Admin_Orders {

	/**
	 * Instance.
	 *
	 * @var EMP_Admin_Orders|null
	 */
	private static $instance = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		self::$instance = $this;
		add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
	}

	/**
	 * Static render page.
	 *
	 * @return void
	 */
	public static function render_page() {
		$instance = self::$instance instanceof self ? self::$instance : new self();
		$instance->render_screen();
	}

	/**
	 * Render orders page.
	 *
	 * @return void
	 */
	private function render_screen() {
		if ( ! current_user_can( 'emp_manage_projects' ) ) {
			wp_die( esc_html__( 'شما اجازه دسترسي به اين بخش را نداريد.', 'employee-management' ) );
		}

		$orders = function_exists( 'wc_get_orders' ) ? wc_get_orders( array( 'limit' => 20 ) ) : array();
		echo '<div class="wrap emp-admin-wrap"><h1>' . esc_html__( 'سفارشات و پروژه‌ها', 'employee-management' ) . '</h1><div class="emp-admin-section"><table class="widefat striped emp-admin-table"><thead><tr><th>' . esc_html__( 'سفارش', 'employee-management' ) . '</th><th>' . esc_html__( 'مشتري', 'employee-management' ) . '</th><th>' . esc_html__( 'آيتم‌ها', 'employee-management' ) . '</th></tr></thead><tbody>';
		foreach ( $orders as $order ) {
			echo '<tr><td>#' . esc_html( (string) $order->get_id() ) . '</td><td>' . esc_html( $order->get_formatted_billing_full_name() ) . '</td><td>';
			$this->render_order_projects_summary( $order->get_id() );
			echo '</td></tr>';
		}
		echo '</tbody></table></div></div>';
	}

	/**
	 * Register classic meta box.
	 *
	 * @return void
	 */
	public function register_meta_boxes() {
		add_meta_box( 'emp-order-projects', __( 'پروژه‌هاي کارمندان', 'employee-management' ), array( $this, 'render_meta_box' ), 'shop_order', 'side', 'default' );
		add_meta_box( 'emp-order-projects-hpos', __( 'پروژه‌هاي کارمندان', 'employee-management' ), array( $this, 'render_meta_box' ), 'woocommerce_page_wc-orders', 'side', 'default' );
	}

	/**
	 * Render order meta box.
	 *
	 * @param WP_Post|WC_Order $post_or_order Order context.
	 * @return void
	 */
	public function render_meta_box( $post_or_order ) {
		if ( $post_or_order instanceof WC_Order ) {
			$order_id = $post_or_order->get_id();
		} elseif ( $post_or_order instanceof WP_Post ) {
			$order_id = (int) $post_or_order->ID;
		} else {
			$order_id = 0;
		}
		$this->render_order_projects_summary( $order_id, true );
	}

	/**
	 * Render summary.
	 *
	 * @param int  $order_id Order ID.
	 * @param bool $full     Full mode.
	 * @return void
	 */
	private function render_order_projects_summary( $order_id, $full = false ) {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		global $wpdb;
		$employees = get_users( array( 'role__in' => array( 'seller', 'ticket_manager' ) ) );

		foreach ( $order->get_items() as $item_id => $item ) {
			$project = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}emp_projects WHERE order_id = %d AND order_item_id = %d",
					$order_id,
					$item_id
				)
			);

			echo '<div class="emp-order-line">';
			echo '<strong>' . esc_html( $item->get_name() ) . '</strong>';
			if ( $project ) {
				echo '<p>' . esc_html( sprintf( __( 'پيشرفت: %d%%', 'employee-management' ), EMP_Helpers::get_project_progress( (int) $project->id ) ) ) . '</p>';
				echo '<p>' . esc_html( sprintf( __( 'کارمند: %s', 'employee-management' ), $project->employee_id ? get_the_author_meta( 'display_name', (int) $project->employee_id ) : __( 'تخصيص نشده', 'employee-management' ) ) ) . '</p>';
				if ( $full ) {
					echo '<select class="emp-assign-project" data-project-id="' . esc_attr( (string) $project->id ) . '"><option value="0">' . esc_html__( 'انتخاب کارمند', 'employee-management' ) . '</option>';
					foreach ( $employees as $employee ) {
						echo '<option value="' . esc_attr( (string) $employee->ID ) . '" ' . selected( (int) $project->employee_id, (int) $employee->ID, false ) . '>' . esc_html( $employee->display_name ) . '</option>';
					}
					echo '</select>';
				}
			} else {
				echo '<p>' . esc_html__( 'هنوز پروژه‌اي براي اين آيتم ساخته نشده است.', 'employee-management' ) . '</p>';
			}
			echo '</div>';
		}
	}
}
