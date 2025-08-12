<?php
/**
 * InspirePress Theme Test Bootstrap
 * 
 * This file sets up the WordPress test environment for theme testing
 * without modifying the root tests folder.
 */

// Get the WordPress test directory from environment or use default
$_tests_dir = getenv('WP_TESTS_DIR');
if (!$_tests_dir) {
    $_tests_dir = '/tmp/wordpress-tests-lib';
}

// Ensure the tests DB exists based on the WP tests config.
$config_file = $_tests_dir . '/wp-tests-config.php';
if ( file_exists( $config_file ) ) {
    require_once $config_file; // Defines DB_* constants and ABSPATH.
    $host = DB_HOST;
    $port = null;
    $socket = null;

    // Parse DB_HOST: either "host:port" or a socket path starting with "/".
    if ( substr( DB_HOST, 0, 1 ) === '/' ) {
        $host   = 'localhost';
        $socket = DB_HOST;
    } elseif ( strpos( DB_HOST, ':' ) !== false ) {
        list( $host, $port ) = explode( ':', DB_HOST, 2 );
        $port = (int) $port;
    }

    $mysqli = mysqli_init();
    if ( $socket ) {
        @mysqli_real_connect( $mysqli, $host, DB_USER, DB_PASSWORD, null, null, $socket );
    } else {
        @mysqli_real_connect( $mysqli, $host, DB_USER, DB_PASSWORD, null, $port ?: 3306 );
    }

    if ( $mysqli ) {
        @mysqli_query( $mysqli, 'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci' );
        mysqli_close( $mysqli );
    }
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

// Load WordPress test functions
require_once $_tests_dir . '/includes/functions.php';


// Make WP test runtime recognize the real themes directory and force "inspirepress" active.
$theme_root = dirname( dirname( __DIR__ ) ); // .../wp-content/themes
tests_add_filter( 'theme_root', function() use ( $theme_root ) { return $theme_root; } );
tests_add_filter( 'stylesheet_root', function() use ( $theme_root ) { return $theme_root; } );
tests_add_filter( 'template_root', function() use ( $theme_root ) { return $theme_root; } );
tests_add_filter( 'pre_option_stylesheet', function() { return 'inspirepress'; } );
tests_add_filter( 'pre_option_template', function() { return 'inspirepress'; } );

// Start up the WP testing environment
require $_tests_dir . '/includes/bootstrap.php';

// Ensure the real themes directory is registered, then set up theme
if ( function_exists( 'register_theme_directory' ) ) {
    register_theme_directory( $theme_root );
}
switch_theme('inspirepress');