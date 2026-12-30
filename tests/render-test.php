<?php
/**
 * Stubbed render tests for the dashboard shortcode/block callback.
 *
 * Loads the real helpers.php and render.php against tests/stubs-wordpress.php
 * (no WordPress install, no database, no network).
 */

require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/stubs-wordpress.php';

require_once __DIR__ . '/../plugin/anyoauth-starter-dashboard/includes/helpers.php';
require_once __DIR__ . '/../plugin/anyoauth-starter-dashboard/includes/render.php';

function ao_test_add_user( int $id, string $name, string $email, string $registered, array $roles = array( 'subscriber' ) ): WP_User {
	$state          = &ao_test_state();
	$user           = new WP_User(
		array(
			'ID'              => $id,
			'display_name'    => $name,
			'user_email'      => $email,
			'user_login'      => strtolower( str_replace( ' ', '.', $name ) ),
			'user_registered' => $registered,
			'roles'           => $roles,
		)
	);
	$state['users'][ $id ] = $user;
	return $user;
}

function ao_test_add_project( int $id, string $title, string $slug, string $content, int $author, string $status = 'private', string $type = 'anyoauth_project', string $date = '2026-12-01 10:00:00' ): WP_Post {
	$state          = &ao_test_state();
	$post           = new WP_Post(
		array(
			'ID'           => $id,
			'post_type'    => $type,
			'post_status'  => $status,
			'post_author'  => $author,
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
			'post_date'    => $date,
		)
	);
	$state['posts'][ $id ] = $post;
	return $post;
}

/* ---------------------------------------------------------------------------
 * 1. Signed out, AnyOAuth Login plugin missing.
 * ------------------------------------------------------------------------ */

ao_test_reset();
$_GET = array();

$html = anyoauth_starter_render_dashboard();

ao_test_contains( $html, 'anyoauth-dash anyoauth-dash-signed-out', 'signed-out render uses the login panel wrapper' );
ao_test_contains( $html, 'Sign in to open your dashboard', 'signed-out render has a heading' );
ao_test_contains( $html, 'AnyOAuth sign-in is not available yet.', 'missing AnyOAuth Login shows a fallback notice' );
ao_test_contains( $html, 'wp-login.php', 'fallback links to wp-login.php' );
ao_test_contains( $html, 'href="https://anyoauth.com/docs/"', 'signed-out panel links to AnyOAuth docs' );
ao_test_contains( $html, 'href="https://anyoauth.com"', 'signed-out panel links to anyoauth.com' );
ao_test_not_contains( $html, 'anyoauth-dash-signed-in', 'signed-out render is not the dashboard' );
ao_test_not_contains( $html, '<script', 'signed-out render has no script tags' );

/* ---------------------------------------------------------------------------
 * 2. Signed out, AnyOAuth Login shortcode returning provider buttons.
 * ------------------------------------------------------------------------ */

$state = &ao_test_state();
$shortcode_calls = array();
$state['shortcodes']['anyoauth_login'] = static function ( $atts ) use ( &$shortcode_calls ) {
	$provider = isset( $atts['provider'] ) ? $atts['provider'] : 'google';
	$label    = isset( $atts['label'] ) ? $atts['label'] : 'Continue';
	$shortcode_calls[] = $provider;
	return '<a class="button anyoauth-login-button anyoauth-login-' . $provider . '" href="https://example.test/wp-admin/admin-post.php?action=anyoauth_login&provider=' . $provider . '">' . $label . '</a>';
};

$html = anyoauth_starter_render_dashboard();

