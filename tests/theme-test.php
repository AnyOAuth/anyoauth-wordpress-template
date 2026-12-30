<?php
/**
 * Theme structure, template markup, theme.json and CSS checks.
 */

require_once __DIR__ . '/lib.php';

$theme = 'theme/anyoauth-starter';

/* Required files */

$required = array(
	'style.css',
	'theme.json',
	'functions.php',
	'templates/front-page.html',
	'templates/page-login.html',
	'templates/page-dashboard.html',
	'templates/page.html',
	'templates/index.html',
	'templates/404.html',
	'parts/header.html',
	'parts/footer.html',
	'assets/css/site.css',
	'assets/backgrounds/hero-wave.webp',
	'assets/backgrounds/mid-waves.webp',
	'assets/backgrounds/footer-waves.webp',
);
foreach ( $required as $file ) {
	ao_test_check( is_file( ao_test_file( $theme . '/' . $file ) ), "required theme file exists: {$file}" );
}

/* style.css header */

$style = ao_test_read( $theme . '/style.css' );
foreach ( array(
	'Theme Name: AnyOAuth Starter' => 'Theme Name',
	'Text Domain: anyoauth-starter' => 'Text Domain',
	'Requires at least: 6.4'        => 'Requires at least',
	'Requires PHP: 8.0'             => 'Requires PHP',
	'Version: 0.1.0'                => 'Version',
	'License: MIT'                  => 'License MIT',
) as $needle => $label ) {
	ao_test_contains( $style, $needle, "style.css header has {$label}" );
}

/* theme.json */

$theme_json_raw = ao_test_read( $theme . '/theme.json' );
$theme_json     = json_decode( $theme_json_raw, true );
ao_test_check( JSON_ERROR_NONE === json_last_error(), 'theme.json is valid JSON: ' . json_last_error_msg() );
ao_test_check( is_array( $theme_json ), 'theme.json decodes to an object' );
ao_test_check( isset( $theme_json['version'] ) && 2 === $theme_json['version'], 'theme.json version is 2' );

$palette = $theme_json['settings']['color']['palette'] ?? array();
$colors  = array_map( static fn( $entry ) => strtolower( (string) ( $entry['color'] ?? '' ) ), $palette );
$slugs   = array_map( static fn( $entry ) => (string) ( $entry['slug'] ?? '' ), $palette );

$required_colors = array(
	'#6363f1' => 'primary',
	'#5757df' => 'deep',
	'#f0efff' => 'accent soft',
	'#ffffff' => 'background',
	'#fbfbff' => 'surface',
	'#29363d' => 'foreground',
	'#656b8a' => 'muted',
	'#e8eaed' => 'border',
	'#030527' => 'dark background',
	'#11122b' => 'dark surface',
	'#b6aaff' => 'dark primary',
	'#f3f3ff' => 'dark foreground',
	'#30324f' => 'dark border',
);
foreach ( $required_colors as $hex => $label ) {
	ao_test_check( in_array( $hex, $colors, true ), "theme.json palette has {$label} ({$hex})" );
}
foreach ( array( 'primary', 'deep', 'accent-soft', 'background', 'surface', 'foreground', 'muted', 'border' ) as $slug ) {
	ao_test_check( in_array( $slug, $slugs, true ), "theme.json palette has slug {$slug}" );
}

$families = $theme_json['settings']['typography']['fontFamilies'] ?? array();
$has_system = false;
foreach ( $families as $family ) {
	if ( false !== strpos( (string) ( $family['fontFamily'] ?? '' ), 'system-ui' ) ) {
		$has_system = true;
	}
}
ao_test_check( $has_system, 'theme.json typography uses a system-ui font family' );
ao_test_check( '760px' === ( $theme_json['settings']['layout']['contentSize'] ?? '' ), 'theme.json contentSize is 760px' );
ao_test_check( '1120px' === ( $theme_json['settings']['layout']['wideSize'] ?? '' ), 'theme.json wideSize is 1120px' );
ao_test_check( isset( $theme_json['styles']['elements']['button'] ), 'theme.json styles the button element' );
ao_test_check( isset( $theme_json['styles']['blocks']['core/button'] ), 'theme.json styles core/button' );
ao_test_check( isset( $theme_json['styles']['elements']['link'] ), 'theme.json styles links' );

