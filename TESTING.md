## WordPress Theme Unit Testing (Theme-only)

First copy the wordpress-develop tests folder in the public folder i.e., sibling to wp-content

This guide shows how to set up and run unit tests for a WordPress theme entirely inside the theme’s `tests/` directory (no changes to the root WordPress repo).

### 1) Folder layout

wp-content/themes/your-theme/
├── functions.php
├── includes/
├── templates/
└── tests/
├── bootstrap.php
├── phpunit.xml.dist
├── composer.json
├── .gitignore
├── TESTING.md ← this file
├── test-functions.php
├── test-customizer.php
└── test-templates.php

### 2) Dependencies (Composer)

`tests/composer.json`
```json
{
  "require-dev": {
    "yoast/phpunit-polyfills": "^4.0",
    "phpunit/phpunit": "^9.0"
  },
  "autoload": {
    "psr-4": { "YourTheme\\": "." }
  },
  "scripts": {
    "test": "phpunit",
    "test-coverage": "XDEBUG_MODE=coverage phpunit"
  }
}
```

Install:
```bash
cd wp-content/themes/your-theme/tests
composer install
```

### 3) PHPUnit config

`tests/phpunit.xml.dist`
```xml
<?xml version="1.0"?>
<phpunit bootstrap="bootstrap.php" colors="true" stopOnFailure="false" verbose="true">
  <php>
    <!-- Point to the WP core tests library already present in the project -->
    <env name="WP_TESTS_DIR" value="/absolute/path/to/wordpress/tests/phpunit" />
  </php>

  <testsuites>
    <testsuite name="Theme">
      <directory prefix="test-" suffix=".php">./</directory>
    </testsuite>
  </testsuites>

  <logging>
    <log type="coverage-html" target="coverage/"/>
    <!-- Optional: <log type="coverage-clover" target="coverage/clover.xml"/> -->
  </logging>
</phpunit>
```

Tip: If you see a schema warning, update:
```bash
./vendor/bin/phpunit --migrate-configuration
```

### 4) Bootstrap

Key tasks:
- Ensure the tests DB exists.
- Tell the WP tests runtime where your actual themes live.
- Force your theme active.
- Avoid manually including `functions.php` to prevent redeclare errors.

`tests/bootstrap.php` (minimal essentials)
```php
<?php
$_tests_dir = getenv('WP_TESTS_DIR') ?: '/tmp/wordpress-tests-lib';


// Ensure test DB exists using values from wp-tests-config.php.
if ( file_exists($_tests_dir . '/wp-tests-config.php') ) {
  require $_tests_dir . '/wp-tests-config.php';
  $host = DB_HOST;
  $port = null; $socket = null;
  if ( substr(DB_HOST, 0, 1) === '/' ) { $host = 'localhost'; $socket = DB_HOST; }
  elseif ( strpos(DB_HOST, ':') !== false ) { list($host,$port) = explode(':', DB_HOST, 2); $port = (int)$port; }
  $mysqli = mysqli_init();
  if ($socket) { @mysqli_real_connect($mysqli, $host, DB_USER, DB_PASSWORD, null, null, $socket); }
  else { @mysqli_real_connect($mysqli, $host, DB_USER, DB_PASSWORD, null, $port ?: 3306); }
  if ($mysqli) { @mysqli_query($mysqli, 'CREATE DATABASE IF NOT EXISTS `'.DB_NAME.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'); mysqli_close($mysqli); }
}

