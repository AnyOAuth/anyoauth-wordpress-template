<?php
/**
 * Textual/structural checks for the companion plugin, dashboard CSS, and
 * package files (README, LICENSE, .gitignore).
 */

require_once __DIR__ . '/lib.php';

$plugin_dir = 'plugin/anyoauth-starter-dashboard';
$main       = ao_test_read( $plugin_dir . '/anyoauth-starter-dashboard.php' );
$helpers    = ao_test_read( $plugin_dir . '/includes/helpers.php' );
$render     = ao_test_read( $plugin_dir . '/includes/render.php' );
$handlers   = ao_test_read( $plugin_dir . '/includes/handlers.php' );
$all_php    = $main . "\n" . $helpers . "\n" . $render . "\n" . $handlers;
$css        = ao_test_read( $plugin_dir . '/assets/css/dashboard.css' );

/* Plugin header */

ao_test_check( '' !== $main, 'main plugin file exists' );
ao_test_check( (bool) preg_match( '/^\s*\*\s*Plugin Name:\s+AnyOAuth Starter Dashboard\s*$/m', $main ), 'plugin header: Plugin Name' );
ao_test_check( (bool) preg_match( '/^\s*\*\s*Version:\s+0\.1\.0\s*$/m', $main ), 'plugin header: Version 0.1.0' );
ao_test_check( (bool) preg_match( '/^\s*\*\s*License:\s+MIT\s*$/m', $main ), 'plugin header: License MIT' );
ao_test_check( (bool) preg_match( '/^\s*\*\s*Text Domain:\s+anyoauth-starter-dashboard\s*$/m', $main ), 'plugin header: Text Domain' );
ao_test_check( (bool) preg_match( '/^\s*\*\s*Requires PHP:\s+8\.0\s*$/m', $main ), 'plugin header: Requires PHP 8.0' );
ao_test_check( (bool) preg_match( '/^\s*\*\s*Requires at least:\s+6\.4\s*$/m', $main ), 'plugin header: Requires at least 6.4' );

/* Direct access guards in every plugin PHP file */

foreach ( array(
	$plugin_dir . '/anyoauth-starter-dashboard.php' => $main,
	$plugin_dir . '/includes/helpers.php'           => $helpers,
	$plugin_dir . '/includes/render.php'            => $render,
	$plugin_dir . '/includes/handlers.php'          => $handlers,
) as $file => $code ) {
	ao_test_check( 0 === strpos( ltrim( $code ), '<?php' ), "{$file} starts with <?php" );
	ao_test_contains( $code, "defined( 'ABSPATH' ) || exit;", "{$file} guards direct access" );
}

/* Registrations in the main file */

ao_test_contains( $main, "register_post_type(\n\t\t'anyoauth_project'", 'main file registers the anyoauth_project post type' );
ao_test_check( (bool) preg_match( "/'public'\s*=>\s*false/", $main ), 'project post type is not public' );
ao_test_check( (bool) preg_match( "/'show_in_rest'\s*=>\s*false/", $main ), 'project post type is not exposed in REST' );
ao_test_check( (bool) preg_match( "/'supports'\s*=>\s*array\(\s*'title',\s*'editor',\s*'author'\s*\)/s", $main ), 'project post type supports title, editor, author' );
ao_test_contains( $main, "add_action( 'init', 'anyoauth_starter_register_post_type' )", 'post type registration hooked on init' );
ao_test_contains( $main, "add_shortcode( 'anyoauth_dashboard', 'anyoauth_starter_render_dashboard' )", 'registers [anyoauth_dashboard] shortcode' );
ao_test_contains( $main, "register_block_type(\n\t\t'anyoauth/dashboard'", 'registers the anyoauth/dashboard block' );
ao_test_contains( $main, "'render_callback' => 'anyoauth_starter_render_dashboard'", 'block renders server-side through the shared callback' );
ao_test_contains( $main, "add_action( 'init', 'anyoauth_starter_register_block' )", 'block registration hooked on init' );

foreach ( array( 'project_create', 'project_delete', 'key_create', 'key_delete' ) as $action ) {
	ao_test_contains( $main, "add_action( 'admin_post_anyoauth_{$action}', 'anyoauth_starter_handle_{$action}' )", "registers admin_post_anyoauth_{$action}" );
	ao_test_contains( $handlers, "function anyoauth_starter_handle_{$action}(" , "handler function anyoauth_starter_handle_{$action} exists" );
}