$custom_templates = array_map( static fn( $t ) => (string) ( $t['name'] ?? '' ), $theme_json['customTemplates'] ?? array() );
ao_test_check( in_array( 'page-login', $custom_templates, true ), 'theme.json registers the page-login custom template' );
ao_test_check( in_array( 'page-dashboard', $custom_templates, true ), 'theme.json registers the page-dashboard custom template' );

$template_parts = array_map( static fn( $p ) => (string) ( $p['name'] ?? '' ), $theme_json['templateParts'] ?? array() );
ao_test_check( in_array( 'header', $template_parts, true ), 'theme.json registers the header template part' );
ao_test_check( in_array( 'footer', $template_parts, true ), 'theme.json registers the footer template part' );

/* functions.php */

$functions = ao_test_read( $theme . '/functions.php' );
ao_test_contains( $functions, "defined( 'ABSPATH' ) || exit;", 'functions.php guards direct access' );
foreach ( array( 'title-tag', 'html5', 'wp-block-styles', 'editor-styles', 'align-wide', 'responsive-embeds' ) as $support ) {
	ao_test_check( (bool) preg_match( "/add_theme_support\\(\\s*'{$support}'/", $functions ), "functions.php adds theme support: {$support}" );
}
ao_test_contains( $functions, "add_editor_style( 'assets/css/site.css' )", 'functions.php adds editor styles for site.css' );
ao_test_contains( $functions, "wp_enqueue_style(\n\t\t'anyoauth-starter',\n\t\tget_theme_file_uri( 'assets/css/site.css' )", 'functions.php enqueues assets/css/site.css' );
ao_test_contains( $functions, "add_filter( 'body_class', 'anyoauth_starter_body_class' )", 'functions.php filters body_class' );
ao_test_contains( $functions, "add_action( 'after_switch_theme', 'anyoauth_starter_create_pages' )", 'functions.php hooks after_switch_theme' );
ao_test_contains( $functions, "'page-login'", 'functions.php assigns page-login template' );
ao_test_contains( $functions, "'page-dashboard'", 'functions.php assigns page-dashboard template' );
ao_test_contains( $functions, "add_filter( 'anyoauth_login_redirect', 'anyoauth_starter_login_redirect', 10, 2 )", 'functions.php filters anyoauth_login_redirect' );

/* Templates and parts */

$templates = array(
	'templates/front-page.html',
	'templates/page-login.html',
	'templates/page-dashboard.html',
	'templates/page.html',
	'templates/index.html',
	'templates/404.html',
);
foreach ( $templates as $template ) {
	$html = ao_test_read( $theme . '/' . $template );
	ao_test_check( '' !== $html, "{$template} is not empty" );

	$problems = ao_test_block_balance( $html );
	ao_test_check( empty( $problems ), "{$template} has balanced block markup" . ( $problems ? ': ' . implode( '; ', $problems ) : '' ) );

	ao_test_contains( $html, '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->', "{$template} includes the header part" );
	ao_test_contains( $html, '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->', "{$template} includes the footer part" );
}

$parts = array( 'parts/header.html', 'parts/footer.html' );
foreach ( $parts as $part ) {
	$html     = ao_test_read( $theme . '/' . $part );
	$problems = ao_test_block_balance( $html );
	ao_test_check( empty( $problems ), "{$part} has balanced block markup" . ( $problems ? ': ' . implode( '; ', $problems ) : '' ) );
}

$front = ao_test_read( $theme . '/templates/front-page.html' );
foreach ( array( 'google', 'github', 'email' ) as $provider ) {
	ao_test_contains( $front, '[anyoauth_login provider="' . $provider . '"', "front-page.html has the {$provider} AnyOAuth sign-in shortcode" );
}
ao_test_contains( $front, 'https://anyoauth.com', 'front-page.html links to https://anyoauth.com' );
ao_test_contains( $front, 'https://anyoauth.com/docs/', 'front-page.html links to https://anyoauth.com/docs/' );
ao_test_contains( $front, 'href="/dashboard/"', 'front-page.html has a CTA to /dashboard/' );
ao_test_contains( $front, 'feature-grid', 'front-page.html has feature cards' );

