<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class EMP_Roles {

	/**
	 * Add plugin roles and capabilities.
	 *
	 * @return void
	 */
	public static function add_roles() {
		$admin_caps = array(
			'emp_manage_employees' => true,
			'emp_manage_projects'  => true,
			'emp_manage_settings'  => true,
			'emp_view_reports'     => true,
			'emp_manage_queue'     => true,
		);

		$administrator = get_role( 'administrator' );

		if ( $administrator instanceof WP_Role ) {
			foreach ( $admin_caps as $cap => $grant ) {
				$administrator->add_cap( $cap, $grant );
			}
		}

		$self_caps = array(
			'read'               => true,
			'emp_employee_panel' => true,
		);

		if ( ! get_role( 'seller' ) ) {
			add_role( 'seller', __( 'فروشنده', 'employee-management' ), $self_caps );
		} else {
			$seller_role = get_role( 'seller' );
			if ( $seller_role instanceof WP_Role ) {
				foreach ( $self_caps as $cap => $grant ) {
					$seller_role->add_cap( $cap, $grant );
				}
			}
		}

		if ( ! get_role( 'ticket_manager' ) ) {
			add_role( 'ticket_manager', __( 'مدير تيکت', 'employee-management' ), $self_caps );
		} else {
			$ticket_role = get_role( 'ticket_manager' );
			if ( $ticket_role instanceof WP_Role ) {
				foreach ( $self_caps as $cap => $grant ) {
					$ticket_role->add_cap( $cap, $grant );
				}
			}
		}
	}

	/**
	 * Remove plugin capabilities.
	 *
	 * @return void
	 */
	public static function remove_roles() {
		$administrator = get_role( 'administrator' );
		$caps          = array(
			'emp_manage_employees',
			'emp_manage_projects',
			'emp_manage_settings',
			'emp_view_reports',
			'emp_manage_queue',
		);

		if ( $administrator instanceof WP_Role ) {
			foreach ( $caps as $cap ) {
				$administrator->remove_cap( $cap );
			}
		}
	}

	/**
	 * Detect employee role.
	 *
	 * @param int|WP_User|null $user User object or ID.
	 * @return bool
	 */
	public static function is_employee( $user = null ) {
		$user = self::normalize_user( $user );

		if ( ! $user ) {
			return false;
		}

		return in_array( 'seller', (array) $user->roles, true ) || in_array( 'ticket_manager', (array) $user->roles, true );
	}

	/**
	 * Detect manager role.
	 *
	 * @param int|WP_User|null $user User object or ID.
	 * @return bool
	 */
	public static function is_manager( $user = null ) {
		$user = self::normalize_user( $user );

		if ( ! $user ) {
			return false;
		}

		return user_can( $user, 'manage_options' ) || user_can( $user, 'emp_manage_employees' );
	}

	/**
	 * Normalize user data.
	 *
	 * @param int|WP_User|null $user User object or ID.
	 * @return WP_User|false
	 */
	private static function normalize_user( $user ) {
		if ( $user instanceof WP_User ) {
			return $user;
		}

		if ( null === $user ) {
			$user = get_current_user_id();
		}

		$user = get_user_by( 'id', (int) $user );

		return $user instanceof WP_User ? $user : false;
	}
}
