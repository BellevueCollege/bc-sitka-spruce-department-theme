<?php
/**
 * Toggle Reading Settings to posts-as-homepage and seed post homepage intro options.
 *
 * Does not create posts or set options_enable_posts — call seed-posts-feature first.
 *
 * @package BcSitkaSpruce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const E2E_POSTS_HOMEPAGE_INTRO_HEADING = 'E2E posts homepage intro';
const E2E_POSTS_HOMEPAGE_INTRO_BODY    = 'E2E posts homepage intro body.';

/**
 * Set show_on_front to posts and optionally fill post_homepage_intro.
 *
 * @param bool $with_intro When true, seed intro copy; when false, clear heading and content.
 * @return array{homeUrl: string, introHeading: string, introBody: string}
 */
function e2e_apply_posts_as_front_page( bool $with_intro ): array {
	update_option( 'show_on_front', 'posts' );

	$heading = $with_intro ? E2E_POSTS_HOMEPAGE_INTRO_HEADING : '';
	$body    = $with_intro ? E2E_POSTS_HOMEPAGE_INTRO_BODY : '';

	if ( function_exists( 'update_field' ) ) {
		update_field(
			'post_homepage_intro',
			array(
				'heading' => $heading,
				'content' => $body,
			),
			'option'
		);
	}

	return array(
		'homeUrl'      => home_url( '/' ),
		'introHeading' => $heading,
		'introBody'    => $body,
	);
}

/**
 * Restore Reading Settings to a static front page without changing page_on_front.
 */
function e2e_restore_static_front_page(): void {
	update_option( 'show_on_front', 'page' );
}
