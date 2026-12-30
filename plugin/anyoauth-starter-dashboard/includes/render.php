<?php
/**
 * Shortcode and block rendering for the dashboard.
 *
 * @package AnyOAuth_Starter_Dashboard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode [anyoauth_dashboard] and block anyoauth/dashboard callback.
 *
 * @param array|string $atts Shortcode attributes or block attributes (unused).
 * @return string
 */
function anyoauth_starter_render_dashboard( $atts = array() ): string {
	$user_id = get_current_user_id();
	if ( $user_id <= 0 ) {
		return anyoauth_starter_render_login_panel();
	}
	return anyoauth_starter_render_signed_in_dashboard( $user_id );
}

/**
 * Localized success messages.
 *
 * @return array<string,string>
 */
function anyoauth_starter_status_messages(): array {
	return array(
		'project_created' => __( 'Project created.', 'anyoauth-starter-dashboard' ),
		'project_deleted' => __( 'Project deleted.', 'anyoauth-starter-dashboard' ),
		'key_created'     => __( 'API key created. Copy the password below — it is shown only once.', 'anyoauth-starter-dashboard' ),
		'key_deleted'     => __( 'API key revoked.', 'anyoauth-starter-dashboard' ),
	);
}

/**
 * Localized error messages keyed by the allow-listed error code.
 *
 * @return array<string,string>
 */
function anyoauth_starter_error_messages(): array {
	return array(
		'login_required'                 => __( 'Sign in to manage projects and API keys.', 'anyoauth-starter-dashboard' ),
		'not_allowed'                    => __( 'Your account is not allowed to do that.', 'anyoauth-starter-dashboard' ),
		'invalid_nonce'                  => __( 'Your session expired. Please try again.', 'anyoauth-starter-dashboard' ),
		'project_title_required'         => __( 'A project name is required.', 'anyoauth-starter-dashboard' ),
		'project_title_too_long'         => __( 'Project names must be 80 characters or fewer.', 'anyoauth-starter-dashboard' ),
		'project_description_too_long'   => __( 'Descriptions must be 500 characters or fewer.', 'anyoauth-starter-dashboard' ),
		'project_slug_invalid'           => __( 'Slugs must be 1-48 lowercase letters, numbers or hyphens and cannot start or end with a hyphen.', 'anyoauth-starter-dashboard' ),
		'project_create_failed'          => __( 'The project could not be created. Please try again.', 'anyoauth-starter-dashboard' ),
		'project_not_found'              => __( 'That project could not be found.', 'anyoauth-starter-dashboard' ),
		'project_delete_failed'          => __( 'The project could not be deleted. Please try again.', 'anyoauth-starter-dashboard' ),
		'key_name_required'              => __( 'A name for the API key is required.', 'anyoauth-starter-dashboard' ),
		'key_name_too_long'              => __( 'Key names must be 60 characters or fewer.', 'anyoauth-starter-dashboard' ),
		'key_create_failed'              => __( 'The API key could not be created. Please try again.', 'anyoauth-starter-dashboard' ),
		'key_not_found'                  => __( 'That API key could not be found.', 'anyoauth-starter-dashboard' ),
		'key_delete_failed'              => __( 'The API key could not be revoked. Please try again.', 'anyoauth-starter-dashboard' ),
		'app_passwords_unavailable'      => __( 'Application passwords are not available on this site. They require HTTPS or a local environment.', 'anyoauth-starter-dashboard' ),
	);
}

/**
 * Status and error notices read from allow-listed query arguments.
 *
 * @return string
 */
