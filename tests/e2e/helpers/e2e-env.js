import path from 'path';

/** WordPress wp-env e2e port (must match `.wp-env.e2e.json` and the e2e mu-plugin). */
export const E2E_WP_PORT = 8889;

/**
 * PHP image for the wp-env WordPress container (Docker).
 * Not the same as Azure hosted-agent PHP for `composer install` (`build-base` phpVersion, currently 8.3).
 */
export const E2E_WP_ENV_PHP_VERSION = '8.5';

export const WP_ENV_E2E_CONFIG = '.wp-env.e2e.json';

/** Generated WP-CLI steps for host after-start seeding (see run-wp-env-after-start.mjs). */
export const WP_ENV_E2E_AFTER_START_PLAN = '.wp-env.e2e.after-start.json';

/** Playwright webServer waits for this line in start-wp-env-e2e.mjs stdout. */
export const WP_ENV_E2E_READY_LOG = '[e2e] wp-env e2e ready';

/** Department subsite slug in the e2e multisite network. */
export const E2E_SUBSITE_SLUG = 'e2e-dept';

/**
 * Network main site base URL (blog 1, no path).
 *
 * @return {string}
 */
export function getMainSiteBaseUrl() {
	if ( process.env.WP_BASE_URL ) {
		try {
			const parsed = new URL( process.env.WP_BASE_URL );
			const port = parsed.port || String( E2E_WP_PORT );
			return `${ parsed.protocol }//${ parsed.hostname }:${ port }`;
		} catch {
			// fall through
		}
	}

	return `http://127.0.0.1:${ E2E_WP_PORT }`;
}

/**
 * Sitka department subsite base URL (Playwright default).
 *
 * @return {string}
 */
export function getSubsiteBaseUrl() {
	return `${ getMainSiteBaseUrl() }/${ E2E_SUBSITE_SLUG }`;
}

/**
 * Base URL for host-side Playwright runs and WP-CLI seeding on the subsite.
 *
 * @return {string}
 */
export function getHostE2eBaseUrl() {
	if ( process.env.WP_BASE_URL ) {
		return process.env.WP_BASE_URL.replace( /\/$/, '' );
	}

	return getSubsiteBaseUrl();
}

/**
 * Playwright baseURL must end with `/` so relative paths stay on the subsite.
 *
 * @return {string}
 */
export function getPlaywrightBaseUrl() {
	return `${ getHostE2eBaseUrl() }/`;
}

/**
 * Resolve a path relative to the e2e subsite (optionally under another origin).
 *
 * @param {string} relativePath Path without a leading slash (e.g. `wp-admin/`).
 * @param {string} [originOverride] Optional origin (LambdaTest tunnel host).
 * @return {string}
 */
export function resolveSubsiteUrl( relativePath, originOverride ) {
	const resolved = new URL( relativePath, getPlaywrightBaseUrl() );

	if ( originOverride ) {
		const overrideOrigin = new URL( originOverride );
		resolved.protocol = overrideOrigin.protocol;
		resolved.hostname = overrideOrigin.hostname;
		resolved.port = overrideOrigin.port;
	}

	return resolved.href;
}

/**
 * Port parsed from WP_BASE_URL when set.
 *
 * @return {number}
 */
export function getE2ePort() {
	if ( process.env.WP_BASE_URL ) {
		try {
			const port = new URL( process.env.WP_BASE_URL ).port;
			if ( port ) {
				return Number.parseInt( port, 10 );
			}
		} catch {
			// keep default port
		}
	}

	return E2E_WP_PORT;
}

/**
 * Whether the current process is running in a CI pipeline (GitHub Actions, Azure DevOps, etc.).
 *
 * Azure Pipelines sets TF_BUILD but not CI; GitHub Actions sets CI=true.
 *
 * @return {boolean}
 */
export function isCiEnvironment() {
	if ( process.env.CI === 'false' || process.env.CI === '0' ) {
		return false;
	}

	return Boolean( process.env.CI ) || process.env.TF_BUILD === 'True';
}

/**
 * When true, e2e plugin resolution ignores local path overrides (env path vars and
 * plugins.local.json) so CI and baseline-update runs match catalog release zips.
 *
 * @return {boolean}
 */
export function isStrictE2ePluginResolution() {
	return isCiEnvironment() || process.env.E2E_STRICT_PLUGINS === '1';
}

/** MariaDB image pulled by @wordpress/env Docker compose (see build-docker-compose-config.js). */
export const WP_ENV_MARIADB_IMAGE = 'mariadb:lts';

/**
 * Absolute path to the wp-env CLI entry script (Node, not the `.bin` shim).
 *
 * @param {string} projectRoot Repository root containing `node_modules`.
 * @return {string}
 */
export function resolveWpEnvNodeEntryPath( projectRoot ) {
	return path.join(
		projectRoot,
		'node_modules',
		'@wordpress',
		'env',
		'bin',
		'wp-env'
	);
}

/**
 * Absolute path to the wp-env `.bin` shim for shell-based `execSync` calls.
 *
 * @param {string} projectRoot Repository root containing `node_modules`.
 * @return {string}
 */
export function resolveWpEnvCliPath( projectRoot ) {
	const binaryName =
		process.platform === 'win32' ? 'wp-env.cmd' : 'wp-env';

	return path.join( projectRoot, 'node_modules', '.bin', binaryName );
}

/**
 * Quote a WP-CLI argument for the host shell (`cmd.exe` on Windows, POSIX sh elsewhere).
 *
 * @param {string} value
 * @return {string}
 */
export function formatWpCliShellArgument( value ) {
	const stringValue = String( value );

	if ( process.platform === 'win32' ) {
		return `"${ stringValue.replace( /"/g, '""' ) }"`;
	}

	return `'${ stringValue.replace( /'/g, "'\\''" ) }'`;
}

/**
 * `wp rewrite structure` argument for Day and name permalinks, quoted for the host shell.
 *
 * Matches production Permalink Settings (`/%year%/%monthnum%/%day%/%postname%/`).
 * Bash treats single quotes literally around the value; cmd.exe does not, so quotes
 * would be stored inside WordPress `permalink_structure` on Windows.
 *
 * @return {string}
 */
export function formatE2eRewriteStructureForHostShell() {
	const structure = '/%year%/%monthnum%/%day%/%postname%/';

	if ( process.platform === 'win32' ) {
		return structure;
	}

	return `'${ structure }'`;
}
