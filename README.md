# Tawtheeq | توثيق

Issue course certificates in Arabic or English, and let anyone verify them with a QR code. Runs on ordinary PHP shared hosting, with no build step and no dependencies.

[العربية](#العربية) · [English](#english)

![An Arabic certificate of completion with a cross-stitch band and a QR code](docs/certificate.png)

## العربية

**توثيق** نظام مجاني مفتوح المصدر لمراكز التدريب: تلصق أسماء المشاركين، فتحصل على شهادات جاهزة للطباعة، لكل منها رمز QR يفتح صفحة تؤكد صحتها.

### ماذا يفعل

- يصدر حتى 500 شهادة دفعة واحدة من قائمة أسماء
- يطبع الشهادات بمقاس A4 أفقي، أو يحفظها PDF من المتصفح
- يتيح التحقق من الشهادة بمسح الرمز أو بكتابته يدويًا
- يلغي الشهادة عند الحاجة، فتظهر ملغاة لكل من يتحقق منها
- يصدّر الأسماء والرموز إلى ملف CSV يفتحه Excel بالعربية
- يغيّر اللون والشعار واسم الموقّع من صفحة الإعدادات
- يقبل تصميم شهادتك الخاص: ترفعه صورةً، ثم تسحب الاسم وبيانات الدورة ورمز QR إلى أماكنها
- يضيف التواقيع والأختام برسمها على الشاشة أو برفع صورتها

### التركيب على Hostinger أو أي استضافة PHP

تحتاج إلى PHP 8.0 أو أحدث مع الإضافتين `pdo_sqlite` و`mbstring`.

1. نزّل المشروع من **Code ← Download ZIP** وفك ضغطه.
2. ارفع الملفات إلى `public_html` أو إلى مجلد داخله.
3. افتح `https://موقعك/admin.php`.
4. افتح الملف `data/config.php` من مدير الملفات، وانسخ قيمة `setup_key` إلى صفحة الإعداد.
5. راجع عنوان الموقع قبل طباعة أي شهادة، لأنه يُطبع داخل رمز QR.

**النسخ الاحتياطي:** نزّل مجلد `data` كاملًا. فيه كل الشهادات، وفقدانه يعني أن الشهادات المطبوعة لن تُقبل عند التحقق.

### الخصوصية

من يملك رمز الشهادة يرى اسم صاحبها ودورتها. الرموز عشوائية ولا يمكن تخمينها عمليًا، ولا توجد صفحة عامة تعرض قائمة الأسماء.

صورة التوقيع تظهر لكل من يفتح الشهادة، ويمكن نسخها. ما يثبت صحة الشهادة هو رمز التحقق، لا التوقيع، فهو صورة وليس توقيعًا رقميًا موثّقًا قانونيًا.

## English

**Tawtheeq** is a free, open-source tool for training centers. Paste a list of participants and get print-ready certificates, each with a QR code that opens a page confirming it is genuine.

### What it does

- Issues up to 500 certificates at once from a list of names
- Prints A4 landscape, or saves to PDF from the browser
- Verifies a certificate by scanning its code or typing it
- Revokes a certificate, so anyone who checks it sees that it is no longer valid
- Exports names and codes to a CSV file that opens correctly in Excel
- Changes the color, logo and signatory from the settings page
- Takes your own certificate design: upload it as an image, then drag the name, course details and QR code into place
- Adds signatures and stamps, drawn on screen or uploaded as an image

### Install

You need PHP 8.0 or newer with the `pdo_sqlite` and `mbstring` extensions.

1. Download the project with **Code → Download ZIP** and unzip it.
2. Upload the files to `public_html`, or to a folder inside it.
3. Open `https://your-site/admin.php`.
4. Open `data/config.php` in your file manager and copy the `setup_key` value into the setup page.
5. Check the site address before you print anything, because it is printed inside the QR code.

**Backups:** download the whole `data` folder. It holds every certificate. If it is lost, printed certificates can no longer be verified.

### Privacy

Anyone with a certificate's code can see the holder's name and course. Codes are random and impractical to guess, and no public page lists names.

Anyone who opens a certificate can see and copy the signature image. The verification code is what proves a certificate is genuine. The signature is a picture, not a cryptographic or legally certified digital signature.

### Development

```bash
php -S localhost:8000     # run it
php tests/run.php         # run the tests
```

On servers that ignore `.htaccess`, such as nginx, block web access to `data/`, `src/` and `tests/`.

## License

[MIT](LICENSE). The bundled fonts, IBM Plex Sans Arabic and Reem Kufi, are under the SIL Open Font License; their licenses are in `assets/fonts`.
