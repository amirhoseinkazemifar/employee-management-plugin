<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'EMP_Ajax' ) ) {
    class EMP_Ajax {
        protected $panel_logic;
        protected $chat_logic;
        protected $otp_logic;

        public function __construct() {
            $this->panel_logic = new EMP_Employee_Panel();
            $this->chat_logic  = new EMP_Chat();
            $this->otp_logic   = new EMP_OTP();
        }

        public function register() {
            $actions = array(
                'emp_mark_task'               => 'mark_task',
                'emp_request_project'         => 'request_project',
                'emp_deliver_project'         => 'deliver_project',
                'emp_save_bank_card'          => 'save_bank_card',
                'emp_send_message'            => 'send_message',
                'emp_load_messages'           => 'load_messages',
                'emp_upload_attachment'       => 'upload_attachment',
                'emp_get_notifications'       => 'get_notifications',
                'emp_mark_notifications_read' => 'mark_notifications_read',
                'emp_send_otp'                => 'send_otp',
                'emp_verify_otp'              => 'verify_otp',
            );

            foreach ( $actions as $action => $method ) {
                add_action( 'wp_ajax_' . $action, array( $this, $method ) );
                add_action( 'wp_ajax_nopriv_' . $action, array( $this, $method ) );
            }
        }

        protected function verify_nonce() {
            $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
            return $nonce && wp_verify_nonce( $nonce, 'emp_frontend_nonce' );
        }

        protected function require_nonce() {
            if ( ! $this->verify_nonce() ) {
                wp_send_json_error( array( 'message' => 'اعتبارسنجی درخواست ناموفق بود.' ), 403 );
            }
        }

        protected function require_login() {
            if ( ! is_user_logged_in() ) {
                wp_send_json_error( array( 'message' => 'برای ادامه ابتدا وارد شوید.' ), 401 );
            }
        }

        protected function normalize_digits( $value ) {
            return translate_persian_to_english_numbers( (string) $value );
        }

        public function mark_task() {
            $this->require_nonce();
            $this->require_login();

            $user_id    = get_current_user_id();
            $project_id = isset( $_POST['project_id'] ) ? absint( wp_unslash( $_POST['project_id'] ) ) : 0;
            $task_id    = isset( $_POST['task_id'] ) ? absint( wp_unslash( $_POST['task_id'] ) ) : 0;
            $is_done    = ! empty( $_POST['is_done'] ) && '1' === (string) wp_unslash( $_POST['is_done'] );

            if ( ! EMP_Employee_Panel::is_employee( $user_id ) || ! $this->panel_logic->employee_owns_project( $user_id, $project_id ) ) {
                wp_send_json_error( array( 'message' => 'دسترسی به این پروژه برای شما مجاز نیست.' ), 403 );
            }

            $tasks = $this->panel_logic->get_project_tasks( $project_id );
            $target_index = null;
            foreach ( $tasks as $index => $task ) {
                if ( (int) $task['id'] === $task_id ) {
                    $target_index = $index;
                    break;
                }
            }

            if ( null === $target_index ) {
                wp_send_json_error( array( 'message' => 'مرحله موردنظر پیدا نشد.' ), 404 );
            }

            if ( $is_done ) {
                if ( $target_index > 0 && empty( $tasks[ $target_index - 1 ]['is_done'] ) ) {
                    wp_send_json_error( array( 'message' => 'ابتدا باید مرحله قبلی تکمیل شود.' ), 422 );
                }
            } else {
                foreach ( array_slice( $tasks, $target_index + 1 ) as $later_task ) {
                    if ( ! empty( $later_task['is_done'] ) ) {
                        wp_send_json_error( array( 'message' => 'تا زمانی که مراحل بعدی فعال هستند، امکان برداشتن این تیک وجود ندارد.' ), 422 );
                    }
                }
            }

            $table   = $this->panel_logic->table( 'tasks' );
            $columns = $this->panel_logic->get_columns( $table );
            $data    = array();
            $format  = array();

            if ( in_array( 'is_done', $columns, true ) ) {
                $data['is_done'] = $is_done ? 1 : 0;
                $format[]        = '%d';
            } elseif ( in_array( 'is_completed', $columns, true ) ) {
                $data['is_completed'] = $is_done ? 1 : 0;
                $format[]             = '%d';
            } elseif ( in_array( 'status', $columns, true ) ) {
                $data['status'] = $is_done ? 'done' : 'pending';
                $format[]       = '%s';
            }

            if ( in_array( 'updated_at', $columns, true ) ) {
                $data['updated_at'] = current_time( 'mysql' );
                $format[]           = '%s';
            }

            if ( empty( $data ) ) {
                wp_send_json_error( array( 'message' => 'ساختار مرحله‌ها قابل به‌روزرسانی نیست.' ), 500 );
            }

            $this->panel_logic->wpdb->update( $table, $data, array( 'id' => $task_id ), $format, array( '%d' ) );
            $tasks = $this->panel_logic->get_project_tasks( $project_id );
            $progress = $this->panel_logic->recalculate_progress( $project_id );

            wp_send_json_success(
                array(
                    'message'         => 'وضعیت مرحله با موفقیت ذخیره شد.',
                    'progress'        => $progress,
                    'all_tasks_done'  => $this->panel_logic->are_all_tasks_done( $tasks ),
                    'completed_count' => count( array_filter( $tasks, static function ( $task ) { return ! empty( $task['is_done'] ); } ) ),
                )
            );
        }

        public function request_project() {
            $this->require_nonce();
            $this->require_login();

            $user_id = get_current_user_id();
            if ( ! EMP_Employee_Panel::is_employee( $user_id ) ) {
                wp_send_json_error( array( 'message' => 'فقط کارمندان می‌توانند درخواست پروژه ثبت کنند.' ), 403 );
            }

            $state = $this->panel_logic->can_request_project( $user_id );
            if ( empty( $state['allowed'] ) ) {
                wp_send_json_error( array( 'message' => $state['message'] ), 422 );
            }

            $table = $this->panel_logic->table( 'queue' );
            if ( ! $this->panel_logic->has_table( $table ) ) {
                wp_send_json_error( array( 'message' => 'صف درخواست پروژه هنوز آماده نیست.' ), 500 );
            }

            global $wpdb;
            $existing = (int) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$table} WHERE user_id = %d AND status IN ('waiting','pending')",
                    $user_id
                )
            );
            if ( $existing ) {
                wp_send_json_error( array( 'message' => 'درخواست شما قبلاً ثبت شده است.' ), 409 );
            }

            $wpdb->insert(
                $table,
                array(
                    'user_id'      => (int) $user_id,
                    'status'       => 'waiting',
                    'requested_at' => current_time( 'mysql' ),
                ),
                array( '%d', '%s', '%s' )
            );
            EMP_Notifications::add_notification( $user_id, 'queue_entered', 0, 'queue', __( 'درخواست پروژه جديد ثبت شد.', 'employee-management' ) );
            wp_send_json_success( array( 'message' => 'درخواست پروژه جديد با موفقيت ثبت شد.' ) );
        }

        public function deliver_project() {
            $this->require_nonce();
            $this->require_login();

            $user_id    = get_current_user_id();
            $project_id = isset( $_POST['project_id'] ) ? absint( wp_unslash( $_POST['project_id'] ) ) : 0;

            if ( ! EMP_Employee_Panel::is_employee( $user_id ) || ! $this->panel_logic->employee_owns_project( $user_id, $project_id ) ) {
                wp_send_json_error( array( 'message' => 'اجازه تحویل این پروژه را ندارید.' ), 403 );
            }

            $tasks = $this->panel_logic->get_project_tasks( $project_id );
            if ( ! $this->panel_logic->are_all_tasks_done( $tasks ) ) {
                wp_send_json_error( array( 'message' => 'تا قبل از تکمیل همه مراحل، امکان تحویل پروژه وجود ندارد.' ), 422 );
            }

            $table   = $this->panel_logic->table( 'projects' );
            $columns = $this->panel_logic->get_columns( $table );
            $data    = array();
            $format  = array();

            $status_col = $this->panel_logic->pick_column( $table, array( 'status', 'project_status', 'state' ) );
            if ( $status_col ) {
                $data[ $status_col ] = 'delivering';
                $format[]            = '%s';
            }
            if ( in_array( 'delivery_requested_at', $columns, true ) ) {
                $data['delivery_requested_at'] = current_time( 'mysql' );
                $format[]                      = '%s';
            }
            if ( in_array( 'updated_at', $columns, true ) ) {
                $data['updated_at'] = current_time( 'mysql' );
                $format[]           = '%s';
            }

            $this->panel_logic->wpdb->update( $table, $data, array( 'id' => $project_id ), $format, array( '%d' ) );
            $admins = get_users( array( 'role' => 'administrator', 'fields' => 'ID' ) );
            foreach ( $admins as $admin_id ) {
                $this->panel_logic->send_sms_notification( 'project_delivery_request', $admin_id, array( 'project_id' => $project_id ) );
                $this->panel_logic->add_notification( $admin_id, 'درخواست تحویل پروژه', 'یک درخواست تحویل پروژه جدید ثبت شده است.', '' );
            }

            wp_send_json_success( array( 'message' => 'درخواست تحویل پروژه با موفقیت ثبت شد.' ) );
        }

        public function save_bank_card() {
            $this->require_nonce();
            $this->require_login();

            $user_id = get_current_user_id();
            if ( ! EMP_Employee_Panel::is_employee( $user_id ) ) {
                wp_send_json_error( array( 'message' => 'فقط کارمندان می‌توانند شماره کارت ثبت کنند.' ), 403 );
            }

            $card_number = isset( $_POST['card_number'] ) ? preg_replace( '/\D+/', '', $this->normalize_digits( wp_unslash( $_POST['card_number'] ) ) ) : '';
            if ( strlen( $card_number ) !== 16 ) {
                wp_send_json_error( array( 'message' => 'شماره کارت باید ۱۶ رقم باشد.' ), 422 );
            }

            $table   = $this->panel_logic->table( 'bank' );
            $usercol = $this->panel_logic->pick_column( $table, array( 'user_id', 'employee_id', 'employee_user_id' ) );
            if ( ! $usercol || ! $this->panel_logic->has_table( $table ) ) {
                wp_send_json_error( array( 'message' => 'بخش اطلاعات بانکی هنوز آماده نیست.' ), 500 );
            }

            $row = $this->panel_logic->wpdb->get_row(
                $this->panel_logic->wpdb->prepare( "SELECT id FROM {$table} WHERE {$usercol} = %d LIMIT 1", $user_id ),
                ARRAY_A
            );
            $data = array( $usercol => $user_id );
            $format = array( '%d' );
            if ( in_array( 'card_encrypted', $this->panel_logic->get_columns( $table ), true ) ) {
                $data['card_encrypted'] = EMP_Employee_Panel::encrypt_card( $card_number );
                $format[]               = '%s';
            } elseif ( in_array( 'encrypted_card', $this->panel_logic->get_columns( $table ), true ) ) {
                $data['encrypted_card'] = EMP_Employee_Panel::encrypt_card( $card_number );
                $format[]               = '%s';
            } else {
                $data['card_number'] = EMP_Employee_Panel::encrypt_card( $card_number );
                $format[]            = '%s';
            }
            if ( in_array( 'updated_at', $this->panel_logic->get_columns( $table ), true ) ) {
                $data['updated_at'] = current_time( 'mysql' );
                $format[]           = '%s';
            }

            if ( $row ) {
                $this->panel_logic->wpdb->update( $table, $data, array( 'id' => (int) $row['id'] ), $format, array( '%d' ) );
            } else {
                if ( in_array( 'created_at', $this->panel_logic->get_columns( $table ), true ) ) {
                    $data['created_at'] = current_time( 'mysql' );
                    $format[]           = '%s';
                }
                $this->panel_logic->wpdb->insert( $table, $data, $format );
            }

            wp_send_json_success(
                array(
                    'message'     => 'شماره کارت با موفقیت ذخیره شد.',
                    'masked_card' => EMP_Employee_Panel::mask_card( $card_number ),
                )
            );
        }

        public function send_message() {
            $this->require_nonce();
            $this->require_login();

            $user_id       = get_current_user_id();
            $project_id    = isset( $_POST['project_id'] ) ? absint( wp_unslash( $_POST['project_id'] ) ) : 0;
            $message       = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
            $attachment_id = isset( $_POST['attachment_id'] ) ? absint( wp_unslash( $_POST['attachment_id'] ) ) : 0;

            if ( ! $this->panel_logic->user_has_access_to_project( $user_id, $project_id ) ) {
                wp_send_json_error( array( 'message' => 'دسترسی شما به این گفتگو معتبر نیست.' ), 403 );
            }

            if ( '' === trim( $message ) && ! $attachment_id ) {
                wp_send_json_error( array( 'message' => 'پیام خالی قابل ارسال نیست.' ), 422 );
            }

            $project = $this->panel_logic->get_project( $project_id );
            $receiver_id = EMP_Employee_Panel::is_employee( $user_id ) ? (int) $project['customer_id'] : (int) $project['employee_id'];
            $table = $this->panel_logic->table( 'messages' );
            if ( ! $this->panel_logic->has_table( $table ) ) {
                wp_send_json_error( array( 'message' => 'زیرساخت پیام‌رسان هنوز آماده نیست.' ), 500 );
            }

            $data = array(
                'project_id'   => $project_id,
                'sender_id'    => $user_id,
                'receiver_id'  => $receiver_id,
                'message'      => $message,
                'created_at'   => current_time( 'mysql' ),
                'is_read'      => 0,
            );
            $format = array( '%d', '%d', '%d', '%s', '%s', '%d' );
            $this->panel_logic->wpdb->insert( $table, $data, $format );
            $message_id = (int) $this->panel_logic->wpdb->insert_id;

            if ( $attachment_id ) {
                $attachments_table = $this->panel_logic->table( 'attachments' );
                if ( $this->panel_logic->has_table( $attachments_table ) ) {
                    $this->panel_logic->wpdb->update(
                        $attachments_table,
                        array( 'message_id' => $message_id ),
                        array( 'id' => $attachment_id ),
                        array( '%d' ),
                        array( '%d' )
                    );
                }
            }

            if ( $receiver_id && ! $this->chat_logic->is_online( $receiver_id, $project_id ) ) {
                $event = EMP_Employee_Panel::is_employee( $user_id ) ? 'employee_message_to_customer' : 'customer_message_to_employee';
                $this->panel_logic->send_sms_notification( $event, $receiver_id, array( 'project_id' => $project_id ) );
            }

            $messages = $this->chat_logic->get_messages( $project_id, $user_id, max( 0, $message_id - 1 ) );
            $message_html = '';
            foreach ( $messages['messages'] as $item ) {
                if ( (int) $item['id'] === $message_id ) {
                    $message_html = $this->chat_logic->format_message_html( $item, $user_id );
                    break;
                }
            }

            wp_send_json_success(
                array(
                    'message'      => 'پیام شما ارسال شد.',
                    'message_html' => $message_html,
                    'last_id'      => $message_id,
                )
            );
        }

        public function load_messages() {
            $this->require_nonce();
            $this->require_login();

            $user_id    = get_current_user_id();
            $project_id = isset( $_POST['project_id'] ) ? absint( wp_unslash( $_POST['project_id'] ) ) : 0;
            $last_id    = isset( $_POST['last_id'] ) ? absint( wp_unslash( $_POST['last_id'] ) ) : 0;

            if ( ! $this->panel_logic->user_has_access_to_project( $user_id, $project_id ) ) {
                wp_send_json_error( array( 'message' => 'دسترسی شما به این گفتگو معتبر نیست.' ), 403 );
            }

            $messages = $this->chat_logic->get_messages( $project_id, $user_id, $last_id );
            $table    = $this->panel_logic->table( 'messages' );
            if ( $this->panel_logic->has_table( $table ) ) {
                $receiver_col = $this->panel_logic->pick_column( $table, array( 'receiver_id', 'receiver_user_id', 'target_user_id' ) );
                if ( $receiver_col && in_array( 'is_read', $this->panel_logic->get_columns( $table ), true ) ) {
                    $this->panel_logic->wpdb->query(
                        $this->panel_logic->wpdb->prepare(
                            "UPDATE {$table} SET is_read = 1 WHERE project_id = %d AND {$receiver_col} = %d AND is_read = 0",
                            $project_id,
                            $user_id
                        )
                    );
                }
            }

            wp_send_json_success(
                array(
                    'html'    => $messages['html'],
                    'last_id' => $messages['last_id'],
                )
            );
        }

        public function upload_attachment() {
            $this->require_nonce();
            $this->require_login();

            $user_id    = get_current_user_id();
            $project_id = isset( $_POST['project_id'] ) ? absint( wp_unslash( $_POST['project_id'] ) ) : 0;

            if ( ! $this->panel_logic->user_has_access_to_project( $user_id, $project_id ) ) {
                wp_send_json_error( array( 'message' => 'دسترسی شما به این گفتگو معتبر نیست.' ), 403 );
            }

            if ( empty( $_FILES['file'] ) || empty( $_FILES['file']['name'] ) ) {
                wp_send_json_error( array( 'message' => 'فایلی برای بارگذاری انتخاب نشده است.' ), 422 );
            }

            $file = $_FILES['file'];
            $allowed = array( 'jpg', 'jpeg', 'png', 'pdf', 'zip', 'rar', 'doc', 'docx', 'xls', 'xlsx', 'txt' );
            $extension = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
            if ( ! in_array( $extension, $allowed, true ) ) {
                wp_send_json_error( array( 'message' => 'فرمت فایل مجاز نیست.' ), 422 );
            }
            if ( (int) $file['size'] > 10 * MB_IN_BYTES ) {
                wp_send_json_error( array( 'message' => 'حجم فایل بیشتر از حد مجاز است.' ), 422 );
            }

            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';

            $uploaded = wp_handle_upload( $file, array( 'test_form' => false ) );
            if ( ! empty( $uploaded['error'] ) ) {
                wp_send_json_error( array( 'message' => $uploaded['error'] ), 500 );
            }

            $attachment_post = array(
                'post_mime_type' => $uploaded['type'],
                'post_title'     => sanitize_file_name( wp_basename( $uploaded['file'] ) ),
                'post_content'   => '',
                'post_status'    => 'inherit',
            );
            $wp_attachment_id = wp_insert_attachment( $attachment_post, $uploaded['file'] );
            if ( $wp_attachment_id ) {
                $metadata = wp_generate_attachment_metadata( $wp_attachment_id, $uploaded['file'] );
                wp_update_attachment_metadata( $wp_attachment_id, $metadata );
            }

            $table = $this->panel_logic->table( 'attachments' );
            $row_id = 0;
            if ( $this->panel_logic->has_table( $table ) ) {
                $this->panel_logic->wpdb->insert(
                    $table,
                    array(
                        'project_id'     => $project_id,
                        'user_id'        => $user_id,
                        'attachment_id'  => $wp_attachment_id,
                        'message_id'     => 0,
                        'file_name'      => sanitize_file_name( $file['name'] ),
                        'file_url'       => esc_url_raw( $uploaded['url'] ),
                        'created_at'     => current_time( 'mysql' ),
                    ),
                    array( '%d', '%d', '%d', '%d', '%s', '%s', '%s' )
                );
                $row_id = (int) $this->panel_logic->wpdb->insert_id;
            }

            wp_send_json_success(
                array(
                    'message'       => 'فایل با موفقیت بارگذاری شد.',
                    'attachment_id' => $row_id,
                    'name'          => sanitize_file_name( $file['name'] ),
                    'url'           => esc_url_raw( $uploaded['url'] ),
                )
            );
        }

        public function get_notifications() {
            $this->require_nonce();
            $this->require_login();

            $user_id       = get_current_user_id();
            $notifications = $this->panel_logic->get_notifications( $user_id, false, 10 );
            $unread_count  = 0;
            $items         = array();

            foreach ( $notifications as $notification ) {
                if ( empty( $notification['is_read'] ) ) {
                    ++$unread_count;
                }
                $items[] = array(
                    'title'   => isset( $notification['title'] ) ? $notification['title'] : '',
                    'message' => isset( $notification['message'] ) ? $notification['message'] : '',
                    'url'     => isset( $notification['target_url'] ) ? $notification['target_url'] : '',
                );
            }

            wp_send_json_success(
                array(
                    'count'         => $unread_count,
                    'notifications' => $items,
                )
            );
        }

        public function mark_notifications_read() {
            $this->require_nonce();
            $this->require_login();

            $updated = $this->panel_logic->mark_notifications_read( get_current_user_id() );
            wp_send_json_success( array( 'message' => 'اعلان‌ها خوانده شدند.', 'updated' => $updated ) );
        }

        public function send_otp() {
            $this->require_nonce();
            $identifier = isset( $_POST['identifier'] ) ? wp_unslash( $_POST['identifier'] ) : '';
            $result     = $this->otp_logic->handle_send_otp( $identifier );

            if ( is_wp_error( $result ) ) {
                wp_send_json_error( array( 'message' => $result->get_error_message() ), 422 );
            }

            wp_send_json_success( $result );
        }

        public function verify_otp() {
            $this->require_nonce();
            $identifier = isset( $_POST['identifier'] ) ? wp_unslash( $_POST['identifier'] ) : '';
            $token      = isset( $_POST['token'] ) ? wp_unslash( $_POST['token'] ) : '';
            $result     = $this->otp_logic->handle_verify_otp( $identifier, $token );

            if ( is_wp_error( $result ) ) {
                wp_send_json_error( array( 'message' => $result->get_error_message() ), 422 );
            }

            wp_send_json_success(
                array(
                    'message'  => 'ورود شما با موفقیت انجام شد.',
                    'redirect' => $this->panel_logic->get_page_url_by_shortcode( 'emp_panel', EMP_Employee_Panel::get_my_account_url() ),
                )
            );
        }
    }
}
