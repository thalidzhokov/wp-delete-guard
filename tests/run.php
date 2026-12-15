<?php
/**
 * CLI entry: php tests/run.php
 *
 * From Docker:
 *   docker compose exec -T php php /var/www/html/wp-content/plugins/thalidzhokov-content-deletion-policies/tests/run.php
 *
 * @package TCDP
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	if ( PHP_SAPI !== 'cli' ) {
		exit;
	}

	// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- CLI before WP bootstrap.
	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- bootstrap locals.
	$tcdp_plugin_root = dirname( __DIR__ );
	$tcdp_wp_load     = dirname( $tcdp_plugin_root, 3 ) . '/wp-load.php';

	if ( ! is_readable( $tcdp_wp_load ) ) {
		fwrite( STDERR, "Cannot find wp-load.php at {$tcdp_wp_load}\n" );
		exit( 1 );
	}

	require_once $tcdp_wp_load;
	// phpcs:enable
}

define( 'TCDP_RUNNING_TESTS', true );

$tcdp_plugin_root = dirname( __DIR__ );

require_once $tcdp_plugin_root . '/tests/class-test-case.php';
require_once $tcdp_plugin_root . '/tests/class-test-runner.php';
require_once $tcdp_plugin_root . '/tests/Functional/class-settings-test.php';
require_once $tcdp_plugin_root . '/tests/Functional/class-policy-test.php';
require_once $tcdp_plugin_root . '/tests/Functional/class-guard-flow-test.php';
require_once $tcdp_plugin_root . '/tests/Functional/class-logging-test.php';

use TCDP\Tests\Test_Runner;
use TCDP\Tests\Functional\Settings_Test;
use TCDP\Tests\Functional\Policy_Test;
use TCDP\Tests\Functional\Guard_Flow_Test;
use TCDP\Tests\Functional\Logging_Test;

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- CLI entry local.
$tcdp_runner = new Test_Runner();
$tcdp_runner->add( new Settings_Test() );
$tcdp_runner->add( new Policy_Test() );
$tcdp_runner->add( new Guard_Flow_Test() );
$tcdp_runner->add( new Logging_Test() );

$tcdp_exit_code = (int) $tcdp_runner->run();
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- process exit status, not HTML output.
exit( $tcdp_exit_code );
