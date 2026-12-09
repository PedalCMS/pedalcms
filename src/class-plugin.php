<?php

namespace PedalCMS\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Handles all global settings and setup.
 *
 * @package PedalCMS
 * @since 0.1.0
 */
class Plugin {
	/**
	 * Identifier for the plugin's block templates (pedalcms//<slug>) and
	 * template overrides. Not the install folder; do not change.
	 *
	 * @var string
	 */
	public static $name = 'pedalcms';

	/**
	 * Absolute path of the plugin root.
	 *
	 * @var string
	 */
	public static $path = '';

	/**
	 * URL of the plugin root.
	 *
	 * @var string
	 */
	public static $url = '';

	/**
	 * Template folder name.
	 *
	 * @var string
	 */
	public static $template_path = '/templates';

	/**
	 * Whether the plugin has already been initialized.
	 *
	 * @var boolean
	 */
	private static $init = false;

	/**
	 * The admin page slug for the options page.
	 *
	 * @var string
	 */
	public static $options_page_slug = 'pedalcms-settings';

	/**
	 * The link to the parent menu item of the options page.
	 *
	 * @var string
	 */
	public static $options_page_parent = 'edit.php?post_type=' . Program::POST_TYPE;

	/**
	 * All regist strings/labels to the plugin to be output on the front end of the site.
	 *
	 * Ex: 'More Details'
	 *
	 * @var array
	 */
	public static $labels = [];

	/**
	 * Stores the list of post types available in this plugin.
	 *
	 * @var array
	 */
	private static $post_types = [];

	/**
	 * Stores the list of post types currently enabled and registered by this plugin.
	 *
	 * @var array
	 */
	private static $post_types_enabled = [];

	/**
	 * Stores the list of taxonomies available in this plugin.
	 *
	 * @var array
	 */
	private static $taxonomies = [];

	/**
	 * Stores the list of taxonomies currently enabled and registered by this plugin.
	 *
	 * @var array
	 */
	private static $taxonomies_enabled = [];

	/**
	 * Whether the plugin is currently rendering inside our block template wrapper.
	 *
	 * @var bool
	 */
	private static $rendering_block_template = false;

	/**
	 * Kicks off the whole plugin setup.
	 */
	public function __construct() {
		if ( self::$init ) {
			return;
		}

		self::$path          = dirname( __DIR__ );
		self::$url           = plugins_url( '', self::$path . '/pedalcms.php' );
		self::$template_path = self::$path . self::$template_path;

		add_action( 'init', [ self::class, 'plugin_init' ], 4 );
		add_action( 'plugin_action_links', [ self::class, 'add_settings_link' ], 10, 2 );

		self::$init = true;
	}

	/**
	 * Handles install tasks for the plugin.
	 *
	 * @return void
	 */
	public static function install() {
		Program::setup_subpage_manager();
		self::register_content_model();
		self::install_capabilities();
		flush_rewrite_rules();
	}

	/**
	 * Adds capabilities for the entire content model to the Administrator role.
	 *
	 * @return void
	 */
	public static function install_capabilities() {
		$role           = get_role( 'administrator' );
		$post_type_args = [
			(object) Program::get_instance()->args,
			(object) Person::get_instance()->args,
			(object) Course::get_instance()->args,
			(object) FAQ::get_instance()->args,
		];

		foreach ( $post_type_args as $args ) {
			$args->capabilities = [];

			$caps = get_post_type_capabilities( $args );

			foreach ( $caps as $cap ) {
				$role->add_cap( $cap );
			}
		}
	}

	/**
	 * Performs some plugin setup.
	 *
	 * Called on action: init
	 *
	 * @return void
	 */
	public static function plugin_init(): void {
		Program::setup_subpage_manager();

		FilterManager::get_instance();

		/**
		 * Fires so plugins can register reusable archive filters.
		 *
		 * @since 0.1.0
		 */
		do_action( 'pedalcms/register_filters' );

		self::setup_labels();

		self::register_content_model();
		self::register_custom_blocks();
		self::setup_template_manager();
	}



