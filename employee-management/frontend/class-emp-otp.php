<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'EMP_OTP' ) ) {
    class EMP_OTP {
        protected $wpdb;
        protected $panel_logic;

        public function __construct( $db = null ) {
            global $wpdb;
            $this->wpdb        = $db ?: $wpdb;
            $this->panel_logic = new EMP_Employee_Panel( $this->wpdb );
        }

        public function render_otp_form() {
            ob_start();
            ?>
            <div class="emp-otp-card" dir="rtl" lang="fa">
                <h3 class="emp-otp-title">ورود با کد یکبار مصرف</h3>
                <form class="emp-otp-send-form">
                    <label class="emp-otp-label">شماره موبایل یا ایمیل</label>
                    <input type="text" name="identifier" class="emp-otp-input" placeholder="مثلاً 09123456789 یا user@example.com">
                    <button type="submit" class="emp-otp-button">ارسال کد</button>
                    <div class="emp-otp-message" aria-live="polite"></div>
                </form>
            </div>
            <?php
            return (string) ob_get_clean();
        }

        public function render_verify_form( $identifier = '' ) {
            ob_start();
            ?>
            <div class="emp-otp-card" dir="rtl" lang="fa">
                <h3 class="emp-otp-title">تأیید کد ورود</h3>
                <form class="emp-otp-verify-form" data-identifier="<?php echo esc_attr( $identifier ); ?>">
                    <label class="emp-otp-label">کد شش رقمی</label>
                    <input type="text" name="token" class="emp-otp-input" inputmode="numeric" maxlength="6" placeholder="------">
                    <input type="hidden" name="identifier" value="<?php echo esc_attr( $identifier ); ?>">
                    <button type="submit" class="emp-otp-button">ورود</button>
                    <button type="button" class="emp-otp-resend" data-seconds="60">ارسال مجدد</button>
                    <div class="emp-otp-message" aria-live="polite"></div>
                </form>
            </div>
            <?php
            return (string) ob_get_clean();
        }

        public function handle_send_otp( $identifier ) {
            $identifier = $this->normalize_identifier( $identifier );
            if ( ! $identifier ) {
                return new WP_Error( 'emp_invalid_identifier', 'شماره موبایل یا ایمیل معتبر نیست.' );
            }

            $rate_key  = 'emp_otp_rate_' . md5( $identifier );
            $rate_data = get_transient( $rate_key );
            if ( ! is_array( $rate_data ) ) {
                $rate_data = array( 'count' => 0 );
            }

            if ( (int) $rate_data['count'] >= 5 ) {
                return new WP_Error( 'emp_otp_rate_limited', 'تعداد درخواست کد بیش از حد مجاز است. یک ساعت دیگر تلاش کنید.' );
            }

            $user = $this->find_employee_user( $identifier );
            if ( ! $user ) {
                return new WP_Error( 'emp_user_not_found', 'کارمند معتبری با این اطلاعات پیدا نشد.' );
            }

            $otp = (string) random_int( 100000, 999999 );
            $this->cleanup_expired();
            $table = $this->panel_logic->table( 'otp' );
            if ( ! $this->panel_logic->has_table( $table ) ) {
                return new WP_Error( 'emp_otp_table_missing', 'زیرساخت کد یکبار مصرف هنوز آماده نیست.' );
            }

            $this->wpdb->insert(
                $table,
                array(
                    'user_id'     => (int) $user->ID,
                    'identifier'  => $identifier,
                    'token_hash'  => wp_hash_password( $otp ),
                    'attempts'    => 0,
                    'expires_at'  => gmdate( 'Y-m-d H:i:s', time() + 5 * MINUTE_IN_SECONDS ),
                    'created_at'  => current_time( 'mysql' ),
                ),
                array( '%d', '%s', '%s', '%d', '%s', '%s' )
            );

            $rate_data['count'] = (int) $rate_data['count'] + 1;
            set_transient( $rate_key, $rate_data, HOUR_IN_SECONDS );

            if ( is_email( $identifier ) ) {
                wp_mail( $identifier, 'کد ورود یکبار مصرف', 'کد ورود شما: ' . $otp );
            } else {
                $this->panel_logic->send_sms_notification(
                    'employee_otp',
                    (int) $user->ID,
                    array(
                        'otp'        => $otp,
                        'identifier' => $identifier,
                    )
                );
            }

            return array(
                'identifier' => $identifier,
                'message'    => 'کد یکبار مصرف برای شما ارسال شد.',
            );
        }

        public function handle_verify_otp( $identifier, $token ) {
            $identifier = $this->normalize_identifier( $identifier );
            $token      = preg_replace( '/\D+/', '', (string) $token );

            if ( ! $identifier || strlen( $token ) !== 6 ) {
                return new WP_Error( 'emp_invalid_otp', 'کد وارد شده معتبر نیست.' );
            }

            $table = $this->panel_logic->table( 'otp' );
            if ( ! $this->panel_logic->has_table( $table ) ) {
                return new WP_Error( 'emp_otp_table_missing', 'زیرساخت کد یکبار مصرف هنوز آماده نیست.' );
            }

            $row = $this->wpdb->get_row(
                $this->wpdb->prepare(
                    "SELECT * FROM {$table} WHERE identifier = %s AND expires_at >= %s ORDER BY id DESC LIMIT 1",
                    $identifier,
                    gmdate( 'Y-m-d H:i:s' )
                ),
                ARRAY_A
            );

            if ( ! $row ) {
                return new WP_Error( 'emp_otp_expired', 'کد وارد شده منقضی شده یا یافت نشد.' );
            }

            if ( (int) $row['attempts'] >= 5 ) {
                return new WP_Error( 'emp_otp_attempts', 'تعداد تلاش‌های مجاز به پایان رسیده است.' );
            }

            if ( ! wp_check_password( $token, $row['token_hash'] ) ) {
                $this->wpdb->update(
                    $table,
                    array( 'attempts' => (int) $row['attempts'] + 1 ),
                    array( 'id' => (int) $row['id'] ),
                    array( '%d' ),
                    array( '%d' )
                );
                return new WP_Error( 'emp_otp_invalid', 'کد وارد شده صحیح نیست.' );
            }

            $user = get_userdata( (int) $row['user_id'] );
            if ( ! $user || ! EMP_Employee_Panel::is_employee( $user ) ) {
                return new WP_Error( 'emp_otp_user_invalid', 'حساب کاربری کارمند معتبر نیست.' );
            }

            wp_set_auth_cookie( $user->ID, true );
            do_action( 'wp_login', $user->user_login, $user );
            $this->wpdb->delete( $table, array( 'id' => (int) $row['id'] ), array( '%d' ) );

            return $user;
        }

        public function cleanup_expired() {
            $table = $this->panel_logic->table( 'otp' );
            if ( ! $this->panel_logic->has_table( $table ) ) {
                return;
            }

            $this->wpdb->query(
                $this->wpdb->prepare(
                    "DELETE FROM {$table} WHERE expires_at < %s",
                    gmdate( 'Y-m-d H:i:s' )
                )
            );
        }

        protected function normalize_identifier( $identifier ) {
            $identifier = trim( wp_unslash( (string) $identifier ) );
            $identifier = str_replace( array( ' ', '-', '(', ')' ), '', $identifier );
            $identifier = translate_persian_to_english_numbers( $identifier );

            if ( is_email( $identifier ) ) {
                return sanitize_email( $identifier );
            }

            $digits = preg_replace( '/\D+/', '', $identifier );
            if ( strlen( $digits ) >= 10 ) {
                return $digits;
            }

            return '';
        }

        protected function find_employee_user( $identifier ) {
            if ( is_email( $identifier ) ) {
                $user = get_user_by( 'email', $identifier );
                return ( $user && EMP_Employee_Panel::is_employee( $user ) ) ? $user : null;
            }

            $user_query = new WP_User_Query(
                array(
                    'number'     => 1,
                    'meta_query' => array(
                        'relation' => 'OR',
                        array(
                            'key'   => 'billing_phone',
                            'value' => $identifier,
                        ),
                        array(
                            'key'   => 'phone',
                            'value' => $identifier,
                        ),
                        array(
                            'key'   => 'mobile',
                            'value' => $identifier,
                        ),
                        array(
                            'key'   => 'emp_phone',
                            'value' => $identifier,
                        ),
                    ),
                )
            );

            $users = $user_query->get_results();
            if ( empty( $users ) ) {
                return null;
            }

            foreach ( $users as $user ) {
                if ( EMP_Employee_Panel::is_employee( $user ) ) {
                    return $user;
                }
            }

            return null;
        }
    }
}

if ( ! function_exists( 'translate_persian_to_english_numbers' ) ) {
    function translate_persian_to_english_numbers( $value ) {
        $persian = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
        $english = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
        return str_replace( $persian, $english, (string) $value );
    }
}
