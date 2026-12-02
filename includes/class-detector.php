<?php
/**
 * Scores a form submission: how likely it is an unsolicited sales message,
 * and whether it looks like abuse of the auto-reply mail.
 *
 * Pure PHP, no WordPress functions, so it can be unit tested. Nothing is sent
 * anywhere: the check runs on the site itself.
 *
 * A message is marked as sales when
 *   1. the sender is on the "always sales" list, or
 *   2. the sender chose a "this is a sales message" option in the form, or
 *   3. the message as a whole reads like a pitch (see Model), or
 *   4. the phrase rules say so: the score reaches the threshold AND the message
 *      shows at least two different functions of a pitch (see Dictionary: offer,
 *      call to action, prices, proof...), or one that only bulk senders use;
 *      AND the style model does not say it reads like a customer (strong phrase
 *      evidence needs a clearer "customer" reading to be held back).
 *      Formal business wording alone never marks a message.
 *
 * @package EigyoGuard
 */

namespace TYStudio\EigyoGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Detector.
 */
class Detector {

	/** Score needed to flag a message, per strictness level. */
	const THRESHOLDS = array(
		'loose'    => 10,
		'standard' => 7,
		'strict'   => 5,
	);

	/** Different kinds of core evidence needed, whatever the total score is. */
	const CORE_KINDS = 2;

	/** A single kind of core evidence with this many points is enough (an opt-out line). */
	const CORE_STRONG = 5;

	/** Phrase evidence is "strong" with a score this much above the threshold ... */
	const STRONG_MARGIN = 5;

	/** ... and this many different kinds of core evidence. */
	const STRONG_KINDS = 3;

	/** Points for each word the site owner adds (counted as core evidence). */
	const EXTRA_WORD_POINTS = 3;

	/**
	 * Phrase groups that, in a contact form, practically only occur in a
	 * solicitation. Like the site owner's own words, they are not held back by
	 * the style of the message: such a request is written like a polite inquiry.
	 */
	const SURE_GROUPS = array( 'link_request' );

	/** A message longer than this (characters, without spaces) adds a point. */
	const LONG_MESSAGE = 800;

	/** Second-level labels under which organizations register names (example.co.jp). */
	const SECOND_LEVEL = array( 'co', 'ne', 'or', 'ac', 'go', 'ad', 'gr', 'ed', 'lg', 'com', 'net', 'org' );

	/**
	 * Names of mail services where each address belongs to a different person,
	 * so the whole domain must never be allowed or refused at once.
	 */
	const SHARED_MAIL = array(
		'gmail', 'googlemail', 'yahoo', 'ymail', 'outlook', 'hotmail', 'live', 'msn', 'icloud', 'me', 'mac',
		'aol', 'proton', 'protonmail', 'zoho', 'gmx', 'mail', 'docomo', 'ezweb', 'au', 'softbank', 'nifty',
		'biglobe', 'ocn', 'so-net', 'plala', 'excite', 'goo', 'infoseek', 'rakuten', 'qq', '163', 'naver',
	);

	/**
	 * Rule groups used for scoring (see Dictionary::groups()).
	 *
	 * @var array
	 */
	private $groups;

	/**
	 * Constructor.
	 *
	 * @param array|null $groups Rule groups. Null uses the built-in dictionary.
	 */
	public function __construct( $groups = null ) {
		$groups       = is_array( $groups ) ? $groups : Dictionary::groups();
		$this->groups = array();
		foreach ( $groups as $id => $group ) {
			if ( ! isset( $group['phrases'] ) || ! is_array( $group['phrases'] ) ) {
				continue;
			}
			$phrases = array();
			foreach ( $group['phrases'] as $phrase ) {
				$phrase = self::compact( self::fold( (string) $phrase ) );
				if ( '' !== $phrase ) {
					$phrases[] = $phrase;
				}
			}
			$points = isset( $group['points'] ) ? (int) $group['points'] : 0;
			$role   = isset( $group['role'] ) ? (string) $group['role'] : ( $points < 0 ? 'customer' : 'core' );
			if ( ! in_array( $role, array( 'core', 'context', 'customer' ), true ) ) {
				$role = 'context';
			}
			$this->groups[ (string) $id ] = array(
				'points'  => $points,
				'role'    => $role,
				'phrases' => array_values( array_unique( $phrases ) ),
			);
		}
	}

