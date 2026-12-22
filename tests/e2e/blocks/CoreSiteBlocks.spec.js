import { test, expect } from '../fixtures/test.js';
import { prepareEditorPage } from 'bc-theme-layer-e2e-testing/editor';

const CORE_SITE_BLOCKS = [
	'bc-sitka-spruce/degrees-certificates-section',
	'bc-sitka-spruce/department-feature',
	'bc-sitka-spruce/differentiator-section',
	'bc-sitka-spruce/news-feature-core',
	'bc-sitka-spruce/support-feature',
	'bc-sitka-spruce/template-program-info',
];

test.describe( 'Core-site blocks (editor load only) @desktop-only', () => {
	test.beforeEach( async ( { admin, editor, page } ) => {
		await prepareEditorPage( { admin, editor, page } );
	} );

	for ( const blockName of CORE_SITE_BLOCKS ) {
		test( `inserts ${ blockName } without fatal error`, async ( { editor } ) => {
			await editor.insertBlock( { name: blockName } );
			await expect(
				editor.canvas.locator( `[data-type="${ blockName }"]` )
			).toBeVisible();
		} );
	}

	test( 'inserts differentiator section block', async ( { editor } ) => {
		await editor.insertBlock( { name: 'bc-sitka-spruce/differentiator-section' } );
		await expect(
			editor.canvas.locator(
				'[data-type="bc-sitka-spruce/differentiator-section"]'
			)
		).toBeVisible();
	} );
} );
