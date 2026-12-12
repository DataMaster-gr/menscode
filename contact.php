<?php
/**
 * MEN'S CODE: contact form endpoint.
 *
 * Receives the form from js/site.js and sends it straight away as an e-mail over SMTP.
 * Nothing is stored: no database, no files with messages, no cron.
 *
 *   GET  contact.php  -> { "ok": true, "token": "..." }   signed start time (minimum fill time check)
 *   POST contact.php  -> { "ok": true, "message": "..." }
 *                     or { "ok": false, "error": { "code", "message", "fields" } }
 *
 * Settings (SMTP account, recipient, secret) are NOT in this file and NOT in the repository.
 * They live in menscode-config.php one level ABOVE the web root (see config.example.php and the README).
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

const MIN_FILL_SECONDS = 3;        // faster than this is a bot
const MAX_TOKEN_AGE    = 7200;     // a form left open for 2 hours needs a page refresh
const RATE_MAX         = 5;        // at most 5 messages ...
const RATE_WINDOW      = 600;      // ... per 10 minutes per IP

function reply(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail(int $status, string $code, string $message, array $fields = []): never
{
    $err = ['code' => $code, 'message' => $message];
    if ($fields) {
        $err['fields'] = $fields;
    }
    reply($status, ['ok' => false, 'error' => $err]);
}

/* ---------- Settings, kept outside the web root and outside git ---------- */
function load_config(): array
{
    $candidates = array_filter([
        getenv('MENSCODE_CONFIG') ?: null,            // optional explicit path
        dirname(__DIR__) . '/menscode-config.php',    // recommended: one level above the web root
        __DIR__ . '/menscode-config.php',             // fallback only (git-ignored); PHP files are never shown as text
    ]);
    foreach ($candidates as $path) {
        if (@is_file($path) && @is_readable($path)) {
            $cfg = require $path;
            if (is_array($cfg)) {
                return $cfg;
            }
        }
    }
    error_log('[contact.php] menscode-config.php not found');
    fail(503, 'not_configured', 'Η φόρμα δεν είναι διαθέσιμη αυτή τη στιγμή. Δοκίμασε ξανά αργότερα.');
}

$cfg = load_config();
foreach (['smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'from_email', 'to_email', 'secret'] as $k) {
    // empty, or still the placeholder from config.example.php
    if (empty($cfg[$k]) || str_starts_with((string) $cfg[$k], 'CHANGE-ME')) {
        error_log('[contact.php] missing setting: ' . $k);
        fail(503, 'not_configured', 'Η φόρμα δεν είναι διαθέσιμη αυτή τη στιγμή. Δοκίμασε ξανά αργότερα.');
    }
}
if (strlen((string) $cfg['secret']) < 32) {
    error_log('[contact.php] secret too short: use at least 32 random characters');
    fail(503, 'not_configured', 'Η φόρμα δεν είναι διαθέσιμη αυτή τη στιγμή. Δοκίμασε ξανά αργότερα.');
}

/* ---------- Same-site only: a browser on another site cannot post here ---------- */
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    $allowed = $cfg['allowed_origins'] ?? [];
    $host = parse_url($origin, PHP_URL_HOST) ?: '';
    $self = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
    if ($host !== $self && !in_array(rtrim($origin, '/'), $allowed, true)) {
        fail(403, 'forbidden_origin', 'Μη επιτρεπτή προέλευση αιτήματος.');
    }
}

/* ---------- Signed start time ---------- */
function make_token(string $secret): string
{
    $t = (string) time();
    return $t . '.' . hash_hmac('sha256', $t, $secret);
}

function token_age(string $token, string $secret): ?int
{
    if (!preg_match('/^(\d{9,11})\.([a-f0-9]{64})$/', $token, $m)) {
        return null;
    }
    if (!hash_equals(hash_hmac('sha256', $m[1], $secret), $m[2])) {
        return null;
    }
    return time() - (int) $m[1];
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'GET') {
    reply(200, ['ok' => true, 'token' => make_token((string) $cfg['secret'])]);
}
if ($method !== 'POST') {
    header('Allow: GET, POST');
    fail(405, 'method_not_allowed', 'Μη επιτρεπτή μέθοδος.');
}

/* ---------- Read the body: JSON (from site.js) or a normal form post ---------- */
$raw = file_get_contents('php://input', false, null, 0, 65536) ?: '';
$in = [];
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $in = json_decode($raw, true);
    if (!is_array($in)) {
        fail(400, 'bad_request', 'Μη έγκυρο αίτημα.');
    }
} else {
    $in = $_POST;
}
$str = static function ($v): string {
    return is_scalar($v) ? trim((string) $v) : '';
};

/* Honeypot: people never see this field. Pretend success so the bot moves on. */
if ($str($in['website'] ?? '') !== '') {
    reply(200, ['ok' => true, 'message' => 'OK']);
}

