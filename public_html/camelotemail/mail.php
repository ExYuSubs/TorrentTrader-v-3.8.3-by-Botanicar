<?php
/**
 * ITSE Camelot Mailer
 * Kompatibilno sa PHP 8.1 - 8.5+
 *
 * Tok rada:
 *   GET  -> pregled (primaoci, posiljalac, naslov, preview poruke) + dugme "Send"
 *   POST -> slanje u serijama uz live progres
 *
 * Pristup je dozvoljen samo korisnicima sa pravom control_panel = yes
 * (isto kao admincp.php).
 */

// ------------------------------------------------------------------
// Konfiguracija
// ------------------------------------------------------------------
const CM_BATCH_SIZE  = 5;                  // koliko mejlova po seriji
const CM_BATCH_SLEEP = 20;                 // pauza (sekunde) izmedju serija
const CM_TIMEZONE    = 'Europe/Bucharest'; // vremenska zona za rt.txt log
const CM_LINK_DIR    = __DIR__ . '/link';  // subject/sender/receiver/message .txt
const CM_LOG_FILE    = __DIR__ . '/rt.txt';

date_default_timezone_set(CM_TIMEZONE);

// ------------------------------------------------------------------
// Autentifikacija (TorrentTrader) - ako nesto fali, pristup se ZABRANJUJE
// ------------------------------------------------------------------
$cmRoot = dirname(__DIR__);
if (!is_file($cmRoot . '/backend/functions.php')) {
    http_response_code(500);
    exit('Mailer: backend/functions.php nije pronadjen. Pristup odbijen.');
}
chdir($cmRoot);
require_once $cmRoot . '/backend/functions.php';
dbconn(false);
loggedinonly();

if (empty($CURUSER) || ($CURUSER['control_panel'] ?? '') !== 'yes') {
    http_response_code(403);
    exit('403 Forbidden');
}
// Ne drzi session lock tokom dugog slanja
if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

// ------------------------------------------------------------------
// Pomocne funkcije
// ------------------------------------------------------------------
function cm_e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cm_read(string $name): string
{
    $file = CM_LINK_DIR . '/' . $name . '.txt';
    if (!is_file($file) || !is_readable($file)) {
        return '';
    }
    $data = file_get_contents($file);
    return $data === false ? '' : $data;
}

function cm_encode_header(string $s): string
{
    if (!preg_match('/[^\x20-\x7E]/', $s)) {
        return $s;
    }
    if (function_exists('mb_encode_mimeheader')) {
        return mb_encode_mimeheader($s, 'UTF-8', 'B', "\r\n");
    }
    return '=?UTF-8?B?' . base64_encode($s) . '?=';
}

/** Prihvata "mail@domen.tld" ili "Ime <mail@domen.tld>" */
function cm_parse_sender(string $raw): ?array
{
    $raw = trim(str_replace(["\r", "\n"], ' ', $raw));
    $name = '';
    $email = $raw;
    if (preg_match('/^(.*?)\s*<([^<>]+)>$/', $raw, $m)) {
        $name  = trim($m[1], " \t\"");
        $email = trim($m[2]);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return null;
    }
    return ['email' => $email, 'name' => $name];
}

function cm_from_header(array $s): string
{
    if ($s['name'] === '') {
        return $s['email'];
    }
    if (preg_match('/[^\x20-\x7E]/', $s['name'])) {
        $n = cm_encode_header($s['name']);
    } else {
        $n = '"' . addcslashes($s['name'], "\"\\") . '"';
    }
    return $n . ' <' . $s['email'] . '>';
}

