<?php
/**
 * Enrich homepage pattern markup for e2e integration tests.
 *
 * @package BcSitkaSpruce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once WP_CONTENT_DIR . '/bc-e2e-library/php/bootstrap.php';

require_once __DIR__ . '/e2e-core-content-helpers.php';

/**
 * Apply shared homepage enrichment (hero optional).
 *
 * @param string               $content         Block markup.
 * @param string               $site_type       dept|div|suppt.
 * @param int                  $attachment_id   Hero/listing image attachment ID (0 skips hero wire).
 * @param array<string, mixed> $context         profile_ids, program_ids, department_term_id, profile_type_term_id.
 * @return string
 */
function e2e_enrich_homepage_content(
	string $content,
	string $site_type,
	int $attachment_id,
	array $context
): string {
	if ( $attachment_id > 0 ) {
		$content = e2e_wire_hero_image_in_content( $content, $attachment_id );
	}

	$content = e2e_homepage_wire_intro_and_buttons( $content );
	$content = e2e_homepage_populate_listing_items( $content, $attachment_id );
	$content = e2e_homepage_wire_listing_item_links( $content );
	$content = e2e_homepage_wire_checkerboards( $content, $attachment_id );
	$content = e2e_homepage_wire_news_feature_blocks( $content );
	$content = e2e_homepage_wire_profiles_sections(
		$content,
		$context['profile_ids'] ?? array(),
		$site_type,
		(int) ( $context['department_term_id'] ?? 0 ),
		(int) ( $context['profile_type_term_id'] ?? 0 )
	);

	if ( $site_type === 'dept' ) {
		$content = e2e_homepage_wire_degrees_section( $content, $context['program_ids'] ?? array() );
		$content = e2e_homepage_wire_department_announcement( $content, $attachment_id );
		$content = e2e_homepage_populate_department_accordion( $content );
		$content = e2e_homepage_wire_media_gallery( $content, $attachment_id );
	}

	if ( $site_type === 'div' ) {
		$content = e2e_homepage_wire_division_cards( $content, $attachment_id );
	}

	if ( $site_type === 'suppt' ) {
		$content = e2e_homepage_wire_testimonial_section( $content, $attachment_id );
		$content = e2e_homepage_populate_support_accordion( $content );
	}

	return $content;
}

/**
 * @param string $content       Block markup.
 * @param int    $attachment_id Image attachment ID.
 * @return string
 */
function e2e_homepage_populate_listing_items( string $content, int $attachment_id ): string {
	$item_titles = array( 'E2E Listing Item One', 'E2E Listing Item Two' );
	$index       = 0;

	return preg_replace_callback(
		'#<!-- wp:bc-sitka-spruce/listing-section-list-item -->\s*<!-- wp:paragraph[^>]*-->\s*<p></p>\s*<!-- /wp:paragraph -->#s',
		static function () use ( &$index, $item_titles, $attachment_id ) {
			$title = $item_titles[ $index ] ?? 'E2E Listing Item';
			$index++;
			$attributes = array(
				'title'   => $title,
				'imageId' => $attachment_id > 0 ? $attachment_id : 0,
			);
			$json       = wp_json_encode( $attributes );
			$body       = '<p>E2E listing body copy for ' . esc_html( $title ) . '.</p>';

			return '<!-- wp:bc-sitka-spruce/listing-section-list-item ' . $json . ' -->' . "\n"
				. '<!-- wp:paragraph -->' . "\n" . $body . "\n" . '<!-- /wp:paragraph -->';
		},
		$content,
		2
	) ?? $content;
}

/**
 * Seed one link and a button on the first homepage listing item.
 *
 * @param string $content Block markup.
 * @return string
 */
