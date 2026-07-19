<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_Plugin {

	/**
	 * Plugin instance.
	 *
	 * @var EMP_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Loaded service instances.
	 *
	 * @var array<string,object>
	 */
	private $services = array();

	/**
	 * Get singleton instance.
	 *
	 * @return EMP_Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->run();
	}

	/**
	 * Load files and initialize services.
	 *
	 * @return void
	 */
	public function run() {
		require_once EMP_PATH . 'includes/class-emp-db.php';
		require_once EMP_PATH . 'includes/class-emp-roles.php';
		require_once EMP_PATH . 'includes/class-emp-helpers.php';
		require_once EMP_PATH . 'includes/class-emp-post-types.php';
		require_once EMP_PATH . 'includes/class-emp-notifications.php';
		require_once EMP_PATH . 'frontend/class-emp-frontend.php';
		require_once EMP_PATH . 'integrations/class-emp-woocommerce.php';

		if ( is_admin() ) {
			require_once EMP_PATH . 'admin/class-emp-admin.php';
			$this->services['admin'] = new EMP_Admin();
		}

		$this->services['post_types']   = new EMP_Post_Types();

		$frontend = new EMP_Frontend();
		$frontend->init();
		$this->services['frontend'] = $frontend;

		$this->services['woocommerce'] = new EMP_WooCommerce();

		EMP_DB::maybe_upgrade();

		add_action( 'init', array( $this, 'load_textdomain' ) );
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'employee-management', false, dirname( plugin_basename( EMP_PATH . 'employee-management.php' ) ) . '/languages' );
	}
}
