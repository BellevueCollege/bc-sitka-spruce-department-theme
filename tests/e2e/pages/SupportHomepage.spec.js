import { test, expect } from '../fixtures/test.js';
import {
	expectFullPageScreenshot,
	runAxeOnSelector,
	visitIntegrationPage,
} from '../helpers/page-integration.js';
import { skipDuplicateBlockViewport } from '../helpers/viewports.js';
import {
	applyHomepageVariant,
	applyLocationAndHours,
	seedIntegrationData,
	seedSiteChromeData,
} from '../helpers/wp-cli.js';

let pageUrl;
let noHeroUrl;

test.describe( 'Support homepage integration', () => {
	test.beforeAll( () => {
		seedSiteChromeData();
		const integration = seedIntegrationData();
		applyLocationAndHours( true );
		pageUrl = applyHomepageVariant( 'suppt' ).pageUrl;
		noHeroUrl = integration.homepages.suppt.withoutHero;
	} );

	test.beforeEach( async ( { page } ) => {
		await visitIntegrationPage( page, pageUrl );
	} );

	test( 'renders support sections in order', async ( { page } ) => {
		const main = page.locator( 'main, .site-content, #content' ).first();
		await expect( main.getByRole( 'heading', { name: /Student Support Homepage/i } ) ).toBeVisible();
		await expect( main.getByRole( 'heading', { name: 'Our Services' } ) ).toBeVisible();
		await expect( main.getByText( 'Featured Experience' ) ).toBeVisible();
		await expect( main.getByText( 'Checkerboards Headline' ) ).toBeVisible();
		await expect( main.getByRole( 'heading', { name: 'Resources/FAQs' } ) ).toBeVisible();
		await expect( main.getByRole( 'heading', { name: 'Support Section' } ) ).toBeVisible();
		await expect( main.getByRole( 'heading', { name: 'Specialized Resources and Support' } ) ).toBeVisible();
		await expect( main.getByRole( 'heading', { name: 'News Section' } ) ).toBeVisible();
		await expect( main.getByRole( 'heading', { name: /Why \[X\] at Bellevue College/i } ) ).toBeVisible();
	} );

	test( 'shows hero, location sidebar, and testimonial image', async ( { page } ) => {
		const main = page.locator( 'main, .site-content, #content' ).first();
		await expect( main.locator( '.hero img' ).first() ).toBeVisible();
		await expect( main.getByText( 'E2E homepage intro text.' ) ).toBeVisible();
		await expect( main.getByRole( 'link', { name: 'E2E Homepage Apply' } ) ).toBeVisible();
		await expect( main.getByRole( 'link', { name: 'E2E Homepage Request Info' } ) ).toBeVisible();
		await expect( page.locator( '.location-and-hours' ) ).toBeVisible();
		await expect( page.locator( '.testimonial-section img' ).first() ).toBeVisible();
		await expect( page.getByText( 'E2E Testimonial Author' ) ).toBeVisible();
		await expect( page.getByText( 'E2E testimonial quote.' ) ).toBeVisible();
		await expect( page.getByRole( 'link', { name: 'E2E Testimonial CTA' } ) ).toBeVisible();
	} );

	test( 'no-hero sibling page omits hero image', async ( { page } ) => {
		await visitIntegrationPage( page, noHeroUrl );
		await expect( page.locator( 'main .hero img' ) ).toHaveCount( 0 );
	} );

	test( 'renders seeded dynamic block content', async ( { page }, testInfo ) => {
		const main = page.locator( 'main, .site-content, #content' ).first();
		await expect( main.getByRole( 'heading', { name: 'E2E Listing Item One' } ) ).toBeVisible();
		await expect( main.getByRole( 'link', { name: 'E2E Listing Link' } ) ).toBeVisible();
		await expect( main.getByRole( 'link', { name: 'E2E Listing Button' } ) ).toBeVisible();
		await expect( main.getByText( 'E2E support resources FAQ panel one.' ) ).toBeVisible();
		await expect( main.getByRole( 'heading', { name: 'E2E Checkerboard One' } ) ).toBeVisible();
		await expect( main.getByText( 'E2E checkerboard video caption.' ) ).toBeVisible();
		await expect( main.getByRole( 'link', { name: 'E2E Checkerboard Link' } ) ).toBeVisible();
		await expect( main.getByRole( 'link', { name: /Ada Lovelace/i } ).first() ).toBeVisible();
		await expect( main.getByText( 'No employees found!' ) ).toHaveCount( 0 );
		await expect( main.getByText( 'E2E organization summary for department feature.' ) ).toBeVisible();
		await expect( main.getByRole( 'link', { name: 'E2E Core Organization' } ) ).toBeVisible();
		await expect( main.getByText( 'E2E student service' ) ).toBeVisible();

		if ( testInfo.project.name === 'desktop' ) {
			await expect( main.getByRole( 'heading', { name: 'E2E Support Tab' } ) ).toBeVisible();
			await expect( main.getByText( 'E2E support tab summary content.' ) ).toBeVisible();
			await expect( main.getByRole( 'link', { name: 'E2E Core News Story Two' } ) ).toBeVisible();
			await expect( main.getByRole( 'link', { name: 'E2E Core News Story Three' } ) ).toBeVisible();
			await expect( main.getByRole( 'link', { name: 'E2E Core News Story Four' } ) ).toBeVisible();
		}
	} );

	test( 'frontend aria snapshot @aria', async ( { page }, testInfo ) => {
		skipDuplicateBlockViewport( testInfo );
		await visitIntegrationPage( page, applyHomepageVariant( 'suppt' ).pageUrl );
		await expect( page.locator( 'body' ) ).toMatchAriaSnapshot( {
			name: 'support-homepage-frontend.yml',
		} );
	} );

	test( 'main content passes axe', async ( { page } ) => {
		const results = await runAxeOnSelector( page, '.testimonial-section-wrapper, .testimonial-section' );
		expect( results.violations ).toEqual( [] );
	} );

	test( 'does not scroll horizontally on narrow viewports @viewport', async ( { page } ) => {
		const overflow = await page.evaluate(
			() => document.documentElement.scrollWidth - document.documentElement.clientWidth
		);
		expect( overflow ).toBeLessThanOrEqual( 1 );
	} );

	test( 'full page snapshot @visual', async ( { page } ) => {
		await expectFullPageScreenshot( page, 'support-homepage-full.png' );
	} );
} );
