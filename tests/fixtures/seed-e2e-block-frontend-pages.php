<?php
/**
 * Publish pages with a single block for frontend e2e tests (no editor boot).
 *
 * Reads tests/fixtures/.e2e-block-seed-request.json written by Playwright wp-cli helper.
 *
 * @package BcSitkaSpruce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once WP_CONTENT_DIR . '/bc-e2e-library/php/bootstrap.php';


$theme_slug   = 'bc-sitka-spruce-department-theme';
$request_path = WP_CONTENT_DIR . "/themes/{$theme_slug}/tests/fixtures/.e2e-block-seed-request.json";

if ( ! is_readable( $request_path ) ) {
	echo wp_json_encode( array( 'error' => 'Block seed request file is missing.' ) );
	exit( 1 );
}

$request = json_decode( (string) file_get_contents( $request_path ), true );
if ( ! is_array( $request ) || empty( $request['blockName'] ) || empty( $request['variants'] ) ) {
	echo wp_json_encode( array( 'error' => 'Invalid block seed request payload.' ) );
	exit( 1 );
}

$block_name = (string) $request['blockName'];
$variants   = $request['variants'];
$urls       = array();

foreach ( $variants as $variant_key => $variant_config ) {
	if ( ! is_array( $variant_config ) || ! isset( $variant_config['attributes'] ) ) {
		continue;
	}

	$attributes = $variant_config['attributes'];
	if ( ! is_array( $attributes ) ) {
		continue;
	}

	$attributes = array_merge(
		array(
			'name' => $block_name,
			'mode' => 'auto',
		),
		$attributes
	);

	$urls[ (string) $variant_key ] = e2e_publish_block_frontend_page(
		(string) $variant_key,
		$block_name,
		$attributes
	);
}

echo wp_json_encode( $urls );
