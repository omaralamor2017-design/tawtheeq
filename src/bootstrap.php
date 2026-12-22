<?php
declare(strict_types=1);

use Tawtheeq\Store;

if (PHP_VERSION_ID < 80000 || !extension_loaded('pdo_sqlite') || !extension_loaded('mbstring')) {
    http_response_code(500);
    exit('Tawtheeq needs PHP 8.0 or newer with the pdo_sqlite and mbstring extensions.');
}

require_once __DIR__ . '/Store.php';
require_once __DIR__ . '/Qr.php';
require_once __DIR__ . '/Template.php';
require_once __DIR__ . '/strings.php';

const DATA_DIR = __DIR__ . '/../data';

/**
 * The database gets a random file name, and the setup key lives in a .php file
 * that prints nothing, so neither leaks on servers that ignore .htaccess.
 *
 * @return array{db: string, setup_key: string}
 */
function config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    $file = DATA_DIR . '/config.php';
    if (!is_file($file)) {
        $new = ['db' => 'tawtheeq-' . bin2hex(random_bytes(12)) . '.sqlite', 'setup_key' => bin2hex(random_bytes(8))];
        // Mode "x" fails if another request created the file first.
        $h = @fopen($file, 'x');
        if ($h !== false) {
            fwrite($h, "<?php\nreturn " . var_export($new, true) . ";\n");
            fclose($h);
        } elseif (!is_file($file)) {
            http_response_code(500);
            exit('Tawtheeq cannot write to its data folder. Make the "data" folder writable and reload.');
        }
    }
    return $config = require $file;
}

function store(): Store
{
    static $store = null;
    return $store ??= new Store(DATA_DIR . '/' . config()['db']);
}

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return ($_SERVER['HTTPS'] ?? 'off') !== 'off' && ($_SERVER['HTTPS'] ?? '') !== ''
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/** Address of this installation as the browser sees it. Used once, to prefill setup. */
function detected_url(): string
{
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir . '/';
}

function verify_url(string $code): string
{
    return rtrim(store()->setting('base_url'), '/') . '/?c=' . $code;
}

function send_headers(): void
{
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'none'; style-src 'self' 'unsafe-inline'; font-src 'self'; "
        . "img-src 'self' data:; script-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

/** @param string $body trusted HTML */
function page(string $title, string $body, string $class = ''): never
{
    send_headers();
    $lang = lang();
    $dir = $lang === 'ar' ? 'rtl' : 'ltr';
    $accent = accent();
    echo "<!doctype html>\n<html lang=\"$lang\" dir=\"$dir\"><head><meta charset=\"utf-8\">"
        . '<meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">'
        . '<title>' . e($title) . '</title><link rel="stylesheet" href="assets/style.css">'
        . "<style>:root{--accent:$accent}</style></head><body class=\"" . e($class) . "\">$body</body></html>";
    exit;
}

function accent(): string
{
    $c = store()->setting('accent', '#8c1c2e');
    return preg_match('/^#[0-9a-f]{6}$/i', $c) ? $c : '#8c1c2e';
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function show_date(string $iso, string $lang): string
{
    [$y, $m, $d] = array_map('intval', explode('-', $iso));
    return $d . ' ' . MONTHS[$lang][$m - 1] . ' ' . $y;
}

/** Arabic counts hours differently for 1, 2, 3-10 and 11 upwards. */
function show_hours(int $n, string $lang): string
{
    if ($lang === 'en') {
        return $n . ($n === 1 ? ' training hour' : ' training hours');
    }
    return match (true) {
        $n === 1 => 'ساعة تدريبية واحدة',
        $n === 2 => 'ساعتين تدريبيتين',
        $n % 100 >= 3 && $n % 100 <= 10 => $n . ' ساعات تدريبية',
        default => $n . ' ساعة تدريبية',
    };
}
