<?php

#================================#
#       TorrentTrader 3.8.3      #
#  http://torrenttrader.uk       #
#--------------------------------#
#       Created by M-Jay         #
#       Modified by MicroMonkey, #
#       Coco, Botanicar          #
#================================#
#
#  29.11.2026 - mail sending rewritten (Gmail / Outlook accept the mails):
#   - every mail is a correct MIME mail: Date, Message-ID with the site domain,
#     MIME-Version, UTF-8 subject (č ć š ž đ), quoted-printable body (no lines
#     longer than 998 characters), HTML + plain text part
#   - From is always the site address (SITEEMAIL), so SPF / DKIM / DMARC of the
#     site domain fit; another From of the caller becomes Reply-To
#   - envelope sender (Return-Path) = SITEEMAIL in both modes
#   - SMTP: port 465 = SSL (SMTPS), other ports with mail_smtp_ssl = STARTTLS;
#     one connection for many mails (begin_batch / end_batch)
#   - optional DKIM signing in PHP (mail_dkim_*), for hosting without DKIM
#   - Send() / sendmail() return true / false; the reason is in $TTMail->error
#   - without the PHPMailer folder the mail is built by hand and sent with mail()
#
#  config.php (all optional except mail_type):
#   $site_config['mail_type']          = 'php';   // 'php' = server (Postfix/Exim), 'smtp' = SMTP server
#   $site_config['mail_smtp_host']     = 'mail.example.com';
#   $site_config['mail_smtp_port']     = 587;     // 587 = STARTTLS, 465 = SSL
#   $site_config['mail_smtp_ssl']      = true;
#   $site_config['mail_smtp_auth']     = true;
#   $site_config['mail_smtp_user']     = 'noreply@example.com';
#   $site_config['mail_smtp_pass']     = '';
#   $site_config['mail_from_name']     = '';      // empty = SITENAME
#   $site_config['mail_dkim_selector'] = '';      // e.g. 'tt'  (only for DKIM signing in PHP)
#   $site_config['mail_dkim_key']      = '';      // full path of the private key file (outside public_html)
#

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$tt_phpmailer = is_file(__DIR__ . "/PHPMailer/PHPMailer.php") && is_file(__DIR__ . "/PHPMailer/SMTP.php") && is_file(__DIR__ . "/PHPMailer/Exception.php");
if ($tt_phpmailer) {
	require_once __DIR__ . "/PHPMailer/PHPMailer.php";
	require_once __DIR__ . "/PHPMailer/SMTP.php";
	require_once __DIR__ . "/PHPMailer/Exception.php";
}
define('TT_MAIL_PHPMAILER', $tt_phpmailer && class_exists('PHPMailer\\PHPMailer\\PHPMailer'));
unset($tt_phpmailer);

$GLOBALS["TTMail"] = new TTMail;

class TTMail {
	public $type = 'php';         // php | smtp
	public $smtp_host = '';
	public $smtp_port = 25;
	public $smtp_secure = '';     // '' | 'tls' (STARTTLS) | 'ssl' (SMTPS)
	public $smtp_auth = false;
	public $smtp_user = '';
	public $smtp_pass = '';
	public $from = '';
	public $from_name = '';
	public $domain = '';
	public $error = '';           // reason of the last failure
	public $last_message_id = '';

	private $batch = false;
	private $mailer = null;       // kept open in batch mode (SMTP keep-alive)

	function __construct() {
		global $site_config;
		$c = is_array($site_config ?? null) ? $site_config : array();

		$this->from = trim((string)($c["SITEEMAIL"] ?? ''));
		$this->from_name = trim((string)($c["mail_from_name"] ?? '')) ?: trim(strip_tags((string)($c["SITENAME"] ?? '')));
		$this->domain = strtolower(substr(strrchr($this->from, '@') ?: '', 1));
		if ($this->domain === '')
			$this->domain = strtolower((string)parse_url((string)($c["SITEURL"] ?? ''), PHP_URL_HOST)) ?: 'localhost';

		$type = strtolower((string)($c["mail_type"] ?? 'php'));
		if (($type === 'smtp' || $type === 'pear') && trim((string)($c["mail_smtp_host"] ?? '')) !== '') {
			$this->type = 'smtp';
			$this->smtp_host = preg_replace('~^(ssl|tls)://~i', '', trim((string)$c["mail_smtp_host"]));
			$this->smtp_port = (int)($c["mail_smtp_port"] ?? 0) ?: 587;
			$ssl = $c["mail_smtp_ssl"] ?? false;
			if ($this->smtp_port === 465 || (is_string($ssl) && strtolower($ssl) === 'ssl') || stripos((string)$c["mail_smtp_host"], 'ssl://') === 0)
				$this->smtp_secure = 'ssl';
			elseif ($ssl)
				$this->smtp_secure = 'tls';
			$this->smtp_auth = !empty($c["mail_smtp_auth"]);
			$this->smtp_user = (string)($c["mail_smtp_user"] ?? '');
			$this->smtp_pass = (string)($c["mail_smtp_pass"] ?? '');
		}
	}