ao_test_check( array( 'google', 'github', 'email' ) === $shortcode_calls, 'login panel calls [anyoauth_login] for google, github and email' );
ao_test_contains( $html, 'anyoauth-login-google', 'google button is rendered' );
ao_test_contains( $html, 'anyoauth-login-github', 'github button is rendered' );
ao_test_contains( $html, 'anyoauth-login-email', 'email button is rendered' );
ao_test_contains( $html, 'Continue with Google', 'google button label' );
ao_test_contains( $html, 'Continue with GitHub', 'github button label' );
ao_test_contains( $html, 'Continue with email', 'email button label' );
ao_test_not_contains( $html, 'AnyOAuth sign-in is not available yet.', 'no fallback notice when provider buttons exist' );
ao_test_contains( $html, 'wp-login.php', 'wp-login.php fallback link remains available' );
ao_test_contains( $html, 'https://anyoauth.com/docs/', 'docs link remains available' );
ao_test_contains( $html, 'https://anyoauth.com', 'anyoauth.com link remains available' );
ao_test_not_contains( $html, '[anyoauth_login', 'no raw shortcode leaks into the output' );

/* 2b. Shortcode exists but reports "not configured" (non-button markup). */

$state['shortcodes']['anyoauth_login'] = static function () {
	return '<p>AnyOAuth is not configured. Add the client ID and secret in Settings → AnyOAuth Login.</p>';
};
$html = anyoauth_starter_render_dashboard();
ao_test_check( 1 === substr_count( $html, 'AnyOAuth is not configured.' ), 'unconfigured shortcode message is shown once, not three times' );
ao_test_contains( $html, 'AnyOAuth sign-in is not available yet.', 'unconfigured shortcode falls back to the login notice' );

/* 2c. Signed out render never exposes the dashboard even if a user exists. */

unset( $state['shortcodes']['anyoauth_login'] );

/* ---------------------------------------------------------------------------
 * 3. Signed in dashboard.
 * ------------------------------------------------------------------------ */

ao_test_reset();
$_GET = array();
$state = &ao_test_state();
$state['logged_in'] = true;
$state['user_id']   = 7;

$ada = ao_test_add_user( 7, 'Ada Lovelace', 'ada@example.test', '2026-01-15 08:00:00' );
ao_test_add_user( 8, 'Grace Hopper', 'grace@example.test', '2026-12-18 12:00:00', array( 'editor' ) );
ao_test_add_user( 9, 'Alan Turing', 'alan@example.test', '2026-12-19 12:00:00' );
ao_test_add_user( 10, 'Katherine Johnson', 'katherine@example.test', '2026-12-20 12:00:00' );
ao_test_add_user( 11, 'Linus Torvalds', 'linus@example.test', '2026-12-21 12:00:00' );
ao_test_add_user( 12, 'Margaret Hamilton', 'margaret@example.test', '2026-12-22 12:00:00', array( 'administrator' ) );

$state['user_meta'][7]['anyoauth_provider'] = 'github';

ao_test_add_project( 201, 'Website Redesign', 'website-redesign', 'Marketing site rebuild for Q1 launch with a new pricing page and docs.', 7 );
ao_test_add_project( 202, 'Secret Other Project', 'secret-other', 'Belongs to another user.', 8 );
ao_test_add_project( 203, 'Blog Post Not Project', 'blog-post', 'Wrong post type.', 7, 'publish', 'post' );

$state['app_passwords'][7] = array(
	array(
		'uuid'      => '11111111-2222-4333-8444-555555555555',
		'name'      => 'CLI script',
		'created'   => 1798761600,
		'last_used' => null,
	),
	array(
		'uuid'      => 'aaaaaaaa-bbbb-4ccc-8ddd-eeeeeeeeeeee',
		'name'      => 'CI deploy',
		'created'   => 1798761600,
		'last_used' => 1798848000,
	),
);

/* 3a. First render: no transient yet. */
$html = anyoauth_starter_render_dashboard( array() );

ao_test_contains( $html, 'anyoauth-dash anyoauth-dash-signed-in', 'signed-in render uses the dashboard wrapper' );
ao_test_contains( $html, 'Welcome back, Ada Lovelace', 'dashboard greets the user' );
ao_test_not_contains( $html, 'Sign in to open your dashboard', 'signed-in render does not show the login panel' );

