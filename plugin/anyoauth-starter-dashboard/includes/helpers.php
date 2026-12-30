<?php
/**
 * Pure validation and ownership helpers.
 *
 * These functions never call WordPress so they can be unit tested without a
 * WordPress install. Includes render.php / handlers.php call them.
 *
 * @package AnyOAuth_Starter_Dashboard
 */

defined( 'ABSPATH' ) || exit;

const ANYOAUTH_STARTER_PROJECT_TITLE_MAX       = 80;
const ANYOAUTH_STARTER_PROJECT_DESCRIPTION_MAX = 500;
const ANYOAUTH_STARTER_PROJECT_SLUG_MAX        = 48;
const ANYOAUTH_STARTER_KEY_NAME_MAX            = 60;

/**
 * String length that works with or without mbstring.
 *
 * @param string $value Value.
 * @return int
 */
function anyoauth_starter_strlen( string $value ): int {
	if ( function_exists( 'mb_strlen' ) ) {
		return (int) mb_strlen( $value, 'UTF-8' );
	}
	return strlen( $value );
}

/**
 * Trim and collapse runs of whitespace.
 *
 * @param string $value Raw value.
 * @return string
 */
function anyoauth_starter_normalize_whitespace( string $value ): string {
	$value = trim( $value );
	if ( '' === $value ) {
		return '';
	}
	$collapsed = preg_replace( '/\s+/u', ' ', $value );
	return is_string( $collapsed ) ? $collapsed : $value;
}

/**
 * Turn a project title into a URL-safe slug.
 *
 * @param string $value Raw value.
 * @return string Lowercase slug (max 48 chars), never empty.
 */
function anyoauth_starter_slugify( string $value ): string {
	$value = strtolower( trim( $value ) );
	$value = preg_replace( '/[^a-z0-9]+/', '-', $value );
	$value = is_string( $value ) ? trim( $value, '-' ) : '';
	$value = substr( $value, 0, ANYOAUTH_STARTER_PROJECT_SLUG_MAX );
	$value = rtrim( $value, '-' );
	return '' === $value ? 'project' : $value;
}

/**
 * Validate a project slug.
 *
 * @param string $slug Candidate slug.
 * @return bool True when the slug is 1-48 lowercase letters, digits or single hyphens.
 */
function anyoauth_starter_is_valid_slug( string $slug ): bool {
	return (bool) preg_match( '/^[a-z0-9](?:[a-z0-9-]{0,46}[a-z0-9])?$/', $slug );
}

/**
 * Validate project create input.
 *
 * @param array $input Raw fields: title, slug (optional), description (optional).
 * @return array{ok:bool,error?:string,value?:array{title:string,slug:string,description:string}}
 */
function anyoauth_starter_validate_project( array $input ): array {
	$title = isset( $input['title'] ) && is_string( $input['title'] )
		? anyoauth_starter_normalize_whitespace( $input['title'] )
		: '';

	if ( '' === $title ) {
		return array(
			'ok'    => false,
			'error' => 'project_title_required',
		);
	}
	if ( anyoauth_starter_strlen( $title ) > ANYOAUTH_STARTER_PROJECT_TITLE_MAX ) {
		return array(
			'ok'    => false,
			'error' => 'project_title_too_long',
		);
	}

	$description = isset( $input['description'] ) && is_string( $input['description'] )
		? trim( str_replace( array( "\r\n", "\r" ), "\n", $input['description'] ) )
		: '';
	if ( anyoauth_starter_strlen( $description ) > ANYOAUTH_STARTER_PROJECT_DESCRIPTION_MAX ) {
		return array(
			'ok'    => false,
			'error' => 'project_description_too_long',
		);
	}

	$raw_slug = isset( $input['slug'] ) && is_string( $input['slug'] ) ? trim( $input['slug'] ) : '';
	if ( '' === $raw_slug ) {
		$slug = anyoauth_starter_slugify( $title );
	} else {
		if ( ! anyoauth_starter_is_valid_slug( $raw_slug ) ) {
			return array(
				'ok'    => false,
				'error' => 'project_slug_invalid',
			);
		}
		$slug = $raw_slug;
	}

	return array(
		'ok'    => true,
		'value' => array(
			'title'       => $title,
			'slug'        => $slug,
			'description' => $description,
		),
	);
}