function anyoauth_starter_render_notices(): string {
	$html = '';

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of allow-listed codes.
	$status = isset( $_GET['anyoauth_status'] ) ? sanitize_key( wp_unslash( $_GET['anyoauth_status'] ) ) : '';
	if ( '' !== $status ) {
		$messages = anyoauth_starter_status_messages();
		if ( isset( $messages[ $status ] ) ) {
			$html .= '<div class="anyoauth-dash-notice anyoauth-dash-notice-success" role="status">' . esc_html( $messages[ $status ] ) . '</div>';
		}
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of allow-listed codes.
	$error = isset( $_GET['anyoauth_error'] ) ? sanitize_key( wp_unslash( $_GET['anyoauth_error'] ) ) : '';
	if ( '' !== $error ) {
		$messages = anyoauth_starter_error_messages();
		if ( isset( $messages[ $error ] ) ) {
			$html .= '<div class="anyoauth-dash-notice anyoauth-dash-notice-error" role="alert">' . esc_html( $messages[ $error ] ) . '</div>';
		}
	}

	return $html;
}

/**
 * Open a POST form that targets admin-post.php with an action and nonce.
 *
 * @param string $action       admin_post action.
 * @param string $nonce_action Nonce action.
 * @param string $nonce_field  Nonce field name.
 * @param string $class        Optional form class.
 * @param bool   $confirm      Whether to ask for confirmation before submitting.
 * @return string
 */
function anyoauth_starter_form_open( string $action, string $nonce_action, string $nonce_field, string $class = '', bool $confirm = false ): string {
	$html = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"';
	if ( '' !== $class ) {
		$html .= ' class="' . esc_attr( $class ) . '"';
	}
	if ( $confirm ) {
		$message = 'anyoauth_project_delete' === $action
			? 'Delete this project? This cannot be undone.'
			: 'Revoke this API key? Applications using it will stop working.';
		$html   .= ' onsubmit="' . esc_attr( 'return window.confirm(\'' . $message . '\');' ) . '"';
	}
	$html .= '>';
	$html .= '<input type="hidden" name="action" value="' . esc_attr( $action ) . '" />';
	$html .= wp_nonce_field( $nonce_action, $nonce_field, true, false );

	return $html;
}

/**
 * One-time reveal of a freshly created application password.
 *
 * The transient is deleted as soon as it is read so the password is only ever
 * rendered in the redirect that follows key creation.
 *
 * @param int $user_id User ID.
 * @return string
 */
function anyoauth_starter_render_new_key_reveal( int $user_id ): string {
	$transient = anyoauth_starter_new_key_transient( $user_id );
	$new_key   = get_transient( $transient );
	if ( ! is_array( $new_key ) || empty( $new_key['password'] ) ) {
		return '';
	}
	delete_transient( $transient );

	$password = (string) $new_key['password'];
	$name     = isset( $new_key['name'] ) ? (string) $new_key['name'] : '';

	$html  = '<div class="anyoauth-dash-secret" role="status">';
	$html .= '<strong>' . esc_html__( 'New API key — copy it now', 'anyoauth-starter-dashboard' ) . '</strong>';
	if ( '' !== $name ) {
		$html .= '<span class="anyoauth-dash-secret-name">' . esc_html( $name ) . '</span>';
	}
	$html .= '<code>' . esc_html( $password ) . '</code>';
	$html .= '<span class="anyoauth-dash-muted anyoauth-dash-small">' . esc_html__( 'This password is shown once. WordPress stores only a hash of it, so paste it somewhere safe now.', 'anyoauth-starter-dashboard' ) . '</span>';
	$html .= '</div>';

	return $html;
}

/**
 * Two-letter initials used when no avatar image is available.
 *
 * @param string $name Display name.
 * @return string
 */
function anyoauth_starter_initials( string $name ): string {
	$name = trim( $name );
	if ( '' === $name ) {
		return 'U';
	}
	$parts  = preg_split( '/\s+/u', $name );
	$parts  = is_array( $parts ) ? $parts : array( $name );
	$pick   = static function ( string $value ): string {
		return function_exists( 'mb_substr' ) ? (string) mb_substr( $value, 0, 1, 'UTF-8' ) : substr( $value, 0, 1 );
	};
	$result = $pick( (string) $parts[0] );
	if ( count( $parts ) > 1 ) {
		$result .= $pick( (string) $parts[ count( $parts ) - 1 ] );
	}
	return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $result, 'UTF-8' ) : strtoupper( $result );
}

/**
 * Signed-out login panel.
 *
 * Uses the AnyOAuth Login plugin's [anyoauth_login] shortcode for the provider
 * buttons and falls back to a notice with wp-login.php and documentation links.
 *
 * @return string
 */
