<?php
declare(strict_types=1);

// Run with: php tests/run.php
if (PHP_SAPI !== 'cli') {
    exit;
}

use Tawtheeq\Qr;
use Tawtheeq\Store;
use Tawtheeq\Template;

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

$png = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
check('accepts a real PNG', Template::image($png) === $png);
check('rejects SVG', Template::image('data:image/svg+xml;base64,' . base64_encode('<svg/>')) === null);
check('rejects a file that only claims to be PNG', Template::image('data:image/png;base64,' . base64_encode('<script>')) === null);
$layout = Template::layout((string) json_encode(['orient' => 'x', 'items' => [
    ['type' => 'name', 'x' => -5, 'y' => 500, 'w' => 50, 'size' => 900, 'color' => 'red;}', 'font' => 'evil', 'align' => 'x', 'extra' => 1],
    ['type' => 'text', 'x' => 1, 'y' => 1, 'w' => 9, 'text' => '{title} <b>'], ['type' => 'sign', 'x' => 1, 'y' => 1, 'w' => 9, 'img' => $png],
]]));
check('layout values are clamped and cleaned', $layout['items'][0] == ['type' => 'name', 'x' => 0, 'y' => 98, 'w' => 50, 'size' => 90, 'color' => '#1d2433', 'font' => 'plex', 'align' => 'center', 'bold' => false]);
check('rejects unknown element types', Template::layout('{"items":[{"type":"script"}]}') === null);
$tid = $s->saveTemplate(null, 'قالب', $png, $layout);
$s->setCourseTemplate($id, $tid);
$html = Template::html($s->template($tid), ['name' => 'أ', 'title' => '<i>', 'hours' => '', 'date' => '', 'trainer' => '', 'org' => '', 'code' => '', 'qr' => ''], 'ar');
check('placeholders are filled and escaped', str_contains($html, '&lt;i&gt; &lt;b&gt;'));
$s->deleteTemplate($tid);
check('deleting a template resets its courses', $s->course($id)['template_id'] === null);
$s->setCourseTemplate($id, 999);
check('a missing template is ignored', $s->course($id)['template_id'] === null);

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
