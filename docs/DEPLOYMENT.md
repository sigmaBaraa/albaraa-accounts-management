# GitHub Auto Deploy

النشر التلقائي يعمل عبر GitHub Actions عند أي push إلى فرع `main`.
الـ workflow يرسل أرشيف الكود إلى السيرفر عبر SSH، لذلك لا يحتاج السيرفر إلى صلاحية قراءة الريبو الخاص مباشرة.

## GitHub Secrets المطلوبة

أضف هذه القيم في:

`Repository Settings -> Secrets and variables -> Actions`

- `DEPLOY_HOST`: عنوان السيرفر أو IP.
- `DEPLOY_USER`: مستخدم SSH.
- `DEPLOY_PORT`: منفذ SSH، غالبًا `22`.
- `DEPLOY_PATH`: مسار المشروع على السيرفر، مثل `/var/www/albaraa-accounts`.
- `DEPLOY_SSH_PRIVATE_KEY`: المفتاح الخاص الذي يسمح لـ GitHub Actions بالدخول للسيرفر.

## تجهيز السيرفر أول مرة

على السيرفر، ثبّت PHP و Composer و Node.js و MySQL أو SQLite حسب بيئة الإنتاج، ثم استنسخ الريبو داخل `DEPLOY_PATH`.

بعدها أنشئ ملف `.env` على السيرفر فقط، ولا ترفعه إلى Git:

```bash
cp .env.example .env
php artisan key:generate --force
php artisan migrate --force
```

لا تضع كلمة مرور SSH في GitHub Secrets. استخدم مفتاح SSH خاص بالنشر فقط.

## ماذا يحدث عند كل push

GitHub Actions يضغط الكود، يرفعه إلى `/tmp/albaraa-release.tgz` على السيرفر، ثم يشغل:

```bash
bash scripts/deploy-production.sh
```

السكربت يسحب آخر نسخة من `main`، يثبت dependencies، يبني ملفات الواجهة، يشغل migrations، ثم يعيد cache Laravel.