$login = ao_test_read( $theme . '/templates/page-login.html' );
foreach ( array( 'google', 'github', 'email' ) as $provider ) {
	ao_test_contains( $login, '[anyoauth_login provider="' . $provider . '"', "page-login.html has the {$provider} AnyOAuth shortcode" );
}
ao_test_contains( $login, 'auth-card', 'page-login.html wraps the login card' );
ao_test_contains( $login, 'href="/dashboard/"', 'page-login.html links to the dashboard when signed in' );
ao_test_contains( $login, 'https://anyoauth.com', 'page-login.html links to https://anyoauth.com' );
ao_test_contains( $login, 'https://anyoauth.com/docs/', 'page-login.html links to https://anyoauth.com/docs/' );
ao_test_contains( $login, '/wp-login.php', 'page-login.html links to wp-login.php' );

$dashboard = ao_test_read( $theme . '/templates/page-dashboard.html' );
ao_test_contains( $dashboard, '[anyoauth_dashboard]', 'page-dashboard.html renders [anyoauth_dashboard]' );

$header = ao_test_read( $theme . '/parts/header.html' );
ao_test_contains( $header, 'wp:site-title', 'header part has the site title' );
ao_test_contains( $header, '"label":"Home"', 'header part links Home' );
ao_test_contains( $header, '"label":"Dashboard"', 'header part links Dashboard' );
ao_test_contains( $header, '/dashboard/', 'header part targets /dashboard/' );
ao_test_contains( $header, 'href="https://anyoauth.com"', 'header part links to AnyOAuth' );
ao_test_contains( $header, 'href="https://anyoauth.com/docs/"', 'header part links to AnyOAuth Docs' );

$footer = ao_test_read( $theme . '/parts/footer.html' );
ao_test_contains( $footer, 'Built with', 'footer part says Built with' );
ao_test_contains( $footer, 'https://anyoauth.com', 'footer part links to AnyOAuth' );
ao_test_contains( $footer, 'https://anyoauth.com/docs/', 'footer part links to Docs' );
ao_test_contains( $footer, 'https://github.com/AnyOAuth/anyoauth', 'footer part links to the source' );

/* Site CSS */

$css = ao_test_read( $theme . '/assets/css/site.css' );

foreach ( array( 'hero-wave.webp', 'mid-waves.webp', 'footer-waves.webp' ) as $wave ) {
	ao_test_contains( $css, "../backgrounds/{$wave}", "site.css references {$wave}" );
	$bg_path = ao_test_file( $theme . '/assets/css/../backgrounds/' . $wave );
	ao_test_check( is_file( $bg_path ) && filesize( $bg_path ) > 0, "background asset exists and is non-empty: {$wave}" );
	$bytes = is_file( $bg_path ) ? (string) file_get_contents( $bg_path, false, null, 0, 12 ) : '';
	ao_test_check( 'RIFF' === substr( $bytes, 0, 4 ) && 'WEBP' === substr( $bytes, 8, 4 ), "background asset is a WebP image: {$wave}" );
}

ao_test_contains( $css, '@keyframes anyoauth-flow-top', 'site.css defines the top wave drift animation' );
ao_test_contains( $css, '@keyframes anyoauth-flow-bottom', 'site.css defines the bottom wave drift animation' );
ao_test_contains( $css, 'prefers-reduced-motion: reduce', 'site.css honours prefers-reduced-motion' );
ao_test_contains( $css, 'animation: none;', 'site.css disables the wave animation for reduced motion' );
ao_test_contains( $css, 'body::before', 'site.css draws the hero wave on body::before' );
ao_test_contains( $css, 'body::after', 'site.css draws the mid waves on body::after' );

foreach ( array( '#6363f1', '#5757df', '#f0efff', '#29363d', '#656b8a', '#e8eaed', '#030527', '#11122b', '#b6aaff', '#f3f3ff', '#30324f' ) as $hex ) {
	ao_test_contains( strtolower( $css ), $hex, "site.css uses AnyOAuth palette token {$hex}" );
}
foreach ( array( '.site-header', '.site-footer', '.hero', '.auth-card', '.feature-card', '.anyoauth-login-button', '.anyoauth-login-only', '.anyoauth-signed-in-only', '.wp-site-blocks' ) as $selector ) {
	ao_test_contains( $css, $selector, "site.css styles {$selector}" );
}
ao_test_check( substr_count( $css, '{' ) === substr_count( $css, '}' ), 'site.css has balanced braces' );
ao_test_contains( $css, '@media (max-width: 900px)', 'site.css has responsive breakpoints' );

ao_test_finish( 'theme structure, markup, theme.json and CSS' );
