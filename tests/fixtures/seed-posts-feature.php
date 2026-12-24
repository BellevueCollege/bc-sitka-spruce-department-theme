<?php
/**
 * Seed posts and categories for Posts Feature and blog template e2e tests.
 *
 * @package BcSitkaSpruce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once WP_CONTENT_DIR . '/bc-e2e-library/php/bootstrap.php';

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

const E2E_POSTS_PER_PAGE = 3;

$theme_slug             = 'bc-sitka-spruce-department-theme';
$horizontal_image_path  = WP_CONTENT_DIR . "/themes/{$theme_slug}/tests/fixtures/test-image-760x400.png";
$vertical_image_path    = WP_CONTENT_DIR . "/themes/{$theme_slug}/tests/fixtures/test-image-260x174.png";
$category_name          = 'E2E Posts Feature';
$secondary_category_name = 'E2E Blog Secondary';

// Required for register_blocks() to include posts-feature.
update_field( 'enable_posts', 1, 'option' );
update_option( 'posts_per_page', E2E_POSTS_PER_PAGE );

$post_titles = array(
	'E2E Featured Post',
	'E2E List Post 1',
	'E2E List Post 2',
	'E2E List Post 3',
	'E2E List Post 4',
);

/**
 * Return an existing category ID, or create the term.
 *
 * Posts Feature frontend pages store these IDs in block attributes.
 * Recreating the term would leave those pages pointing at a deleted category.
 *
 * @param string $term_name Category name.
 * @return int Term ID.
 */
function e2e_seed_posts_get_or_create_category( string $term_name ): int {
	$existing_term = get_term_by( 'name', $term_name, 'category' );
	if ( $existing_term ) {
		return (int) $existing_term->term_id;
	}

	$term_result = wp_insert_term( $term_name, 'category' );
	if ( is_wp_error( $term_result ) ) {
		echo wp_json_encode( array( 'error' => $term_result->get_error_message() ) );
		exit( 1 );
	}

	return (int) $term_result['term_id'];
}

/**
 * Return an existing fixture post ID, or insert the post.
 *
 * Keep the ID stable so cached frontend pages still resolve the featured story.
 *
 * @param string $title     Post title.
 * @param string $post_date Local post date.
 * @return int Post ID.
 */
function e2e_seed_posts_get_or_create_post( string $title, string $post_date ): int {
	$post_fields = array(
		'post_title'    => $title,
		'post_status'   => 'publish',
		'post_type'     => 'post',
		'post_content'  => 'E2E fixture content for Posts Feature tests.',
		'post_date'     => $post_date,
		'post_date_gmt' => get_gmt_from_date( $post_date ),
	);

	$existing = e2e_get_post_by_title( $title, 'post' );
	if ( $existing ) {
		$post_fields['ID'] = (int) $existing->ID;
		$post_id           = wp_update_post( $post_fields, true );
	} else {
		$post_id = wp_insert_post( $post_fields, true );
	}

	if ( is_wp_error( $post_id ) ) {
		echo wp_json_encode( array( 'error' => $post_id->get_error_message() ) );
		exit( 1 );
	}

	return (int) $post_id;
}

$category_id           = e2e_seed_posts_get_or_create_category( $category_name );
$secondary_category_id = e2e_seed_posts_get_or_create_category( $secondary_category_name );

/**
 * Import a theme fixture image as a media attachment.
 *
 * @param string $absolute_path Path to the image file.
 * @param string $alt_text      Attachment alt text.
 * @return int Attachment ID or 0 on failure.
 */
function e2e_seed_posts_import_fixture_image( string $absolute_path, string $alt_text ): int {
	if ( ! file_exists( $absolute_path ) ) {
		return 0;
	}

	$filename = basename( $absolute_path );
	$tmp_file = wp_tempnam( $filename );
	if ( ! $tmp_file || ! copy( $absolute_path, $tmp_file ) ) {
		return 0;
	}

	$file_array = array(
		'name'     => $filename,
		'tmp_name' => $tmp_file,
	);
	$attachment_id = media_handle_sideload( $file_array, 0 );
	@unlink( $tmp_file );

	if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
		return 0;
	}

	update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt_text );

	return (int) $attachment_id;
}

$horizontal_attachment_id = e2e_seed_posts_import_fixture_image(
	$horizontal_image_path,
	'E2E Posts Feature fixture image'
);
$vertical_attachment_id   = e2e_seed_posts_import_fixture_image(
	$vertical_image_path,
	'E2E Posts Feature vertical fixture image'
);

