<?php
declare(strict_types=1);

use Tawtheeq\Qr;
use Tawtheeq\Store;
use Tawtheeq\Template;

require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/session.php';

$list = [];
if (isset($_GET['course'])) {
    require_login();
    $course = store()->course((int) $_GET['course']);
    foreach ($course === null ? [] : store()->certificates((int) $course['id']) as $c) {
        if ($c['revoked_at'] === null) {
            $list[] = $c + $course;
        }
    }
} elseif (is_string($_GET['c'] ?? null)) {
    $c = store()->find($_GET['c']);
    if ($c !== null && $c['revoked_at'] === null) {
        $list[] = $c;
    } else {
        redirect('./?c=' . rawurlencode($_GET['c']));
    }
}
if ($list === []) {
    http_response_code(404);
    page(t('print'), '<main class="verify"><p>' . e(t('nothing_to_print')) . '</p><a href="admin.php">' . e(t('back')) . '</a></main>');
}

$text = [
    'ar' => ['heading' => 'شهادة إتمام', 'to' => 'تُمنح هذه الشهادة إلى', 'for' => 'لإتمام دورة', 'over' => 'بواقع', 'date' => 'بتاريخ', 'trainer' => 'المدرّب', 'scan' => 'امسح الرمز للتحقق من الشهادة'],
    'en' => ['heading' => 'Certificate of Completion', 'to' => 'This certificate is awarded to', 'for' => 'for completing', 'over' => '', 'date' => 'on', 'trainer' => 'Trainer', 'scan' => 'Scan to verify this certificate'],
];
$org = store()->setting('org');
$logo = store()->setting('logo');
$signer = store()->setting('signer');
$role = store()->setting('signer_role');

// Every certificate on one page belongs to one course, so they share a template.
$template = $list[0]['template_id'] ? store()->template((int) $list[0]['template_id']) : null;

$html = ($template !== null ? Template::css($template) : '') . '<div class="toolbar"><button type="button" data-print>' . e(t('print')) . '</button><p>' . e(t('print_hint')) . '</p></div><main>';
foreach ($list as $c) {
    $l = $c['lang'];
    if ($template !== null) {
        $html .= Template::html($template, [
            'name' => $c['name'], 'title' => $c['title'], 'hours' => $c['hours'] > 0 ? show_hours((int) $c['hours'], $l) : '',
            'date' => show_date($c['completed_on'], $l), 'trainer' => $c['trainer'], 'org' => $org,
            'code' => Store::formatCode($c['code']), 'qr' => Qr::svg(verify_url($c['code'])),
        ], $l);
        continue;
    }
    $s = $text[$l];
    // Long names step down in size instead of wrapping over the text below.
    $len = mb_strlen($c['name']);
    $size = $len > 70 ? 'xs' : ($len > 45 ? 's' : ($len > 28 ? 'm' : 'l'));
    $html .= '<article class="certificate" lang="' . $l . '" dir="' . ($l === 'ar' ? 'rtl' : 'ltr') . '"><div class="band" aria-hidden="true"></div><div class="body">'
        . '<p class="issuer">' . ($logo !== '' ? '<img src="' . e($logo) . '" alt="">' : '') . '<bdi>' . e($org) . '</bdi></p>'
        . '<h1>' . $s['heading'] . '</h1><p class="to">' . $s['to'] . '</p><p class="name ' . $size . '"><bdi>' . e($c['name']) . '</bdi></p>'
        . '<p class="for">' . $s['for'] . '</p><p class="title' . (mb_strlen($c['title']) > 60 ? ' long' : '') . '"><bdi>' . e($c['title']) . '</bdi></p><p class="when">'
        . ($c['hours'] > 0 ? trim($s['over'] . ' ' . show_hours((int) $c['hours'], $l)) . ($l === 'ar' ? '، ' : ', ') : '')
        . $s['date'] . ' ' . e(show_date($c['completed_on'], $l)) . '</p>'
        . '<footer><div class="sign">' . ($c['trainer'] !== '' ? '<strong><bdi>' . e($c['trainer']) . '</bdi></strong><span>' . $s['trainer'] . '</span>' : '') . '</div>'
        . '<div class="sign">' . ($signer !== '' ? '<strong><bdi>' . e($signer) . '</bdi></strong><span><bdi>' . e($role) . '</bdi></span>' : '') . '</div>'
        . '<div class="check"><div>' . $s['scan'] . '<b dir="ltr">' . e(Store::formatCode($c['code'])) . '</b></div>' . Qr::svg(verify_url($c['code']), $s['scan']) . '</div></footer>'
        . '</div></article>';
}
page(count($list) === 1 ? $list[0]['name'] . ' - ' . $list[0]['title'] : $list[0]['title'], $html . '</main><script src="assets/editor.js"></script><script src="assets/app.js"></script>', 'sheet');
