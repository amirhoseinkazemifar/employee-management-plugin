<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_Admin_Settings {

	/**
	 * Settings map.
	 *
	 * @var array<string,array>
	 */
	private static $fields = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		self::$fields = $this->get_fields();
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Page renderer.
	 *
	 * @return void
	 */
	public static function render_page() {
		?>
		<div class="wrap emp-admin-wrap">
			<h1><?php esc_html_e( 'تنظيمات مديريت کارمندان', 'employee-management' ); ?></h1>
			<form method="post" action="options.php" class="emp-admin-form">
				<?php
				settings_fields( 'emp_settings_group' );
				do_settings_sections( 'emp_admin_settings' );
				submit_button( __( 'ذخيره تنظيمات', 'employee-management' ) );
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Register settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		add_settings_section( 'emp_sms_section', __( 'سامانه ملي پيامک (Melipayamak)', 'employee-management' ), '__return_false', 'emp_admin_settings' );
		add_settings_section( 'emp_sms_patterns_section', __( 'الگوهاي پيامک', 'employee-management' ), '__return_false', 'emp_admin_settings' );
		add_settings_section( 'emp_project_section', __( 'تنظيمات پروژه', 'employee-management' ), '__return_false', 'emp_admin_settings' );
		add_settings_section( 'emp_chat_section', __( 'تنظيمات چت', 'employee-management' ), '__return_false', 'emp_admin_settings' );

		foreach ( self::$fields as $option_key => $field ) {
			register_setting(
				'emp_settings_group',
				$option_key,
				array(
					'type'              => $field['type'],
					'sanitize_callback' => array( $this, 'sanitize_setting' ),
					'default'           => $field['default'],
				)
			);

			add_settings_field(
				$option_key,
				$field['label'],
				array( $this, 'render_field' ),
				'emp_admin_settings',
				$field['section'],
				array(
					'key'   => $option_key,
					'field' => $field,
				)
			);
		}
	}

	/**
	 * Render field.
	 *
	 * @param array $args Field data.
	 * @return void
	 */
	public function render_field( $args ) {
		$key   = $args['key'];
		$field = $args['field'];
		$value = get_option( $key, $field['default'] );

		echo '<div class="emp-setting-field">';

		if ( 'checkbox' === $field['input'] ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $key ) . '" value="yes" ' . checked( 'yes', (string) $value, false ) . '> ' . esc_html__( 'فعال', 'employee-management' ) . '</label>';
		} elseif ( 'number' === $field['input'] ) {
			echo '<input class="regular-text" type="number" min="0" name="' . esc_attr( $key ) . '" value="' . esc_attr( (string) $value ) . '">';
		} else {
			echo '<input class="regular-text" type="text" name="' . esc_attr( $key ) . '" value="' . esc_attr( (string) $value ) . '">';
		}

		if ( ! empty( $field['description'] ) ) {
			echo '<p class="description">' . esc_html( $field['description'] ) . '</p>';
		}

		echo '</div>';
	}

	/**
	 * Sanitize value.
	 *
	 * @param mixed $value Incoming value.
	 * @return mixed
	 */
	public function sanitize_setting( $value ) {
		$current = current_filter();
		$option  = str_replace( 'sanitize_option_', '', $current );
		$field   = self::$fields[ $option ] ?? null;

		if ( ! $field ) {
			return sanitize_text_field( (string) $value );
		}

		if ( 'checkbox' === $field['input'] ) {
			return 'yes' === $value ? 'yes' : 'no';
		}

		if ( 'number' === $field['input'] ) {
			return max( 0, (int) $value );
		}

		if ( 'emp_allowed_file_types' === $option ) {
			$types = array_filter( array_map( 'sanitize_key', array_map( 'trim', explode( ',', (string) $value ) ) ) );
			return implode( ',', array_unique( $types ) );
		}

		return sanitize_text_field( (string) $value );
	}

	/**
	 * Get settings definition.
	 *
	 * @return array<string,array>
	 */
	private function get_fields() {
		return array(
			'emp_sms_username'             => array( 'label' => __( 'نام کاربري', 'employee-management' ), 'section' => 'emp_sms_section', 'default' => '', 'type' => 'string', 'input' => 'text', 'description' => '' ),
			'emp_sms_password'             => array( 'label' => __( 'رمز عبور', 'employee-management' ), 'section' => 'emp_sms_section', 'default' => '', 'type' => 'string', 'input' => 'text', 'description' => '' ),
			'emp_sms_from'                 => array( 'label' => __( 'شماره فرستنده', 'employee-management' ), 'section' => 'emp_sms_section', 'default' => '', 'type' => 'string', 'input' => 'text', 'description' => '' ),
			'emp_sms_enabled'              => array( 'label' => __( 'فعال/غيرفعال', 'employee-management' ), 'section' => 'emp_sms_section', 'default' => 'no', 'type' => 'string', 'input' => 'checkbox', 'description' => '' ),
			'emp_sms_role_seller'          => array( 'label' => __( 'تغيير نقش به فروشنده', 'employee-management' ), 'section' => 'emp_sms_patterns_section', 'default' => '', 'type' => 'string', 'input' => 'text', 'description' => '' ),
			'emp_sms_role_ticket_manager'  => array( 'label' => __( 'تغيير نقش به مدير تيکت', 'employee-management' ), 'section' => 'emp_sms_patterns_section', 'default' => '', 'type' => 'string', 'input' => 'text', 'description' => '' ),
			'emp_sms_project_assigned'     => array( 'label' => __( 'تخصيص پروژه', 'employee-management' ), 'section' => 'emp_sms_patterns_section', 'default' => '', 'type' => 'string', 'input' => 'text', 'description' => '' ),
			'emp_sms_delivery_requested'   => array( 'label' => __( 'درخواست تحويل', 'employee-management' ), 'section' => 'emp_sms_patterns_section', 'default' => '', 'type' => 'string', 'input' => 'text', 'description' => '' ),
			'emp_sms_delivery_confirmed'   => array( 'label' => __( 'تأييد تحويل', 'employee-management' ), 'section' => 'emp_sms_patterns_section', 'default' => '', 'type' => 'string', 'input' => 'text', 'description' => '' ),
			'emp_sms_support_start'        => array( 'label' => __( 'شروع پشتيباني', 'employee-management' ), 'section' => 'emp_sms_patterns_section', 'default' => '', 'type' => 'string', 'input' => 'text', 'description' => '' ),
			'emp_sms_support_end'          => array( 'label' => __( 'پايان پشتيباني', 'employee-management' ), 'section' => 'emp_sms_patterns_section', 'default' => '', 'type' => 'string', 'input' => 'text', 'description' => '' ),
			'emp_sms_new_message_employee' => array( 'label' => __( 'پيام جديد از مشتري (براي کارمند)', 'employee-management' ), 'section' => 'emp_sms_patterns_section', 'default' => '', 'type' => 'string', 'input' => 'text', 'description' => '' ),
			'emp_sms_new_message_customer' => array( 'label' => __( 'پيام جديد از کارمند (براي مشتري)', 'employee-management' ), 'section' => 'emp_sms_patterns_section', 'default' => '', 'type' => 'string', 'input' => 'text', 'description' => '' ),
			'emp_sms_otp_customer'         => array( 'label' => __( 'OTP مشتري', 'employee-management' ), 'section' => 'emp_sms_patterns_section', 'default' => '', 'type' => 'string', 'input' => 'text', 'description' => '' ),
			'emp_sms_otp_employee'         => array( 'label' => __( 'OTP کارمند', 'employee-management' ), 'section' => 'emp_sms_patterns_section', 'default' => '', 'type' => 'string', 'input' => 'text', 'description' => '' ),
			'emp_max_multi_projects'       => array( 'label' => __( 'حداکثر تعداد پروژه چندپروژه‌اي همزمان', 'employee-management' ), 'section' => 'emp_project_section', 'default' => 3, 'type' => 'integer', 'input' => 'number', 'description' => '' ),
			'emp_auto_assign'              => array( 'label' => __( 'تخصيص خودکار پروژه', 'employee-management' ), 'section' => 'emp_project_section', 'default' => 'yes', 'type' => 'string', 'input' => 'checkbox', 'description' => '' ),
			'emp_max_file_size'            => array( 'label' => __( 'حداکثر حجم فايل (MB)', 'employee-management' ), 'section' => 'emp_chat_section', 'default' => 10, 'type' => 'integer', 'input' => 'number', 'description' => '' ),
			'emp_allowed_file_types'       => array( 'label' => __( 'فرمت‌هاي مجاز', 'employee-management' ), 'section' => 'emp_chat_section', 'default' => 'jpg,png,pdf,zip,doc,docx', 'type' => 'string', 'input' => 'text', 'description' => __( 'فرمت‌ها را با کاما جدا کنيد.', 'employee-management' ) ),
		);
	}
}