function e2e_homepage_wire_listing_item_links( string $content ): string {
	$attributes = array(
		'name' => 'bc-sitka-spruce/listing-section-list-item-links',
		'data' => array(
			'links'         => 1,
			'_links'        => 'field_671c16736ca54',
			'links_0_link'  => array(
				'title'  => 'E2E Listing Link',
				'url'    => 'https://example.com/e2e-listing-link',
				'target' => '',
			),
			'_links_0_link' => 'field_671c169e6ca55',
			'button'  => array(
				'title'  => 'E2E Listing Button',
				'url'    => 'https://example.com/e2e-listing-button',
				'target' => '',
			),
			'_button' => 'field_671c16e16ca56',
		),
		'mode' => 'auto',
		'lock' => array(
			'remove' => true,
			'move'   => false,
		),
	);
	$replacement = '<!-- wp:bc-sitka-spruce/listing-section-list-item-links ' . wp_json_encode( $attributes ) . ' /-->';

	return preg_replace(
		'#<!-- wp:bc-sitka-spruce/listing-section-list-item-links(?:\s+\{.*?\})?\s*/-->#s',
		$replacement,
		$content,
		1
	) ?? $content;
}

/**
 * @param string $content       Block markup.
 * @param int    $attachment_id Image attachment ID.
 * @return string
 */
function e2e_homepage_wire_checkerboards( string $content, int $attachment_id ): string {
	if ( $attachment_id <= 0 ) {
		return $content;
	}

	$content = str_replace(
		'"field_6733e8f04e849":""',
		'"field_6733e8f04e849":"E2E checkerboard section supporting copy."',
		$content
	);

	$content = str_replace(
		'"field_62ff9d4b85359_field_62ff804b719f6":""',
		'"field_62ff9d4b85359_field_62ff804b719f6":' . $attachment_id,
		$content
	);

	$content = preg_replace(
		'/"field_62ff9d4b85359_field_62ff8073719f8":""/',
		'"field_62ff9d4b85359_field_62ff8073719f8":"E2E checkerboard row body copy."',
		$content,
		2
	) ?? $content;

	$title_index = 0;
	$content     = preg_replace_callback(
		'/Checkerboard Heading/',
		static function () use ( &$title_index ) {
			$title_index++;
			return $title_index === 1 ? 'E2E Checkerboard One' : 'E2E Checkerboard Two';
		},
		$content,
		2
	) ?? $content;

	return e2e_wire_first_checkerboard_video_row( $content );
}

/**
 * Seed video, caption, and one link on the first checkerboard row.
 *
 * The play overlay renders only when the row already has an image.
 *
 * @param string $content Block markup.
 * @return string
 */
function e2e_wire_first_checkerboard_video_row( string $content ): string {
	$content = preg_replace(
		'/"field_62ff9d4b85359_field_62ff8067719f7":""/',
		'"field_62ff9d4b85359_field_62ff8067719f7":"https://www.youtube.com/watch?v=ScMzIvxBSi4"',
		$content,
		1
	) ?? $content;

	$content = preg_replace(
		'/"field_62ff9d4b85359_field_62ff8073719f8":"[^"]*"/',
		'"field_62ff9d4b85359_field_62ff8073719f8":"E2E checkerboard video caption."',
		$content,
		1
	) ?? $content;

	$links_json = wp_json_encode(
		array(
			array(
				'field_62ff808c719fb' => array(
					'title'  => 'E2E Checkerboard Link',
					'url'    => 'https://example.com/e2e-checkerboard',
					'target' => '',
				),
			),
		)
	);

	return preg_replace(
		'/"field_62ff9d4b85359_field_62ff8082719fa":""/',
		'"field_62ff9d4b85359_field_62ff8082719fa":' . $links_json,
		$content,
		1
	) ?? $content;
}

/**
 * Seed image and button on the department homepage announcement.
 *
 * Links stay empty so AnnouncementBanner.spec.js remains the links matrix.
 *
 * @param string $content       Block markup.
 * @param int    $attachment_id Image attachment ID.
 * @return string
 */
