<?php
/**
 * Plugin Name:       AnyOAuth Starter Dashboard
 * Plugin URI:        https://anyoauth.com/docs/integrations/wordpress/
 * Description:       Companion dashboard for the AnyOAuth Starter theme: private per-user projects, WordPress Application Password API keys and recent site users. Sign-in is provided by the AnyOAuth Login plugin.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            AnyOAuth
 * Author URI:        https://anyoauth.com
 * License:           MIT
 * License URI:       https://opensource.org/license/mit
 * Text Domain:       anyoauth-starter-dashboard
 * Domain Path:       /languages
 *
 * @package AnyOAuth_Starter_Dashboard
 */

defined( 'ABSPATH' ) || exit;

define( 'ANYOAUTH_STARTER_DASHBOARD_VERSION', '0.1.0' );
define( 'ANYOAUTH_STARTER_DASHBOARD_FILE', __FILE__ );
define( 'ANYOAUTH_STARTER_DASHBOARD_DIR', plugin_dir_path( __FILE__ ) );
define( 'ANYOAUTH_STARTER_DASHBOARD_URL', plugin_dir_url( __FILE__ ) );

require_once ANYOAUTH_STARTER_DASHBOARD_DIR . 'includes/helpers.php';
require_once ANYOAUTH_STARTER_DASHBOARD_DIR . 'includes/render.php';
require_once ANYOAUTH_STARTER_DASHBOARD_DIR . 'includes/handlers.php';

/**
 * Load translations.
 */
function anyoauth_starter_load_textdomain(): void {
	load_plugin_textdomain(
		'anyoauth-starter-dashboard',
		false,
		dirname( plugin_basename( ANYOAUTH_STARTER_DASHBOARD_FILE ) ) . '/languages'
	);
}
add_action( 'init', 'anyoauth_starter_load_textdomain' );

/**
 * Register the private project post type.
 *
 * Projects are per-user records rendered only inside the dashboard; they have
 * no public archive, no REST endpoint and no admin UI of their own.
 */
function anyoauth_starter_register_post_type(): void {
	register_post_type(
		'anyoauth_project',
		array(
			'labels'              => array(
				'name'          => __( 'Projects', 'anyoauth-starter-dashboard' ),
				'singular_name' => __( 'Project', 'anyoauth-starter-dashboard' ),
				'add_new_item'  => __( 'Add New Project', 'anyoauth-starter-dashboard' ),
				'edit_item'     => __( 'Edit Project', 'anyoauth-starter-dashboard' ),
				'search_items'  => __( 'Search Projects', 'anyoauth-starter-dashboard' ),
				'not_found'     => __( 'No projects found.', 'anyoauth-starter-dashboard' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => false,
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => false,
			'show_in_rest'        => false,
			'has_archive'         => false,
			'hierarchical'        => false,
			'rewrite'             => false,
			'query_var'           => false,
			'can_export'          => true,
			'delete_with_user'    => true,
			'supports'            => array( 'title', 'editor', 'author' ),
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
		)
	);
}
add_action( 'init', 'anyoauth_starter_register_post_type' );

/**
 * Register the server-rendered anyoauth/dashboard block (no build step).
 */
function anyoauth_starter_register_block(): void {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	register_block_type(
		'anyoauth/dashboard',
		array(
			'api_version'     => 3,
			'title'           => __( 'AnyOAuth Dashboard', 'anyoauth-starter-dashboard' ),
			'category'        => 'widgets',
			'render_callback' => 'anyoauth_starter_render_dashboard',
		)
	);
}
add_action( 'init', 'anyoauth_starter_register_block' );

/*
 * Shortcode: [anyoauth_dashboard]
 * Block:     anyoauth/dashboard (renders through the same callback)
 */
add_shortcode( 'anyoauth_dashboard', 'anyoauth_starter_render_dashboard' );

/*
 * Form handlers (admin-post.php). Logged-out requests never reach these hooks;
 * each handler repeats the login, capability, nonce and ownership checks.
 */
add_action( 'admin_post_anyoauth_project_create', 'anyoauth_starter_handle_project_create' );
add_action( 'admin_post_anyoauth_project_delete', 'anyoauth_starter_handle_project_delete' );
add_action( 'admin_post_anyoauth_key_create', 'anyoauth_starter_handle_key_create' );
add_action( 'admin_post_anyoauth_key_delete', 'anyoauth_starter_handle_key_delete' );

/**
 * Enqueue the dashboard stylesheet on the front end.
 */
function anyoauth_starter_dashboard_enqueue_assets(): void {
	wp_enqueue_style(
		'anyoauth-starter-dashboard',
		ANYOAUTH_STARTER_DASHBOARD_URL . 'assets/css/dashboard.css',
		array(),
		ANYOAUTH_STARTER_DASHBOARD_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'anyoauth_starter_dashboard_enqueue_assets' );

/**
 * Admin notice when the AnyOAuth Login plugin is not active.
 */
function anyoauth_starter_missing_login_notice(): void {
	if ( shortcode_exists( 'anyoauth_login' ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	$install_url = admin_url( 'plugin-install.php?s=anyoauth&tab=search&type=term' );
	$docs_url    = 'https://anyoauth.com/docs/';

	printf(
		'<div class="notice notice-warning"><p><strong>%s</strong> %s</p></div>',
		esc_html__( 'AnyOAuth Starter Dashboard:', 'anyoauth-starter-dashboard' ),
		wp_kses_post(
			sprintf(
				/* translators: 1: plugin install URL, 2: AnyOAuth docs URL. */
				__( 'sign-in needs the <strong>AnyOAuth Login</strong> plugin (shortcode <code>[anyoauth_login]</code>). <a href="%1$s">Install AnyOAuth Login</a> or read the <a href="%2$s" target="_blank" rel="noreferrer">AnyOAuth docs</a>.', 'anyoauth-starter-dashboard' ),
				esc_url( $install_url ),
				esc_url( $docs_url )
			)
		)
	);
}
add_action( 'admin_notices', 'anyoauth_starter_missing_login_notice' );
