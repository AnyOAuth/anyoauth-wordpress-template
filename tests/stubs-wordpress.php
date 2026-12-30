<?php
/**
 * Minimal WordPress stubs for dependency-free tests.
 *
 * Only the functions and classes touched by the AnyOAuth Starter theme
 * functions and the dashboard renderer are provided. State lives in
 * $GLOBALS['ao_test_state'] and can be reset with ao_test_reset().
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}
if ( ! defined( 'OBJECT' ) ) {
	define( 'OBJECT', 'OBJECT' );
}

$GLOBALS['ao_test_state'] = array();

function &ao_test_state(): array {
	if ( empty( $GLOBALS['ao_test_state'] ) ) {
		ao_test_reset();
	}
	return $GLOBALS['ao_test_state'];
}

function ao_test_reset(): void {
	$GLOBALS['ao_test_state'] = array(
		'logged_in'                => false,
		'user_id'                  => 0,
		'users'                    => array(),
		'posts'                    => array(),
		'next_post_id'             => 100,
		'transients'               => array(),
		'shortcodes'               => array(),
		'app_passwords'            => array(),
		'app_passwords_available'  => true,
		'actions'                  => array(),
		'filters'                  => array(),
		'theme_supports'           => array(),
		'editor_styles'            => array(),
		'enqueued_styles'          => array(),
		'activate_plugins'         => true,
		'can_read'                 => true,
	);
}

if ( ! class_exists( 'WP_User' ) ) {
	class WP_User {
		public int $ID = 0;
		public string $display_name = '';
		public string $user_email = '';
		public string $user_login = '';
		public string $user_registered = '2026-01-01 00:00:00';
		/** @var string[] */
		public array $roles = array();

		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				if ( property_exists( $this, $key ) ) {
					$this->$key = $value;
				}
			}
		}
	}
}

if ( ! class_exists( 'WP_Post' ) ) {
	class WP_Post {
		public int $ID = 0;
		public string $post_type = 'post';
		public string $post_status = 'publish';
		public int $post_author = 0;
		public string $post_title = '';
		public string $post_name = '';
		public string $post_content = '';
		public string $post_date = '2026-01-01 00:00:00';
		/** @var array<string,mixed> */
		public array $meta = array();

		public function __construct( array $data = array() ) {
			foreach ( $data as $key => $value ) {
				if ( property_exists( $this, $key ) ) {
					$this->$key = $value;
				}
			}
		}
	}
}

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private string $code;
		private string $message;

		public function __construct( string $code = '', string $message = '' ) {
			$this->code    = $code;
			$this->message = $message;
		}

		public function get_error_code(): string {
			return $this->code;
		}

		public function get_error_message(): string {
			return $this->message;
		}
	}
}

if ( ! class_exists( 'WP_Application_Passwords' ) ) {
	class WP_Application_Passwords {
		public static function get_user_application_passwords( $user_id ) {
			$state = &ao_test_state();
			return $state['app_passwords'][ (int) $user_id ] ?? array();
		}

		public static function create_new_application_password( $user_id, $args = array() ) {
			$state = &ao_test_state();
			$name  = isset( $args['name'] ) ? (string) $args['name'] : '';
			if ( '' === trim( $name ) ) {
				return new WP_Error( 'application_password_empty_name', 'Name is required.' );
			}
			$uuid = '11111111-2222-4333-8444-' . str_pad( (string) count( $state['app_passwords'][ (int) $user_id ] ?? array() ), 12, '0', STR_PAD_LEFT );
			$item = array(
				'uuid'      => $uuid,
				'name'      => $name,
				'created'   => 1798761600,
				'last_used' => null,
				'last_ip'   => null,
			);
			$state['app_passwords'][ (int) $user_id ][] = $item;
			return array( 'abcd efgh ijkl mnop', $item );
		}

		public static function delete_application_password( $user_id, $uuid ) {
			$state = &ao_test_state();
			foreach ( $state['app_passwords'][ (int) $user_id ] ?? array() as $index => $item ) {
				if ( isset( $item['uuid'] ) && $item['uuid'] === $uuid ) {
					unset( $state['app_passwords'][ (int) $user_id ][ $index ] );
					$state['app_passwords'][ (int) $user_id ] = array_values( $state['app_passwords'][ (int) $user_id ] );
					return true;
				}
			}
			return new WP_Error( 'application_password_not_found', 'Not found.' );
		}
	}
}

