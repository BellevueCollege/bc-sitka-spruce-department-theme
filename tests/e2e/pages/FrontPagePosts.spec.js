import { test, expect } from '../fixtures/test.js';
import { settleLocatorForScreenshot } from '../helpers/editor.js';
import {
	clickTabcordionControl,
	expectFullPageScreenshot,
	runAxeOnSelector,
	visitIntegrationPage,
} from '../helpers/page-integration.js';
import { skipDuplicateBlockViewport } from '../helpers/viewports.js';
import {
	applyPostsAsFrontPage,
	restoreStaticFrontPage,
	seedChromeVariant,
	seedPostsFeatureData,
	seedSiteChromeData,
} from '../helpers/wp-cli.js';

let homeUrl;
let introHeading;
let introBody;
let postsSeed;
let samplePostTitle;

test.describe( 'Front page posts integration', () => {
	test.beforeAll( () => {
		seedSiteChromeData();
		seedChromeVariant( 'default' );
		postsSeed = seedPostsFeatureData();
		const frontPage = applyPostsAsFrontPage( true );
		homeUrl = frontPage.homeUrl;
		introHeading = frontPage.introHeading;
		introBody = frontPage.introBody;
		samplePostTitle = postsSeed.listPostTitles[ 0 ];
	} );

	// Leave show_on_front=page so Blog and static homepage specs stay valid.
	test.afterAll( () => {
		restoreStaticFrontPage();
	} );

	test.beforeEach( async ( { page } ) => {
		await visitIntegrationPage( page, homeUrl );
	} );

	test( 'renders posts homepage shell instead of blog flexible page', async ( { page } ) => {
		await expect( page.locator( '.homepage-intro-posts' ) ).toBeVisible();
		await expect( page.locator( '.flexible-page' ) ).toHaveCount( 0 );
	} );

	test( 'shows ACF post homepage intro card', async ( { page } ) => {
		const introCard = page.locator( '.homepage-intro-card' );
		await expect( introCard ).toBeVisible();
		await expect( introCard.getByRole( 'heading', { name: introHeading } ) ).toBeVisible();
		await expect( introCard.getByText( introBody ) ).toBeVisible();
	} );

	test( 'lists seeded posts', async ( { page } ) => {
		await expect( page.getByRole( 'link', { name: samplePostTitle } ).first() ).toBeVisible();
	} );

	test( 'shows category filter and pagination chrome', async ( { page } ) => {
		await expect( page.locator( '#post-category-filter' ) ).toBeVisible();
		await expect( page.locator( '#sitka-pagination-post-listing' ) ).toBeVisible();
	} );

	test( 'post filter accordion collapses below md @viewport', async ( { page }, testInfo ) => {
		if ( testInfo.project.name === 'desktop' ) {
			testInfo.skip( true, 'Desktop filter chrome is covered without accordion toggle.' );
		}

		// Tablet is 768px; with a scrollbar the layout width stays under Bootstrap md,
		// so the accordion toggle remains visible on both tablet and mobile projects.
		const toggle = page.locator( '#post-filter-sidebar .accordion-button' );
		const dateFilter = page.locator( '#post-date-filter' );

		await expect( toggle ).toBeVisible();
		await expect( dateFilter ).toBeHidden();
		await clickTabcordionControl( toggle );
		await expect( toggle ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( dateFilter ).toBeVisible();
		await expect( page.locator( '#post-category-filter' ) ).toBeVisible();
	} );

	test( 'frontend aria snapshot @aria', async ( { page }, testInfo ) => {
		skipDuplicateBlockViewport( testInfo );
		await expect( page.locator( 'body' ) ).toMatchAriaSnapshot( {
			name: 'front-page-posts-frontend.yml',
		} );
	} );

	test( 'main content passes axe', async ( { page } ) => {
		const results = await runAxeOnSelector( page, '.homepage-intro-posts' );
		expect( results.violations ).toEqual( [] );
	} );

	test( 'full page snapshot @visual', async ( { page } ) => {
		await expectFullPageScreenshot( page, 'front-page-posts-full.png' );
	} );

	test( 'post filter accordion expanded snapshot @visual', async ( { page }, testInfo ) => {
		if ( testInfo.project.name !== 'mobile' ) {
			testInfo.skip( true, 'Expanded filter accordion baseline is mobile-only.' );
		}

		const sidebar = page.locator( '#post-filter-sidebar' );
		const toggle = sidebar.locator( '.accordion-button' );

		await clickTabcordionControl( toggle );
		await expect( toggle ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( page.locator( '#post-date-filter' ) ).toBeVisible();

		await settleLocatorForScreenshot( sidebar );
		await expect( sidebar ).toHaveScreenshot( 'front-page-posts-filter-expanded.png', {
			maxDiffPixelRatio: 0.02,
		} );
	} );

	test.describe( 'without intro', () => {
		test.beforeAll( () => {
			applyPostsAsFrontPage( false );
		} );

		test.afterAll( () => {
			applyPostsAsFrontPage( true );
		} );

		test( 'hides intro card when intro fields are empty', async ( { page } ) => {
			await expect( page.locator( '.homepage-intro-posts' ) ).toBeVisible();
			await expect( page.locator( '.homepage-intro-card' ) ).toHaveCount( 0 );
		} );
	} );
} );
