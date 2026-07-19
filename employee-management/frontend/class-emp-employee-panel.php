<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'EMP_Employee_Panel' ) ) {
    class EMP_Employee_Panel {
        public $wpdb;
        protected $tables = array();
        protected static $column_cache = array();
        protected static $shortcode_page_cache = array();

        public function __construct( $db = null ) {
            global $wpdb;
            $this->wpdb = $db ?: $wpdb;
            $prefix     = $this->wpdb->prefix . 'emp_';

            $this->tables = array(
                'projects'      => $prefix . 'projects',
                'tasks'         => $prefix . 'project_tasks',
                'queue'         => $prefix . 'project_queue',
                'bank'          => $prefix . 'bank_info',
                'messages'      => $prefix . 'chat_messages',
                'attachments'   => $prefix . 'chat_attachments',
                'notifications' => $prefix . 'notifications',
                'otp'           => $prefix . 'otp_tokens',
            );
        }

        public function table( $key ) {
            return isset( $this->tables[ $key ] ) ? $this->tables[ $key ] : $this->wpdb->prefix . 'emp_' . ltrim( $key, '_' );
        }

        public function has_table( $table ) {
            $found = $this->wpdb->get_var( $this->wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
            return $found === $table;
        }

        public function get_columns( $table ) {
            if ( isset( self::$column_cache[ $table ] ) ) {
                return self::$column_cache[ $table ];
            }

            if ( ! $this->has_table( $table ) ) {
                self::$column_cache[ $table ] = array();
                return array();
            }

            $results = $this->wpdb->get_results( 'DESCRIBE ' . $table, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $columns = array();

            if ( is_array( $results ) ) {
                foreach ( $results as $result ) {
                    if ( ! empty( $result['Field'] ) ) {
                        $columns[] = $result['Field'];
                    }
                }
            }

            self::$column_cache[ $table ] = $columns;
            return $columns;
        }

        public function pick_column( $table, array $candidates, $default = '' ) {
            $columns = $this->get_columns( $table );
            foreach ( $candidates as $candidate ) {
                if ( in_array( $candidate, $columns, true ) ) {
                    return $candidate;
                }
            }
            return $default;
        }

        public static function is_employee( $user = null ) {
            $user = is_numeric( $user ) ? get_userdata( (int) $user ) : $user;
            if ( ! $user instanceof WP_User ) {
                return false;
            }

            return (bool) array_intersect( array( 'seller', 'ticket_manager' ), (array) $user->roles );
        }

        public static function is_customer( $user = null ) {
            $user = is_numeric( $user ) ? get_userdata( (int) $user ) : $user;
            if ( ! $user instanceof WP_User ) {
                return false;
            }

            return ! self::is_employee( $user ) && ! in_array( 'administrator', (array) $user->roles, true );
        }

        public static function get_user_name( $user_id ) {
            $user = get_userdata( (int) $user_id );
            if ( ! $user ) {
                return '';
            }

            $first_name = get_user_meta( $user_id, 'first_name', true );
            $last_name  = get_user_meta( $user_id, 'last_name', true );
            $full_name  = trim( $first_name . ' ' . $last_name );

            return $full_name ? $full_name : $user->display_name;
        }

        public static function get_user_bio( $user_id ) {
            return trim( (string) get_user_meta( $user_id, 'description', true ) );
        }

        public static function get_user_avatar( $user_id, $size = 96 ) {
            return get_avatar_url( $user_id, array( 'size' => $size ) );
        }

        public static function get_my_account_url() {
            if ( function_exists( 'wc_get_page_permalink' ) ) {
                $url = wc_get_page_permalink( 'myaccount' );
                if ( $url ) {
                    return $url;
                }
            }

            return home_url( '/my-account/' );
        }

        public static function get_shop_url() {
            if ( function_exists( 'wc_get_page_permalink' ) ) {
                $url = wc_get_page_permalink( 'shop' );
                if ( $url ) {
                    return $url;
                }
            }

            return home_url( '/shop/' );
        }

        public function get_employee_projects( $user_id, $status = 'all' ) {
            $table        = $this->table( 'projects' );
            $employee_col = $this->pick_column( $table, array( 'employee_id', 'employee_user_id', 'assigned_employee_id', 'seller_id', 'staff_user_id' ) );
            if ( ! $employee_col || ! $this->has_table( $table ) ) {
                return array();
            }

            $updated_col = $this->pick_column( $table, array( 'updated_at', 'modified_at', 'date_updated', 'created_at', 'id' ), 'id' );
            $rows        = $this->wpdb->get_results(
                $this->wpdb->prepare(
                    "SELECT * FROM {$table} WHERE {$employee_col} = %d ORDER BY {$updated_col} DESC, id DESC",
                    (int) $user_id
                ),
                ARRAY_A
            );

            $projects = array();
            foreach ( (array) $rows as $row ) {
                $project         = $this->normalize_project( $row );
                $project['tasks'] = $this->get_project_tasks( $project['id'] );
                $project['progress_percent'] = $project['progress_percent'] ?: $this->calculate_progress_from_tasks( $project['tasks'] );
                $project['all_tasks_done']   = $this->are_all_tasks_done( $project['tasks'] );
                $project['status_label']     = $this->get_status_label( $project['status'] );
                $project['status_filter']    = $this->map_status_filter( $project['status'] );

                if ( 'all' !== $status && $project['status_filter'] !== $status ) {
                    continue;
                }

                $projects[] = $project;
            }

            usort(
                $projects,
                function ( $left, $right ) {
                    $weights = array(
                        'active'   => 1,
                        'review'   => 2,
                        'done'     => 3,
                        'waiting'  => 4,
                        'other'    => 5,
                    );

                    $left_weight  = isset( $weights[ $left['status_filter'] ] ) ? $weights[ $left['status_filter'] ] : 99;
                    $right_weight = isset( $weights[ $right['status_filter'] ] ) ? $weights[ $right['status_filter'] ] : 99;

                    if ( $left_weight === $right_weight ) {
                        return strtotime( $right['updated_at'] ?: 'now' ) <=> strtotime( $left['updated_at'] ?: 'now' );
                    }

                    return $left_weight <=> $right_weight;
                }
            );

            return $projects;
        }

        public function get_customer_projects( $user_id ) {
            $table        = $this->table( 'projects' );
            $customer_col = $this->pick_column( $table, array( 'customer_id', 'user_id', 'client_id', 'order_user_id' ) );
            if ( ! $customer_col || ! $this->has_table( $table ) ) {
                return array();
            }

            $updated_col = $this->pick_column( $table, array( 'updated_at', 'modified_at', 'created_at', 'id' ), 'id' );
            $rows        = $this->wpdb->get_results(
                $this->wpdb->prepare(
                    "SELECT * FROM {$table} WHERE {$customer_col} = %d ORDER BY {$updated_col} DESC, id DESC",
                    (int) $user_id
                ),
                ARRAY_A
            );

            $projects = array();
            foreach ( (array) $rows as $row ) {
                $project = $this->normalize_project( $row );
                $project['tasks']            = $this->get_project_tasks( $project['id'] );
                $project['progress_percent'] = $project['progress_percent'] ?: $this->calculate_progress_from_tasks( $project['tasks'] );
                $project['all_tasks_done']   = $this->are_all_tasks_done( $project['tasks'] );
                $project['status_label']     = $this->get_status_label( $project['status'] );
                $project['status_filter']    = $this->map_status_filter( $project['status'] );
                $projects[]                  = $project;
            }

            return $projects;
        }

        public function get_current_customer_project( $user_id, $requested_project_id = 0 ) {
            $projects = $this->get_customer_projects( $user_id );
            if ( empty( $projects ) ) {
                return null;
            }

            if ( $requested_project_id ) {
                foreach ( $projects as $project ) {
                    if ( (int) $project['id'] === (int) $requested_project_id ) {
                        return $project;
                    }
                }
            }

            return $projects[0];
        }

        public function get_project( $project_id ) {
            $table = $this->table( 'projects' );
            if ( ! $this->has_table( $table ) ) {
                return null;
            }

            $row = $this->wpdb->get_row(
                $this->wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", (int) $project_id ),
                ARRAY_A
            );

            if ( ! $row ) {
                return null;
            }

            $project                     = $this->normalize_project( $row );
            $project['tasks']            = $this->get_project_tasks( $project['id'] );
            $project['progress_percent'] = $project['progress_percent'] ?: $this->calculate_progress_from_tasks( $project['tasks'] );
            $project['all_tasks_done']   = $this->are_all_tasks_done( $project['tasks'] );
            $project['status_label']     = $this->get_status_label( $project['status'] );
            $project['status_filter']    = $this->map_status_filter( $project['status'] );

            return $project;
        }

        protected function normalize_project( array $row ) {
            $title = '';
            foreach ( array( 'project_title', 'title', 'product_name', 'name' ) as $key ) {
                if ( ! empty( $row[ $key ] ) ) {
                    $title = $row[ $key ];
                    break;
                }
            }

            $description = '';
            foreach ( array( 'project_description', 'description', 'details', 'summary' ) as $key ) {
                if ( ! empty( $row[ $key ] ) ) {
                    $description = $row[ $key ];
                    break;
                }
            }

            $status = '';
            foreach ( array( 'status', 'project_status', 'state' ) as $key ) {
                if ( isset( $row[ $key ] ) ) {
                    $status = (string) $row[ $key ];
                    break;
                }
            }

            $progress = 0;
            foreach ( array( 'progress_percent', 'progress', 'completion_percent' ) as $key ) {
                if ( isset( $row[ $key ] ) ) {
                    $progress = (int) $row[ $key ];
                    break;
                }
            }

            $employee_id = 0;
            foreach ( array( 'employee_id', 'employee_user_id', 'assigned_employee_id', 'seller_id', 'staff_user_id' ) as $key ) {
                if ( isset( $row[ $key ] ) ) {
                    $employee_id = (int) $row[ $key ];
                    break;
                }
            }

            $customer_id = 0;
            foreach ( array( 'customer_id', 'user_id', 'client_id', 'order_user_id' ) as $key ) {
                if ( isset( $row[ $key ] ) ) {
                    $customer_id = (int) $row[ $key ];
                    break;
                }
            }

            $type = '';
            foreach ( array( 'project_type', 'type', 'service_type' ) as $key ) {
                if ( ! empty( $row[ $key ] ) ) {
                    $type = (string) $row[ $key ];
                    break;
                }
            }

            $updated_at = '';
            foreach ( array( 'updated_at', 'modified_at', 'date_updated', 'created_at' ) as $key ) {
                if ( ! empty( $row[ $key ] ) ) {
                    $updated_at = (string) $row[ $key ];
                    break;
                }
            }

            return array(
                'id'                    => isset( $row['id'] ) ? (int) $row['id'] : 0,
                'title'                 => $title,
                'description'           => $description,
                'status'                => $status,
                'status_raw'            => $status,
                'progress_percent'      => $progress,
                'employee_id'           => $employee_id,
                'customer_id'           => $customer_id,
                'project_type'          => $type,
                'updated_at'            => $updated_at,
                'delivery_requested_at' => isset( $row['delivery_requested_at'] ) ? (string) $row['delivery_requested_at'] : '',
                'support_ends_at'       => isset( $row['support_ends_at'] ) ? (string) $row['support_ends_at'] : '',
                'raw'                   => $row,
            );
        }

        public function get_project_tasks( $project_id ) {
            $table       = $this->table( 'tasks' );
            $project_col = $this->pick_column( $table, array( 'project_id', 'emp_project_id' ) );
            if ( ! $project_col || ! $this->has_table( $table ) ) {
                return array();
            }

            $order_col = $this->pick_column( $table, array( 'task_order', 'sort_order', 'step_order', 'order_index', 'id' ), 'id' );
            $rows      = $this->wpdb->get_results(
                $this->wpdb->prepare(
                    "SELECT * FROM {$table} WHERE {$project_col} = %d ORDER BY {$order_col} ASC, id ASC",
                    (int) $project_id
                ),
                ARRAY_A
            );

            $tasks = array();
            foreach ( (array) $rows as $index => $row ) {
                $title = '';
                foreach ( array( 'task_title', 'title', 'name', 'step_title' ) as $key ) {
                    if ( ! empty( $row[ $key ] ) ) {
                        $title = $row[ $key ];
                        break;
                    }
                }

                $order = $index + 1;
                foreach ( array( 'task_order', 'sort_order', 'step_order', 'order_index', 'id' ) as $key ) {
                    if ( isset( $row[ $key ] ) ) {
                        $order = (int) $row[ $key ];
                        break;
                    }
                }

                $tasks[] = array(
                    'id'      => isset( $row['id'] ) ? (int) $row['id'] : 0,
                    'title'   => $title,
                    'order'   => $order,
                    'is_done' => $this->task_row_is_done( $row ),
                    'raw'     => $row,
                );
            }

            return $tasks;
        }

        protected function task_row_is_done( array $row ) {
            foreach ( array( 'is_done', 'is_completed', 'completed' ) as $key ) {
                if ( isset( $row[ $key ] ) ) {
                    return (bool) intval( $row[ $key ] );
                }
            }

            if ( isset( $row['status'] ) ) {
                return in_array( strtolower( (string) $row['status'] ), array( 'done', 'completed', 'complete', 'finished' ), true );
            }

            return false;
        }

        public function can_request_project( $user_id ) {
            if ( ! self::is_employee( $user_id ) ) {
                return array(
                    'allowed' => false,
                    'message' => 'دسترسی شما برای درخواست پروژه معتبر نیست.',
                );
            }

            $queue_table = $this->table( 'queue' );
            $queue_col   = $this->pick_column( $queue_table, array( 'user_id', 'employee_id', 'employee_user_id' ) );
            $status_col  = $this->pick_column( $queue_table, array( 'status', 'queue_status' ) );
            if ( $queue_col && $this->has_table( $queue_table ) ) {
                $sql = "SELECT COUNT(*) FROM {$queue_table} WHERE {$queue_col} = %d";
                if ( $status_col ) {
                    $sql .= $this->wpdb->prepare( " AND {$status_col} IN (%s,%s)", 'pending', 'waiting' );
                }
                $waiting = (int) $this->wpdb->get_var( $this->wpdb->prepare( $sql, (int) $user_id ) );
                if ( $waiting > 0 ) {
                    return array(
                        'allowed' => false,
                        'message' => 'درخواست پروژه شما قبلاً ثبت شده است و در صف انتظار قرار دارید.',
                    );
                }
            }

            $projects      = $this->get_employee_projects( $user_id, 'all' );
            $active_count  = 0;
            $single_active = false;
            foreach ( $projects as $project ) {
                if ( ! in_array( $project['status_filter'], array( 'active', 'review' ), true ) ) {
                    continue;
                }

                ++$active_count;
                $project_type = strtolower( (string) $project['project_type'] );
                if ( in_array( $project_type, array( 'single', 'single_project', 'single-project', 'تک‌پروژه‌ای', 'تک‌پروژه اي', 'singleproject' ), true ) ) {
                    $single_active = true;
                }
            }

            if ( $single_active ) {
                return array(
                    'allowed' => false,
                    'message' => 'تا زمان تأیید تحویل پروژه تک‌پروژه‌ای، امکان دریافت پروژه جدید وجود ندارد.',
                );
            }

            $limit = max( 1, (int) get_option( 'emp_max_active_projects', 3 ) );
            if ( $active_count >= $limit ) {
                return array(
                    'allowed' => false,
                    'message' => 'شما به سقف مجاز پروژه‌های فعال رسیده‌اید.',
                );
            }

            return array(
                'allowed' => true,
                'message' => 'می‌توانید درخواست پروژه جدید ثبت کنید.',
            );
        }

        public function get_bank_card( $user_id ) {
            $table   = $this->table( 'bank' );
            $usercol = $this->pick_column( $table, array( 'user_id', 'employee_id', 'employee_user_id' ) );
            if ( ! $usercol || ! $this->has_table( $table ) ) {
                return '';
            }

            $row = $this->wpdb->get_row(
                $this->wpdb->prepare( "SELECT * FROM {$table} WHERE {$usercol} = %d ORDER BY id DESC LIMIT 1", (int) $user_id ),
                ARRAY_A
            );

            if ( ! $row ) {
                return '';
            }

            foreach ( array( 'card_encrypted', 'encrypted_card', 'card_number' ) as $column ) {
                if ( empty( $row[ $column ] ) ) {
                    continue;
                }

                if ( 'card_number' === $column && preg_match( '/^\d{16}$/', (string) $row[ $column ] ) ) {
                    return (string) $row[ $column ];
                }

                $decoded = self::decrypt_card( (string) $row[ $column ] );
                if ( $decoded ) {
                    return $decoded;
                }
            }

            return '';
        }

        public function recalculate_progress( $project_id ) {
            $tasks   = $this->get_project_tasks( $project_id );
            $percent = $this->calculate_progress_from_tasks( $tasks );
            $table   = $this->table( 'projects' );
            $column  = $this->pick_column( $table, array( 'progress_percent', 'progress', 'completion_percent' ) );

            if ( $column && $this->has_table( $table ) ) {
                $this->wpdb->update(
                    $table,
                    array( $column => $percent ),
                    array( 'id' => (int) $project_id ),
                    array( '%d' ),
                    array( '%d' )
                );
            }

            return $percent;
        }

        public function calculate_progress_from_tasks( array $tasks ) {
            $total = count( $tasks );
            if ( 0 === $total ) {
                return 0;
            }

            $done = 0;
            foreach ( $tasks as $task ) {
                if ( ! empty( $task['is_done'] ) ) {
                    ++$done;
                }
            }

            return (int) round( ( $done / $total ) * 100 );
        }

        public function are_all_tasks_done( array $tasks ) {
            if ( empty( $tasks ) ) {
                return false;
            }

            foreach ( $tasks as $task ) {
                if ( empty( $task['is_done'] ) ) {
                    return false;
                }
            }

            return true;
        }

        public function employee_owns_project( $user_id, $project_id ) {
            $project = $this->get_project( $project_id );
            return $project && (int) $project['employee_id'] === (int) $user_id;
        }

        public function user_has_access_to_project( $user_id, $project_id ) {
            $project = $this->get_project( $project_id );
            if ( ! $project ) {
                return false;
            }

            return (int) $project['employee_id'] === (int) $user_id || (int) $project['customer_id'] === (int) $user_id || current_user_can( 'manage_options' );
        }

        public function get_status_label( $status ) {
            $status = strtolower( trim( (string) $status ) );
            $map    = array(
                'in_progress'             => 'در حال انجام',
                'active'                  => 'در حال انجام',
                'doing'                   => 'در حال انجام',
                'delivering'              => 'نیاز به بازبینی',
                'ready_for_review'        => 'نیاز به بازبینی',
                'review'                  => 'نیاز به بازبینی',
                'completed'               => 'تکمیل شده',
                'complete'                => 'تکمیل شده',
                'done'                    => 'تکمیل شده',
                'free_support'            => 'در حال پشتیبانی رایگان',
                'supporting'              => 'در حال پشتیبانی رایگان',
                'support_finished'        => 'پایان پشتیبانی رایگان',
                'support_ended'           => 'پایان پشتیبانی رایگان',
                'waiting_assignment'      => 'در انتظار تخصیص',
                'pending_assignment'      => 'در انتظار تخصیص',
                'pending'                 => 'در انتظار تخصیص',
            );

            return isset( $map[ $status ] ) ? $map[ $status ] : ( $status ? $status : 'در حال انجام' );
        }

        public function map_status_filter( $status ) {
            $status = strtolower( trim( (string) $status ) );

            if ( in_array( $status, array( 'delivering', 'ready_for_review', 'review' ), true ) ) {
                return 'review';
            }

            if ( in_array( $status, array( 'completed', 'complete', 'done', 'support_finished', 'support_ended' ), true ) ) {
                return 'done';
            }

            if ( in_array( $status, array( 'waiting_assignment', 'pending_assignment', 'pending' ), true ) ) {
                return 'waiting';
            }

            if ( in_array( $status, array( 'in_progress', 'active', 'doing', 'free_support', 'supporting' ), true ) ) {
                return 'active';
            }

            return 'active';
        }

        public static function mask_card( $card_number ) {
            $digits = preg_replace( '/\D+/', '', (string) $card_number );
            if ( strlen( $digits ) !== 16 ) {
                return $card_number;
            }

            return substr( $digits, 0, 4 ) . ' •••• •••• ' . substr( $digits, -4 );
        }

        public static function encrypt_card( $card_number ) {
            $key = hash( 'sha256', wp_salt( 'auth' ), true );
            if ( function_exists( 'openssl_encrypt' ) ) {
                $iv        = random_bytes( 16 );
                $encrypted = openssl_encrypt( $card_number, 'AES-256-CBC', $key, 0, $iv );
                if ( false !== $encrypted ) {
                    return base64_encode( $iv . '::' . $encrypted );
                }
            }

            return base64_encode( $card_number );
        }

        public static function decrypt_card( $encoded ) {
            $raw = base64_decode( (string) $encoded, true );
            if ( false === $raw ) {
                return '';
            }

            $key = hash( 'sha256', wp_salt( 'auth' ), true );
            if ( function_exists( 'openssl_decrypt' ) && false !== strpos( $raw, '::' ) ) {
                list( $iv, $encrypted ) = explode( '::', $raw, 2 );
                $decrypted = openssl_decrypt( $encrypted, 'AES-256-CBC', $key, 0, $iv );
                return false !== $decrypted ? $decrypted : '';
            }

            return preg_match( '/^\d{16}$/', $raw ) ? $raw : '';
        }

        public function get_page_url_by_shortcode( $shortcode, $fallback = '' ) {
            if ( isset( self::$shortcode_page_cache[ $shortcode ] ) ) {
                return self::$shortcode_page_cache[ $shortcode ];
            }

            $posts = get_posts(
                array(
                    'post_type'      => 'page',
                    'post_status'    => 'publish',
                    'posts_per_page' => 1,
                    's'              => '[' . sanitize_key( $shortcode ) . ']',
                )
            );

            if ( $posts ) {
                self::$shortcode_page_cache[ $shortcode ] = get_permalink( $posts[0] );
                return self::$shortcode_page_cache[ $shortcode ];
            }

            self::$shortcode_page_cache[ $shortcode ] = $fallback;
            return $fallback;
        }

        public function add_notification( $user_id, $title, $message, $url = '' ) {
            $table = $this->table( 'notifications' );
            if ( ! $this->has_table( $table ) ) {
                return false;
            }

            $data = array(
                'user_id'    => (int) $user_id,
                'title'      => wp_strip_all_tags( $title ),
                'message'    => wp_kses_post( $message ),
                'target_url' => esc_url_raw( $url ),
                'is_read'    => 0,
                'created_at' => current_time( 'mysql' ),
            );

            return false !== $this->wpdb->insert(
                $table,
                $data,
                array( '%d', '%s', '%s', '%s', '%d', '%s' )
            );
        }

        public function get_notifications( $user_id, $unread_only = false, $limit = 10 ) {
            $table = $this->table( 'notifications' );
            if ( ! $this->has_table( $table ) ) {
                return array();
            }

            $sql = $this->wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d", (int) $user_id );
            if ( $unread_only && in_array( 'is_read', $this->get_columns( $table ), true ) ) {
                $sql .= ' AND is_read = 0';
            }
            $sql .= $this->wpdb->prepare( ' ORDER BY id DESC LIMIT %d', max( 1, (int) $limit ) );

            return (array) $this->wpdb->get_results( $sql, ARRAY_A );
        }

        public function mark_notifications_read( $user_id ) {
            $table = $this->table( 'notifications' );
            if ( ! $this->has_table( $table ) || ! in_array( 'is_read', $this->get_columns( $table ), true ) ) {
                return 0;
            }

            return (int) $this->wpdb->update(
                $table,
                array( 'is_read' => 1 ),
                array( 'user_id' => (int) $user_id, 'is_read' => 0 ),
                array( '%d' ),
                array( '%d', '%d' )
            );
        }

        public function send_sms_notification( $event, $recipient_user_id, array $context = array() ) {
            do_action( 'emp_send_sms_notification', $event, (int) $recipient_user_id, $context );
        }
    }
}