	/**
	 * Score threshold for a strictness level.
	 *
	 * @param string $level loose, standard or strict.
	 * @return int
	 */
	public static function threshold( $level ) {
		return isset( self::THRESHOLDS[ $level ] ) ? self::THRESHOLDS[ $level ] : self::THRESHOLDS['standard'];
	}

	/**
	 * Folds text so that spelling variants match: full-width letters and digits,
	 * half-width katakana, upper case, and common kanji/kana variants.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function fold( $text ) {
		$text = (string) $text;
		if ( function_exists( 'mb_convert_kana' ) ) {
			$text = mb_convert_kana( $text, 'asKV', 'UTF-8' );
		}
		$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
		// "HP" is short for "home page" in Japanese; only as a word of its own (not inside "php").
		$hp   = preg_replace( '/(?<![a-z])hp(?![a-z])/u', 'ホームページ', $text );
		$text = is_string( $hp ) ? $hp : $text;
		return strtr(
			$text,
			array(
				'お問合せ'   => 'お問い合わせ',
				'お問い合せ'  => 'お問い合わせ',
				'お問合わせ'  => 'お問い合わせ',
				'問合せ'    => '問い合わせ',
				'問い合せ'   => '問い合わせ',
				'問合わせ'   => '問い合わせ',
				'頂'      => 'いただ',
				'致し'     => 'いたし',
				'下さい'    => 'ください',
				'御社'     => '貴社',
				'御担当'    => 'ご担当',
				'御提案'    => 'ご提案',
				'御案内'    => 'ご案内',
				'御紹介'    => 'ご紹介',
				'御連絡'    => 'ご連絡',
				'御検討'    => 'ご検討',
				'御興味'    => 'ご興味',
				'御相談'    => 'ご相談',
				'出来'     => 'でき',
				'宜しく'    => 'よろしく',
				'お見積'    => '見積',
				'御見積'    => '見積',
				'ウェブサイト' => 'webサイト',
				'ウェブ'    => 'web',
				'％'      => '%',
				'パーセント'  => '%',
				'＆'      => '&',
			)
		);
	}

	/**
	 * Removes all white space (including the full-width space and line breaks).
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function compact( $text ) {
		$out = preg_replace( '/[\s\x{3000}]+/u', '', (string) $text );
		return is_string( $out ) ? $out : (string) $text;
	}

	/**
	 * Text as the style model reads it: folded, without white space, with web
	 * and mail addresses replaced by one sign and every number by "0", so that
	 * the model learns the way of writing and not particular names or figures.
	 *
	 * @param string $text Raw text.
	 * @return string
	 */
	public static function model_text( $text ) {
		$text = self::fold( $text );
		$text = (string) preg_replace( '~(?:https?://|www\.)[\x21-\x7e]+~u', 'ⓤ', $text );
		$text = (string) preg_replace( '~[a-z0-9._%+-]+@[a-z0-9.-]+~u', 'ⓤ', $text );
		$text = (string) preg_replace( '~[0-9]+~u', '0', $text );
		// Words that only appear in made-up names of the training messages.
		$text = str_replace( array( 'サンプル', 'テスト', '見本', 'みほん', '例示', '架空' ), '', $text );
		return self::compact( $text );
	}

	/**
	 * Counts the web addresses in a text.
	 *
	 * @param string $text Folded text.
	 * @return int
	 */
	public static function count_urls( $text ) {
		return (int) preg_match_all( '~(?:https?://|www\.)[^\s<>"\']+~i', (string) $text );
	}

	/**
	 * Whether a short field (such as a name) contains a web address or a domain.
	 *
	 * @param string $text Folded text.
	 * @return bool
	 */
	public static function has_link( $text ) {
		return 1 === preg_match( '~https?:|www\.|[a-z0-9-]+\.(?:com|net|org|info|biz|xyz|top|site|online|shop|ru|cn|io|me|jp)\b~i', (string) $text );
	}

	/**
	 * Whether a text contains Japanese characters (hiragana, katakana or kanji).
	 *
	 * @param string $text Text.
	 * @return bool
	 */
	public static function has_japanese( $text ) {
		return 1 === preg_match( '/[\x{3040}-\x{30FF}\x{4E00}-\x{9FFF}]/u', (string) $text );
	}

