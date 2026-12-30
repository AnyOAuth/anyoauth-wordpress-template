<?php
/**
 * Stubbed tests for theme/functions.php behaviors: theme supports, assets,
 * page auto-creation (no overwrite), login redirect and shortcode fallbacks.
 */

require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/stubs-wordpress.php';

require_once __DIR__ . '/../theme/anyoauth-starter/functions.php';

$state = &ao_test_state();

/* Hooks registered at load */

ao_test_check( in_array( 'anyoauth_starter_setup', $state['actions']['after_setup_theme'] ?? array(), true ), 'after_setup_theme hook registered' );
ao_test_check( in_array( 'anyoauth_starter_enqueue_assets', $state['actions']['wp_enqueue_scripts'] ?? array(), true ), 'wp_enqueue_scripts hook registered' );
ao_test_check( in_array( 'anyoauth_starter_create_pages', $state['actions']['after_switch_theme'] ?? array(), true ), 'after_switch_theme hook registered' );
ao_test_check( in_array( 'anyoauth_starter_body_class', $state['filters']['body_class'] ?? array(), true ), 'body_class filter registered' );
ao_test_check( in_array( 'anyoauth_starter_login_redirect', $state['filters']['anyoauth_login_redirect'] ?? array(), true ), 'anyoauth_login_redirect filter registered' );
ao_test_check( in_array( 'anyoauth_starter_render_shortcode_block', $state['filters']['render_block'] ?? array(), true ), 'render_block filter registered' );
ao_test_check( in_array( 'anyoauth_starter_register_dashboard_fallback', $state['actions']['init'] ?? array(), true ), 'init fallback hook registered' );

/* Theme supports */

anyoauth_starter_setup();
foreach ( array( 'title-tag', 'html5', 'wp-block-styles', 'editor-styles', 'align-wide', 'responsive-embeds' ) as $feature ) {
	ao_test_check( array_key_exists( $feature, $state['theme_supports'] ), "setup enables theme support: {$feature}" );
}
ao_test_check( is_array( $state['theme_supports']['html5'] ) && in_array( 'style', $state['theme_supports']['html5'], true ), 'html5 support includes style' );
ao_test_check( in_array( 'assets/css/site.css', $state['editor_styles'], true ), 'editor style points at assets/css/site.css' );

/* Assets */

anyoauth_starter_enqueue_assets();
ao_test_check( isset( $state['enqueued_styles']['anyoauth-starter-style'] ), 'style.css enqueued' );
ao_test_check( false !== strpos( $state['enqueued_styles']['anyoauth-starter-style']['src'], 'style.css' ), 'base stylesheet URL is style.css' );
ao_test_check( isset( $state['enqueued_styles']['anyoauth-starter'] ), 'site.css enqueued' );
ao_test_check( false !== strpos( $state['enqueued_styles']['anyoauth-starter']['src'], 'assets/css/site.css' ), 'site.css URL points at assets/css/site.css' );
ao_test_check( in_array( 'anyoauth-starter-style', $state['enqueued_styles']['anyoauth-starter']['deps'], true ), 'site.css depends on style.css handle' );
ao_test_check( is_numeric( $state['enqueued_styles']['anyoauth-starter']['ver'] ), 'site.css version is a cache-busting timestamp' );

/* Body class */

$state['logged_in'] = false;
$classes = anyoauth_starter_body_class( array( 'home' ) );
ao_test_check( in_array( 'home', $classes, true ) && in_array( 'anyoauth-starter', $classes, true ), 'body_class keeps existing classes and adds anyoauth-starter' );
ao_test_check( ! in_array( 'anyoauth-signed-in', $classes, true ), 'body_class omits anyoauth-signed-in when logged out' );

$state['logged_in'] = true;
$classes = anyoauth_starter_body_class( array() );
ao_test_check( in_array( 'anyoauth-signed-in', $classes, true ), 'body_class adds anyoauth-signed-in when logged in' );

/* Page creation on theme switch */

ao_test_reset();
$state = &ao_test_state();