function e2e_homepage_wire_department_announcement( string $content, int $attachment_id ): string {
	if ( $attachment_id > 0 ) {
		$content = str_replace(
			'"field_66e4c50d2ef34":""',
			'"field_66e4c50d2ef34":' . $attachment_id,
			$content
		);
	}

	$button_json = wp_json_encode(
		array(
			'title'  => 'E2E Announcement Button',
			'url'    => 'https://example.com/e2e-announcement',
			'target' => '',
		)
	);

	return str_replace(
		'"field_66e4c39ecf5ec":{"title":"","url":"","target":""}',
		'"field_66e4c39ecf5ec":' . $button_json,
		$content
	);
}

/**
 * @param string $content Block markup.
 * @return string
 */
function e2e_homepage_wire_news_feature_blocks( string $content ): string {
	return preg_replace_callback(
		'#<!-- wp:bc-sitka-spruce/news-feature-core(?:\s+(\{.*?\}))?\s*/-->#s',
		static function ( $matches ) {
			$attributes = array();
			if ( ! empty( $matches[1] ) ) {
				$decoded = json_decode( $matches[1], true );
				if ( is_array( $decoded ) ) {
					$attributes = $decoded;
				}
			}
			$attributes['description'] = 'E2E news section supporting copy.';
			$attributes['linkTitle']   = 'View all E2E news';
			$attributes['linkUrl']     = 'https://example.com/e2e-news';

			return '<!-- wp:bc-sitka-spruce/news-feature-core ' . wp_json_encode( $attributes ) . ' /-->';
		},
		$content
	) ?? $content;
}

/**
 * @param string $content              Block markup.
 * @param int[]  $profile_ids          Profile post IDs (first = leadership row, rest = faculty row).
 * @param string $site_type            dept|div|suppt.
 * @param int    $department_term_id   Department term for the division faculty taxonomy row.
 * @param int    $profile_type_term_id Faculty profile type term for that taxonomy row.
 * @return string
 */
function e2e_homepage_wire_profiles_sections(
	string $content,
	array $profile_ids,
	string $site_type,
	int $department_term_id,
	int $profile_type_term_id
): string {
	$profile_ids = array_values( array_filter( array_map( 'intval', $profile_ids ) ) );
	if ( $profile_ids === array() ) {
		return $content;
	}

	$taxonomy_row_count = preg_match_all(
		'/"field_6718186dcf4ee":"taxonomy"/',
		$content
	) ?: 0;

	if ( $site_type === 'div' ) {
		$row_profile_sets = array( array( $profile_ids[0] ) );
	} elseif ( $taxonomy_row_count <= 1 ) {
		$row_profile_sets = array( $profile_ids );
	} else {
		$row_profile_sets = array(
			array( $profile_ids[0] ),
			count( $profile_ids ) > 1 ? array_slice( $profile_ids, 1 ) : array( $profile_ids[0] ),
		);
	}

	$content = str_replace(
		'"field_671804e7f8eaa":""',
		'"field_671804e7f8eaa":"E2E profiles section supporting copy."',
		$content
	);

	$cta = wp_json_encode(
		array(
			'title'  => 'Meet the team',
			'url'    => 'https://example.com/e2e-profiles',
			'target' => '',
		)
	);
	$content = preg_replace(
		'/"field_67182970176f2":\{"title":"","url":"","target":""\}/',
		'"field_67182970176f2":' . $cta,
		$content
	) ?? $content;

	foreach ( $row_profile_sets as $row_ids ) {
		$profiles_json      = wp_json_encode( $row_ids );
		$node_row           = '"field_6718186dcf4ee":"node","field_67181986c01c6":' . $profiles_json;
		$content_before_row = $content;
		$content            = preg_replace(
			'/"field_6718186dcf4ee":"taxonomy","field_67181a0cebcad":"[^"]*","field_67181b0c4e673":"[^"]*"/',
			$node_row,
			$content,
			1
		) ?? $content;

		// The empty-field pattern is a fallback. A second replace after a match would convert the next row.
		if ( $content === $content_before_row ) {
			$content = preg_replace(
				'/"field_6718186dcf4ee":"taxonomy","field_67181a0cebcad":"","field_67181b0c4e673":""/',
				$node_row,
				$content,
				1
			) ?? $content;
		}
	}

	if ( $site_type === 'div' ) {
		$content = e2e_wire_profiles_sections_in_content(
			$content,
			$department_term_id,
			$profile_type_term_id
		);
	}

	return $content;
}

