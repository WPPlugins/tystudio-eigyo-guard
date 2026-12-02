<?php
/**
 * Settings: storage, sanitizing, and the one-click "teach" links that arrive in
 * the site owner's mail. The admin screen itself is in Admin.
 *
 * @package EigyoGuard
 */

namespace TYStudio\EigyoGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin settings.
 */
class Settings {

	const OPTION = 'eigyo_guard_settings';
	const GROUP  = 'eigyo_guard_settings_group';
	const PAGE   = 'eigyo-guard';

	/**
	 * The page about the paid add-on: what it adds, its plans and prices. Only a link;
	 * nothing is requested from it. When empty, the note about the add-on on the
	 * "Status" tab is hidden. Its wording is in Admin::pro_offer_text().
	 */
	const PRO_URL = 'https://tystudio-jp.github.io/eigyo-guard/';

	/** Longest list that is kept (lines). */
	const MAX_WORDS = 300;

	/**
	 * Options in a "kind of inquiry" field that mean "this is a sales message".
	 * Japanese only: this is what Japanese forms call it.
	 */
	const DECLARE_WORDS = "営業目的\n営業のご連絡\n営業のご案内\n営業・売り込み\n営業・ご提案\n営業・提案\n営業・勧誘\nご提案・営業\n提案・営業\nセールス\n売り込み\n勧誘";

	/** The English default of the subject mark (a saved copy of it is read as "default"). */
	const EN_PREFIX = '[Possible sales]';

	/** The English default of the notice (a saved copy of it is read as "default"). */
	const EN_NOTICE = 'We do not accept sales or solicitation through this form.';

	/**
	 * Japanese defaults, used on a Japanese site until a translation is installed,
	 * so that the mark and the notice are Japanese from the first day.
	 */
	const JA_PREFIX = '【営業の可能性】';
	const JA_NOTICE = '当フォームからの営業・売り込み・勧誘はお断りします。セールス目的の送信はご遠慮ください。';

	/**
	 * Puts the mark at the start of a subject. Japanese subjects have no space after a
	 * full-width closing bracket or punctuation (【重要】お知らせ); any other mark, such as
	 * "[Possible sales]", is followed by one space. A subject that already starts with the
	 * mark (with or without the space) is left as it is, so the mark is never added twice.
	 *
	 * @param string $subject The subject.
	 * @param string $prefix  The mark; empty means no mark.
	 * @return string
	 */
	public static function tag_subject( $subject, $prefix ) {
		$subject = (string) $subject;
		$prefix  = self::trim_mark( $prefix );
		if ( '' === $prefix || self::is_tagged( $subject, $prefix ) ) {
			return $subject;
		}
		if ( '' === $subject ) {
			return $prefix;
		}
		return $prefix . self::tag_separator( $prefix ) . $subject;
	}

	/**
	 * Whether a subject already starts with the mark (tagged with or without the space).
	 *
	 * @param string $subject The subject.
	 * @param string $prefix  The mark.
	 * @return bool
	 */
	public static function is_tagged( $subject, $prefix ) {
		$prefix = self::trim_mark( $prefix );
		return '' !== $prefix && 0 === strpos( self::trim_mark( $subject ), $prefix );
	}

	/**
	 * Removes spaces around a mark or subject, including no-break spaces (U+00A0) and
	 * ideographic spaces (U+3000), which trim() and sanitize_text_field() leave in place.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function trim_mark( $text ) {
		$trimmed = preg_replace( '/^[\s\x{00A0}\x{3000}]+|[\s\x{00A0}\x{3000}]+$/u', '', (string) $text );
		return null === $trimmed ? trim( (string) $text ) : $trimmed;
	}

	/**
	 * What goes between the mark and the subject: nothing after a full-width closing
	 * bracket or full-width punctuation, otherwise one space.
	 *
	 * @param string $prefix The mark.
	 * @return string
	 */
	public static function tag_separator( $prefix ) {
		return preg_match( '/[】］）〕》」』〉｝〗〙〛。、！？：]$/u', (string) $prefix ) ? '' : ' ';
	}

	/**
	 * Whether the site language is Japanese.
	 *
	 * @return bool
	 */
	public static function is_japanese_site() {
		return 0 === strpos( (string) get_locale(), 'ja' );
	}

