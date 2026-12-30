<?php
/**
 * admin-post handlers for projects and API keys.
 *
 * Every handler requires a signed-in user with the `read` capability, verifies
 * a nonce, sanitizes input and enforces ownership before writing anything.
 *
 * @package AnyOAuth_Starter_Dashboard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Redirect back to the page that posted the form with a status or error code.
 *
 * Falls back to /dashboard/ when there is no usable referer.
 *
 * @param string $key  Query argument: anyoauth_status or anyoauth_error.
 * @param string $code Allow-listed code.
 */
function anyoauth_starter_redirect_with( string $key, string $code ): void {
	$fallback = home_url( '/dashboard/' );
	$redirect = wp_get_referer();
	if ( ! $redirect || ! wp_validate_redirect( $redirect, false ) ) {
		$redirect = $fallback;
	}
	$redirect = remove_query_arg( array( 'anyoauth_status', 'anyoauth_error' ), $redirect );
	$redirect = add_query_arg( $key, $code, $redirect );

	wp_safe_redirect( $redirect );
	exit;
}

/**
 * Require a signed-in user who can read the site.
 *
 * @return int User ID.
 */
function anyoauth_starter_require_user(): int {
	$user_id = get_current_user_id();
	if ( $user_id <= 0 || ! is_user_logged_in() ) {
		anyoauth_starter_redirect_with( 'anyoauth_error', 'login_required' );
	}
	if ( ! current_user_can( 'read' ) ) {
		anyoauth_starter_redirect_with( 'anyoauth_error', 'not_allowed' );
	}
	return $user_id;
}

/**
 * Verify a POSTed nonce field or redirect with invalid_nonce.
 *
 * @param string $action Nonce action.
 * @param string $field  POST field holding the nonce.
 */
function anyoauth_starter_check_nonce( string $action, string $field ): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified right here via wp_verify_nonce.
	$nonce = isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, $action ) ) {
		anyoauth_starter_redirect_with( 'anyoauth_error', 'invalid_nonce' );
	}
}

/**
 * Create a private project owned by the signed-in user.
 */
function anyoauth_starter_handle_project_create(): void {
	$user_id = anyoauth_starter_require_user();
	anyoauth_starter_check_nonce( 'anyoauth_project_create', 'anyoauth_project_create_nonce' );

	$input  = array(
		'title'       => isset( $_POST['project_title'] ) ? sanitize_text_field( wp_unslash( $_POST['project_title'] ) ) : '',
		'slug'        => isset( $_POST['project_slug'] ) ? sanitize_text_field( wp_unslash( $_POST['project_slug'] ) ) : '',
		'description' => isset( $_POST['project_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['project_description'] ) ) : '',
	);
	$result = anyoauth_starter_validate_project( $input );
	if ( empty( $result['ok'] ) ) {
		anyoauth_starter_redirect_with( 'anyoauth_error', (string) $result['error'] );
	}

	$data    = $result['value'];
	$post_id = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'anyoauth_project',
				'post_status'  => 'private',
				'post_author'  => $user_id,
				'post_title'   => $data['title'],
				'post_name'    => $data['slug'],
				'post_content' => $data['description'],
			)
		),
		true
	);

	if ( is_wp_error( $post_id ) || ! $post_id ) {
		anyoauth_starter_redirect_with( 'anyoauth_error', 'project_create_failed' );
	}

	anyoauth_starter_redirect_with( 'anyoauth_status', 'project_created' );
}

/**
 * Delete one of the signed-in user's projects.
 */
