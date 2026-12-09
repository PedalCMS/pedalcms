<?php

namespace PedalCMS\Tests;

class FunctionsTest extends FeatureTestCase {
	public function test_get_option_is_defined_in_core_functions_not_template_tags(): void {
		$function = new \ReflectionFunction( 'pedalcms_get_option' );

		$this->assertSame( 'functions.php', basename( $function->getFileName() ) );
	}

	public function test_get_option_returns_stored_value_and_fallback(): void {
		$this->set_plugin_option( 'functions_test_option', 'stored' );

		$this->assertSame( 'stored', pedalcms_get_option( 'functions_test_option' ) );
		$this->assertSame( 'fallback', pedalcms_get_option( 'functions_test_missing', 'fallback' ) );
	}

	public function test_get_option_applies_option_filters(): void {
		$this->set_plugin_option( 'functions_test_option', 'stored' );
		$filter = static fn() => 'filtered';
		add_filter( 'pedalcms/options/functions_test_option', $filter );

		$this->assertSame( 'filtered', pedalcms_get_option( 'functions_test_option' ) );
		$this->assertSame( 'filtered', \PedalCMS\Core\Plugin::get_option( 'functions_test_option' ) );

		remove_filter( 'pedalcms/options/functions_test_option', $filter );
	}
}