function anyoauth_starter_render_login_panel(): string {
	$buttons           = '';
	$shortcode_notices = '';
	$seen_notices      = array();

	if ( shortcode_exists( 'anyoauth_login' ) ) {
		foreach ( anyoauth_starter_login_providers() as $provider ) {
			$label  = anyoauth_starter_provider_label( $provider );
			$markup = trim( (string) do_shortcode( sprintf( '[anyoauth_login provider="%s" label="%s"]', $provider, $label ) ) );
			if ( '' === $markup ) {
				continue;
			}
			if ( str_contains( $markup, 'anyoauth-login-button' ) ) {
				$buttons .= '<div class="anyoauth-dash-provider">' . wp_kses_post( $markup ) . '</div>';
				continue;
			}
			if ( ! isset( $seen_notices[ $markup ] ) ) {
				$seen_notices[ $markup ] = true;
				$shortcode_notices      .= '<div class="anyoauth-dash-notice anyoauth-dash-notice-warning" role="status">' . wp_kses_post( $markup ) . '</div>';
			}
		}
	}

	$html  = '<div class="anyoauth-dash anyoauth-dash-signed-out">';
	$html .= '<div class="anyoauth-dash-auth">';
	$html .= '<p class="anyoauth-dash-eyebrow">' . esc_html__( 'Dashboard', 'anyoauth-starter-dashboard' ) . '</p>';
	$html .= '<h2 class="anyoauth-dash-title">' . esc_html__( 'Sign in to open your dashboard', 'anyoauth-starter-dashboard' ) . '</h2>';
	$html .= '<p class="anyoauth-dash-muted">' . esc_html__( 'Use AnyOAuth to continue with Google, GitHub or a one-time email code. Your projects and API keys live on this WordPress site.', 'anyoauth-starter-dashboard' ) . '</p>';

	if ( '' !== $buttons ) {
		$html .= '<div class="anyoauth-dash-providers">' . $buttons . '</div>';
	} else {
		$html .= '<div class="anyoauth-dash-notice anyoauth-dash-notice-warning">';
		$html .= '<strong>' . esc_html__( 'AnyOAuth sign-in is not available yet.', 'anyoauth-starter-dashboard' ) . '</strong>';
		$html .= '<p>' . esc_html__( 'Activate the AnyOAuth Login plugin and add your client ID and secret under Settings → AnyOAuth Login, or sign in with your WordPress account.', 'anyoauth-starter-dashboard' ) . '</p>';
		$html .= '</div>';
	}

	$html .= $shortcode_notices;

	$html .= '<p class="anyoauth-dash-note">';
	$html .= sprintf(
		/* translators: %s: WordPress login URL. */
		wp_kses_post( __( 'Prefer a password? <a href="%s">Sign in on the standard WordPress screen</a>.', 'anyoauth-starter-dashboard' ) ),
		esc_url( wp_login_url() )
	);
	$html .= '</p>';

	$html .= '<div class="anyoauth-dash-links">';
	$html .= '<a class="anyoauth-dash-btn anyoauth-dash-btn-primary" href="' . esc_url( 'https://anyoauth.com/docs/' ) . '" target="_blank" rel="noreferrer">' . esc_html__( 'AnyOAuth Docs', 'anyoauth-starter-dashboard' ) . '</a>';
	$html .= '<a class="anyoauth-dash-btn" href="' . esc_url( 'https://anyoauth.com' ) . '" target="_blank" rel="noreferrer">' . esc_html__( 'anyoauth.com', 'anyoauth-starter-dashboard' ) . '</a>';
	$html .= '</div>';

	$html .= '</div></div>';

	return $html;
}

/**
 * Signed-in dashboard: profile, stats, projects, API keys and recent users.
 *
 * @param int $user_id Signed-in user ID.
 * @return string
 */
