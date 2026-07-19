<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class EMP_Admin_Logs {

	/**
	 * Instance.
	 *
	 * @var EMP_Admin_Logs|null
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
	 * Render logs screen.
	 *
	 * @return void
	 */
	private function render_screen() {
		if ( ! current_user_can( 'emp_view_reports' ) ) {
			wp_die( esc_html__( 'شما اجازه دسترسي به اين بخش را نداريد.', 'employee-management' ) );
		}

		$list_table = new EMP_Admin_Logs_List_Table();
		$list_table->prepare_items();
		?>
		<div class="wrap emp-admin-wrap">
			<h1><?php esc_html_e( 'گزارش فعاليت', 'employee-management' ); ?></h1>
			<form method="get">
				<input type="hidden" name="page" value="emp_admin_logs">
				<?php wp_nonce_field( 'emp_logs_filter', 'emp_logs_nonce' ); ?>
				<?php $list_table->display(); ?>
			</form>
		</div>
		<?php
	}
}

class EMP_Admin_Logs_List_Table extends WP_List_Table {

	/**
	 * Prepare table items.
	 *
	 * @return void
	 */
	public function prepare_items() {
		global $wpdb;

		// Verify nonce when filtering is applied.
		if ( ! empty( $_REQUEST['filter_action_key'] ) || ! empty( $_REQUEST['filter_actor'] ) || ! empty( $_REQUEST['filter_from'] ) || ! empty( $_REQUEST['filter_to'] ) ) {
			if ( ! isset( $_REQUEST['emp_logs_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['emp_logs_nonce'] ) ), 'emp_logs_filter' ) ) {
				wp_die( esc_html__( 'درخواست نامعتبر است.', 'employee-management' ) );
			}
		}

		$action = isset( $_REQUEST['filter_action_key'] ) ? sanitize_key( wp_unslash( $_REQUEST['filter_action_key'] ) ) : '';
		$actor  = isset( $_REQUEST['filter_actor'] ) ? absint( wp_unslash( $_REQUEST['filter_actor'] ) ) : 0;
		$from   = isset( $_REQUEST['filter_from'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['filter_from'] ) ) : '';
		$to     = isset( $_REQUEST['filter_to'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['filter_to'] ) ) : '';

		$where   = 'WHERE 1=1';
		$params  = array();
		$per_page = 20;
		$current  = $this->get_pagenum();

		if ( ! empty( $action ) ) {
			$where   .= ' AND action = %s';
			$params[] = $action;
		}
		if ( $actor > 0 ) {
			$where   .= ' AND actor_id = %d';
			$params[] = $actor;
		}
		if ( ! empty( $from ) ) {
			$where   .= ' AND DATE(created_at) >= %s';
			$params[] = $from;
		}
		if ( ! empty( $to ) ) {
			$where   .= ' AND DATE(created_at) <= %s';
			$params[] = $to;
		}

		$total_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}emp_logs {$where}";
		$data_sql  = "SELECT * FROM {$wpdb->prefix}emp_logs {$where} ORDER BY created_at DESC LIMIT %d OFFSET %d";
		$data_params = array_merge( $params, array( $per_page, ( $current - 1 ) * $per_page ) );

		$total = empty( $params ) ? (int) $wpdb->get_var( $wpdb->prepare( $total_sql . ' AND %d = %d', 1, 1 ) ) : (int) $wpdb->get_var( $wpdb->prepare( $total_sql, $params ) );
		$items = $wpdb->get_results( $wpdb->prepare( $data_sql, $data_params ), ARRAY_A );

		$this->items = $items;
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		$this->set_pagination_args( array( 'total_items' => $total, 'per_page' => $per_page ) );
	}

	/**
	 * Get columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'created_at'   => __( 'تاريخ', 'employee-management' ),
			'actor_id'     => __( 'کاربر', 'employee-management' ),
			'action'       => __( 'عمليات', 'employee-management' ),
			'subject_type' => __( 'نوع موضوع', 'employee-management' ),
			'subject_id'   => __( 'شناسه موضوع', 'employee-management' ),
			'meta'         => __( 'جزئيات', 'employee-management' ),
		);
	}

	/**
	 * Render filters.
	 *
	 * @param string $which Which.
	 * @return void
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		echo '<div class="alignleft actions">';
		echo '<input type="text" name="filter_action_key" placeholder="' . esc_attr__( 'عمليات', 'employee-management' ) . '" value="' . esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['filter_action_key'] ?? '' ) ) ) . '">';
		echo '<input type="number" name="filter_actor" placeholder="' . esc_attr__( 'شناسه کاربر', 'employee-management' ) . '" value="' . esc_attr( (string) absint( wp_unslash( $_REQUEST['filter_actor'] ?? 0 ) ) ) . '">';
		echo '<input type="date" name="filter_from" value="' . esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['filter_from'] ?? '' ) ) ) . '">';
		echo '<input type="date" name="filter_to" value="' . esc_attr( sanitize_text_field( wp_unslash( $_REQUEST['filter_to'] ?? '' ) ) ) . '">';
		submit_button( __( 'اعمال فيلتر', 'employee-management' ), 'secondary', '', false );
		echo '</div>';
	}

	/**
	 * Default renderer.
	 *
	 * @param array  $item Row item.
	 * @param string $column_name Column key.
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		if ( 'actor_id' === $column_name ) {
			return esc_html( get_the_author_meta( 'display_name', (int) $item['actor_id'] ) ?: __( 'سيستم', 'employee-management' ) );
		}
		if ( 'created_at' === $column_name ) {
			return esc_html( EMP_Helpers::format_persian_date( $item['created_at'] ) );
		}
		if ( 'meta' === $column_name ) {
			return '<code>' . esc_html( (string) $item['meta'] ) . '</code>';
		}
		return esc_html( (string) $item[ $column_name ] );
	}
}
