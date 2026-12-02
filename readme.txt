=== TYStudio Eigyo Guard – Sales Message Filter for Contact Form 7 ===
Contributors: tystudiojp
Tags: contact form 7, spam, sales, auto reply, japan
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sorts unsolicited sales messages (フォーム営業) out of your Contact Form 7 inquiries. Checked on your own site, nothing is deleted.

== Description ==

TYStudio Eigyo Guard (営業メールガード) is made for one problem of Japanese business websites: sales pitches sent through the contact form ("フォーム営業", "営業メール"). Real inquiries get buried, and replies to customers are delayed. "Eigyo" (営業) means "sales" in Japanese.

It is not a general spam filter. It looks for one thing only, the sales pitch, and is careful not to touch anything else.

= How it decides =

* **How the message reads as a whole.** A small statistical model, shipped with the plugin, scores whether the writing reads like someone offering something or like someone asking for something. It was fitted to several hundred sales messages and genuine inquiries, and it runs on your site: no outside service is involved, and it does not learn from your visitors' messages.
* **The wording of a pitch.** A built-in dictionary of how Japanese sales messages are written: opt-out lines, "フォームより失礼いたします", proposals, meeting requests, prices and results, paid "interview" offers, M&A and property offers, requests for a link to the sender's website, and more. It also tells you why a message was marked.
* **Not the wording of business.** Formal business language alone ("ご担当者様", "貴社", a signature block) never marks a message. A buyer asking for a quote, a job applicant, a newspaper or a bank is not a salesperson.
* **Machines give themselves away.** Your forms get a field that people cannot see. Tools that send sales messages automatically fill it in; such a submission is marked whatever it says.
* **The sender says so.** Add an option such as "営業・ご提案" to the "kind of inquiry" field of your form. Messages with that option are always marked. Many senders choose it honestly.
* **You teach it.** The mail you receive ends with a short note: why the message was marked, and two links, "never mark this sender again" and "always treat this sender as sales". The list of recent checks on the Status tab has the same buttons.

= Nothing is deleted =

A message marked as sales is still delivered to you. Its subject gets a mark (for example 【営業の可能性】), and you can send it to another address so that it stays out of your main inbox. A real inquiry that was marked by mistake is never lost.

= Nothing leaves your site =

The check runs on your own site. The message is not sent to any other service, and no account or API key is needed. There is no limit on the number of messages or forms.

= See that it works =

* **Status tab:** this month's numbers (messages checked, marked as sales, auto-replies not sent), what the sales messages were about (an estimate: SEO and marketing, websites, staffing, subsidies, cost cutting, link requests and more), and a list of the recent checks with the reason for each.
* **Forms tab:** for each Contact Form 7 form, whether it has an email field, an auto-reply, a "sales" option and the "no sales" notice. A form where offers are welcome (job applications, business partners) can be left out of the judgement; its auto-reply stays protected.
* **Try a message tab:** paste a message with its subject and the sender's address, and see how it would be judged, and why. These three are checked in the same way as in a real submission; the name field, choice fields, the unseen field, forms left out and the limit on submissions are not part of this test.
* **A sample mail:** see how a marked mail arrives, and set up a rule in Gmail or Outlook with the steps on the Help tab.
* **Dashboard widget:** this month's numbers and the latest checks.

= How well does it work? =

Tested in November 2026 on real messages that the check had never seen (standard strictness):

* Sales messages with their full text: 17 of 18 marked.
* Short sales messages: 24 of 28 marked.
* Genuine inquiries marked by mistake: 2 of 43.

The messages used in this test were later added to the examples the detection learns from. Some sales messages are written like a customer's question, so not every one can be told apart. That is why nothing is ever deleted, the reasons are shown, and your corrections are learned with one click.

= Your auto-reply is protected =

Some senders type someone else's email address into your form, so that your auto-reply carries their text to that person. Eigyo Guard does not send the auto-reply (Mail (2)) to sales messages, when the name or the subject contains a link, when the message has no Japanese at all, or when one sender submits too often.

= Features =