	/**
	 * Initializes the label repository.
	 *
	 * @return void
	 */
	private static function setup_labels() {
		self::$labels = [
			'more_details'          => __( 'More Details', 'pedal-cms' ),
			'no_one_found'          => __( 'No one was found.', 'pedal-cms' ),
			'no_programs_found'     => __( 'No programs were found.', 'pedal-cms' ),
			'prerequisites'         => __( 'Prerequisites', 'pedal-cms' ),
			'yes'                   => __( 'Yes', 'pedal-cms' ),
			'no'                    => __( 'No', 'pedal-cms' ),
			'phone'                 => _x( 'Phone', 'noun', 'pedal-cms' ),
			'email'                 => _x( 'Email', 'noun', 'pedal-cms' ),
			'office'                => __( 'Office', 'pedal-cms' ),
			'filter'                => __( 'Filter', 'pedal-cms' ),
			'show'                  => __( 'Show', 'pedal-cms' ),
			'hide'                  => __( 'Hide', 'pedal-cms' ),
			'more_filters'          => __( 'More Filters', 'pedal-cms' ),
			'apply_filters'         => __( 'Search', 'pedal-cms' ),
			'reset_filters'         => __( 'Reset', 'pedal-cms' ),
			'missing_filters_data'  => __( 'Missing data to render filters.', 'pedal-cms' ),
			/* translators: The placeholder is the name of the filter. It will be translated separately. */
			'missing_filter_data'   => __( 'Missing data to render %s filter', 'pedal-cms' ),
			'filtered_results'      => __( 'Filtered Results', 'pedal-cms' ),
			'showing'               => __( 'Showing', 'pedal-cms' ),
			/* translators: Number of results (e.g. 'Showing 1-10 of 120 posts'). Note: the last placeholder is the name of the post_type.  */
			'showing_of'            => __( 'Showing %1$s–%2$s of %3$s %4$s.', 'pedal-cms' ),
			'keyword'               => __( 'Keyword', 'pedal-cms' ),
			'none_selected_prefix'  => __( 'Any ', 'pedal-cms' ),
			'credit'                => __( 'credit', 'pedal-cms' ),
			'credits'               => __( 'credits', 'pedal-cms' ),
			'offered_in'            => __( 'Offered in', 'pedal-cms' ),
			'instructors'           => __( 'Instructors', 'pedal-cms' ),
			'courses_taught'        => __( 'Courses Taught', 'pedal-cms' ),
			'program_subnav'        => __( 'Program Subnav', 'pedal-cms' ),
			'about_program'         => __( 'About this Program', 'pedal-cms' ),
			'application_deadlines' => __( 'Application Deadlines', 'pedal-cms' ),
			'program_contact'       => __( 'Program Contact', 'pedal-cms' ),
			'contact_action'        => __( 'Contact', 'pedal-cms' ),
			'featured'              => __( 'Featured', 'pedal-cms' ),
			'read_more'             => __( 'Read More', 'pedal-cms' ),
			'show_all_posts'        => __( 'Show All Posts', 'pedal-cms' ),
			'program_details'       => __( 'Program Details', 'pedal-cms' ),
			'apply_now_action'      => __( 'Apply Now', 'pedal-cms' ),
			'request_info_action'   => __( 'Request Info', 'pedal-cms' ),
			'estimated_cost'        => __( 'Estimated Cost', 'pedal-cms' ),
			'register_action'       => __( 'Register', 'pedal-cms' ),
			'back_to_top'           => __( 'Back to Top', 'pedal-cms' ),
		];
	}

	/**
	 * Determines whether the settings admin UI should be registered.
	 *
	 * Deployments that need to lock configuration down can define the
	 * `PEDALCMS_DISABLE_SETTINGS_UI` constant as true, or filter the return
	 * value, to remove the settings page and the links pointing at it.
	 *
	 * Only the UI is affected. The settings system itself is untouched:
	 * stored values are still read by {@see Plugin::get_option()} and can
	 * still be written programmatically, so a site can be configured first
	 * and locked down afterwards.
	 *
	 * @since 0.6.4
	 *
	 * @return bool True when the settings UI should be registered.
	 */
	public static function settings_ui_enabled(): bool {
		$enabled = ! ( defined( 'PEDALCMS_DISABLE_SETTINGS_UI' ) && PEDALCMS_DISABLE_SETTINGS_UI );

		/**
		 * Filters whether the settings admin UI is registered.
		 *
		 * Allows the settings UI to be disabled programmatically, for example
		 * for everyone but a specific user or role.
		 *
		 * @since 0.6.4
		 *
		 * @param bool $enabled Whether the settings UI should be registered.
		 */
		return (bool) apply_filters( 'pedalcms/settings_ui_enabled', $enabled );
	}

	/**
	 * Add settings link to plugin actions.
	 *
	 * Called on filter: `plugin_action_links`
	 *
	 * @since 0.1.0
	 *
	 * @param string[] $actions The current list of actions.
	 * @param $plugin_file The file name identifier of the current plugin (e.g. pedal-cms/pedalcms.php).
	 *
	 * @return string[] The filtered actions.
	 */
	public static function add_settings_link( $actions, $plugin_file ) {
		if ( ! self::settings_ui_enabled() ) {
			return $actions;
		}

		$this_plugin = plugin_basename( self::$path . '/pedalcms.php' );

		if ( $this_plugin === $plugin_file ) {
			$link = sprintf( '%s&page=%s', self::$options_page_parent, self::$options_page_slug );
			array_unshift( $actions, sprintf( '<a href="%s">Settings</a>', $link ) );
		}

		return $actions;
	}

