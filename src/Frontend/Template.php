<?php
/**
 * Template loading with theme overrides.
 *
 * @package Digitum\Bookings
 */

namespace Digitum\Bookings\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * A theme can override `templates/front/x.php` with `digitum-bookings/front/x.php` in the (child) theme.
 */
final class Template {

	/**
	 * Tags a widget title may use (see title_tag()).
	 */
	public const TITLE_TAGS = array( 'p', 'div', 'span', 'h2', 'h3', 'h4', 'h5', 'h6' );

	/**
	 * HTML tag of a widget's title. Titles are interface labels, not page headings, so the default is `p`; a site
	 * that wants a heading sets it per widget (Elementor control, shortcode `title_tag`) or with `dgb_title_tag`.
	 *
	 * @param string               $tag     Tag chosen for this widget ('' = default).
	 * @param string               $context widget (booking form) or card (booking card).
	 * @param array<string, mixed> $view    Template data.
	 */
	public static function title_tag( string $tag, string $context, array $view = array() ): string {
		$tag = strtolower( trim( $tag ) );
		$tag = in_array( $tag, self::TITLE_TAGS, true ) ? $tag : 'p';

		/**
		 * Filters the HTML tag of a booking widget's title. Allowed: p, div, span, h2–h6; anything else becomes p.
		 *
		 * @param string $tag     Tag (default p, or the widget's setting).
		 * @param string $context widget (booking form, inline or modal) or card (booking card).
		 * @param array  $view    Template data of the widget.
		 */
		$tag = strtolower( (string) apply_filters( 'dgb_title_tag', $tag, $context, $view ) );
		return in_array( $tag, self::TITLE_TAGS, true ) ? $tag : 'p';
	}

	/**
	 * Render a template to a string.
	 *
	 * @param string               $name Template name without extension, e.g. `front/booking-widget`.
	 * @param array<string, mixed> $vars Variables available in the template as `$view`.
	 */
	public static function render( string $name, array $vars ): string {
		$name = preg_replace( '/[^a-z0-9\-\/]/', '', strtolower( $name ) );
		$file = locate_template( array( 'digitum-bookings/' . $name . '.php' ) );
		if ( '' === $file ) {
			$file = DGB_PLUGIN_DIR . 'templates/' . $name . '.php';
		}

		/**
		 * Filters the template file used for a Digitum Bookings template.
		 *
		 * @param string $file Absolute path.
		 * @param string $name Template name.
		 */
		$file = (string) apply_filters( 'dgb_template_file', $file, $name );
		if ( ! is_readable( $file ) ) {
			return '';
		}

		$view = $vars;
		ob_start();
		include $file;
		return (string) ob_get_clean();
	}
}
