<?php
/**
 * The admin screen (Settings > Eigyo Guard): tabs for the status, the settings,
 * the forms, a message tester and help; the first-run questions, the sample
 * mail, the dashboard widget and the text for the privacy policy page.
 *
 * All tabs are on one page (page=eigyo-guard). Each tab is a part of that page;
 * a small script shows one part at a time. Without the script, all parts are
 * shown one below the other.
 *
 * @package EigyoGuard
 */

namespace TYStudio\EigyoGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screen.
 */
class Admin {

	/** Option with the first-run answers and the last sample mail (no personal data). */
	const STATE = 'eigyo_guard_state';

	/** User meta: notes the user chose not to see again. */
	const DISMISSED = 'eigyo_guard_dismissed';

	/** Support forum of the plugin on WordPress.org (English). */
	const FORUM_URL = 'https://wordpress.org/support/plugin/tystudio-eigyo-guard/';

	/** Support forum of the plugin on the Japanese WordPress.org. */
	const FORUM_URL_JA = 'https://ja.wordpress.org/support/plugin/tystudio-eigyo-guard/';

	/** Nonce action of the buttons of the screen (first run, sample mail, notes). */
	const NONCE = 'eigyo_guard_admin';

	/**
	 * Whether the first-run form came back without an answer to question 2.
	 *
	 * @var bool
	 */
	private static $missing_notice_answer = false;

	/**
	 * The first-run answers sent with a form that came back with an error, so that they can be shown again.
	 *
	 * @var array
	 */
	private static $setup_answers = array();

	/**
	 * Support forum in the language of the site.
	 *
	 * @return string
	 */
	public static function forum_url() {
		return Settings::is_japanese_site() ? self::FORUM_URL_JA : self::FORUM_URL;
	}

	/**
	 * Hook suffix of the settings page.
	 *
	 * @var string
	 */
	private static $hook_suffix = '';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_post' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'privacy_text' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'add_widget' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( EGUARD_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Address of the screen, optionally at one tab.
	 *
	 * @param string $tab status, settings, forms, try or help.
	 * @return string
	 */
	public static function url( $tab = '' ) {
		$url = admin_url( 'options-general.php?page=' . Settings::PAGE );
		return '' === $tab ? $url : $url . '#eguard-' . $tab;
	}

	/**
	 * Tabs: ID => label.
	 *
	 * @return array<string,string>
	 */
	public static function tabs() {
		return array(
			'status'   => __( 'Status', 'tystudio-eigyo-guard' ),
			'settings' => __( 'Settings', 'tystudio-eigyo-guard' ),
			'forms'    => __( 'Forms', 'tystudio-eigyo-guard' ),
			'try'      => __( 'Try a message', 'tystudio-eigyo-guard' ),
			'help'     => __( 'Help', 'tystudio-eigyo-guard' ),
		);
	}

	/**
	 * Names of the kinds of sales messages.
	 *
	 * @return array<string,string>
	 */
	public static function kind_labels() {
		return array(
			'marketing' => __( 'SEO, ads and marketing', 'tystudio-eigyo-guard' ),
			'web'       => __( 'Websites, videos and apps', 'tystudio-eigyo-guard' ),
			'hr'        => __( 'Staffing and recruiting', 'tystudio-eigyo-guard' ),
			'funding'   => __( 'Subsidies and funding', 'tystudio-eigyo-guard' ),
			'cost'      => __( 'Cost cutting', 'tystudio-eigyo-guard' ),
			'tools'     => __( 'IT and efficiency tools', 'tystudio-eigyo-guard' ),
			'media'     => __( 'Paid interviews and listings', 'tystudio-eigyo-guard' ),
			'links'     => __( 'Link requests', 'tystudio-eigyo-guard' ),
			'ma'        => __( 'M&A and property', 'tystudio-eigyo-guard' ),
			'events'    => __( 'Seminars and events', 'tystudio-eigyo-guard' ),
			'other'     => __( 'Other', 'tystudio-eigyo-guard' ),
		);
	}

	/**
	 * The trial, plan and refund wording of the paid add-on, in one place so that it
	 * is easy to change. No amounts: prices are on the page that Settings::PRO_URL
	 * links to. Shown in the note about the add-on on the "Status" tab.
	 *
	 * @return string
	 */
	public static function pro_offer_text() {
		return __( 'Pro can be tried free for 14 days: no card is needed and nothing is charged automatically. You can choose a yearly license or buy it once. After a purchase, you can get your money back within 14 days.', 'tystudio-eigyo-guard' );
	}

	/**
	 * Adds the settings page under Settings.
	 */
	public static function add_page() {
		self::$hook_suffix = (string) add_options_page(
			__( 'Eigyo Guard', 'tystudio-eigyo-guard' ),
			__( 'Eigyo Guard', 'tystudio-eigyo-guard' ),
			'manage_options',
			Settings::PAGE,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Loads the CSS and the small tab script on the settings page and the dashboard.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public static function enqueue( $hook_suffix ) {
		if ( 'index.php' === $hook_suffix ) {
			wp_enqueue_style( 'eigyo-guard-admin', EGUARD_URL . 'assets/css/admin.css', array(), EGUARD_VERSION );
			return;
		}
		if ( $hook_suffix !== self::$hook_suffix ) {
			return;
		}
		wp_enqueue_style( 'eigyo-guard-admin', EGUARD_URL . 'assets/css/admin.css', array(), EGUARD_VERSION );
		wp_enqueue_script( 'eigyo-guard-admin', EGUARD_URL . 'assets/js/admin.js', array(), EGUARD_VERSION, true );
		wp_localize_script(
			'eigyo-guard-admin',
			'eigyoGuardAdmin',
			array(
				'copied'     => __( 'Copied.', 'tystudio-eigyo-guard' ),
				'copyFailed' => __( 'Could not copy. Select the text and copy it yourself.', 'tystudio-eigyo-guard' ),
			)
		);
	}

	/**
	 * Adds a "Settings" link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'tystudio-eigyo-guard' ) . '</a>' );
		return $links;
	}

	/**
	 * Stored state: when the first-run questions were answered, the last sample mail.
	 *
	 * @return array
	 */
	public static function state() {
		$state = get_option( self::STATE, array() );
		return is_array( $state ) ? $state : array();
	}

	/**
	 * Saves part of the state.
	 *
	 * @param array $values Values to change.
	 */
	private static function set_state( array $values ) {
		update_option( self::STATE, array_merge( self::state(), $values ), false );
	}

	/**
	 * Whether the first-run questions still need an answer.
	 *
	 * @return bool
	 */
	public static function needs_setup() {
		$state = self::state();
		return empty( $state['setup'] );
	}

	/**
	 * Whether the current user chose not to see a note again.
	 *
	 * @param string $id Note ID.
	 * @return bool
	 */
	public static function dismissed( $id ) {
		$list = get_user_meta( get_current_user_id(), self::DISMISSED, true );
		return is_array( $list ) && in_array( $id, $list, true );
	}

	/**
	 * Key of the one-time message after a button of the screen.
	 *
	 * @return string
	 */
	private static function notice_key() {
		return 'eigyo_guard_notice_' . get_current_user_id();
	}

	/**
	 * Handles the buttons of the screen: the first-run questions, the sample mail
	 * and "do not show this again". The nonce is checked before anything is read.
	 */
	public static function handle_post() {
		if ( ! isset( $_POST['eigyo_guard_nonce'] ) ) {
			return;
		}
		check_admin_referer( self::NONCE, 'eigyo_guard_nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to change these settings.', 'tystudio-eigyo-guard' ), 403 );
		}
		$do     = isset( $_POST['eigyo_guard_do'] ) ? sanitize_key( wp_unslash( $_POST['eigyo_guard_do'] ) ) : '';
		$notice = array( 'code' => '' );
		$tab    = 'status';

		switch ( $do ) {
			case 'setup':
				$where   = isset( $_POST['eguard_where'] ) ? sanitize_key( wp_unslash( $_POST['eguard_where'] ) ) : 'mark';
				$address = isset( $_POST['eguard_address'] ) ? sanitize_email( wp_unslash( $_POST['eguard_address'] ) ) : '';
				$answer  = isset( $_POST['eguard_notice'] ) ? sanitize_key( wp_unslash( $_POST['eguard_notice'] ) ) : '';
				$log     = isset( $_POST['eguard_log'] ) ? sanitize_key( wp_unslash( $_POST['eguard_log'] ) ) : '';
				// What was answered, to show it again if the form comes back with an error.
				$answers = array(
					'where'   => 'address' === $where ? 'address' : 'mark',
					'address' => isset( $_POST['eguard_address'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['eguard_address'] ) ), 0, 200 ) : '',
					'notice'  => in_array( $answer, array( 'yes', 'no' ), true ) ? $answer : '',
					'log'     => in_array( $log, array( 'yes', 'no' ), true ) ? $log : '',
					'sample'  => ! empty( $_POST['eguard_sample'] ),
				);
				if ( 'address' === $where && ! is_email( $address ) ) {
					$notice = array(
						'code'    => 'setup_address',
						'answers' => $answers,
					);
					break;
				}
				if ( '' === $answers['notice'] ) {
					$notice = array(
						'code'    => 'setup_notice',
						'answers' => $answers,
					);
					break;
				}
				$s                = Settings::get();
				$s['redirect_to'] = 'address' === $where ? $address : '';
				$s['notice_auto'] = 'yes' === $answer;
				$s['log']         = 'yes' === $log;
				update_option( Settings::OPTION, Settings::sanitize( $s ) );
				self::set_state( array( 'setup' => time() ) );
				$notice = array( 'code' => 'setup_done' );
				if ( ! empty( $_POST['eguard_sample'] ) ) {
					$sent   = self::send_sample();
					$notice = array(
						'code' => $sent['ok'] ? 'setup_mailed' : 'setup_unmailed',
						'to'   => $sent['to'],
					);
				}
				break;
			case 'skip':
				self::set_state( array( 'setup' => time() ) );
				$notice = array( 'code' => 'skipped' );
				break;
			case 'sample':
				$sent   = self::send_sample();
				$notice = array(
					'code' => $sent['ok'] ? 'sample_sent' : 'sample_failed',
					'to'   => $sent['to'],
				);
				$tab    = isset( $_POST['eguard_tab'] ) && 'help' === sanitize_key( wp_unslash( $_POST['eguard_tab'] ) ) ? 'help' : 'status';
				break;
			case 'dismiss_pro':
				$list   = get_user_meta( get_current_user_id(), self::DISMISSED, true );
				$list   = is_array( $list ) ? $list : array();
				$list[] = 'pro';
				update_user_meta( get_current_user_id(), self::DISMISSED, array_values( array_unique( $list ) ) );
				$notice = array( 'code' => 'dismissed' );
				break;
		}