/**
 * @param string $content     Block markup.
 * @param int[]  $program_ids Program post IDs for degree segments.
 * @return string
 */
function e2e_homepage_wire_degrees_section( string $content, array $program_ids ): string {
	$program_ids = array_values( array_filter( array_map( 'intval', $program_ids ) ) );
	if ( $program_ids === array() ) {
		return $content;
	}

	$content = str_replace(
		'"field_671a6fccffac2":""',
		'"field_671a6fccffac2":"E2E degrees and certificates section intro."',
		$content
	);

	$content = preg_replace(
		'/"field_671a7062ffac5":""/',
		'"field_671a7062ffac5":"E2E segment supporting copy."',
		$content,
		2
	) ?? $content;

	$encoded_programs = wp_json_encode( $program_ids );
	$content          = preg_replace(
		'/"field_671a706dffac6":""/',
		'"field_671a706dffac6":' . $encoded_programs,
		$content,
		2
	) ?? $content;

	return $content;
}

/**
 * Build a media gallery block with an image slide, a video slide, and a caption slide.
 *
 * @param string $title         Section title.
 * @param int    $attachment_id Image attachment ID used on every slide.
 * @param string $description   Section intro copy.
 * @return string
 */
function e2e_build_media_gallery_section_markup(
	string $title,
	int $attachment_id,
	string $description = 'E2E media gallery section intro.'
): string {
	$image_id   = $attachment_id > 0 ? $attachment_id : '';
	$attributes = array(
		'name' => 'bc-sitka-spruce/media-gallery-section',
		'data' => array(
			'field_66ec949460565' => $title,
			'field_66ec94b860566' => $description,
			'field_66ec94c860567' => array(
				'row-0' => array(
					'field_66ec94e515757' => $image_id,
					'field_66ec952b15758' => '',
					'field_66ec954815759' => '',
					'field_66ec955b1575a' => '',
				),
				'row-1' => array(
					'field_66ec94e515757' => $image_id,
					'field_66ec952b15758' => 'https://www.youtube.com/watch?v=ScMzIvxBSi4',
					'field_66ec954815759' => 'E2E Gallery Video Slide',
					'field_66ec955b1575a' => 'E2E gallery video slide description.',
				),
				'row-2' => array(
					'field_66ec94e515757' => $image_id,
					'field_66ec952b15758' => '',
					'field_66ec954815759' => 'E2E Gallery Caption Slide',
					'field_66ec955b1575a' => 'E2E gallery caption slide description.',
				),
			),
		),
		'mode' => 'auto',
	);

	return '<!-- wp:bc-sitka-spruce/media-gallery-section ' . wp_json_encode( $attributes ) . ' /-->';
}

/**
 * @param string $content       Block markup.
 * @param int    $attachment_id Image attachment ID.
 * @return string
 */
function e2e_homepage_wire_media_gallery( string $content, int $attachment_id ): string {
	if ( $attachment_id <= 0 ) {
		return $content;
	}

	$markup = e2e_build_media_gallery_section_markup( 'Media Gallery', $attachment_id );

	return preg_replace(
		'#<!-- wp:bc-sitka-spruce/media-gallery-section\s+\{.*?\}\s*/-->#s',
		$markup,
		$content,
		1
	) ?? $content;
}

/**
 * @param string $content       Block markup.
 * @param int    $attachment_id Image attachment ID.
 * @return string
 */
