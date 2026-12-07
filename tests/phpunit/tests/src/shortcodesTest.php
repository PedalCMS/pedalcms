<?php

namespace PedalCMS\Tests;

class ShortcodesTest extends FeatureTestCase {
	public function test_terms_grid_default_screen_reader_text_includes_term_name(): void {
		register_taxonomy( 'pedalcms_test_tax', 'post' );
		$term_id = self::factory()->term->create(
			[
				'taxonomy' => 'pedalcms_test_tax',
				'name'     => 'Nursing',
			]
		);
		wp_set_object_terms( self::factory()->post->create(), [ $term_id ], 'pedalcms_test_tax' );

		$output = do_shortcode( '[pedalcms_terms_grid tax="pedalcms_test_tax" show_image="0"]' );

		$this->assertMatchesRegularExpression( '#<span class="screen-reader-text">in Nursing\s*</span>#', $output );

		unregister_taxonomy( 'pedalcms_test_tax' );
	}
}
