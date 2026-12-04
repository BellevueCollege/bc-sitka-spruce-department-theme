<?php
/**
 * Boots WordPress so the link-button tests can save and render real blocks.
 *
 * Set WP_ROOT to a WordPress 7.0 or newer multisite install that has ACF Pro
 * active and this theme installed. The theme's composer dependencies must
 * already be installed.
 */

declare(strict_types=1);

$wordpress_root = getenv('WP_ROOT');
if (!is_string($wordpress_root) || !is_file($wordpress_root . '/wp-load.php')) {
    fwrite(STDERR, "Set WP_ROOT to a WordPress install before running these tests.\n");
    exit(1);
}

$theme_directory = dirname(__DIR__);
prepare_theme_assets($theme_directory);

$_SERVER['SERVER_NAME'] = 'department.test';
$_SERVER['HTTP_HOST'] = 'department.test';

require $wordpress_root . '/wp-load.php';

if (!function_exists('acf_get_field') || !class_exists(Timber\Timber::class)) {
    fwrite(STDERR, "WordPress loaded without ACF Pro or Timber.\n");
    exit(1);
}

/**
 * The theme registers blocks and reads asset manifests from the build directory.
 *
 * @param string $theme_directory Absolute path to the theme.
 */
function prepare_theme_assets(string $theme_directory): void
{
    $asset_stub = "<?php return array('dependencies' => array(), 'version' => '1');\n";
    $asset_files = array(
        'assets/dist/css/bootstrap.asset.php',
        'assets/dist/css/main.asset.php',
        'assets/dist/js/main.asset.php',
        'assets/dist/js/a11y-warnings.asset.php',
        'assets/dist/js/editor.asset.php',
        'assets/dist/css/blocks/nav.asset.php',
        'assets/dist/css/blocks/tabs.asset.php',
        'assets/dist/css/blocks/table.asset.php',
        'assets/dist/css/blocks/tablepress.asset.php',
        'assets/dist/css/blocks/alert.asset.php',
        'assets/dist/css/blocks/tabcordion-list.asset.php',
        'assets/dist/css/blocks/quote.asset.php',
        'assets/dist/css/blocks/bs-forms.asset.php',
        'assets/dist/css/blocks/lmc-search.asset.php',
    );
    foreach ($asset_files as $relative_path) {
        $path = $theme_directory . '/' . $relative_path;
        if (!is_file($path)) {
            $directory = dirname($path);
            if (!is_dir($directory)) {
                mkdir($directory, 0777, true);
            }
            file_put_contents($path, $asset_stub);
        }
    }

    $block_files = glob($theme_directory . '/src/blocks/*/block.json') ?: array();
    $nested_block_files = glob($theme_directory . '/src/blocks/*/*/block.json') ?: array();
    foreach (array_merge($block_files, $nested_block_files) as $source) {
        $relative = substr($source, strlen($theme_directory . '/src/blocks/'));
        $destination = $theme_directory . '/assets/dist/blocks/' . $relative;
        $directory = dirname($destination);
        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        if (!is_file($destination)) {
            copy($source, $destination);
        }
    }
}
