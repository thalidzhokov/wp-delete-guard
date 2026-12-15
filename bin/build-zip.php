<?php
/**
 * Build a WordPress.org-ready zip into releases/.
 *
 * Usage:
 *   php bin/build-zip.php
 *   php bin/build-zip.php --version=1.0.2
 *
 * From Docker (project root):
 *   docker compose exec -T php php /var/www/html/wp-content/plugins/thalidzhokov-content-deletion-policies/bin/build-zip.php
 *
 * @package TCDP
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	if ( PHP_SAPI !== 'cli' ) {
		exit;
	}
}

// phpcs:disable WordPress.WP.AlternativeFunctions -- CLI build; WP_Filesystem is not bootstrapped.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI stdout/stderr.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- script-local CLI variables.

$tcdp_plugin_root = dirname( __DIR__ );
$tcdp_plugin_slug = 'thalidzhokov-content-deletion-policies';

$tcdp_version = null;
foreach ( $argv as $tcdp_arg ) {
	if ( str_starts_with( $tcdp_arg, '--version=' ) ) {
		$tcdp_version = substr( $tcdp_arg, 10 );
	}
}

if ( $tcdp_version === null || $tcdp_version === '' ) {
	$tcdp_main = file_get_contents( $tcdp_plugin_root . '/tcdp.php' );
	if ( $tcdp_main === false || ! preg_match( '/^\s*\*\s*Version:\s*(.+)$/mi', $tcdp_main, $tcdp_m ) ) {
		fwrite( STDERR, "Cannot detect plugin version.\n" );
		exit( 1 );
	}
	$tcdp_version = trim( $tcdp_m[1] );
}

$tcdp_version = preg_replace( '/[^0-9a-zA-Z.\-_]/', '', $tcdp_version ) ?? '';
if ( $tcdp_version === '' ) {
	fwrite( STDERR, "Invalid version.\n" );
	exit( 1 );
}

if ( ! class_exists( 'ZipArchive' ) ) {
	fwrite( STDERR, "ZipArchive extension is required.\n" );
	exit( 1 );
}

$tcdp_releases_dir = $tcdp_plugin_root . '/releases';
if ( ! is_dir( $tcdp_releases_dir ) && ! mkdir( $tcdp_releases_dir, 0755, true ) && ! is_dir( $tcdp_releases_dir ) ) {
	fwrite( STDERR, "Cannot create releases directory.\n" );
	exit( 1 );
}

$tcdp_zip_name = "{$tcdp_plugin_slug}-{$tcdp_version}.zip";
$tcdp_zip_path = $tcdp_releases_dir . '/' . $tcdp_zip_name;

$tcdp_exclude_dir_names = [
	'.git'     => true,
	'releases' => true,
	'bin'      => true,
	'tests'    => true,
];

$tcdp_exclude_file_names = [
	'.gitignore'     => true,
	'.gitattributes' => true,
	'.distignore'    => true,
	'.DS_Store'      => true,
];

if ( is_file( $tcdp_zip_path ) ) {
	unlink( $tcdp_zip_path );
}

$tcdp_zip = new ZipArchive();
if ( $tcdp_zip->open( $tcdp_zip_path, ZipArchive::CREATE ) !== true ) {
	fwrite( STDERR, "Cannot create zip: {$tcdp_zip_path}\n" );
	exit( 1 );
}

$tcdp_iterator = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator( $tcdp_plugin_root, FilesystemIterator::SKIP_DOTS ),
	RecursiveIteratorIterator::SELF_FIRST
);

$tcdp_added = 0;
/** @var SplFileInfo $tcdp_file */
foreach ( $tcdp_iterator as $tcdp_file ) {
	$tcdp_absolute = $tcdp_file->getPathname();
	$tcdp_relative = substr( $tcdp_absolute, strlen( $tcdp_plugin_root ) + 1 );
	$tcdp_relative = str_replace( '\\', '/', $tcdp_relative );

	$tcdp_parts = explode( '/', $tcdp_relative );
	if ( isset( $tcdp_exclude_dir_names[ $tcdp_parts[0] ] ) ) {
		continue;
	}

	$tcdp_base = basename( $tcdp_relative );
	if ( isset( $tcdp_exclude_file_names[ $tcdp_base ] ) ) {
		continue;
	}

	if ( preg_match( '/\.(po|pot|mo|l10n\.php)$/', $tcdp_relative ) ) {
		continue;
	}

	if ( $tcdp_file->isDir() ) {
		$tcdp_zip->addEmptyDir( $tcdp_plugin_slug . '/' . $tcdp_relative );
		continue;
	}

	if ( ! $tcdp_file->isFile() ) {
		continue;
	}

	$tcdp_zip->addFile( $tcdp_absolute, $tcdp_plugin_slug . '/' . $tcdp_relative );
	$tcdp_added++;
}

$tcdp_zip->close();

if ( $tcdp_added < 1 || ! is_file( $tcdp_zip_path ) ) {
	fwrite( STDERR, "Zip build failed.\n" );
	exit( 1 );
}

$tcdp_size = filesize( $tcdp_zip_path );
echo "Created: {$tcdp_zip_path}\n";
echo "Files: {$tcdp_added}\n";
echo 'Size: ' . ( $tcdp_size !== false ? (string) $tcdp_size : '?' ) . " bytes\n";
exit( 0 );
