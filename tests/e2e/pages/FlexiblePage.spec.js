import { test, expect } from '../fixtures/test.js';
import {
	clickTabcordionControl,
	expectFullPageScreenshot,
	openSharedPage,
	prepareAdjacencyScreenshot,
	runAxeOnSelector,
	visitIntegrationPage,
} from 'bc-theme-layer-e2e-testing/page';
import { settleLocatorForScreenshot } from 'bc-theme-layer-e2e-testing/editor';
import {
	seedChromeVariant,
	seedIntegrationData,
	seedSiteChromeData,
} from '../helpers/wp-cli.js';

let pageUrl;

test.describe( 'Flexible page integration', () => {
	test.beforeAll( () => {
		seedSiteChromeData();
		const seed = seedIntegrationData();
		pageUrl = seed.flexiblePageUrl;
		seedChromeVariant( 'default' );
	} );

	test.describe( 'functional checks', () => {
	test.beforeEach( async ( { page } ) => {
		await visitIntegrationPage( page, pageUrl );
	} );

	test( 'highlights the current page in the sidebar navigation', async ( {
		page,
	} ) => {
		const current = page.locator( '.current_page_item' );
		await expect( current ).toContainText( 'E2E Flexible Page' );
		const sidebar = page.locator( '.nav-sidebar' );
		await expect( sidebar.getByRole( 'link', { name: 'E2E Flexible Page' } ) ).toBeVisible();
		await expect( sidebar.getByRole( 'link', { name: 'E2E Hidden Flexible Sibling' } ) ).toHaveCount( 0 );
	} );

	test( 'shows flexible page intro text and header image', async ( { page } ) => {
		await expect( page.getByText( 'E2E flexible page intro summary.' ) ).toBeVisible();
		await expect( page.locator( '.flexible-page-header-image img' ) ).toBeVisible();
	} );

	test( 'renders narrow content, tabs, and WYSIWYG blocks', async ( {
		page,
	}, testInfo ) => {
		await expect( page.getByText( 'E2E Flexible lead paragraph.' ) ).toBeVisible();
		await expect( page.getByText( 'E2E narrow column warning alert.' ) ).toBeVisible();
		await expect(
			page.getByRole( 'link', { name: 'E2E Narrow Button' } )
		).toBeVisible();
		await expect( page.getByRole( 'heading', { name: 'E2E Tabs Section' } ) ).toBeVisible();
		await expect( page.getByText( 'E2E tabs section intro copy.' ) ).toBeVisible();
		await expect(
			page.getByRole( 'link', { name: 'E2E tabs section link' } )
		).toHaveAttribute( 'href', 'https://example.com/e2e-tabs' );
		await expect(
			page.locator( '#e2e-flex-tabs-section .tabcordion.tabcordion-list' )
		).toBeVisible();

		// Below 769px the first panel stays collapsed until its accordion button is opened.
		if ( testInfo.project.name !== 'desktop' ) {
			await clickTabcordionControl(
				page.getByRole( 'button', { name: 'E2E Tab One' } )
			);
		}

		await expect( page.getByText( 'E2E tab panel one content.' ) ).toBeVisible();
		await expect( page.getByRole( 'heading', { name: 'E2E Flexible Heading' } ) ).toBeVisible();
		await expect( page.getByText( 'E2E shortcode output' ) ).toBeVisible();
		await expect( page.getByText( 'E2E Mayflower alert.' ) ).toBeVisible();
		await expect( page.getByText( 'E2E Mayflower danger alert.' ) ).toBeVisible();
		await expect(
			page.getByRole( 'link', { name: 'E2E Group Button One' } )
		).toBeVisible();
		await expect( page.getByText( 'E2E flexible collapsible panel one.' ) ).toBeVisible();
	} );

	test( 'switches tabcordion panels on desktop', async ( { page }, testInfo ) => {
		if ( testInfo.project.name !== 'desktop' ) {
			testInfo.skip( true, 'Tab list is hidden below the theme md breakpoint (769px).' );
		}

		const tabsSection = page.locator( '#e2e-flex-tabs-section' );
		const tabTwo = tabsSection.getByRole( 'tab', { name: 'E2E Tab Two' } );

		await clickTabcordionControl( tabTwo );

		await expect( tabTwo ).toHaveAttribute( 'aria-selected', 'true' );
		await expect(
			tabsSection.getByText( 'E2E tab panel two content.' )
		).toBeVisible();
	} );

	test( 'opens tabcordion section below the tab breakpoint @viewport @narrow-only', async ( { page } ) => {
		const accordionButton = page.locator( '#e2e-tab-two-acc-header button' );

		await clickTabcordionControl( accordionButton );

		await expect( accordionButton ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( page.getByText( 'E2E tab panel two content.' ) ).toBeVisible();
	} );

	test( 'frontend aria snapshot @aria @desktop-only', async ( { page } ) => {
		await expect( page.locator( '.narrow-content' ) ).toMatchAriaSnapshot( {
			name: 'flexible-page-frontend.yml',
		} );
	} );

	test( 'main content passes axe', async ( { page } ) => {
		const results = await runAxeOnSelector( page, '.narrow-content' );
		expect( results.violations ).toEqual( [] );
	} );
	} );

	test.describe( 'visual snapshots', () => {
		let shared;

		test.beforeAll( async ( { browser }, testInfo ) => {
			shared = await openSharedPage( browser, testInfo );
			await visitIntegrationPage( shared.page, pageUrl );
			await prepareAdjacencyScreenshot( shared.page );
		} );

		test.afterAll( async () => {
			await shared?.context.close();
		} );

		test( 'full page snapshot @visual', async () => {
			await expectFullPageScreenshot( shared.page, 'flexible-page-full.png' );
		} );

		test( 'narrow content snapshot @visual', async () => {
			const narrowContent = shared.page.locator( '.narrow-content' );
			await expect( narrowContent ).toBeVisible();
			await settleLocatorForScreenshot( narrowContent );
			await expect( narrowContent ).toHaveScreenshot(
				'flexible-page-narrow-content.png',
				{ maxDiffPixelRatio: 0.02 }
			);
		} );

		test( 'mayflower row snapshot @visual', async () => {
			const row = shared.page.locator( '.wp-block-mayflower-blocks-row' ).first();
			await expect( row ).toBeVisible();
			await settleLocatorForScreenshot( row );
			await expect( row ).toHaveScreenshot( 'flexible-page-mayflower-row.png', {
				maxDiffPixelRatio: 0.02,
			} );
		} );

		test( 'mayflower panel snapshot @visual', async () => {
			const panel = shared.page
				.locator( '.wp-block-mayflower-blocks-panel' )
				.first();
			await expect( panel ).toBeVisible();
			await settleLocatorForScreenshot( panel );
			await expect( panel ).toHaveScreenshot(
				'flexible-page-mayflower-panel.png',
				{ maxDiffPixelRatio: 0.02 }
			);
		} );

		// Narrow viewports open the first accordion panel. Keep this last so
		// earlier shared-page screenshots still see the default collapsed state.
		test( 'tabs section snapshot @visual', async ( {}, testInfo ) => {
			if ( testInfo.project.name !== 'desktop' ) {
				await clickTabcordionControl(
					shared.page.getByRole( 'button', { name: 'E2E Tab One' } )
				);
			}

			const tabsSection = shared.page.locator(
				'section#e2e-flex-tabs-section.tabs-section-component'
			);
			await expect( tabsSection ).toBeVisible();
			await settleLocatorForScreenshot( tabsSection );
			await expect( tabsSection ).toHaveScreenshot(
				'flexible-page-tabs-section.png',
				{
					maxDiffPixelRatio: 0.02,
				}
			);
		} );
	} );
} );
