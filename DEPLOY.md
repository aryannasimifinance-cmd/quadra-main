# دپلوی QUADRA روی Dokploy

ریپو مونوریپو است (`backend/` لاراول + `frontend/` React). یک ایمیج داکر هر دو را می‌سازد؛
React در `backend/public` build می‌شود و لاراول همه‌چیز را از یک دامنه سرو می‌کند.

## ۱. ساخت سرویس
- نوع سرویس: **Compose** (Docker Compose)
- Repository: همین ریپو، Branch: `main`
- Compose Path: `./docker-compose.yml`

## ۲. تب Environment
محتوای کامل `.env` تولید را این‌جا بگذارید (از صاحب پروژه بگیرید؛ در گیت نیست).
حداقل این‌ها لازم است:

```env
APP_KEY=base64:...            # ثابت بماند؛ عوض شدنش یعنی خروج همه‌ی کاربران
APP_URL=https://دامنه
FRONTEND_URL=https://دامنه    # همان APP_URL — برای برگشت از درگاه بانک
DB_DATABASE=quadra
DB_USERNAME=quadra
DB_PASSWORD=...               # دیتابیس با همین رمز ساخته می‌شود
ADMIN_USERNAME=admin
ADMIN_PASSWORD=...            # فقط بار اول برای ساخت مدیر استفاده می‌شود
```

`DB_HOST`/`DB_PORT` لازم نیست؛ compose خودش `db:3306` را می‌دهد.

## ۳. تب Domains
- Service Name: **app**
- Container Port: **80**
- HTTPS روشن، Certificate: Let's Encrypt
- رکورد A دامنه باید به IP سرور اشاره کند.

## ۴. Deploy
در اولین اجرا کانتینر خودش: منتظر دیتابیس می‌ماند → `migrate` → `quadra:install`
(زمین‌ها، اکانت مدیر، کاتالوگ اولیه) → کش‌ها → Apache.
هیچ دستوری دستی لازم نیست. ورود مدیر با `ADMIN_USERNAME` / `ADMIN_PASSWORD`.

دپلوی خودکار: Webhook داکپلوی در GitHub → Settings → Webhooks (Content type: `application/json`، رویداد push).

## داده‌ها
سه volume دائمی: `dbdata` (دیتابیس)، `uploads` (عکس‌ها)، `storage` (لاگ‌ها).
با redeploy پاک نمی‌شوند. **Volumeها را پاک نکنید.**

## عیب‌یابی
| علامت | علت |
|---|---|
| `DB_PASSWORD را در Environment بگذارید` | تب Environment خالی است |
| `APP_KEY خالی است` | APP_KEY در Environment نیست |
| 404 یا Bad Gateway روی دامنه | در Domains سرویس `app` و پورت `80` انتخاب نشده، یا DNS هنوز نرسیده |
| خطای دانلود `php` / `node` / `mariadb` | سرور به Docker Hub دسترسی ندارد (میرور رجیستری لازم است) |
| ورود با پیامک کد نمی‌فرستد | `SMS_DRIVER=log` است؛ کد در تب Logs سرویس `app` دیده می‌شود تا پنل پیامک وصل شود |

لاگ خطاها: تب Logs سرویس `app` (یا داخل کانتینر `storage/logs/laravel-*.log`).
