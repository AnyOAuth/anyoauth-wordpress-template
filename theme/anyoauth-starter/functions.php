<?php
/**
 * AnyOAuth Starter block theme functions.
 *
 * @package AnyOAuth_Starter
 */

defined( 'ABSPATH' ) || exit;

define( 'ANYOAUTH_STARTER_THEME_VERSION', '0.1.0' );

/**
 * Theme supports.
 */
function anyoauth_starter_setup(): void {
	load_theme_textdomain( 'anyoauth-starter', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/site.css' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 64,
			'width'       => 64,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
}
add_action( 'after_setup_theme', 'anyoauth_starter_setup' );

/**
 * Enqueue the theme stylesheet and the AnyOAuth site styles.
 */
function anyoauth_starter_enqueue_assets(): void {
	$version = (string) wp_get_theme()->get( 'Version' );
	if ( '' === $version ) {
		$version = ANYOAUTH_STARTER_THEME_VERSION;
	}

	wp_enqueue_style( 'anyoauth-starter-style', get_stylesheet_uri(), array(), $version );

	$site_css     = get_theme_file_path( 'assets/css/site.css' );
	$site_version = file_exists( $site_css ) ? (string) filemtime( $site_css ) : $version;
	wp_enqueue_style(
		'anyoauth-starter',
		get_theme_file_uri( 'assets/css/site.css' ),
		array( 'anyoauth-starter-style' ),
		$site_version
	);
}
add_action( 'wp_enqueue_scripts', 'anyoauth_starter_enqueue_assets' );

/**
 * Flag the theme on the body element.
 *
 * WordPress already adds `logged-in`; the login template uses it to swap the
 * provider buttons for a dashboard link.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function anyoauth_starter_body_class( $classes ) {
	$classes   = is_array( $classes ) ? $classes : array();
	$classes[] = 'anyoauth-starter';
	if ( is_user_logged_in() ) {
		$classes[] = 'anyoauth-signed-in';
	}
	return $classes;
}
add_filter( 'body_class', 'anyoauth_starter_body_class' );

/**
 * Find a page that already serves a starter screen.
 *
 * Matches by slug first (the URL the templates link to), then by the page
 * template so a renamed page is not duplicated. Existing pages are never
 * modified.
 *
 * @param string $slug     Page slug.
 * @param string $template Block template slug, e.g. page-login.
 * @return int Page ID, or 0 when missing.
 */
function anyoauth_starter_find_page_id( string $slug, string $template ): int {
	$statuses = array( 'publish', 'draft', 'pending', 'private', 'future' );
	$base     = array(
		'post_type'              => 'page',
		'post_status'            => $statuses,
		'numberposts'            => 1,
		'fields'                 => 'ids',
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => false,
	);

	$by_slug = get_posts( array_merge( $base, array( 'name' => $slug ) ) );
	if ( ! empty( $by_slug ) ) {
		return (int) $by_slug[0];
	}

	$by_template = get_posts(
		array_merge(
			$base,
			array(
				'meta_key'   => '_wp_page_template',
				'meta_value' => $template,
			)
		)
	);
	if ( ! empty( $by_template ) ) {
		return (int) $by_template[0];
	}

	return 0;
}

/**
 * Create a page assigned to a starter template when it is missing.
 *
 * @param string $slug     Page slug.
 * @param string $title    Page title.
 * @param string $template Block template slug, e.g. page-login.
 * @return int Page ID, or 0 on failure.
 */
function anyoauth_starter_ensure_page( string $slug, string $title, string $template ): int {
	$existing = anyoauth_starter_find_page_id( $slug, $template );
	if ( $existing > 0 ) {
		return $existing;
	}

	$page_id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => '',
			'meta_input'   => array(
				'_wp_page_template' => $template,
			),
		),
		true
	);
	if ( is_wp_error( $page_id ) ) {
		return 0;
	}

	return (int) $page_id;
}

/**
 * Create the Login and Dashboard pages once when the theme is activated.
 *
 * Existing pages with the same slug or template are left untouched.
 */
function anyoauth_starter_create_pages(): void {
	anyoauth_starter_ensure_page( 'login', __( 'Login', 'anyoauth-starter' ), 'page-login' );
	anyoauth_starter_ensure_page( 'dashboard', __( 'Dashboard', 'anyoauth-starter' ), 'page-dashboard' );
}
add_action( 'after_switch_theme', 'anyoauth_starter_create_pages' );