if ( $horizontal_attachment_id <= 0 ) {
	echo wp_json_encode( array( 'error' => 'Failed to import horizontal fixture image.' ) );
	exit( 1 );
}

if ( $vertical_attachment_id <= 0 ) {
	echo wp_json_encode( array( 'error' => 'Failed to import vertical fixture image.' ) );
	exit( 1 );
}

$post_ids = array();
// Fixed dates keep blog index aria snapshots stable across CI runners and time zones.
$dates    = array(
	'2026-10-07 16:00:00', // E2E Featured Post
	'2026-10-07 19:00:00', // E2E List Post 1
	'2026-10-07 18:00:00', // E2E List Post 2
	'2026-10-07 19:30:00', // E2E List Post 3
	'2026-10-07 17:00:00', // E2E List Post 4
);

foreach ( $post_titles as $index => $title ) {
	$post_id = e2e_seed_posts_get_or_create_post( $title, $dates[ $index ] );
	wp_set_post_terms( $post_id, array( $category_id ), 'category' );
	update_field( 'summary', "Summary for {$title}.", $post_id );

	$post_ids[ $title ] = $post_id;
}

// Featured + list posts in the primary category (media variants for blog index coverage).
update_field( 'featured_media_type', 'image_horizontal', $post_ids['E2E Featured Post'] );
update_field( 'featured_image_horizontal', $horizontal_attachment_id, $post_ids['E2E Featured Post'] );
update_field( 'caption', 'E2E featured post caption.', $post_ids['E2E Featured Post'] );
update_field( 'author_override', 'E2E Author Override', $post_ids['E2E Featured Post'] );

// Blog.spec.js reseeds these posts, then reads the cached integration seed.
// Ada already exists after after-start, so contact must be written here.
$ada_profile = e2e_get_post_by_title( 'E2E Profile Ada Lovelace', 'profile' );
if ( $ada_profile ) {
	update_field( 'contact', (int) $ada_profile->ID, $post_ids['E2E Featured Post'] );
}

update_field( 'featured_media_type', 'image_horizontal', $post_ids['E2E List Post 1'] );
update_field( 'featured_image_horizontal', $horizontal_attachment_id, $post_ids['E2E List Post 1'] );

update_field( 'featured_media_type', 'image_vertical', $post_ids['E2E List Post 2'] );
update_field( 'featured_image_vertical', $vertical_attachment_id, $post_ids['E2E List Post 2'] );

update_field( 'featured_media_type', 'video', $post_ids['E2E List Post 3'] );
update_field( 'featured_image_horizontal', $horizontal_attachment_id, $post_ids['E2E List Post 3'] );
update_field( 'featured_video_url', 'https://www.youtube.com/watch?v=e2e-blog-video', $post_ids['E2E List Post 3'] );

update_field( 'featured_media_type', 'image_horizontal', $post_ids['E2E List Post 4'] );
wp_set_post_terms( $post_ids['E2E List Post 4'], array( $secondary_category_id ), 'category' );

// Keep the default post behind every seeded post so blog index order does not drift as the container ages.
$hello_world = e2e_get_post_by_title( 'Hello world!', 'post' );
if ( $hello_world ) {
	wp_update_post(
		array(
			'ID'            => $hello_world->ID,
			'post_content'  => 'Welcome to bc-sitka-spruce-department-theme Sites. This is your first post. Edit or delete it, then start writing!',
			'post_date'     => '2020-01-15 12:00:00',
			'post_date_gmt' => '2020-01-15 12:00:00',
		)
	);
}

flush_rewrite_rules( false );

echo wp_json_encode(
	array(
		'categoryId'            => $category_id,
		'categoryName'          => $category_name,
		'secondaryCategoryId'   => $secondary_category_id,
		'secondaryCategoryName' => $secondary_category_name,
		'postsPerPage'          => E2E_POSTS_PER_PAGE,
		'featuredPostId'        => $post_ids['E2E Featured Post'],
		'featuredPostTitle'     => 'E2E Featured Post',
		'listPostTitles'        => array(
			'E2E List Post 3',
			'E2E List Post 1',
			'E2E List Post 2',
		),
		'listPostIds'           => array(
			$post_ids['E2E List Post 3'],
			$post_ids['E2E List Post 1'],
			$post_ids['E2E List Post 2'],
		),
		'mediaVariantTitles'    => array(
			'vertical'     => 'E2E List Post 2',
			'video'        => 'E2E List Post 3',
			'missingImage' => 'E2E List Post 4',
		),
	)
);
