# القسم 11: النشر
> الحالة: مؤجل ([D-192](decisions.md)) — آخر تحديث: 2026-12-22
>
> الرفع يتقرر بعد ما تخلص الاختبار على جهازك. اللي تحت (الاستضافة و Forge و Oracle) ينراجع وقتها ويمكن يتغير.
>
> **مصر:** مفاتيح Google وإيميل الإرسال MAIL_FROM_ADDRESS وعامل الـ queue للإيميلات اتغيروا في [14-egypt.md](14-egypt.md) ([D-216](decisions.md) إلى [D-239](decisions.md)). اللي هنا عن السعودية قديم في الأجزاء دي.

## الهدف
- نجهز staging وننشر عليه تلقائي من GitHub بعد نجاح الاختبارات، ونجرب عليه اللي سويناه: رحلة الشراء عند الاستلام، واللوحتين، والنسخ والاستعادة.
- production يتجهز بنفس الخطوات، بس ما ينشر إلا بعد شروط [D-182](decisions.md) وموافقتك الصريحة.

## التفاصيل

### 1. اللي تقرر
| البند | القرار |
|---|---|
| نطاق القسم | staging الحين، و production بعد ما ينجح staging وتشتغل تقنيات وتنحل الحالات المؤجلة ([D-182](decisions.md)) |
| مكان البيانات | داخل السعودية ([D-186](decisions.md)) |
| الاستضافة | Laravel Forge يدير خادم Ubuntu 24.04 في Oracle Cloud الرياض، خادم لكل بيئة ([D-176](decisions.md)، [D-187](decisions.md)) |
| الدومين والشهادة | staging على `staging.<الدومين>`. الشهادة Let's Encrypt من Forge وتتجدد تلقائي ([D-177](decisions.md)) |
| النشر | GitHub Actions: staging تلقائي بعد نجاح الاختبارات، و production بموافقة يدوية ([D-178](decisions.md)) |
| الدخول على staging | كلمة سر على الموقع كله ([D-179](decisions.md)) |
| رموز الدخول | على staging في السجل، و production يحتاج تقنيات ([D-180](decisions.md)) |
| الدفع | عند الاستلام بس، Moyasar موقوف ([D-174](decisions.md)) |
| النسخ الاحتياطي | Oracle Object Storage جدة، bucket لكل بيئة، وشغال على staging كمان ([D-181](decisions.md)، [D-188](decisions.md)) |
| التنبيهات | إيميل لـ `ALERT_MAIL_TO` عن طريق Resend، والنسخ بالإيميل والجوال ([D-183](decisions.md)، [D-499](decisions.md)، [D-190](decisions.md)) |
| المزامنة الأولى | انشالت ([D-184](decisions.md)) |

### 2. شكل البيئتين
| | staging | production |
|---|---|---|
| الخادم | Oracle الرياض، 1 OCPU و 8 جيجا ذاكرة | Oracle الرياض، 2 OCPU و 16 جيجا ذاكرة (تتغير بعد الإطلاق حسب الحمل) |
| الرابط | `https://staging.<الدومين>` | `https://<الدومين>` |
| قاعدة البيانات | MySQL 8.4 على نفس الخادم، `talabat_farida` | نفسه |
| البيانات | التجريبية من الـ seeders ([D-166](decisions.md)) | فاضية: بدون بيانات تجريبية أبداً |
| `APP_ENV` | `staging` | `production` |
| كلمة سر على الموقع | نعم | لا |
| رموز الدخول | `SMS_DRIVER=log` | `SMS_DRIVER=taqnyat` |
| bucket النسخ | `talabat-farida-backups-staging` | `talabat-farida-backups-production` |

البيانات التجريبية ما تحتاج مسح قبل الإطلاق: production قاعدة ثانية على خادم ثاني، وما يدخلها seeder تجريبي.

### 3. تجهيز بيئة (مرة وحدة لكل بيئة)
الأوامر لـ staging. لـ production نفسها بالقيم في الجزء 2.

**3.1 الخادم في Oracle Cloud** (أنت، من لوحة Oracle):
1. Compute ← Instances ← Create: منطقة `me-riyadh-1`، صورة Ubuntu 24.04، الحجم من الجزء 2، ومفتاح SSH حقك.
2. Networking ← Security List للشبكة: تفتح المنافذ 22 و 80 و 443.
3. صورة Ubuntu في Oracle تقفل المنافذ داخل الخادم بعد، فتفتحها:
   ```
   sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 80 -j ACCEPT
   sudo iptables -I INPUT 6 -m state --state NEW -p tcp --dport 443 -j ACCEPT
   sudo netfilter-persistent save
   ```

