<?php

/**
 * Plugin Name: Pedal CMS
 * Plugin URI: https://pedalcms.com
 * Description: A program marketing powerhouse that includes: program listings, course offerings, team  directory, and more.
 * Requires PHP: 8.2
 * Requires at least: 6.9
 * Version: 0.7.1
 * Author: pedalcms
 * Author URI: https://pedalcms.com
 * Text Domain: pedal-cms
 * License: GPL 2.0 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * ---
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see http://www.gnu.org/licenses.
 *
 * ---
 *
 * @package PedalCMS
 *
 */

namespace PedalCMS\Core;

defined( 'ABSPATH' ) || exit;

defined( 'PEDALCMS_VERSION' ) || define( 'PEDALCMS_VERSION', '0.7.1' );

$pedalcms_includes = [
	'/src/_autoload.php',
	'/vendor/autoload.php',
	'/vendor-prefixed/autoload.php',
	'/src/functions.php',
	'/src/cassette.php',
	'/src/ajax.php',
	'/src/assets.php',
	'/src/hooks.php',
	'/src/shortcodes.php',
	'/src/breadcrumbs.php',
];

foreach ( $pedalcms_includes as $pedalcms_subpath ) {
	require __DIR__ . $pedalcms_subpath;
}

add_action(
	'after_setup_theme',
	function () {
		require __DIR__ . '/src/template-tags.php';
		require __DIR__ . '/src/template-tags-shared.php';
	}
);

$pedalcms_plugin = new Plugin();

register_activation_hook( __FILE__, [ __NAMESPACE__ . '\Plugin', 'install' ] );
