<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$like = $wpdb->esc_like( 'emp_' ) . '%';
$rows = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
		$like
	)
);

if ( ! empty( $rows ) ) {
	foreach ( $rows as $option_name ) {
		delete_option( $option_name );
	}
}