	/** Many mails over one SMTP connection (mass mail). */
	function begin_batch() { $this->batch = true; }

	function end_batch() {
		$this->batch = false;
		if ($this->mailer && $this->type === 'smtp') {
			try { $this->mailer->smtpClose(); } catch (\Throwable $e) {}
		}
		$this->mailer = null;
	}

	/** Short description for the admin panel. */
	function describe() {
		if ($this->type === 'smtp')
			return 'SMTP ' . $this->smtp_host . ':' . $this->smtp_port . ($this->smtp_secure ? ' (' . strtoupper($this->smtp_secure === 'tls' ? 'starttls' : 'ssl') . ')' : '') . ($this->smtp_auth ? ', login ' . $this->smtp_user : '');
		return 'PHP mail() of the server (sendmail / Postfix)' . (TT_MAIL_PHPMAILER ? '' : ' - without PHPMailer');
	}

	/**
	 * Sends one mail.
	 *  $message: HTML (when it has tags or the header says text/html) or plain text
	 *  $additional_headers: old style "From: ...\nContent-type: ..." (From becomes Reply-To)
	 *  $extra: array('reply_to' => '', 'unsubscribe' => 'https://...', 'text' => 'plain text version', 'headers' => array('X-Name' => 'value'))
	 */
	function Send($to, $subject, $message, $additional_headers = "", $additional_parameters = "", $extra = array()) {
		$this->error = '';
		$to = trim((string)$to);
		if (!filter_var($to, FILTER_VALIDATE_EMAIL)) { $this->error = 'Invalid address: ' . $to; return false; }
		if (!filter_var($this->from, FILTER_VALIDATE_EMAIL)) { $this->error = 'SITEEMAIL in config.php is not a valid address.'; return false; }

		$subject = trim(preg_replace('/[\r\n\t]+/', ' ', (string)$subject));
		$message = (string)$message;

		// old style headers: From (-> Reply-To) and the content type
		$replyTo = (string)($extra['reply_to'] ?? '');
		$isHtml = null;
		foreach (preg_split('/\r?\n/', (string)$additional_headers) as $h) {
			if (preg_match('/^From:\s*(.+)$/i', $h, $m)) {
				$addr = preg_match('/<([^>]+)>/', $m[1], $mm) ? $mm[1] : trim($m[1]);
				if (filter_var($addr, FILTER_VALIDATE_EMAIL) && strcasecmp($addr, $this->from) !== 0 && $replyTo === '') $replyTo = $addr;
			} elseif (preg_match('/^Content-type:\s*text\/(html|plain)/i', $h, $m)) {
				$isHtml = strtolower($m[1]) === 'html';
			}
		}
		if ($isHtml === null)
			$isHtml = (bool)preg_match('~<(br|p|div|a|b|strong|img|table|span|ul|ol|h[1-6])\b~i', $message);
		$text = (string)($extra['text'] ?? '');
		if ($isHtml && $text === '')
			$text = self::html_to_text($message);

		$msgId = '<' . bin2hex(random_bytes(12)) . '.' . time() . '@' . $this->domain . '>';
		$this->last_message_id = $msgId;
		$headers = (array)($extra['headers'] ?? array());
		if (!empty($extra['unsubscribe'])) {
			$headers['List-Unsubscribe'] = '<' . $extra['unsubscribe'] . '>';
		}

		if (!TT_MAIL_PHPMAILER)
			return $this->send_raw($to, $subject, $message, $text, $isHtml, $replyTo, $msgId, $headers);

		try {
			$mail = $this->mailer();
			$mail->clearAllRecipients();
			$mail->clearAttachments();
			$mail->clearCustomHeaders();
			$mail->clearReplyTos();
			$mail->addAddress($to);
			if ($replyTo !== '') $mail->addReplyTo($replyTo);
			$mail->Subject = $subject;
			$mail->MessageID = $msgId;
			$mail->MessageDate = date('D, j M Y H:i:s O');
			foreach ($headers as $k => $v) $mail->addCustomHeader($k, $v);
			if ($isHtml) {
				$mail->isHTML(true);
				$mail->Body = $message;
				$mail->AltBody = $text;
			} else {
				$mail->isHTML(false);
				$mail->Body = $message;
				$mail->AltBody = '';
			}
			$ok = $mail->send();
			if (!$ok) $this->error = $mail->ErrorInfo;
			return $ok;
		} catch (\Throwable $e) {
			$this->error = $e->getMessage();
			if ($this->mailer && $this->type === 'smtp') {   // a broken connection is opened again for the next mail
				try { $this->mailer->smtpClose(); } catch (\Throwable $x) {}
			}
			$this->mailer = null;
			return false;
		} finally {
			if (!$this->batch && $this->mailer) {
				if ($this->type === 'smtp') { try { $this->mailer->smtpClose(); } catch (\Throwable $x) {} }
				$this->mailer = null;
			}
		}
	}