ao_test_contains( $main, "wp_enqueue_style(", 'main file enqueues assets' );
ao_test_contains( $main, "ANYOAUTH_STARTER_DASHBOARD_URL . 'assets/css/dashboard.css'", 'dashboard.css is enqueued' );
ao_test_contains( $main, "add_action( 'wp_enqueue_scripts', 'anyoauth_starter_dashboard_enqueue_assets' )", 'asset enqueue hooked on wp_enqueue_scripts' );
ao_test_contains( $main, "shortcode_exists( 'anyoauth_login' )", 'admin notice detects the AnyOAuth Login shortcode' );
ao_test_contains( $main, "add_action( 'admin_notices', 'anyoauth_starter_missing_login_notice' )", 'missing-login admin notice hooked' );
ao_test_contains( $main, 'https://anyoauth.com/docs/', 'admin notice links to AnyOAuth docs' );

/* Signed-out rendering */

ao_test_contains( $render, "shortcode_exists( 'anyoauth_login' )", 'login panel checks for the AnyOAuth Login shortcode' );
ao_test_contains( $render, "[anyoauth_login provider=\"%s\" label=\"%s\"]", 'login panel calls [anyoauth_login] with provider and label' );
ao_test_contains( $render, 'anyoauth_starter_login_providers()', 'login panel iterates provider buttons' );
ao_test_contains( $render, 'wp_login_url()', 'login panel links to wp-login.php' );
ao_test_contains( $render, 'https://anyoauth.com/docs/', 'login panel links to AnyOAuth docs' );
ao_test_contains( $render, 'https://anyoauth.com', 'login panel links to anyoauth.com' );
ao_test_contains( $render, 'anyoauth-dash-signed-out', 'login panel uses AnyOAuth-styled classes' );

/* Signed-in rendering */

ao_test_contains( $render, "get_user_meta( \$user_id, 'anyoauth_provider', true )", 'profile reads anyoauth_provider user meta' );
ao_test_contains( $render, 'get_avatar(', 'profile renders an avatar' );
ao_test_contains( $render, 'wp_logout_url(', 'profile has a wp_logout_url sign-out link' );
ao_test_contains( $render, 'count_users()', 'stats read site user count' );
ao_test_contains( $render, 'WP_Application_Passwords::get_user_application_passwords( $user_id )', 'API keys list uses WP_Application_Passwords::get_user_application_passwords' );
ao_test_contains( $render, 'get_posts(', 'projects are loaded with get_posts' );
ao_test_contains( $render, "'post_type'              => 'anyoauth_project'", 'project query targets the anyoauth_project post type' );
ao_test_contains( $render, 'get_transient( $transient )', 'one-time API key reveal reads a transient' );
ao_test_contains( $render, 'delete_transient( $transient )', 'one-time API key reveal deletes the transient after reading' );
ao_test_contains( $render, 'anyoauth_starter_new_key_transient( $user_id )', 'one-time reveal uses the per-user transient key' );
ao_test_contains( $render, 'get_users(', 'site users table uses get_users' );
ao_test_contains( $render, "'number'  => 5", 'site users table is limited to 5 recent users' );
ao_test_contains( $render, "'orderby' => 'registered'", 'site users table orders by registration date' );

/* Forms and escaping */

foreach ( array( 'anyoauth_project_create_nonce', 'anyoauth_project_delete_nonce', 'anyoauth_key_create_nonce', 'anyoauth_key_delete_nonce' ) as $nonce_field ) {
	ao_test_contains( $render, $nonce_field, "render.php emits nonce field {$nonce_field}" );
	ao_test_contains( $handlers, $nonce_field, "handlers.php verifies nonce field {$nonce_field}" );
}
ao_test_contains( $render, 'wp_nonce_field(', 'forms use wp_nonce_field' );
ao_test_contains( $render, "admin_url( 'admin-post.php' )", 'forms post to admin-post.php' );
ao_test_contains( $render, 'wp_kses_post(', 'render.php uses wp_kses_post' );
foreach ( array( 'esc_html(', 'esc_attr(', 'esc_url(' ) as $escape ) {
	ao_test_contains( $render, $escape, "render.php escapes output with {$escape}" );
}

/* Handlers */