**3.2 Forge:**
1. Servers ← Create ← Custom VPS: تحط عنوان الخادم، وتشغل أمر التجهيز اللي يعطيك Forge على الخادم بـ `root`.
2. PHP 8.5 افتراضي، و MySQL 8.4. لو Forge ما يعرض 8.4، ينختار أقرب نسخة 8 وينكتب في "اقتراحات" عشان نقرر.
3. Sites ← New: الاسم `staging.<الدومين>`، والمستودع `elsayedfettouh-ui/talabat-farida` فرع `main`، ونوعه Laravel. وتطفي "Quick deploy" عشان النشر يجي من GitHub Actions بس (الجزء 4).
4. Database: قاعدة `talabat_farida` ومستخدم لها. كلمة السر تحطها أنت في `.env`.
5. Scheduler: `php8.5 /home/forge/staging.<الدومين>/artisan schedule:run` كل دقيقة (فيه انتهاء دفع البطاقة والنسخ الاحتياطي).
6. Daemons (الـ queue worker): `php8.5 artisan queue:work --tries=3 --max-time=3600` في مجلد الموقع.
7. Security Rules (staging بس، [D-179](decisions.md)): كلمة سر على المسار `/`. اسم المستخدم وكلمة السر عندك، وتعطيهم الفريق والمختبرين.
8. SSL: Let's Encrypt للدومين بعد ما يشتغل الـ DNS (3.3).
9. الدخول على الخادم وسجلاته: مفتاح SSH حقك بس ([D-180](decisions.md)).

**3.3 الـ DNS** (أنت، عند مسجل الدومين): سجل `A` باسم `staging` لعنوان الخادم. ولـ production سجل `A` للدومين نفسه، و `www` إذا تبيه.

**3.4 تخزين النسخ في Oracle** ([D-188](decisions.md)):
1. Storage ← Buckets في منطقة `me-jeddah-1`: bucket خاص `talabat-farida-backups-staging`.
2. User ← Customer Secret Keys ← Generate: يطلع مفتاح وسر، تحطهم في `.env` الخادم بس.
3. الـ namespace من صفحة Tenancy.

**3.5 Resend** ([D-499](decisions.md)):
1. حساب بالخطة المجانية: 3,000 إيميل شهرياً، وبحد 100 في اليوم.
2. Domains ← Add Domain: دومين الإرسال، وتنحط سجلات الـ DNS (SPF و DKIM) زي ما تطلع في لوحة Resend بالضبط عند مسجل الدومين. التوثيق غالباً في 15 دقيقة، وممكن ياخذ 72 ساعة.
3. API Keys: مفتاح لكل بيئة، تحطه في `.env` الخادم بس (`MAIL_PASSWORD`).
4. `MAIL_FROM_ADDRESS` لازم يكون على الدومين الموثق نفسه.

**3.6 `.env` على الخادم** (من Forge ← Environment). أنت تحط القيم، وهذي الأسماء:
| المتغير | staging |
|---|---|
| `APP_ENV` | `staging` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://staging.<الدومين>` |
| `APP_KEY` | `php artisan key:generate` يحطه |
| `LOG_STACK`، `LOG_DAILY_DAYS`، `LOG_LEVEL` | `daily`، `14`، `warning` ([D-159](decisions.md)) |
| `DB_DATABASE`، `DB_USERNAME`، `DB_PASSWORD` | من Forge |
| `SESSION_SECURE_COOKIE` | `true` |
| `QUEUE_CONNECTION`، `CACHE_STORE`، `SESSION_DRIVER` | `database` |
| `MAIL_MAILER`، `MAIL_HOST`، `MAIL_PORT`، `MAIL_USERNAME` | `smtp`، `smtp.resend.com`، `587`، `resend` |
| `MAIL_PASSWORD`، `MAIL_FROM_ADDRESS`، `MAIL_FROM_NAME` | منك: مفتاح Resend من 3.5، وإيميل واسم المرسل |
| `ALERT_MAIL_TO` | إيميل التنبيهات |
| `SMS_DRIVER` | `log` (production: `taqnyat` مع `TAQNYAT_TOKEN` و `TAQNYAT_SENDER`) |
| `MOYASAR_*` | فاضية ([D-174](decisions.md)) |
| `BACKUP_DISK` | `backups` |
| `BACKUP_ARCHIVE_PASSWORD`، `BACKUP_ALERT_PHONE` | منك |
| `BACKUP_S3_KEY`، `BACKUP_S3_SECRET` | من 3.4 |
| `BACKUP_S3_REGION` | `me-jeddah-1` |
| `BACKUP_S3_BUCKET` | `talabat-farida-backups-staging` |
| `BACKUP_S3_ENDPOINT` | `https://<namespace>.compat.objectstorage.me-jeddah-1.oraclecloud.com` |

