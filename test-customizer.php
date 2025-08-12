<?php
/**
 * InspirePress Customizer Tests
 */

class Test_InspirePress_Customizer extends WP_UnitTestCase {

    public function setUp(): void {
        parent::setUp();
        switch_theme('inspirepress');
        global $wp_customize;
        if (!isset($wp_customize)) {
            require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';
            $wp_customize = new WP_Customize_Manager();
        }
        do_action('customize_register', $wp_customize);
    }

    public function test_customizer_sections_exist() {
        global $wp_customize;
        $this->assertNotNull($wp_customize);
        $this->assertNotNull($wp_customize->get_section('inspirepress_theme_options'));
    }

    public function test_customizer_settings_registered() {
        global $wp_customize;
        $this->assertNotNull($wp_customize->get_setting('inspirepress_accent_color'));
        $this->assertNotNull($wp_customize->get_setting('inspirepress_show_sidebar'));
        $this->assertNotNull($wp_customize->get_setting('inspirepress_footer_logo'));
        $this->assertNotNull($wp_customize->get_setting('inspirepress_footer_copyright'));
        $this->assertNotNull($wp_customize->get_setting('inspirepress_hero_image'));
    }

    public function test_customizer_controls_registered() {
        global $wp_customize;
        $this->assertNotNull($wp_customize->get_control('inspirepress_accent_color'));
        $this->assertNotNull($wp_customize->get_control('inspirepress_show_sidebar'));
        $this->assertNotNull($wp_customize->get_control('inspirepress_footer_logo'));
        $this->assertNotNull($wp_customize->get_control('inspirepress_footer_copyright'));
        $this->assertNotNull($wp_customize->get_control('inspirepress_hero_image'));
    }
}