/* Escaping / sanitizing */

function esc_html( $text ): string {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( $text ): string {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_url( $url ): string {
	return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' );
}

function wp_kses_post( $text ): string {
	return (string) $text;
}

function wp_unslash( $value ) {
	return stripslashes_deep( $value );
}

function wp_slash( $value ) {
	return addslashes_deep( $value );
}

function stripslashes_deep( $value ) {
	if ( is_array( $value ) ) {
		return array_map( 'stripslashes_deep', $value );
	}
	return is_string( $value ) ? stripslashes( $value ) : $value;
}

function addslashes_deep( $value ) {
	if ( is_array( $value ) ) {
		return array_map( 'addslashes_deep', $value );
	}
	return is_string( $value ) ? addslashes( $value ) : $value;
}

function sanitize_key( $key ): string {
	return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
}

function sanitize_text_field( $str ): string {
	$str = strip_tags( (string) $str );
	$str = preg_replace( '/[\r\n\t ]+/', ' ', $str );
	return trim( (string) $str );
}

function sanitize_textarea_field( $str ): string {
	$str = strip_tags( (string) $str );
	return trim( str_replace( array( "\r\n", "\r" ), "\n", $str ) );
}

function absint( $value ): int {
	return abs( (int) $value );
}

/* Translations */

function __( $text, $domain = 'default' ): string {
	return (string) $text;
}

function esc_html__( $text, $domain = 'default' ): string {
	return esc_html( (string) $text );
}

function esc_attr__( $text, $domain = 'default' ): string {
	return esc_attr( (string) $text );
}

function _n( $single, $plural, $number, $domain = 'default' ): string {
	return 1 === (int) $number ? (string) $single : (string) $plural;
}

/* Hooks */

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
	$state = &ao_test_state();
	$state['actions'][ $hook ][] = $callback;
}

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ): void {
	$state = &ao_test_state();
	$state['filters'][ $hook ][] = $callback;
}

function add_shortcode( $tag, $callback ): void {
	$state = &ao_test_state();
	$state['shortcodes'][ $tag ] = $callback;
}

function shortcode_exists( $tag ): bool {
	$state = &ao_test_state();
	return isset( $state['shortcodes'][ $tag ] );
}

function do_shortcode( $content ): string {
	$state = &ao_test_state();
	return (string) preg_replace_callback(
		'/\[([a-z0-9_]+)([^\]]*)\]/',
		static function ( $matches ) use ( $state ): string {
			$tag = $matches[1];
			if ( empty( $state['shortcodes'][ $tag ] ) || ! is_callable( $state['shortcodes'][ $tag ] ) ) {
				return $matches[0];
			}
			$atts = array();
			if ( preg_match_all( '/([a-z0-9_]+)="([^"]*)"/', $matches[2], $pairs, PREG_SET_ORDER ) ) {
				foreach ( $pairs as $pair ) {
					$atts[ $pair[1] ] = $pair[2];
				}
			}
			return (string) call_user_func( $state['shortcodes'][ $tag ], $atts );
		},
		(string) $content
	);
}

/* Theme setup / assets */

function add_theme_support( $feature, $args = null ): void {
	$state = &ao_test_state();
	$state['theme_supports'][ $feature ] = $args ?? true;
}

function add_editor_style( $stylesheet = '' ): void {
	$state = &ao_test_state();
	$state['editor_styles'][] = $stylesheet;
}