function anyoauth_starter_handle_project_delete(): void {
	$user_id = anyoauth_starter_require_user();
	anyoauth_starter_check_nonce( 'anyoauth_project_delete', 'anyoauth_project_delete_nonce' );

	$project_id = isset( $_POST['project_id'] ) ? absint( $_POST['project_id'] ) : 0;
	$project    = $project_id > 0 ? get_post( $project_id ) : null;
	if ( ! $project instanceof WP_Post || ! anyoauth_starter_is_project_post_type( (string) $project->post_type ) ) {
		anyoauth_starter_redirect_with( 'anyoauth_error', 'project_not_found' );
	}
	if ( ! anyoauth_starter_user_owns_project( (int) $project->post_author, $user_id ) ) {
		anyoauth_starter_redirect_with( 'anyoauth_error', 'not_allowed' );
	}

	$deleted = wp_delete_post( (int) $project->ID, true );
	if ( ! $deleted ) {
		anyoauth_starter_redirect_with( 'anyoauth_error', 'project_delete_failed' );
	}

	anyoauth_starter_redirect_with( 'anyoauth_status', 'project_deleted' );
}

/**
 * Create a WordPress Application Password for the signed-in user.
 *
 * The raw password is parked in a short-lived per-user transient so the
 * redirect can show it exactly once.
 */
function anyoauth_starter_handle_key_create(): void {
	$user_id = anyoauth_starter_require_user();
	anyoauth_starter_check_nonce( 'anyoauth_key_create', 'anyoauth_key_create_nonce' );

	if (
		! class_exists( 'WP_Application_Passwords' )
		|| ! function_exists( 'wp_is_application_passwords_available' )
		|| ! wp_is_application_passwords_available()
		|| ( function_exists( 'wp_is_application_passwords_available_for_user' ) && ! wp_is_application_passwords_available_for_user( $user_id ) )
	) {
		anyoauth_starter_redirect_with( 'anyoauth_error', 'app_passwords_unavailable' );
	}

	$result = anyoauth_starter_validate_key_name(
		array(
			'name' => isset( $_POST['key_name'] ) ? sanitize_text_field( wp_unslash( $_POST['key_name'] ) ) : '',
		)
	);
	if ( empty( $result['ok'] ) ) {
		anyoauth_starter_redirect_with( 'anyoauth_error', (string) $result['error'] );
	}

	$name    = (string) $result['value']['name'];
	$created = WP_Application_Passwords::create_new_application_password(
		$user_id,
		array( 'name' => $name )
	);
	if ( is_wp_error( $created ) || ! is_array( $created ) || empty( $created[0] ) ) {
		anyoauth_starter_redirect_with( 'anyoauth_error', 'key_create_failed' );
	}

	set_transient(
		anyoauth_starter_new_key_transient( $user_id ),
		array(
			'password' => (string) $created[0],
			'name'     => $name,
		),
		5 * MINUTE_IN_SECONDS
	);

	anyoauth_starter_redirect_with( 'anyoauth_status', 'key_created' );
}

/**
 * Revoke one of the signed-in user's Application Passwords.
 */
function anyoauth_starter_handle_key_delete(): void {
	$user_id = anyoauth_starter_require_user();
	anyoauth_starter_check_nonce( 'anyoauth_key_delete', 'anyoauth_key_delete_nonce' );

	$uuid = anyoauth_starter_sanitize_uuid(
		isset( $_POST['key_uuid'] ) ? sanitize_text_field( wp_unslash( $_POST['key_uuid'] ) ) : ''
	);
	if ( '' === $uuid || ! class_exists( 'WP_Application_Passwords' ) ) {
		anyoauth_starter_redirect_with( 'anyoauth_error', 'key_not_found' );
	}

	// Ownership: the UUID must be in this user's own application password list.
	$passwords = WP_Application_Passwords::get_user_application_passwords( $user_id );
	$owned     = false;
	foreach ( is_array( $passwords ) ? $passwords : array() as $item ) {
		if ( is_array( $item ) && isset( $item['uuid'] ) && hash_equals( (string) $item['uuid'], $uuid ) ) {
			$owned = true;
			break;
		}
	}
	if ( ! $owned ) {
		anyoauth_starter_redirect_with( 'anyoauth_error', 'key_not_found' );
	}

	$deleted = WP_Application_Passwords::delete_application_password( $user_id, $uuid );
	if ( is_wp_error( $deleted ) || ! $deleted ) {
		anyoauth_starter_redirect_with( 'anyoauth_error', 'key_delete_failed' );
	}

	anyoauth_starter_redirect_with( 'anyoauth_status', 'key_deleted' );
}