		set_transient( self::notice_key(), $notice, 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( self::url( 'status' === $tab ? '' : $tab ) );
		exit;
	}

	/**
	 * Sends a sample of a marked mail to the address where sales messages go
	 * (the separate address if one is set, otherwise the site's admin address),
	 * through the site's usual way of sending mail.
	 *
	 * @return array{ok:bool,to:string}
	 */
	public static function send_sample() {
		$s      = Settings::get();
		$to     = '' !== $s['redirect_to'] && is_email( $s['redirect_to'] ) ? $s['redirect_to'] : (string) get_option( 'admin_email' );
		$prefix = (string) $s['subject_prefix'];
		/* translators: %s: name of the site */
		$subject = sprintf( __( '(Sample) A sales message from the form of %s, as you would receive it', 'tystudio-eigyo-guard' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		$subject = Settings::tag_subject( $subject, $prefix );

		$body = array(
			__( 'This is a sample mail from Eigyo Guard. Nothing was sent through your form.', 'tystudio-eigyo-guard' ),
			'',
			'' !== $prefix
				/* translators: %s: the mark, for example 【営業の可能性】 */
				? sprintf( __( 'When a message sent through your contact form looks like a sales message, it arrives like this mail, with %s at the start of the subject.', 'tystudio-eigyo-guard' ), $prefix )
				: __( 'When a message sent through your contact form looks like a sales message, it arrives with a short note at the end, like this mail.', 'tystudio-eigyo-guard' ),
			__( 'To keep such mail out of your inbox, make a rule in your mail software that moves it into a folder of its own. The steps for Gmail and Outlook are on the "Help" tab of Settings > Eigyo Guard:', 'tystudio-eigyo-guard' ),
			self::url( 'help' ),
			'',
			'-- ',
			__( '[Eigyo Guard] Possibly a sales message: as a whole, it is written like a sales pitch.', 'tystudio-eigyo-guard' ),
			__( '(In a real mail, links to teach Eigyo Guard about the sender follow here.)', 'tystudio-eigyo-guard' ),
		);
		$headers = array();
		if ( ! empty( $s['add_header'] ) ) {
			$headers[] = 'X-Eigyo-Guard: sales; by=sample';
		}
		$ok = (bool) wp_mail( $to, $subject, implode( "\n", $body ) . "\n", $headers );
		self::set_state(
			array(
				'sample'    => time(),
				'sample_ok' => $ok,
			)
		);
		return array(
			'ok' => $ok,
			'to' => $to,
		);
	}

	/**
	 * Suggested text for the privacy policy page (Settings > Privacy).
	 */
	public static function privacy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$paragraphs = array(
			__( 'Messages sent through the contact forms of this site are checked on this site for unsolicited sales messages (TYStudio Eigyo Guard). The messages are not sent to any other service for this check.', 'tystudio-eigyo-guard' ),
			__( 'For a short log of recent checks, the plugin keeps the date and time, the form, the result, the kinds of reasons and the domain of the sender\'s email address (for free mail services only the words "free mail"). It does not keep the message, the subject, the name, the full email address or the IP address. The log is kept for at most 30 days and 50 entries, and the site owner can switch it off.', 'tystudio-eigyo-guard' ),
			__( 'To limit repeated submissions, a one-way code made from the sender\'s IP address is kept for 10 minutes. The IP address itself is not stored.', 'tystudio-eigyo-guard' ),
			__( 'The contact form plugin and the mail that the site sends may keep the message in other places; see their own sections of this policy.', 'tystudio-eigyo-guard' ),
		);
		$html = '';
		foreach ( $paragraphs as $paragraph ) {
			$html .= '<p>' . esc_html( $paragraph ) . '</p>';
		}
		wp_add_privacy_policy_content( __( 'TYStudio Eigyo Guard', 'tystudio-eigyo-guard' ), wp_kses_post( $html ) );
	}

	/**
	 * Adds the dashboard widget (administrators only).
	 */
	public static function add_widget() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_add_dashboard_widget( 'eigyo_guard_widget', __( 'Eigyo Guard', 'tystudio-eigyo-guard' ), array( __CLASS__, 'render_widget' ) );
	}