	/**
	 * Number of different signature-block markers in a text: phone, postal code,
	 * labelled web address, labelled mail address, ruled line, sales department.
	 * Customers rarely paste a business signature into a contact form.
	 *
	 * @param string $text Folded text (line breaks kept).
	 * @return int
	 */
	public static function signature_markers( $text ) {
		$patterns = array(
			'~(?:tel|電話|携帯|直通|フリーダイヤル)\s*[:：.／/]?\s*[(（]?0\d|0\d{1,3}-\d{2,4}-\d{3,4}~u',
			'~〒\s*\d{3}~u',
			'~(?:url|web|ホームページ|サイト)\s*[:：]\s*(?:https?://|www\.)~u',
			'~(?:mail|e-mail|email|メール)\s*[:：]\s*[a-z0-9._%+-]+@~u',
			'~[━─―＿＝=_*＊\-]{6,}|[■□◆◇]{3,}|[/／]{6,}~u',
			'~営業部|営業本部|営業担当|事業部|マーケティング部|インサイドセールス|セールス担当|カスタマーサクセス~u',
		);
		$count    = 0;
		foreach ( $patterns as $pattern ) {
			if ( 1 === preg_match( $pattern, (string) $text ) ) {
				$count++;
			}
		}
		return $count;
	}

	/**
	 * Whether a text quotes prices the way a seller does: "from 80,000 yen",
	 * "the fee is 220,000 yen", "for 10,000 yen a month", "20% as our fee".
	 * An amount alone (an order total, a customer's price range) does not count.
	 *
	 * @param string $flat Folded text without white space.
	 * @return bool
	 */
	public static function has_seller_price( $flat ) {
		$patterns = array(
			'/\d(?:万|千)?円(?:〜|～|から|より)(?!\d)/u',
			'/(?:費用|料金|価格|手数料|報酬)は[^。、]{0,15}\d[\d,.]*(?:万|千)?円/u',
			'/\d(?:万|千)?円(?:で|にて)(?:お受け|承|直せ|制作|作成|対応|ご利用|継続|ご提供|投稿|運用|代行|全部|まるごと|お作り)/u',
			'/月\d[\d,.]*(?:万|千)?円/u',
			'/\d+%を(?:報酬|手数料|頂戴|申し受け|いただ)/u',
		);
		foreach ( $patterns as $pattern ) {
			if ( 1 === preg_match( $pattern, (string) $flat ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Splits a list typed one item per line (or separated by commas) into folded, unique items.
	 *
	 * @param mixed $list String or array.
	 * @return string[]
	 */
	public static function words( $list ) {
		if ( is_string( $list ) ) {
			$list = preg_split( '/[\r\n,、]+/u', $list );
		}
		$out = array();
		foreach ( (array) $list as $word ) {
			$word = self::compact( self::fold( (string) $word ) );
			if ( '' !== $word ) {
				$out[ $word ] = true;
			}
		}
		return array_keys( $out );
	}

	/**
	 * Domain part of an email address, lower case. Empty when there is none.
	 *
	 * @param string $email Email address.
	 * @return string
	 */
	public static function domain_of( $email ) {
		$email = strtolower( trim( (string) $email ) );
		$at    = strrpos( $email, '@' );
		return false === $at ? '' : substr( $email, $at + 1 );
	}

	/**
	 * Whether a domain belongs to a mail service shared by unrelated people.
	 *
	 * @param string $domain Domain.
	 * @return bool
	 */
	public static function is_shared_mail( $domain ) {
		$labels = explode( '.', strtolower( (string) $domain ) );
		$count  = count( $labels );
		if ( $count < 2 ) {
			return false;
		}
		$name = $labels[ $count - 2 ];
		if ( $count >= 3 && in_array( $name, self::SECOND_LEVEL, true ) ) {
			$name = $labels[ $count - 3 ];
		}
		return in_array( $name, self::SHARED_MAIL, true );
	}

	/**
	 * What to put on an allow or refuse list for a sender: the domain for a
	 * company address, the full address for a shared mail service.
	 *
	 * @param string $email Email address.
	 * @return string Empty when the address is not usable.
	 */
	public static function sender_key( $email ) {
		$email  = strtolower( trim( (string) $email ) );
		$domain = self::domain_of( $email );
		if ( '' === $domain || false === strpos( $domain, '.' ) ) {
			return '';
		}
		return self::is_shared_mail( $domain ) ? $email : $domain;
	}

	/**
	 * Whether an email address matches a list of senders. An entry with a name
	 * before "@" matches that address only; otherwise the domain and its subdomains.
	 *
	 * @param string   $email   Email address.
	 * @param string[] $entries Entries from Detector::words().
	 * @return bool
	 */
	public static function sender_matches( $email, array $entries ) {
		$email  = strtolower( trim( (string) $email ) );
		$domain = self::domain_of( $email );
		if ( '' === $domain ) {
			return false;
		}
		foreach ( $entries as $entry ) {
			$entry = strtolower( (string) $entry );
			$at    = strrpos( $entry, '@' );
			if ( false !== $at && $at > 0 ) {
				if ( $email === $entry ) {
					return true;
				}
				continue;
			}
			$entry = ltrim( $entry, '@' );
			if ( '' === $entry ) {
				continue;
			}
			if ( $domain === $entry || substr( $domain, -strlen( '.' . $entry ) ) === '.' . $entry ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Analyzes one submission.
	 *
	 * @param array $input   {
	 *     @type string[] $text    Long text: message and other free-text fields.
	 *     @type string[] $short   Single-line fields such as the name, company and subject.
	 *     @type string[] $subject Subject fields (read by the style model together with $text).
	 *     @type string[] $names   Single-line fields that should hold a name or a subject (checked for links).
	 *                             Defaults to $short.
	 *     @type string[] $emails  Email addresses entered in the form.
	 *     @type string[] $choices Values chosen in dropdowns, radio buttons and checkboxes.
	 * }
	 * @param array $options {
	 *     @type string   $level            loose, standard or strict.
	 *     @type string[] $extra_words      Words that add points (set by the site owner).
	 *     @type string[] $ignore_words     Words that mark a message as never sales.
	 *     @type string[] $allow_senders    Domains or addresses that are never flagged.
	 *     @type string[] $deny_senders     Domains or addresses that are always flagged.
	 *     @type string[] $declare_words    A chosen option containing one of these means "this is a sales message".
	 *     @type bool     $require_japanese Treat a message with no Japanese text as suspicious.
	 *     @type bool     $model            False turns the style model off (phrase rules only).
	 * }
	 * @return array {
	 *     @type int    $score         Total points.
	 *     @type int    $core          Points of core evidence.
	 *     @type int    $core_kinds    Number of different kinds of core evidence.
	 *     @type int    $threshold     Points needed to flag.
	 *     @type bool   $sales         Flagged as a sales message.
	 *     @type string $by            Why it was flagged: score, style, declared, sender. Empty when not flagged.
	 *     @type bool   $rules         Whether the phrase rules alone would flag it.
	 *     @type float|null $style     Score of the style model (positive reads like a pitch), null when not used.
	 *     @type bool   $allowed       Skipped because of an allowed sender or an ignore word.
	 *     @type bool   $abuse         Looks like auto-reply abuse (the auto-reply should not be sent).
	 *     @type array  $reasons       List of array( id, points, match, role ).
	 *     @type array  $abuse_reasons List of reason IDs.
	 * }
	 */
	public function analyze( array $input, array $options = array() ) {
		$text    = isset( $input['text'] ) ? (array) $input['text'] : array();
		$short   = isset( $input['short'] ) ? (array) $input['short'] : array();
		$names   = isset( $input['names'] ) ? (array) $input['names'] : $short;
		$emails  = isset( $input['emails'] ) ? (array) $input['emails'] : array();
		$choices = isset( $input['choices'] ) ? (array) $input['choices'] : array();

		$level     = isset( $options['level'] ) ? (string) $options['level'] : 'standard';
		$threshold = self::threshold( $level );

		$raw_all = implode( "\n", array_map( 'strval', array_merge( $short, $text ) ) );
		$folded  = self::fold( $raw_all );
		$flat    = self::compact( $folded );

		$result = array(
			'score'         => 0,
			'core'          => 0,
			'core_kinds'    => 0,
			'threshold'     => $threshold,
			'sales'         => false,
			'by'            => '',
			'allowed'       => false,
			'abuse'         => false,
			'reasons'       => array(),
			'abuse_reasons' => array(),
		);

		// Auto-reply abuse: a link in the name field, or no Japanese at all.
		foreach ( $names as $value ) {
			if ( self::has_link( self::fold( (string) $value ) ) ) {
				$result['abuse_reasons'][] = 'link_in_short_field';
				break;
			}
		}
		$message_text = implode( "\n", array_map( 'strval', $text ) );
		if ( ! empty( $options['require_japanese'] ) && '' !== trim( $message_text ) && ! self::has_japanese( $raw_all ) ) {
			$result['abuse_reasons'][] = 'no_japanese';
		}
		$result['abuse'] = ! empty( $result['abuse_reasons'] );

		// Allowed senders and ignore words: never flagged as sales.
		$allow = isset( $options['allow_senders'] ) ? self::words( $options['allow_senders'] ) : array();
		foreach ( $emails as $email ) {
			if ( self::sender_matches( (string) $email, $allow ) ) {
				$result['allowed'] = true;
				return $result;
			}
		}
		$ignore_words = isset( $options['ignore_words'] ) ? self::words( $options['ignore_words'] ) : array();
		foreach ( $ignore_words as $word ) {
			if ( false !== strpos( $flat, $word ) ) {
				$result['allowed'] = true;
				return $result;
			}
		}

		// Phrase groups: each group counts once.
		foreach ( $this->groups as $id => $group ) {
			foreach ( $group['phrases'] as $phrase ) {
				if ( false !== strpos( $flat, $phrase ) ) {
					$result['reasons'][] = array(
						'id'     => $id,
						'points' => $group['points'],
						'match'  => $phrase,
						'role'   => $group['role'],
					);
					break;
				}
			}
		}

		// Words added by the site owner: each one counts, as core evidence.
		$extra_words = isset( $options['extra_words'] ) ? self::words( $options['extra_words'] ) : array();
		$owner_words = false;
		foreach ( $extra_words as $word ) {
			if ( false !== strpos( $flat, $word ) ) {
				$owner_words         = true;
				$result['reasons'][] = array(
					'id'     => 'extra_word',
					'points' => self::EXTRA_WORD_POINTS,
					'match'  => $word,
					'role'   => 'core',
				);
			}
		}

		// Prices written the way a seller quotes them (when no price phrase matched above).
		$has_price = false;
		foreach ( $result['reasons'] as $reason ) {
			if ( 'price_quote' === $reason['id'] ) {
				$has_price = true;
				break;
			}
		}
		if ( ! $has_price && self::has_seller_price( $flat ) ) {
			$result['reasons'][] = array(
				'id'     => 'price_quote',
				'points' => 2,
				'match'  => '',
				'role'   => 'core',
			);
		}

		// A business signature pasted into the form.
		$markers = self::signature_markers( $folded );
		if ( $markers >= 2 ) {
			$result['reasons'][] = array(
				'id'     => 'signature_block',
				'points' => 2,
				'match'  => (string) $markers,
				'role'   => 'context',
			);
		}

		// "I am X of company Y".
		if ( false !== strpos( $flat, 'と申します' ) && 1 === preg_match( '/株式会社|有限会社|合同会社|\(株\)|㈱/u', $flat ) ) {
			$result['reasons'][] = array(
				'id'     => 'company_intro',
				'points' => 1,
				'match'  => 'と申します',
				'role'   => 'context',
			);
		}

		// Links: real inquiries rarely contain several.
		$urls = self::count_urls( $folded );
		if ( $urls >= 3 ) {
			$result['reasons'][] = array(
				'id'     => 'many_links',
				'points' => 3,
				'match'  => (string) $urls,
				'role'   => 'context',
			);
		} elseif ( $urls >= 1 ) {
			$result['reasons'][] = array(
				'id'     => 'has_link',
				'points' => 1,
				'match'  => (string) $urls,
				'role'   => 'context',
			);
		}

		// Very long messages.
		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $flat, 'UTF-8' ) : strlen( $flat );
		if ( $length > self::LONG_MESSAGE ) {
			$result['reasons'][] = array(
				'id'     => 'long_message',
				'points' => 1,
				'match'  => (string) $length,
				'role'   => 'context',
			);
		}

		$strong = false;
		foreach ( $result['reasons'] as $reason ) {
			$result['score'] += $reason['points'];
			if ( 'core' === $reason['role'] ) {
				$result['core'] += $reason['points'];
				$result['core_kinds']++;
				if ( $reason['points'] >= self::CORE_STRONG ) {
					$strong = true;
				}
			}
		}
		$by_rules        = $result['score'] >= $threshold && ( $strong || $result['core_kinds'] >= self::CORE_KINDS );
		$result['rules'] = $by_rules;
		$sure            = (bool) array_intersect( self::SURE_GROUPS, array_column( $result['reasons'], 'id' ) );

		// The style model: how the message reads as a whole.
		$style  = null;
		$levels = null;
		if ( ! isset( $options['model'] ) || false !== $options['model'] ) {
			$levels = Model::levels( $level );
			if ( null !== $levels ) {
				$subject = isset( $input['subject'] ) ? implode( "\n", array_map( 'strval', (array) $input['subject'] ) ) : '';
				$read    = self::model_text( $subject . "\n" . $message_text );
				$style   = Model::score( $read );
				if ( Model::length( $read ) < Model::short_length() ) {
					// Little text adds up to a small score: a short message needs less to count as a pitch.
					$levels['high'] = $levels['short'];
				}
			}
		}
		$result['style'] = null === $style ? null : round( $style, 2 );

		if ( null === $style ) {
			// No model, or too little text: the phrase rules decide.
			if ( $by_rules ) {
				$result['sales'] = true;
				$result['by']    = 'score';
			}
		} elseif ( $by_rules && $sure ) {
			// A kind of request that only solicitations make, however politely it is written.
			$result['sales'] = true;
			$result['by']    = 'score';
		} elseif ( $style >= $levels['high'] ) {
			// Reads like a pitch as a whole, whatever phrases it uses.
			$result['sales'] = true;
			$result['by']    = $by_rules ? 'score' : 'style';
		} elseif ( $by_rules && ( $owner_words || $style >= $levels['low'] ) ) {
			// Pitch phrases, and the style does not contradict them
			// (words the site owner added count whatever the style says).
			$result['sales'] = true;
			$result['by']    = 'score';
		} elseif ( $by_rules && $style >= $levels['floor']
			&& $result['score'] >= $threshold + self::STRONG_MARGIN && $result['core_kinds'] >= self::STRONG_KINDS ) {
			// Many different pitch phrases: only a style that clearly reads like a customer holds it back.
			$result['sales'] = true;
			$result['by']    = 'score';
		}
		if ( null !== $style ) {
			$style_id = 'style_neutral';
			if ( $style >= $levels['high'] ) {
				$style_id = 'style_sales';
			} elseif ( $style < $levels['low'] ) {
				$style_id = 'style_customer';
			}
			$result['reasons'][] = array(
				'id'     => $style_id,
				'points' => 0,
				'match'  => sprintf( '%+.1f', $style ),
				'role'   => 'context',
			);
		}

		// The sender said so: chose a "sales" option in the form.
		$declare = isset( $options['declare_words'] ) ? self::words( $options['declare_words'] ) : array();
		if ( $declare && $choices ) {
			$chosen = self::compact( self::fold( implode( "\n", array_map( 'strval', $choices ) ) ) );
			foreach ( $declare as $word ) {
				if ( false !== strpos( $chosen, $word ) ) {
					array_unshift(
						$result['reasons'],
						array(
							'id'     => 'declared',
							'points' => 0,
							'match'  => $word,
							'role'   => 'core',
						)
					);
					$result['sales'] = true;
					$result['by']    = 'declared';
					break;
				}
			}
		}

		// A sender the site owner marked as "always sales".
		$deny = isset( $options['deny_senders'] ) ? self::words( $options['deny_senders'] ) : array();
		foreach ( $emails as $email ) {
			if ( self::sender_matches( (string) $email, $deny ) ) {
				array_unshift(
					$result['reasons'],
					array(
						'id'     => 'known_sender',
						'points' => 0,
						'match'  => self::sender_key( (string) $email ),
						'role'   => 'core',
					)
				);
				$result['sales'] = true;
				$result['by']    = 'sender';
				break;
			}
		}

		return $result;
	}
}
