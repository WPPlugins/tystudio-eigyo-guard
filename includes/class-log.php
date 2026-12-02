<?php
/**
 * A short log of recent judgements, shown on the "Status" tab.
 *
 * Kept on purpose small and without personal data: the date and time, the form,
 * the verdict, the kinds of reasons and the sender's mail DOMAIN. A free mail
 * service (where every address belongs to someone else) is recorded only as
 * "free mail". The message, the subject, the name, the full address and the IP
 * address are never stored. At most MAX entries, none older than DAYS days.
 * The site owner can switch the log off; it is then deleted.
 *
 * @package EigyoGuard
 */

namespace TYStudio\EigyoGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Judgement log.
 */
class Log {

	const OPTION = 'eigyo_guard_log';

	/** Entries that are kept. */
	const MAX = 50;

	/** Days an entry is kept. */
	const DAYS = 30;

	/** Stored instead of the domain of a free mail service. Not a valid domain, so it never clashes with one. */
	const FREE_MAIL = 'free-mail';

	/** Reason IDs that are stored: only the IDs, never the matched words. */
	const MAX_REASONS = 8;

	/**
	 * Whether the log is on.
	 *
	 * @param array|null $s Settings (null reads them).
	 * @return bool
	 */
	public static function enabled( $s = null ) {
		$s = is_array( $s ) ? $s : Settings::get();
		return ! empty( $s['log'] );
	}

	/**
	 * The entry that would be stored for a result. Only the fields listed here.
	 *
	 * @param array $result  Result (see CF7::evaluate()).
	 * @param array $context form_title, autoreply_stopped (bool), blocked (bool).
	 * @return array
	 */
	public static function entry( array $result, array $context = array() ) {
		if ( ! empty( $result['excluded'] ) ) {
			$verdict = 'excluded';
		} elseif ( ! empty( $result['allowed'] ) ) {
			$verdict = 'allowed';
		} elseif ( ! empty( $result['sales'] ) ) {
			$verdict = 'sales';
		} else {
			$verdict = 'ok';
		}

		$reasons = array();
		foreach ( isset( $result['reasons'] ) ? (array) $result['reasons'] : array() as $reason ) {
			$id = isset( $reason['id'] ) ? preg_replace( '/[^a-z_]/', '', (string) $reason['id'] ) : '';
			if ( '' === $id || in_array( $id, $reasons, true ) ) {
				continue;
			}
			// Customer words and the neutral readings say why a message was NOT marked; keep the list short.
			$points = isset( $reason['points'] ) ? (int) $reason['points'] : 0;
			if ( $points > 0 || in_array( $id, array( 'trap', 'declared', 'known_sender', 'style_sales' ), true ) ) {
				$reasons[] = $id;
			}
		}

		$title = isset( $context['form_title'] ) ? wp_strip_all_tags( (string) $context['form_title'] ) : '';
		$title = function_exists( 'mb_substr' ) ? mb_substr( $title, 0, 80, 'UTF-8' ) : substr( $title, 0, 80 );

		return array(
			'time'      => time(),
			'form'      => isset( $result['form_id'] ) ? absint( $result['form_id'] ) : 0,
			'title'     => $title,
			'verdict'   => $verdict,
			'by'        => isset( $result['by'] ) ? sanitize_key( (string) $result['by'] ) : '',
			'reasons'   => array_slice( $reasons, 0, self::MAX_REASONS ),
			'kind'      => isset( $result['kind'] ) && in_array( $result['kind'], Kinds::ALL, true ) ? $result['kind'] : '',
			'domain'    => self::domain( isset( $result['email'] ) ? (string) $result['email'] : '' ),
			'autoreply' => ! empty( $context['autoreply_stopped'] ),
			'limited'   => ! empty( $result['limited'] ),
			'blocked'   => ! empty( $context['blocked'] ),
			'abuse'     => ! empty( $result['abuse'] ) || ! empty( $result['trap'] ),
		);
	}

	/**
	 * What is stored about the sender: the domain of a company address, or the
	 * free mail marker. Never the part before "@".
	 *
	 * @param string $email Address typed into the form.
	 * @return string
	 */
	public static function domain( $email ) {
		$domain = Detector::domain_of( $email );
		if ( '' === $domain || 1 !== preg_match( '/^[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?\.[a-z]{2,}$/', $domain ) ) {
			return '';
		}
		return Detector::is_shared_mail( $domain ) ? self::FREE_MAIL : $domain;
	}

	/**
	 * Adds an entry (when the log is on).
	 *
	 * @param array $result  Result.
	 * @param array $context See entry().
	 */
	public static function add( array $result, array $context = array() ) {
		if ( ! self::enabled() ) {
			return;
		}
		$entry = self::entry( $result, $context );
		// Read the stored log again just before writing (see Stats::bump()).
		wp_cache_delete( self::OPTION, 'options' );
		$all = self::all();
		array_unshift( $all, $entry );
		update_option( self::OPTION, self::prune( $all ), false );
	}

	/**
	 * Stored entries, newest first, without the ones that are too old.
	 *
	 * @return array[]
	 */
	public static function all() {
		$all = get_option( self::OPTION, array() );
		return self::prune( is_array( $all ) ? $all : array() );
	}

	/**
	 * Keeps the newest MAX entries that are younger than DAYS days.
	 *
	 * @param array $all Entries, newest first.
	 * @return array[]
	 */
	public static function prune( array $all ) {
		$limit = time() - self::DAYS * DAY_IN_SECONDS;
		$keep  = array();
		foreach ( $all as $row ) {
			if ( is_array( $row ) && isset( $row['time'] ) && (int) $row['time'] >= $limit ) {
				$keep[] = $row;
			}
		}
		return array_slice( $keep, 0, self::MAX );
	}

	/**
	 * Deletes the log.
	 */
	public static function clear() {
		delete_option( self::OPTION );
	}
}