	/**
	 * Registers all the custom post types and custom taxonomies.
	 *
	 * @return void
	 */
	public static function register_content_model(): void {
		Program::get_instance()->register();
		self::$post_types[]         = Program::POST_TYPE;
		self::$post_types_enabled[] = Program::POST_TYPE;

		self::$post_types[] = Course::POST_TYPE;
		if ( self::get_option( 'course_enable', true ) ) {
			Course::get_instance()->register();
			self::$post_types_enabled[] = Course::POST_TYPE;
		}

		self::$post_types[] = Person::POST_TYPE;
		if ( self::get_option( 'person_enable', true ) ) {
			Person::get_instance()->register();
			self::$post_types_enabled[] = Person::POST_TYPE;
		}

		self::$post_types[] = FAQ::POST_TYPE;
		$enabled_subpages   = Program::subpage_manager()->get_enabled_subpages();

		if ( is_array( $enabled_subpages ) && in_array( 'faqs', $enabled_subpages, true ) ) {
			FAQ::get_instance()->register();
			self::$post_types_enabled[] = FAQ::POST_TYPE;
		}

		self::$taxonomies[] = PersonCategory::TAXONOMY;
		if ( self::get_option( 'person_cat_enable', true ) ) {
			PersonCategory::get_instance()->register();
			self::$taxonomies_enabled[] = PersonCategory::TAXONOMY;
		}

		self::$taxonomies[] = College::TAXONOMY;
		if ( self::get_option( 'college_enable', true ) ) {
			College::get_instance()->register();
			self::$taxonomies_enabled[] = College::TAXONOMY;
		}

		self::$taxonomies[] = Department::TAXONOMY;
		if ( self::get_option( 'department_enable', true ) ) {
			Department::get_instance()->register();
			self::$taxonomies_enabled[] = Department::TAXONOMY;
		}

		self::$taxonomies[] = ProgramType::TAXONOMY;
		if ( self::get_option( 'program_type_enable', true ) ) {
			ProgramType::get_instance()->register();
			self::$taxonomies_enabled[] = ProgramType::TAXONOMY;
		}

		self::$taxonomies[] = InstructionMode::TAXONOMY;
		if ( self::get_option( 'instruct_mode_enable', true ) ) {
			InstructionMode::get_instance()->register();
			self::$taxonomies_enabled[] = InstructionMode::TAXONOMY;
		}

		self::$taxonomies[] = Subject::TAXONOMY;
		if ( self::get_option( 'subject_enable', true ) ) {
			Subject::get_instance()->register();
			self::$taxonomies_enabled[] = Subject::TAXONOMY;
		}

		self::$taxonomies[] = Session::TAXONOMY;
		if ( self::get_option( 'session_enable', true ) ) {
			Session::get_instance()->register();
			self::$taxonomies_enabled[] = Session::TAXONOMY;
		}

		self::$taxonomies[] = FAQCategory::TAXONOMY;
		FAQCategory::get_instance()->register();
		self::$taxonomies_enabled[] = FAQCategory::TAXONOMY;
	}

	/**
	 * Gets the list of post types available or registered by this plugin.
	 *
	 * @since 0.1.0
	 *
	 * @param bool $enabled_only Whether or not to only return enabled post types.
	 * @return array An array of post type keys.
	 */
	public static function post_types( bool $enabled_only = true ): array {
		if ( $enabled_only ) {
			return self::$post_types_enabled;
		}

		return self::$post_types;
	}

	/**
	 * Gets the list of taxonomies available or registered by this plugin.
	 *
	 * @since 0.1.0
	 *
	 * @param bool $enabled_only Whether or not to only return enabled taxonomies.
	 * @return array An array of taxonomy keys.
	 */
	public static function taxonomies( bool $enabled_only = true ): array {
		if ( $enabled_only ) {
			return self::$taxonomies_enabled;
		}

		return self::$taxonomies;
	}

	/**
	 * Returns an associative array of taxonomies indexed by their search filter name.
	 *
	 * @return array The search filter to taxonomy map.
	 */
	public static function get_tax_filters_map(): array {
		static $map = null;

		if ( ! $map ) {
			$filters = array_map(
				function ( $a ) {
					return str_replace(
						[ 'pedalcms_', '_' ],
						[ '', '-' ],
						$a
					);
				},
				self::$taxonomies
			);

			$map = array_combine( $filters, self::$taxonomies );
		}

		return $map;
	}

