<?php
/**
 * Pure helper tests (no WordPress required).
 */

require_once __DIR__ . '/lib.php';

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ );
}

require_once __DIR__ . '/../plugin/anyoauth-starter-dashboard/includes/helpers.php';

/* Slugify */

ao_test_check( 'my-first-project' === anyoauth_starter_slugify( 'My First Project!' ), 'slugify lowercases and hyphenates' );
ao_test_check( 'project' === anyoauth_starter_slugify( '   ' ), 'slugify falls back to project' );
ao_test_check( 'project' === anyoauth_starter_slugify( '日本語' ), 'slugify falls back for non-ASCII input' );
ao_test_check( strlen( anyoauth_starter_slugify( str_repeat( 'abc ', 40 ) ) ) <= ANYOAUTH_STARTER_PROJECT_SLUG_MAX, 'slugify caps length at 48' );
ao_test_check( ! str_ends_with( anyoauth_starter_slugify( str_repeat( 'a', 47 ) . ' b' ), '-' ), 'slugify never ends with a hyphen' );

/* Slug validation */

ao_test_check( anyoauth_starter_is_valid_slug( 'a' ), '1-char slug is valid' );
ao_test_check( anyoauth_starter_is_valid_slug( 'my-project-1' ), 'lowercase slug is valid' );
ao_test_check( ! anyoauth_starter_is_valid_slug( 'My-Project' ), 'uppercase slug is rejected' );
ao_test_check( ! anyoauth_starter_is_valid_slug( 'my_project' ), 'underscore slug is rejected' );
ao_test_check( ! anyoauth_starter_is_valid_slug( '-leading' ), 'leading hyphen slug is rejected' );
ao_test_check( ! anyoauth_starter_is_valid_slug( 'trailing-' ), 'trailing hyphen slug is rejected' );
ao_test_check( ! anyoauth_starter_is_valid_slug( 'has space' ), 'space in slug is rejected' );
ao_test_check( ! anyoauth_starter_is_valid_slug( str_repeat( 'a', 49 ) ), '49-char slug is rejected' );
ao_test_check( anyoauth_starter_is_valid_slug( str_repeat( 'a', 48 ) ), '48-char slug is valid' );

/* Project validation */

$result = anyoauth_starter_validate_project( array( 'title' => '   ' ) );
ao_test_check( false === $result['ok'] && 'project_title_required' === $result['error'], 'empty project title is rejected' );

$result = anyoauth_starter_validate_project( array( 'title' => str_repeat( 'a', 81 ) ) );
ao_test_check( false === $result['ok'] && 'project_title_too_long' === $result['error'], '81-char project title is rejected' );

$result = anyoauth_starter_validate_project( array( 'title' => '  My   First   Project  ' ) );
ao_test_check( true === $result['ok'], 'valid project title passes' );
ao_test_check( 'My First Project' === $result['value']['title'], 'project title whitespace is collapsed' );
ao_test_check( 'my-first-project' === $result['value']['slug'], 'project slug is derived from the title when omitted' );
ao_test_check( '' === $result['value']['description'], 'description defaults to empty string' );

$result = anyoauth_starter_validate_project(
	array(
		'title'       => 'Docs site',
		'slug'        => 'docs-site-2',
		'description' => "Line one\r\nLine two",
	)
);
ao_test_check( true === $result['ok'] && 'docs-site-2' === $result['value']['slug'], 'explicit valid slug is kept' );
ao_test_check( "Line one\nLine two" === $result['value']['description'], 'description line endings are normalized' );

$result = anyoauth_starter_validate_project( array( 'title' => 'Docs', 'slug' => 'Bad Slug' ) );
ao_test_check( false === $result['ok'] && 'project_slug_invalid' === $result['error'], 'invalid explicit slug is rejected' );

$result = anyoauth_starter_validate_project( array( 'title' => 'Docs', 'description' => str_repeat( 'd', 501 ) ) );
ao_test_check( false === $result['ok'] && 'project_description_too_long' === $result['error'], '501-char description is rejected' );

$result = anyoauth_starter_validate_project( array( 'title' => 'Docs', 'description' => str_repeat( 'd', 500 ) ) );
ao_test_check( true === $result['ok'], '500-char description is accepted' );