	/** PHPMailer with the settings of the site (one object in batch mode). */
	private function mailer() {
		global $site_config;
		if ($this->mailer) return $this->mailer;
		$mail = new PHPMailer(true);
		$mail->CharSet = 'UTF-8';
		$mail->Encoding = 'quoted-printable';
		$mail->XMailer = ' ';                       // no "X-Mailer: PHPMailer" (spam filters)
		$mail->Hostname = $this->domain;
		$mail->setFrom($this->from, $this->from_name, false);
		$mail->Sender = $this->from;               // Return-Path / envelope sender
		if ($this->type === 'smtp') {
			$mail->isSMTP();
			$mail->Host = $this->smtp_host;
			$mail->Port = $this->smtp_port;
			$mail->SMTPSecure = $this->smtp_secure;
			$mail->SMTPAutoTLS = $this->smtp_secure !== '';
			$mail->SMTPAuth = $this->smtp_auth;
			$mail->Username = $this->smtp_user;
			$mail->Password = $this->smtp_pass;
			$mail->Timeout = 20;
			$mail->SMTPKeepAlive = $this->batch;
		} else {
			$mail->isMail();
		}
		// DKIM signing in PHP (only when the hosting does not sign the mails itself)
		$sel = trim((string)($site_config['mail_dkim_selector'] ?? ''));
		$key = trim((string)($site_config['mail_dkim_key'] ?? ''));
		if ($sel !== '' && $key !== '' && is_readable($key)) {
			$mail->DKIM_domain = $this->domain;
			$mail->DKIM_selector = $sel;
			$mail->DKIM_private = $key;
			$mail->DKIM_identity = $this->from;
		}
		return $this->mailer = $mail;
	}

	/** Mail built by hand (no PHPMailer folder): still a correct MIME mail. */
	private function send_raw($to, $subject, $html, $text, $isHtml, $replyTo, $msgId, $extraHeaders) {
		$eol = "\r\n";
		$encSubject = function_exists('mb_encode_mimeheader') ? mb_encode_mimeheader($subject, 'UTF-8', 'B', $eol) : '=?UTF-8?B?' . base64_encode($subject) . '?=';
		$name = function_exists('mb_encode_mimeheader') ? mb_encode_mimeheader($this->from_name, 'UTF-8', 'B', $eol) : $this->from_name;
		$h = array('MIME-Version: 1.0', 'Date: ' . date('D, j M Y H:i:s O'), 'Message-ID: ' . $msgId, 'From: ' . $name . ' <' . $this->from . '>');
		if ($replyTo !== '') $h[] = 'Reply-To: ' . $replyTo;
		foreach ($extraHeaders as $k => $v) $h[] = preg_replace('/[^A-Za-z0-9-]/', '', $k) . ': ' . preg_replace('/[\r\n]+/', ' ', $v);
		if ($isHtml) {
			$b = 'b' . bin2hex(random_bytes(10));
			$h[] = 'Content-Type: multipart/alternative; boundary="' . $b . '"';
			$body = "--$b{$eol}Content-Type: text/plain; charset=UTF-8{$eol}Content-Transfer-Encoding: quoted-printable{$eol}{$eol}" . quoted_printable_encode($text) . $eol
				. "--$b{$eol}Content-Type: text/html; charset=UTF-8{$eol}Content-Transfer-Encoding: quoted-printable{$eol}{$eol}" . quoted_printable_encode($html) . $eol
				. "--$b--$eol";
		} else {
			$h[] = 'Content-Type: text/plain; charset=UTF-8';
			$h[] = 'Content-Transfer-Encoding: quoted-printable';
			$body = quoted_printable_encode($html);
		}
		$ok = @mail($to, $encSubject, $body, implode($eol, $h), '-f' . $this->from);
		if (!$ok) $this->error = 'mail() returned false - see the mail log of the server (/var/log/maillog).';
		return $ok;
	}

	/** Plain text version of an HTML mail. */
	static function html_to_text($html) {
		$t = preg_replace('~<(head|script|style)\b.*?</\1>~is', '', $html);
		$t = preg_replace_callback('~<a\s[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>~is', function ($m) {
			$label = trim(strip_tags($m[2]));
			return $label !== '' && $label !== $m[1] ? "$label ($m[1])" : $m[1];
		}, $t);
		$t = preg_replace('~<(br|/p|/div|/tr|/h[1-6]|/li)\b[^>]*>~i', "\n", $t);
		$t = preg_replace('~<li\b[^>]*>~i', "- ", $t);
		$t = html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$t = preg_replace("/[ \t]+/", ' ', $t);
		$t = preg_replace("/\n\s*\n\s*\n+/", "\n\n", $t);
		return trim(implode("\n", array_map('trim', explode("\n", $t))));
	}
}

/** Sends one mail; true when the mail server took it ($GLOBALS['TTMail']->error has the reason otherwise). */
function sendmail($to, $subject, $message, $additional_headers = "", $additional_parameters = "", $extra = array()) {
	return $GLOBALS["TTMail"]->Send($to, $subject, $message, $additional_headers, $additional_parameters, $extra);
}