function e2e_homepage_wire_division_cards( string $content, int $attachment_id ): string {
	if ( $attachment_id <= 0 ) {
		return $content;
	}

	$card_one = '<!-- wp:bc-sitka-spruce/card-section-card {"cardTitle":"E2E Division Card One","cardImageId":' . $attachment_id . '} -->'
		. "\n<!-- wp:paragraph --><p>E2E division card one body.</p><!-- /wp:paragraph -->\n"
		. '<!-- /wp:bc-sitka-spruce/card-section-card -->';

	$card_two = '<!-- wp:bc-sitka-spruce/card-section-card {"cardTitle":"E2E Division Card Two","cardImageId":' . $attachment_id . '} -->'
		. "\n<!-- wp:paragraph --><p>E2E division card two body.</p><!-- /wp:paragraph -->\n"
		. '<!-- /wp:bc-sitka-spruce/card-section-card -->';

	$content = preg_replace(
		'#<!-- wp:bc-sitka-spruce/card-section-card -->\s*<!-- wp:paragraph[^>]*-->\s*<p></p>\s*<!-- /wp:paragraph -->\s*(?:<!-- wp:paragraph -->\s*<p></p>\s*<!-- /wp:paragraph -->\s*)?<!-- /wp:bc-sitka-spruce/card-section-card -->#s',
		$card_one,
		$content,
		1
	) ?? $content;

	$content = preg_replace(
		'#<!-- wp:bc-sitka-spruce/card-section-card -->\s*<!-- wp:paragraph[^>]*-->\s*<p></p>\s*<!-- /wp:paragraph -->\s*(?:<!-- wp:paragraph -->\s*<p></p>\s*<!-- /wp:paragraph -->\s*)?<!-- /wp:bc-sitka-spruce/card-section-card -->#s',
		$card_two,
		$content,
		1
	) ?? $content;

	return $content;
}

/**
 * @param string $content       Block markup.
 * @param int    $attachment_id Image attachment ID.
 * @return string
 */
function e2e_homepage_wire_testimonial_section( string $content, int $attachment_id ): string {
	if ( $attachment_id <= 0 ) {
		return $content;
	}

	$content = str_replace(
		'"field_66c3c84361b59":""',
		'"field_66c3c84361b59":' . $attachment_id,
		$content
	);

	$content = str_replace(
		'"field_66c3c83061b58":""',
		'"field_66c3c83061b58":"E2E testimonial section description."',
		$content
	);

	$content = str_replace(
		'"field_66c3c8aa61b5a":"This is a quote from a student, faculty, alumni, or visitor that demonstrates the quality of Bellevue lorem ipsum dolor sie amet consectet etur adip iscing elit."',
		'"field_66c3c8aa61b5a":"E2E testimonial quote."',
		$content
	);

	$content = str_replace(
		'"field_66c3c8aa61b5a":"This is a quote from a student, faculty, alumni, or visitor that demonstrates the quality of Bellevue College"',
		'"field_66c3c8aa61b5a":"E2E testimonial quote."',
		$content
	);

	$content = str_replace(
		'"field_66c3c92af5205":""',
		'"field_66c3c92af5205":"E2E Testimonial Author"',
		$content
	);

	$content = str_replace(
		'"field_66c3c92af5205":"Student Name"',
		'"field_66c3c92af5205":"E2E Testimonial Author"',
		$content
	);

	$content = str_replace(
		'"field_66c3c93cf5206":""',
		'"field_66c3c93cf5206":"E2E testimonial attribution line."',
		$content
	);

	$cta_json = wp_json_encode(
		array(
			'title'  => 'E2E Testimonial CTA',
			'url'    => 'https://example.com/e2e-testimonial',
			'target' => '',
		)
	);

	return str_replace(
		'"field_66c3c979f5207":{"title":"","url":"","target":""}',
		'"field_66c3c979f5207":' . $cta_json,
		$content
	);
}

/**
 * @param string $content Block markup.
 * @return string
 */