بعدها على الخادم: `chmod 600 .env`.

**3.7 أول نشر** (بعد ما يشتغل الجزء 4):
```
php artisan migrate --force --seed     # staging بس. production: php artisan migrate --force
php artisan storage:link
php artisan admin:create               # أنت تكتب الاسم والإيميل وكلمة السر
```
ثم تدخل لوحة الإدارة وتفعّل الرمز الثاني ([12-accounts.md](12-accounts.md)).

### 4. النشر من GitHub ([D-178](decisions.md))
**سكربت النشر في Forge** (Site ← Deployments ← Deploy script):
```
cd /home/forge/staging.<الدومين>
git pull origin $FORGE_SITE_BRANCH
$FORGE_COMPOSER install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci
npm run build
$FORGE_PHP artisan migrate --force
$FORGE_PHP artisan optimize
$FORGE_PHP artisan queue:restart
( flock -w 10 9 || exit 1; echo 'Restarting FPM...'; sudo -S service $FORGE_PHP_FPM reload ) 9>/tmp/fpmlock
```

**`.github/workflows/tests.yml`** فيه شغلتين بعد `tests`، على فرع `main` بس:
| الشغلة | متى | وش تسوي |
|---|---|---|
| `deploy-staging` | بعد نجاح `tests`، مع كل push على `main` ومع "Run workflow" | `curl -fsS -X POST "$FORGE_STAGING_DEPLOY_URL"` |
| `deploy-production` | بس لما تضغط "Run workflow" على `main` في صفحة Actions، بعد `deploy-staging` ([D-438](decisions.md)). وما يشتغل مع أي push | `curl -fsS -X POST "$FORGE_PRODUCTION_DEPLOY_URL"` |

- الرابطين من Forge (Deployments ← Deploy hook)، وينحطون في GitHub ← Settings ← Secrets بنفس الأسماء. ما ينكتبون في الكود.
- لين يتجهز production، رابطه ما ينحط، وشغلة `deploy-production` تتخطى بدون فشل. ونفس الشي لـ staging لين ينحط رابطه.
- الترتيب مهم: أول تسوي بيئة `production` في GitHub (Settings ← Environments) وتحط نفسك في "Required reviewers"، وبعدها تحط `FORGE_PRODUCTION_DEPLOY_URL` كـ secret داخل البيئة نفسها، مو secret عام. كذا الرابط ما يوصله إلا شغل وافقت عليه.
- النشر على production يبدأ بضغطة "Run workflow" منك ([D-438](decisions.md))، وبعدها ضغطة "Approve" لو بيئة `production` فيها "Required reviewers". يعني حتى لو الإعداد ده اتنسى، الـ push لوحده ما ينشر على production.
- **2026-12-17:** الـ run رقم 36 بيّن إن `deploy-production` اشتغل بعد الـ push على طول من غير ما ينتظر موافقة، يعني بيئة `production` في GitHub لسه ما فيها "Required reviewers". وغالباً ما نشر شي لأن الشغلة خلصت في 3 ثواني، بس السجل ما ينفتح إلا بتسجيل دخول فما تأكدت.

**مثال:** ترفع commit على `main` ← الاختبارات تنجح ← staging ينشر في دقيقتين تقريباً، وبس. ولما تبغى production: Actions ← tests ← Run workflow على `main` ← الاختبارات ← staging ← GitHub يوقف ينتظر موافقتك ← production.

