/**
 * Playwright config extending the shared e2e library.
 *
 * Sitka visual baselines are captured at 1280×800, overriding the shared config.
 */
import sharedConfig from 'bc-theme-layer-e2e-testing/playwright-config';

/** Tablet and mobile stay shared. */
const SITKA_DESKTOP_VIEWPORT = { width: 1280, height: 800 };

/**
 * @param {import('@playwright/test').PlaywrightTestProject} project
 * @return {import('@playwright/test').PlaywrightTestProject}
 */
function withSitkaDesktopViewport( project ) {
	if ( project.name !== 'desktop' ) {
		return project;
	}

	return {
		...project,
		use: {
			...project.use,
			viewport: SITKA_DESKTOP_VIEWPORT,
		},
	};
}

export default {
	...sharedConfig,
	projects: ( sharedConfig.projects ?? [] ).map( withSitkaDesktopViewport ),
};
