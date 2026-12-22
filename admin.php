<?php
declare(strict_types=1);

use Tawtheeq\Qr;
use Tawtheeq\Store;
use Tawtheeq\Template;

require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/session.php';

$post = static fn (string $k): string => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? $post('action') : '';
$error = '';
if ($action !== '' && !csrf_ok()) {
    $action = '';
    $error = t('expired');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST === []) {
    $error = t('too_big'); // PHP drops the whole form when it exceeds post_max_size
}
$isSetUp = store()->setting('password') !== '';
$ip = $_SERVER['REMOTE_ADDR'] ?? '';

function field(string $name, string $label, string $value = '', string $attrs = '', string $hint = ''): string
{
    return '<p class="field"><label for="' . $name . '">' . e($label) . '</label><input id="' . $name . '" name="' . $name . '" value="' . e($value) . '" ' . $attrs . '>'
        . ($hint !== '' ? '<small>' . e($hint) . '</small>' : '') . '</p>';
}

function template_select(int $selected = 0): string
{
    $html = '<option value="0">' . e(t('default_design')) . '</option>';
    foreach (store()->templates() as $x) {
        $html .= '<option value="' . (int) $x['id'] . '"' . ((int) $x['id'] === $selected ? ' selected' : '') . '>' . e($x['name']) . '</option>';
    }
    return '<select id="template" name="template">' . $html . '</select>';
}

function admin_page(string $title, string $body, string $error = '', string $class = ''): never
{
    $other = lang() === 'ar' ? ['en', 'English'] : ['ar', 'العربية'];
    $nav = logged_in() ? '<nav><a href="admin.php">' . e(t('courses')) . '</a><a href="admin.php?p=templates">' . e(t('templates')) . '</a><a href="admin.php?p=settings">' . e(t('settings')) . '</a>'
        . '<form method="post" action="admin.php">' . csrf_field() . '<button class="link" name="action" value="logout">' . e(t('sign_out')) . '</button></form></nav>' : '';
    $flash = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    page($title, '<header class="top"><span class="org"><bdi>' . e(store()->setting('org', 'Tawtheeq')) . '</bdi></span>' . $nav
        . '<a href="admin.php?lang=' . $other[0] . '" lang="' . $other[0] . '">' . $other[1] . '</a></header><main class="admin' . $class . '"><h1><bdi>' . e($title) . '</bdi></h1>'
        . ($error !== '' ? '<p class="notice bad" role="alert">' . e($error) . '</p>' : '')
        . ($flash !== '' ? '<p class="notice" role="status">' . e($flash) . '</p>' : '') . $body . '</main>');
}

function valid_url(string $url): bool
{
    return (bool) preg_match('#^https?://[^\s/]+#i', $url) && strlen($url) <= 180;
}

// First-time setup
if (!$isSetUp) {
    if ($action === 'setup') {
        if (store()->loginBlocked($ip)) {
            $error = t('blocked');
        } elseif (!hash_equals(config()['setup_key'], $post('setup_key'))) {
            store()->recordFailure($ip);
            $error = t('bad_key');
        } elseif (mb_strlen((string) $_POST['password']) < 10) {
            $error = t('password_short');
        } elseif (!valid_url($post('base_url'))) {
            $error = t('bad_url');
        } elseif ($post('org') !== '') {
            store()->saveSetting('org', $post('org'));
            store()->saveSetting('base_url', $post('base_url'));
            store()->saveSetting('password', password_hash((string) $_POST['password'], PASSWORD_DEFAULT));
            log_in();
            redirect('admin.php');
        }
    }
    admin_page(t('setup'), '<form method="post" class="card">' . csrf_field() . '<p>' . e(t('setup_intro')) . '</p>'
        . field('setup_key', t('setup_key'), '', 'required dir="ltr" autocomplete="off"')
        . field('org', t('org'), $post('org'), 'required maxlength="120"')
        . field('base_url', t('base_url'), $post('base_url') ?: detected_url(), 'required type="url" dir="ltr"', t('base_url_hint'))
        . field('password', t('password'), '', 'required type="password" minlength="10" autocomplete="new-password"', t('password_short'))
        . '<button name="action" value="setup">' . e(t('finish')) . '</button></form>', $error);
}

