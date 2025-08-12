<?php
/**
 * InspirePress Functions Tests
 */

class Test_InspirePress_Functions extends WP_UnitTestCase {

    public function setUp(): void {
        parent::setUp();
        switch_theme('inspirepress');
    }

    public function test_theme_bootstraps() {
        // Theme uses class-based bootstrap, not a global function.
        $this->assertTrue(class_exists('\INSPIREPRESS\Includes\Inspirepress'));
    }

    public function test_theme_supports() {
        $this->assertTrue(current_theme_supports('post-thumbnails'));
        $this->assertTrue(current_theme_supports('custom-logo'));
        $this->assertTrue(current_theme_supports('title-tag'));
    }

    public function test_widget_area_registered() {
        // Ensure widgets are registered for the test request lifecycle.
        do_action('widgets_init');
        global $wp_registered_sidebars;
        $this->assertIsArray($wp_registered_sidebars);
        $this->assertArrayHasKey('blog-sidebar', $wp_registered_sidebars);
    }
}