/* Minimum fill time, with a signed token from the GET above */
$age = token_age($str($in['token'] ?? ''), (string) $cfg['secret']);
if ($age === null || $age > MAX_TOKEN_AGE) {
    fail(400, 'expired', 'Η φόρμα έληξε. Ανανέωσε τη σελίδα και δοκίμασε ξανά.');
}
if ($age < MIN_FILL_SECONDS) {
    fail(429, 'too_fast', 'Δοκίμασε ξανά σε λίγα δευτερόλεπτα.');
}

/* ---------- Validation ---------- */
$name    = preg_replace('/\s+/u', ' ', $str($in['name'] ?? ''));
$email   = $str($in['email'] ?? '');
$phone   = $str($in['phone'] ?? '');
$message = str_replace(["\r\n", "\r"], "\n", $str($in['message'] ?? ''));
$consent = in_array($in['consent'] ?? null, [true, 1, '1', 'true', 'on', 'yes'], true);

$fields = [];
if (!mb_check_encoding($name . $email . $phone . $message, 'UTF-8')) {
    fail(400, 'bad_request', 'Μη έγκυρο αίτημα.');
}
$nameLen = mb_strlen($name);
if ($nameLen < 2 || $nameLen > 100 || preg_match('/[\x00-\x1F\x7F<>]/u', $name)) {
    $fields['name'] = 'Συμπλήρωσε το ονοματεπώνυμό σου.';
}
if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $email)) {
    $fields['email'] = 'Συμπλήρωσε ένα έγκυρο email.';
}
if ($phone !== '' && (mb_strlen($phone) > 30 || !preg_match('/^[0-9+()\-.\s]{6,30}$/', $phone))) {
    $fields['phone'] = 'Το τηλέφωνο δεν φαίνεται σωστό.';
}
if (mb_strlen($message) > 5000) {
    $fields['message'] = 'Το μήνυμα είναι πολύ μεγάλο (έως 5.000 χαρακτήρες).';
}
if (preg_match_all('~https?://~i', $message) > 3) {
    $fields['message'] = 'Το μήνυμα έχει πάρα πολλούς συνδέσμους.';
}
if (!$consent) {
    $fields['consent'] = 'Χρειάζεται να αποδεχτείς την Πολιτική Απορρήτου.';
}
if ($fields) {
    fail(422, 'validation_failed', 'Έλεγξε τα στοιχεία της φόρμας και δοκίμασε ξανά.', $fields);
}

/* ---------- Rate limit: timestamps only, under a hash of the IP, in the server's temp folder ---------- */
function rate_limited(string $secret): bool
{
    // The server's temp folder, or, where the host's open_basedir allows only the web root,
    // a dot-folder next to this file (.htaccess keeps it from being served).
    $dir = null;
    foreach ([rtrim(sys_get_temp_dir(), '/\\') . '/menscode-rl', __DIR__ . '/.menscode-rl'] as $try) {
        if ((@is_dir($try) || @mkdir($try, 0700, true) || @is_dir($try)) && @is_writable($try)) {
            $dir = $try;
            break;
        }
    }
    if ($dir === null) {
        error_log('[contact.php] no writable folder for the rate limit');
        return false;   // never block real people because of a server folder problem
    }
    $ip   = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $file = $dir . '/' . hash_hmac('sha256', $ip, $secret);
    $now  = time();
    $fh = @fopen($file, 'c+');
    if (!$fh) {
        return false;
    }
    flock($fh, LOCK_EX);
    $hits = array_filter(
        array_map('intval', explode(',', stream_get_contents($fh) ?: '')),
        static fn (int $t) => $t > $now - RATE_WINDOW
    );
    $blocked = count($hits) >= RATE_MAX;
    if (!$blocked) {
        $hits[] = $now;
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, implode(',', $hits));
    flock($fh, LOCK_UN);
    fclose($fh);

    if (mt_rand(1, 50) === 1) {   // now and then, delete files older than the window
        foreach (glob($dir . '/*') ?: [] as $old) {
            if (@filemtime($old) < $now - RATE_WINDOW) {
                @unlink($old);
            }
        }
    }
    return $blocked;
}

if (rate_limited((string) $cfg['secret'])) {
    fail(429, 'rate_limited', 'Πολλές προσπάθειες σε λίγο χρόνο. Δοκίμασε ξανά σε λίγα λεπτά.');
}

/* ---------- Build the e-mail (UTF-8) ---------- */
function enc_header(string $s): string
{
    // folded into encoded words of at most 75 characters (RFC 2047)
    return preg_match('/[^\x20-\x7E]/', $s) ? mb_encode_mimeheader($s, 'UTF-8', 'B', "\r\n") : $s;
}

function enc_name(string $s): string
{
    // a display name in an address header: encoded word if not ASCII, quoted otherwise
    return preg_match('/[^\x20-\x7E]/', $s) ? enc_header($s) : '"' . addcslashes($s, "\"\\") . '"';
}