ao_test_contains( $handlers, 'wp_verify_nonce(', 'handlers verify nonces with wp_verify_nonce' );
ao_test_contains( $handlers, 'current_user_can( \'read\' )', 'handlers check the read capability' );
ao_test_contains( $handlers, 'is_user_logged_in()', 'handlers require a logged-in user' );
ao_test_contains( $handlers, 'anyoauth_starter_user_owns_project(', 'project delete enforces ownership' );
ao_test_contains( $handlers, 'wp_delete_post(', 'project delete uses wp_delete_post' );
ao_test_contains( $handlers, 'wp_insert_post(', 'project create uses wp_insert_post' );
ao_test_contains( $handlers, 'WP_Application_Passwords::create_new_application_password(', 'key create uses WP_Application_Passwords::create_new_application_password' );
ao_test_contains( $handlers, 'WP_Application_Passwords::delete_application_password(', 'key delete uses WP_Application_Passwords::delete_application_password' );
ao_test_contains( $handlers, 'WP_Application_Passwords::get_user_application_passwords( $user_id )', 'key delete checks the key belongs to the user' );
ao_test_contains( $handlers, 'set_transient(', 'key create stores the raw password in a transient' );
ao_test_contains( $handlers, '5 * MINUTE_IN_SECONDS', 'key transient is short-lived (5 minutes)' );
ao_test_contains( $handlers, 'wp_safe_redirect(', 'handlers redirect safely' );
ao_test_contains( $handlers, 'wp_get_referer()', 'handlers prefer wp_get_referer' );
ao_test_contains( $handlers, "home_url( '/dashboard/' )", 'handlers fall back to home_url(/dashboard/)' );
ao_test_contains( $handlers, "remove_query_arg( array( 'anyoauth_status', 'anyoauth_error' ), \$redirect )", 'handlers clear old status/error query args' );
ao_test_contains( $handlers, "anyoauth_starter_redirect_with( 'anyoauth_status'", 'handlers redirect with a status code' );
ao_test_contains( $handlers, "anyoauth_starter_redirect_with( 'anyoauth_error'", 'handlers redirect with an error code' );

/* Forbidden patterns: no raw SQL, no shell/eval, no hardcoded secrets */

foreach ( array( '$wpdb', 'SELECT ', 'INSERT INTO', 'DELETE FROM', 'UPDATE ' ) as $needle ) {
	ao_test_not_contains( $all_php, $needle, 'plugin PHP has no raw SQL usage' );
}
foreach ( array( 'eval(', 'base64_decode(', 'shell_exec(', 'passthru(', 'proc_open(' ) as $needle ) {
	ao_test_not_contains( $all_php, $needle, 'plugin PHP avoids dangerous function' );
}
ao_test_check( ! preg_match( '/(client_secret|api[_-]?key|password)\s*=\s*[\'"][A-Za-z0-9_\-]{12,}[\'"]/i', $all_php ), 'no hardcoded secrets in plugin PHP' );

/* dashboard.css */

ao_test_check( '' !== $css, 'dashboard.css exists' );
foreach ( array( '.anyoauth-dash {', '--ao-accent: var(--accent, #6363f1)', '--ao-surface: var(--surface, #ffffff)', '.anyoauth-dash-auth', '.anyoauth-dash-stats', '.anyoauth-dash-panel', '.anyoauth-dash-table', '.anyoauth-dash-secret', '.anyoauth-dash-btn-primary', '.anyoauth-dash-notice-error', '.anyoauth-dash-providers .anyoauth-login-button', '@media (max-width: 980px)', '@media (max-width: 640px)' ) as $needle ) {
	ao_test_contains( $css, $needle, "dashboard.css contains {$needle}" );
}
ao_test_check( substr_count( $css, '{' ) === substr_count( $css, '}' ), 'dashboard.css has balanced braces' );

/* Package files */

$license = ao_test_read( 'LICENSE' );
ao_test_contains( $license, 'MIT License', 'LICENSE is MIT' );
ao_test_contains( $license, 'Copyright (c) 2026 AnyOAuth', 'LICENSE names AnyOAuth' );
ao_test_check( '' !== trim( ao_test_read( '.gitignore' ) ), '.gitignore exists' );

$readme = ao_test_read( 'README.md' );
foreach ( array(
	'AnyOAuth WordPress template',
	'theme/anyoauth-starter',
	'plugin/anyoauth-starter-dashboard',
	'integrations/kits/wordpress',
	'wp-content/themes/anyoauth-starter',
	'wp-content/plugins/',
	'Settings → AnyOAuth Login',
	'https://app.anyoauth.com',
	'https://anyoauth.com',
	'https://anyoauth.com/docs/',
	'https://anyoauth.com/docs/integrations/wordpress/',
	'[anyoauth_dashboard]',
	'anyoauth/dashboard',
	'[anyoauth_login]',
	'Application Passwords',
	'https://',
	'php -l',
	'php tests/run.php',
	'Security model',
	'Known limits',
	'Release checklist',
) as $needle ) {
	ao_test_contains( $readme, $needle, "README.md covers {$needle}" );
}

/* PHP brace balance via tokenizer for every theme and plugin PHP file */

foreach ( array( 'theme/anyoauth-starter', 'plugin/anyoauth-starter-dashboard' ) as $dir ) {
	foreach ( ao_test_list_files( ao_test_file( $dir ) ) as $file ) {
		if ( '.php' !== substr( $file, -4 ) ) {
			continue;
		}
		$problems = ao_test_php_brace_balance( (string) file_get_contents( ao_test_file( $dir . '/' . $file ) ) );
		ao_test_check( empty( $problems ), "{$dir}/{$file} has balanced PHP braces" . ( $problems ? ': ' . implode( '; ', $problems ) : '' ) );
	}
}

ao_test_finish( 'plugin registrations, hooks, CSS and package files' );
