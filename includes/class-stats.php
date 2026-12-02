<?php
/**
 * Monthly counts of what the plugin did. Only numbers are kept, never the messages.
 *
 * @package EigyoGuard
 */

namespace TYStudio\EigyoGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Stats.
 */
class Stats {

	const OPTION = 'eigyo_guard_stats';

	/** Counters that are kept. "checked" counts every submission that was judged. */
	const KEYS = array( 'sales', 'autoreply_stopped', 'limited', 'checked' );

	/** Months that are kept. */
	const MONTHS = 12;

	/**
	 * Adds one to a counter for the current month.
	 *
	 * @param string $key One of KEYS.
	 */
	public static function add( $key ) {
		if ( ! in_array( $key, self::KEYS, true ) ) {
			return;
		}
		self::bump( $key );
	}

	/**
	 * Adds one to the count of a kind of sales message for the current month.
	 *
	 * @param string $kind One of Kinds::ALL.
	 */
	public static function add_kind( $kind ) {
		if ( ! in_array( $kind, Kinds::ALL, true ) ) {
			return;
		}
		self::bump( 'kinds', $kind );
	}

	/**
	 * Adds one to a counter.
	 *
	 * @param string $key Counter.
	 * @param string $sub Sub-counter (for "kinds").
	 */
	private static function bump( $key, $sub = '' ) {
		// Read the stored value again just before writing, so that another submission
		// that was saved in the meantime is not overwritten (the window is one read and one write).
		wp_cache_delete( self::OPTION, 'options' );
		$all   = self::all();
		$month = wp_date( 'Y-m' );
		if ( ! isset( $all[ $month ] ) || ! is_array( $all[ $month ] ) ) {
			$all[ $month ] = array_fill_keys( self::KEYS, 0 );
		}
		if ( '' === $sub ) {
			$all[ $month ][ $key ] = ( isset( $all[ $month ][ $key ] ) ? (int) $all[ $month ][ $key ] : 0 ) + 1;
		} else {
			$row                   = isset( $all[ $month ][ $key ] ) && is_array( $all[ $month ][ $key ] ) ? $all[ $month ][ $key ] : array();
			$row[ $sub ]           = ( isset( $row[ $sub ] ) ? (int) $row[ $sub ] : 0 ) + 1;
			$all[ $month ][ $key ] = $row;
		}
		krsort( $all );
		$all = array_slice( $all, 0, self::MONTHS, true );
		update_option( self::OPTION, $all, false );
	}

	/**
	 * Counts for one month.
	 *
	 * @param string $month Year and month as "Y-m". Empty for the current month.
	 * @return array<string,int>
	 */
	public static function month( $month = '' ) {
		$row = self::row( $month );
		$out = array();
		foreach ( self::KEYS as $key ) {
			$out[ $key ] = isset( $row[ $key ] ) ? (int) $row[ $key ] : 0;
		}
		return $out;
	}

	/**
	 * Sales messages of one month by kind (an estimate), largest first; kinds with 0 are left out.
	 *
	 * @param string $month Year and month as "Y-m". Empty for the current month.
	 * @return array<string,int>
	 */
	public static function kinds( $month = '' ) {
		$row   = self::row( $month );
		$kinds = isset( $row['kinds'] ) && is_array( $row['kinds'] ) ? $row['kinds'] : array();
		$out   = array();
		foreach ( Kinds::ALL as $kind ) {
			if ( ! empty( $kinds[ $kind ] ) ) {
				$out[ $kind ] = (int) $kinds[ $kind ];
			}
		}
		// Largest first; "other" stays last.
		$other = isset( $out['other'] ) ? $out['other'] : 0;
		unset( $out['other'] );
		arsort( $out );
		if ( $other ) {
			$out['other'] = $other;
		}
		return $out;
	}

	/**
	 * Stored row of one month.
	 *
	 * @param string $month Year and month as "Y-m". Empty for the current month.
	 * @return array
	 */
	private static function row( $month ) {
		$month = '' === $month ? wp_date( 'Y-m' ) : $month;
		$all   = self::all();
		return isset( $all[ $month ] ) && is_array( $all[ $month ] ) ? $all[ $month ] : array();
	}

	/**
	 * All stored months.
	 *
	 * @return array
	 */
	private static function all() {
		$all = get_option( self::OPTION, array() );
		return is_array( $all ) ? $all : array();
	}
}