$site     = (string) ($cfg['site_name'] ?? "MEN'S CODE");
$subject  = ($cfg['subject'] ?? 'Νέο μήνυμα από τη φόρμα') . ': ' . $name;
$fromName = (string) ($cfg['from_name'] ?? $site);
$page     = $str($in['page_url'] ?? '');
$text = "Νέο μήνυμα από τη φόρμα επικοινωνίας του ιστότοπου {$site}.\n\n"
      . "Ονοματεπώνυμο: {$name}\n"
      . "Email: {$email}\n"
      . 'Τηλέφωνο: ' . ($phone !== '' ? $phone : '-') . "\n"
      . "Αποδοχή Πολιτικής Απορρήτου: ναι\n"
      . 'Ημερομηνία: ' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Athens')))->format('d/m/Y H:i') . "\n"
      . ($page !== '' && filter_var($page, FILTER_VALIDATE_URL) ? "Σελίδα: {$page}\n" : '')
      . "\nΜήνυμα:\n" . ($message !== '' ? $message : '-') . "\n\n"
      . "--\nΑπάντησε σε αυτό το email για να απαντήσεις απευθείας στον αποστολέα.\n";

$fromDomain = substr(strrchr((string) $cfg['from_email'], '@') ?: '@localhost', 1);
$headers = [
    'Date: ' . date(DATE_RFC2822),
    'From: ' . enc_name($fromName) . ' <' . $cfg['from_email'] . '>',
    'To: <' . $cfg['to_email'] . '>',
    'Reply-To: ' . enc_name($name) . ' <' . $email . '>',
    'Subject: ' . enc_header($subject),
    'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $fromDomain . '>',
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: base64',
    'Auto-Submitted: auto-generated',
    'X-Mailer: menscode-contact',
];
$data = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($text), 76, "\r\n");

/* ---------- Minimal SMTP client: SSL (465) or STARTTLS (587), AUTH LOGIN ---------- */
final class Smtp
{
    /** @var resource */
    private $s;

    public function __construct(string $host, int $port, string $secure, int $timeout = 15)
    {
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
        $proto = $secure === 'ssl' ? 'ssl://' : 'tcp://';
        $s = @stream_socket_client($proto . $host . ':' . $port, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $ctx);
        if (!$s) {
            throw new RuntimeException("connect failed: $errstr ($errno)");
        }
        stream_set_timeout($s, $timeout);
        $this->s = $s;
        $this->expect(220);
        $ehlo = $_SERVER['SERVER_NAME'] ?? 'localhost';
        $this->cmd('EHLO ' . $ehlo, 250);
        if ($secure === 'tls') {
            $this->cmd('STARTTLS', 220);
            if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('STARTTLS failed');
            }
            $this->cmd('EHLO ' . $ehlo, 250);
        }
    }

    public function auth(string $user, string $pass): void
    {
        $this->cmd('AUTH LOGIN', 334);
        $this->cmd(base64_encode($user), 334);
        $this->cmd(base64_encode($pass), 235, true);
    }

    public function send(string $from, string $to, string $data): void
    {
        $this->cmd('MAIL FROM:<' . $from . '>', 250);
        $this->cmd('RCPT TO:<' . $to . '>', [250, 251]);
        $this->cmd('DATA', 354);
        // dot-stuffing: a line that starts with "." gets an extra "."
        $data = preg_replace('/^\./m', '..', $data);
        $this->cmd($data . "\r\n.", 250);
        $this->cmd('QUIT', 221);
    }

    private function cmd(string $line, $want, bool $secret = false): void
    {
        fwrite($this->s, $line . "\r\n");
        $this->expect($want, $secret ? '***' : strtok($line, "\r\n"));
    }

    private function expect($want, string $after = 'greeting'): void
    {
        $resp = '';
        while (($l = fgets($this->s, 515)) !== false) {
            $resp .= $l;
            if (strlen($l) < 4 || $l[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($resp, 0, 3);
        if (!in_array($code, (array) $want, true)) {
            throw new RuntimeException('SMTP ' . substr($after, 0, 20) . ' -> ' . trim($resp));
        }
    }
}

try {
    $secure = strtolower((string) ($cfg['smtp_secure'] ?? ((int) $cfg['smtp_port'] === 465 ? 'ssl' : 'tls')));
    $smtp = new Smtp((string) $cfg['smtp_host'], (int) $cfg['smtp_port'], $secure);
    $smtp->auth((string) $cfg['smtp_user'], (string) $cfg['smtp_pass']);
    $smtp->send((string) $cfg['from_email'], (string) $cfg['to_email'], $data);
} catch (Throwable $e) {
    error_log('[contact.php] send failed: ' . $e->getMessage());   // no visitor data in the log
    fail(502, 'send_failed', 'Κάτι πήγε στραβά και το μήνυμα δεν στάλθηκε. Δοκίμασε ξανά σε λίγο.');
}

reply(200, ['ok' => true, 'message' => 'Ευχαριστώ! Το μήνυμά σου στάλθηκε. Θα επικοινωνήσω μαζί σου σύντομα για να κανονίσουμε τη δωρεάν γνωριμία.']);
