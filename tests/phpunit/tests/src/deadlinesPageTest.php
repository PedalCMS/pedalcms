<?php

namespace PedalCMS\Tests;

class DeadlinesPageTest extends FeatureTestCase {

	/**
	 * Runs cassette_init() and returns the config it builds, without registering it again.
	 *
	 * @return array<string, mixed>
	 */
	private function build_config(): array {
		$captured = [];
		$capture  = static function ( $config ) use ( &$captured ) {
			$captured = $config;
			return [];
		};

		add_filter( 'pedalcms/cassette/config', $capture );
		\PedalCMS\Core\cassette_init();
		remove_filter( 'pedalcms/cassette/config', $capture );

		return $captured;
	}

	private function find_page( array $config, string $id ): ?array {
		foreach ( $config['settings_pages'] ?? [] as $page ) {
			if ( isset( $page['id'] ) && $page['id'] === $id ) {
				return $page;
			}
		}

		return null;
	}

	public function test_deadlines_page_is_under_programs_for_program_editors(): void {
		$page = $this->find_page( $this->build_config(), 'pedalcms-deadlines' );

		$this->assertNotNull( $page );
		$this->assertSame( 'edit_others_pedalcms_programs', $page['capability'] );
		$this->assertSame( 'edit.php?post_type=pedalcms_program', $page['parent_slug'] );
		$this->assertSame( 'Deadlines', $page['menu_title'] );
	}

	public function test_deadlines_page_stays_when_settings_ui_is_disabled(): void {
		add_filter( 'pedalcms/settings_ui_enabled', '__return_false' );
		$config = $this->build_config();
		remove_filter( 'pedalcms/settings_ui_enabled', '__return_false' );

		$this->assertNull( $this->find_page( $config, 'pedalcms' ) );
		$this->assertNotNull( $this->find_page( $config, 'pedalcms-deadlines' ) );
	}

	public function test_deadlines_field_keeps_the_original_option_name(): void {
		$page     = $this->find_page( $this->build_config(), 'pedalcms-deadlines' );
		$repeater = $page['fields'][0];
		$field    = \PedalCMS\Vendor\PedalCMS\CassetteCMF\Field\Field_Factory::create( $repeater );

		$this->assertSame( 'pedalcms_program_application_deadlines', $field->get_option_name( 'pedalcms-deadlines' ) );
	}

	public function test_deadlines_field_is_removed_from_the_settings_page(): void {
		$settings = $this->find_page( $this->build_config(), 'pedalcms' );

		$this->assertStringNotContainsString( '"program_application_deadlines"', (string) wp_json_encode( $settings['fields'] ) );
	}

	public function test_options_php_save_uses_the_deadlines_capability(): void {
		$this->assertSame( 'edit_others_pedalcms_programs', apply_filters( 'option_page_capability_pedalcms-deadlines', 'manage_options' ) );
	}
}