/**
 * URL of the published dashboard page when it really renders the dashboard.
 *
 * @return string Empty string when there is no usable dashboard page.
 */
function anyoauth_starter_dashboard_url(): string {
	$page = get_page_by_path( 'dashboard' );
	if ( ! $page instanceof WP_Post || 'publish' !== $page->post_status ) {
		return '';
	}

	$template      = (string) get_page_template_slug( $page );
	$has_shortcode = has_shortcode( (string) $page->post_content, 'anyoauth_dashboard' );
	$has_block     = function_exists( 'has_block' ) && has_block( 'anyoauth/dashboard', $page );

	if ( 'page-dashboard' !== $template && 'templates/page-dashboard.html' !== $template && ! $has_shortcode && ! $has_block ) {
		return '';
	}

	return (string) get_permalink( $page );
}

/**
 * Send signed-in users to the dashboard after an AnyOAuth login.
 *
 * Fires from the AnyOAuth Login plugin once the auth cookie is set.
 *
 * @param string        $redirect Default redirect URL.
 * @param WP_User|mixed $user     Signed-in user.
 * @return string
 */
function anyoauth_starter_login_redirect( $redirect, $user = null ) {
	if ( ! $user instanceof WP_User ) {
		return $redirect;
	}

	$dashboard = anyoauth_starter_dashboard_url();
	return '' !== $dashboard ? $dashboard : $redirect;
}
add_filter( 'anyoauth_login_redirect', 'anyoauth_starter_login_redirect', 10, 2 );

/**
 * Friendly placeholder when the AnyOAuth Login plugin is not active.
 *
 * @param string $block_content Rendered block HTML.
 * @param array  $block         Parsed block.
 * @return string
 */
function anyoauth_starter_render_shortcode_block( $block_content, $block ) {
	if ( ! is_array( $block ) || empty( $block['blockName'] ) || 'core/shortcode' !== $block['blockName'] ) {
		return $block_content;
	}

	$raw = isset( $block['innerHTML'] ) ? (string) $block['innerHTML'] : '';
	if ( false === strpos( $raw, '[anyoauth_login' ) || shortcode_exists( 'anyoauth_login' ) ) {
		return $block_content;
	}

	return '<p class="anyoauth-missing-shortcode">' . esc_html__( 'AnyOAuth Login is not active. Activate the AnyOAuth Login plugin to show sign-in buttons.', 'anyoauth-starter' ) . '</p>';
}
add_filter( 'render_block', 'anyoauth_starter_render_shortcode_block', 10, 2 );

/**
 * Placeholder for [anyoauth_dashboard] when the companion plugin is inactive.
 */
function anyoauth_starter_render_dashboard_fallback(): string {
	$html  = '<div class="panel empty-state anyoauth-missing-plugin">';
	$html .= '<strong>' . esc_html__( 'AnyOAuth Starter Dashboard is not active.', 'anyoauth-starter' ) . '</strong>';
	$html .= '<p>' . esc_html__( 'Activate the companion plugin to load the dashboard with projects and API keys.', 'anyoauth-starter' ) . '</p>';
	if ( current_user_can( 'activate_plugins' ) ) {
		$html .= '<p><a class="btn btn-primary btn-small" href="' . esc_url( admin_url( 'plugins.php' ) ) . '">' . esc_html__( 'Open Plugins', 'anyoauth-starter' ) . '</a></p>';
	}
	$html .= '<p class="hero-note"><a href="https://anyoauth.com/docs/" target="_blank" rel="noreferrer">' . esc_html__( 'AnyOAuth Docs', 'anyoauth-starter' ) . '</a></p>';
	$html .= '</div>';

	return $html;
}

/**
 * Register the dashboard placeholder only when the plugin did not.
 */
function anyoauth_starter_register_dashboard_fallback(): void {
	if ( shortcode_exists( 'anyoauth_dashboard' ) ) {
		return;
	}
	add_shortcode( 'anyoauth_dashboard', 'anyoauth_starter_render_dashboard_fallback' );
}
add_action( 'init', 'anyoauth_starter_register_dashboard_fallback', 99 );
