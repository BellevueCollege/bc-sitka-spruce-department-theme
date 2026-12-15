<?php

use Timber\Timber;
use BcSitkaSpruce\Controllers\PostFilters;

$context                   = Timber::context();
$context['post']           = Timber::get_post();
if ( 'page' === get_option( 'show_on_front' ) && is_front_page() ) {
	Timber::render( 'content/front-page.twig', $context ); // default option
} else {
	// Build options for date filter
	$context['date_filter_options'] = PostFilters::get_archives_as_options();

	// Build options for category filter
	$context['category_filter_options'] = PostFilters::get_categories_as_options();
	// Pass in site title as page heading (visually hidden)
	$context['page_heading'] = get_bloginfo( 'name' );
	// Heading content above the post list (visually hidden)
	$context['post_list_heading'] = __('Latest Posts', 'bc-sitka-spruce');
	// Pass in homepage intro content from Site Options - Admin Only.
	$homepage_intro_content = get_field( 'post_homepage_intro', 'option' );
	$context['homepage_intro_title'] = $homepage_intro_content['heading'];
	$context['homepage_intro_text'] = $homepage_intro_content['content'];
	// Render the front-page-posts template
	Timber::render( 'content/front-page-posts.twig', $context );
}
