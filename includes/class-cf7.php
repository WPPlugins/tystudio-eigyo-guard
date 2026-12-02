<?php
/**
 * Contact Form 7 integration.
 *
 * - A sales message is still delivered: its subject gets a mark (and it can go
 *   to another address). Nothing is deleted.
 * - The mail to the site owner can carry a short note with the reasons and two
 *   links to teach the plugin about the sender.
 * - The auto-reply (Mail (2)) is not sent to sales messages, to submissions that
 *   look like abuse, or to a sender who submits too often.
 * - A form can be left out of the judgement; its auto-reply stays protected.
 * - When the submission is done, the monthly counts and the short log are updated.
 *
 * @package EigyoGuard
 */

namespace TYStudio\EigyoGuard;

defined( 'ABSPATH' ) || exit;

/**
 * CF7 hooks.
 */
class CF7 {

	/** Name of the field that people cannot see (automatic sending tools fill it in). */
	const TRAP = 'eguard-more-info';

	/**
	 * Result for the submission handled in this request.
	 *
	 * @var array|null
	 */
	private static $result = null;

	/**
	 * Whether the auto-reply of this request's submission was removed.
	 *
	 * @var bool
	 */
	private static $autoreply_stopped = false;

	/**
	 * Whether this request's submission was refused for submitting too often.
	 *
	 * @var bool
	 */
	private static $blocked = false;

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_filter( 'wpcf7_spam', array( __CLASS__, 'filter_spam' ), 20, 2 );
		add_filter( 'wpcf7_mail_components', array( __CLASS__, 'filter_mail_components' ), 20, 3 );
		add_filter( 'wpcf7_additional_mail', array( __CLASS__, 'filter_additional_mail' ), 20, 2 );
		add_action( 'wpcf7_init', array( __CLASS__, 'register_form_tag' ) );
		add_filter( 'wpcf7_form_elements', array( __CLASS__, 'add_trap' ) );
		add_filter( 'wpcf7_form_elements', array( __CLASS__, 'add_notice' ), 5 );
		add_action( 'wpcf7_submit', array( __CLASS__, 'after_submit' ), 20, 2 );
	}

	/**
	 * Shows the "no sales" notice at the top of every form, when the site owner
	 * chose that (off by default). Not on forms that already have the tag, and not
	 * on forms that are left out of the judgement.
	 *
	 * @param string $html Form HTML.
	 * @return string
	 */
	public static function add_notice( $html ) {
		$s = Settings::get();
		if ( empty( $s['notice_auto'] ) || ! is_string( $html ) || false !== strpos( $html, 'eigyo-guard-notice' ) ) {
			return $html;
		}
		$form = function_exists( 'wpcf7_get_current_contact_form' ) ? wpcf7_get_current_contact_form() : null;
		if ( is_object( $form ) && method_exists( $form, 'id' ) && Settings::is_excluded( $form->id(), $s ) ) {
			return $html;
		}
		return Plugin::notice_html() . $html;
	}

	/**
	 * Adds a field that people cannot see to every form. Tools that fill in
	 * forms automatically put something into it; people leave it empty.
	 * Placed off screen instead of "display:none", which such tools skip.
	 *
	 * @param string $html Form HTML.
	 * @return string
	 */
	public static function add_trap( $html ) {
		$s = Settings::get();
		if ( empty( $s['trap'] ) || ! is_string( $html ) ) {
			return $html;
		}
		$field = '<span style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;" aria-hidden="true">'
			. '<label>' . esc_html__( 'Leave this field empty', 'tystudio-eigyo-guard' )
			. ' <input type="text" name="' . esc_attr( self::TRAP ) . '" value="" tabindex="-1" autocomplete="off"></label></span>';
		return $html . $field;
	}

	/**
	 * Whether the unseen field was filled in. The value comes from the data
	 * Contact Form 7 has already read and sanitized for this submission.
	 *
	 * @param array $posted Posted data of the submission (WPCF7_Submission::get_posted_data()).
	 * @return bool
	 */
	private static function trap_filled( array $posted ) {
		if ( ! isset( $posted[ self::TRAP ] ) || ! is_string( $posted[ self::TRAP ] ) ) {
			return false;
		}
		return '' !== trim( $posted[ self::TRAP ] );
	}

	/**
	 * Collects the submitted values by field type.
	 *
	 * @param object $form   WPCF7_ContactForm.
	 * @param array  $posted Posted data.
	 * @return array Input for Detector::analyze().
	 */
	public static function collect( $form, array $posted ) {
		$input = array(
			'text'    => array(),
			'short'   => array(),
			'subject' => array(),
			'names'   => array(),
			'emails'  => array(),
			'choices' => array(),
		);
		if ( ! is_object( $form ) || ! method_exists( $form, 'scan_form_tags' ) ) {
			return $input;
		}
		foreach ( $form->scan_form_tags() as $tag ) {
			if ( empty( $tag->name ) || ! isset( $posted[ $tag->name ] ) ) {
				continue;
			}
			$values = array();
			foreach ( (array) $posted[ $tag->name ] as $value ) {
				if ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
					$values[] = (string) $value;
				}
			}
			switch ( $tag->basetype ) {
				case 'textarea':
					$input['text'] = array_merge( $input['text'], $values );
					break;
				case 'text':
					$input['short'] = array_merge( $input['short'], $values );
					// Only fields meant for a name or a subject are checked for links:
					// a "your website" text field may hold a link for good reasons.
					if ( 1 === preg_match( '/name|kana|sei|mei|subject|title|氏名|名前|件名/i', (string) $tag->name ) ) {
						$input['names'] = array_merge( $input['names'], $values );
					}
					if ( 1 === preg_match( '/subject|title|件名|用件/i', (string) $tag->name ) ) {
						$input['subject'] = array_merge( $input['subject'], $values );
					}
					break;
				case 'email':
					$input['emails'] = array_merge( $input['emails'], $values );
					break;
				case 'select':
				case 'radio':
				case 'checkbox':
					$input['choices'] = array_merge( $input['choices'], $values );
					break;
			}
		}
		return $input;
	}

	/**
	 * Analyzes the current submission once per request.
	 *
	 * @param object|null $submission WPCF7_Submission.
	 * @return array|null Null when there is nothing to analyze.
	 */
	public static function evaluate( $submission = null ) {
		if ( null !== self::$result ) {
			return self::$result;
		}
		if ( null === $submission && class_exists( '\WPCF7_Submission' ) ) {
			$submission = \WPCF7_Submission::get_instance();
		}
		if ( ! is_object( $submission ) || ! method_exists( $submission, 'get_contact_form' ) ) {
			return null;
		}
		$form   = $submission->get_contact_form();
		$posted = (array) $submission->get_posted_data();
		$s       = Settings::get();
		$input   = self::collect( $form, $posted );
		$form_id = is_object( $form ) && method_exists( $form, 'id' ) ? (string) $form->id() : '0';
		$result  = self::judge( $input, $s, $form_id );

		// Filled in by a machine: marked whatever the text says (unless the sender is allowed).
		// On a form that is left out of the judgement, it only stops the auto-reply.
		$result['trap'] = false;
		if ( ! empty( $s['trap'] ) && empty( $result['allowed'] ) && self::trap_filled( $posted ) ) {
			$result['trap'] = true;
		}
		if ( $result['trap'] && empty( $result['excluded'] ) ) {
			$result['sales'] = true;
			$result['by']    = 'trap';
			array_unshift(
				$result['reasons'],
				array(
					'id'     => 'trap',
					'points' => 0,
					'match'  => '',
					'role'   => 'core',
				)
			);
		}

		// The address Contact Form 7 itself uses for the sender (a site behind a proxy can correct it with CF7's filter).
		$ip                = method_exists( $submission, 'get_meta' ) ? (string) $submission->get_meta( 'remote_ip' ) : '';
		$result['limited'] = Rate_Limiter::hit( 'cf7-' . $form_id, (int) $s['rate_limit'], $ip );
		$result['form_id'] = $form_id;
		$result['sender']  = '';
		$result['email']   = '';
		foreach ( $input['emails'] as $email ) {
			$key = Detector::sender_key( $email );
			if ( '' !== $key ) {
				$result['sender'] = $key;
				$result['email']  = strtolower( trim( $email ) );
				break;
			}
		}
		$result['kind'] = Kinds::of( $result );

		/**
		 * Filters the result for a Contact Form 7 submission.
		 *
		 * @param array  $result     Result of Detector::analyze() plus "trap", "excluded", "limited", "form_id",
		 *                           "sender" (domain, or full address for shared mail services), "email"
		 *                           and "kind" (what a sales message is about, an estimate).
		 * @param object $submission WPCF7_Submission.
		 */
		$filtered     = apply_filters( 'eigyo_guard_result', $result, $submission );
		self::$result = is_array( $filtered ) ? $filtered : $result;
		return self::$result;
	}

	/**
	 * Judges one submission with the given settings. Used for real submissions and
	 * by the "Try a message" box, so both give the same verdict.
	 *
	 * @param array  $input   Input for Detector::analyze() (see collect()).
	 * @param array  $s       Settings.
	 * @param string $form_id Form ID ("0" when there is no form).
	 * @return array Result of Detector::analyze() plus "excluded" and "form_id".
	 */
	public static function judge( array $input, array $s, $form_id = '0' ) {
		$detector           = new Detector( Settings::groups() );
		$result             = $detector->analyze( $input, Settings::detector_options( $s ) );
		$result['form_id']  = (string) $form_id;
		$result['excluded'] = Settings::is_excluded( $form_id, $s );
		if ( $result['excluded'] ) {
			// Left out of the judgement: never marked. The auto-reply protection stays.
			$result['sales'] = false;
			$result['by']    = '';
		}
		return $result;
	}

	/**
	 * Forgets the result (used by tests that send several submissions in one request).
	 */
	public static function reset() {
		self::$result            = null;
		self::$autoreply_stopped = false;
		self::$blocked           = false;
	}

	/**
	 * When Contact Form 7 is done with a submission: updates the monthly counts
	 * and the short log, whether or not the form has an auto-reply.
	 *
	 * @param object $form   WPCF7_ContactForm.
	 * @param array  $status Result of the submission (status: mail_sent, mail_failed, spam...).
	 */
	public static function after_submit( $form, $status = array() ) {
		$r = self::$result;
		if ( null === $r ) {
			return;
		}
		Stats::add( 'checked' );
		if ( ! empty( $r['sales'] ) && ! self::$blocked ) {
			Stats::add( 'sales' );
			Stats::add_kind( isset( $r['kind'] ) ? (string) $r['kind'] : '' );
		}
		if ( self::$autoreply_stopped ) {
			Stats::add( 'autoreply_stopped' );
		}
		if ( ! empty( $r['limited'] ) ) {
			Stats::add( 'limited' );
		}
		Log::add(
			$r,
			array(
				'form_title'        => is_object( $form ) && method_exists( $form, 'title' ) ? (string) $form->title() : '',
				'autoreply_stopped' => self::$autoreply_stopped,
				'blocked'           => self::$blocked,
			)
		);

		/**
		 * Fires when Eigyo Guard is done with a Contact Form 7 submission (after counting and logging).
		 *
		 * @param array  $result Result (see eigyo_guard_result).
		 * @param object $form   WPCF7_ContactForm.
		 * @param string $status Status of the submission (mail_sent, mail_failed, spam...).
		 */
		do_action( 'eigyo_guard_submission_done', $r, $form, is_array( $status ) && isset( $status['status'] ) ? (string) $status['status'] : '' );
		self::reset();
	}

	/**
	 * Refuses a submission only when the sender goes over the limit and the
	 * site owner chose to refuse it. Sales messages are never refused here.
	 *
	 * @param bool   $spam       Already marked as spam.
	 * @param object $submission WPCF7_Submission.
	 * @return bool
	 */
	public static function filter_spam( $spam, $submission = null ) {
		if ( $spam ) {
			return $spam;
		}
		$r = self::evaluate( $submission );
		if ( null === $r || empty( $r['limited'] ) ) {
			return $spam;
		}
		$s = Settings::get();
		if ( 'block' !== $s['rate_action'] ) {
			return $spam;
		}
		self::$blocked = true;
		if ( is_object( $submission ) && method_exists( $submission, 'add_spam_log' ) ) {
			$submission->add_spam_log(
				array(
					'agent'  => 'eigyo-guard',
					'reason' => __( 'Too many submissions from the same sender in a short time.', 'tystudio-eigyo-guard' ),
				)
			);
		}
		return true;
	}

	/**
	 * Marks the subject of a sales message, sends it to another address if set,
	 * adds a note with the reasons, and adds a header that mail software can filter on.
	 *
	 * @param array  $components Mail parts: subject, sender, body, recipient, additional_headers, attachments.
	 * @param object $form       WPCF7_ContactForm.
	 * @param object $mail       WPCF7_Mail.
	 * @return array
	 */
	public static function filter_mail_components( $components, $form = null, $mail = null ) {
		if ( ! is_array( $components ) || ! is_object( $mail ) || ! method_exists( $mail, 'name' ) || 'mail' !== $mail->name() ) {
			return $components;
		}
		$r = self::evaluate();
		if ( null === $r ) {
			return $components;
		}
		$s = Settings::get();

		if ( ! empty( $r['sales'] ) ) {
			if ( isset( $components['subject'] ) ) {
				$components['subject'] = Settings::tag_subject( $components['subject'], $s['subject_prefix'] );
			}
			if ( '' !== $s['redirect_to'] && is_email( $s['redirect_to'] ) ) {
				$components['recipient'] = $s['redirect_to'];
			}
		}

		$note = self::note_lines( $r, $s );
		if ( $note && isset( $components['body'] ) ) {
			$html               = method_exists( $mail, 'get' ) && $mail->get( 'use_html' );
			$components['body'] = self::append_note( (string) $components['body'], $note, (bool) $html );
		}

		if ( ! empty( $s['add_header'] ) ) {
			$header = self::header_value( $r );
			$headers                          = isset( $components['additional_headers'] ) ? trim( (string) $components['additional_headers'] ) : '';
			$components['additional_headers'] = '' === $headers ? $header : $headers . "\n" . $header;
		}

		if ( ! empty( $r['sales'] ) ) {
			/**
			 * Fires when a Contact Form 7 submission is flagged as a sales message.
			 *
			 * @param array  $result     The result (see eigyo_guard_result).
			 * @param array  $components Mail parts after the changes.
			 * @param object $form       WPCF7_ContactForm.
			 */
			do_action( 'eigyo_guard_flagged', $r, $components, $form );
		}
		return $components;
	}

	/**
	 * The "X-Eigyo-Guard" header. The phrase score is only given when the phrase
	 * score is what marked the message (otherwise it would show a number below
	 * the line, which reads like a mistake).
	 *
	 * @param array $r Result.
	 * @return string
	 */
	public static function header_value( array $r ) {
		if ( ! empty( $r['sales'] ) ) {
			return 'score' === $r['by']
				? sprintf( 'X-Eigyo-Guard: sales; score=%d', (int) $r['score'] )
				: 'X-Eigyo-Guard: sales; by=' . preg_replace( '/[^a-z_]/', '', (string) $r['by'] );
		}
		if ( ! empty( $r['excluded'] ) ) {
			return 'X-Eigyo-Guard: ok; excluded';
		}
		return sprintf( 'X-Eigyo-Guard: ok; score=%d', (int) $r['score'] );
	}

	/**
	 * Lines of the note added to the site owner's mail. Each line is
	 * array( text, url ): url is empty for plain lines.
	 *
	 * @param array $r Result.
	 * @param array $s Settings.
	 * @return array[] Empty when no note should be added.
	 */
	public static function note_lines( array $r, array $s ) {
		$mode = isset( $s['mail_note'] ) ? $s['mail_note'] : 'flagged';
		if ( 'none' === $mode || ( 'flagged' === $mode && empty( $r['sales'] ) ) || ! empty( $r['excluded'] ) ) {
			return array();
		}
		$sender = isset( $r['sender'] ) ? (string) $r['sender'] : '';
		$lines  = array();

		if ( ! empty( $r['sales'] ) ) {
			if ( 'trap' === $r['by'] ) {
				$lines[] = array( __( '[Eigyo Guard] Marked as sales: sent by an automatic tool (it filled in a field that people cannot see).', 'tystudio-eigyo-guard' ), '' );
			} elseif ( 'declared' === $r['by'] ) {
				$lines[] = array( __( '[Eigyo Guard] Marked as sales: the sender chose a sales option in the form.', 'tystudio-eigyo-guard' ), '' );
			} elseif ( 'sender' === $r['by'] ) {
				$lines[] = array( __( '[Eigyo Guard] Marked as sales: this sender is on your "always sales" list.', 'tystudio-eigyo-guard' ), '' );
			} else {
				$lines[] = array( self::verdict_line( $r ), '' );
				$names   = self::reason_names( $r );
				if ( $names ) {
					$list = implode( ' / ', array_slice( $names, 0, 6 ) );
					/* translators: %s: list of reasons */
					$lines[] = array( 'style' === $r['by'] ? sprintf( __( 'Also: %s', 'tystudio-eigyo-guard' ), $list ) : sprintf( __( 'Why: %s', 'tystudio-eigyo-guard' ), $list ), '' );
				}
			}
			if ( '' !== $sender ) {
				if ( 'sender' !== $r['by'] ) {
					/* translators: %s: sender domain or address */
					$lines[] = array( sprintf( __( 'Always treat %s as sales:', 'tystudio-eigyo-guard' ), $sender ), Settings::learn_url( 'deny', $sender ) );
				}
				/* translators: %s: sender domain or address */
				$lines[] = array( sprintf( __( 'Not sales? Never mark %s again:', 'tystudio-eigyo-guard' ), $sender ), Settings::learn_url( 'allow', $sender ) );
			}
		} elseif ( '' !== $sender && empty( $r['allowed'] ) ) {
			/* translators: %s: sender domain or address */
			$lines[] = array( sprintf( __( '[Eigyo Guard] Was this a sales message? Always treat %s as sales:', 'tystudio-eigyo-guard' ), $sender ), Settings::learn_url( 'deny', $sender ) );
		}
		return $lines;
	}

	/**
	 * First line of the note for a message marked by its wording or its style.
	 *
	 * @param array $r Result.
	 * @return string
	 */
	public static function verdict_line( array $r ) {
		if ( 'style' === $r['by'] ) {
			return __( '[Eigyo Guard] Possibly a sales message: as a whole, it is written like a sales pitch.', 'tystudio-eigyo-guard' );
		}
		/* translators: 1: score, 2: points needed */
		return sprintf( __( '[Eigyo Guard] Possibly a sales message (score %1$d, marked from %2$d).', 'tystudio-eigyo-guard' ), (int) $r['score'], (int) $r['threshold'] );
	}

	/**
	 * Names of the phrase reasons that added points.
	 *
	 * @param array $r Result.
	 * @return string[]
	 */
	public static function reason_names( array $r ) {
		$labels = Settings::reason_labels();
		$names  = array();
		foreach ( (array) $r['reasons'] as $reason ) {
			if ( $reason['points'] > 0 && isset( $labels[ $reason['id'] ] ) ) {
				$names[] = $labels[ $reason['id'] ];
			}
		}
		return $names;
	}

	/**
	 * Appends the note to a mail body.
	 *
	 * @param string  $body  Mail body.
	 * @param array[] $lines Lines from note_lines().
	 * @param bool    $html  Whether the body is HTML.
	 * @return string
	 */
	public static function append_note( $body, array $lines, $html ) {
		if ( $html ) {
			$note = '<hr><p style="font-size:12px;color:#555;">';
			foreach ( $lines as $i => $line ) {
				$note .= ( $i ? '<br>' : '' ) . esc_html( $line[0] );
				if ( '' !== $line[1] ) {
					$note .= ' <a href="' . esc_url( $line[1] ) . '">' . esc_html( $line[1] ) . '</a>';
				}
			}
			$note .= '</p>';
			$pos   = strripos( $body, '</body>' );
			return false === $pos ? $body . $note : substr( $body, 0, $pos ) . $note . substr( $body, $pos );
		}
		$note = "\n\n-- \n";
		foreach ( $lines as $line ) {
			$note .= $line[0] . ( '' !== $line[1] ? "\n" . esc_url_raw( $line[1] ) : '' ) . "\n";
		}
		return rtrim( $body ) . $note;
	}

	/**
	 * Removes the auto-reply (Mail (2)) when it should not be sent.
	 *
	 * @param array  $additional Additional mail templates, keyed by name.
	 * @param object $form       WPCF7_ContactForm.
	 * @return array
	 */
	public static function filter_additional_mail( $additional, $form = null ) {
		if ( ! is_array( $additional ) || ! isset( $additional['mail_2'] ) ) {
			return $additional;
		}
		$r = self::evaluate();
		if ( null === $r ) {
			return $additional;
		}
		if ( self::should_stop_autoreply( $r, Settings::get() ) ) {
			unset( $additional['mail_2'] );
			self::$autoreply_stopped = true;
		}
		return $additional;
	}

	/**
	 * Whether the auto-reply should be skipped for a result.
	 *
	 * @param array $r Result.
	 * @param array $s Settings.
	 * @return bool
	 */
	public static function should_stop_autoreply( array $r, array $s ) {
		if ( ! empty( $r['limited'] ) || ! empty( $r['trap'] ) ) {
			return true;
		}
		if ( ! empty( $r['sales'] ) && ! empty( $s['stop_autoreply_sales'] ) ) {
			return true;
		}
		$reasons = isset( $r['abuse_reasons'] ) ? (array) $r['abuse_reasons'] : array();
		foreach ( $reasons as $id ) {
			// "No Japanese" is only detected when its own setting (require_japanese) is on.
			if ( 'no_japanese' === $id || ! empty( $s['stop_autoreply_abuse'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Registers the [eigyo_guard_notice] form tag.
	 */
	public static function register_form_tag() {
		if ( function_exists( 'wpcf7_add_form_tag' ) ) {
			wpcf7_add_form_tag( 'eigyo_guard_notice', array( __CLASS__, 'render_form_tag' ) );
		}
	}

	/**
	 * Output of the form tag.
	 *
	 * @return string
	 */
	public static function render_form_tag() {
		return Plugin::notice_html();
	}
}