function e2e_homepage_populate_department_accordion( string $content ): string {
	$faq_one_replacement = '<div class="wp-block-mayflower-blocks-collapse accordion-item"><h3 class="accordion-header mb-0" id="heading_b9cd1bce-ca8e-4087-bdb7-ced01d6498a7"><button class="accordion-button bg-default text-bg-default" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_b9cd1bce-ca8e-4087-bdb7-ced01d6498a7" aria-expanded="true" aria-controls="collapse_b9cd1bce-ca8e-4087-bdb7-ced01d6498a7">E2E Dept FAQ One</button></h3><div id="collapse_b9cd1bce-ca8e-4087-bdb7-ced01d6498a7" class="accordion-collapse collapse show" aria-labelledby="heading_b9cd1bce-ca8e-4087-bdb7-ced01d6498a7" data-parent="#accordion_9b8ee078-96ae-495b-b248-663ae2765f70" data-bs-parent="#accordion_9b8ee078-96ae-495b-b248-663ae2765f70"><div class="accordion-body bg-default text-bg-default"><p>E2E department accordion panel one.</p></div></div></div>';

	$content = preg_replace(
		'~<div class="wp-block-mayflower-blocks-collapse accordion-item"><h3 class="accordion-header mb-0" id="heading_b9cd1bce-ca8e-4087-bdb7-ced01d6498a7"><button class="accordion-button bg-default text-bg-default\s+collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_b9cd1bce-ca8e-4087-bdb7-ced01d6498a7" aria-expanded="false" aria-controls="collapse_b9cd1bce-ca8e-4087-bdb7-ced01d6498a7"></button></h3><div id="collapse_b9cd1bce-ca8e-4087-bdb7-ced01d6498a7" class="accordion-collapse collapse\s*" aria-labelledby="heading_b9cd1bce-ca8e-4087-bdb7-ced01d6498a7" data-parent="#accordion_9b8ee078-96ae-495b-b248-663ae2765f70" data-bs-parent="#accordion_9b8ee078-96ae-495b-b248-663ae2765f70"><div class="accordion-body bg-default text-bg-default\s*">\s*</div></div></div>~s',
		$faq_one_replacement,
		$content,
		1
	) ?? $content;

	$content = preg_replace(
		'~(<button class="accordion-button bg-default text-bg-default\s+collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_645d9624[^"]+"[^>]*></button>)~',
		'<button class="accordion-button bg-default text-bg-default collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_645d9624-58e4-426d-b1a4-1c37d9bbbf5e" aria-expanded="false" aria-controls="collapse_645d9624-58e4-426d-b1a4-1c37d9bbbf5e">E2E Dept FAQ Two</button>',
		$content,
		1
	) ?? $content;

	return preg_replace(
		'~(id="collapse_645d9624[^"]+" class="accordion-collapse collapse "[^>]*><div class="accordion-body[^"]*">\s*)</div>~',
		'$1<p>E2E department accordion panel two.</p></div>',
		$content,
		1
	) ?? $content;
}

/**
 * @param string $content Block markup.
 * @return string
 */