	/**
	 * Default subject mark and notice, in the language of the site.
	 *
	 * @return array{subject_prefix:string,notice_text:string}
	 */
	public static function default_texts() {
		$prefix = __( '[Possible sales]', 'tystudio-eigyo-guard' );
		$notice = __( 'We do not accept sales or solicitation through this form.', 'tystudio-eigyo-guard' );
		if ( self::is_japanese_site() ) {
			// No Japanese translation loaded yet: use the built-in Japanese.
			if ( self::EN_PREFIX === $prefix ) {
				$prefix = self::JA_PREFIX;
			}
			if ( self::EN_NOTICE === $notice ) {
				$notice = self::JA_NOTICE;
			}
		}
		return array(
			'subject_prefix' => $prefix,
			'notice_text'    => $notice,
		);
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		$texts = self::default_texts();
		return array(
			'level'                => 'standard',
			'subject_prefix'       => $texts['subject_prefix'],
			'redirect_to'          => '',
			'add_header'           => true,
			'mail_note'            => 'flagged',
			'trap'                 => true,
			'stop_autoreply_sales' => true,
			'stop_autoreply_abuse' => true,
			'require_japanese'     => true,
			'rate_limit'           => 5,
			'rate_action'          => 'autoreply',
			'extra_words'          => '',
			'ignore_words'         => '',
			'allow_senders'        => '',
			'deny_senders'         => '',
			'declare_words'        => self::DECLARE_WORDS,
			'notice_text'          => $texts['notice_text'],
			'notice_auto'          => false,
			'log'                  => true,
			'excluded_forms'       => array(),
		);
	}

	/**
	 * Current settings merged with defaults. A subject mark or notice that was
	 * saved while the screen was still in English (the English default) is read
	 * as "default", so that it follows the language of the site.
	 *
	 * @return array
	 */
	public static function get() {
		$saved    = get_option( self::OPTION, array() );
		$defaults = self::defaults();
		$s        = array_merge( $defaults, is_array( $saved ) ? $saved : array() );
		$s['subject_prefix'] = self::trim_mark( $s['subject_prefix'] );
		if ( self::EN_PREFIX === $s['subject_prefix'] ) {
			$s['subject_prefix'] = $defaults['subject_prefix'];
		}
		if ( self::EN_NOTICE === $s['notice_text'] ) {
			$s['notice_text'] = $defaults['notice_text'];
		}
		$s['excluded_forms'] = self::clean_form_ids( $s['excluded_forms'] );
		return $s;
	}

	/**
	 * Whether a form is left out of the judgement (only its auto-reply is protected).
	 *
	 * @param int|string $form_id Form ID.
	 * @param array|null $s       Settings (null reads them).
	 * @return bool
	 */
	public static function is_excluded( $form_id, $s = null ) {
		$s  = is_array( $s ) ? $s : self::get();
		$id = absint( $form_id );
		return $id > 0 && in_array( $id, self::clean_form_ids( isset( $s['excluded_forms'] ) ? $s['excluded_forms'] : array() ), true );
	}

	/**
	 * A list of form IDs: positive integers, unique, sorted.
	 *
	 * @param mixed $ids IDs.
	 * @return int[]
	 */
	public static function clean_form_ids( $ids ) {
		$out = array();
		foreach ( is_array( $ids ) ? $ids : array() as $id ) {
			if ( ! is_int( $id ) && ! ( is_string( $id ) && ctype_digit( $id ) ) ) {
				continue;
			}
			// (int), not absint(): a negative number is dropped, not turned into a positive ID.
			$id = (int) $id;
			if ( $id > 0 ) {
				$out[ $id ] = $id;
			}
		}
		ksort( $out );
		return array_values( $out );
	}

	/**
	 * Phrase groups used for detection.
	 *
	 * @return array
	 */
	public static function groups() {
		/**
		 * Filters the phrase groups (see Dictionary::groups()).
		 *
		 * @param array $groups Groups keyed by ID: array( 'points' => int, 'role' => string, 'phrases' => string[] ).
		 */
		$groups = apply_filters( 'eigyo_guard_groups', Dictionary::groups() );
		return is_array( $groups ) ? $groups : Dictionary::groups();
	}

