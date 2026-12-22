<?php
declare(strict_types=1);

// Run with: php tests/run.php
if (PHP_SAPI !== 'cli') {
    exit;
}

use Tawtheeq\Qr;
use Tawtheeq\Store;

require __DIR__ . '/../src/bootstrap.php';

$failed = 0;
function check(string $what, bool $ok): void
{
    global $failed;
    echo $ok ? '  ok    ' : '  FAIL  ', $what, PHP_EOL;
    $failed += $ok ? 0 : 1;
}

$s = new Store(':memory:');
$id = $s->addCourse('التصميم الجرافيكي', 30, '2026-12-01', 'مدرّب', 'ar');

$r = $s->issue($id, "سارة أحمد\r\n\n  محمد   علي \nسارة أحمد\n");
check('issues one certificate per unique name', $r === ['issued' => 2, 'skipped' => 1]);
$certs = $s->certificates($id);
check('collapses extra spaces in names', $certs[1]['name'] === 'محمد علي');
check('issuing the same list again adds nothing', $s->issue($id, "سارة أحمد\nمحمد علي")['issued'] === 0);

$code = $certs[0]['code'];
check('code uses the unambiguous alphabet', strlen($code) === 12 && strspn($code, Store::ALPHABET) === 12);
check('finds a code typed with dashes and lower case', ($s->find(strtolower(Store::formatCode($code)))['name'] ?? '') === 'سارة أحمد');
check('converts Arabic and Persian digits', Store::normalizeCode('ab٢٣-۴۵') === 'AB2345');
check('unknown code returns null', $s->find('AAAA-AAAA-AAAA') === null);
check('SQL in a code is harmless', $s->find("' OR 1=1 --") === null);

$s->setRevoked((int) $certs[0]['id'], true);
check('revoked certificate is marked', $s->find($code)['revoked_at'] !== null);
check('a revoked name can be issued again', $s->issue($id, 'سارة أحمد')['issued'] === 1);
$s->setRevoked((int) $certs[0]['id'], false);
check('restored certificate is valid', $s->find($code)['revoked_at'] === null);

try {
    $s->issue($id, implode("\n", range(1, 501)));
    check('rejects more than 500 names', false);
} catch (LengthException) {
    check('rejects more than 500 names', true);
}

for ($i = 0; $i < 8; $i++) {
    $s->recordFailure('10.0.0.1');
}
check('blocks after 8 failed logins', $s->loginBlocked('10.0.0.1'));
check('does not block other addresses', !$s->loginBlocked('10.0.0.2'));

check('Arabic hours: 2', show_hours(2, 'ar') === 'ساعتين تدريبيتين');
check('Arabic hours: 5', show_hours(5, 'ar') === '5 ساعات تدريبية');
check('Arabic hours: 30', show_hours(30, 'ar') === '30 ساعة تدريبية');
check('Arabic hours: 105', show_hours(105, 'ar') === '105 ساعات تدريبية');

check('QR version 1 is 21 modules', count(Qr::matrix('HELLO')) === 21);
check('QR version 10 is 57 modules', count(Qr::matrix(str_repeat('a', 213))) === 57);
try {
    Qr::matrix(str_repeat('a', 214));
    check('QR rejects text that is too long', false);
} catch (LengthException) {
    check('QR rejects text that is too long', true);
}

echo $failed === 0 ? "All checks passed.\n" : "$failed failed.\n";
exit($failed === 0 ? 0 : 1);