/* Profile */
ao_test_contains( $html, 'ada@example.test', 'profile shows the email' );
ao_test_contains( $html, 'anyoauth-dash-avatar', 'profile renders an avatar' );
ao_test_contains( $html, '>github</span>', 'profile shows the linked AnyOAuth provider from user meta' );
ao_test_contains( $html, 'wp-login.php?action=logout', 'profile has a wp_logout_url sign-out link' );
ao_test_contains( $html, 'Subscriber', 'profile shows the WordPress role' );

/* Stats */
ao_test_check( (bool) preg_match( '/Site users<\/span><strong>6<\/strong>/', $html ), 'stats card shows site user count (6)' );
ao_test_check( (bool) preg_match( '/Your projects<\/span><strong>1<\/strong>/', $html ), 'stats card counts only the user\'s projects (1)' );
ao_test_check( (bool) preg_match( '/Active API keys<\/span><strong>2<\/strong>/', $html ), 'stats card counts active API keys (2)' );

/* Projects */
ao_test_contains( $html, 'Website Redesign', 'own project is listed' );
ao_test_contains( $html, '/website-redesign', 'project slug is listed' );
ao_test_contains( $html, 'Marketing site rebuild for Q1 launch', 'project description excerpt is listed' );
ao_test_not_contains( $html, 'Secret Other Project', 'another user\'s project is not listed' );
ao_test_not_contains( $html, 'Blog Post Not Project', 'other post types are not listed' );
ao_test_contains( $html, 'value="anyoauth_project_delete"', 'project delete form action' );
ao_test_contains( $html, 'name="project_id" value="201"', 'project delete form carries the project ID' );
ao_test_contains( $html, 'name="anyoauth_project_delete_nonce" value="nonce-anyoauth_project_delete"', 'project delete form has a nonce' );
ao_test_contains( $html, 'value="anyoauth_project_create"', 'project create form action' );
ao_test_contains( $html, 'name="anyoauth_project_create_nonce" value="nonce-anyoauth_project_create"', 'project create form has a nonce' );
ao_test_contains( $html, 'name="project_title"', 'project create form has a title field' );
ao_test_contains( $html, 'name="project_slug"', 'project create form has a slug field' );
ao_test_contains( $html, 'name="project_description"', 'project create form has a description field' );
ao_test_contains( $html, 'action="https://example.test/wp-admin/admin-post.php"', 'forms post to admin-post.php' );

/* API keys */
ao_test_contains( $html, 'CLI script', 'application password name is listed' );
ao_test_contains( $html, 'CI deploy', 'second application password name is listed' );
ao_test_contains( $html, 'value="anyoauth_key_delete"', 'key revoke form action' );
ao_test_contains( $html, 'name="key_uuid" value="11111111-2222-4333-8444-555555555555"', 'key revoke form carries the UUID' );
ao_test_contains( $html, 'name="anyoauth_key_delete_nonce" value="nonce-anyoauth_key_delete"', 'key revoke form has a nonce' );
ao_test_contains( $html, 'value="anyoauth_key_create"', 'key create form action' );
ao_test_contains( $html, 'name="anyoauth_key_create_nonce" value="nonce-anyoauth_key_create"', 'key create form has a nonce' );
ao_test_contains( $html, 'name="key_name"', 'key create form has a name field' );
ao_test_contains( $html, 'Never', 'unused key shows Never for last used' );
ao_test_contains( $html, gmdate( 'M j, Y', 1798848000 ), 'used key shows the last used date' );
ao_test_not_contains( $html, 'anyoauth-dash-secret', 'no one-time secret panel before a key is created' );

/* Site users table (recent 5, ordered by registration date) */
ao_test_contains( $html, '<th>User</th><th>Role</th><th>Registered</th>', 'site users table header' );
ao_test_check( 5 === substr_count( $html, 'anyoauth-dash-cell-user' ), 'site users table shows exactly 5 recent users' );
ao_test_contains( $html, 'Margaret Hamilton', 'newest user is in the table' );
ao_test_contains( $html, 'Dec 22, 2026', 'registration date is formatted' );
ao_test_contains( $html, 'Administrator', 'role name is translated for the table' );
ao_test_not_contains( $html, 'ada@example.test</span></div></td>', 'oldest user is outside the recent-5 table slice' );

