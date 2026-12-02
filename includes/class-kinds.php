<?php
/**
 * What a sales message is about (an estimate, for the monthly breakdown).
 *
 * Derived only from the dictionary groups and the topic phrase that the
 * detector already matched; nothing else is read. One kind per message.
 * Pure PHP, no WordPress functions, so it can be unit tested (labels are in Admin).
 *
 * @package EigyoGuard
 */

namespace TYStudio\EigyoGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Kinds of sales messages.
 */
class Kinds {

	/** Kinds, in the order they are shown. "other" is always last. */
	const ALL = array( 'marketing', 'web', 'hr', 'funding', 'cost', 'tools', 'media', 'links', 'ma', 'events', 'other' );

	/**
	 * Groups that name the kind by themselves, checked in this order.
	 */
	const BY_GROUP = array(
		'link_request'  => 'links',
		'paid_media'    => 'media',
		'ma_realestate' => 'ma',
		'recruiter'     => 'hr',
		'event_invite'  => 'events',
	);

	/**
	 * Phrases of the "sales_topic" group and their kind. The detector records the
	 * first phrase of that group that matched, in the order of the dictionary.
	 */
	const BY_TOPIC = array(
		'marketing' => array(
			'seo対策', 'seoの', 'seo支援', 'seoコンサル', 'meo対策', 'meoの', 'meo支援', 'googleマップ',
			'googleビジネスプロフィール', '検索広告', '商品リスト広告', 'sns運用', 'sns集客', 'インスタ運用',
			'instagram運用', 'tiktok', 'youtube運用', 'インフルエンサー', '集客', '売上アップ', '売上向上', '売上拡大',
			'問い合わせ数', '問い合わせ件数', '反響', 'リード獲得', '見込み客', '新規顧客', '新規開拓', '販路拡大',
			'販路開拓', '営業代行', '営業支援', 'テレアポ', 'インサイドセールス', 'フォーム営業', '広告運用', '広告費',
			'web広告', 'リスティング広告', 'google広告', '口コミ対策', '風評',
		),
		'web'       => array(
			'ホームページ制作', 'ホームページの制作', 'ホームページのリニューアル', 'サイトリニューアル', 'サイト制作',
			'lp制作', '動画制作', '動画を', '映像制作', 'アプリ開発', 'システム開発', 'オフショア',
		),
		'hr'        => array(
			'人材紹介', '人材派遣', '採用支援', '採用代行', '採用コスト', '求人広告', '求人掲載', '求人媒体', '外国人材',
			'特定技能', '技能実習', '福利厚生', '研修',
		),
		'funding'   => array( '補助金', '助成金', '資金調達', '資金繰り', 'ファクタリング', '売掛金', '現金化' ),
		'cost'      => array(
			'コスト削減', '経費削減', '通信費削減', '電気代', '電気料金', '光熱費', '通信費', '新電力', '法人携帯', '光回線',
			'複合機', '節税',
		),
		'tools'     => array( '業務効率化', '電子化', '自動応答', '自動化', 'dx推進', 'dx支援', '生成ai', 'ai活用', 'ai導入', 'aiツール', 'chatgpt' ),
		'events'    => array( 'セミナー', 'ウェビナー' ),
		'other'     => array( 'コンサルティング' ),
	);

	/**
	 * Topic phrase (folded, without spaces) => kind.
	 *
	 * @var array<string,string>|null
	 */
	private static $topics = null;

	/**
	 * The kind of a sales message.
	 *
	 * @param array $result Result of Detector::analyze().
	 * @return string One of ALL; empty when the message was not marked as sales.
	 */
	public static function of( array $result ) {
		if ( empty( $result['sales'] ) ) {
			return '';
		}
		$matched = array();
		foreach ( isset( $result['reasons'] ) ? (array) $result['reasons'] : array() as $reason ) {
			if ( isset( $reason['id'] ) ) {
				$matched[ (string) $reason['id'] ] = isset( $reason['match'] ) ? (string) $reason['match'] : '';
			}
		}
		foreach ( self::BY_GROUP as $group => $kind ) {
			if ( isset( $matched[ $group ] ) ) {
				return $kind;
			}
		}
		if ( isset( $matched['sales_topic'] ) ) {
			$topics = self::topics();
			if ( isset( $topics[ $matched['sales_topic'] ] ) ) {
				return $topics[ $matched['sales_topic'] ];
			}
		}
		return 'other';
	}

	/**
	 * Whether a topic phrase has a kind (used by the tests to keep this list in step with the dictionary).
	 *
	 * @param string $phrase Phrase as in the dictionary.
	 * @return bool
	 */
	public static function knows_topic( $phrase ) {
		return isset( self::topics()[ Detector::compact( Detector::fold( (string) $phrase ) ) ] );
	}

	/**
	 * Topic phrase => kind, folded the way the detector records a match.
	 *
	 * @return array<string,string>
	 */
	private static function topics() {
		if ( null === self::$topics ) {
			self::$topics = array();
			foreach ( self::BY_TOPIC as $kind => $phrases ) {
				foreach ( $phrases as $phrase ) {
					self::$topics[ Detector::compact( Detector::fold( $phrase ) ) ] = $kind;
				}
			}
		}
		return self::$topics;
	}
}
