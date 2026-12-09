<?php

namespace PedalCMS\Tests;

/**
 * Mirrors src/class-program.php behaviors.
 *
 * @package PedalCMS
 */
class ClassProgramTest extends FeatureTestCase {

	/**
	 * Verifies Program is exposed in WordPress REST API.
	 */
	public function test_program_post_type_rest_integration(): void {
		$post_type = get_post_type_object( \PedalCMS\Core\Program::POST_TYPE );

		$this->assertNotNull( $post_type );
		$this->assertTrue( (bool) $post_type->show_in_rest );
		$this->assertSame( 'programs', $post_type->rest_base );

		do_action( 'rest_api_init' );
		$routes = rest_get_server()->get_routes();

		$this->assertArrayHasKey( '/wp/v2/programs', $routes );
	}

	/**
	 * Verifies action links resolve placeholders from global option patterns.
	 */
	public function test_program_action_link_uses_global_pattern_placeholders(): void {
		$post_id = $this->factory->post->create(
			[
				'post_type' => 'pedalcms_program',
				'post_name' => 'nursing-program',
			]
		);

		update_post_meta( $post_id, 'pedalcms_program_guid', 'GUID-100' );
		$this->set_plugin_option( 'program_url_apply_now', 'https://apply.example.edu/{$program_guid}/{$program_slug}' );

		$url = \PedalCMS\Core\Program::get_action_link( 'apply_now', $post_id );

		$this->assertSame( 'https://apply.example.edu/GUID-100/nursing-program', $url );
	}

	/**
	 * Verifies local URL overrides take precedence over global action URLs.
	 */
	public function test_program_action_link_prefers_local_override(): void {
		$post_id = $this->factory->post->create(
			[
				'post_type' => 'pedalcms_program',
			]
		);

		update_post_meta( $post_id, 'pedalcms_url_apply_now', 'https://local.example.edu/apply-now' );
		$this->set_plugin_option( 'program_url_apply_now', 'https://global.example.edu/{$program_guid}' );

		$url = \PedalCMS\Core\Program::get_action_link( 'apply_now', $post_id );

		$this->assertSame( 'https://local.example.edu/apply-now', $url );
	}

	/**
	 * Verifies program deadlines fall back to global settings when no overrides exist.
	 */
	public function test_program_application_deadlines_fallback_to_global_option(): void {
		$post_id   = $this->factory->post->create(
			[
				'post_type' => 'pedalcms_program',
			]
		);
		$deadlines = [
			[
				'label' => 'Fall',
				'info'  => 'June 1',
			],
			[
				'label' => 'Spring',
				'info'  => 'October 15',
			],
		];

		$this->set_plugin_option( 'program_application_deadlines', $deadlines );

		$this->assertSame( $deadlines, \PedalCMS\Core\Program::get_application_deadlines( $post_id ) );
	}

	public function test_careers_post_type_defaults_to_pedalcms_career_when_never_saved(): void {
		$this->delete_plugin_option( 'program_subpage_careers_post_type' );

		$this->assertSame( 'pedalcms_career', \PedalCMS\Core\Program::get_careers_post_type() );
	}

	public function test_careers_post_type_uses_saved_setting(): void {
		$this->set_plugin_option( 'program_subpage_careers_post_type', 'job_listing' );

		$this->assertSame( 'job_listing', \PedalCMS\Core\Program::get_careers_post_type() );
		$this->assertSame(
			[ 'pedalcms_related_career_programs' => 'pedalcms_related_program_careers' ],
			\PedalCMS\Core\get_bidirectional_pairs()['job_listing']
		);
		$this->assertArrayNotHasKey( 'pedalcms_career', \PedalCMS\Core\get_bidirectional_pairs() );
	}

	public function test_careers_post_type_none_disables_careers_relationship(): void {
		$this->set_plugin_option( 'program_subpage_careers_post_type', \PedalCMS\Fields\Post_Type_Select_Field::NONE );

		$this->assertSame( '', \PedalCMS\Core\Program::get_careers_post_type() );
		$this->assertArrayNotHasKey( 'pedalcms_program', \PedalCMS\Core\get_bidirectional_pairs() );
		$this->assertArrayHasKey( 'pedalcms_course', \PedalCMS\Core\get_bidirectional_pairs() );
	}
}
