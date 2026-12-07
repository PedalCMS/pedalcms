<?php

namespace PedalCMS\Tests;

use PedalCMS\Core\Plugin;
use PedalCMS\Core\TemplateManager;

/**
 * Block theme path of Plugin::setup_template_manager().
 */
class BlockThemeTemplatesTest extends FeatureTestCase {

	/**
	 * Template locations set before the test.
	 *
	 * @var array<string, string>
	 */
	private $saved_locations = [];

	public function set_up(): void {
		parent::set_up();

		foreach ( [ 'base_path', 'theme_folder' ] as $property ) {
			$reflection                         = new \ReflectionProperty( TemplateManager::class, $property );
			$this->saved_locations[ $property ] = $reflection->getValue();
			// Simulate a request where only the block theme path has run.
			$reflection->setValue( null, '' );
		}

		switch_theme( 'twentytwentyfive' );
	}

	public function tear_down(): void {
		foreach ( get_block_templates( [], 'wp_template' ) as $template ) {
			if ( 'pedalcms' === ( $template->plugin ?? '' ) ) {
				unregister_block_template( 'pedalcms//' . $template->slug );
			}
		}

		if ( \WP_Block_Type_Registry::get_instance()->is_registered( 'pedalcms/template-render' ) ) {
			unregister_block_type( 'pedalcms/template-render' );
		}

		foreach ( $this->saved_locations as $property => $value ) {
			( new \ReflectionProperty( TemplateManager::class, $property ) )->setValue( null, $value );
		}

		switch_theme( WP_DEFAULT_THEME );
		parent::tear_down();
	}

	public function test_block_theme_path_can_locate_plugin_templates(): void {
		$this->assertTrue( wp_is_block_theme() );

		Plugin::setup_template_manager();

		$this->assertFileExists( TemplateManager::locate_template( 'archive-program' ) );
		$this->assertFileExists( TemplateManager::locate_template( 'single-program' ) );
	}

	public function test_block_templates_only_registered_when_a_php_template_exists(): void {
		Plugin::setup_template_manager();

		$slugs = [];
		foreach ( get_block_templates( [], 'wp_template' ) as $template ) {
			if ( 'pedalcms' === ( $template->plugin ?? '' ) ) {
				$slugs[] = $template->slug;
			}
		}

		$this->assertContains( 'single-pedalcms_program', $slugs );
		$this->assertContains( 'archive-pedalcms_program', $slugs );
		$this->assertNotContains( 'single-pedalcms_faq', $slugs );
		$this->assertNotContains( 'archive-pedalcms_faq', $slugs );
	}

	public function test_block_renders_the_program_archive_template(): void {
		Plugin::setup_template_manager();
		self::factory()->post->create(
			[
				'post_type'  => 'pedalcms_program',
				'post_title' => 'Test Program For Block Theme',
			]
		);
		$this->go_to( get_post_type_archive_link( 'pedalcms_program' ) );

		$html = Plugin::render_legacy_template_block( [ 'name' => 'archive-program' ] );

		$this->assertStringContainsString( 'programs-archive-main', $html );
		$this->assertStringContainsString( 'Test Program For Block Theme', $html );
	}
}