	/**
	 * Options for Detector::analyze() from the settings.
	 *
	 * @param array $s Settings.
	 * @return array
	 */
	public static function detector_options( array $s ) {
		return array(
			'level'            => $s['level'],
			'extra_words'      => $s['extra_words'],
			'ignore_words'     => $s['ignore_words'],
			'allow_senders'    => $s['allow_senders'],
			'deny_senders'     => $s['deny_senders'],
			'declare_words'    => $s['declare_words'],
			'require_japanese' => ! empty( $s['require_japanese'] ),
		);
	}

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_learn' ), 20 );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'after_update' ), 10, 2 );
		Admin::init();
	}

	/**
	 * After the settings were saved: switching the log off deletes it.
	 *
	 * @param mixed $old   Old value.
	 * @param mixed $value New value.
	 */
	public static function after_update( $old, $value ) {
		if ( is_array( $value ) && empty( $value['log'] ) ) {
			Log::clear();
		}
	}

	/**
	 * Registers the option.
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/** Parts of the settings that one form of the admin screen posts. */
	const SECTIONS = array( 'main', 'forms' );

	/** Settings of the "forms" part; all others belong to "main". */
	const FORM_KEYS = array( 'excluded_forms' );

	/**
	 * Sanitizes the submitted settings. Safe to run twice (core may do that).
	 *
	 * The admin screen posts one part at a time (in "_sections"); the settings of
	 * the other part are kept. Without "_sections" the input is a whole set of
	 * settings, as before 0.2.0; settings added in 0.2.0 that it does not contain
	 * keep their current value.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$current  = self::get();
		$whole    = ! isset( $input['_sections'] );
		$sections = $whole ? self::SECTIONS : array_intersect( self::SECTIONS, array_map( 'strval', (array) $input['_sections'] ) );
		$clean    = self::defaults();

		if ( isset( $input['level'] ) && isset( Detector::THRESHOLDS[ $input['level'] ] ) ) {
			$clean['level'] = (string) $input['level'];
		}

		$clean['subject_prefix'] = isset( $input['subject_prefix'] ) ? self::trim_mark( self::limit( self::trim_mark( sanitize_text_field( (string) $input['subject_prefix'] ) ), 40 ) ) : '';

		$redirect             = isset( $input['redirect_to'] ) ? sanitize_email( (string) $input['redirect_to'] ) : '';
		$clean['redirect_to'] = is_email( $redirect ) ? $redirect : '';

		foreach ( array( 'add_header', 'trap', 'stop_autoreply_sales', 'stop_autoreply_abuse', 'require_japanese' ) as $key ) {
			$clean[ $key ] = ! empty( $input[ $key ] );
		}

		if ( isset( $input['mail_note'] ) && in_array( $input['mail_note'], array( 'none', 'flagged', 'all' ), true ) ) {
			$clean['mail_note'] = $input['mail_note'];
		}

		$clean['rate_limit'] = isset( $input['rate_limit'] ) ? min( 50, absint( $input['rate_limit'] ) ) : 0;
		if ( isset( $input['rate_action'] ) && in_array( $input['rate_action'], array( 'autoreply', 'block' ), true ) ) {
			$clean['rate_action'] = $input['rate_action'];
		}

		foreach ( array( 'extra_words', 'ignore_words', 'declare_words' ) as $key ) {
			$clean[ $key ] = isset( $input[ $key ] ) ? self::clean_list( (string) $input[ $key ] ) : '';
		}
		foreach ( array( 'allow_senders', 'deny_senders' ) as $key ) {
			$clean[ $key ] = isset( $input[ $key ] ) ? self::clean_senders( (string) $input[ $key ] ) : '';
		}

		$clean['notice_text'] = isset( $input['notice_text'] ) ? self::limit( sanitize_text_field( (string) $input['notice_text'] ), 200 ) : '';

		foreach ( array( 'notice_auto', 'log' ) as $key ) {
			$clean[ $key ] = $whole && ! array_key_exists( $key, $input ) ? ! empty( $current[ $key ] ) : ! empty( $input[ $key ] );
		}
		$clean['excluded_forms'] = $whole && ! array_key_exists( 'excluded_forms', $input )
			? $current['excluded_forms']
			: self::clean_form_ids( isset( $input['excluded_forms'] ) ? $input['excluded_forms'] : array() );
		if ( isset( $input['shown_forms'] ) ) {
			// The "Forms" tab says which forms it showed; forms it did not show keep their choice.
			$shown                   = self::clean_form_ids( $input['shown_forms'] );
			$kept                    = array_diff( $current['excluded_forms'], $shown );
			$clean['excluded_forms'] = self::clean_form_ids( array_merge( $clean['excluded_forms'], $kept ) );
		}

		// Keep the part that was not posted.
		foreach ( array_keys( $clean ) as $key ) {
			$part = in_array( $key, self::FORM_KEYS, true ) ? 'forms' : 'main';
			if ( ! in_array( $part, $sections, true ) ) {
				$clean[ $key ] = $current[ $key ];
			}
		}
		return $clean;
	}

	/**
	 * Cuts a string to a number of characters.
	 *
	 * @param string $text Text.
	 * @param int    $max  Characters.
	 * @return string
	 */
	private static function limit( $text, $max ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max, 'UTF-8' ) : substr( $text, 0, $max );
	}

	/**
	 * One item per line: trimmed, no empty lines, no duplicates, at most MAX_WORDS.
	 *
	 * @param string $raw Text from a textarea.
	 * @return string
	 */
	public static function clean_list( $raw ) {
		$lines = preg_split( '/\r\n|\r|\n/', sanitize_textarea_field( $raw ) );
		$out   = array();
		foreach ( (array) $lines as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$out[ $line ] = true;
			}
		}
		return implode( "\n", array_slice( array_keys( $out ), 0, self::MAX_WORDS ) );
	}

	/**
	 * A valid entry of a sender list, or an empty string.
	 * A whole shared mail service (such as a free mail domain) is refused:
	 * it would allow or mark every customer who uses that service.
	 *
	 * @param string $entry Domain or email address.
	 * @return string
	 */
	public static function clean_sender( $entry ) {
		$entry = strtolower( trim( sanitize_text_field( (string) $entry ) ) );
		$entry = ltrim( $entry, '@' );
		if ( 1 !== preg_match( '/^(?:[a-z0-9._%+-]+@)?[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?\.[a-z]{2,}$/', $entry ) ) {
			return '';
		}
		if ( false === strpos( $entry, '@' ) && Detector::is_shared_mail( $entry ) ) {
			return '';
		}
		return $entry;
	}

	/**
	 * A sender list: one valid domain or address per line.
	 *
	 * @param string $raw Text from a textarea.
	 * @return string
	 */
	public static function clean_senders( $raw ) {
		$out = array();
		foreach ( explode( "\n", self::clean_list( $raw ) ) as $line ) {
			$entry = self::clean_sender( $line );
			if ( '' !== $entry ) {
				$out[ $entry ] = true;
			}
		}
		return implode( "\n", array_keys( $out ) );
	}

	/**
	 * Link for the site owner's mail: opens the settings page and asks to put
	 * the sender on a list. Nothing changes until the owner confirms there.
	 *
	 * @param string $action allow or deny.
	 * @param string $sender Domain or address.
	 * @return string
	 */
	public static function learn_url( $action, $sender ) {
		$action = 'allow' === $action ? 'allow' : 'deny';
		$sender = self::clean_sender( $sender );
		return add_query_arg(
			array(
				'page'          => self::PAGE,
				'eguard_learn'  => $action,
				'eguard_sender' => rawurlencode( $sender ),
				'eguard_sig'    => self::learn_signature( $action, $sender ),
			),
			admin_url( 'options-general.php' )
		);
	}

	/**
	 * Signature of a "teach" link. The link is sent by mail, where a nonce cannot
	 * be used (a nonce belongs to a login session and expires within a day), so
	 * the link is signed with the site's secret keys instead. A link with a wrong
	 * signature is ignored. Following a valid link only shows a question; the
	 * change itself needs a nonce-checked POST by an administrator.
	 *
	 * @param string $action allow or deny.
	 * @param string $sender Cleaned sender.
	 * @return string
	 */
	private static function learn_signature( $action, $sender ) {
		return substr( wp_hash( 'eigyo_guard_learn|' . $action . '|' . $sender, 'nonce' ), 0, 24 );
	}

	/**
	 * The "teach" request from a mail link, when its signature is valid.
	 *
	 * @return array|null Array with "action" and "sender", or null.
	 */
	public static function signed_learn_request() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Mail link: checked against its signature below, before anything is used.
		if ( ! isset( $_GET['eguard_learn'], $_GET['eguard_sender'], $_GET['eguard_sig'] ) ) {
			return null;
		}
		$sig    = sanitize_key( wp_unslash( $_GET['eguard_sig'] ) );
		$action = 'allow' === sanitize_key( wp_unslash( $_GET['eguard_learn'] ) ) ? 'allow' : 'deny';
		$sender = self::clean_sender( rawurldecode( sanitize_text_field( wp_unslash( $_GET['eguard_sender'] ) ) ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( '' === $sender || ! hash_equals( self::learn_signature( $action, $sender ), $sig ) ) {
			return null;
		}
		return array(
			'action' => $action,
			'sender' => $sender,
		);
	}

	/**
	 * Puts a sender on the "never mark" or the "always sales" list after the
	 * owner confirmed it on the settings page.
	 */
	public static function handle_learn() {
		if ( ! isset( $_POST['eigyo_guard_learn_nonce'] ) ) {
			return;
		}
		check_admin_referer( 'eigyo_guard_learn', 'eigyo_guard_learn_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to change these settings.', 'tystudio-eigyo-guard' ), 403 );
		}

		$action = isset( $_POST['eigyo_guard_learn'] ) && 'allow' === sanitize_key( wp_unslash( $_POST['eigyo_guard_learn'] ) ) ? 'allow' : 'deny';
		$sender = isset( $_POST['eigyo_guard_sender'] ) ? self::clean_sender( sanitize_text_field( wp_unslash( $_POST['eigyo_guard_sender'] ) ) ) : '';
		$done   = 'invalid';
		if ( '' !== $sender ) {
			self::add_sender( $action, $sender );
			$done = $action;
		}
		// The result is shown once on the next page view (no query argument to read back).
		set_transient( self::learned_key(), $done, 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Key of the one-time notice after a sender was added.
	 *
	 * @return string
	 */
	public static function learned_key() {
		return 'eigyo_guard_learned_' . get_current_user_id();
	}

	/**
	 * Adds a sender to one list and removes it from the other.
	 *
	 * @param string $action allow or deny.
	 * @param string $sender Clean domain or address.
	 */
	public static function add_sender( $action, $sender ) {
		$s     = self::get();
		$to    = 'allow' === $action ? 'allow_senders' : 'deny_senders';
		$from  = 'allow' === $action ? 'deny_senders' : 'allow_senders';
		$add   = array_filter( explode( "\n", (string) $s[ $to ] ) );
		$add[] = $sender;
		$keep  = array();
		foreach ( array_filter( explode( "\n", (string) $s[ $from ] ) ) as $entry ) {
			if ( $entry !== $sender ) {
				$keep[] = $entry;
			}
		}
		$s[ $to ]   = implode( "\n", array_unique( $add ) );
		$s[ $from ] = implode( "\n", $keep );
		update_option( self::OPTION, self::sanitize( $s ) );
	}

	/**
	 * Human-readable names of the reasons.
	 *
	 * @return array<string,string>
	 */
	public static function reason_labels() {
		return array(
			'trap'                => __( 'Sent by an automatic tool (it filled in a field that people cannot see)', 'tystudio-eigyo-guard' ),
			'declared'            => __( 'The sender chose a sales option in the form', 'tystudio-eigyo-guard' ),
			'known_sender'        => __( 'A sender on your "always sales" list', 'tystudio-eigyo-guard' ),
			'unsubscribe'         => __( 'Offers to stop sending, or says it is a sales message', 'tystudio-eigyo-guard' ),
			'form_channel'        => __( 'Says it is writing through your contact form', 'tystudio-eigyo-guard' ),
			'sales_offer'         => __( 'Offers a proposal, an introduction or a partnership', 'tystudio-eigyo-guard' ),
			'cta'                 => __( 'Asks for a meeting or a reply, or offers to send sales material', 'tystudio-eigyo-guard' ),
			'price_quote'         => __( 'Quotes its own prices and terms', 'tystudio-eigyo-guard' ),
			'proof'               => __( 'Shows off results and numbers', 'tystudio-eigyo-guard' ),
			'free_offer'          => __( 'Free, no-risk or limited-time offer', 'tystudio-eigyo-guard' ),
			'audience'            => __( 'Written for a kind of business, not for you', 'tystudio-eigyo-guard' ),
			'site_critique'       => __( 'Points out a weakness of your website or business', 'tystudio-eigyo-guard' ),
			'interest_hook'       => __( '"If you are interested": expects that you may not be', 'tystudio-eigyo-guard' ),
			'recruiter'           => __( 'A staffing agency offering candidates', 'tystudio-eigyo-guard' ),
			'event_invite'        => __( 'Invitation to a seminar or an exhibition', 'tystudio-eigyo-guard' ),
			'own_service'         => __( 'Describes the sender\'s own service', 'tystudio-eigyo-guard' ),
			'paid_media'          => __( 'Paid interview, listing or award offer', 'tystudio-eigyo-guard' ),
			'link_request'        => __( 'Asks for a link to their own website', 'tystudio-eigyo-guard' ),
			'ma_realestate'       => __( 'Merger, acquisition or property offer', 'tystudio-eigyo-guard' ),
			'cold_open'           => __( 'A first contact out of the blue', 'tystudio-eigyo-guard' ),
			'no_recipient'        => __( 'Addressed to "the person in charge" instead of a name', 'tystudio-eigyo-guard' ),
			'saw_website'         => __( 'Says it saw your website', 'tystudio-eigyo-guard' ),
			'business_tone'       => __( 'Business wording ("your company", "our company")', 'tystudio-eigyo-guard' ),
			'pitch_close'         => __( 'Closing line asking you to consider it', 'tystudio-eigyo-guard' ),
			'sales_topic'         => __( 'Common sales topic (marketing, recruiting, subsidies, cost cutting...)', 'tystudio-eigyo-guard' ),
			'signature_block'     => __( 'A business signature pasted into the form', 'tystudio-eigyo-guard' ),
			'company_intro'       => __( 'Introduces itself as someone from a company', 'tystudio-eigyo-guard' ),
			'customer_buy'        => __( 'Words of a customer: quote, booking, order', 'tystudio-eigyo-guard' ),
			'customer_wants'      => __( 'Words of a customer: asks for your own service', 'tystudio-eigyo-guard' ),
			'customer_material'   => __( 'Words of a customer: asks you to send documents or samples', 'tystudio-eigyo-guard' ),
			'customer_budget'     => __( 'Words of a customer: their own budget, comparing offers', 'tystudio-eigyo-guard' ),
			'customer_support'    => __( 'Words of a customer: a problem or a support request', 'tystudio-eigyo-guard' ),
			'customer_apply'      => __( 'Words of an applicant, a student, a school or a public office', 'tystudio-eigyo-guard' ),
			'existing_relation'   => __( 'Already has a relationship with you', 'tystudio-eigyo-guard' ),
			'your_request'        => __( 'Answers something you applied for, ordered or asked', 'tystudio-eigyo-guard' ),
			'style_sales'         => __( 'As a whole, it reads like a sales message', 'tystudio-eigyo-guard' ),
			'style_customer'      => __( 'As a whole, it reads like an inquiry from a customer', 'tystudio-eigyo-guard' ),
			'style_neutral'       => __( 'As a whole, it could be either a pitch or an inquiry', 'tystudio-eigyo-guard' ),
			'extra_word'          => __( 'A word you added', 'tystudio-eigyo-guard' ),
			'many_links'          => __( 'Three or more links', 'tystudio-eigyo-guard' ),
			'has_link'            => __( 'Contains a link', 'tystudio-eigyo-guard' ),
			'long_message'        => __( 'Very long message', 'tystudio-eigyo-guard' ),
			'link_in_short_field' => __( 'A link in the name or the subject', 'tystudio-eigyo-guard' ),
			'no_japanese'         => __( 'No Japanese in the message', 'tystudio-eigyo-guard' ),
		);
	}

	/**
	 * The settings page (kept for add-ons that call it; the screen is drawn by Admin).
	 */
	public static function render_page() {
		Admin::render_page();
	}
}