### 5. تجربة staging ("نختبر اللي سويناه")
| # | وش نجرب | المتوقع |
|---|---|---|
| ST-01 | الصفحة بدون كلمة سر الموقع | تطلب كلمة سر |
| ST-02 | رحلة الشراء عند الاستلام: حالات [10-testing.md](10-testing.md) الجزء 6.3 | نفس نتائج local. الرمز يطلع في سجل الخادم |
| ST-03 | التاجر: [10-testing.md](10-testing.md) الجزء 6.5 | نفس نتائج local |
| ST-04 | الإدارة: [10-testing.md](10-testing.md) الجزء 6.6، والرمز الثاني | نفس نتائج local |
| ST-05 | صفحات الأخطاء: رابط غلط في المتجر واللوحتين | بالعربي ([D-172](decisions.md)) |
| ST-06 | `php artisan backup:nightly` | ملف مشفر في bucket جدة |
| ST-07 | الاستعادة: [09-security.md](09-security.md) الجزء 5.1 على قاعدة مؤقتة | الجداول والملفات تطابق ([D-158](decisions.md)) |
| ST-08 | التنبيه: `backup:nightly` و `BACKUP_ARCHIVE_PASSWORD` فاضي مؤقتاً | إيميل يوصل `ALERT_MAIL_TO`. والجوال يتسجل في السجل لأن تقنيات ما انحطت |
| ST-09 | `php artisan schedule:list` و Forge daemons | الأوامر موجودة والـ worker شغال |
| ST-10 | `APP_DEBUG`: رابط يرجع خطأ خادم | صفحة 500 العربية بدون تفاصيل |
| ST-11 | GitHub Actions | `tests` و `deploy-staging` نجحوا. يغلق بند GitHub Actions في جدول "اختبارات مؤجلة" |

النتائج تنكتب في هذا الجدول، والأخطاء في [10-testing.md](10-testing.md) الجزء 7 بنفس الترقيم (BUG-009...).

### 6. production (بعد موافقتك الصريحة بس)
1. الشروط قبل: ST-01 إلى ST-11 نجحت، وتقنيات شغالة و TC-014 نجحت ([D-180](decisions.md))، والحالات المؤجلة انحلت أو قررت تتأجل لبعد الإطلاق ([D-182](decisions.md)).
2. الجزء 3 كامل بقيم production، بدون Security Rules، و `SMS_DRIVER=taqnyat`.
3. رابط `FORGE_PRODUCTION_DEPLOY_URL` في GitHub، وموافقتك على أول نشر.
4. الجزء 3.7 بدون `--seed`.
5. قائمة التحقق (الجزء 7) بند بند.
6. طلب حقيقي واحد يكتمل (معيار الإنجاز).

### 7. قائمة التحقق قبل الإطلاق
- [ ] الدومين يفتح على خادم production، و `www` يحول له.
- [ ] الشهادة شغالة، و http يحول لـ https، وتاريخ التجديد ظاهر في Forge.
- [ ] `APP_ENV=production` و `APP_DEBUG=false` و `LOG_LEVEL=warning`.
- [ ] `.env` صلاحيته `600`.
- [ ] الـ scheduler كل دقيقة، و `schedule:list` فيه أوامر النسخ.
- [ ] الـ queue worker شغال.
- [ ] أول نسخة احتياطية وصلت bucket production، والتنبيه بالإيميل وصل في تجربة.
- [ ] تقنيات: رمز دخول وصل جوال حقيقي.
- [ ] Moyasar: المفاتيح فاضية والبطاقة ما تظهر، أو مفاتيح live لو قررت ترجع ([D-174](decisions.md)).
- [ ] ما فيه بيانات تجريبية: صفر تجار وصفر طلبات قبل أول تاجر حقيقي.
- [ ] حساب السوبر أدمن عليه الرمز الثاني.
- [ ] ما فيه كلمة سر على الموقع (Security Rules مو مفعلة).
- [ ] صفحة 404 و 500 بالعربي.

### 8. الرجوع (rollback)
**متى:** بعد نشر، لو صار واحد من هذي: الموقع يطلع 500، أو الطلب ما يكتمل، أو صفحة أساسية خربت، أو البيانات تطلع غلط.

| الحالة | كيف | كم ياخذ |
|---|---|---|
| الكود بس | `git revert <commit>` ورفعه على `main`، والنشر يمشي من GitHub (staging ثم موافقتك على production) | 5 إلى 10 دقايق |
| الكود و migration جديدة | `php artisan down`، ثم `php artisan migrate:rollback --step=1` (كل migrations فيها `down()`)، ثم رجوع الكود مثل فوق، ثم `php artisan up` | 10 إلى 15 دقيقة |
| البيانات خربت | `php artisan down`، والاستعادة من آخر نسخة ([09-security.md](09-security.md) الجزء 5.1). اللي انضاف بعد 03:00 يروح، فهذي آخر حل وتحتاج موافقتك | 30 دقيقة تقريباً |