/* 3b. One-time API key reveal via transient. */
set_transient( 'anyoauth_starter_new_key_7', array( 'password' => 'abcd efgh ijkl mnop', 'name' => 'Fresh key' ), 300 );
$html = anyoauth_starter_render_dashboard();
ao_test_contains( $html, 'New API key — copy it now', 'one-time reveal panel is rendered' );
ao_test_contains( $html, 'abcd efgh ijkl mnop', 'raw generated password is rendered once' );
ao_test_contains( $html, 'Fresh key', 'reveal panel names the key' );
ao_test_check( false === get_transient( 'anyoauth_starter_new_key_7' ), 'transient is deleted after the reveal is rendered' );

$html = anyoauth_starter_render_dashboard();
ao_test_not_contains( $html, 'abcd efgh ijkl mnop', 'raw password is not rendered a second time' );

/* 3c. Status and error notices from allow-listed query args. */
$_GET = array( 'anyoauth_status' => 'project_created', 'anyoauth_error' => 'key_not_found' );
$html = anyoauth_starter_render_dashboard();
ao_test_contains( $html, 'Project created.', 'status notice is shown' );
ao_test_contains( $html, 'That API key could not be found.', 'error notice is shown' );
ao_test_contains( $html, 'role="alert"', 'error notice uses role=alert' );

$_GET = array( 'anyoauth_status' => 'not_a_real_status', 'anyoauth_error' => '<script>alert(1)</script>' );
$html = anyoauth_starter_render_dashboard();
ao_test_not_contains( $html, 'alert(1)', 'unknown/injected error codes are ignored' );
ao_test_not_contains( $html, '<script', 'no script tag is emitted for injected codes' );

/* 3d. Application Passwords unavailable. */
$_GET = array();
$state['app_passwords_available'] = false;
$html = anyoauth_starter_render_dashboard();
ao_test_contains( $html, 'Application passwords are unavailable on this site.', 'unavailable Application Passwords shows a notice' );
ao_test_not_contains( $html, 'value="anyoauth_key_create"', 'key create form is hidden when Application Passwords are unavailable' );
ao_test_contains( $html, 'CLI script', 'existing keys are still listed when unavailable' );
$state['app_passwords_available'] = true;

/* 3e. Output escaping for hostile stored values. */
$state['app_passwords'][7][] = array(
	'uuid'      => 'ffffffff-eeee-4ddd-8ccc-bbbbbbbbbbbb',
	'name'      => '<img src=x onerror=alert(2)>',
	'created'   => 1798761600,
	'last_used' => null,
);
ao_test_add_project( 204, '<script>alert("x")</script>', 'xss-project', '<em>desc</em>', 7 );
$html = anyoauth_starter_render_dashboard();
ao_test_not_contains( $html, '<script>alert("x")</script>', 'project title is HTML-escaped' );
ao_test_contains( $html, '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', 'escaped project title is present' );
ao_test_not_contains( $html, '<img src=x onerror=alert(2)>', 'API key name is HTML-escaped' );
ao_test_contains( $html, '&lt;img src=x onerror=alert(2)&gt;', 'escaped API key name is present' );
ao_test_contains( $html, 'desc', 'project description is stripped of tags' );
ao_test_not_contains( $html, '<em>desc</em>', 'project description tags are stripped before output' );

/* 4. Provider fallback when the user has no anyoauth_provider meta. */
unset( $state['user_meta'][7]['anyoauth_provider'] );
$html = anyoauth_starter_render_dashboard();
ao_test_contains( $html, '>wordpress</span>', 'missing provider meta falls back to wordpress badge' );

/* 5. Signed-in render when the user row is missing falls back to the login panel. */
$state['user_id'] = 999;
$html = anyoauth_starter_render_dashboard();
ao_test_contains( $html, 'anyoauth-dash-signed-out', 'missing user row falls back to the signed-out panel' );

$_GET = array();

ao_test_finish( 'stubbed dashboard render (signed out, signed in, projects, API keys, users, escaping)' );