/** Cita receiver.txt: jedan primalac po liniji ("mail" ili "mail ime") */
function cm_load_recipients(): array
{
    $result = ['list' => [], 'invalid' => 0, 'dupes' => 0];
    $file = CM_LINK_DIR . '/receiver.txt';
    if (!is_file($file) || !is_readable($file)) {
        return $result;
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return $result;
    }
    $seen = [];
    foreach ($lines as $line) {
        $line = trim(preg_replace('/^\xEF\xBB\xBF/', '', $line) ?? $line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        $parts = preg_split('/[\s,;]+/', $line, 2);
        $email = trim($parts[0] ?? '');
        $name  = trim($parts[1] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $result['invalid']++;
            continue;
        }
        $key = strtolower($email);
        if (isset($seen[$key])) {
            $result['dupes']++;
            continue;
        }
        $seen[$key] = true;
        $result['list'][] = ['email' => $email, 'name' => $name];
    }
    return $result;
}

function cm_html_to_text(string $html): string
{
    $t = preg_replace_callback(
        '~<a\s[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>~is',
        static function (array $m): string {
            $label = trim(strip_tags($m[2]));
            return ($label === '' || $label === $m[1]) ? $m[1] : $label . ' (' . $m[1] . ')';
        },
        $html
    ) ?? $html;
    $t = preg_replace('~<br\s*/?>|</p>|</div>|</li>~i', "\n", $t) ?? $t;
    $t = strip_tags($t);
    $t = html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $t = str_replace("\r", '', $t);
    $t = preg_replace("/\n{3,}/", "\n\n", $t) ?? $t;
    return trim($t);
}

function cm_wrap_html(string $inner): string
{
    return "<!DOCTYPE html>\n<html>\n<head><meta charset=\"UTF-8\"></head>\n"
         . "<body style=\"font-family:Arial, Verdana, Geneva, sans-serif; font-size:12px;\">\n"
         . $inner
         . "\n</body>\n</html>\n";
}

function cm_send(string $to, string $subject, string $htmlDoc, string $text, array $sender): bool
{
    $boundary = '=_cm_' . bin2hex(random_bytes(12));
    $from     = cm_from_header($sender);

    $headers = [
        'From'             => $from,
        'Reply-To'         => $sender['email'],
        'MIME-Version'     => '1.0',
        'Content-Type'     => 'multipart/alternative; boundary="' . $boundary . '"',
        'X-Mailer'         => 'ITSE Camelot Mailer',
        'List-Unsubscribe' => '<mailto:' . $sender['email'] . '?subject=unsubscribe>',
    ];

    $body  = "--$boundary\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $body .= chunk_split(base64_encode($text), 76, "\r\n");
    $body .= "--$boundary\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $body .= chunk_split(base64_encode($htmlDoc), 76, "\r\n");
    $body .= "--$boundary--\r\n";

    return @mail($to, cm_encode_header($subject), $body, $headers, '-f' . $sender['email']);
}

function cm_same_origin(): bool
{
    $host = preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
    foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $key) {
        if (!empty($_SERVER[$key])) {
            $h = parse_url((string)$_SERVER[$key], PHP_URL_HOST);
            return is_string($h) && $host !== '' && strcasecmp($h, $host) === 0;
        }
    }
    return false;
}

function cm_log(string $tag): void
{
    global $CURUSER;
    $ip   = preg_replace('/[^0-9a-fA-F:.]/', '', (string)($_SERVER['REMOTE_ADDR'] ?? '?'));
    $user = preg_replace('/[^\w.\-@ ]/u', '', (string)($CURUSER['username'] ?? ''));
    $line = $ip . ' pe ' . date('d.m.Y') . ' la ora ' . date('H:i:s') . ' [' . $tag . '] ' . $user . "\n";
    @file_put_contents(CM_LOG_FILE, $line, FILE_APPEND | LOCK_EX);
}

