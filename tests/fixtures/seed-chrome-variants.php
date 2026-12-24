<?php
/**
 * Seed ACF options for extended header/footer e2e states.
 *
 * @package BcSitkaSpruce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once WP_CONTENT_DIR . '/bc-e2e-library/php/bootstrap.php';

require_once __DIR__ . '/e2e-seed-shared.php';

/**
 * @param string $variant default|notice|sock|emailFooter|ga.
 */
function e2e_apply_chrome_variant( string $variant ): void {
	if ( ! function_exists( 'update_field' ) ) {
		return;
	}

	update_field( 'display_notice', 0, 'option' );
	update_field( 'sitewide_notice_text', '', 'option' );
	update_field( 'display_location_card', 0, 'option' );
	update_field( 'footer_contact_method', 'phone', 'option' );
	update_field( 'phone', '425-564-1000', 'option' );
	update_field( 'footer_email', '', 'option' );
	update_field( 'ga_id', '', 'option' );
	// Sock is opt-in. Clear it so a previous sock variant cannot leak into later specs.
	update_field(
		'standard_sock',
		array(
			'cta' => array(),
		),
		'option'
	);

	if ( $variant === 'notice' ) {
		update_field( 'display_notice', 1, 'option' );
		update_field( 'sitewide_notice_text', e2e_wysiwyg_plain_text( 'E2E sitewide notice message.' ), 'option' );
	}

	if ( $variant === 'sock' ) {
		update_field(
			'standard_sock',
			array(
				'cta' => array(
					array(
						'headline'        => 'E2E Sock CTA',
						'additional_text' => 'E2E sock supporting text.',
						'buttons'         => array(
							array(
								'button' => array(
									'title'  => 'E2E Sock Button',
									'url'    => 'https://example.com/e2e-sock-button',
									'target' => '',
								),
							),
						),
					),
				),
			),
			'option'
		);
		// Hours and the location photo are part of the committed sock screenshot.
		// Set them here so the shot does not depend on an earlier spec leaving them in options.
		e2e_apply_location_and_hours( true, (int) e2e_import_hero_attachment() );
	}

	if ( $variant === 'emailFooter' ) {
		update_field( 'footer_contact_method', 'email', 'option' );
		update_field( 'footer_email', 'e2e-footer@example.com', 'option' );
		update_field( 'phone', '', 'option' );
	}

	if ( $variant === 'ga' ) {
		update_field( 'ga_id', 'G-E2ESITKA', 'option' );
	}
}

/**
 * @param string $variant Chrome variant key.
 * @return array{variant: string, pageUrl: string}
 */
function e2e_chrome_variant_seed( string $variant ): array {
	e2e_apply_chrome_variant( $variant );
	$page = e2e_get_post_by_title( 'E2E Site Chrome', 'page' );

	return array(
		'variant' => $variant,
		'pageUrl' => $page ? get_permalink( $page ) : '',
	);
}
