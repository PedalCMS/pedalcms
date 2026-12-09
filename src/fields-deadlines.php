<?php
/**
 * CassetteCMF field definitions for the Application Deadlines page.
 *
 * Global application deadlines are content, not configuration, so they live
 * on their own page under Programs for anyone who can edit others' programs,
 * and that stays available when the settings UI is disabled.
 *
 * The field keeps its original option name, `pedalcms_program_application_deadlines`
 * (read by Plugin::get_option( 'program_application_deadlines' )), so it uses
 * the full name without the page-id prefix.
 *
 * @package PedalCMS
 * @since 0.7.2
 */

declare( strict_types=1 );

namespace PedalCMS;

defined( 'ABSPATH' ) || exit;

$pedalcms_fields = [
	// A top-level field (no metabox wrapper): it is saved through the Settings API
	// under its own option name. CassetteCMF's metabox renderer always prefixes
	// option names with the page id, which would read the wrong option.
	[
		'label'           => __( 'Application Deadlines', 'pedal-cms' ),
		'name'            => 'pedalcms_program_application_deadlines',
		'use_name_prefix' => false,
		'type'            => 'repeater',
		'description'     => __( 'Global application deadlines. Individual programs, colleges and program types can override these.', 'pedal-cms' ),
		'button_label'    => __( 'Add Deadline', 'pedal-cms' ),
		'fields'          => [
			[
				'label'       => __( 'Deadline Label', 'pedal-cms' ),
				'name'        => 'label',
				'type'        => 'text',
				'placeholder' => _x( 'Fall, Spring, etc.', 'deadline label field placeholder', 'pedal-cms' ),
			],
			[
				'label'       => __( 'Deadline Info', 'pedal-cms' ),
				'name'        => 'info',
				'type'        => 'text',
				'placeholder' => _x( 'e.g. June 24th', 'deadline info field placeholder', 'pedal-cms' ),
			],
		],
	],
];

return apply_filters( 'pedalcms/cassette/fields/deadlines', $pedalcms_fields );