	/**
	 * Registers custom Gutenberg blocks for the entire plugin.
	 *
	 * @return void
	 */
	public static function register_custom_blocks(): void {
		if ( ! Person::is_block_editor_enabled() ) {
			return;
		}

		new JobTitleBlock();
		new ContactInfoBlock();
	}

	/**
	 * Creates and configures the template manager.
	 *
	 * @return void
	 */
	public static function setup_template_manager(): void {
		$templates = self::get_templates_map();

		// Needed in both paths: the constructor sets the template locations used by
		// TemplateManager::load_template(), which also renders block template content.
		$pedalcms_template_manager = new TemplateManager(
			self::$template_path,
			self::$name,
			$templates
		);

		if ( self::can_register_block_templates() ) {
			self::register_legacy_template_block();
			self::register_block_templates( $templates );
			return;
		}

		add_filter( 'template_include', [ $pedalcms_template_manager, 'maybe_use_template' ], PHP_INT_MAX );
	}

	/**
	 * Gets the list of template mappings for both classic and block template paths.
	 *
	 * @return array
	 */
	private static function get_templates_map(): array {
		$templates  = [];
		$post_types = self::post_types();
		$taxonomies = self::taxonomies();

		foreach ( $post_types as $post_type ) {
			$template    = TemplateManager::convert_obj_name_to_template( $post_type );
			$templates[] = [
				'name'       => 'single-' . $template,
				'block_slug' => 'single-' . $post_type,
				'callback'   => 'is_singular',
				'args'       => [ $post_type ],
				'post_types' => [ $post_type ],
			];
			$templates[] = [
				'name'       => 'archive-' . $template,
				'block_slug' => 'archive-' . $post_type,
				'callback'   => 'is_post_type_archive',
				'args'       => [ $post_type ],
				'post_types' => [ $post_type ],
			];
		}

		foreach ( $taxonomies as $taxonomy ) {
			$template    = TemplateManager::convert_obj_name_to_template( $taxonomy );
			$templates[] = [
				'name'       => 'taxonomy-' . $template,
				'block_slug' => 'taxonomy-' . $taxonomy,
				'callback'   => 'is_tax',
				'args'       => [ $taxonomy ],
				'post_types' => [],
			];
		}

		return $templates;
	}

	/**
	 * Whether this request supports plugin-registered block templates.
	 *
	 * @return bool
	 */
	private static function can_register_block_templates(): bool {
		return function_exists( 'register_block_template' ) &&
			function_exists( 'register_block_type' ) &&
			function_exists( 'wp_is_block_theme' ) &&
			wp_is_block_theme();
	}

	/**
	 * Registers plugin block templates for PedalCMS content types.
	 *
	 * @param array $templates Template map entries.
	 * @return void
	 */
	private static function register_block_templates( array $templates ): void {
		foreach ( $templates as $template ) {
			// Without a PHP template to render (e.g. FAQs), leave the theme's own template in place.
			if ( ! is_file( TemplateManager::locate_template( $template['name'] ) ) ) {
				continue;
			}

			$args = [
				'title'       => ucwords( str_replace( '-', ' ', $template['name'] ) ),
				'description' => sprintf(
					/* translators: %s: template slug */
					__( 'PedalCMS template for %s.', 'pedal-cms' ),
					$template['name']
				),
				'content'     => self::get_block_template_content( $template['name'] ),
				'plugin'      => self::$name,
			];

			if ( ! empty( $template['post_types'] ) ) {
				$args['post_types'] = $template['post_types'];
			}

			register_block_template( self::$name . '//' . $template['block_slug'], $args );
		}
	}

	/**
	 * Gets default block template content using a dynamic block to render the
	 * existing PHP template.
	 *
	 * @param string $template_name The PedalCMS template slug.
	 * @return string
	 */
	private static function get_block_template_content( string $template_name ): string {
		$block_attrs = wp_json_encode( [ 'name' => $template_name ] );

		return sprintf(
			'<!-- wp:template-part {"slug":"header","tagName":"header"} /--><!-- wp:pedalcms/template-render %1$s /--><!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->',
			$block_attrs
		);
	}

