<?php
/**
 * Core functions that load with the plugin, before the theme.
 *
 * Unlike the template tags, these are not pluggable: they are defined
 * before the theme loads, so a theme cannot replace them. To change what
 * they return, use the filters they apply.
 *
 * @package PedalCMS
 * @since 0.7.2
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gets a plugin option setting.
 *
 * Not pluggable. To change option values, use the `pedalcms/options/all`
 * or `pedalcms/options/{$option}` filters, which also apply to the
 * plugin's own option reads.
 *
 * @since 0.1.0
 * @since 0.7.2 No longer pluggable; loaded before the theme.
 *
 * @param string $option   The option key.
 * @param mixed  $fallback The value to return when the option is not set.
 * @return mixed The option value.
 */
function pedalcms_get_option( string $option, $fallback = null ) {
	return \PedalCMS\Core\Plugin::get_option( $option, $fallback );
}