// Sign-in
if (!logged_in()) {
    if ($action === 'login') {
        if (store()->loginBlocked($ip)) {
            $error = t('blocked');
        } elseif (password_verify((string) ($_POST['password'] ?? ''), store()->setting('password'))) {
            log_in();
            redirect('admin.php');
        } else {
            store()->recordFailure($ip);
            $error = t('bad_login');
        }
    }
    admin_page(t('login'), '<form method="post" class="card">' . csrf_field()
        . field('password', t('password'), '', 'required type="password" autocomplete="current-password"')
        . '<button name="action" value="login">' . e(t('sign_in')) . '</button></form>', $error);
}

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    redirect('admin.php');
}

if ($action === 'add_course') {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $post('completed_on'));
    if ($post('title') !== '' && $date !== false && $date->format('Y-m-d') === $post('completed_on')) {
        $id = store()->addCourse(mb_substr($post('title'), 0, 160), min(9999, (int) $post('hours')), $post('completed_on'), mb_substr($post('trainer'), 0, 120), $post('lang'));
        store()->setCourseTemplate($id, (int) $post('template'));
        redirect('admin.php?course=' . $id);
    }
    $error = t('bad_course');
}

if ($action === 'settings') {
    $logo = null;
    $file = $_FILES['logo'] ?? null;
    if (is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $info = $file['error'] === UPLOAD_ERR_OK && $file['size'] <= 512000 ? @getimagesize($file['tmp_name']) : false;
        if ($info !== false && in_array($info['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)) {
            $logo = 'data:' . $info['mime'] . ';base64,' . base64_encode((string) file_get_contents($file['tmp_name']));
        } else {
            $error = t('bad_logo');
        }
    }
    $password = (string) ($_POST['password'] ?? '');
    if ($password !== '' && mb_strlen($password) < 10) {
        $error = t('password_short');
    } elseif (!valid_url($post('base_url'))) {
        $error = t('bad_url');
    }
    if ($error === '' && $post('org') !== '') {
        foreach (['org', 'base_url', 'signer', 'signer_role', 'accent'] as $k) {
            store()->saveSetting($k, mb_substr($post($k), 0, 200));
        }
        if ($logo !== null || isset($_POST['remove_logo'])) {
            store()->saveSetting('logo', $logo ?? '');
        }
        if ($password !== '') {
            store()->saveSetting('password', password_hash($password, PASSWORD_DEFAULT));
            log_in();
        }
        $_SESSION['flash'] = t('saved');
        redirect('admin.php?p=settings');
    }
}

if (($_GET['p'] ?? '') === 'settings') {
    $s = store();
    admin_page(t('settings'), '<form method="post" class="card" enctype="multipart/form-data">' . csrf_field()
        . field('org', t('org'), $s->setting('org'), 'required maxlength="120"')
        . field('base_url', t('base_url'), $s->setting('base_url'), 'required type="url" dir="ltr"', t('base_url_hint'))
        . field('signer', t('signer'), $s->setting('signer'), 'maxlength="120"')
        . field('signer_role', t('signer_role'), $s->setting('signer_role'), 'maxlength="120"')
        . field('accent', t('accent'), accent(), 'type="color"')
        . field('logo', t('logo'), '', 'type="file" accept="image/png,image/jpeg,image/webp"')
        . ($s->setting('logo') !== '' ? '<p><label class="tick"><input type="checkbox" name="remove_logo" value="1"> ' . e(t('remove_logo')) . '</label></p>' : '')
        . field('password', t('new_password'), '', 'type="password" minlength="10" autocomplete="new-password"')
        . '<button name="action" value="settings">' . e(t('save')) . '</button></form>', $error);
}

// Certificate templates
if (($_GET['p'] ?? '') === 'templates') {
    $items = '';
    foreach (store()->templates() as $x) {
        $items .= '<li><a href="admin.php?p=template&amp;id=' . (int) $x['id'] . '"><bdi>' . e($x['name']) . '</bdi></a></li>';
    }
    admin_page(t('templates'), ($items !== '' ? '<ul class="courses">' . $items . '</ul>' : '<p>' . e(t('no_templates')) . '</p>')
        . '<p class="tools"><a class="button" href="admin.php?p=template">' . e(t('add_template')) . '</a></p>', $error);
}

if (($_GET['p'] ?? '') === 'template') {
    $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
    $current = $id === null ? null : store()->template($id);
    if ($id !== null && $current === null) {
        redirect('admin.php?p=templates');
    }
    if ($action === 'delete_template' && $id !== null) {
        store()->deleteTemplate($id);
        redirect('admin.php?p=templates');
    }
    if ($action === 'save_template') {
        $layout = Template::layout($post('layout'));
        $image = $post('image') === '' ? '' : Template::image($post('image'));
        if ($layout !== null && $image !== null && $post('name') !== '') {
            $id = store()->saveTemplate($id, mb_substr($post('name'), 0, 80), $image, $layout);
            $_SESSION['flash'] = t('saved');
            redirect('admin.php?p=template&id=' . $id);
        }
        $error = t('bad_template');
        $current = ['name' => $post('name'), 'image' => $image ?? '', 'layout' => $layout];
    }
    $config = [
        'dir' => lang() === 'ar' ? 'rtl' : 'ltr',
        'strings' => array_map(static fn (array $s): string => $s[lang() === 'ar' ? 0 : 1], array_filter(STRINGS, static fn (string $k): bool => str_starts_with($k, 'ed_'), ARRAY_FILTER_USE_KEY)),
        'sample' => ['name' => t('sample_name'), 'title' => t('sample_title'), 'hours' => show_hours(30, lang()), 'date' => show_date(date('Y-m-d'), lang()),
            'trainer' => t('sample_trainer'), 'org' => store()->setting('org'), 'code' => 'XXXX-XXXX-XXXX'],
        'qr' => Qr::svg(rtrim(store()->setting('base_url'), '/') . '/'),
    ];
    admin_page(t($id === null ? 'add_template' : 'edit_template'), '<form method="post" class="card" data-editor data-config="' . e(json_encode($config, JSON_UNESCAPED_UNICODE)) . '">' . csrf_field()
        . field('name', t('template_name'), $current['name'] ?? '', 'required maxlength="80"') . '<div data-mount></div>'
        . '<input type="hidden" name="image" value="' . e($current['image'] ?? '') . '"><input type="hidden" name="layout" value="' . e(isset($current['layout']) ? json_encode($current['layout'], JSON_UNESCAPED_UNICODE) : '') . '">'
        . '<button name="action" value="save_template">' . e(t('save_template')) . '</button></form>'
        . ($id !== null ? '<form method="post" class="tools">' . csrf_field() . '<button class="link" name="action" value="delete_template">' . e(t('delete_template')) . '</button></form>' : '')
        . '<script src="assets/editor.js"></script><script src="assets/app.js"></script>', $error, ' wide');
}

// One course
$course = isset($_GET['course']) ? store()->course((int) $_GET['course']) : null;
if ($course !== null) {
    $id = (int) $course['id'];
    if ($action === 'issue') {
        try {
            $r = store()->issue($id, $post('names'));
            $_SESSION['flash'] = sprintf(t('issued_ok'), $r['issued'], $r['skipped']);
            redirect('admin.php?course=' . $id);
        } catch (LengthException) {
            $error = t('too_many');
        }
    } elseif ($action === 'set_template') {
        store()->setCourseTemplate($id, (int) $post('template'));
        $_SESSION['flash'] = t('saved');
        redirect('admin.php?course=' . $id);
    } elseif ($action === 'revoke' || $action === 'restore') {
        store()->setRevoked((int) $post('id'), $action === 'revoke');
        redirect('admin.php?course=' . $id);
    }
    $certs = store()->certificates($id);

    if (isset($_GET['csv'])) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="certificates-' . $id . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\u{FEFF}"); // lets Excel read Arabic correctly
        fputcsv($out, ['name', 'code', 'verify_url', 'issued_at', 'revoked_at'], ',', '"', '');
        foreach ($certs as $c) {
            // A leading =, +, - or @ would run as a formula in Excel.
            $name = preg_match('/^[=+\-@\t]/', $c['name']) ? "'" . $c['name'] : $c['name'];
            fputcsv($out, [$name, Store::formatCode($c['code']), verify_url($c['code']), $c['issued_at'], $c['revoked_at']], ',', '"', '');
        }
        exit;
    }

    $rows = '';
    foreach ($certs as $c) {
        $off = $c['revoked_at'] !== null;
        $rows .= '<tr' . ($off ? ' class="off"' : '') . '><td><bdi>' . e($c['name']) . '</bdi></td><td dir="ltr" class="code">' . e(Store::formatCode($c['code'])) . '</td><td>' . e(t($off ? 'revoked_count' : 'active')) . '</td><td class="actions">'
            . '<a href="' . ($off ? './?c=' : 'certificate.php?c=') . e($c['code']) . '">' . e(t('view')) . '</a><form method="post">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $c['id'] . '">'
            . '<button class="link" name="action" value="' . ($off ? 'restore' : 'revoke') . '">' . e(t($off ? 'restore' : 'revoke')) . '</button></form></td></tr>';
    }
    admin_page($course['title'], '<p class="meta">' . e(show_date($course['completed_on'], lang())) . ($course['hours'] > 0 ? ' · ' . e(show_hours((int) $course['hours'], lang())) : '') . '</p>'
        . '<form method="post" class="pick">' . csrf_field() . '<label for="template">' . e(t('template')) . '</label>' . template_select((int) $course['template_id']) . '<button class="plain" name="action" value="set_template">' . e(t('apply')) . '</button></form>'
        . '<form method="post" class="card">' . csrf_field() . '<p class="field"><label for="names">' . e(t('names')) . '</label><textarea id="names" name="names" rows="6" required>' . e($post('names')) . '</textarea><small>' . e(t('names_hint')) . '</small></p>'
        . '<button name="action" value="issue">' . e(t('issue')) . '</button></form>'
        . ($rows !== '' ? '<p class="tools"><a class="button" href="certificate.php?course=' . $id . '">' . e(t('print_all')) . '</a><a href="admin.php?course=' . $id . '&amp;csv=1">' . e(t('export')) . '</a></p>'
        . '<div class="scroll"><table><thead><tr><th>' . e(t('name')) . '</th><th>' . e(t('code')) . '</th><th>' . e(t('status')) . '</th><th></th></tr></thead><tbody>' . $rows . '</tbody></table></div>' : ''), $error);
}

