<?php
/**
 * Counts submissions from the same sender in a short time.
 *
 * The sender's IP address is never stored: only a keyed hash of it, in a
 * transient that expires after the time window.
 *
 * @package EigyoGuard
 */

namespace TYStudio\EigyoGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Rate limiter.
 */
class Rate_Limiter {

	/** Time window in seconds. */
	const WINDOW = 600;

	/**
	 * Records one submission and tells whether the sender went over the limit.
	 *
	 * @param string $scope Form ID or another scope.
	 * @param int    $limit Allowed submissions per window. 0 turns the check off.
	 * @param string $ip    Sender IP address. Empty uses REMOTE_ADDR.
	 * @return bool True when this submission is over the limit.
	 */
	public static function hit( $scope, $limit, $ip = '' ) {
		$limit = (int) $limit;
		if ( $limit <= 0 ) {
			return false;
		}
		if ( '' === $ip ) {
			$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		}
		if ( '' === $ip ) {
			return false;
		}

		$key   = 'eigyo_guard_rl_' . substr( hash_hmac( 'sha256', $ip . '|' . $scope, wp_salt( 'nonce' ) ), 0, 32 );
		$now   = time();
		$entry = get_transient( $key );
		if ( ! is_array( $entry ) || ! isset( $entry['count'], $entry['start'] ) || $now - (int) $entry['start'] >= self::WINDOW ) {
			$entry = array(
				'count' => 0,
				'start' => $now,
			);
		}
		$entry['count'] = (int) $entry['count'] + 1;
		$left           = max( 1, self::WINDOW - ( $now - (int) $entry['start'] ) );
		set_transient( $key, $entry, $left );

		return $entry['count'] > $limit;
	}
}