anyoauth_starter_create_pages();
$login_pages     = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish' ), 'name' => 'login', 'numberposts' => -1 ) );
$dashboard_pages = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish' ), 'name' => 'dashboard', 'numberposts' => -1 ) );

ao_test_check( 1 === count( $login_pages ), 'theme switch creates one Login page' );
ao_test_check( 1 === count( $dashboard_pages ), 'theme switch creates one Dashboard page' );
ao_test_check( 'page-login' === get_page_template_slug( $login_pages[0] ?? null ), 'Login page uses the page-login template' );
ao_test_check( 'page-dashboard' === get_page_template_slug( $dashboard_pages[0] ?? null ), 'Dashboard page uses the page-dashboard template' );
ao_test_check( 'publish' === ( $login_pages[0]->post_status ?? '' ) && 'publish' === ( $dashboard_pages[0]->post_status ?? '' ), 'created pages are published' );
ao_test_check( 2 === count( $state['posts'] ), 'exactly two pages exist after theme switch' );

/* Second activation must not duplicate or overwrite. */
$login_id = (int) $login_pages[0]->ID;
$state['posts'][ $login_id ]->post_content = 'My custom login content';
anyoauth_starter_create_pages();
ao_test_check( 2 === count( $state['posts'] ), 'running theme switch again creates no duplicate pages' );
ao_test_check( 'My custom login content' === $state['posts'][ $login_id ]->post_content, 'existing Login page content is not overwritten' );
ao_test_check( 'page-login' === get_page_template_slug( $state['posts'][ $login_id ] ), 'existing Login page template is not overwritten' );

/* An existing page with the login slug but another template is left alone. */
ao_test_reset();
$state = &ao_test_state();
$existing_login = wp_insert_post(
	array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Member access',
		'post_name'    => 'login',
		'post_content' => 'Keep me',
	)
);
anyoauth_starter_create_pages();
ao_test_check( 'Keep me' === get_post( $existing_login )->post_content, 'pre-existing login page content is untouched' );
ao_test_check( '' === get_page_template_slug( get_post( $existing_login ) ), 'pre-existing login page template is untouched' );
ao_test_check( 2 === count( $state['posts'] ), 'dashboard page is still created beside an existing login page' );
$dash = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish' ), 'name' => 'dashboard', 'numberposts' => 1 ) );
ao_test_check( ! empty( $dash ) && 'page-dashboard' === get_page_template_slug( $dash[0] ), 'dashboard page is created with page-dashboard template' );

/* A page already assigned page-dashboard under another slug is not duplicated. */
ao_test_reset();
$state = &ao_test_state();
wp_insert_post(
	array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'My Dashboard',
		'post_name'    => 'my-dashboard',
		'post_content' => '',
		'meta_input'   => array( '_wp_page_template' => 'page-dashboard' ),
	)
);
anyoauth_starter_create_pages();
$by_slug = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish' ), 'name' => 'dashboard', 'numberposts' => -1 ) );
ao_test_check( empty( $by_slug ), 'no duplicate dashboard page is created when a page already uses page-dashboard' );
ao_test_check( 2 === count( $state['posts'] ), 'only the Login page is added in that case' );

/* Login redirect filter */

ao_test_reset();
$state = &ao_test_state();
$user  = new WP_User( array( 'ID' => 5 ) );

ao_test_check( 'https://example.test/' === anyoauth_starter_login_redirect( 'https://example.test/', $user ), 'redirect is unchanged when no dashboard page exists' );
ao_test_check( 'https://example.test/' === anyoauth_starter_login_redirect( 'https://example.test/', null ), 'redirect is unchanged for a non-user' );

$dash_id = wp_insert_post(
	array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'Dashboard',
		'post_name'    => 'dashboard',
		'post_content' => '',
		'meta_input'   => array( '_wp_page_template' => 'page-dashboard' ),
	)
);
ao_test_check( 'https://example.test/dashboard/' === anyoauth_starter_login_redirect( 'https://example.test/', $user ), 'login redirects to the page-dashboard page' );

