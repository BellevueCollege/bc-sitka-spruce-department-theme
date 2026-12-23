import { Editor } from '@wordpress/e2e-test-utils-playwright';
import { test, expect } from '../fixtures/test.js';
import { prepareEditorPage } from 'bc-theme-layer-e2e-testing/editor';
import { openSharedPage } from 'bc-theme-layer-e2e-testing/page';

const CORE_SITE_BLOCKS = [
	'bc-sitka-spruce/degrees-certificates-section',
	'bc-sitka-spruce/department-feature',
	'bc-sitka-spruce/differentiator-section',
	'bc-sitka-spruce/news-feature-core',
	'bc-sitka-spruce/support-feature',
	'bc-sitka-spruce/template-program-info',
];

test.describe( 'Core-site blocks (editor load only) @desktop-only', () => {
	let shared;
	let editor;

	test.beforeAll( async ( { browser }, testInfo ) => {
		shared = await openSharedPage( browser, testInfo );
		editor = new Editor( { page: shared.page } );
		await prepareEditorPage( { editor, page: shared.page } );
	} );

	test.beforeEach( async () => {
		await shared.page.evaluate( () =>
			window.wp.data.dispatch( 'core/block-editor' ).resetBlocks( [] )
		);
	} );

	test.afterAll( async () => {
		await shared?.context.close();
	} );

	for ( const blockName of CORE_SITE_BLOCKS ) {
		test( `inserts ${ blockName } without fatal error`, async () => {
			await editor.insertBlock( { name: blockName } );
			await expect(
				editor.canvas.locator( `[data-type="${ blockName }"]` )
			).toBeVisible();
		} );
	}

	test( 'inserts differentiator section block', async () => {
		await editor.insertBlock( { name: 'bc-sitka-spruce/differentiator-section' } );
		await expect(
			editor.canvas.locator(
				'[data-type="bc-sitka-spruce/differentiator-section"]'
			)
		).toBeVisible();
	} );
} );