	/**
	 * The dashboard widget: this month's counts and the three latest checks.
	 */
	public static function render_widget() {
		$stats = Stats::month();
		echo '<div class="eigyo-guard-widget">';
		self::render_counts( $stats );
		if ( Log::enabled() ) {
			$rows = array_slice( Log::all(), 0, 3 );
			if ( $rows ) {
				echo '<h3>' . esc_html__( 'Latest checks', 'tystudio-eigyo-guard' ) . '</h3><ul>';
				foreach ( $rows as $row ) {
					echo '<li><span class="eigyo-guard-when">' . esc_html( self::when( (int) $row['time'] ) ) . '</span> ' . esc_html( self::verdict_text( $row ) ) . '</li>';
				}
				echo '</ul>';
			}
		}
		echo '<p><a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Open Eigyo Guard', 'tystudio-eigyo-guard' ) . '</a></p>';
		echo '</div>';
	}

	/**
	 * Date and time of a log entry in the site's format.
	 *
	 * @param int $time Unix time.
	 * @return string
	 */
	private static function when( $time ) {
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $time );
	}

	/**
	 * This month's counts as a row of small cards.
	 *
	 * @param array $stats Stats::month().
	 */
	private static function render_counts( array $stats ) {
		$cards = array(
			'checked'           => __( 'Checked', 'tystudio-eigyo-guard' ),
			'sales'             => __( 'Marked as sales', 'tystudio-eigyo-guard' ),
			'autoreply_stopped' => __( 'Auto-replies not sent', 'tystudio-eigyo-guard' ),
			'limited'           => __( 'Too many in a short time', 'tystudio-eigyo-guard' ),
		);
		echo '<h3 class="eigyo-guard-cards-title">' . esc_html__( 'This month', 'tystudio-eigyo-guard' ) . '</h3>';
		echo '<ul class="eigyo-guard-cards">';
		foreach ( $cards as $key => $label ) {
			echo '<li class="eigyo-guard-card is-' . esc_attr( str_replace( '_', '-', $key ) ) . '"><span class="eigyo-guard-num">' . esc_html( number_format_i18n( (int) $stats[ $key ] ) ) . '</span><span class="eigyo-guard-label">' . esc_html( $label ) . '</span></li>';
		}
		echo '</ul>';
	}

	/**
	 * One-line description of a log entry.
	 *
	 * @param array $row Log entry.
	 * @return string
	 */
	public static function verdict_text( array $row ) {
		$kinds = self::kind_labels();
		switch ( isset( $row['verdict'] ) ? $row['verdict'] : '' ) {
			case 'sales':
				$text = __( 'Marked as sales', 'tystudio-eigyo-guard' );
				if ( ! empty( $row['kind'] ) && isset( $kinds[ $row['kind'] ] ) ) {
					/* translators: 1: "Marked as sales", 2: kind of sales message, for example "SEO, ads and marketing" */
					$text = sprintf( __( '%1$s (%2$s)', 'tystudio-eigyo-guard' ), $text, $kinds[ $row['kind'] ] );
				}
				break;
			case 'allowed':
				$text = __( 'Never marked (a sender or word you allowed)', 'tystudio-eigyo-guard' );
				break;
			case 'excluded':
				$text = __( 'Not judged (form left out)', 'tystudio-eigyo-guard' );
				break;
			default:
				$text = __( 'Not marked', 'tystudio-eigyo-guard' );
		}
		return $text;
	}

	/**
	 * Why an entry was marked, in a few words.
	 *
	 * @param array $row Log entry.
	 * @return string
	 */
	private static function why_text( array $row ) {
		$labels = Settings::reason_labels();
		$parts  = array();
		if ( 'sales' === $row['verdict'] ) {
			if ( 'style' === $row['by'] ) {
				$parts[] = __( 'As a whole, it is written like a sales pitch', 'tystudio-eigyo-guard' );
			}
			foreach ( (array) $row['reasons'] as $id ) {
				if ( 'style_sales' !== $id && isset( $labels[ $id ] ) ) {
					$parts[] = $labels[ $id ];
				}
			}
			$parts = array_slice( $parts, 0, 2 );
		}
		if ( ! empty( $row['blocked'] ) ) {
			$parts[] = __( 'Not accepted: too many submissions in a short time', 'tystudio-eigyo-guard' );
		} elseif ( ! empty( $row['limited'] ) ) {
			$parts[] = __( 'Too many submissions in a short time', 'tystudio-eigyo-guard' );
		}
		if ( ! empty( $row['autoreply'] ) ) {
			$parts[] = __( 'No auto-reply was sent', 'tystudio-eigyo-guard' );
		}
		return implode( ' / ', $parts );
	}

	/**
	 * Information about a Contact Form 7 form, for the "Forms" tab.
	 *
	 * @param object $form WPCF7_ContactForm.
	 * @param array  $s    Settings.
	 * @return array{email:bool,autoreply:bool,sales_option:bool,notice:string,excluded:bool}
	 */
	public static function form_info( $form, array $s ) {
		$info    = array(
			'email'        => false,
			'autoreply'    => false,
			'sales_option' => false,
			'notice'       => '',
			'excluded'     => Settings::is_excluded( $form->id(), $s ),
		);
		$declare = Detector::words( (string) $s['declare_words'] );
		foreach ( $form->scan_form_tags() as $tag ) {
			if ( 'email' === $tag->basetype ) {
				$info['email'] = true;
			}
			if ( in_array( $tag->basetype, array( 'select', 'radio', 'checkbox' ), true ) ) {
				foreach ( (array) $tag->values as $value ) {
					$value = Detector::compact( Detector::fold( (string) $value ) );
					foreach ( $declare as $word ) {
						if ( '' !== $word && false !== strpos( $value, $word ) ) {
							$info['sales_option'] = true;
						}
					}
				}
			}
		}
		$mail2             = $form->prop( 'mail_2' );
		$info['autoreply'] = is_array( $mail2 ) && ! empty( $mail2['active'] );
		if ( false !== strpos( (string) $form->prop( 'form' ), '[eigyo_guard_notice' ) ) {
			$info['notice'] = 'tag';
		} elseif ( ! empty( $s['notice_auto'] ) && ! $info['excluded'] ) {
			$info['notice'] = 'auto';
		}
		return $info;
	}

	/**
	 * All Contact Form 7 forms (no limit: every form is listed and counted).
	 *
	 * @return object[]
	 */
	public static function forms() {
		if ( ! class_exists( '\WPCF7_ContactForm' ) ) {
			return array();
		}
		return (array) \WPCF7_ContactForm::find(
			array(
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
	}

	/**
	 * The settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = Settings::get();
		?>
		<div class="wrap eigyo-guard-admin eguard-screen">
			<h1><?php esc_html_e( 'Eigyo Guard', 'tystudio-eigyo-guard' ); ?></h1>
			<hr class="wp-header-end">
			<?php
			self::render_notice();
			self::render_learn();
			?>
			<nav class="nav-tab-wrapper eigyo-guard-tabs" aria-label="<?php esc_attr_e( 'Eigyo Guard sections', 'tystudio-eigyo-guard' ); ?>">
				<?php foreach ( self::tabs() as $id => $label ) : ?>
					<a href="#eguard-<?php echo esc_attr( $id ); ?>" class="nav-tab<?php echo 'status' === $id ? ' nav-tab-active' : ''; ?>" data-eguard-tab="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<?php
			foreach ( self::tabs() as $id => $label ) {
				echo '<section id="eguard-' . esc_attr( $id ) . '" class="eigyo-guard-panel' . ( 'status' === $id ? ' is-active' : '' ) . '" data-eguard-panel="' . esc_attr( $id ) . '">';
				echo '<h2 class="eigyo-guard-panel-title">' . esc_html( $label ) . '</h2>';
				call_user_func( array( __CLASS__, 'tab_' . $id ), $s );
				echo '</section>';
			}
			?>
		</div>
		<?php
	}

	/**
	 * The one-time message after a button of the screen.
	 */
	private static function render_notice() {
		$notice = get_transient( self::notice_key() );
		if ( ! is_array( $notice ) || empty( $notice['code'] ) ) {
			return;
		}
		delete_transient( self::notice_key() );
		self::$missing_notice_answer = 'setup_notice' === $notice['code'];
		self::$setup_answers         = isset( $notice['answers'] ) && is_array( $notice['answers'] ) ? $notice['answers'] : array();
		$to       = isset( $notice['to'] ) ? (string) $notice['to'] : '';
		$help     = __( 'If it has not arrived in a few minutes, look at the "Help" tab.', 'tystudio-eigyo-guard' );
		/* translators: %s: email address */
		$sent     = sprintf( __( 'A sample mail was sent to %s.', 'tystudio-eigyo-guard' ), $to );
		$not_sent = __( 'The sample mail could not be handed over for sending. This site may not be able to send mail; the "Help" tab explains what to do.', 'tystudio-eigyo-guard' );
		$done     = __( 'All set. Eigyo Guard is checking the messages sent through your forms.', 'tystudio-eigyo-guard' );
		$messages = array(
			'setup_done'     => array( 'success', $done ),
			'setup_mailed'   => array( 'success', $done . ' ' . $sent . ' ' . $help ),
			'setup_unmailed' => array( 'warning', $done . ' ' . $not_sent ),
			'setup_address'  => array( 'error', __( 'Please enter a valid email address for sales messages, or choose to receive them in your usual inbox.', 'tystudio-eigyo-guard' ) ),
			'setup_notice'   => array( 'error', __( 'Please answer question 2: show the "no sales" notice on your forms, or not. Nothing was saved yet.', 'tystudio-eigyo-guard' ) ),
			'skipped'        => array( 'info', __( 'Eigyo Guard is working with the standard settings. You can change them on the "Settings" tab at any time.', 'tystudio-eigyo-guard' ) ),
			'sample_sent'    => array( 'success', $sent . ' ' . $help ),
			'sample_failed'  => array( 'warning', $not_sent ),
			'dismissed'      => array( 'info', __( 'The note about Eigyo Guard Pro will not be shown again.', 'tystudio-eigyo-guard' ) ),
		);
		if ( isset( $messages[ $notice['code'] ] ) ) {
			echo '<div class="notice notice-' . esc_attr( $messages[ $notice['code'] ][0] ) . ' is-dismissible"><p>' . esc_html( $messages[ $notice['code'] ][1] ) . '</p></div>';
		}
	}

	/**
	 * The box that asks to confirm a "teach" link from the mail, and the notice after it.
	 */
	private static function render_learn() {
		$done = get_transient( Settings::learned_key() );
		if ( false !== $done ) {
			delete_transient( Settings::learned_key() );
			if ( 'allow' === $done ) {
				echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Added to "Never mark these senders".', 'tystudio-eigyo-guard' ) . '</p></div>';
			} elseif ( 'deny' === $done ) {
				echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Added to "Always treat as sales".', 'tystudio-eigyo-guard' ) . '</p></div>';
			} else {
				echo '<div class="notice notice-error inline"><p>' . esc_html__( 'This sender could not be added.', 'tystudio-eigyo-guard' ) . '</p></div>';
			}
		}
		$request = Settings::signed_learn_request();
		if ( null === $request ) {
			return;
		}
		$action = $request['action'];
		$sender = $request['sender'];
		?>
		<div class="eigyo-guard-learn">
			<form method="post" action="<?php echo esc_url( self::url() ); ?>">
				<?php wp_nonce_field( 'eigyo_guard_learn', 'eigyo_guard_learn_nonce' ); ?>
				<input type="hidden" name="eigyo_guard_learn" value="<?php echo esc_attr( $action ); ?>">
				<input type="hidden" name="eigyo_guard_sender" value="<?php echo esc_attr( $sender ); ?>">
				<p>
					<strong>
						<?php
						if ( 'allow' === $action ) {
							/* translators: %s: sender domain or address */
							echo esc_html( sprintf( __( 'Never mark messages from %s again?', 'tystudio-eigyo-guard' ), $sender ) );
						} else {
							/* translators: %s: sender domain or address */
							echo esc_html( sprintf( __( 'Always treat messages from %s as sales?', 'tystudio-eigyo-guard' ), $sender ) );
						}
						?>
					</strong>
				</p>
				<p>
					<?php submit_button( __( 'Yes, add it', 'tystudio-eigyo-guard' ), 'primary', 'eigyo_guard_learn_submit', false ); ?>
					<a class="button" href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'Cancel', 'tystudio-eigyo-guard' ); ?></a>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Opens a form for one of the buttons of the screen.
	 *
	 * @param string $do    What the button does.
	 * @param string $class CSS class of the form.
	 */
	private static function button_form_open( $do, $class = 'eigyo-guard-inline' ) {
		echo '<form method="post" class="' . esc_attr( $class ) . '" action="' . esc_url( self::url() ) . '">';
		wp_nonce_field( self::NONCE, 'eigyo_guard_nonce' );
		echo '<input type="hidden" name="eigyo_guard_do" value="' . esc_attr( $do ) . '">';
	}

	/**
	 * The first-run questions.
	 *
	 * @param array $s Settings.
	 */
	private static function render_setup( array $s ) {
		$prefix = (string) $s['subject_prefix'];
		// Answers already given when the form came back with an error; otherwise the current settings.
		$a       = self::$setup_answers;
		$where   = isset( $a['where'] ) ? (string) $a['where'] : ( '' !== $s['redirect_to'] ? 'address' : 'mark' );
		$address = isset( $a['address'] ) ? (string) $a['address'] : (string) $s['redirect_to'];
		$answer  = isset( $a['notice'] ) ? (string) $a['notice'] : '';
		$log     = isset( $a['log'] ) && '' !== $a['log'] ? (string) $a['log'] : ( ! empty( $s['log'] ) ? 'yes' : 'no' );
		$sample  = isset( $a['sample'] ) ? (bool) $a['sample'] : true;
		?>
		<div class="eigyo-guard-setup">
			<h3><?php esc_html_e( 'Welcome. Three questions, and you are done.', 'tystudio-eigyo-guard' ); ?></h3>
			<p><?php esc_html_e( 'Eigyo Guard already works with the standard settings. Your answers only adjust them; you can change everything later.', 'tystudio-eigyo-guard' ); ?></p>
			<?php self::button_form_open( 'setup', 'eigyo-guard-setup-form' ); ?>
				<fieldset>
					<legend><?php esc_html_e( '1. Where should sales messages go?', 'tystudio-eigyo-guard' ); ?></legend>
					<label>
						<input type="radio" name="eguard_where" value="mark" <?php checked( 'mark', $where ); ?>>
						<?php
						/* translators: %s: the mark, for example 【営業の可能性】 */
						echo esc_html( sprintf( __( 'To my usual inbox, with %s at the start of the subject', 'tystudio-eigyo-guard' ), $prefix ) );
						?>
					</label><br>
					<label>
						<input type="radio" name="eguard_where" value="address" <?php checked( 'address', $where ); ?>>
						<?php esc_html_e( 'To another address:', 'tystudio-eigyo-guard' ); ?>
					</label>
					<input type="email" name="eguard_address" class="regular-text" value="<?php echo esc_attr( $address ); ?>" aria-label="<?php esc_attr_e( 'Address for sales messages', 'tystudio-eigyo-guard' ); ?>">
					<p class="description"><?php esc_html_e( 'Nothing is deleted either way. Real inquiries always go to the usual address.', 'tystudio-eigyo-guard' ); ?></p>
				</fieldset>
				<fieldset>
					<legend><?php esc_html_e( '2. Show a "no sales messages" notice at the top of your forms?', 'tystudio-eigyo-guard' ); ?></legend>
					<p class="eigyo-guard-preview"><?php echo esc_html( $s['notice_text'] ); ?></p>
					<?php if ( self::$missing_notice_answer ) : ?>
						<p class="eigyo-guard-missing" role="alert"><?php esc_html_e( 'Please choose one of the two answers.', 'tystudio-eigyo-guard' ); ?></p>
					<?php endif; ?>
					<label><input type="radio" name="eguard_notice" value="yes" required <?php checked( 'yes', $answer ); ?>> <?php esc_html_e( 'Yes, show it (some sending tools skip forms that say this)', 'tystudio-eigyo-guard' ); ?></label><br>
					<label><input type="radio" name="eguard_notice" value="no" <?php checked( 'no', $answer ); ?>> <?php esc_html_e( 'No, do not show it', 'tystudio-eigyo-guard' ); ?></label>
				</fieldset>
				<fieldset>
					<legend><?php esc_html_e( '3. Keep a short list of recent checks on this screen?', 'tystudio-eigyo-guard' ); ?></legend>
					<label><input type="radio" name="eguard_log" value="yes" <?php checked( 'yes', $log ); ?>> <?php esc_html_e( 'Yes (recommended)', 'tystudio-eigyo-guard' ); ?></label><br>
					<label><input type="radio" name="eguard_log" value="no" <?php checked( 'no', $log ); ?>> <?php esc_html_e( 'No, do not keep it', 'tystudio-eigyo-guard' ); ?></label>
					<p class="description"><?php esc_html_e( 'Only the date, the form, the result, the reasons and the domain of the sender\'s address are kept, for 30 days. Never the message, the name or the full address.', 'tystudio-eigyo-guard' ); ?></p>
				</fieldset>
				<p>
					<label><input type="checkbox" name="eguard_sample" value="1" <?php checked( $sample ); ?>>
					<?php
					/* translators: %s: email address */
					echo esc_html( sprintf( __( 'Send me a sample mail, to see how a marked mail looks (to %s, or to the other address above)', 'tystudio-eigyo-guard' ), (string) get_option( 'admin_email' ) ) );
					?>
					</label>
				</p>
				<p><?php submit_button( __( 'Save and start', 'tystudio-eigyo-guard' ), 'primary', 'eigyo_guard_setup_submit', false ); ?></p>
			</form>
			<?php self::button_form_open( 'skip' ); ?>
				<button type="submit" class="button-link"><?php esc_html_e( 'Skip the questions (keep the standard settings)', 'tystudio-eigyo-guard' ); ?></button>
			</form>
		</div>
		<?php
	}

	/**
	 * "Status" tab.
	 *
	 * @param array $s Settings.
	 */
	private static function tab_status( array $s ) {
		if ( self::needs_setup() ) {
			self::render_setup( $s );
		}
		self::render_band( $s );
		self::render_counts( Stats::month() );

		$kinds = Stats::kinds();
		if ( $kinds ) {
			$labels = self::kind_labels();
			echo '<h3>' . esc_html__( 'What this month\'s sales messages were about (an estimate)', 'tystudio-eigyo-guard' ) . '</h3><ul class="eigyo-guard-kinds">';
			foreach ( $kinds as $kind => $count ) {
				echo '<li><span>' . esc_html( $labels[ $kind ] ) . '</span> <strong>' . esc_html( number_format_i18n( $count ) ) . '</strong></li>';
			}
			echo '</ul><p class="description">' . esc_html__( 'Guessed from the words of each message; one kind per message.', 'tystudio-eigyo-guard' ) . '</p>';
		}

		self::render_log( $s );

		echo '<div class="eigyo-guard-actions"><a class="button button-primary" href="#eguard-try">' . esc_html__( 'Paste a message to see how it is judged', 'tystudio-eigyo-guard' ) . '</a> ';
		self::button_form_open( 'sample' );
		submit_button( __( 'Send a sample mail', 'tystudio-eigyo-guard' ), 'secondary', 'eigyo_guard_sample', false );
		echo '</form></div>';

		/**
		 * Fires at the end of the "Status" tab (used by add-ons).
		 *
		 * @param array $s Settings.
		 */
		do_action( 'eigyo_guard_status_after', $s );

		self::render_pro_note();
	}

	/**
	 * The line at the top of the "Status" tab: is it working, and what happens to sales messages.
	 *
	 * @param array $s Settings.
	 */
	private static function render_band( array $s ) {
		if ( ! class_exists( '\WPCF7_ContactForm' ) ) {
			echo '<div class="eigyo-guard-band is-error"><p><strong>' . esc_html__( 'Not working: Contact Form 7 is not active.', 'tystudio-eigyo-guard' ) . '</strong> ' . esc_html__( 'Eigyo Guard checks messages sent through Contact Form 7 forms. Activate Contact Form 7 on the Plugins screen.', 'tystudio-eigyo-guard' ) . '</p></div>';
			return;
		}
		$forms = self::forms();
		if ( ! $forms ) {
			echo '<div class="eigyo-guard-band is-warning"><p><strong>' . esc_html__( 'Ready, but there is no Contact Form 7 form yet.', 'tystudio-eigyo-guard' ) . '</strong></p></div>';
			return;
		}
		$excluded = 0;
		foreach ( $forms as $form ) {
			if ( Settings::is_excluded( $form->id(), $s ) ) {
				++$excluded;
			}
		}
		$checked = count( $forms ) - $excluded;
		echo '<div class="eigyo-guard-band is-ok"><p><strong>';
		/* translators: %s: number of forms */
		echo esc_html( sprintf( __( 'Working: messages sent through %s of your Contact Form 7 forms are checked on this site.', 'tystudio-eigyo-guard' ), number_format_i18n( $checked ) ) );
		echo '</strong> ';
		if ( $excluded ) {
			/* translators: %s: number of forms */
			echo esc_html( sprintf( __( '(%s left out on the "Forms" tab.)', 'tystudio-eigyo-guard' ), number_format_i18n( $excluded ) ) ) . ' ';
		}
		if ( '' !== $s['redirect_to'] ) {
			/* translators: %s: email address */
			echo esc_html( sprintf( __( 'Sales messages go to %s.', 'tystudio-eigyo-guard' ), $s['redirect_to'] ) );
		} elseif ( '' !== $s['subject_prefix'] ) {
			/* translators: %s: the mark, for example 【営業の可能性】 */
			echo esc_html( sprintf( __( 'Sales messages arrive with %s at the start of the subject.', 'tystudio-eigyo-guard' ), $s['subject_prefix'] ) );
		}
		echo ' ' . esc_html__( 'Nothing is deleted.', 'tystudio-eigyo-guard' );
		echo '</p></div>';
	}

	/**
	 * The list of recent checks, with buttons to teach the sender's domain.
	 *
	 * @param array $s Settings.
	 */
	private static function render_log( array $s ) {
		echo '<h3>' . esc_html__( 'Recent checks', 'tystudio-eigyo-guard' ) . '</h3>';
		if ( ! Log::enabled( $s ) ) {
			echo '<p class="description">' . esc_html__( 'The list of recent checks is switched off. You can switch it on on the "Settings" tab.', 'tystudio-eigyo-guard' ) . '</p>';
			return;
		}
		$rows = Log::all();
		if ( ! $rows ) {
			echo '<p class="description">' . esc_html__( 'Nothing yet. Messages sent through your forms will be listed here.', 'tystudio-eigyo-guard' ) . '</p>';
			return;
		}
		$allow = Detector::words( (string) $s['allow_senders'] );
		$deny  = Detector::words( (string) $s['deny_senders'] );
		$cols  = array(
			'date'   => __( 'Date', 'tystudio-eigyo-guard' ),
			'form'   => __( 'Form', 'tystudio-eigyo-guard' ),
			'result' => __( 'Result', 'tystudio-eigyo-guard' ),
			'sender' => __( 'Sender', 'tystudio-eigyo-guard' ),
			'teach'  => __( 'Teach', 'tystudio-eigyo-guard' ),
		);
		?>
		<table class="widefat striped eigyo-guard-log">
			<thead>
				<tr>
					<th scope="col"><?php echo esc_html( $cols['date'] ); ?></th>
					<th scope="col"><?php echo esc_html( $cols['form'] ); ?></th>
					<th scope="col"><?php echo esc_html( $cols['result'] ); ?></th>
					<th scope="col"><?php echo esc_html( $cols['sender'] ); ?></th>
					<th scope="col"><?php echo esc_html( $cols['teach'] ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<?php
					$domain = isset( $row['domain'] ) ? (string) $row['domain'] : '';
					$why    = self::why_text( $row );
					?>
					<tr class="<?php echo 'sales' === $row['verdict'] ? 'is-sales' : 'is-ok'; ?>">
						<td class="eigyo-guard-log-when"><?php echo esc_html( self::when( (int) $row['time'] ) ); ?></td>
						<td data-label="<?php echo esc_attr( $cols['form'] ); ?>"><?php echo esc_html( '' !== $row['title'] ? $row['title'] : '#' . (int) $row['form'] ); ?></td>
						<td data-label="<?php echo esc_attr( $cols['result'] ); ?>">
							<strong><?php echo esc_html( self::verdict_text( $row ) ); ?></strong>
							<?php if ( '' !== $why ) : ?>
								<br><span class="description"><?php echo esc_html( $why ); ?></span>
							<?php endif; ?>
						</td>
						<td data-label="<?php echo esc_attr( $cols['sender'] ); ?>"><?php echo esc_html( Log::FREE_MAIL === $domain ? __( 'free mail', 'tystudio-eigyo-guard' ) : ( '' !== $domain ? $domain : '-' ) ); ?></td>
						<td data-label="<?php echo esc_attr( $cols['teach'] ); ?>">
							<?php
							if ( '' === $domain || Log::FREE_MAIL === $domain ) {
								echo '<span class="description">' . esc_html__( 'You can teach it with the links in the mail you received', 'tystudio-eigyo-guard' ) . '</span>';
							} elseif ( Detector::sender_matches( 'x@' . $domain, $deny ) ) {
								echo '<span class="description">' . esc_html__( 'On "Always treat as sales"', 'tystudio-eigyo-guard' ) . '</span>';
							} elseif ( Detector::sender_matches( 'x@' . $domain, $allow ) ) {
								echo '<span class="description">' . esc_html__( 'On "Never mark these senders"', 'tystudio-eigyo-guard' ) . '</span>';
							} elseif ( 'sales' === $row['verdict'] ) {
								/* translators: %s: domain */
								self::learn_button( 'allow', $domain, __( 'Not sales', 'tystudio-eigyo-guard' ), sprintf( __( 'Never mark %s again', 'tystudio-eigyo-guard' ), $domain ) );
							} elseif ( 'ok' === $row['verdict'] ) {
								/* translators: %s: domain */
								self::learn_button( 'deny', $domain, __( 'This was sales', 'tystudio-eigyo-guard' ), sprintf( __( 'Always treat %s as sales', 'tystudio-eigyo-guard' ), $domain ) );
							}
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description">
			<?php
			/* translators: 1: number of entries, 2: number of days */
			echo esc_html( sprintf( __( 'The latest %1$s checks of the last %2$s days. Kept: date, form, result, reasons and the domain of the sender\'s address (free mail services only as "free mail"). Never the message, the name or the full address.', 'tystudio-eigyo-guard' ), number_format_i18n( Log::MAX ), number_format_i18n( Log::DAYS ) ) );
			?>
		</p>
		<?php
	}

	/**
	 * A small button that puts a domain on a sender list.
	 *
	 * @param string $action allow or deny.
	 * @param string $domain Domain.
	 * @param string $label  Button text.
	 * @param string $title  Longer description.
	 */
	private static function learn_button( $action, $domain, $label, $title ) {
		echo '<form method="post" class="eigyo-guard-inline" action="' . esc_url( self::url() ) . '">';
		wp_nonce_field( 'eigyo_guard_learn', 'eigyo_guard_learn_nonce' );
		echo '<input type="hidden" name="eigyo_guard_learn" value="' . esc_attr( $action ) . '">';
		echo '<input type="hidden" name="eigyo_guard_sender" value="' . esc_attr( $domain ) . '">';
		echo '<button type="submit" class="button button-small" title="' . esc_attr( $title ) . '" aria-label="' . esc_attr( $title ) . '">' . esc_html( $label ) . '</button>';
		echo '</form>';
	}

	/**
	 * A note about the paid add-on: honest, short, and gone for good with one click.
	 * Not shown once the add-on is active.
	 */
	private static function render_pro_note() {
		if ( '' === Settings::PRO_URL || defined( 'EGPRO_VERSION' ) || self::dismissed( 'pro' ) ) {
			return;
		}
		?>
		<div class="eguard-pro-offer" id="eigyo-guard-pro-note">
			<h3><?php esc_html_e( 'Eigyo Guard Pro (a paid add-on)', 'tystudio-eigyo-guard' ); ?></h3>
			<p><?php esc_html_e( 'This plugin has no limits and stays free: there is no limit on messages or forms, and nothing in it is locked. Pro adds to it.', 'tystudio-eigyo-guard' ); ?></p>
			<p><?php esc_html_e( 'If you would rather not have sales messages in your inbox at all, Pro adds:', 'tystudio-eigyo-guard' ); ?></p>
			<ul class="eigyo-guard-list">
				<li><?php esc_html_e( 'A hold box: sales messages are kept on your site instead of being mailed. You can read them there and deliver any of them with one click. Held messages are deleted after a number of days that you choose.', 'tystudio-eigyo-guard' ); ?></li>
				<li><?php esc_html_e( 'A daily or weekly summary mail of what was held, so a mistake does not go unnoticed.', 'tystudio-eigyo-guard' ); ?></li>
				<li><?php esc_html_e( 'Search the hold box, and deliver or delete many messages at once.', 'tystudio-eigyo-guard' ); ?></li>
				<li><?php esc_html_e( 'Choose for each form whether sales messages are held.', 'tystudio-eigyo-guard' ); ?></li>
				<li><?php esc_html_e( 'Export your settings and import them on the other sites you look after.', 'tystudio-eigyo-guard' ); ?></li>
			</ul>
			<p><?php echo esc_html( self::pro_offer_text() ); ?></p>
			<div class="eigyo-guard-actions">
				<a class="button" href="<?php echo esc_url( Settings::PRO_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'More about Pro, with plans and prices (opens in a new tab)', 'tystudio-eigyo-guard' ); ?></a>
				<?php self::button_form_open( 'dismiss_pro' ); ?>
					<button type="submit" class="button-link"><?php esc_html_e( 'Do not show this again', 'tystudio-eigyo-guard' ); ?></button>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Hidden fields of a settings form that posts one part of the settings, and
	 * returns to its tab after saving.
	 *
	 * @param string $section main or forms.
	 * @param string $tab     Tab to return to.
	 */
	private static function settings_fields( $section, $tab ) {
		echo '<input type="hidden" name="option_page" value="' . esc_attr( Settings::GROUP ) . '">';
		echo '<input type="hidden" name="action" value="update">';
		wp_nonce_field( Settings::GROUP . '-options', '_wpnonce', false );
		echo '<input type="hidden" name="_wp_http_referer" value="' . esc_attr( self::url( $tab ) ) . '">';
		echo '<input type="hidden" name="' . esc_attr( Settings::OPTION ) . '[_sections][]" value="' . esc_attr( $section ) . '">';
	}

	/**
	 * "Settings" tab.
	 *
	 * @param array $s Settings.
	 */
	private static function tab_settings( array $s ) {
		$name = Settings::OPTION;
		?>
		<form method="post" action="options.php">
			<?php self::settings_fields( 'main', 'settings' ); ?>

			<h3><?php esc_html_e( 'Sales messages', 'tystudio-eigyo-guard' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Sales messages are never deleted. They are delivered with a mark, so you can check them later.', 'tystudio-eigyo-guard' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Strictness', 'tystudio-eigyo-guard' ); ?></th>
					<td>
						<fieldset>
							<?php
							$levels = array(
								'loose'    => __( 'Loose: mark only obvious sales messages', 'tystudio-eigyo-guard' ),
								'standard' => __( 'Standard (recommended)', 'tystudio-eigyo-guard' ),
								'strict'   => __( 'Strict: mark more, but real inquiries may be marked too', 'tystudio-eigyo-guard' ),
							);
							foreach ( $levels as $value => $label ) :
								?>
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[level]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $s['level'], $value ); ?>> <?php echo esc_html( $label ); ?></label><br>
							<?php endforeach; ?>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="eguard-prefix"><?php esc_html_e( 'Mark in the subject', 'tystudio-eigyo-guard' ); ?></label></th>
					<td>
						<input type="text" id="eguard-prefix" class="regular-text" maxlength="40" name="<?php echo esc_attr( $name ); ?>[subject_prefix]" value="<?php echo esc_attr( $s['subject_prefix'] ); ?>">
						<p class="description"><?php esc_html_e( 'Added to the start of the subject of the mail you receive. Leave empty to change nothing.', 'tystudio-eigyo-guard' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="eguard-redirect"><?php esc_html_e( 'Send sales messages to', 'tystudio-eigyo-guard' ); ?></label></th>
					<td>
						<input type="email" id="eguard-redirect" class="regular-text" name="<?php echo esc_attr( $name ); ?>[redirect_to]" value="<?php echo esc_attr( $s['redirect_to'] ); ?>">
						<p class="description"><?php esc_html_e( 'Optional. Another address for sales messages, so they stay out of your main inbox. Leave empty to use the form\'s usual address.', 'tystudio-eigyo-guard' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="eguard-note"><?php esc_html_e( 'Note in your mail', 'tystudio-eigyo-guard' ); ?></label></th>
					<td>
						<select id="eguard-note" name="<?php echo esc_attr( $name ); ?>[mail_note]">
							<option value="flagged" <?php selected( $s['mail_note'], 'flagged' ); ?>><?php esc_html_e( 'Only on messages marked as sales (recommended)', 'tystudio-eigyo-guard' ); ?></option>
							<option value="all" <?php selected( $s['mail_note'], 'all' ); ?>><?php esc_html_e( 'On every message', 'tystudio-eigyo-guard' ); ?></option>
							<option value="none" <?php selected( $s['mail_note'], 'none' ); ?>><?php esc_html_e( 'No note', 'tystudio-eigyo-guard' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'A short note at the end of the mail you receive: why it was marked, and links to never mark the sender again or to always treat the sender as sales. The links open this page and ask you to confirm. The note is not added to the auto-reply.', 'tystudio-eigyo-guard' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Automatic sending tools', 'tystudio-eigyo-guard' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[trap]" value="1" <?php checked( $s['trap'] ); ?>> <?php esc_html_e( 'Add a field that people cannot see to my forms', 'tystudio-eigyo-guard' ); ?></label>
						<p class="description"><?php esc_html_e( 'Tools that send sales messages automatically fill in every field, including this one. Such a submission is marked as sales whatever it says, and gets no auto-reply. Visitors do not see the field.', 'tystudio-eigyo-guard' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Mail header', 'tystudio-eigyo-guard' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[add_header]" value="1" <?php checked( $s['add_header'] ); ?>> <?php esc_html_e( 'Add an "X-Eigyo-Guard" header (for filter rules in your mail software)', 'tystudio-eigyo-guard' ); ?></label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Recent checks', 'tystudio-eigyo-guard' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[log]" value="1" <?php checked( $s['log'] ); ?>> <?php esc_html_e( 'Keep a short list of recent checks on the "Status" tab', 'tystudio-eigyo-guard' ); ?></label>
						<p class="description"><?php esc_html_e( 'Only the date, the form, the result, the reasons and the domain of the sender\'s address are kept, for 30 days and at most 50 checks. Never the message, the name or the full address. Switching it off deletes the list.', 'tystudio-eigyo-guard' ); ?></p>
					</td>
				</tr>
			</table>

			<h3><?php esc_html_e( 'Teach Eigyo Guard', 'tystudio-eigyo-guard' ); ?></h3>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="eguard-deny"><?php esc_html_e( 'Always treat as sales', 'tystudio-eigyo-guard' ); ?></label></th>
					<td>
						<textarea id="eguard-deny" class="large-text" rows="3" name="<?php echo esc_attr( $name ); ?>[deny_senders]"><?php echo esc_textarea( $s['deny_senders'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One email domain (for example example.co.jp) or full address per line. Every message from these senders is marked, whatever it says.', 'tystudio-eigyo-guard' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="eguard-allow"><?php esc_html_e( 'Never mark these senders', 'tystudio-eigyo-guard' ); ?></label></th>
					<td>
						<textarea id="eguard-allow" class="large-text" rows="3" name="<?php echo esc_attr( $name ); ?>[allow_senders]"><?php echo esc_textarea( $s['allow_senders'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One email domain or full address per line, for example your clients and partners. For free mail services, enter the full address.', 'tystudio-eigyo-guard' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="eguard-extra"><?php esc_html_e( 'Your own words', 'tystudio-eigyo-guard' ); ?></label></th>
					<td>
						<textarea id="eguard-extra" class="large-text" rows="3" name="<?php echo esc_attr( $name ); ?>[extra_words]"><?php echo esc_textarea( $s['extra_words'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One per line. Words that often appear in sales messages you receive. Each adds 3 points.', 'tystudio-eigyo-guard' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="eguard-ignore"><?php esc_html_e( 'Never mark if it contains', 'tystudio-eigyo-guard' ); ?></label></th>
					<td>
						<textarea id="eguard-ignore" class="large-text" rows="3" name="<?php echo esc_attr( $name ); ?>[ignore_words]"><?php echo esc_textarea( $s['ignore_words'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One per line. For example a product name or a code you give to customers.', 'tystudio-eigyo-guard' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="eguard-declare"><?php esc_html_e( '"Kind of inquiry" options that mean sales', 'tystudio-eigyo-guard' ); ?></label></th>
					<td>
						<textarea id="eguard-declare" class="large-text" rows="4" name="<?php echo esc_attr( $name ); ?>[declare_words]"><?php echo esc_textarea( $s['declare_words'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One per line. If your form has a dropdown, radio buttons or checkboxes for the kind of inquiry, add an option such as "営業・ご提案". When the sender chooses an option that contains one of these words, the message is always marked. Many senders choose it honestly.', 'tystudio-eigyo-guard' ); ?></p>
					</td>
				</tr>
			</table>

			<h3><?php esc_html_e( 'Auto-reply protection', 'tystudio-eigyo-guard' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Some senders type someone else\'s address into your form, so that your auto-reply carries their spam. These settings stop the auto-reply (Mail (2)) in such cases. Your own mail is still delivered.', 'tystudio-eigyo-guard' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Do not send the auto-reply', 'tystudio-eigyo-guard' ); ?></th>
					<td>
						<fieldset>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[stop_autoreply_sales]" value="1" <?php checked( $s['stop_autoreply_sales'] ); ?>> <?php esc_html_e( 'to sales messages', 'tystudio-eigyo-guard' ); ?></label><br>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[stop_autoreply_abuse]" value="1" <?php checked( $s['stop_autoreply_abuse'] ); ?>> <?php esc_html_e( 'when the name or the subject contains a link', 'tystudio-eigyo-guard' ); ?></label><br>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[require_japanese]" value="1" <?php checked( $s['require_japanese'] ); ?>> <?php esc_html_e( 'when the message contains no Japanese at all', 'tystudio-eigyo-guard' ); ?></label>
						</fieldset>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="eguard-rate"><?php esc_html_e( 'Submissions from one sender', 'tystudio-eigyo-guard' ); ?></label></th>
					<td>
						<?php
						$rate_field = '<input type="number" id="eguard-rate" class="small-text" min="0" max="50" name="' . esc_attr( $name ) . '[rate_limit]" value="' . esc_attr( (string) $s['rate_limit'] ) . '">';
						/* translators: %s: number field */
						echo wp_kses( sprintf( __( 'Up to %s per 10 minutes for each form (0 = no limit)', 'tystudio-eigyo-guard' ), $rate_field ), self::allowed_input_html() );
						?>
						<p>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[rate_action]" value="autoreply" <?php checked( $s['rate_action'], 'autoreply' ); ?>> <?php esc_html_e( 'Over the limit: deliver to you, but no auto-reply (recommended)', 'tystudio-eigyo-guard' ); ?></label><br>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[rate_action]" value="block" <?php checked( $s['rate_action'], 'block' ); ?>> <?php esc_html_e( 'Over the limit: do not accept the submission', 'tystudio-eigyo-guard' ); ?></label>
						</p>
						<p class="description"><?php esc_html_e( 'The sender\'s IP address is not stored. Only a scrambled code is kept for 10 minutes.', 'tystudio-eigyo-guard' ); ?></p>
						<p class="description"><?php esc_html_e( 'If your site is behind a relay service (a CDN or a proxy) that hides the address of each visitor, all visitors may be counted as one sender. Set 0 in that case.', 'tystudio-eigyo-guard' ); ?></p>
					</td>
				</tr>
			</table>

			<h3><?php esc_html_e( 'Notice on the form', 'tystudio-eigyo-guard' ); ?></h3>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="eguard-notice"><?php esc_html_e( 'Text', 'tystudio-eigyo-guard' ); ?></label></th>
					<td>
						<input type="text" id="eguard-notice" class="large-text" maxlength="200" name="<?php echo esc_attr( $name ); ?>[notice_text]" value="<?php echo esc_attr( $s['notice_text'] ); ?>">
						<p><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[notice_auto]" value="1" <?php checked( $s['notice_auto'] ); ?>> <?php esc_html_e( 'Show it at the top of every form (except forms left out on the "Forms" tab)', 'tystudio-eigyo-guard' ); ?></label></p>
						<p class="description">
							<?php esc_html_e( 'Or put this tag where you want it in a Contact Form 7 form:', 'tystudio-eigyo-guard' ); ?>
							<code>[eigyo_guard_notice]</code>
							<?php esc_html_e( 'Some sending tools skip forms that say this.', 'tystudio-eigyo-guard' ); ?>
						</p>
					</td>
				</tr>
			</table>

			<?php submit_button(); ?>
		</form>
		<?php
		/**
		 * Fires at the end of the "Settings" tab, after the settings form (used by add-ons).
		 *
		 * @param array $s Settings.
		 */
		do_action( 'eigyo_guard_settings_after', $s );
	}

	/**
	 * HTML allowed in the rate-limit sentence (one number field).
	 *
	 * @return array
	 */
	private static function allowed_input_html() {
		return array(
			'input' => array(
				'type'  => true,
				'id'    => true,
				'class' => true,
				'min'   => true,
				'max'   => true,
				'name'  => true,
				'value' => true,
			),
		);
	}

	/**
	 * "Forms" tab: what each form has, and which forms are left out.
	 *
	 * @param array $s Settings.
	 */
	private static function tab_forms( array $s ) {
		if ( ! class_exists( '\WPCF7_ContactForm' ) ) {
			echo '<p>' . esc_html__( 'Contact Form 7 is not active. Eigyo Guard works with Contact Form 7 forms.', 'tystudio-eigyo-guard' ) . '</p>';
			return;
		}
		$forms = self::forms();
		if ( ! $forms ) {
			echo '<p>' . esc_html__( 'There is no Contact Form 7 form yet.', 'tystudio-eigyo-guard' ) . '</p>';
			return;
		}
		$yes  = __( 'Yes', 'tystudio-eigyo-guard' );
		$no   = __( 'No', 'tystudio-eigyo-guard' );
		$cols = array(
			'email'     => __( 'Email field', 'tystudio-eigyo-guard' ),
			'autoreply' => __( 'Auto-reply (Mail (2))', 'tystudio-eigyo-guard' ),
			'sales'     => __( '"Sales" option', 'tystudio-eigyo-guard' ),
			'notice'    => __( '"No sales" notice', 'tystudio-eigyo-guard' ),
			'leave'     => __( 'Leave out', 'tystudio-eigyo-guard' ),
		);
		?>
		<p><?php esc_html_e( 'What Eigyo Guard can use in each form. A "No" is not a problem; the notes say what it means.', 'tystudio-eigyo-guard' ); ?></p>
		<form method="post" action="options.php">
			<?php self::settings_fields( 'forms', 'forms' ); ?>
			<table class="widefat striped eigyo-guard-forms">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Form', 'tystudio-eigyo-guard' ); ?></th>
						<?php foreach ( $cols as $label ) : ?>
							<th scope="col"><?php echo esc_html( $label ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $forms as $form ) : ?>
						<?php
						$info = self::form_info( $form, $s );
						$id   = (int) $form->id();
						$edit = admin_url( 'admin.php?page=wpcf7&post=' . $id . '&action=edit' );
						?>
						<tr>
							<td class="eigyo-guard-form-title"><a href="<?php echo esc_url( $edit ); ?>"><?php echo esc_html( '' !== $form->title() ? $form->title() : '#' . $id ); ?></a><input type="hidden" name="<?php echo esc_attr( Settings::OPTION ); ?>[shown_forms][]" value="<?php echo esc_attr( (string) $id ); ?>"></td>
							<td data-label="<?php echo esc_attr( $cols['email'] ); ?>"><?php echo esc_html( $info['email'] ? $yes : $no ); ?><?php echo $info['email'] ? '' : '<br><span class="description">' . esc_html__( 'Senders cannot be remembered.', 'tystudio-eigyo-guard' ) . '</span>'; ?></td>
							<td data-label="<?php echo esc_attr( $cols['autoreply'] ); ?>"><?php echo esc_html( $info['autoreply'] ? __( 'Yes, protected', 'tystudio-eigyo-guard' ) : $no ); ?></td>
							<td data-label="<?php echo esc_attr( $cols['sales'] ); ?>"><?php echo esc_html( $info['sales_option'] ? $yes : $no ); ?><?php echo $info['sales_option'] ? '' : '<br><span class="description">' . esc_html__( 'Optional: add an option such as "営業・ご提案".', 'tystudio-eigyo-guard' ) . '</span>'; ?></td>
							<td data-label="<?php echo esc_attr( $cols['notice'] ); ?>">
								<?php
								if ( 'tag' === $info['notice'] ) {
									esc_html_e( 'Yes (tag in the form)', 'tystudio-eigyo-guard' );
								} elseif ( 'auto' === $info['notice'] ) {
									esc_html_e( 'Yes (shown on every form)', 'tystudio-eigyo-guard' );
								} else {
									echo esc_html( $no );
								}
								?>
							</td>
							<td data-label="<?php echo esc_attr( $cols['leave'] ); ?>">
								<label>
									<input type="checkbox" name="<?php echo esc_attr( Settings::OPTION ); ?>[excluded_forms][]" value="<?php echo esc_attr( (string) $id ); ?>" <?php checked( $info['excluded'] ); ?>>
									<?php esc_html_e( 'Do not judge', 'tystudio-eigyo-guard' ); ?>
								</label>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( '"Do not judge" is for forms where offers are welcome, such as a form for job applications or for business partners. Messages sent through such a form are never marked and get no note. Their auto-reply stays protected (automatic tools, links in the name, no Japanese, too many submissions).', 'tystudio-eigyo-guard' ); ?></p>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	/**
	 * "Try a message" tab. The text is checked once and not saved. The subject,
	 * the sender's address and the message go through the same check as a real
	 * submission with the saved settings; the name field, choice fields, the
	 * unseen field, forms left out and the submission limit are not part of it.
	 *
	 * @param array $s Settings.
	 */
	private static function tab_try( array $s ) {
		$text    = '';
		$subject = '';
		$email   = '';
		$result  = null;
		if ( isset( $_POST['eigyo_guard_test_nonce'] ) && check_admin_referer( 'eigyo_guard_test', 'eigyo_guard_test_nonce' ) && current_user_can( 'manage_options' ) ) {
			$text    = isset( $_POST['eigyo_guard_test'] ) ? sanitize_textarea_field( wp_unslash( $_POST['eigyo_guard_test'] ) ) : '';
			$subject = isset( $_POST['eigyo_guard_test_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['eigyo_guard_test_subject'] ) ) : '';
			$email   = isset( $_POST['eigyo_guard_test_email'] ) ? sanitize_email( wp_unslash( $_POST['eigyo_guard_test_email'] ) ) : '';
			$result  = CF7::judge( self::try_input( $text, $subject, $email ), $s );
			$result['kind'] = Kinds::of( $result );
		}
		$labels = Settings::reason_labels();
		?>
		<p class="description" id="eigyo-guard-test"><?php esc_html_e( 'Paste a message you received to see how it is judged with the saved settings. The subject, the sender\'s address and the message are checked in the same way as in a message sent through your form. Not checked here: the name field, choice fields such as the kind of inquiry, the field that people cannot see, forms left out of the judgement and the limit on submissions. Nothing is saved or sent anywhere.', 'tystudio-eigyo-guard' ); ?></p>
		<form method="post" class="eigyo-guard-try" action="<?php echo esc_url( self::url( 'try' ) ); ?>">
			<?php wp_nonce_field( 'eigyo_guard_test', 'eigyo_guard_test_nonce' ); ?>
			<p>
				<label for="eguard-test-subject"><?php esc_html_e( 'Subject (optional)', 'tystudio-eigyo-guard' ); ?></label><br>
				<input type="text" id="eguard-test-subject" class="large-text" name="eigyo_guard_test_subject" value="<?php echo esc_attr( $subject ); ?>">
			</p>
			<p>
				<label for="eguard-test-email"><?php esc_html_e( 'Sender\'s email address (optional; checked against your sender lists)', 'tystudio-eigyo-guard' ); ?></label><br>
				<input type="email" id="eguard-test-email" class="regular-text" name="eigyo_guard_test_email" value="<?php echo esc_attr( $email ); ?>">
			</p>
			<p>
				<label for="eguard-test-message"><?php esc_html_e( 'Message', 'tystudio-eigyo-guard' ); ?></label><br>
				<textarea id="eguard-test-message" class="large-text" rows="8" name="eigyo_guard_test"><?php echo esc_textarea( $text ); ?></textarea>
			</p>
			<?php submit_button( __( 'Check', 'tystudio-eigyo-guard' ), 'primary', 'eigyo_guard_check', false ); ?>
		</form>

		<?php if ( is_array( $result ) ) : ?>
			<div class="eigyo-guard-result <?php echo $result['sales'] ? 'is-sales' : 'is-ok'; ?>">
				<p class="eigyo-guard-verdict">
					<strong>
						<?php
						if ( $result['allowed'] ) {
							esc_html_e( 'Never marked (contains a word or sender you allowed)', 'tystudio-eigyo-guard' );
						} elseif ( $result['sales'] ) {
							esc_html_e( 'Marked as a sales message', 'tystudio-eigyo-guard' );
						} else {
							esc_html_e( 'Not marked', 'tystudio-eigyo-guard' );
						}
						?>
					</strong>
					<?php
					// The phrase score is shown only when it is what decides (no number below the line next to "marked").
					if ( ! $result['allowed'] && ( ! $result['sales'] || 'score' === $result['by'] ) ) {
						/* translators: 1: score, 2: points needed */
						echo esc_html( sprintf( __( '(score %1$d / needs %2$d)', 'tystudio-eigyo-guard' ), $result['score'], $result['threshold'] ) );
					}
					?>
				</p>
				<?php if ( ! $result['allowed'] && ! $result['sales'] && $result['score'] >= $result['threshold'] ) : ?>
					<p><?php esc_html_e( 'The score is high, but as a whole the message does not read like a pitch. Business wording alone never marks a message.', 'tystudio-eigyo-guard' ); ?></p>
				<?php elseif ( 'style' === $result['by'] ) : ?>
					<p><?php esc_html_e( 'As a whole, the message is written like a sales pitch. That alone is enough to mark it, whatever phrases it uses.', 'tystudio-eigyo-guard' ); ?></p>
				<?php elseif ( 'declared' === $result['by'] || 'sender' === $result['by'] ) : ?>
					<p><?php echo esc_html( 'declared' === $result['by'] ? $labels['declared'] : $labels['known_sender'] ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $result['kind'] ) : ?>
					<p>
						<?php
						$kinds = self::kind_labels();
						/* translators: %s: kind of sales message, for example "SEO, ads and marketing" */
						echo esc_html( sprintf( __( 'What it is about (an estimate): %s', 'tystudio-eigyo-guard' ), $kinds[ $result['kind'] ] ) );
						?>
					</p>
				<?php endif; ?>
				<?php if ( ! empty( $result['reasons'] ) ) : ?>
					<ul>
						<?php foreach ( $result['reasons'] as $reason ) : ?>
							<li>
								<?php
								$label = isset( $labels[ $reason['id'] ] ) ? $labels[ $reason['id'] ] : $reason['id'];
								echo esc_html( ( 0 !== $reason['points'] ? sprintf( '%+d ', $reason['points'] ) : '' ) . $label );
								if ( '' !== $reason['match'] && ! in_array( $reason['id'], array( 'many_links', 'has_link', 'long_message', 'signature_block', 'company_intro', 'style_sales', 'style_customer', 'style_neutral' ), true ) ) {
									echo ' <code>' . esc_html( $reason['match'] ) . '</code>';
								}
								?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php if ( $result['abuse'] ) : ?>
					<p>
						<?php esc_html_e( 'The auto-reply would not be sent:', 'tystudio-eigyo-guard' ); ?>
						<?php
						$abuse = array();
						foreach ( $result['abuse_reasons'] as $id ) {
							$abuse[] = isset( $labels[ $id ] ) ? $labels[ $id ] : $id;
						}
						echo esc_html( implode( ' / ', $abuse ) );
						?>
					</p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php self::render_accuracy(); ?>
		<?php
	}

	/**
	 * Input for the detector from the "Try a message" box, arranged the way
	 * CF7::collect() arranges a real submission (the subject is a one-line field
	 * named like a subject).
	 *
	 * @param string $text    Message.
	 * @param string $subject Subject.
	 * @param string $email   Sender's address.
	 * @return array
	 */
	public static function try_input( $text, $subject, $email ) {
		$input = array(
			'text'    => '' !== trim( $text ) ? array( $text ) : array(),
			'short'   => array(),
			'subject' => array(),
			'names'   => array(),
			'emails'  => array(),
			'choices' => array(),
		);
		if ( '' !== trim( $subject ) ) {
			$input['short']   = array( $subject );
			$input['names']   = array( $subject );
			$input['subject'] = array( $subject );
		}
		if ( '' !== trim( $email ) ) {
			$input['emails'] = array( $email );
		}
		return $input;
	}

	/**
	 * How well the check works, in plain numbers.
	 */
	private static function render_accuracy() {
		?>
		<div class="eigyo-guard-accuracy">
			<h3><?php esc_html_e( 'How well does it work?', 'tystudio-eigyo-guard' ); ?></h3>
			<p><?php esc_html_e( 'Tested in November 2026 on real messages that the check had never seen (standard strictness):', 'tystudio-eigyo-guard' ); ?></p>
			<ul class="eigyo-guard-list">
				<li><?php esc_html_e( 'Sales messages with their full text: 17 of 18 marked.', 'tystudio-eigyo-guard' ); ?></li>
				<li><?php esc_html_e( 'Short sales messages: 24 of 28 marked.', 'tystudio-eigyo-guard' ); ?></li>
				<li><?php esc_html_e( 'Genuine inquiries marked by mistake: 2 of 43.', 'tystudio-eigyo-guard' ); ?></li>
			</ul>
			<p class="description"><?php esc_html_e( 'The messages used in this test were later added to the examples the detection learns from. Some sales messages are written like a customer\'s question, so not every one can be told apart. That is why nothing is ever deleted.', 'tystudio-eigyo-guard' ); ?></p>
		</div>
		<?php
	}

	/**
	 * "Help" tab.
	 *
	 * @param array $s Settings.
	 */
	private static function tab_help( array $s ) {
		$prefix = (string) $s['subject_prefix'];
		if ( '' === $prefix ) {
			// No mark in the subject: show the steps with the default mark, and say so.
			$prefix = Settings::default_texts()['subject_prefix'];
		}
		?>
		<div class="eigyo-guard-help">
			<h3><?php esc_html_e( 'A real inquiry was marked as sales', 'tystudio-eigyo-guard' ); ?></h3>
			<p><?php esc_html_e( 'It was still delivered to you; nothing is deleted. Click "Not sales? Never mark ... again" at the end of the mail, or "Not sales" in the list on the "Status" tab. That sender will not be marked again. If it happens often, choose "Loose" on the "Settings" tab.', 'tystudio-eigyo-guard' ); ?></p>

			<h3><?php esc_html_e( 'A sales message was not marked', 'tystudio-eigyo-guard' ); ?></h3>
			<p><?php esc_html_e( 'Click "This was sales" in the list on the "Status" tab, or paste the message on the "Try a message" tab to see why. You can add the sender to "Always treat as sales", add a typical word to "Your own words", or choose "Strict".', 'tystudio-eigyo-guard' ); ?></p>

			<h3><?php esc_html_e( 'Sort marked mail into a folder', 'tystudio-eigyo-guard' ); ?></h3>
			<p>
				<?php
				/* translators: %s: the mark, for example 【営業の可能性】 */
				echo esc_html( sprintf( __( 'Make a rule in your mail software for mail whose subject contains %s.', 'tystudio-eigyo-guard' ), $prefix ) );
				if ( '' === (string) $s['subject_prefix'] ) {
					echo ' ' . esc_html__( 'The mark in the subject is empty at the moment; enter it on the "Settings" tab first.', 'tystudio-eigyo-guard' );
				}
				?>
			</p>
			<p><strong><?php esc_html_e( 'Gmail (in a web browser on a computer)', 'tystudio-eigyo-guard' ); ?></strong></p>
			<ol>
				<li><?php esc_html_e( 'Click "Show search options" at the right end of the search box.', 'tystudio-eigyo-guard' ); ?></li>
				<li>
					<?php
					/* translators: %s: the mark */
					echo esc_html( sprintf( __( 'Enter %s in "Subject", then click "Create filter".', 'tystudio-eigyo-guard' ), $prefix ) );
					?>
				</li>
				<li><?php esc_html_e( 'Tick "Apply the label" and choose or make a label. Tick "Skip the Inbox (Archive it)" too if you want them out of the inbox.', 'tystudio-eigyo-guard' ); ?></li>
				<li><?php esc_html_e( 'Click "Create filter".', 'tystudio-eigyo-guard' ); ?></li>
			</ol>
			<p><strong><?php esc_html_e( 'Outlook (outlook.com and the new Outlook)', 'tystudio-eigyo-guard' ); ?></strong></p>
			<ol>
				<li><?php esc_html_e( 'Open Settings (the gear), then "Mail" and "Rules", and click "Add new rule".', 'tystudio-eigyo-guard' ); ?></li>
				<li>
					<?php
					/* translators: %s: the mark */
					echo esc_html( sprintf( __( 'Make words in the subject the condition and enter %s, then choose the folder to move the mail to, and save.', 'tystudio-eigyo-guard' ), $prefix ) );
					?>
				</li>
			</ol>
			<p class="description"><?php esc_html_e( 'In the new Outlook, rules cannot be made for Gmail or Yahoo accounts added to it; make the filter in that mail service instead.', 'tystudio-eigyo-guard' ); ?></p>
			<p class="description">
				<?php
				esc_html_e( 'The names of the buttons can differ a little between versions. Mail software that can filter on headers can also use "X-Eigyo-Guard: sales".', 'tystudio-eigyo-guard' );
				if ( defined( 'EGPRO_VERSION' ) ) {
					// Only with the add-on active: without it, this tab does not mention the add-on.
					echo ' ' . esc_html__( 'With Eigyo Guard Pro, a message that you chose to deliver from the hold box arrives without the mark and with "X-Eigyo-Guard: released".', 'tystudio-eigyo-guard' );
				}
				?>
			</p>

			<h3><?php esc_html_e( 'Mail from the form does not arrive', 'tystudio-eigyo-guard' ); ?></h3>
			<p><?php esc_html_e( 'Send a sample mail. If it does not arrive either (look in the spam folder too), the site itself has trouble sending mail; this is not caused by Eigyo Guard. A plugin that sends mail through SMTP, or your hosting company, can usually solve it.', 'tystudio-eigyo-guard' ); ?></p>
			<?php self::button_form_open( 'sample' ); ?>
				<input type="hidden" name="eguard_tab" value="help">
				<?php submit_button( __( 'Send a sample mail', 'tystudio-eigyo-guard' ), 'secondary', 'eigyo_guard_sample', false ); ?>
			</form>

			<h3><?php esc_html_e( 'Ask a question', 'tystudio-eigyo-guard' ); ?></h3>
			<p>
				<?php
				esc_html_e( 'Questions and problem reports are welcome in the support forum of this plugin on WordPress.org.', 'tystudio-eigyo-guard' );
				if ( Settings::is_japanese_site() ) {
					echo ' ' . esc_html__( 'Questions in Japanese are welcome.', 'tystudio-eigyo-guard' );
				}
				?>
				<a href="<?php echo esc_url( self::forum_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open the support forum (new tab)', 'tystudio-eigyo-guard' ); ?></a>
			</p>
			<p><?php esc_html_e( 'Copying these details into your question helps. They contain no messages, addresses or other personal data.', 'tystudio-eigyo-guard' ); ?></p>
			<textarea id="eguard-diagnostics" class="large-text code" rows="12" readonly><?php echo esc_textarea( implode( "\n", self::diagnostics( $s ) ) ); ?></textarea>
			<p><button type="button" class="button" data-eguard-copy="eguard-diagnostics"><?php esc_html_e( 'Copy the details', 'tystudio-eigyo-guard' ); ?></button> <span class="eigyo-guard-copied" aria-live="polite"></span></p>
		</div>
		<?php
	}

	/**
	 * Details for a support question: versions and settings, without messages,
	 * addresses, domains, IP addresses or the site's name.
	 *
	 * @param array $s Settings.
	 * @return string[]
	 */
	public static function diagnostics( array $s ) {
		global $wp_version;
		$forms    = self::forms();
		$excluded = 0;
		foreach ( $forms as $form ) {
			if ( Settings::is_excluded( $form->id(), $s ) ) {
				++$excluded;
			}
		}
		$count  = static function ( $list ) {
			return count( array_filter( explode( "\n", (string) $list ) ) );
		};
		$on     = static function ( $value ) {
			return $value ? 'on' : 'off';
		};
		$stats  = Stats::month();
		$state  = self::state();
		$lines  = array(
			'Eigyo Guard: ' . EGUARD_VERSION,
			'WordPress: ' . $wp_version . ' (' . get_locale() . ')',
			'PHP: ' . PHP_VERSION,
			'Contact Form 7: ' . ( defined( 'WPCF7_VERSION' ) ? WPCF7_VERSION : 'not active' ),
			'Forms: ' . count( $forms ) . ' (left out: ' . $excluded . ')',
			'Strictness: ' . $s['level'],
			'Mark in the subject: ' . ( '' !== $s['subject_prefix'] ? 'set' : 'empty' ) . ', separate address: ' . ( '' !== $s['redirect_to'] ? 'yes' : 'no' ),
			'Note: ' . $s['mail_note'] . ', header: ' . $on( $s['add_header'] ) . ', unseen field: ' . $on( $s['trap'] ),
			'Notice on every form: ' . $on( $s['notice_auto'] ) . ', recent checks: ' . $on( $s['log'] ),
			'Auto-reply stop: sales ' . $on( $s['stop_autoreply_sales'] ) . ', links ' . $on( $s['stop_autoreply_abuse'] ) . ', no Japanese ' . $on( $s['require_japanese'] ),
			'Limit: ' . (int) $s['rate_limit'] . ' per 10 min (' . $s['rate_action'] . ')',
			'Lists: always sales ' . $count( $s['deny_senders'] ) . ', never mark ' . $count( $s['allow_senders'] ) . ', own words ' . $count( $s['extra_words'] ) . ', never-mark words ' . $count( $s['ignore_words'] ),
			'This month: checked ' . $stats['checked'] . ', sales ' . $stats['sales'] . ', auto-replies not sent ' . $stats['autoreply_stopped'] . ', too many ' . $stats['limited'],
			'Sample mail: ' . ( empty( $state['sample'] ) ? 'never sent' : gmdate( 'Y-m-d', (int) $state['sample'] ) . ' ' . ( empty( $state['sample_ok'] ) ? 'not handed over' : 'handed over' ) ),
			'Mail sending changed by another plugin: ' . ( has_filter( 'pre_wp_mail' ) || has_action( 'phpmailer_init' ) ? 'yes' : 'no' ),
		);
		if ( defined( 'EGPRO_VERSION' ) ) {
			$lines[] = 'Eigyo Guard Pro: ' . EGPRO_VERSION;
		}

		/**
		 * Filters the details for a support question (add-ons can add a line).
		 * Never add messages, addresses or other personal data.
		 *
		 * @param string[] $lines Lines.
		 * @param array    $s     Settings.
		 */
		$filtered = apply_filters( 'eigyo_guard_diagnostics', $lines, $s );
		return is_array( $filtered ) ? array_map( 'strval', $filtered ) : $lines;
	}
}
