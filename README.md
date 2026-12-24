<p align="center">
  <img src="public/brand/share.jpg" alt="طلبات فريدة" width="480">
</p>

<p align="center">
  <a href="https://github.com/elsayedfettouh-ui/talabat-farida/actions/workflows/tests.yml"><img src="https://github.com/elsayedfettouh-ui/talabat-farida/actions/workflows/tests.yml/badge.svg?branch=main" alt="tests"></a>
</p>

<p align="center">
  A multi-vendor home goods store for Egypt: Arabic (RTL), cash on delivery, built with Laravel 13 and Livewire 4.
</p>

<div dir="rtl">

# طلبات فريدة

متجر لأدوات البيت في مصر، يبيع منتجات صاحبه ومنتجات تجار آخرين. المشتري يرى متجراً واحداً ولا يرى اسم التاجر، ويدفع عند الاستلام.

**الموقع:** [talabat-farida.com](https://talabat-farida.com)

## المميزات

| الجزء | ما فيه |
|---|---|
| المتجر | تصفح وبحث بالعربي، وسلة، وطلب بدون حساب أو بحساب Google، وتتبع الطلب، وطلب إرجاع، وتقييمات، ومفضلة، وكوبونات |
| لوحة الإدارة <code dir="ltr">/admin</code> | تأكيد الطلبات، ومراجعة التجار ومنتجاتهم، والشحن، والتقارير، والمستحقات، والنصوص، والرفع من Excel، وموظفون بصلاحيات، وسجل لكل حركة |
| لوحة التاجر <code dir="ltr">/merchant</code> | منتجاته، وطلباته، وأسعار شحنه، وكشف حسابه، وموظفوه |
| الشحن | سعر لكل محافظة حسب الوزن أو الحجم، ولكل تاجر أسعاره وبحد أعلى تحدده الإدارة |

كل منتج لتاجر ينتظر موافقة الإدارة قبل أن يظهر، وكل طلب يؤكَّد مع المشتري قبل أن يصل إلى التاجر.

## التقنيات

| الجزء | المستخدم |
|---|---|
| الخلفية | PHP 8.5، وLaravel 13، وLivewire 4 |
| الواجهة | Blade، وTailwind CSS 4، وVite 8 |
| قاعدة البيانات | MySQL 8.4 |
| البريد | Resend عن طريق SMTP |
| الدخول | Google للمشتري والتاجر، وكلمة مرور مع رمز ثانٍ للإدارة |
| الاختبارات | PHPUnit على SQLite وMySQL، مع كل رفع على GitHub Actions |

## التشغيل على جهازك

تحتاج: PHP 8.5، وComposer، وNode 22، وMySQL 8.4.

**1.** أنشئ قاعدة البيانات:

</div>

```sql
CREATE DATABASE talabat_farida CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

<div dir="rtl">

**2.** نزّل المشروع وانسخ ملف الإعدادات:

</div>

```bash
git clone https://github.com/elsayedfettouh-ui/talabat-farida.git
cd talabat-farida
cp .env.example .env
```

<div dir="rtl">

**3.** اكتب في <code dir="ltr">.env</code> قيمة `DB_USERNAME` و`DB_PASSWORD`، واجعل `APP_URL` يساوي `http://127.0.0.1:8000`. ثم ثبّت المكتبات والجداول والبيانات التجريبية:

</div>

```bash
composer run setup
php artisan storage:link
php artisan db:seed
php artisan admin:create
```

<div dir="rtl">

الأمر الأخير يسألك عن اسم حساب الإدارة وبريده وكلمة مروره.

**4.** شغّل الموقع، وافتح `http://127.0.0.1:8000`:

</div>

```bash
composer run dev
```

<div dir="rtl">

على جهازك تُكتب رسائل البريد في `storage/logs` ولا تُرسل. الدخول بحساب Google يحتاج مفاتيح <code dir="ltr">GOOGLE_*</code> في <code dir="ltr">.env</code>، وبدونها يعمل الشراء كضيف.

## الاختبارات

</div>

```bash
composer run test          # SQLite
composer run test:mysql    # MySQL, needs an empty database: talabat_farida_test
vendor/bin/pint --test     # code style
```

<div dir="rtl">

## أوامر مفيدة

| الأمر | ما يفعله |
|---|---|
| `php artisan admin:create` | ينشئ حساب سوبر أدمن |
| `php artisan admin:reset-2fa EMAIL` | يلغي الرمز الثاني لحساب إدارة ضاع هاتفه |
| `php artisan products:images` | ينشئ النسخ الصغيرة الناقصة لصور المنتجات |
| `php artisan backup:nightly` | نسخة احتياطية مشفرة لقاعدة البيانات والملفات |
| `bash deploy/backup-check.sh` | على الخادم: هل انحفظت نسخة من قاعدة البيانات خلال آخر يوم، وهل تنفتح |

## أين تجد الكود

| المجلد | ما فيه |
|---|---|
| `app/Livewire` | شاشات المتجر ولوحتي الإدارة والتاجر |
| `app/Orders` | الطلبات وحالاتها، وحساب الشحن |
| `app/Payments` | المستحقات وكشف حساب التاجر |
| `app/Admin` و`app/Merchant` | قرارات المراجعة، وتعديلات التاجر |
| `app/Imports` و`app/Reports` | الرفع من Excel والتقارير |
| `lang/ar` | كل نصوص الواجهة |
| `resources/views` و`resources/css` | الصفحات والتنسيق |
| `tests/Feature` | الاختبارات |

## النشر

التعديل يمر على staging أولاً، ثم على الموقع الحقيقي بعد التجربة. الخطوات والأوامر في الجزء 12 من [ملف النشر](docs/11-deployment.md).

## التوثيق

[الفهرس الكامل](docs/00-index.md) فيه كل الملفات وحالة كل قسم. أهمها:

| الموضوع | ما فيه |
|---|---|
| [قاعدة البيانات](docs/03-database.md) | الجداول والعلاقات |
| [الطلبات](docs/06-orders.md) | دورة الطلب وحالاته |
| [لوحة الإدارة](docs/08-admin.md) | الشاشات وصلاحيات الموظفين |
| [لوحة التاجر](docs/13-merchant.md) | الشاشات وصلاحيات موظفي التاجر |
| [الشحن وإعدادات مصر](docs/14-egypt.md) | الشحن بالوزن وأسعار التجار، والبريد والعملة |
| [التقارير](docs/16-reports.md) | تقارير المبيعات وكشف حساب التاجر |
| [الأمان](docs/09-security.md) | النسخ الاحتياطي والاستعادة |
| [المخططات](docs/diagrams/README.md) | سير العمليات خطوة بخطوة |
| [القرارات](docs/decisions.md) | كل قرار وسببه |

## كلمات السر

كل كلمات السر والمفاتيح في <code dir="ltr">.env</code> فقط، وهو مستثنى من git. <code dir="ltr">.env.example</code> فيه أسماء المتغيرات بدون قيم. لا تكتب أي مفتاح في الكود ولا في `docs`.

</div>
