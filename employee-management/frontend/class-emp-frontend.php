<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once plugin_dir_path( __FILE__ ) . 'class-emp-employee-panel.php';
require_once plugin_dir_path( __FILE__ ) . 'class-emp-chat.php';
require_once plugin_dir_path( __FILE__ ) . 'class-emp-otp.php';
require_once plugin_dir_path( __FILE__ ) . 'class-emp-shortcodes.php';
require_once plugin_dir_path( __FILE__ ) . 'class-emp-ajax.php';

if ( ! class_exists( 'EMP_Frontend' ) ) {
    class EMP_Frontend {
        protected $shortcodes;
        protected $ajax;
        protected $panel_logic;

        public function __construct() {
            $this->shortcodes = new EMP_Shortcodes();
            $this->ajax       = new EMP_Ajax();
            $this->panel_logic = new EMP_Employee_Panel();
        }

        public function init() {
            $this->shortcodes->register();
            add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
            add_action( 'template_redirect', array( $this, 'maybe_handle_access_control' ) );
            $this->ajax->register();
        }

        public function enqueue_assets() {
            if ( ! $this->current_page_uses_frontend_shortcode() ) {
                return;
            }

            $base_url = plugin_dir_url( __FILE__ );
            wp_enqueue_style( 'emp-frontend', $base_url . 'assets/css/emp-frontend.css', array(), '1.0.0' );
            wp_enqueue_style( 'emp-frontend-rtl', $base_url . 'assets/css/emp-frontend-rtl.css', array( 'emp-frontend' ), '1.0.0' );
            wp_enqueue_script( 'emp-frontend', $base_url . 'assets/js/emp-frontend.js', array(), '1.0.0', true );
            wp_localize_script(
                'emp-frontend',
                'emp_ajax',
                array(
                    'ajaxurl'        => admin_url( 'admin-ajax.php' ),
                    'nonce'          => wp_create_nonce( 'emp_frontend_nonce' ),
                    'chatPageUrl'    => $this->panel_logic->get_page_url_by_shortcode( 'emp_chat', home_url( '/' ) ),
                    'panelPageUrl'   => $this->panel_logic->get_page_url_by_shortcode( 'emp_panel', EMP_Employee_Panel::get_my_account_url() ),
                    'myAccountUrl'   => EMP_Employee_Panel::get_my_account_url(),
                    'shopUrl'        => EMP_Employee_Panel::get_shop_url(),
                    'pollInterval'   => 5000,
                    'notifyInterval' => 30000,
                )
            );
        }

        public function maybe_handle_access_control() {
            if ( ! is_singular() ) {
                return;
            }

            global $post;
            if ( ! $post instanceof WP_Post ) {
                return;
            }

            $content = (string) $post->post_content;
            $user_id = get_current_user_id();

            if ( has_shortcode( $content, 'emp_panel' ) ) {
                if ( ! is_user_logged_in() ) {
                    wp_safe_redirect( wp_login_url( get_permalink( $post ) ) );
                    exit;
                }

                if ( ! EMP_Employee_Panel::is_employee( $user_id ) ) {
                    wp_safe_redirect( EMP_Employee_Panel::get_my_account_url() );
                    exit;
                }
            }

            if ( has_shortcode( $content, 'emp_chat' ) ) {
                if ( ! is_user_logged_in() ) {
                    wp_safe_redirect( wp_login_url( get_permalink( $post ) ) );
                    exit;
                }

                if ( current_user_can( 'manage_options' ) || EMP_Employee_Panel::is_employee( $user_id ) ) {
                    return;
                }

                if ( EMP_Employee_Panel::is_customer( $user_id ) ) {
                    if ( ! empty( $this->panel_logic->get_customer_projects( $user_id ) ) ) {
                        return;
                    }
                }

                wp_safe_redirect( EMP_Employee_Panel::get_my_account_url() );
                exit;
            }

            if ( has_shortcode( $content, 'emp_employee_info' ) || has_shortcode( $content, 'emp_project_progress' ) ) {
                if ( ! is_user_logged_in() ) {
                    wp_safe_redirect( wp_login_url( get_permalink( $post ) ) );
                    exit;
                }

                if ( ! EMP_Employee_Panel::is_customer( $user_id ) && ! current_user_can( 'manage_options' ) ) {
                    wp_safe_redirect( EMP_Employee_Panel::get_my_account_url() );
                    exit;
                }
            }
        }

        protected function current_page_uses_frontend_shortcode() {
            if ( ! is_singular() ) {
                return false;
            }

            global $post;
            if ( ! $post instanceof WP_Post ) {
                return false;
            }

            foreach ( array( 'emp_panel', 'emp_chat', 'emp_employee_info', 'emp_project_progress' ) as $shortcode ) {
                if ( has_shortcode( (string) $post->post_content, $shortcode ) ) {
                    return true;
                }
            }

            return false;
        }
    }
}