function load_theme_textdomain( $domain, $path = false ): bool {
	return true;
}

function get_template_directory(): string {
	return dirname( __DIR__ ) . '/theme/anyoauth-starter';
}

function wp_get_theme(): object {
	return new class() {
		public function get( $field ) {
			return 'Version' === $field ? '0.1.0' : '';
		}
	};
}

function wp_enqueue_style( $handle, $src = '', $deps = array(), $ver = false, $media = 'all' ): void {
	$state = &ao_test_state();
	$state['enqueued_styles'][ $handle ] = array(
		'src'  => $src,
		'deps' => $deps,
		'ver'  => $ver,
	);
}

function get_stylesheet_uri(): string {
	return 'https://example.test/wp-content/themes/anyoauth-starter/style.css';
}

function get_theme_file_uri( $file = '' ): string {
	return 'https://example.test/wp-content/themes/anyoauth-starter/' . ltrim( (string) $file, '/' );
}

function get_theme_file_path( $file = '' ): string {
	return get_template_directory() . '/' . ltrim( (string) $file, '/' );
}

/* URLs / users */

function home_url( $path = '' ): string {
	return 'https://example.test' . (string) $path;
}

function admin_url( $path = '' ): string {
	return 'https://example.test/wp-admin/' . ltrim( (string) $path, '/' );
}

function wp_login_url( $redirect = '' ): string {
	return 'https://example.test/wp-login.php';
}

function wp_logout_url( $redirect = '' ): string {
	return 'https://example.test/wp-login.php?action=logout&redirect_to=' . rawurlencode( (string) $redirect ) . '&_wpnonce=test';
}

function get_permalink( $post = 0 ): string {
	$post = $post instanceof WP_Post ? $post : get_post( $post );
	return $post instanceof WP_Post ? 'https://example.test/' . $post->post_name . '/' : '';
}

function is_user_logged_in(): bool {
	$state = &ao_test_state();
	return ! empty( $state['logged_in'] );
}

function get_current_user_id(): int {
	$state = &ao_test_state();
	return ! empty( $state['logged_in'] ) ? (int) $state['user_id'] : 0;
}

function current_user_can( $capability ): bool {
	$state = &ao_test_state();
	if ( 'read' === $capability ) {
		return ! empty( $state['can_read'] );
	}
	if ( 'activate_plugins' === $capability ) {
		return ! empty( $state['activate_plugins'] );
	}
	return false;
}

function get_userdata( $user_id ) {
	$state = &ao_test_state();
	return $state['users'][ (int) $user_id ] ?? false;
}

function get_user_meta( $user_id, $key = '', $single = false ) {
	$state = &ao_test_state();
	return $state['user_meta'][ (int) $user_id ][ $key ] ?? '';
}

function get_avatar( $id_or_email, $size = 96, $default = '', $alt = '', $args = array() ): string {
	$class = isset( $args['class'] ) ? (string) $args['class'] : 'avatar';
	return '<img class="avatar ' . esc_attr( $class ) . '" src="https://secure.gravatar.com/avatar/test?s=' . (int) $size . '" alt="" loading="lazy" />';
}

function wp_roles(): object {
	return new class() {
		public function get_names(): array {
			return array(
				'administrator' => 'Administrator',
				'editor'        => 'Editor',
				'subscriber'    => 'Subscriber',
			);
		}
	};
}

function translate_user_role( $name ): string {
	return (string) $name;
}

function count_users(): array {
	$state = &ao_test_state();
	return array( 'total_users' => count( $state['users'] ) );
}

function get_users( $args = array() ): array {
	$state  = &ao_test_state();
	$number = isset( $args['number'] ) ? (int) $args['number'] : 0;
	$users  = array_values( $state['users'] );
	usort(
		$users,
		static function ( $a, $b ) {
			return strcmp( (string) $b->user_registered, (string) $a->user_registered );
		}
	);
	if ( $number > 0 ) {
		$users = array_slice( $users, 0, $number );
	}
	return $users;
}

