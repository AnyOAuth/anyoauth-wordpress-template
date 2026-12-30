<?php
/**
 * Tiny dependency-free test helpers shared by the WordPress template tests.
 */

$GLOBALS['ao_test_failures'] = array();
$GLOBALS['ao_test_checks']   = 0;

function ao_test_check( bool $condition, string $message ): void {
	$GLOBALS['ao_test_checks']++;
	if ( ! $condition ) {
		$GLOBALS['ao_test_failures'][] = $message;
	}
}

function ao_test_contains( string $haystack, string $needle, string $message ): void {
	ao_test_check( false !== strpos( $haystack, $needle ), $message . ' (missing: ' . $needle . ')' );
}

function ao_test_not_contains( string $haystack, string $needle, string $message ): void {
	ao_test_check( false === strpos( $haystack, $needle ), $message . ' (unexpected: ' . $needle . ')' );
}

function ao_test_finish( string $suite ): void {
	if ( $GLOBALS['ao_test_failures'] ) {
		fwrite( STDERR, "FAIL {$suite}\n" . implode( "\n", array_map( static fn( $f ) => '  - ' . $f, $GLOBALS['ao_test_failures'] ) ) . "\n" );
		exit( 1 );
	}
	echo "PASS {$suite} (" . $GLOBALS['ao_test_checks'] . " checks)\n";
}

function ao_test_file( string $relative ): string {
	return dirname( __DIR__ ) . '/' . ltrim( $relative, '/' );
}

function ao_test_read( string $relative ): string {
	$path = ao_test_file( $relative );
	return is_file( $path ) ? (string) file_get_contents( $path ) : '';
}

/**
 * Validate WordPress block delimiters in template HTML.
 *
 * Checks that opening and closing wp:* comments are balanced, self-closing
 * blocks end in /-->, and JSON attributes parse.
 *
 * @param string $html Template markup.
 * @return string[] Problems (empty when valid).
 */
function ao_test_block_balance( string $html ): array {
	$problems = array();
	$stack    = array();

	if ( ! preg_match_all( '/<!--\s*(\/)?wp:([a-z0-9-]+(?:\/[a-z0-9-]+)?)(.*?)-->/s', $html, $matches, PREG_SET_ORDER ) ) {
		return array( 'no wp: blocks found' );
	}

	foreach ( $matches as $match ) {
		$is_close = '/' === $match[1];
		$name     = $match[2];
		$rest     = trim( $match[3] );

		if ( $is_close ) {
			$top = array_pop( $stack );
			if ( $top !== $name ) {
				$problems[] = "closing /wp:{$name} does not match opening " . ( $top ?? '(none)' );
			}
			continue;
		}

		$self_closing = false;
		if ( '/' === substr( $rest, -1 ) ) {
			$self_closing = true;
			$rest         = trim( substr( $rest, 0, -1 ) );
		}
		if ( '' !== $rest ) {
			json_decode( $rest, true );
			if ( JSON_ERROR_NONE !== json_last_error() ) {
				$problems[] = "invalid JSON attributes on wp:{$name}: " . json_last_error_msg();
			}
		}
		if ( ! $self_closing ) {
			$stack[] = $name;
		}
	}

	foreach ( $stack as $unclosed ) {
		$problems[] = "unclosed wp:{$unclosed}";
	}

	return $problems;
}

/**
 * Check curly brace balance of PHP source with the tokenizer.
 *
 * @param string $code PHP source.
 * @return string[] Problems (empty when balanced).
 */
function ao_test_php_brace_balance( string $code ): array {
	$problems = array();
	$depth    = 0;

	foreach ( token_get_all( $code ) as $token ) {
		if ( is_array( $token ) ) {
			if ( in_array( $token[0], array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) {
				++$depth;
			}
			continue;
		}
		if ( '{' === $token ) {
			++$depth;
		} elseif ( '}' === $token ) {
			--$depth;
			if ( $depth < 0 ) {
				$problems[] = 'unexpected closing brace';
				break;
			}
		}
	}

	if ( 0 !== $depth ) {
		$problems[] = 'unbalanced braces, final depth ' . $depth;
	}

	return $problems;
}

/**
 * Recursively list files under a directory, relative to it, sorted.
 *
 * @param string $dir Directory.
 * @return string[]
 */
function ao_test_list_files( string $dir ): array {
	$files    = array();
	$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $iterator as $file ) {
		if ( $file->isFile() ) {
			$files[] = ltrim( str_replace( $dir, '', $file->getPathname() ), '/' );
		}
	}
	sort( $files );
	return $files;
}
