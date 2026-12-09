<?php

namespace PedalCMS\Tests;

use PedalCMS\Fields\Conditional_Radio_Field;
use PedalCMS\Vendor\PedalCMS\CassetteCMF\Field\Field_Factory;
use PedalCMS\Vendor\PedalCMS\CassetteCMF\Field\Fields\Radio_Field;

class ClassConditionalRadioFieldTest extends FeatureTestCase {

	private function faq_type_config(): array {
		return [
			'name'    => 'faq_type',
			'type'    => 'conditional_radio',
			'options' => [
				'global' => 'Global FAQ',
				'local'  => 'Local FAQ',
			],
			'default' => 'global',
			'toggles' => [
				'global' => [ 'faq_post' ],
				'local'  => [ 'question', 'answer', 'faq_category' ],
			],
		];
	}

	public function test_conditional_radio_field_parent_class(): void {
		$this->assertSame( Radio_Field::class, get_parent_class( Conditional_Radio_Field::class ) );
	}

	public function test_renders_toggles_map_on_wrapper(): void {
		$html = Field_Factory::create( $this->faq_type_config() )->render( 'local' );

		$this->assertSame( 1, preg_match( '/data-pdl-radio-toggles="([^"]+)"/', $html, $matches ) );
		$this->assertSame(
			[
				'global' => [ 'faq_post' ],
				'local'  => [ 'question', 'answer', 'faq_category' ],
			],
			json_decode( html_entity_decode( $matches[1], ENT_QUOTES ), true )
		);
		$this->assertMatchesRegularExpression( '/value="local"[^>]*checked/', $html );
	}

	public function test_without_toggles_renders_like_a_plain_radio(): void {
		$config = $this->faq_type_config();
		unset( $config['toggles'] );

		$this->assertStringNotContainsString( 'data-pdl-radio-toggles', Field_Factory::create( $config )->render( 'global' ) );
	}

	public function test_repeater_accepts_it_as_a_sub_field_and_keeps_toggles_per_row(): void {
		$repeater = Field_Factory::create(
			[
				'name'   => 'pedalcms_related_faqs_list',
				'type'   => 'repeater',
				'fields' => [
					$this->faq_type_config(),
					[
						'name' => 'question',
						'type' => 'text',
					],
				],
			]
		);

		$html = $repeater->render(
			[
				[ 'faq_type' => 'global' ],
				[ 'faq_type' => 'local' ],
			]
		);

		$this->assertSame( 3, substr_count( $html, 'data-pdl-radio-toggles=' ) ); // Two rows plus the new-row template.
		$this->assertStringContainsString( 'data-field-name="pedalcms_related_faqs_list[1][question]"', $html );
	}
}
