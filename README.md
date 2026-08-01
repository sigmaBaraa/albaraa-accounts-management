# Albaraa Accounts Management System

تطبيق Laravel عربي باتجاه RTL لإدارة حسابات مشروع تشطيب عمارة واحدة. النظام لحساب مستخدم واحد فقط، ولا يحتوي على تسجيل عام أو إدارة مشاريع متعددة.

## المتطلبات

- PHP 8.3 أو أحدث مع امتدادات `curl`, `fileinfo`, `mbstring`, `openssl`, `pdo_sqlite`, `pdo_mysql`, `zip`, `gd`
- Composer
- Node.js و npm
- SQLite للتطوير والاختبار

## التثبيت المحلي

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm run build
php artisan serve
```

افتح التطبيق ثم أنشئ الحساب الأول من صفحة الإعداد. بعد إنشاء الحساب الأول يتم إغلاق صفحة الإعداد تلقائيًا وتنتقل إلى تسجيل الدخول.

## إعداد SQLite

في `.env`:

```env
DB_CONNECTION=sqlite
```

تأكد من وجود الملف:

```bash
touch database/database.sqlite
```

## إعداد MySQL لاحقًا

على سيرفر Ubuntu/Contabo يمكن تغيير إعدادات قاعدة البيانات في `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=albaraa_accounts
DB_USERNAME=your_user
DB_PASSWORD=your_password
```

ثم شغّل:

```bash
php artisan migrate --force
```

## Gemini API

الإدخال اليدوي يعمل دون مفتاح. لتفعيل الإدخال الذكي، أضف المفتاح في `.env`:

```env
GEMINI_API_KEY=
GEMINI_MODEL=gemini-3.6-flash
GEMINI_BASE_URL=https://generativelanguage.googleapis.com
```

لا يتم إرسال المفتاح إلى المتصفح، ولا تحفظ نتائج الذكاء الاصطناعي قبل المراجعة والاعتماد.

## الاختبارات والتحقق

```bash
php artisan migrate:fresh --env=testing
php artisan test
./vendor/bin/pint --test
npm run build
bash scripts/verify.sh
```

## النسخ الاحتياطي

احفظ نسخة دورية من:

- قاعدة البيانات، خصوصًا `database/database.sqlite` عند استخدام SQLite.
- ملف `.env` لأنه يحتوي على إعدادات التطبيق ومفتاح التشفير ومفتاح Gemini إن وجد.

لا تحفظ `.env` أو قاعدة بيانات الإنتاج داخل Git.