$result = anyoauth_starter_validate_project( array( 'title' => str_repeat( 'a', 80 ) ) );
ao_test_check( true === $result['ok'], '80-char project title is accepted' );

/* Key name validation */

$result = anyoauth_starter_validate_key_name( array( 'name' => '   ' ) );
ao_test_check( false === $result['ok'] && 'key_name_required' === $result['error'], 'empty key name is rejected' );

$result = anyoauth_starter_validate_key_name( array( 'name' => '  CLI   script  ' ) );
ao_test_check( true === $result['ok'] && 'CLI script' === $result['value']['name'], 'key name is trimmed and collapsed' );

$result = anyoauth_starter_validate_key_name( array( 'name' => str_repeat( 'k', 61 ) ) );
ao_test_check( false === $result['ok'] && 'key_name_too_long' === $result['error'], '61-char key name is rejected' );

$result = anyoauth_starter_validate_key_name( array( 'name' => str_repeat( 'k', 60 ) ) );
ao_test_check( true === $result['ok'], '60-char key name is accepted' );

/* Ownership + post type */

ao_test_check( true === anyoauth_starter_user_owns_project( 7, 7 ), 'author owns their project' );
ao_test_check( false === anyoauth_starter_user_owns_project( 7, 8 ), 'other users do not own the project' );
ao_test_check( false === anyoauth_starter_user_owns_project( 0, 0 ), 'guest user owns nothing' );
ao_test_check( false === anyoauth_starter_user_owns_project( 7, 0 ), 'signed-out user owns nothing' );
ao_test_check( true === anyoauth_starter_is_project_post_type( 'anyoauth_project' ), 'project post type matches' );
ao_test_check( false === anyoauth_starter_is_project_post_type( 'post' ), 'other post types do not match' );

/* UUIDs */

ao_test_check( '11111111-2222-4333-8444-555555555555' === anyoauth_starter_sanitize_uuid( ' 11111111-2222-4333-8444-555555555555 ' ), 'valid UUID is normalized' );
ao_test_check( 'aaaaaaaa-bbbb-4ccc-8ddd-eeeeeeeeeeee' === anyoauth_starter_sanitize_uuid( 'AAAAAAAA-BBBB-4CCC-8DDD-EEEEEEEEEEEE' ), 'uppercase UUID is lowercased' );
ao_test_check( '' === anyoauth_starter_sanitize_uuid( 'not-a-uuid' ), 'invalid UUID is rejected' );
ao_test_check( '' === anyoauth_starter_sanitize_uuid( "11111111-2222-4333-8444-555555555555' OR 1=1" ), 'UUID with SQL-ish suffix is rejected' );

/* Transient key, providers, allow-listed codes */

ao_test_check( 'anyoauth_starter_new_key_42' === anyoauth_starter_new_key_transient( 42 ), 'per-user transient key' );
ao_test_check( array( 'google', 'github', 'email' ) === anyoauth_starter_login_providers(), 'login providers are google, github, email' );
ao_test_check( 'Continue with Google' === anyoauth_starter_provider_label( 'google' ), 'google label' );
ao_test_check( 'Continue with GitHub' === anyoauth_starter_provider_label( 'github' ), 'github label' );
ao_test_check( 'Continue with email' === anyoauth_starter_provider_label( 'email' ), 'email label' );
ao_test_check( 'Continue with AnyOAuth' === anyoauth_starter_provider_label( 'unknown' ), 'unknown provider falls back to generic label' );

$statuses = anyoauth_starter_allowed_statuses();
ao_test_check( in_array( 'project_created', $statuses, true ) && in_array( 'key_deleted', $statuses, true ), 'status allow-list covers project and key events' );
$errors = anyoauth_starter_allowed_errors();
foreach ( array( 'invalid_nonce', 'login_required', 'not_allowed', 'project_slug_invalid', 'key_not_found', 'app_passwords_unavailable' ) as $code ) {
	ao_test_check( in_array( $code, $errors, true ), "error allow-list includes {$code}" );
}

ao_test_finish( 'pure validation, ownership and helper functions' );
