<?php
/**
 * Plugin Name: مديريت کارمندان
 * Plugin URI: https://github.com/amirhoseinkazemifar/employee-management-plugin
 * Description: سيستم مديريت کارمندان، پروژه‌ها و ارتباطات داخلي
 * Version: 1.0.0
 * Author: اميرحسين کاظمي
 * Author URI: https://github.com/amirhoseinkazemifar
 * Text Domain: employee-management
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * WC tested up to: 8.0
 * License: GPL v2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EMP_VERSION', '1.0.0' );
define( 'EMP_PATH', plugin_dir_path( __FILE__ ) );
define( 'EMP_URL', plugin_dir_url( __FILE__ ) );
define( 'EMP_MIN_PHP', '7.4' );
define( 'EMP_MIN_WP', '6.0' );
define( 'EMP_MIN_WC', '7.0' );

require_once EMP_PATH . 'includes/class-emp-activator.php';
require_once EMP_PATH . 'includes/class-emp-deactivator.php';

register_activation_hook( __FILE__, array( 'EMP_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'EMP_Deactivator', 'deactivate' ) );

function emp_get_requirement_errors() {
	global $wp_version;

	$errors = array();

	if ( version_compare( PHP_VERSION, EMP_MIN_PHP, '<' ) ) {
		$errors[] = sprintf(
			/* translators: 1: current PHP version, 2: required PHP version */
			__( 'نسخه PHP سايت شما %1$s است، در حالي‌که اين افزونه به PHP %2$s يا بالاتر نياز دارد.', 'employee-management' ),
			esc_html( PHP_VERSION ),
			esc_html( EMP_MIN_PHP )
		);
	}

	if ( version_compare( (string) $wp_version, EMP_MIN_WP, '<' ) ) {
		$errors[] = sprintf(
			/* translators: 1: current WP version, 2: required WP version */
			__( 'نسخه وردپرس شما %1$s است، در حالي‌که اين افزونه به وردپرس %2$s يا بالاتر نياز دارد.', 'employee-management' ),
			esc_html( (string) $wp_version ),
			esc_html( EMP_MIN_WP )
		);
	}

	if ( ! class_exists( 'WooCommerce' ) ) {
		$errors[] = __( 'افزونه ووکامرس بايد فعال باشد.', 'employee-management' );
	} elseif ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, EMP_MIN_WC, '<' ) ) {
		$errors[] = sprintf(
			/* translators: 1: current WC version, 2: required WC version */
			__( 'نسخه ووکامرس شما %1$s است، در حالي‌که اين افزونه به ووکامرس %2$s يا بالاتر نياز دارد.', 'employee-management' ),
			esc_html( WC_VERSION ),
			esc_html( EMP_MIN_WC )
		);
	}

	return $errors;
}

function emp_requirements_met() {
	return empty( emp_get_requirement_errors() );
}

function emp_admin_requirement_notice() {
	$errors = emp_get_requirement_errors();

	if ( empty( $errors ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'افزونه مديريت کارمندان فعال نشد.', 'employee-management' ) . '</strong></p><ul style="list-style:disc;padding-right:20px;">';

	foreach ( $errors as $error ) {
		echo '<li>' . esc_html( wp_strip_all_tags( $error ) ) . '</li>';
	}

	echo '</ul></div>';
}

function emp_bootstrap_plugin() {
	if ( ! emp_requirements_met() ) {
		add_action( 'admin_notices', 'emp_admin_requirement_notice' );
		return;
	}

	require_once EMP_PATH . 'includes/class-emp-plugin.php';
	EMP_Plugin::get_instance();
}
add_action( 'plugins_loaded', 'emp_bootstrap_plugin', 10 );