// If WordPress tests don't exist, download and install them
if (!file_exists($_tests_dir . '/includes/functions.php')) {
    echo "WordPress test library not found. Installing...\n";
    
    // Create temporary directory
    $tmp_dir = sys_get_temp_dir() . '/wordpress-tests-lib-' . uniqid();
    mkdir($tmp_dir);
    
    // Download WordPress test library
    $wp_tests_url = 'https://github.com/WordPress/wordpress-develop/archive/refs/heads/trunk.zip';
    $zip_file = $tmp_dir . '/wp-tests.zip';
    
    if (function_exists('curl_init')) {
        $ch = curl_init($wp_tests_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        $content = curl_exec($ch);
        curl_close($ch);
        file_put_contents($zip_file, $content);
    }
    
    // Extract and move tests
    $zip = new ZipArchive;
    if ($zip->open($zip_file) === TRUE) {
        $zip->extractTo($tmp_dir);
        $zip->close();
        
        // Move tests to expected location
        rename($tmp_dir . '/wordpress-develop-trunk/tests/phpunit', $_tests_dir);
        
        // Cleanup
        unlink($zip_file);
        rmdir($tmp_dir);
    }
    
    echo "WordPress test library installed to: {$_tests_dir}\n";
}

require_once $_tests_dir . '/includes/functions.php';

// Point WP test runtime to real themes dir and force theme active.
$theme_root = dirname(dirname(__DIR__)); // .../wp-content/themes
tests_add_filter('theme_root', fn() => $theme_root);
tests_add_filter('stylesheet_root', fn() => $theme_root);
tests_add_filter('template_root', fn() => $theme_root);
tests_add_filter('pre_option_stylesheet', fn() => 'your-theme');
tests_add_filter('pre_option_template', fn() => 'your-theme');

require $_tests_dir . '/includes/bootstrap.php';

if ( function_exists('register_theme_directory') ) {
  register_theme_directory($theme_root);
}
switch_theme('your-theme');
```

### 5) Writing tests (examples)

- Place tests as `tests/test-*.php`
- Extend `WP_UnitTestCase`
- Activate your theme in `setUp()` if needed: `switch_theme('your-theme');`

A) Theme bootstrap and supports
```php
<?php
class Test_Theme_Functions extends WP_UnitTestCase {
  public function setUp(): void { parent::setUp(); switch_theme('your-theme'); }

  public function test_theme_bootstraps() {
    $this->assertTrue(class_exists('\\YourTheme\\Includes\\BootstrapClass')); // adjust
  }

  public function test_theme_supports() {
    $this->assertTrue(current_theme_supports('title-tag'));
    $this->assertTrue(current_theme_supports('post-thumbnails'));
    $this->assertTrue(current_theme_supports('custom-logo'));
  }
}
```

B) Sidebars/widgets
```php
<?php
class Test_Theme_Sidebars extends WP_UnitTestCase {
  public function setUp(): void { parent::setUp(); switch_theme('your-theme'); }

  public function test_sidebar_registered() {
    do_action('widgets_init');
    global $wp_registered_sidebars;
    $this->assertArrayHasKey('blog-sidebar', $wp_registered_sidebars); // adjust ID
  }
}
```

C) Menus
```php
<?php
class Test_Theme_Menus extends WP_UnitTestCase {
  public function setUp(): void { parent::setUp(); switch_theme('your-theme'); }

  public function test_menu_locations() {
    $menus = get_registered_nav_menus();
    $this->assertArrayHasKey('primary', $menus); // adjust to your location
  }
}
```

D) Shortcodes
```php
<?php
class Test_Theme_Shortcodes extends WP_UnitTestCase {
  public function setUp(): void { parent::setUp(); switch_theme('your-theme'); }

  public function test_button_shortcode_renders() {
    $html = do_shortcode('[inspire_button text="Hello" url="/hello"]'); // adjust tag
    $this->assertStringContainsString('Hello', $html);
    $this->assertStringContainsString('href="/hello"', $html);
  }
}
```

E) Customizer
```php
<?php
class Test_Theme_Customizer extends WP_UnitTestCase {
  public function setUp(): void {
    parent::setUp(); switch_theme('your-theme');
    global $wp_customize;
    if (!isset($wp_customize)) {
      require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
      $wp_customize = new WP_Customize_Manager();
    }
    do_action('customize_register', $wp_customize);
  }

  public function test_section_and_settings() {
    global $wp_customize;
    $this->assertNotNull($wp_customize->get_section('your_theme_options')); // adjust
    $this->assertNotNull($wp_customize->get_setting('your_setting_key'));   // adjust
  }
}
```

F) Templates
```php
<?php
class Test_Theme_Templates extends WP_UnitTestCase {
  public function setUp(): void { parent::setUp(); switch_theme('your-theme'); }

  public function test_template_files_exist() {
    $dir = get_template_directory();
    $this->assertFileExists($dir . '/index.php');
    $this->assertFileExists($dir . '/header.php');
    $this->assertFileExists($dir . '/footer.php');
    $this->assertFileExists($dir . '/style.css');
  }

  public function test_custom_template_exists() {
    $this->assertFileExists(get_template_directory() . '/templates/template-home.php'); // adjust
  }
}
```

G) Custom Post Types (if any)
```php
<?php
class Test_Theme_CPT extends WP_UnitTestCase {
  public function setUp(): void { parent::setUp(); switch_theme('your-theme'); }

  public function test_cpt_registered() {
    $this->assertTrue(post_type_exists('your_cpt')); // adjust
  }
}
```

H) Template tags/helpers (example)
```php
<?php
class Test_Theme_Template_Tags extends WP_UnitTestCase {
  public function setUp(): void { parent::setUp(); switch_theme('your-theme'); }

  public function test_helper_outputs_expected_markup() {
    ob_start();
    // your helper function call here, e.g., your_theme_the_breadcrumbs();
    $out = ob_get_clean();
    $this->assertStringContainsString('breadcrumb', $out);
  }
}
```

### 6) Running tests

From the theme’s tests dir in wp-cli:
```bash
./vendor/bin/phpunit
```

With coverage:
```bash
XDEBUG_MODE=coverage ./vendor/bin/phpunit
# Open coverage/index.html in your browser
```

Run a single test or method:
```bash
./vendor/bin/phpunit --filter Test_Theme_Customizer
./vendor/bin/phpunit --filter test_template_files_exist
```

### 7) Common issues

- Cannot select DB “wp_tests”:
  - Ensure `tests/bootstrap.php` creates the DB from `wp-tests-config.php`, or create it manually.
- “Cannot redeclare …”:
  - Don’t manually `require` your theme’s `functions.php`. Let WP load the theme (use `switch_theme()`).
- Theme files not found in the temp WP install:
  - Ensure you set `theme_root`/`stylesheet_root`/`template_root` filters and call `switch_theme('your-theme')`.
- Customizer tests return null:
  - Create a `WP_Customize_Manager` and trigger `do_action('customize_register', $wp_customize)` before assertions.
- Coverage warning:
  - Set `XDEBUG_MODE=coverage`, or remove the coverage log block from `phpunit.xml.dist`.

### 8) CI (optional)

- Use your preferred CI (GitHub Actions/CircleCI) to:
  - Install PHP + Composer
  - `composer install` in `tests/`
  - Set `WP_TESTS_DIR` env (if needed)
  - Run `./vendor/bin/phpunit` (and coverage if desired)



### Do I always need to include core files when testing?

No. The WordPress test bootstrap loads most core APIs. Only include specific admin files or trigger hooks when you use features not loaded by default.

### When to include admin-only helpers

- get_plugin_data, is_plugin_active, activate_plugin:
```php
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
```
- WP_Filesystem, download_url, get_home_path:
```php
    require_once ABSPATH . 'wp-admin/includes/file.php';
```
- Media/image helpers (media_handle_sideload, wp_generate_attachment_metadata):
```php
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
```
### When to trigger hooks (to register things)

- Customizer:
```php
    require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
    $wp_customize = new WP_Customize_Manager();
    do_action('customize_register', $wp_customize);
```
- REST routes:
```php
    global $wp_rest_server;
    $wp_rest_server = new WP_REST_Server();
    do_action('rest_api_init');
```
- Widgets/sidebars:
```php
    do_action('widgets_init');
```
- Rewrite rules:
```php
    global $wp_rewrite;
    $wp_rewrite->init();
    flush_rewrite_rules(false);
```
- Cron events:
```php
    require_once ABSPATH . 'wp-includes/cron.php';
    // then wp_schedule_event(), do_action('wp_scheduled_event'), etc.
```
### Usually no include needed for

- Options API: get_option, update_option
- Posts/users/terms via factories:
```php
    $post_id = self::factory()->post->create();
    $user_id = self::factory()->user->create();
    $term_id = self::factory()->term->create(['taxonomy' => 'category']);
```
### Rule of thumb

- If you see “undefined function,” include the specific admin file for that function.
- If something isn’t registered (Customizer sections, REST routes, sidebars), fire the corresponding action before asserting.

---

Use this as a template. Replace `your-theme`, section keys, setting IDs, menu locations, CPT slugs, and helper function names with your own.