function cm_page_start(string $title): void
{
    $logo = is_file(__DIR__ . '/img/itse.png')
        ? '<img class="logo" src="img/itse.png" alt="ITSE">'
        : '<div class="logo-text">ITSE<span>#</span></div>';
    $ico = is_file(__DIR__ . '/img/favicon.png')
        ? '<link rel="shortcut icon" href="img/favicon.png" type="image/png">' : '';

    echo "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n<meta charset=\"UTF-8\">\n";
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n";
    echo '<meta name="robots" content="noindex, nofollow">' . "\n";
    echo '<title>' . cm_e($title) . ' &middot; ITSE Mail</title>' . "\n" . $ico . "\n";
    echo <<<'CSS'
<style>
:root{
  --bg:#0b0f14; --card:#131a22; --card2:#18212b; --border:#243040;
  --text:#e6edf3; --muted:#8b98a8; --accent:#22c55e; --accent2:#16a34a;
  --danger:#ef4444; --warn:#f59e0b; --radius:14px; color-scheme:dark;
}
@media (prefers-color-scheme: light){
  :root{ --bg:#f3f5f8; --card:#ffffff; --card2:#f7f9fb; --border:#dde3ea;
         --text:#18212b; --muted:#5d6b7b; color-scheme:light; }
}
*{box-sizing:border-box}
html,body{margin:0}
body{background:var(--bg);color:var(--text);font:15px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;
  min-height:100vh;display:flex;flex-direction:column;align-items:center;padding:28px 16px}
.wrap{width:100%;max-width:880px}
header{text-align:center;margin-bottom:22px}
.logo{max-width:100%;height:auto;max-height:120px}
.logo-text{font-size:44px;font-weight:800;letter-spacing:2px}
.logo-text span{color:var(--danger)}
h1{font-size:22px;margin:10px 0 2px}
.sub{color:var(--muted);font-size:14px}
.card{background:var(--card);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-bottom:16px;box-shadow:0 6px 24px rgba(0,0,0,.18)}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}
.stat{background:var(--card2);border:1px solid var(--border);border-radius:12px;padding:14px 16px}
.stat b{display:block;font-size:26px;line-height:1.1}
.stat small{color:var(--muted)}
.stat.ok b{color:var(--accent)} .stat.bad b{color:var(--danger)} .stat.warn b{color:var(--warn)}
dl{display:grid;grid-template-columns:110px 1fr;gap:8px 14px;margin:0}
dt{color:var(--muted)} dd{margin:0;word-break:break-word}
.preview{width:100%;height:320px;border:1px solid var(--border);border-radius:12px;background:#fff}
.alert{border-radius:12px;padding:12px 14px;margin-bottom:12px;border:1px solid}
.alert.err{background:rgba(239,68,68,.1);border-color:rgba(239,68,68,.4);color:var(--danger)}
.alert.warn{background:rgba(245,158,11,.1);border-color:rgba(245,158,11,.4);color:var(--warn)}
.actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.btn{appearance:none;border:0;border-radius:10px;padding:12px 20px;font-weight:600;font-size:15px;font-family:inherit;cursor:pointer;
  text-decoration:none;display:inline-flex;gap:8px;align-items:center}
.btn.primary{background:var(--accent);color:#04140a}
.btn.primary:hover{background:var(--accent2);color:#fff}
.btn.ghost{background:transparent;color:var(--text);border:1px solid var(--border)}
.btn.ghost:hover{background:var(--card2)}
.btn[disabled]{opacity:.45;cursor:not-allowed}
h2{font-size:15px;margin:0 0 12px;text-transform:uppercase;letter-spacing:.08em;color:var(--muted)}
.progress{height:12px;background:var(--card2);border:1px solid var(--border);border-radius:99px;overflow:hidden}
.progress>div{height:100%;width:0;background:linear-gradient(90deg,var(--accent2),var(--accent));transition:width .25s}
.pmeta{display:flex;justify-content:space-between;margin:8px 0 0;color:var(--muted);font-size:14px}
.log{max-height:380px;overflow:auto;font:13px/1.7 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;margin-top:14px}
.row{padding:3px 0;border-bottom:1px dashed var(--border)}
.row.ok:before{content:"\2713  ";color:var(--accent)}
.row.fail:before{content:"\2717  ";color:var(--danger)}
.row.wait{color:var(--warn)}
.row.wait:before{content:"\23F3  "}
footer{margin-top:auto;padding-top:20px;color:var(--muted);font-size:13px;text-align:center}
footer .r{color:var(--danger)} footer .g{color:var(--accent)}
@media (max-width:520px){ dl{grid-template-columns:1fr} }
</style>
</head>
<body>
<div class="wrap">
<header>
CSS;
    echo $logo;
    echo '<h1>Camelot Mailer</h1><div class="sub">' . cm_e($title) . '</div></header>' . "\n";
}

function cm_page_end(): void
{
    echo '</div><footer><span class="r">&copy; 2011 &ndash; ' . date('Y') . '</span> '
       . '<span class="g">ITSE#</span> <span class="r">Camelot</span></footer></body></html>';
}

// ------------------------------------------------------------------
// Ucitavanje podataka
// ------------------------------------------------------------------
$sender  = cm_parse_sender(cm_read('sender'));
$subject = trim(str_replace(["\r", "\n"], ' ', cm_read('subject')));
$message = cm_read('message');
$rec     = cm_load_recipients();
$total   = count($rec['list']);

$problems = [];
if ($sender === null)          { $problems[] = 'Sender e-mail is missing or invalid (link/sender.txt).'; }
if ($subject === '')           { $problems[] = 'Subject is empty (link/subject.txt).'; }
if (trim($message) === '')     { $problems[] = 'Message is empty (link/message.txt).'; }
if ($total === 0)              { $problems[] = 'No valid recipients found (link/receiver.txt).'; }

$isSend = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['confirm']);
$backUrl = '../admincp.php?action=mass2';

// ------------------------------------------------------------------
// SLANJE (POST)
// ------------------------------------------------------------------
if ($isSend) {
    if (!cm_same_origin()) {
        http_response_code(403);
        exit('403 Forbidden (origin)');
    }
    if ($problems) {
        http_response_code(400);
        exit('Nothing to send: ' . implode(' ', $problems));
    }

    cm_log('SEND ' . $total);

    @set_time_limit(0);
    ignore_user_abort(true);
    if (!headers_sent()) {
        header('X-Accel-Buffering: no');
        header('Content-Type: text/html; charset=UTF-8');
    }
    while (ob_get_level() > 0) {
        @ob_end_flush();
    }
    ob_implicit_flush(true);

    cm_page_start('Sending in progress');
    echo '<!-- ' . str_repeat(' ', 4096) . ' -->';
    echo '<div class="card"><h2>Progress</h2>'
       . '<div class="progress"><div id="bar"></div></div>'
       . '<div class="pmeta"><span id="cnt">0 / ' . $total . '</span>'
       . '<span><b id="s" style="color:var(--accent)">0</b> sent &middot; '
       . '<b id="f" style="color:var(--danger)">0</b> failed</span></div>'
       . '<div class="log" id="log">';
    echo <<<'JS'
<script>
function cmP(i,t,s,f){
  document.getElementById('bar').style.width=(t?i/t*100:0)+'%';
  document.getElementById('cnt').textContent=i+' / '+t;
  document.getElementById('s').textContent=s;
  document.getElementById('f').textContent=f;
  window.scrollTo(0,document.body.scrollHeight);
}
</script>
JS;
    flush();

    $text    = cm_html_to_text($message);
    $htmlDoc = cm_wrap_html($message);
    $sent = 0;
    $failed = 0;
    $done = 0;
    $inBatch = 0;

    foreach ($rec['list'] as $r) {
        if ($inBatch >= CM_BATCH_SIZE) {
            echo '<div class="row wait">Pause ' . CM_BATCH_SLEEP . 's (anti-flood)&hellip;</div>';
            flush();
            sleep(CM_BATCH_SLEEP);
            $inBatch = 0;
        }

        $ok = cm_send($r['email'], $subject, $htmlDoc, $text, $sender);
        $inBatch++;
        $done++;
        if ($ok) { $sent++; } else { $failed++; }

        echo '<div class="row ' . ($ok ? 'ok' : 'fail') . '">'
           . cm_e($r['email']) . ($ok ? ' &mdash; sent' : ' &mdash; could not be sent') . '</div>'
           . '<script>cmP(' . $done . ',' . $total . ',' . $sent . ',' . $failed . ');</script>';
        flush();
    }

    echo '</div></div>';
    echo '<div class="card"><h2>Finished</h2><div class="grid">'
       . '<div class="stat ok"><b>' . $sent . '</b><small>emails sent</small></div>'
       . '<div class="stat bad"><b>' . $failed . '</b><small>could not be sent</small></div>'
       . '</div><div class="actions" style="margin-top:16px">'
       . '<a class="btn ghost" href="' . cm_e($backUrl) . '">&laquo; Back to admin</a></div></div>';
    cm_page_end();
    exit;
}

// ------------------------------------------------------------------
// PREGLED (GET)
// ------------------------------------------------------------------
cm_log('VIEW');
cm_page_start('Review before sending');

$batches = $total > 0 ? (int)ceil($total / CM_BATCH_SIZE) : 0;
$eta     = max(0, $batches - 1) * CM_BATCH_SLEEP;
$etaText = $eta >= 60 ? floor($eta / 60) . ' min ' . ($eta % 60) . ' s' : $eta . ' s';

foreach ($problems as $p) {
    echo '<div class="alert err">' . cm_e($p) . '</div>';
}
if ($rec['invalid'] > 0 || $rec['dupes'] > 0) {
    echo '<div class="alert warn">Skipped: ' . (int)$rec['invalid'] . ' invalid line(s), '
       . (int)$rec['dupes'] . ' duplicate(s).</div>';
}

echo '<div class="card"><div class="grid">'
   . '<div class="stat ok"><b>' . $total . '</b><small>valid recipients</small></div>'
   . '<div class="stat bad"><b>' . (int)$rec['invalid'] . '</b><small>invalid skipped</small></div>'
   . '<div class="stat warn"><b>' . (int)$rec['dupes'] . '</b><small>duplicates removed</small></div>'
   . '<div class="stat"><b>' . cm_e($etaText) . '</b><small>' . CM_BATCH_SIZE . ' per batch, ' . CM_BATCH_SLEEP . 's pause</small></div>'
   . '</div></div>';

echo '<div class="card"><h2>Message</h2><dl>'
   . '<dt>From</dt><dd>' . ($sender ? cm_e(cm_from_header($sender)) : '&mdash;') . '</dd>'
   . '<dt>Subject</dt><dd>' . ($subject !== '' ? cm_e($subject) : '&mdash;') . '</dd>'
   . '</dl></div>';

echo '<div class="card"><h2>Preview</h2>'
   . '<iframe class="preview" sandbox srcdoc="' . cm_e(cm_wrap_html($message)) . '"></iframe></div>';

echo '<div class="card"><form method="post" class="actions" '
   . 'onsubmit="return confirm(\'Send to ' . $total . ' recipients?\');">'
   . '<input type="hidden" name="confirm" value="1">'
   . '<button class="btn primary" type="submit"' . ($problems ? ' disabled' : '') . '>&#9993; Send to ' . $total . ' recipients</button>'
   . '<a class="btn ghost" href="' . cm_e($backUrl) . '">&laquo; Back to admin</a>'
   . '</form></div>';

cm_page_end();
