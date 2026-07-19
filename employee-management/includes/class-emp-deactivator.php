<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_Deactivator {

	/**
	 * Deactivate plugin.
	 *
	 * @return void
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
