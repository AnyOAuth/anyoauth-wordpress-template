<?php
/**
 * Dependency-free test runner: php tests/run.php
 *
 * Runs every tests/*-test.php file in a separate PHP process, so the
 * WordPress stubs of one suite never leak into another.
 */

$tests = glob( __DIR__ . '/*-test.php' );
sort( $tests );

$failed = 0;

if ( empty( $tests ) ) {
	fwrite( STDERR, "No test files found.\n" );
	exit( 1 );
}

foreach ( $tests as $test ) {
	$command = escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $test ) . ' 2>&1';
	$output  = array();
	$code    = 0;
	exec( $command, $output, $code );
	echo implode( "\n", $output ) . "\n";
	if ( 0 !== $code ) {
		++$failed;
		echo 'FAILED: ' . basename( $test ) . " (exit {$code})\n";
	}
}

echo "\n";

if ( $failed > 0 ) {
	echo "{$failed} test file(s) failed\n";
	exit( 1 );
}

echo count( $tests ) . " test files passed\n";
exit( 0 );