function e2e_homepage_populate_support_accordion( string $content ): string {
	$faq_one_replacement = '<div class="wp-block-mayflower-blocks-collapse accordion-item"><h3 class="accordion-header mb-0" id="heading_a61d3b5e-d8be-4f2f-9001-fcaa57854b83"><button class="accordion-button bg-default text-bg-default" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_a61d3b5e-d8be-4f2f-9001-fcaa57854b83" aria-expanded="true" aria-controls="collapse_a61d3b5e-d8be-4f2f-9001-fcaa57854b83">E2E Support FAQ One</button></h3><div id="collapse_a61d3b5e-d8be-4f2f-9001-fcaa57854b83" class="accordion-collapse collapse show" aria-labelledby="heading_a61d3b5e-d8be-4f2f-9001-fcaa57854b83" data-parent="#accordion_aa2a0840-c4d7-4082-b997-189b97be0aa4" data-bs-parent="#accordion_aa2a0840-c4d7-4082-b997-189b97be0aa4"><div class="accordion-body bg-default text-bg-default"><p>E2E support resources FAQ panel one.</p></div></div></div>';

	$content = preg_replace(
		'~<div class="wp-block-mayflower-blocks-collapse accordion-item"><h3 class="accordion-header mb-0" id="heading_a61d3b5e-d8be-4f2f-9001-fcaa57854b83"><button class="accordion-button bg-default text-bg-default\s+collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_a61d3b5e-d8be-4f2f-9001-fcaa57854b83" aria-expanded="false" aria-controls="collapse_a61d3b5e-d8be-4f2f-9001-fcaa57854b83"></button></h3><div id="collapse_a61d3b5e-d8be-4f2f-9001-fcaa57854b83" class="accordion-collapse collapse\s*" aria-labelledby="heading_a61d3b5e-d8be-4f2f-9001-fcaa57854b83" data-parent="#accordion_aa2a0840-c4d7-4082-b997-189b97be0aa4" data-bs-parent="#accordion_aa2a0840-c4d7-4082-b997-189b97be0aa4"><div class="accordion-body bg-default text-bg-default\s*">\s*</div></div></div>~s',
		$faq_one_replacement,
		$content,
		1
	) ?? $content;

	$content = preg_replace(
		'~(<button class="accordion-button bg-default text-bg-default\s+collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_47ad1881[^"]+"[^>]*></button>)~',
		'<button class="accordion-button bg-default text-bg-default collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_47ad1881-b439-4672-bc89-3093bbd4d664" aria-expanded="false" aria-controls="collapse_47ad1881-b439-4672-bc89-3093bbd4d664">E2E Support FAQ Two</button>',
		$content,
		1
	) ?? $content;

	return preg_replace(
		'~(id="collapse_47ad1881[^"]+" class="accordion-collapse collapse "[^>]*><div class="accordion-body[^"]*">\s*)</div>~',
		'$1<p>E2E support resources FAQ panel two.</p></div>',
		$content,
		1
	) ?? $content;
}

/**
 * Replace pattern homepage summary and Optional Buttons with e2e copy and links.
 *
 * Pattern buttons omit href and set aria-disabled, so seeded pages need real links.
 *
 * @param string $content Block markup.
 * @return string
 */
function e2e_homepage_wire_intro_and_buttons( string $content ): string {
	$content = preg_replace(
		'/"summary":"Mission statement\/service provision overview for this [^"]+"/',
		'"summary":"E2E homepage intro text."',
		$content,
		1
	) ?? $content;

	$content = e2e_homepage_replace_optional_button(
		$content,
		'E2E Homepage Apply',
		'https://example.com/e2e-homepage-apply'
	);

	return e2e_homepage_replace_optional_button(
		$content,
		'E2E Homepage Request Info',
		'https://example.com/e2e-homepage-request-info'
	);
}

/**
 * Replace the next pattern Optional Button with a working Mayflower link.
 *
 * @param string $content     Block markup.
 * @param string $button_text Link text.
 * @param string $button_url  Link href.
 * @return string
 */
function e2e_homepage_replace_optional_button(
	string $content,
	string $button_text,
	string $button_url
): string {
	$attributes = wp_json_encode(
		array(
			'buttonText'   => $button_text,
			'buttonLink'   => $button_url,
			'isBootstrap5' => true,
			'lock'         => array(
				'move'   => false,
				'remove' => false,
			),
		)
	);
	$replacement = '<!-- wp:mayflower-blocks/button ' . $attributes . ' -->' . "\n"
		. '<div class="wp-block-mayflower-blocks-button"><a class="btn btn-primary" href="'
		. esc_url( $button_url ) . '">' . esc_html( $button_text ) . '</a></div>' . "\n"
		. '<!-- /wp:mayflower-blocks/button -->';

	$optional_button = '#<!-- wp:mayflower-blocks/button \{"buttonText":"Optional Button",'
		. '"isBootstrap5":true,"lock":\{"move":false,"remove":false\}\} -->\s*'
		. '<div class="wp-block-mayflower-blocks-button"><a class="btn btn-primary   disabled" '
		. 'aria-disabled="true">Optional Button</a></div>\s*'
		. '<!-- /wp:mayflower-blocks/button -->#';

	return preg_replace( $optional_button, $replacement, $content, 1 ) ?? $content;
}