### 9. اللي يحتاجك
- اسم الدومين ([Q-06](open-questions.md)).
- فتح الحسابات بنفسك لأن فيها بطاقة دفع وكلمات سر: Oracle Cloud، و Laravel Forge، و Resend.
- الدخول على مسجل الدومين لسجلات الـ DNS والـ DKIM.
- GitHub: الـ secrets في الجزء 4، وبيئة `production` وأنت فيها الموافق.
- كل كلمات السر والمفاتيح في `.env` على الخادم، وأنت تحطها.

### 10. المراقبة بعد الإطلاق
| وش نراقب | كيف | التنبيه |
|---|---|---|
| النسخ الاحتياطي | `backup:monitor` كل يوم 09:00 | إيميل لـ `ALERT_MAIL_TO` ورسالة جوال ([D-190](decisions.md)) |
| الخادم: القرص والمعالج والذاكرة | Oracle Monitoring ← Alarms: القرص فوق 80%، والمعالج فوق 85% لمدة 10 دقايق | إيميل من Oracle لـ نفس الإيميل |
| الأخطاء | سجل التطبيق في Forge ← Logs | ما فيه تنبيه. صاحب المتجر يشوفه كل يوم أول 3 أيام ([D-183](decisions.md)) |
| الطلبات | لوحة الإدارة ← الطلبات | يشوفها صاحب المتجر كل يوم |

### 11. التعديلات على الكود
| الملف | التعديل |
|---|---|
| `database/seeders/DatabaseSeeder.php` | البيانات التجريبية على `staging` كمان ([D-166](decisions.md)). production أبداً |
| `app/Backups/AlertOwner.php` | إيميل لـ `ALERT_MAIL_TO` جنب الجوال ([D-190](decisions.md)) |
| `config/mail.php` | `alert_to` من `ALERT_MAIL_TO` |
| `app/Mail/BackupAlert.php` | الإيميل: نفس نص رسالة الجوال، بدون السبب التقني |
| `lang/ar/backup.php` | عنوان الإيميل |
| `composer.json` | `symfony/postmark-mailer` و `symfony/http-client` |
| `.github/workflows/tests.yml` | شغلتين النشر (الجزء 4) |
| `.env.example` | `ALERT_MAIL_TO` و `POSTMARK_API_KEY` |
| `tests/Feature/` | الإيميل ينرسل مع الجوال، ولو واحد فشل الثاني ينرسل. والـ seeder يحط البيانات على staging وما يحطها على production |

## القرارات المرتبطة
[D-030](decisions.md)، [D-154](decisions.md) إلى [D-159](decisions.md)، [D-166](decisions.md)، [D-174](decisions.md) إلى [D-192](decisions.md)، [D-499](decisions.md).

## المهام
- [x] الأسئلة (D-176 إلى D-190).
- [x] اعتماد التوثيق ([D-191](decisions.md)).
- [x] تعديلات الكود (الجزء 11) واختباراتها: `tests/Feature/DeploymentTest.php`.
- [ ] الحسابات والدومين (أنت، الجزء 9).
- [ ] تجهيز staging (الجزء 3) وربط النشر (الجزء 4).
- [ ] تجربة staging (الجزء 5).
- [ ] الحالات المؤجلة وتقنيات ([open-questions.md](open-questions.md)).
- [ ] موافقتك على production، ثم الجزء 6 و 7.

## معيار الإنجاز
- ST-01 إلى ST-11 نجحت.
- كل بنود قائمة التحقق (الجزء 7) عليها علامة.
- طلب حقيقي واحد على الأقل اكتمل على production.
- 00-index.md كل أقسامه "منجز" أو "ملغي حالياً".
- نفذت قائمة "قبل ما تقفل أي قسم".

## أسئلة مفتوحة
- [Q-06](open-questions.md): اسم الدومين.

## اقتراحات (غير معتمدة)
- خدمة تراقب إن الموقع شغال كل دقيقة وترسل إيميل لو وقف (مثل UptimeRobot أو Oh Dear).
- إيميل تلقائي لما ينكتب خطأ في سجل التطبيق، بدل ما ينشاف يدوي.
- النشر بدون توقف (zero-downtime) في Forge لو الخطة توفره.

## ملفات مرتبطة
- [09-security.md](09-security.md): النسخ والاستعادة والإعدادات للنشر (الجزء 11).
- [10-testing.md](10-testing.md): حالات الاختبار.
- [open-questions.md](open-questions.md): جدول "اختبارات مؤجلة".
- [prompts/11-deployment.md](prompts/11-deployment.md): برومت القسم.
