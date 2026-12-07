<?php
/**
 * Conditional_Radio_Field — radio field that shows other fields per choice.
 *
 * Extends CassetteCMF's Radio_Field. The `toggles` config maps each option
 * value to the names of the fields to show when that option is selected:
 *
 *     'toggles' => [
 *         'global' => [ 'faq_post' ],
 *         'local'  => [ 'question', 'answer' ],
 *     ],
 *
 * Every field named anywhere in the map is hidden unless the selected value
 * lists it. Fields are looked up in the same form table, so inside a
 * repeater each row is handled on its own. Uses `toggles` rather than
 * CassetteCMF's `conditional` key, which repeaters reject on sub-fields.
 *
 * @package PedalCMS\Fields
 * @since 0.7.2
 */

namespace PedalCMS\Fields;

use PedalCMS\Vendor\PedalCMS\CassetteCMF\Field\Fields\Radio_Field;

defined( 'ABSPATH' ) || exit;

/**
 * Conditional_Radio_Field class
 */
class Conditional_Radio_Field extends Radio_Field {

	/**
	 * Get field type defaults.
	 *
	 * @return array<string, mixed>
	 */
	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			[
				'toggles' => [],
			]
		);
	}

	/**
	 * Render wrapper start with a data-pdl-radio-toggles attribute when toggles are set.
	 *
	 * @return string
	 */
	protected function render_wrapper_start(): string {
		$html    = parent::render_wrapper_start();
		$toggles = $this->config['toggles'] ?? [];

		if ( empty( $toggles ) || ! is_array( $toggles ) ) {
			return $html;
		}

		$toggles = array_map(
			static fn( $names ) => array_values( array_map( 'strval', (array) $names ) ),
			$toggles
		);

		$attr = sprintf( ' data-pdl-radio-toggles="%s"', $this->esc_attr( (string) wp_json_encode( $toggles ) ) );

		return substr_replace( $html, $attr, -1, 0 );
	}
}