	/**
	 * Registers a server-rendered block used by plugin templates in block themes.
	 *
	 * The block type is defined in src/blocks/template-render/block.json so that
	 * it carries an editor script. Registering only in PHP leaves the block out
	 * of the editor's client-side registry, which is what made the Site Editor
	 * report it as an unsupported block.
	 *
	 * @return void
	 */
	private static function register_legacy_template_block(): void {
		$block_path = '/src/blocks/template-render';
		$script     = $block_path . '/index.js';

		wp_register_script(
			'pedalcms-template-render-editor',
			self::$url . $script,
			[ 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ],
			filemtime( self::$path . $script ),
			true
		);

		register_block_type(
			self::$path . $block_path,
			[ 'render_callback' => [ self::class, 'render_legacy_template_block' ] ]
		);
	}

	/**
	 * Render callback for the internal template block used by block templates.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_legacy_template_block( array $attributes ): string {
		$template_name = sanitize_file_name( $attributes['name'] ?? '' );

		if ( ! $template_name ) {
			return '';
		}

		$template_names = wp_list_pluck( self::get_templates_map(), 'name' );
		if ( ! in_array( $template_name, $template_names, true ) ) {
			return '';
		}

		ob_start();
		self::$rendering_block_template = true;

		try {
			do_action( 'pedalcms/before_main_content' );
			TemplateManager::load_template( $template_name );
			do_action( 'pedalcms/after_main_content' );
		} finally {
			self::$rendering_block_template = false;
		}

		return ob_get_clean();
	}

	/**
	 * Whether templates are currently being rendered via our internal block template block.
	 *
	 * @return bool
	 */
	public static function is_rendering_block_template(): bool {
		return self::$rendering_block_template;
	}

	/**
	 * Returns a label from the plugin wide registry.
	 *
	 * @param string $label_key The key of the label to retrieve.
	 * @return string The requested label on success, "label not found" message on failure.
	 */
	public static function get_label( string $label_key ): string {
		$label = self::get_option( 'label_' . $label_key );

		if ( ! $label ) {
			$label = self::$labels[ $label_key ] ??
				sprintf(
					/* translators: the argument is the key of the label */
					__( 'Label "%s" not found', 'pedal-cms' ),
					$label_key
				);
		}

		$label = apply_filters( 'pedalcms/get_label', $label, $label_key, 'programs' );

		return $label;
	}

	/**
	 * Retrieves a plugin setting.
	 *
	 * @param string $option The name of the setting.
	 * @param mixed $fallback The fallback value for the setting.
	 * @return mixed The value of the setting.
	 */
	public static function get_option( string $option, mixed $fallback = null ): mixed {
		$value = get_option( 'pedalcms_' . $option, $fallback );

		/**
		 * Filters the value of all options.
		 *
		 * @since 0.2.1
		 *
		 * @param $value The value of the option.
		 * @param $option The name of the option.
		 */
		$value = apply_filters( 'pedalcms/options/all', $value, $option );

		/**
		 * Filters the value of a single option. The last part of the filter is the name of the option.
		 *
		 * @since 0.1
		 *
		 * @param $value The value of the option.
		 */
		return apply_filters( "pedalcms/options/{$option}", $value );
	}

	/**
	 * Reads a CassetteCMF-managed field value from native WordPress storage.
	 *
	 * Supported $post_id formats:
	 *   false / null / 0   - current post in the loop (get_the_ID())
	 *   WP_Post            - post meta on that object
	 *   WP_Term            - term meta on that object
	 *   positive int       - post meta for that post ID
	 *   'term_<n>'         - term meta for term ID n
	 *   'option'/'options' - plugin option stored by the CassetteCMF settings page
	 *
	 * @since 0.7.0
	 *
	 * @param string $selector The field / meta key.
	 * @param mixed  $post_id  Object context.
	 * @return mixed The stored value, or false when nothing is found.
	 */
	public static function get_field( string $selector, $post_id = false ): mixed {
		// Options / settings page.
		if ( 'option' === $post_id || 'options' === $post_id ) {
			return self::get_option( $selector );
		}

		// WP_Term object.
		if ( $post_id instanceof \WP_Term ) {
			return get_term_meta( $post_id->term_id, $selector, true );
		}

		// WP_Post object.
		if ( $post_id instanceof \WP_Post ) {
			return get_post_meta( $post_id->ID, $selector, true );
		}

		// 'term_<id>' string format.
		if ( is_string( $post_id ) && str_starts_with( $post_id, 'term_' ) ) {
			$term_id = (int) substr( $post_id, 5 );
			return $term_id ? get_term_meta( $term_id, $selector, true ) : false;
		}

		// Explicit numeric post ID.
		$post_id = (int) $post_id;
		if ( $post_id > 0 ) {
			return get_post_meta( $post_id, $selector, true );
		}

		// Default: current post in The Loop.
		$current_id = get_the_ID();
		return $current_id ? get_post_meta( $current_id, $selector, true ) : false;
	}
}
