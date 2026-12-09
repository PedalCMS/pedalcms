<?php

namespace PedalCMS\Tests;

use PedalCMS\Fields\Post_Type_Select_Field;
use PedalCMS\Vendor\PedalCMS\CassetteCMF\Field\Field_Factory;

class ClassPostTypeSelectFieldTest extends FeatureTestCase {

	public function tear_down(): void {
		unregister_post_type( 'pedalcms_test_job' );
		unregister_post_type( 'pedalcms_test_hidden' );
		parent::tear_down();
	}

	private function make_field( array $config = [] ): Post_Type_Select_Field {
		return Field_Factory::create(
			array_merge(
				[
					'name'    => 'program_subpage_careers_post_type',
					'type'    => 'post_type_select',
					'exclude' => [ 'pedalcms_program' ],
					'default' => 'pedalcms_career',
				],
				$config
			)
		);
	}

	public function test_reports_select_type_to_renderers(): void {
		$this->assertSame( 'select', $this->make_field()->get_type() );
	}

	public function test_options_list_public_custom_post_types_except_excluded(): void {
		// Registered after the field exists, like a theme registering late on init.
		$field = $this->make_field();
		register_post_type( 'pedalcms_test_job', [ 'public' => true ] );
		register_post_type( 'pedalcms_test_hidden', [ 'public' => false ] );

		$options = $field->get_config( 'options' );

		$this->assertSame( Post_Type_Select_Field::NONE, array_key_first( $options ) );
		$this->assertArrayHasKey( 'pedalcms_test_job', $options );
		$this->assertArrayHasKey( 'pedalcms_course', $options );
		$this->assertArrayNotHasKey( 'pedalcms_program', $options );
		$this->assertArrayNotHasKey( 'pedalcms_test_hidden', $options );
		$this->assertArrayNotHasKey( 'post', $options );
		$this->assertArrayNotHasKey( 'page', $options );
	}

	public function test_default_falls_back_to_none_when_post_type_missing(): void {
		$this->assertSame( Post_Type_Select_Field::NONE, $this->make_field()->get_config( 'default' ) );
	}

	public function test_sanitize_accepts_listed_post_types_and_none_only(): void {
		register_post_type( 'pedalcms_test_job', [ 'public' => true ] );
		$field = $this->make_field();

		$this->assertSame( 'pedalcms_test_job', $field->sanitize( 'pedalcms_test_job' ) );
		$this->assertSame( Post_Type_Select_Field::NONE, $field->sanitize( Post_Type_Select_Field::NONE ) );
		$this->assertSame( '', $field->sanitize( 'pedalcms_program' ) );
		$this->assertSame( '', $field->sanitize( 'page' ) );
	}

	public function test_render_marks_saved_none_as_selected(): void {
		$html = $this->make_field()->render( Post_Type_Select_Field::NONE );

		$this->assertStringContainsString( '<option value="none" selected>', $html );
	}
}
