<?php
/**
 * Post_Type_Select_Field — select field listing registered post types.
 *
 * Extends CassetteCMF's Select_Field. The options are built from the post
 * types registered at the time the field is rendered or saved, not when the
 * field config is created (init), so post types registered later by themes
 * or other plugins are included.
 *
 * Lists public, non-built-in post types, minus any in `exclude`, preceded
 * by a "None" choice stored as {@see self::NONE}.
 *
 * @package PedalCMS\Fields
 * @since 0.7.2
 */

namespace PedalCMS\Fields;

use PedalCMS\Vendor\PedalCMS\CassetteCMF\Field\Fields\Select_Field;

defined( 'ABSPATH' ) || exit;

/**
 * Post_Type_Select_Field class
 */
class Post_Type_Select_Field extends Select_Field {

	/**
	 * Stored value for the "None" choice. Not an empty string, because the
	 * select renderers fall back to the field default for empty values.
	 */
	public const NONE = 'none';

	/**
	 * Whether the options have been resolved.
	 *
	 * @var bool
	 */
	private $options_resolved = false;

	/**
	 * Get field type defaults.
	 *
	 * @return array<string, mixed>
	 */
	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			[
				'exclude' => [],
			]
		);
	}

	/**
	 * Reports the field as a plain select so every renderer handles it as one.
	 *
	 * @return string
	 */
	public function get_type(): string {
		return 'select';
	}

	/**
	 * Get field configuration, resolving the post type options first.
	 *
	 * @param string $key           Configuration key.
	 * @param mixed  $default_value Default value if key not found.
	 * @return mixed
	 */
	public function get_config( string $key, $default_value = null ) {
		$this->resolve_options();

		return parent::get_config( $key, $default_value );
	}

	/**
	 * Render the select field.
	 *
	 * @param mixed $value Current field value.
	 * @return string HTML output.
	 */
	public function render( $value = null ): string {
		$this->resolve_options();

		return parent::render( $value );
	}

	/**
	 * Sanitize a single value.
	 *
	 * @param mixed $value Value to sanitize.
	 * @return mixed
	 */
	protected function sanitize_single_value( $value ) {
		$this->resolve_options();

		return parent::sanitize_single_value( $value );
	}

	/**
	 * Validate select input.
	 *
	 * @param mixed $input Input value.
	 * @return array
	 */
	public function validate( $input ): array {
		$this->resolve_options();

		return parent::validate( $input );
	}

	/**
	 * Builds the options from the registered post types, once. Waits until
	 * init has finished so post types registered late on init are included.
	 *
	 * Falls back to "None" as the default when the configured default is not
	 * a registered post type.
	 *
	 * @return void
	 */
	private function resolve_options(): void {
		if ( $this->options_resolved || ! did_action( 'init' ) || doing_action( 'init' ) ) {
			return;
		}

		$this->options_resolved = true;

		$post_types = get_post_types(
			[
				'public'   => true,
				'_builtin' => false,
			],
			'objects'
		);

		$options = [ self::NONE => __( 'None', 'pedal-cms' ) ];

		foreach ( $post_types as $name => $post_type ) {
			if ( in_array( $name, (array) $this->config['exclude'], true ) ) {
				continue;
			}

			$options[ $name ] = sprintf( '%s (%s)', $post_type->labels->name, $name );
		}

		$this->config['options'] = $options;

		if ( ! array_key_exists( (string) ( $this->config['default'] ?? '' ), $options ) ) {
			$this->config['default'] = self::NONE;
		}
	}
}
