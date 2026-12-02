<?php
/**
 * Wires everything together.
 *
 * @package EigyoGuard
 */

namespace TYStudio\EigyoGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 */
class Plugin {

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_shortcode' ) );
		Settings::init();
		CF7::init();
	}

	/**
	 * Registers the [eigyo_guard_notice] shortcode, for use outside Contact Form 7 forms.
	 */
	public static function register_shortcode() {
		add_shortcode( 'eigyo_guard_notice', array( __CLASS__, 'notice_html' ) );
	}

	/**
	 * The "no sales messages, please" notice.
	 *
	 * @return string
	 */
	public static function notice_html() {
		$s    = Settings::get();
		$text = trim( (string) $s['notice_text'] );
		if ( '' === $text ) {
			return '';
		}
		return '<p class="eigyo-guard-notice">' . esc_html( $text ) . '</p>';
	}
}