* Sales detection with three levels of strictness
* Three short questions on the first visit, and a sample mail
* A field that people cannot see, to catch automatic sending tools
* Mark in the subject, optional separate address for sales messages, "X-Eigyo-Guard" mail header for filter rules
* Note in your mail with the reasons and one-click "teach" links
* "Always treat as sales" and "Never mark" sender lists (a whole free mail service cannot be listed by mistake)
* Your own words to add, and words that are never marked
* "Kind of inquiry" options that mean sales
* Auto-reply protection and a limit on submissions per sender
* A "no sales" notice for your forms: on every form with one checkbox, or with the tag `[eigyo_guard_notice]`
* Forms that are left out of the judgement
* Monthly numbers, kinds of sales messages and a short list of recent checks (no messages are stored)
* Details for a support question, ready to copy
* Japanese screens from the first day (Japanese translation included)

= 日本語での説明 =

お問い合わせフォームに届く「営業メール（フォーム営業）」だけを見分けて振り分ける、Contact Form 7 用のプラグインです。

* 営業メールは削除しません。件名に【営業の可能性】と付けて届けるか、別のアドレスに振り分けます。
* 文面全体の書きぶりが「売り込む側」か「頼む側」かを、プラグインに同梱した小さな統計モデルで見分けます。サイトの外には何も送りません。件数の上限もありません。
* 「ご担当者様」「貴社」などのビジネス文書らしい言い回しだけでは判定しません。見積もりの依頼・求人への応募・取材の依頼などを営業と間違えないための仕組みです。
* フォームに、人には見えない入力欄を足します。営業メールを自動で送るツールはこの欄にも入力するので、文面にかかわらず営業と判定できます。
* 「お問い合わせの種類」に「営業・ご提案」の選択肢を作ると、それを選んだ送信は必ず営業として振り分けます。
* 届いたメールのリンクや「状況」画面の一覧から、「この送信元は今後も営業」「この送信元は判定しない」をワンクリックで覚えさせられます。
* 「状況」画面で、今月確認した数・営業と判定した数・止めた自動返信の数と、営業の種類の内訳（目安）、直近の判定を確かめられます。
* 採用・取引先募集のフォームなど、営業を受け付けたいフォームは判定から外せます（自動返信の保護は残ります）。
* 営業メールや不審な送信には自動返信を送りません（自動返信の悪用対策）。

= Requirements =