function get_page_by_path( $path, $output = OBJECT, $post_type = 'page' ) {
	$state = &ao_test_state();
	foreach ( $state['posts'] as $post ) {
		if ( $post->post_type === $post_type && $post->post_name === $path ) {
			return $post;
		}
	}
	return null;
}

/* Posts */

function get_posts( $args = array() ): array {
	$state    = &ao_test_state();
	$args     = array_merge(
		array(
			'post_type'   => 'post',
			'post_status' => 'publish',
			'numberposts' => 5,
			'name'        => '',
			'meta_key'    => '',
			'meta_value'  => '',
			'author'      => 0,
			'fields'      => '',
		),
		is_array( $args ) ? $args : array()
	);
	$statuses = (array) $args['post_status'];
	$matched  = array();
	foreach ( $state['posts'] as $post ) {
		if ( $post->post_type !== $args['post_type'] ) {
			continue;
		}
		if ( ! in_array( $post->post_status, $statuses, true ) ) {
			continue;
		}
		if ( '' !== $args['name'] && $post->post_name !== $args['name'] ) {
			continue;
		}
		if ( '' !== $args['meta_key'] ) {
			if ( ! isset( $post->meta[ $args['meta_key'] ] ) || $post->meta[ $args['meta_key'] ] !== $args['meta_value'] ) {
				continue;
			}
		}
		if ( (int) $args['author'] > 0 && (int) $post->post_author !== (int) $args['author'] ) {
			continue;
		}
		$matched[] = $post;
	}
	if ( (int) $args['numberposts'] > 0 ) {
		$matched = array_slice( $matched, 0, (int) $args['numberposts'] );
	}
	if ( 'ids' === $args['fields'] ) {
		return array_map( static fn( $post ) => $post->ID, $matched );
	}
	return array_values( $matched );
}

function get_post( $post = null ) {
	$state = &ao_test_state();
	if ( $post instanceof WP_Post ) {
		return $post;
	}
	return $state['posts'][ (int) $post ] ?? null;
}

function wp_insert_post( $postarr, $wp_error = false ) {
	$state = &ao_test_state();
	$data  = stripslashes_deep( is_array( $postarr ) ? $postarr : array() );
	if ( empty( $data['post_title'] ) && empty( $data['post_name'] ) ) {
		return $wp_error ? new WP_Error( 'empty', 'Empty post.' ) : 0;
	}
	$id    = isset( $data['ID'] ) ? (int) $data['ID'] : (int) $state['next_post_id']++;
	$name  = isset( $data['post_name'] ) && '' !== $data['post_name'] ? (string) $data['post_name'] : sanitize_title( (string) ( $data['post_title'] ?? '' ) );
	$post  = new WP_Post(
		array(
			'ID'           => $id,
			'post_type'    => (string) ( $data['post_type'] ?? 'post' ),
			'post_status'  => (string) ( $data['post_status'] ?? 'draft' ),
			'post_author'  => (int) ( $data['post_author'] ?? 0 ),
			'post_title'   => (string) ( $data['post_title'] ?? '' ),
			'post_name'    => (string) $name,
			'post_content' => (string) ( $data['post_content'] ?? '' ),
			'post_date'    => (string) ( $data['post_date'] ?? '2026-12-01 10:00:00' ),
			'meta'         => is_array( $data['meta_input'] ?? null ) ? $data['meta_input'] : array(),
		)
	);
	$state['posts'][ $id ] = $post;
	return $id;
}

function sanitize_title( $title ): string {
	$title = strtolower( trim( (string) $title ) );
	return trim( (string) preg_replace( '/[^a-z0-9]+/', '-', $title ), '-' );
}

