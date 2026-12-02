<?php
/**
 * The style model: a small statistical model that scores how much a message
 * reads like a sales pitch, from the pairs and triples of characters in it.
 *
 * It is shipped with the plugin as plain numbers (includes/model-data.php) and
 * runs on the site itself. Nothing is sent anywhere, and it does not learn from
 * the site's messages. The numbers were fitted to several hundred sales
 * messages and genuine inquiries (invented ones, and real ones published on the
 * web); how well they do on messages they never saw is in tests/model-report.json.
 *
 * Pure PHP, no WordPress functions, so it can be unit tested.
 *
 * @package EigyoGuard
 */

namespace TYStudio\EigyoGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Style model.
 */
class Model {

	/** Texts shorter than this (characters) are not scored: too little to go on. */
	const MIN_LENGTH = 15;

	/**
	 * Loaded model data, false when there is none.
	 *
	 * @var array|false|null
	 */
	private static $data = null;

	/**
	 * Model data: bias, weights and the decision levels they were tuned with.
	 *
	 * @return array|false
	 */
	public static function data() {
		if ( null === self::$data ) {
			$file       = __DIR__ . '/model-data.php';
			$data       = is_readable( $file ) ? require $file : false;
			self::$data = is_array( $data ) && isset( $data['weights'], $data['bias'], $data['levels'] ) ? $data : false;
		}
		return self::$data;
	}

	/**
	 * Replaces the model data (for tests and add-ons). Null reloads the bundled file.
	 *
	 * @param array|false|null $data Model data.
	 */
	public static function set_data( $data ) {
		self::$data = $data;
	}

	/**
	 * The decision levels for a strictness: "high" marks a message on the style
	 * alone, "low" is the least the style must reach for the phrase rules to mark
	 * it, and "floor" is that least when the phrase evidence is strong. "short"
	 * takes the place of "high" for short messages (see short_length()).
	 *
	 * @param string $level loose, standard or strict.
	 * @return array{high:float, low:float, floor:float, short:float}|null Null without a model.
	 */
	public static function levels( $level ) {
		$data = self::data();
		if ( false === $data ) {
			return null;
		}
		$levels = isset( $data['levels'][ $level ] ) ? $data['levels'][ $level ] : $data['levels']['standard'];
		return array(
			'high'  => (float) $levels['high'],
			'low'   => (float) $levels['low'],
			'floor' => isset( $levels['floor'] ) ? (float) $levels['floor'] : (float) $levels['low'],
			'short' => isset( $levels['short'] ) ? min( (float) $levels['short'], (float) $levels['high'] ) : (float) $levels['high'],
		);
	}

	/**
	 * Messages with fewer characters than this are "short". A short message has
	 * fewer character sequences to add up, so its score stays small whatever it
	 * says; the "short" level allows for that. 0 when the model has no such level.
	 *
	 * @return int
	 */
	public static function short_length() {
		$data = self::data();
		return false !== $data && isset( $data['short_len'] ) ? (int) $data['short_len'] : 0;
	}

	/**
	 * Number of characters of a text, counted like score() counts them.
	 *
	 * @param string $text Text from Detector::model_text().
	 * @return int
	 */
	public static function length( $text ) {
		$chars = preg_split( '//u', (string) $text, -1, PREG_SPLIT_NO_EMPTY );
		return is_array( $chars ) ? count( $chars ) : 0;
	}

	/**
	 * Score of a text: positive reads like a sales pitch, negative like a customer.
	 *
	 * @param string $text Text from Detector::model_text().
	 * @return float|null Null when there is no model or the text is too short.
	 */
	public static function score( $text ) {
		$data = self::data();
		if ( false === $data ) {
			return null;
		}
		$chars = preg_split( '//u', (string) $text, -1, PREG_SPLIT_NO_EMPTY );
		$count = is_array( $chars ) ? count( $chars ) : 0;
		if ( $count < self::MIN_LENGTH ) {
			return null;
		}
		$weights = $data['weights'];
		$seen    = array();
		$sum     = (float) $data['bias'];
		for ( $i = 0; $i < $count - 1; $i++ ) {
			$two = $chars[ $i ] . $chars[ $i + 1 ];
			if ( ! isset( $seen[ $two ] ) ) {
				$seen[ $two ] = true;
				if ( isset( $weights[ $two ] ) ) {
					$sum += $weights[ $two ];
				}
			}
			if ( $i < $count - 2 ) {
				$three = $two . $chars[ $i + 2 ];
				if ( ! isset( $seen[ $three ] ) ) {
					$seen[ $three ] = true;
					if ( isset( $weights[ $three ] ) ) {
						$sum += $weights[ $three ];
					}
				}
			}
		}
		return $sum;
	}
}
