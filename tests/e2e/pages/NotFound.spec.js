import { test, expect } from '../fixtures/test.js';
import {
	expectFullPageScreenshot,
	runAxeOnSelector,
	visitIntegrationPage,
} from '../helpers/page-integration.js';
import { skipDuplicateBlockViewport } from '../helpers/viewports.js';
import { seedIntegrationData, seedSiteChromeData } from '../helpers/wp-cli.js';

let blogIndexUrl;

test.describe( '404 page integration', () => {
	test.beforeAll( () => {
		seedSiteChromeData();
		blogIndexUrl = seedIntegrationData().blogIndexUrl;
	} );

	test.beforeEach( async ( { page } ) => {
		await page.goto( '/this-e2e-url-does-not-exist/' );
		await page.locator( '#header-wrapper' ).waitFor( { state: 'visible' } );
	} );

	test( 'renders the error page inside site chrome', async ( { page } ) => {
		await expect( page.locator( 'footer.footer' ) ).toBeVisible();
		await expect(
			page.getByRole( 'heading', { name: '404 Error: Page Not Found' } )
		).toBeVisible();
	} );

	test( 'returns 404 for WordPress search on home and the blog index', async ( { page } ) => {
		await page.goto( './?s=e2e' );
		await expect(
			page.getByRole( 'heading', { name: '404 Error: Page Not Found' } )
		).toBeVisible();

		const blogSearchUrl = new URL( blogIndexUrl );
		blogSearchUrl.searchParams.set( 's', 'e2e' );
		await visitIntegrationPage( page, blogSearchUrl.toString() );
		await expect(
			page.getByRole( 'heading', { name: '404 Error: Page Not Found' } )
		).toBeVisible();
	} );

	test( 'frontend aria snapshot @aria', async ( { page }, testInfo ) => {
		skipDuplicateBlockViewport( testInfo );
		await expect( page.locator( 'body' ) ).toMatchAriaSnapshot( {
			name: 'not-found-frontend.yml',
		} );
	} );

	test( 'main content passes axe', async ( { page } ) => {
		const results = await runAxeOnSelector( page, '.flexible-page .container-xl' );
		expect( results.violations ).toEqual( [] );
	} );

	test( 'full page snapshot @visual', async ( { page } ) => {
		await expectFullPageScreenshot( page, 'not-found-full.png' );
	} );
} );