function anyoauth_starter_render_signed_in_dashboard( int $user_id ): string {
	$user = get_userdata( $user_id );
	if ( ! $user instanceof WP_User ) {
		return anyoauth_starter_render_login_panel();
	}

	$date_format = (string) get_option( 'date_format' );

	$display_name = (string) $user->display_name;
	$email        = (string) $user->user_email;

	$provider       = sanitize_key( (string) get_user_meta( $user_id, 'anyoauth_provider', true ) );
	$provider_label = '' !== $provider ? $provider : 'wordpress';

	$roles      = isset( $user->roles ) && is_array( $user->roles ) ? array_values( $user->roles ) : array();
	$role_key   = isset( $roles[0] ) ? (string) $roles[0] : '';
	$role_names = wp_roles()->get_names();
	$role_label = ( '' !== $role_key && isset( $role_names[ $role_key ] ) )
		? translate_user_role( (string) $role_names[ $role_key ] )
		: ( '' !== $role_key ? $role_key : __( 'No role', 'anyoauth-starter-dashboard' ) );

	$avatar = get_avatar( $user_id, 56, '', $display_name, array( 'class' => 'anyoauth-dash-avatar', 'extra_attr' => 'loading="lazy"' ) );
	if ( '' === trim( (string) $avatar ) ) {
		$avatar = '<span class="anyoauth-dash-avatar anyoauth-dash-avatar-fallback" aria-hidden="true">' . esc_html( anyoauth_starter_initials( $display_name ) ) . '</span>';
	} else {
		$avatar = wp_kses_post( (string) $avatar );
	}

	/* Projects: private anyoauth_project posts owned by the current user. */
	$project_posts = get_posts(
		array(
			'post_type'              => 'anyoauth_project',
			'post_status'            => 'private',
			'author'                 => $user_id,
			'numberposts'            => -1,
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	$project_posts = is_array( $project_posts ) ? $project_posts : array();
	$project_posts = array_values(
		array_filter(
			$project_posts,
			static function ( $post ) use ( $user_id ): bool {
				return $post instanceof WP_Post
					&& anyoauth_starter_is_project_post_type( (string) $post->post_type )
					&& anyoauth_starter_user_owns_project( (int) $post->post_author, $user_id );
			}
		)
	);
	$project_count = count( $project_posts );
	$projects      = array_slice( $project_posts, 0, 50 );

	/* API keys: WordPress Application Passwords belonging to the current user. */
	$keys_api_loaded = class_exists( 'WP_Application_Passwords' );
	$keys_available  = $keys_api_loaded
		&& function_exists( 'wp_is_application_passwords_available' )
		&& wp_is_application_passwords_available()
		&& ( ! function_exists( 'wp_is_application_passwords_available_for_user' ) || wp_is_application_passwords_available_for_user( $user ) );

	$keys = array();
	if ( $keys_api_loaded ) {
		$keys = WP_Application_Passwords::get_user_application_passwords( $user_id );
		$keys = is_array( $keys ) ? array_values(
			array_filter(
				$keys,
				static function ( $key ): bool {
					return is_array( $key ) && ! empty( $key['uuid'] );
				}
			)
		) : array();
	}
	$key_count = count( $keys );

	/* Site stats and recent users. */
	$site_counts = function_exists( 'count_users' ) ? count_users() : array();
	$site_users  = isset( $site_counts['total_users'] ) ? (int) $site_counts['total_users'] : 0;
	$recent      = get_users(
		array(
			'number'  => 5,
			'orderby' => 'registered',
			'order'   => 'DESC',
			'fields'  => 'all',
		)
	);
	$recent      = is_array( $recent ) ? $recent : array();

	$html  = '<div class="anyoauth-dash anyoauth-dash-signed-in">';
	$html .= anyoauth_starter_render_notices();
	$html .= anyoauth_starter_render_new_key_reveal( $user_id );

	/* Header */
	$html .= '<header class="anyoauth-dash-header">';
	$html .= '<div>';
	$html .= '<p class="anyoauth-dash-eyebrow">' . esc_html__( 'Dashboard', 'anyoauth-starter-dashboard' ) . '</p>';
	$html .= '<h2 class="anyoauth-dash-title">' . esc_html( sprintf( /* translators: %s: display name. */ __( 'Welcome back, %s', 'anyoauth-starter-dashboard' ), $display_name ) ) . '</h2>';
	$html .= '<p class="anyoauth-dash-muted">' . esc_html__( 'A quick look at your projects, API keys and site members.', 'anyoauth-starter-dashboard' ) . '</p>';
	$html .= '</div>';
	$html .= '<a class="anyoauth-dash-btn anyoauth-dash-btn-ghost" href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">' . esc_html__( 'Sign out', 'anyoauth-starter-dashboard' ) . '</a>';
	$html .= '</header>';

	/* Stats */
	$html .= '<section class="anyoauth-dash-stats" aria-label="' . esc_attr__( 'Workspace stats', 'anyoauth-starter-dashboard' ) . '">';
	$html .= '<div class="anyoauth-dash-stat"><span>' . esc_html__( 'Site users', 'anyoauth-starter-dashboard' ) . '</span><strong>' . esc_html( (string) $site_users ) . '</strong></div>';
	$html .= '<div class="anyoauth-dash-stat"><span>' . esc_html__( 'Your projects', 'anyoauth-starter-dashboard' ) . '</span><strong>' . esc_html( (string) $project_count ) . '</strong></div>';
	$html .= '<div class="anyoauth-dash-stat"><span>' . esc_html__( 'Active API keys', 'anyoauth-starter-dashboard' ) . '</span><strong>' . esc_html( (string) $key_count ) . '</strong></div>';
	$html .= '</section>';

	/* Profile */
	$html .= '<section class="anyoauth-dash-panel anyoauth-dash-profile" aria-label="' . esc_attr__( 'Profile', 'anyoauth-starter-dashboard' ) . '">';
	$html .= '<div class="anyoauth-dash-profile-main">' . $avatar . '<div>';
	$html .= '<h3>' . esc_html( $display_name ) . '</h3>';
	$html .= '<p class="anyoauth-dash-muted">' . esc_html( $email ) . '</p>';
	$html .= '</div></div>';
	$html .= '<dl class="anyoauth-dash-details">';
	$html .= '<div><dt>' . esc_html__( 'Linked provider', 'anyoauth-starter-dashboard' ) . '</dt><dd><span class="anyoauth-dash-badge anyoauth-dash-badge-provider">' . esc_html( $provider_label ) . '</span></dd></div>';
	$html .= '<div><dt>' . esc_html__( 'WordPress role', 'anyoauth-starter-dashboard' ) . '</dt><dd>' . esc_html( $role_label ) . '</dd></div>';
	$html .= '<div><dt>' . esc_html__( 'Member since', 'anyoauth-starter-dashboard' ) . '</dt><dd>' . esc_html( mysql2date( $date_format, (string) $user->user_registered ) ) . '</dd></div>';
	$html .= '<div><dt>' . esc_html__( 'Session', 'anyoauth-starter-dashboard' ) . '</dt><dd><a href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">' . esc_html__( 'Sign out of WordPress', 'anyoauth-starter-dashboard' ) . '</a></dd></div>';
	$html .= '</dl>';
	$html .= '</section>';

	$html .= '<div class="anyoauth-dash-grid">';

	/* Projects */
	$html .= '<section class="anyoauth-dash-panel" id="anyoauth-projects">';
	$html .= '<div class="anyoauth-dash-panel-head"><h3>' . esc_html__( 'Projects', 'anyoauth-starter-dashboard' ) . '</h3><span class="anyoauth-dash-badge">' . esc_html( sprintf( /* translators: %d: project count. */ _n( '%d project', '%d projects', $project_count, 'anyoauth-starter-dashboard' ), $project_count ) ) . '</span></div>';

	if ( empty( $projects ) ) {
		$html .= '<div class="anyoauth-dash-empty">' . esc_html__( 'No projects yet. Create your first one below.', 'anyoauth-starter-dashboard' ) . '</div>';
	} else {
		$html .= '<div class="anyoauth-dash-list">';
		foreach ( $projects as $project ) {
			$title       = (string) get_the_title( $project );
			$slug        = (string) $project->post_name;
			$description = trim( wp_strip_all_tags( (string) $project->post_content ) );
			$excerpt     = '' !== $description ? wp_trim_words( $description, 24, '…' ) : '';
			$created     = mysql2date( $date_format, (string) $project->post_date );

			$html .= '<div class="anyoauth-dash-row">';
			$html .= '<div class="anyoauth-dash-row-main">';
			$html .= '<div class="anyoauth-dash-row-title"><strong>' . esc_html( $title ) . '</strong><span class="anyoauth-dash-mono">/' . esc_html( $slug ) . '</span></div>';
			if ( '' !== $excerpt ) {
				$html .= '<p class="anyoauth-dash-row-desc">' . esc_html( $excerpt ) . '</p>';
			}
			$html .= '<span class="anyoauth-dash-muted anyoauth-dash-small">' . esc_html( sprintf( /* translators: %s: date. */ __( 'Created %s', 'anyoauth-starter-dashboard' ), $created ) ) . '</span>';
			$html .= '</div>';
			$html .= anyoauth_starter_form_open( 'anyoauth_project_delete', 'anyoauth_project_delete', 'anyoauth_project_delete_nonce', 'anyoauth-dash-inline', true );
			$html .= '<input type="hidden" name="project_id" value="' . esc_attr( (string) $project->ID ) . '" />';
			$html .= '<button type="submit" class="anyoauth-dash-btn anyoauth-dash-btn-danger">' . esc_html__( 'Delete', 'anyoauth-starter-dashboard' ) . '</button>';
			$html .= '</form>';
			$html .= '</div>';
		}
		$html .= '</div>';
	}

	$html .= anyoauth_starter_form_open( 'anyoauth_project_create', 'anyoauth_project_create', 'anyoauth_project_create_nonce', 'anyoauth-dash-form' );
	$html .= '<div class="anyoauth-dash-fields">';
	$html .= '<label class="anyoauth-dash-field"><span>' . esc_html__( 'Project name', 'anyoauth-starter-dashboard' ) . '</span><input type="text" name="project_title" maxlength="80" required placeholder="' . esc_attr__( 'My first project', 'anyoauth-starter-dashboard' ) . '" /></label>';
	$html .= '<label class="anyoauth-dash-field"><span>' . esc_html__( 'Slug (optional)', 'anyoauth-starter-dashboard' ) . '</span><input type="text" name="project_slug" maxlength="48" pattern="[a-z0-9]([a-z0-9-]{0,46}[a-z0-9])?" placeholder="my-first-project" /></label>';
	$html .= '</div>';
	$html .= '<label class="anyoauth-dash-field"><span>' . esc_html__( 'Description (optional)', 'anyoauth-starter-dashboard' ) . '</span><textarea name="project_description" rows="2" maxlength="500" placeholder="' . esc_attr__( 'What is this project for?', 'anyoauth-starter-dashboard' ) . '"></textarea></label>';
	$html .= '<button type="submit" class="anyoauth-dash-btn anyoauth-dash-btn-primary">' . esc_html__( 'Create project', 'anyoauth-starter-dashboard' ) . '</button>';
	$html .= '</form>';
	$html .= '</section>';

	/* API keys */
	$html .= '<section class="anyoauth-dash-panel" id="anyoauth-api-keys">';
	$html .= '<div class="anyoauth-dash-panel-head"><h3>' . esc_html__( 'API keys', 'anyoauth-starter-dashboard' ) . '</h3><span class="anyoauth-dash-badge">' . esc_html( sprintf( /* translators: %d: key count. */ _n( '%d active', '%d active', $key_count, 'anyoauth-starter-dashboard' ), $key_count ) ) . '</span></div>';
	$html .= '<p class="anyoauth-dash-muted anyoauth-dash-small">' . esc_html__( 'API keys are WordPress Application Passwords. Use them with the WordPress REST API as your user; the password is shown once when created.', 'anyoauth-starter-dashboard' ) . '</p>';

	if ( ! $keys_available ) {
		$html .= '<div class="anyoauth-dash-notice anyoauth-dash-notice-warning">';
		$html .= '<strong>' . esc_html__( 'Application passwords are unavailable on this site.', 'anyoauth-starter-dashboard' ) . '</strong>';
		$html .= '<p>' . esc_html__( 'WordPress only offers Application Passwords over HTTPS, or in a local environment. Serve this site over HTTPS to create API keys here.', 'anyoauth-starter-dashboard' ) . '</p>';
		$html .= '</div>';
	}

	if ( empty( $keys ) ) {
		$html .= '<div class="anyoauth-dash-empty">' . esc_html__( 'No API keys yet.', 'anyoauth-starter-dashboard' ) . '</div>';
	} else {
		$html .= '<div class="anyoauth-dash-list">';
		foreach ( $keys as $key ) {
			$uuid        = (string) $key['uuid'];
			$key_name    = isset( $key['name'] ) && '' !== (string) $key['name'] ? (string) $key['name'] : __( 'API key', 'anyoauth-starter-dashboard' );
			$created     = ! empty( $key['created'] ) ? wp_date( $date_format, (int) $key['created'] ) : '—';
			$last_used   = ! empty( $key['last_used'] ) ? wp_date( $date_format, (int) $key['last_used'] ) : __( 'Never', 'anyoauth-starter-dashboard' );

			$html .= '<div class="anyoauth-dash-key-row">';
			$html .= '<div class="anyoauth-dash-key-meta">';
			$html .= '<strong>' . esc_html( $key_name ) . '</strong>';
			$html .= '<span>' . esc_html( sprintf( /* translators: 1: created date, 2: last used date or "Never". */ __( 'Created %1$s · Last used %2$s', 'anyoauth-starter-dashboard' ), $created, $last_used ) ) . '</span>';
			$html .= '</div>';
			$html .= anyoauth_starter_form_open( 'anyoauth_key_delete', 'anyoauth_key_delete', 'anyoauth_key_delete_nonce', 'anyoauth-dash-inline', true );
			$html .= '<input type="hidden" name="key_uuid" value="' . esc_attr( $uuid ) . '" />';
			$html .= '<button type="submit" class="anyoauth-dash-btn anyoauth-dash-btn-danger">' . esc_html__( 'Revoke', 'anyoauth-starter-dashboard' ) . '</button>';
			$html .= '</form>';
			$html .= '</div>';
		}
		$html .= '</div>';
	}

	if ( $keys_available ) {
		$html .= anyoauth_starter_form_open( 'anyoauth_key_create', 'anyoauth_key_create', 'anyoauth_key_create_nonce', 'anyoauth-dash-inline-form' );
		$html .= '<label class="anyoauth-dash-field anyoauth-dash-grow"><span>' . esc_html__( 'Key name', 'anyoauth-starter-dashboard' ) . '</span><input type="text" name="key_name" maxlength="60" required placeholder="' . esc_attr__( 'e.g. CLI script', 'anyoauth-starter-dashboard' ) . '" /></label>';
		$html .= '<button type="submit" class="anyoauth-dash-btn anyoauth-dash-btn-primary">' . esc_html__( 'Create API key', 'anyoauth-starter-dashboard' ) . '</button>';
		$html .= '</form>';
	}
	$html .= '</section>';

	$html .= '</div>'; /* .anyoauth-dash-grid */

	/* Site users */
	$html .= '<section class="anyoauth-dash-panel">';
	$html .= '<div class="anyoauth-dash-panel-head"><h3>' . esc_html__( 'Site users', 'anyoauth-starter-dashboard' ) . '</h3><span class="anyoauth-dash-muted anyoauth-dash-small">' . esc_html__( 'Recent 5', 'anyoauth-starter-dashboard' ) . '</span></div>';
	if ( empty( $recent ) ) {
		$html .= '<div class="anyoauth-dash-empty">' . esc_html__( 'No users yet.', 'anyoauth-starter-dashboard' ) . '</div>';
	} else {
		$html .= '<div class="anyoauth-dash-table-wrap"><table class="anyoauth-dash-table">';
		$html .= '<thead><tr><th>' . esc_html__( 'User', 'anyoauth-starter-dashboard' ) . '</th><th>' . esc_html__( 'Role', 'anyoauth-starter-dashboard' ) . '</th><th>' . esc_html__( 'Registered', 'anyoauth-starter-dashboard' ) . '</th></tr></thead><tbody>';
		foreach ( $recent as $site_user ) {
			if ( ! $site_user instanceof WP_User ) {
				continue;
			}
			$site_name = '' !== (string) $site_user->display_name ? (string) $site_user->display_name : (string) $site_user->user_login;
			$site_mail = (string) $site_user->user_email;
			$site_rows = isset( $site_user->roles ) && is_array( $site_user->roles ) ? array_values( $site_user->roles ) : array();
			$site_role = isset( $site_rows[0] ) ? (string) $site_rows[0] : '';
			$site_role = ( '' !== $site_role && isset( $role_names[ $site_role ] ) )
				? translate_user_role( (string) $role_names[ $site_role ] )
				: ( '' !== $site_role ? $site_role : __( 'No role', 'anyoauth-starter-dashboard' ) );
			$site_avatar = get_avatar( $site_user->ID, 32, '', $site_name, array( 'class' => 'anyoauth-dash-avatar anyoauth-dash-avatar-sm', 'extra_attr' => 'loading="lazy"' ) );
			if ( '' === trim( (string) $site_avatar ) ) {
				$site_avatar = '<span class="anyoauth-dash-avatar anyoauth-dash-avatar-sm anyoauth-dash-avatar-fallback" aria-hidden="true">' . esc_html( anyoauth_starter_initials( $site_name ) ) . '</span>';
			} else {
				$site_avatar = wp_kses_post( (string) $site_avatar );
			}

			$html .= '<tr>';
			$html .= '<td><div class="anyoauth-dash-cell-user">' . $site_avatar . '<div><strong>' . esc_html( $site_name ) . '</strong><span>' . esc_html( $site_mail ) . '</span></div></div></td>';
			$html .= '<td>' . esc_html( $site_role ) . '</td>';
			$html .= '<td>' . esc_html( mysql2date( $date_format, (string) $site_user->user_registered ) ) . '</td>';
			$html .= '</tr>';
		}
		$html .= '</tbody></table></div>';
	}
	$html .= '</section>';

	$html .= '</div>';

	return $html;
}