// Course list
$items = '';
foreach (store()->courses() as $c) {
    $items .= '<li><a href="admin.php?course=' . (int) $c['id'] . '"><bdi>' . e($c['title']) . '</bdi></a><span>' . e(show_date($c['completed_on'], lang())) . ' · ' . (int) $c['issued'] . ' ' . e(t('issued_count'))
        . ($c['revoked'] > 0 ? ' · ' . (int) $c['revoked'] . ' ' . e(t('revoked_count')) : '') . '</span></li>';
}
admin_page(t('courses'), ($items !== '' ? '<ul class="courses">' . $items . '</ul>' : '<p>' . e(t('no_courses')) . '</p>')
    . '<h2>' . e(t('add_course')) . '</h2><form method="post" class="card">' . csrf_field()
    . field('title', t('title'), $post('title'), 'required maxlength="160"')
    . '<div class="pair">' . field('hours', t('hours'), $post('hours'), 'type="number" min="0" max="9999"') . field('completed_on', t('completed_on'), $post('completed_on') ?: date('Y-m-d'), 'type="date" required') . '</div>'
    . field('trainer', t('trainer'), $post('trainer'), 'maxlength="120"')
    . '<p class="field"><label for="lang">' . e(t('cert_lang')) . '</label><select id="lang" name="lang"><option value="ar">العربية</option><option value="en">English</option></select></p>'
    . '<p class="field"><label for="template">' . e(t('template')) . '</label>' . template_select() . '</p>'
    . '<button name="action" value="add_course">' . e(t('add_course')) . '</button></form>', $error);
