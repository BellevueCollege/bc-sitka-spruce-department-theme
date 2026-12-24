import {
	runE2eCli,
	seedIntegrationData as seedSharedIntegrationData,
	THEME_PATH,
} from 'bc-theme-layer-e2e-testing/wp-cli';

export {
	runE2eCli,
	seedBlockFrontendPages,
	seedCoreSiteData,
	seedIntegrationData,
	seedSiteChromeData,
	THEME_PATH,
	THEME_SLUG,
	uploadTestImage,
	warmE2eSeedCachesFromDatabase,
} from 'bc-theme-layer-e2e-testing/wp-cli';

let cachedPostsFeatureSeed = null;
let cachedChromeVariantKey = null;
let cachedChromeVariantResult = null;

/**
 * Seed categories and posts for Posts Feature e2e tests.
 *
 * @return {unknown}
 */
export function seedPostsFeatureData() {
	if ( cachedPostsFeatureSeed ) {
		return cachedPostsFeatureSeed;
	}

	const result = runE2eCli(
		`wp eval-file ${ THEME_PATH }/tests/fixtures/seed-posts-feature.php`
	);
	cachedPostsFeatureSeed = JSON.parse( result );
	return cachedPostsFeatureSeed;
}

/**
 * Set which homepage is the static front page for integration tests.
 *
 * @param {'dept'|'div'|'suppt'} variant
 * @return {{ siteType: string, pageUrl: string }}
 */
export function applyHomepageVariant( variant ) {
	seedSharedIntegrationData();
	const result = runE2eCli(
		`wp eval "require '${ THEME_PATH }/tests/fixtures/e2e-homepage-variant.php'; echo wp_json_encode( e2e_apply_homepage_variant( '${ variant }' ) );"`
	);
	return JSON.parse( result );
}

/**
 * Toggle location and hours site options for homepage integration tests.
 *
 * @param {boolean} enabled Whether the location card is shown.
 */
export function applyLocationAndHours( enabled ) {
	runE2eCli(
		`wp eval "require WP_CONTENT_DIR . '/bc-e2e-library/php/bootstrap.php'; require '${ THEME_PATH }/tests/fixtures/e2e-seed-shared.php'; e2e_apply_location_and_hours( ${ enabled ? 'true' : 'false' }, (int) e2e_import_hero_attachment() ); echo wp_json_encode( array( 'enabled' => ${ enabled ? 'true' : 'false' } ) );"`
	);
}

/**
 * Configure header/footer ACF options for a chrome variant test.
 *
 * @param {'default'|'notice'|'sock'|'emailFooter'|'ga'} variant
 * @return {{ variant: string, pageUrl: string }}
 */
export function seedChromeVariant( variant ) {
	if ( cachedChromeVariantKey === variant && cachedChromeVariantResult ) {
		return cachedChromeVariantResult;
	}

	const result = runE2eCli(
		`wp eval "require '${ THEME_PATH }/tests/fixtures/seed-chrome-variants.php'; echo wp_json_encode( e2e_chrome_variant_seed( '${ variant }' ) );"`
	);
	const parsed = JSON.parse( result );
	cachedChromeVariantKey = variant;
	cachedChromeVariantResult = parsed;
	return parsed;
}