[Contact Form 7](https://wordpress.org/plugins/contact-form-7/) must be installed and active.

== Installation ==

1. Install and activate Contact Form 7.
2. Upload the `tystudio-eigyo-guard` folder to `/wp-content/plugins/`, or install the plugin from the Plugins screen.
3. Activate the plugin.
4. Go to Settings > Eigyo Guard and answer the three short questions (or skip them: the standard settings work as they are).
5. Optional: add an option such as "営業・ご提案" to the dropdown for the kind of inquiry in your form.

== Frequently Asked Questions ==

= Will a real inquiry be blocked by mistake? =

No. Sales messages are delivered with a mark in the subject, not deleted. If a real inquiry gets the mark, you still receive it. Click "never mark this sender again" in the note at the end of the mail, or "Not sales" in the list of recent checks.

= How accurate is it? =

In tests in November 2026 on real messages it had never seen (standard strictness), it marked 17 of 18 sales messages with their full text and 24 of 28 short sales messages, and marked 2 of 43 genuine inquiries by mistake. Short messages and pitches written like a customer's question are the hardest. The "Try a message" tab shows the reasons for any message.

= Is the message sent to an external service? =

No. Everything is checked on your site. The plugin makes no outside requests.

= Which data is stored? =

* Your settings (including the sender lists you make).
* Monthly numbers (numbers only).
* The list of recent checks, if you keep it switched on: the date and time, the form, the result, the kinds of reasons and the domain of the sender's address. For free mail services only "free mail" is kept. Never the message, the subject, the name, the full address or the IP address. At most 50 checks, none older than 30 days. Switching the list off deletes it.
* To limit repeated submissions, a one-way code made from the sender's IP address, for 10 minutes. The IP address itself is not stored.

A suggested text for your privacy policy is added to Settings > Privacy. When you delete the plugin, everything it stored is removed (the 10-minute codes expire by themselves).

= Can I leave a form out? =

Yes. On the Forms tab, tick "Do not judge" for a form where offers are welcome, such as a form for job applications or business partners. Messages sent through it are never marked. Its auto-reply stays protected against automatic tools, links in the name, messages without Japanese and too many submissions.

= Does the unseen field affect my visitors? =

No. It is placed off screen, hidden from screen readers and skipped by the Tab key. If a browser extension ever fills it in by mistake, the message is still delivered to you with a mark, but no auto-reply is sent for it. You can turn the field off in the settings.

= What are the links in the mail I receive? =

They open the settings page of your own site and ask you to confirm. Nothing changes until you confirm while logged in as an administrator. The note is only added to the mail sent to you, never to the auto-reply. You can turn it off.

= A sales message was not marked. What can I do? =

Click "This was sales" in the list of recent checks, or paste the message into "Try a message" to see why. Then add the sender to "Always treat as sales", or add a typical word of that message to "Your own words". You can also choose "Strict".

= Can I filter sales messages in my mail software? =

Yes. Filter on the mark in the subject; the Help tab has the steps for Gmail and Outlook. Mail to you also carries a header such as `X-Eigyo-Guard: sales; score=12` or `X-Eigyo-Guard: sales; by=style` (or `ok`).

= Does it work with forms other than Contact Form 7? =

Not yet. Contact Form 7 is the first supported form plugin.

= Is there a paid version? =

This plugin has no limits and stays free: there is no limit on messages or forms, and nothing in it is locked. A separate paid add-on, Eigyo Guard Pro, keeps sales messages out of your inbox altogether. It adds a "hold box" on your site, where any message can be read and delivered with one click; a daily or weekly summary mail; search and actions on many messages at once; a choice for each form; and export and import of the settings.

Pro can be tried free for 14 days, with no card needed. You can choose a yearly license or buy it once, and get your money back within 14 days of buying. The plans and prices are on [the Eigyo Guard Pro page](https://tystudio-jp.github.io/eigyo-guard/). The Status tab has a short note about Pro; you can hide it for good with one click.

= Can other plugins extend it? =

Yes, through these hooks: the filter `eigyo_guard_groups` (the phrase groups of the dictionary), the filter `eigyo_guard_result` (the result for a submission), the action `eigyo_guard_flagged` (a message was marked, while Contact Form 7 composes the mail), the action `eigyo_guard_submission_done` (a submission was counted and logged), the actions `eigyo_guard_status_after` and `eigyo_guard_settings_after` (the end of the Status and Settings tabs) and the filter `eigyo_guard_diagnostics` (the details for a support question). They work in this plugin on their own; nothing in it is locked or waits for another plugin.

= Where can I ask a question? =

In the support forum of this plugin on WordPress.org. Questions in Japanese are welcome in the forum on [ja.wordpress.org](https://ja.wordpress.org/support/plugin/tystudio-eigyo-guard/). The Help tab has a button that copies the details that help to answer (versions and settings, no messages or addresses).

= Is this plugin made by the Contact Form 7 team? =

No. It is an independent plugin by TYStudio that works with Contact Form 7.

== Screenshots ==

1. Status tab: this month's numbers, the kinds of sales messages and the recent checks with one-click corrections.
2. The three questions on the first visit.
3. Try a message: the verdict and the reasons for a pasted message.
4. Forms tab: what each form has, and forms left out of the judgement.
5. A marked mail with the note and the teach links.

== Changelog ==

= 0.2.0 =
* New: Status tab with this month's numbers (now including the number of messages checked), the kinds of sales messages (an estimate) and a list of recent checks with buttons to teach the sender's domain. The list keeps no messages, names or addresses, and can be switched off.
* New: three questions on the first visit, and a sample mail to see how a marked mail arrives. No redirect after activation.
* New: Forms tab. A form can be left out of the judgement; its auto-reply stays protected.
* New: the "no sales" notice can be shown on every form with one checkbox.
* New: Help tab with the steps for Gmail and Outlook, and details for a support question, ready to copy.
* New: dashboard widget, and a suggested text for the privacy policy page.
* New: the Japanese translation is included, and on a Japanese site the mark in the subject and the notice are Japanese from the start (a mark saved in English is read as the default).
* Changed: "Try a message" also takes the subject and the sender's address, and checks them in the same way as a real submission.
* Changed: a message marked because of how it reads as a whole no longer shows a phrase score below the line, in the note, the test box or the header (`X-Eigyo-Guard: sales; by=style`).
* Changed: the note about the paid add-on says what is free, what the add-on adds, the free trial, the plans and the refund, and can be hidden for good.
* Fixed: submissions over the limit are now counted on forms without an auto-reply too.
* The detection itself is unchanged.

= 0.1.0 =
* First release.
