<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'EMP_Shortcodes' ) ) {
    class EMP_Shortcodes {
        protected $panel_logic;
        protected $chat_logic;
        protected $otp_logic;

        public function __construct() {
            $this->panel_logic = new EMP_Employee_Panel();
            $this->chat_logic  = new EMP_Chat();
            $this->otp_logic   = new EMP_OTP();
        }

        public function register() {
            add_shortcode( 'emp_panel', array( $this, 'render_panel_shortcode' ) );
            add_shortcode( 'emp_chat', array( $this, 'render_chat_shortcode' ) );
            add_shortcode( 'emp_employee_info', array( $this, 'render_employee_info_shortcode' ) );
            add_shortcode( 'emp_project_progress', array( $this, 'render_project_progress_shortcode' ) );
        }

        public function render_panel_shortcode() {
            if ( ! is_user_logged_in() || ! EMP_Employee_Panel::is_employee( get_current_user_id() ) ) {
                return '';
            }

            $user_id        = get_current_user_id();
            $employee_name  = EMP_Employee_Panel::get_user_name( $user_id );
            $employee_bio   = EMP_Employee_Panel::get_user_bio( $user_id );
            $projects       = $this->panel_logic->get_employee_projects( $user_id, 'all' );
            $card_number    = $this->panel_logic->get_bank_card( $user_id );
            $request_state  = $this->panel_logic->can_request_project( $user_id );
            $chat_page_url  = $this->panel_logic->get_page_url_by_shortcode( 'emp_chat', home_url( '/' ) );
            $notifications  = $this->panel_logic->get_notifications( $user_id, true, 6 );

            return $this->load_view(
                'panel',
                compact(
                    'employee_name',
                    'employee_bio',
                    'projects',
                    'card_number',
                    'request_state',
                    'chat_page_url',
                    'notifications',
                    'user_id'
                )
            );
        }

        public function render_chat_shortcode() {
            if ( ! is_user_logged_in() ) {
                return '';
            }

            $user_id = get_current_user_id();
            if ( ! EMP_Employee_Panel::is_employee( $user_id ) && ! EMP_Employee_Panel::is_customer( $user_id ) && ! current_user_can( 'manage_options' ) ) {
                return '';
            }

            $chat_context = $this->chat_logic->get_project_chat_context( $user_id );
            return $this->load_view( 'chat', compact( 'chat_context', 'user_id' ) );
        }

        public function render_employee_info_shortcode() {
            if ( ! is_user_logged_in() || ! EMP_Employee_Panel::is_customer( get_current_user_id() ) ) {
                return '';
            }

            $user_id  = get_current_user_id();
            $projects = $this->panel_logic->get_customer_projects( $user_id );
            if ( empty( $projects ) ) {
                return $this->load_view( 'no-orders', array() );
            }

            $project = $this->panel_logic->get_current_customer_project(
                $user_id,
                isset( $_GET['project_id'] ) ? absint( wp_unslash( $_GET['project_id'] ) ) : 0
            );
            if ( ! $project || empty( $project['employee_id'] ) ) {
                return $this->load_view( 'waiting-assignment', array() );
            }

            $employee_user = get_userdata( (int) $project['employee_id'] );
            $chat_page_url = add_query_arg(
                array( 'project_id' => (int) $project['id'] ),
                $this->panel_logic->get_page_url_by_shortcode( 'emp_chat', home_url( '/' ) )
            );

            return $this->load_view( 'employee-info', compact( 'employee_user', 'projects', 'project', 'chat_page_url', 'user_id' ) );
        }

        public function render_project_progress_shortcode() {
            if ( ! is_user_logged_in() || ! EMP_Employee_Panel::is_customer( get_current_user_id() ) ) {
                return '';
            }

            $user_id  = get_current_user_id();
            $projects = $this->panel_logic->get_customer_projects( $user_id );
            if ( empty( $projects ) ) {
                return $this->load_view( 'no-orders', array() );
            }

            $project = $this->panel_logic->get_current_customer_project(
                $user_id,
                isset( $_GET['project_id'] ) ? absint( wp_unslash( $_GET['project_id'] ) ) : 0
            );
            if ( ! $project || empty( $project['employee_id'] ) ) {
                return $this->load_view( 'waiting-assignment', array() );
            }

            $employee_user = get_userdata( (int) $project['employee_id'] );
            return $this->load_view( 'project-progress', compact( 'employee_user', 'project', 'projects', 'user_id' ) );
        }

        protected function load_view( $view, array $vars ) {
            $path = plugin_dir_path( __FILE__ ) . 'views/' . $view . '.php';
            if ( ! file_exists( $path ) ) {
                return '';
            }

            ob_start();
            extract( $vars, EXTR_SKIP );
            include $path;
            return (string) ob_get_clean();
        }
    }
}