/**
 * Validate an API key (WordPress Application Password) name.
 *
 * @param array $input Raw fields: name.
 * @return array{ok:bool,error?:string,value?:array{name:string}}
 */
function anyoauth_starter_validate_key_name( array $input ): array {
	$name = isset( $input['name'] ) && is_string( $input['name'] )
		? anyoauth_starter_normalize_whitespace( $input['name'] )
		: '';

	if ( '' === $name ) {
		return array(
			'ok'    => false,
			'error' => 'key_name_required',
		);
	}
	if ( anyoauth_starter_strlen( $name ) > ANYOAUTH_STARTER_KEY_NAME_MAX ) {
		return array(
			'ok'    => false,
			'error' => 'key_name_too_long',
		);
	}

	return array(
		'ok'    => true,
		'value' => array( 'name' => $name ),
	);
}

/**
 * Ownership check: the post author must be the signed-in user.
 *
 * @param int $post_author_id Post author ID.
 * @param int $user_id        Current user ID.
 * @return bool
 */
function anyoauth_starter_user_owns_project( int $post_author_id, int $user_id ): bool {
	return $user_id > 0 && $post_author_id === $user_id;
}

/**
 * Whether a post type is the plugin's private project type.
 *
 * @param string $post_type Post type.
 * @return bool
 */
function anyoauth_starter_is_project_post_type( string $post_type ): bool {
	return 'anyoauth_project' === $post_type;
}

/**
 * Normalize an application password UUID, returning '' when invalid.
 *
 * @param string $uuid Raw UUID.
 * @return string
 */
function anyoauth_starter_sanitize_uuid( string $uuid ): string {
	$uuid = strtolower( trim( $uuid ) );
	return preg_match( '/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/', $uuid ) ? $uuid : '';
}

/**
 * Transient key holding a freshly created application password for one user.
 *
 * @param int $user_id User ID.
 * @return string
 */
function anyoauth_starter_new_key_transient( int $user_id ): string {
	return 'anyoauth_starter_new_key_' . $user_id;
}

/**
 * Providers rendered in the signed-out login panel.
 *
 * @return string[]
 */
function anyoauth_starter_login_providers(): array {
	return array( 'google', 'github', 'email' );
}

/**
 * Button label for a provider.
 *
 * @param string $provider Provider slug.
 * @return string
 */
function anyoauth_starter_provider_label( string $provider ): string {
	$labels = array(
		'google' => 'Continue with Google',
		'github' => 'Continue with GitHub',
		'email'  => 'Continue with email',
	);
	return isset( $labels[ $provider ] ) ? $labels[ $provider ] : 'Continue with AnyOAuth';
}

/**
 * Status codes accepted from the ?anyoauth_status= query argument.
 *
 * @return string[]
 */
function anyoauth_starter_allowed_statuses(): array {
	return array( 'project_created', 'project_deleted', 'key_created', 'key_deleted' );
}

/**
 * Error codes accepted from the ?anyoauth_error= query argument.
 *
 * @return string[]
 */
function anyoauth_starter_allowed_errors(): array {
	return array(
		'login_required',
		'not_allowed',
		'invalid_nonce',
		'project_title_required',
		'project_title_too_long',
		'project_description_too_long',
		'project_slug_invalid',
		'project_create_failed',
		'project_not_found',
		'project_delete_failed',
		'key_name_required',
		'key_name_too_long',
		'key_create_failed',
		'key_not_found',
		'key_delete_failed',
		'app_passwords_unavailable',
	);
}
