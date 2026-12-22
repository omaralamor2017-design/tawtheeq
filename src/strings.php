<?php
declare(strict_types=1);

const MONTHS = [
    // Levantine month names with the Gregorian-derived names used elsewhere in the Arab world.
    'ar' => ['كانون الثاني (يناير)', 'شباط (فبراير)', 'آذار (مارس)', 'نيسان (أبريل)', 'أيار (مايو)', 'حزيران (يونيو)',
        'تموز (يوليو)', 'آب (أغسطس)', 'أيلول (سبتمبر)', 'تشرين الأول (أكتوبر)', 'تشرين الثاني (نوفمبر)', 'كانون الأول (ديسمبر)'],
    'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
];

/** Every string is [Arabic, English]. */
const STRINGS = [
    'verify_title' => ['التحقق من شهادة', 'Verify a certificate'],
    'verify_intro' => ['أدخل الرمز المطبوع أسفل الشهادة، أو امسح رمز QR بكاميرا هاتفك.', 'Enter the code printed at the bottom of the certificate, or scan its QR code with your phone.'],
    'code' => ['رمز الشهادة', 'Certificate code'],
    'verify' => ['تحقق', 'Verify'],
    'valid' => ['شهادة صحيحة', 'Valid certificate'],
    'valid_text' => ['صدرت هذه الشهادة فعلًا عن', 'This certificate was issued by'],
    'revoked' => ['شهادة ملغاة', 'Revoked certificate'],
    'revoked_text' => ['صدرت هذه الشهادة ثم ألغتها الجهة المُصدِرة، ولم تعد سارية.', 'This certificate was issued, then revoked by the issuer. It is no longer valid.'],
    'missing' => ['لا توجد شهادة بهذا الرمز', 'No certificate has this code'],
    'missing_text' => ['راجع الرمز حرفًا حرفًا، فإن كان مطابقًا فتواصل مع الجهة المُصدِرة.', 'Check the code character by character. If it matches, contact the issuer.'],
    'compare' => ['قارن هذه البيانات بالشهادة التي بين يديك.', 'Compare these details with the certificate you have.'],
    'name' => ['الاسم', 'Name'], 'course' => ['الدورة', 'Course'], 'duration' => ['المدة', 'Duration'],
    'completed_on' => ['تاريخ الإتمام', 'Completed on'], 'trainer' => ['المدرّب', 'Trainer'],
    'open_certificate' => ['عرض الشهادة', 'View certificate'],
    'not_ready' => ['لم يكتمل إعداد الموقع بعد.', 'This site has not been set up yet.'],
    'setup' => ['الإعداد الأول', 'First-time setup'],
    'setup_intro' => ['افتح الملف data/config.php من مدير ملفات الاستضافة، وانسخ منه قيمة setup_key. هذا يضمن أن صاحب الموقع وحده يكمل الإعداد.', 'Open data/config.php in your hosting file manager and copy the setup_key value. This makes sure only the site owner can finish setup.'],
    'setup_key' => ['مفتاح الإعداد', 'Setup key'],
    'bad_key' => ['مفتاح الإعداد غير مطابق.', 'The setup key does not match.'],
    'org' => ['اسم المركز أو المؤسسة', 'Organization name'],
    'password' => ['كلمة المرور', 'Password'],
    'new_password' => ['كلمة مرور جديدة (اتركها فارغة للإبقاء على الحالية)', 'New password (leave empty to keep the current one)'],
    'password_short' => ['كلمة المرور يجب ألا تقل عن 10 أحرف.', 'The password must have at least 10 characters.'],
    'base_url' => ['عنوان الموقع (يُطبع داخل رمز QR)', 'Site address (printed inside the QR code)'],
    'base_url_hint' => ['تأكد منه قبل الطباعة: تغييره لاحقًا لا يصحح الشهادات المطبوعة.', 'Check it before printing: changing it later does not fix certificates already on paper.'],
    'bad_url' => ['عنوان الموقع يجب أن يبدأ بـ http:// أو https://', 'The site address must start with http:// or https://'],
    'finish' => ['إنهاء الإعداد', 'Finish setup'],
    'login' => ['دخول الإدارة', 'Admin sign-in'], 'sign_in' => ['دخول', 'Sign in'], 'sign_out' => ['خروج', 'Sign out'],
    'bad_login' => ['كلمة المرور غير صحيحة.', 'The password is not correct.'],
    'blocked' => ['محاولات كثيرة. انتظر 15 دقيقة ثم حاول من جديد.', 'Too many attempts. Wait 15 minutes, then try again.'],
    'courses' => ['الدورات', 'Courses'], 'settings' => ['الإعدادات', 'Settings'],
    'add_course' => ['إضافة دورة', 'Add a course'], 'no_courses' => ['لا توجد دورات بعد. أضف أول دورة لتصدر شهاداتها.', 'No courses yet. Add your first one to issue its certificates.'],
    'title' => ['عنوان الدورة', 'Course title'], 'hours' => ['عدد الساعات', 'Hours'],
    'cert_lang' => ['لغة الشهادة', 'Certificate language'],
    'issued_count' => ['شهادة صادرة', 'issued'], 'revoked_count' => ['ملغاة', 'revoked'],
    'issue' => ['إصدار الشهادات', 'Issue certificates'],
    'names' => ['أسماء المشاركين، اسم في كل سطر', 'Participant names, one per line'],
    'names_hint' => ['الصق القائمة كما هي من Excel. الاسم المكرر في الدورة نفسها يُتجاهل. الحد 500 اسم في المرة.', 'Paste the list straight from Excel. A name already in this course is skipped. Up to 500 names at a time.'],
    'issued_ok' => ['الشهادات الصادرة: %d. الأسماء المكررة المتجاهلة: %d.', 'Certificates issued: %d. Repeated names skipped: %d.'],
    'too_many' => ['القائمة أطول من 500 اسم. قسّمها إلى دفعات.', 'The list is longer than 500 names. Split it into batches.'],
    'print' => ['طباعة', 'Print'], 'print_all' => ['طباعة كل الشهادات', 'Print all certificates'],
    'export' => ['تنزيل CSV', 'Download CSV'], 'revoke' => ['إلغاء', 'Revoke'], 'restore' => ['استعادة', 'Restore'],
    'view' => ['عرض', 'View'], 'status' => ['الحالة', 'Status'], 'active' => ['سارية', 'Valid'],
    'save' => ['حفظ', 'Save'], 'saved' => ['تم الحفظ.', 'Saved.'],
    'accent' => ['لون الشهادة', 'Certificate color'], 'logo' => ['الشعار (PNG أو JPEG أو WebP، حتى 500 كيلوبايت)', 'Logo (PNG, JPEG or WebP, up to 500 KB)'],
    'remove_logo' => ['إزالة الشعار الحالي', 'Remove the current logo'],
    'bad_logo' => ['الشعار يجب أن يكون صورة PNG أو JPEG أو WebP بحجم لا يزيد على 500 كيلوبايت.', 'The logo must be a PNG, JPEG or WebP image of at most 500 KB.'],
    'signer' => ['اسم الموقّع', 'Signatory name'], 'signer_role' => ['صفة الموقّع', 'Signatory title'],
    'bad_course' => ['أدخل عنوان الدورة وتاريخ إتمامها.', 'Enter the course title and completion date.'],
    'expired' => ['انتهت صلاحية الصفحة. أعد المحاولة.', 'This page has expired. Try again.'],
    'back' => ['رجوع', 'Back'], 'nothing_to_print' => ['لا توجد شهادات سارية للطباعة.', 'There are no valid certificates to print.'],
    'print_hint' => ['في نافذة الطباعة اختر الاتجاه الأفقي وفعّل «رسومات الخلفية». لحفظها PDF اختر «حفظ بتنسيق PDF».', 'In the print window choose landscape and turn on background graphics. To get a PDF, choose Save as PDF.'],
];

function lang(): string
{
    static $lang = null;
    if ($lang === null) {
        $lang = $_GET['lang'] ?? $_COOKIE['tawtheeq_lang'] ?? 'ar';
        $lang = $lang === 'en' ? 'en' : 'ar';
        if (isset($_GET['lang']) && !headers_sent()) {
            setcookie('tawtheeq_lang', $lang, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
        }
    }
    return $lang;
}

function t(string $key): string
{
    return STRINGS[$key][lang() === 'ar' ? 0 : 1];
}
