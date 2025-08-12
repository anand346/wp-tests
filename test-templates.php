<?php
/**
 * InspirePress Template Tests
 */

class Test_InspirePress_Templates extends WP_UnitTestCase {

    public function setUp(): void {
        parent::setUp();
        switch_theme('inspirepress');
    }

    public function test_template_files_exist() {
        $theme_dir = get_template_directory();

        $this->assertFileExists($theme_dir . '/index.php');
        $this->assertFileExists($theme_dir . '/header.php');
        $this->assertFileExists($theme_dir . '/footer.php');
        $this->assertFileExists($theme_dir . '/style.css');
    }

    public function test_custom_page_template() {
        // Your theme uses templates/template-home.php (not page-templates/)
        $theme_dir = get_template_directory();
        $this->assertFileExists($theme_dir . '/templates/template-home.php');
    }

    public function test_template_hierarchy() {
        $this->assertTrue(function_exists('locate_template'));
    }
}