$state['posts'][ $dash_id ]->meta['_wp_page_template'] = 'page';
ao_test_check( 'https://example.test/' === anyoauth_starter_login_redirect( 'https://example.test/', $user ), 'plain page without dashboard shortcode/block is not used for the redirect' );

$state['posts'][ $dash_id ]->post_content = '[anyoauth_dashboard]';
ao_test_check( 'https://example.test/dashboard/' === anyoauth_starter_login_redirect( 'https://example.test/', $user ), 'page with [anyoauth_dashboard] shortcode is a valid redirect target' );

$state['posts'][ $dash_id ]->post_content = '<!-- wp:anyoauth/dashboard /-->';
ao_test_check( 'https://example.test/dashboard/' === anyoauth_starter_login_redirect( 'https://example.test/', $user ), 'page with anyoauth/dashboard block is a valid redirect target' );

$state['posts'][ $dash_id ]->post_content = '';
$state['posts'][ $dash_id ]->post_status   = 'draft';
ao_test_check( 'https://example.test/' === anyoauth_starter_login_redirect( 'https://example.test/', $user ), 'draft dashboard page is not used for the redirect' );

/* Shortcode block fallback when AnyOAuth Login is missing */

ao_test_reset();
$state = &ao_test_state();
$shortcode_block = array( 'blockName' => 'core/shortcode', 'innerHTML' => '[anyoauth_login provider="google"]' );
$rendered        = anyoauth_starter_render_shortcode_block( '<a>raw</a>', $shortcode_block );
ao_test_contains( $rendered, 'AnyOAuth Login is not active', 'missing AnyOAuth Login shortcode renders a notice instead of raw shortcode text' );
ao_test_not_contains( $rendered, '[anyoauth_login', 'raw shortcode text is not exposed' );

$state['shortcodes']['anyoauth_login'] = static fn() => 'button';
ao_test_check( '<a>raw</a>' === anyoauth_starter_render_shortcode_block( '<a>raw</a>', $shortcode_block ), 'shortcode block passes through when AnyOAuth Login is active' );
ao_test_check( '<p>keep</p>' === anyoauth_starter_render_shortcode_block( '<p>keep</p>', array( 'blockName' => 'core/paragraph', 'innerHTML' => 'keep' ) ), 'non-shortcode blocks pass through untouched' );
ao_test_check( '<p>keep</p>' === anyoauth_starter_render_shortcode_block( '<p>keep</p>', array() ), 'malformed block arrays pass through untouched' );

/* Dashboard fallback shortcode when the companion plugin is missing */

ao_test_reset();
$state = &ao_test_state();
anyoauth_starter_register_dashboard_fallback();
ao_test_check( shortcode_exists( 'anyoauth_dashboard' ), 'theme registers a dashboard placeholder when the plugin is missing' );
$fallback = do_shortcode( '[anyoauth_dashboard]' );
ao_test_contains( $fallback, 'AnyOAuth Starter Dashboard is not active.', 'fallback explains that the plugin is missing' );
ao_test_contains( $fallback, 'https://anyoauth.com/docs/', 'fallback links to AnyOAuth docs' );
ao_test_contains( $fallback, 'Open Plugins', 'fallback offers admins a Plugins link' );

$state['activate_plugins'] = false;
$fallback = do_shortcode( '[anyoauth_dashboard]' );
ao_test_not_contains( $fallback, 'Open Plugins', 'non-admins do not see the Plugins link' );

ao_test_reset();
$state = &ao_test_state();
$state['shortcodes']['anyoauth_dashboard'] = static fn() => '<div>plugin dashboard</div>';
anyoauth_starter_register_dashboard_fallback();
ao_test_check( '<div>plugin dashboard</div>' === do_shortcode( '[anyoauth_dashboard]' ), 'theme never overrides the plugin shortcode when it is registered' );

ao_test_finish( 'stubbed theme functions (supports, assets, pages, redirect, fallbacks)' );
