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
    'templates' => ['القوالب', 'Templates'],
    'template' => ['قالب الشهادة', 'Certificate template'],
    'default_design' => ['التصميم الافتراضي', 'Built-in design'],
    'add_template' => ['إضافة قالب', 'Add a template'],
    'edit_template' => ['تعديل القالب', 'Edit template'],
    'template_name' => ['اسم القالب', 'Template name'],
    'no_templates' => ['لا توجد قوالب بعد. ارفع تصميم شهادتك وحدّد مكان كل معلومة فيه.', 'No templates yet. Upload your certificate design and place each detail on it.'],
    'save_template' => ['حفظ القالب', 'Save template'],
    'delete_template' => ['حذف القالب', 'Delete template'],
    'apply' => ['تطبيق', 'Apply'],
    'bad_template' => ['تعذّر حفظ القالب. تأكد من الاسم، ومن أن الصور PNG أو JPEG أو WebP.', 'The template could not be saved. Check the name, and that the images are PNG, JPEG or WebP.'],
    'too_big' => ['حجم الصور أكبر مما تسمح به الاستضافة. صغّر صورة القالب ثم حاول من جديد.', 'The images are larger than your hosting allows. Use a smaller template image and try again.'],
    'sample_name' => ['اسم المشارك الكامل', 'Participant full name'],
    'sample_title' => ['عنوان الدورة التدريبية', 'Training course title'],
    'sample_trainer' => ['اسم المدرّب', 'Trainer name'],
    'ed_upload' => ['رفع تصميم الشهادة', 'Upload certificate design'],
    'ed_upload_hint' => ['صورة PNG أو JPEG أو WebP بمقاس A4، أفقي أو عمودي، من دون الأسماء. إن كان تصميمك PDF فصدّره صورة أولًا.', 'A PNG, JPEG or WebP image in A4 proportions, landscape or portrait, without names. If your design is a PDF, export it as an image first.'],
    'ed_pick' => ['اضغط أي عنصر على الشهادة لتعديله، واسحبه إلى مكانه.', 'Select anything on the certificate to edit it, and drag it into place.'],
    'ed_add' => ['إضافة عنصر', 'Add an element'],
    'ed_undo' => ['تراجع', 'Undo'],
    'ed_name' => ['اسم المشارك', 'Participant name'],
    'ed_title' => ['عنوان الدورة', 'Course title'],
    'ed_hours' => ['المدة', 'Duration'],
    'ed_date' => ['التاريخ', 'Date'],
    'ed_trainer' => ['المدرّب', 'Trainer'],
    'ed_org' => ['اسم المركز', 'Organization'],
    'ed_code' => ['رمز الشهادة', 'Certificate code'],
    'ed_qr' => ['رمز QR', 'QR code'],
    'ed_text' => ['نص حر', 'Free text'],
    'ed_text_default' => ['لإتمام دورة {title} بواقع {hours}', 'For completing {title}, {hours}'],
    'ed_content' => ['النص', 'Text'],
    'ed_tokens' => ['يمكنك إدراج: {name} {title} {hours} {date} {trainer} {org}', 'You can insert: {name} {title} {hours} {date} {trainer} {org}'],
    'ed_size' => ['الحجم', 'Size'],
    'ed_color' => ['اللون', 'Color'],
    'ed_font' => ['الخط', 'Font'],
    'ed_align' => ['المحاذاة', 'Alignment'],
    'ed_right' => ['يمين', 'Right'],
    'ed_center' => ['وسط', 'Center'],
    'ed_left' => ['يسار', 'Left'],
    'ed_bold' => ['عريض', 'Bold'],
    'ed_width' => ['العرض %', 'Width %'],
    'ed_middle' => ['توسيط', 'Center on page'],
    'ed_delete' => ['حذف', 'Delete'],
    'ed_sign' => ['التوقيع', 'Signature'],
    'ed_draw' => ['ارسم توقيعك بالإصبع أو الفأرة.', 'Draw your signature with a finger or mouse.'],
    'ed_pad_use' => ['إضافة إلى الشهادة', 'Add to certificate'],
    'ed_pad_clear' => ['مسح', 'Clear'],
    'ed_pad_empty' => ['ارسم التوقيع أولًا.', 'Draw the signature first.'],
    'ed_sign_upload' => ['رفع صورة توقيع', 'Upload a signature image'],
    'ed_sign_clear' => ['إزالة خلفية الورقة البيضاء', 'Remove the white paper background'],
    'ed_sign_hint' => ['يمكنك إضافة أكثر من توقيع، ورفع ختم بالطريقة نفسها. استخدم توقيع من وافق على ذلك فقط.', 'You can add several signatures, and upload a stamp the same way. Only use the signature of someone who agreed to it.'],
    'ed_bad_image' => ['تعذّرت قراءة الصورة. استخدم PNG أو JPEG أو WebP.', 'The image could not be read. Use PNG, JPEG or WebP.'],
    'ed_no_code' => ['أضف رمز QR أو رمز الشهادة، وإلا فلن يستطيع أحد التحقق منها.', 'Add the QR code or the certificate code, or nobody will be able to verify the certificate.'],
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
