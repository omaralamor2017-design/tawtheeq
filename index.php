<?php
declare(strict_types=1);

use Tawtheeq\Store;

require __DIR__ . '/src/bootstrap.php';

$org = store()->setting('org');
if ($org === '') {
    http_response_code(503);
    page(t('verify_title'), '<main class="verify"><p>' . e(t('not_ready')) . '</p></main>');
}

$input = is_string($_GET['c'] ?? null) ? mb_substr($_GET['c'], 0, 60) : '';
$other = lang() === 'ar' ? ['en', 'English'] : ['ar', 'العربية'];
$logo = store()->setting('logo');
$result = '';

if ($input !== '') {
    $c = store()->find($input);
    if ($c === null) {
        http_response_code(404);
        $result = '<section class="result missing" role="status"><h2>' . e(t('missing')) . '</h2><p>' . e(t('missing_text')) . '</p></section>';
    } else {
        $revoked = $c['revoked_at'] !== null;
        $rows = ['name' => $c['name'], 'course' => $c['title']];
        if ($c['hours'] > 0) {
            $rows['duration'] = show_hours((int) $c['hours'], lang());
        }
        $rows['completed_on'] = show_date($c['completed_on'], lang());
        if ($c['trainer'] !== '') {
            $rows['trainer'] = $c['trainer'];
        }
        $dl = '';
        foreach ($rows as $k => $v) {
            $dl .= '<div><dt>' . e(t($k)) . '</dt><dd><bdi>' . e($v) . '</bdi></dd></div>';
        }
        $result = '<section class="result ' . ($revoked ? 'revoked' : 'valid') . '" role="status"><h2>'
            . e(t($revoked ? 'revoked' : 'valid')) . '</h2><p>'
            . ($revoked ? e(t('revoked_text')) : e(t('valid_text')) . ' <bdi>' . e($org) . '</bdi>. ' . e(t('compare')))
            . "</p><dl>$dl</dl>"
            . ($revoked ? '' : '<a class="button" href="certificate.php?c=' . e($c['code']) . '">' . e(t('open_certificate')) . '</a>')
            . '</section>';
    }
}

page(t('verify_title') . ' | ' . $org, '<header class="top"><span class="org">'
    . ($logo !== '' ? '<img src="' . e($logo) . '" alt="">' : '') . '<bdi>' . e($org) . '</bdi></span>'
    . '<a href="?lang=' . $other[0] . ($input !== '' ? '&amp;c=' . e(rawurlencode($input)) : '') . '" lang="' . $other[0] . '">' . $other[1] . '</a></header>'
    . '<main class="verify">' . $result . '<form method="get" action="./"><h1>' . e(t('verify_title')) . '</h1><p>' . e(t('verify_intro')) . '</p>'
    . '<label for="c">' . e(t('code')) . '</label><div class="inline"><input id="c" name="c" dir="ltr" required maxlength="60" autocomplete="off" '
    . 'autocapitalize="characters" spellcheck="false" placeholder="XXXX-XXXX-XXXX" value="' . e(strlen(Store::normalizeCode($input)) === Store::CODE_LENGTH ? Store::formatCode(Store::normalizeCode($input)) : $input) . '">'
    . '<button>' . e(t('verify')) . '</button></div></form></main>');