function wp_delete_post( $post_id, $force_delete = false ) {
	$state = &ao_test_state();
	if ( ! isset( $state['posts'][ (int) $post_id ] ) ) {
		return false;
	}
	$removed = $state['posts'][ (int) $post_id ];
	unset( $state['posts'][ (int) $post_id ] );
	return $removed;
}

function get_page_template_slug( $post = null ): string {
	$post = $post instanceof WP_Post ? $post : get_post( $post );
	return $post instanceof WP_Post ? (string) ( $post->meta['_wp_page_template'] ?? '' ) : '';
}

function has_shortcode( $content, $tag ): bool {
	return (bool) preg_match( '/\[\/?' . preg_quote( (string) $tag, '/' ) . '[\s\]]/', (string) $content );
}

function has_block( $block_name, $post = null ): bool {
	$post = $post instanceof WP_Post ? $post : get_post( $post );
	return $post instanceof WP_Post && false !== strpos( (string) $post->post_content, 'wp:' . $block_name );
}

function get_the_title( $post = 0 ): string {
	$post = $post instanceof WP_Post ? $post : get_post( $post );
	return $post instanceof WP_Post ? (string) $post->post_title : '';
}

function wp_strip_all_tags( $text, $remove_breaks = false ): string {
	$text = strip_tags( (string) $text );
	if ( $remove_breaks ) {
		$text = preg_replace( '/[\r\n\t ]+/', ' ', $text );
	}
	return trim( (string) $text );
}

function wp_trim_words( $text, $num_words = 55, $more = null ): string {
	$words = preg_split( '/\s+/u', trim( wp_strip_all_tags( (string) $text ) ) );
	$words = is_array( $words ) ? $words : array();
	if ( count( $words ) <= $num_words ) {
		return implode( ' ', $words );
	}
	return implode( ' ', array_slice( $words, 0, $num_words ) ) . ( $more ?? '…' );
}

function get_option( $option, $default = false ) {
	if ( 'date_format' === $option ) {
		return 'M j, Y';
	}
	return $default;
}

function mysql2date( $format, $date ): string {
	$timestamp = strtotime( (string) $date . ' UTC' );
	return gmdate( (string) $format, false === $timestamp ? 0 : $timestamp );
}

function wp_date( $format, $timestamp ): string {
	return gmdate( (string) $format, (int) $timestamp );
}

/* Nonces / forms */

function wp_nonce_field( $action = -1, $name = '_wpnonce', $referer = true, $echo = true ): string {
	$field = '<input type="hidden" name="' . esc_attr( $name ) . '" value="nonce-' . esc_attr( $action ) . '" />';
	if ( $referer ) {
		$field = '<input type="hidden" name="_wp_http_referer" value="/dashboard/" />' . $field;
	}
	if ( $echo ) {
		echo $field;
	}
	return $field;
}

function wp_verify_nonce( $nonce, $action = -1 ): bool {
	return (string) $nonce === 'nonce-' . (string) $action;
}

/* Transients */

function get_transient( $transient ) {
	$state = &ao_test_state();
	return $state['transients'][ $transient ] ?? false;
}

function set_transient( $transient, $value, $expiration = 0 ): bool {
	$state = &ao_test_state();
	$state['transients'][ $transient ] = $value;
	return true;
}

function delete_transient( $transient ): bool {
	$state = &ao_test_state();
	unset( $state['transients'][ $transient ] );
	return true;
}

/* Application passwords availability */

function wp_is_application_passwords_available(): bool {
	$state = &ao_test_state();
	return ! empty( $state['app_passwords_available'] );
}

function wp_is_application_passwords_available_for_user( $user ): bool {
	$state = &ao_test_state();
	return ! empty( $state['app_passwords_available'] );
}

/* Misc */

function is_wp_error( $thing ): bool {
	return $thing instanceof WP_Error;
}

function wp_validate_redirect( $location, $fallback = '' ) {
	return $location ?: $fallback;
}

function wp_get_referer() {
	return 'https://example.test/dashboard/';
}
