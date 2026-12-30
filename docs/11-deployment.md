# القسم 11: النشر
> الحالة: قيد التنفيذ — آخر تحديث: 2026-12-30
>
> staging و production شغالين على استضافة Hostinger المشتركة ([D-513](decisions.md))، والمنفذ فعلاً وأوامر الرفع في [الجزء 12](#12-المنفذ-فعلاً-استضافة-مشتركة-d-513). الأجزاء 2 إلى 4 خطة الـ VPS ([D-505](decisions.md) إلى [D-507](decisions.md)) وما تنفذت، وباقية مرجع لو انتقلنا له.

## الهدف
- نجهز staging وننشر عليه تلقائي من GitHub بعد نجاح الاختبارات، ونجرب عليه اللي سويناه: رحلة الشراء عند الاستلام، واللوحتين، والنسخ والاستعادة.
- production يتجهز بنفس الخطوات، بس ما ينشر إلا بعد شروط [D-182](decisions.md) وموافقتك الصريحة.

## التفاصيل

### 1. اللي تقرر
| البند | القرار |
|---|---|
| نطاق القسم | staging أول، و production بعد ما ينجح staging وبموافقتك الصريحة ([D-182](decisions.md)) |
| مكان البيانات | خارج مصر، في موقع خادم Hostinger ([D-505](decisions.md)). ألمانيا ([D-507](decisions.md)) |
| الاستضافة | خادم Ubuntu 24.04 في Hostinger ([D-505](decisions.md))، VPS خطة KVM 2 فيه الموقعين ([D-507](decisions.md)). يتجهز بالأوامر مباشرة بدون Forge ([D-506](decisions.md)) |
| الدومين والشهادة | staging على `staging.<الدومين>`. الشهادة Let's Encrypt عن طريق certbot وتتجدد تلقائي ([D-177](decisions.md)) |
| النشر | GitHub Actions: staging تلقائي بعد نجاح الاختبارات، و production بموافقة يدوية ([D-178](decisions.md)) |
| الدخول على staging | كلمة سر على الموقع كله ([D-179](decisions.md)) |
| الدخول | المشتري والتاجر بحساب Google أو الإيميل، والرموز بالإيميل ([14-egypt.md](14-egypt.md)). مافيش رسائل جوال |
| الدفع | عند الاستلام بس ([D-217](decisions.md)) |
| النسخ الاحتياطي | تخزين خارجي متوافق مع S3، و bucket لكل بيئة، وشغال على staging كمان ([D-154](decisions.md)، [D-181](decisions.md))، في Cloudflare R2 ([D-508](decisions.md)) |
| التنبيهات | إيميل لـ `ALERT_MAIL_TO` عن طريق Resend، وإشعار في لوحة الإدارة ([D-183](decisions.md)، [D-499](decisions.md)) |
| المزامنة الأولى | انشالت ([D-184](decisions.md)) |

### 2. شكل البيئتين
| | staging | production |
|---|---|---|
| الخادم | VPS واحد في Hostinger: KVM 2 بمعالجين و 8 جيجا ذاكرة و 100 جيجا NVMe | نفس الخادم، بموقع ومستخدم نظام منفصلين |
| الرابط | `https://staging.<الدومين>` | `https://<الدومين>` |
| قاعدة البيانات | MySQL 8.4، قاعدة `talabat_farida_staging` بمستخدم لها | قاعدة `talabat_farida` بمستخدم ثاني، وما يدخل واحد على قاعدة الثاني |
| البيانات | التجريبية من الـ seeders ([D-166](decisions.md)) | فاضية: بدون بيانات تجريبية أبداً |
| مستخدم النظام والمجلد | `farida-staging`، `/home/farida-staging/app` | `farida`، `/home/farida/app` |
| `APP_ENV` | `staging` | `production` |
| كلمة سر على الموقع | نعم | لا |
| الإيميلات | Resend، بمفتاح staging | Resend، بمفتاح production |
| bucket النسخ | `talabat-farida-backups-staging` | `talabat-farida-backups-production` |

البيانات التجريبية ما تحتاج مسح قبل الإطلاق: production قاعدة ثانية بمستخدم ثاني، وما يدخلها seeder تجريبي.

### 3. تجهيز بيئة (مرة وحدة لكل بيئة)
الأوامر لـ staging. لـ production نفسها بالقيم في الجزء 2.

**3.1 الخادم في Hostinger** (أنت، من hPanel):
1. VPS ← KVM 2 ← ألمانيا ([D-507](decisions.md)). مدة العقد تختارها أنت بعد ما تشوف سعر السنة وسعر السنتين. الموقع ما يتغير بعد التجهيز إلا بإعادة تثبيت الخادم.
2. نظام التشغيل: Ubuntu 24.04 نظيف، بدون لوحة تحكم (cPanel وأمثالها).
3. تحط المفتاح العام لـ SSH من جهازك (ملف `.pub` بس)، وكلمة سر root عندك أنت بس. جهازك ما فيه مفتاح SSH للحين (2026-12-22)، فيتعمل أول.
4. لو جدار Hostinger الناري مفعل: تفتح المنافذ 22 و 80 و 443 بس.

**3.2 تجهيز الخادم** (أنا بالأوامر عن طريق SSH من جهازك، وأعرض عليك الأوامر قبل ما تتنفذ):
1. **النظام:** تحديث الحزم، و `unattended-upgrades` لتحديثات الأمان التلقائية، و swap حجمه 2 جيجا، وتوقيت الخادم UTC.
2. **الحماية:** جدار `ufw` يفتح 22 و 80 و 443 بس، و `fail2ban`، والدخول بمفتاح SSH بس (بدون كلمة سر، وبدون دخول root مباشر بعد ما يتجرب مستخدم الإدارة).
3. **البرامج:** Nginx، و PHP 8.5 (FPM و CLI) بالامتدادات في [15-pre-launch.md](15-pre-launch.md) الجزء 7، و MySQL 8.4 من مستودع MySQL الرسمي ويسمع على `127.0.0.1` بس، و Composer، و Node 22 زي GitHub Actions. لو PHP 8.5 أو MySQL 8.4 ما توفر على Ubuntu 24.04، أوقف وأرجع لك بالخيارات.
4. **لكل بيئة:** مستخدم نظام و PHP-FPM pool وقاعدة ومستخدم قاعدة لحالها (الجزء 2). مستخدم staging ما يقرأ ملفات production.
5. **الكود:** نسخة من المستودع `elsayedfettouh-ui/talabat-farida` فرع `main` بـ deploy key للقراءة بس.
6. **PHP:** `upload_max_filesize = 10M` و `post_max_size = 100M`، و `client_max_body_size 100M` في Nginx.
7. **الـ queue worker:** خدمة systemd لكل بيئة: `php8.5 artisan queue:work --tries=3 --max-time=3600`، و `Restart=always`، وتشتغل بعد إعادة تشغيل الخادم.
8. **الـ scheduler:** cron لمستخدم كل بيئة كل دقيقة: `php8.5 artisan schedule:run` (النسخ الاحتياطي وتنظيف الإشعارات).
9. **كلمة سر staging** ([D-179](decisions.md)): `auth_basic` في Nginx. أنت تكتب كلمة السر على الخادم بنفسك.
10. **الشهادة:** certbot بعد ما يشتغل الـ DNS (3.3)، وتجربة التجديد بـ `certbot renew --dry-run`.
11. **الدخول على الخادم وسجلاته:** مفتاح SSH حقك بس ([D-180](decisions.md)).

**3.3 الـ DNS** (أنت، عند مسجل الدومين): سجل `A` باسم `staging` لعنوان الخادم. ولـ production سجل `A` للدومين نفسه، و `www` إذا تبيه.

**3.4 تخزين النسخ في Cloudflare R2** ([D-508](decisions.md)):
1. R2 ← Create bucket: bucket خاص `talabat-farida-backups-staging`.
2. R2 ← API Tokens: مفتاح للـ bucket ده بس، قراءة وكتابة، تحطه في `.env` الخادم بس.
3. الـ endpoint: `https://<ACCOUNT_ID>.r2.cloudflarestorage.com`.

**3.5 Resend** ([D-499](decisions.md)):
1. حساب بالخطة المجانية: 3,000 إيميل شهرياً، وبحد 100 في اليوم.
2. Domains ← Add Domain: دومين الإرسال، وتنحط سجلات الـ DNS (SPF و DKIM) زي ما تطلع في لوحة Resend بالضبط عند مسجل الدومين. التوثيق غالباً في 15 دقيقة، وممكن ياخذ 72 ساعة.
3. API Keys: مفتاح لكل بيئة، تحطه في `.env` الخادم بس (`MAIL_PASSWORD`).
4. `MAIL_FROM_ADDRESS` لازم يكون على الدومين الموثق نفسه.

**3.6 `.env` على الخادم.** أنا أجهز الملف بالأسماء، وأنت تفتحه عن طريق SSH وتحط القيم السرية:
| المتغير | staging |
|---|---|
| `APP_ENV` | `staging` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://staging.<الدومين>` |
| `APP_KEY` | `php artisan key:generate` يحطه |
| `LOG_STACK`، `LOG_DAILY_DAYS`، `LOG_LEVEL` | `daily`، `14`، `warning` ([D-159](decisions.md)) |
| `DB_DATABASE`، `DB_USERNAME`، `DB_PASSWORD` | من الجزء 2، وكلمة السر تتولد على الخادم وتنكتب في `.env` بس |
| `SESSION_SECURE_COOKIE` | `true` |
| `QUEUE_CONNECTION`، `CACHE_STORE`، `SESSION_DRIVER` | `database` |
| `MAIL_MAILER`، `MAIL_HOST`، `MAIL_PORT`، `MAIL_USERNAME` | `smtp`، `smtp.resend.com`، `587`، `resend` |
| `MAIL_PASSWORD`، `MAIL_FROM_ADDRESS`، `MAIL_FROM_NAME` | منك: مفتاح Resend من 3.5، وإيميل واسم المرسل |
| `ALERT_MAIL_TO` | إيميل التنبيهات |
| `GOOGLE_CLIENT_ID`، `GOOGLE_CLIENT_SECRET` | منك، بـ secret جديد ([15-pre-launch.md](15-pre-launch.md) الجزء 6) |
| `GOOGLE_REDIRECT_URI` | `https://staging.<الدومين>/auth/google/callback`، ونفسه ينضاف في Google Cloud Console |
| `BACKUP_DISK` | `local-backups,backups` ([D-518](decisions.md)) |
| `BACKUP_ARCHIVE_PASSWORD` | منك |
| `BACKUP_S3_KEY`، `BACKUP_S3_SECRET` | من 3.4 |
| `BACKUP_S3_REGION` | `auto` |
| `BACKUP_S3_BUCKET` | `talabat-farida-backups-staging` |
| `BACKUP_S3_ENDPOINT` | من 3.4 |

بعدها على الخادم: `chmod 600 .env`. وتحفظ نسخة من `APP_KEY` و `BACKUP_ARCHIVE_PASSWORD` عندك برا الخادم: من غيرهم النسخة ما تنفتح، والـ IBAN المشفر ما ينقرأ.

**3.7 أول نشر** (بعد ما يشتغل الجزء 4):
```
php artisan migrate --force --seed     # staging بس. production: php artisan migrate --force
php artisan storage:link
php artisan products:images            # نسخ الصور الصغيرة و JPG
php artisan admin:create               # أنت تكتب الاسم والإيميل وكلمة السر
```
ثم تدخل لوحة الإدارة وتفعّل الرمز الثاني ([12-accounts.md](12-accounts.md)).

### 4. النشر من GitHub ([D-178](decisions.md))
**سكربت النشر** `deploy/deploy.sh` في المستودع، يشتغل بمستخدم البيئة، ويوقف عند أول خطأ:
```
cd ~/app
git pull --ff-only origin main
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci
npm run build
php8.5 artisan migrate --force
php8.5 artisan optimize
php8.5 artisan queue:restart
sudo systemctl reload php8.5-fpm       # الأمر الوحيد المسموح للمستخدم بـ sudo
```

**الاتصال من GitHub:** مفتاح SSH خاص بالنشر لكل بيئة، ومربوط على الخادم بـ `command=` و `restrict`، يعني ما يقدر يعمل شي غير تشغيل سكربت النشر، حتى لو تسرب.

**`.github/workflows/tests.yml`** فيه شغلتين بعد `tests`، على فرع `main` بس. الحين تنادي رابط Forge، وتتعدل لـ SSH:
| الشغلة | متى | وش تسوي |
|---|---|---|
| `deploy-staging` | بعد نجاح `tests`، مع كل push على `main` ومع "Run workflow" | SSH على الخادم بمستخدم `farida-staging`، ويشتغل السكربت |
| `deploy-production` | بس لما تضغط "Run workflow" على `main` في صفحة Actions، بعد `deploy-staging` ([D-438](decisions.md)). وما يشتغل مع أي push | نفسه بمستخدم `farida` |

- الـ secrets في GitHub ← Settings ← Secrets، أنت تحطها: `DEPLOY_HOST`، و `DEPLOY_KNOWN_HOSTS` (بصمة الخادم)، و `STAGING_DEPLOY_KEY`، و `PRODUCTION_DEPLOY_KEY`. ما تنكتب في الكود.
- لين ينحط مفتاح البيئة، شغلتها تتخطى بدون فشل.
- الترتيب مهم: أول تسوي بيئة `production` في GitHub (Settings ← Environments) وتحط نفسك في "Required reviewers"، وبعدها تحط `PRODUCTION_DEPLOY_KEY` كـ secret داخل البيئة نفسها، مو secret عام. كذا المفتاح ما يوصله إلا شغل وافقت عليه.
- النشر على production يبدأ بضغطة "Run workflow" منك ([D-438](decisions.md))، وبعدها ضغطة "Approve" لو بيئة `production` فيها "Required reviewers". يعني حتى لو الإعداد ده اتنسى، الـ push لوحده ما ينشر على production.
- **2026-12-17:** الـ run رقم 36 بيّن إن `deploy-production` اشتغل بعد الـ push على طول من غير ما ينتظر موافقة، يعني بيئة `production` في GitHub لسه ما فيها "Required reviewers". اتعالج في الملف بـ [D-438](decisions.md)، والإعداد في GitHub لسه عليك.

**مثال:** ترفع commit على `main` ← الاختبارات تنجح ← staging ينشر في دقيقتين تقريباً، وبس. ولما تبغى production: Actions ← tests ← Run workflow على `main` ← الاختبارات ← staging ← GitHub يوقف ينتظر موافقتك ← production.

### 5. تجربة staging ("نختبر اللي سويناه")
| # | وش نجرب | المتوقع |
|---|---|---|
| ST-01 | الصفحة بدون كلمة سر الموقع | تطلب كلمة سر |
| ST-02 | رحلة الشراء عند الاستلام: حالات [10-testing.md](10-testing.md) الجزء 6.3، والدخول بـ Google | نفس نتائج local، والإيميل يوصل صندوق حقيقي |
| ST-03 | التاجر: [10-testing.md](10-testing.md) الجزء 6.5 | نفس نتائج local |
| ST-04 | الإدارة: [10-testing.md](10-testing.md) الجزء 6.6، والرمز الثاني | نفس نتائج local |
| ST-05 | صفحات الأخطاء: رابط غلط في المتجر واللوحتين | بالعربي ([D-172](decisions.md)) |
| ST-06 | `php artisan backup:nightly` | ملف مشفر في bucket النسخ |
| ST-07 | الاستعادة: [09-security.md](09-security.md) الجزء 5.1 على قاعدة مؤقتة | الجداول والملفات تطابق ([D-158](decisions.md)) |
| ST-08 | التنبيه: `backup:nightly` و `BACKUP_ARCHIVE_PASSWORD` فاضي مؤقتاً | إيميل يوصل `ALERT_MAIL_TO`، وإشعار في لوحة الإدارة |
| ST-09 | `php artisan schedule:list`، وخدمة الـ worker، وإعادة تشغيل الخادم | الأوامر موجودة، والـ worker والموقع يرجعون لحالهم بعد إعادة التشغيل |
| ST-10 | `APP_DEBUG`: رابط يرجع خطأ خادم | صفحة 500 العربية بدون تفاصيل |
| ST-11 | GitHub Actions | `tests` و `deploy-staging` نجحوا. يغلق بند GitHub Actions في جدول "اختبارات مؤجلة" |

النتائج تنكتب في هذا الجدول، والأخطاء في [10-testing.md](10-testing.md) الجزء 7 بنفس الترقيم (BUG-009...).

### 6. production (بعد موافقتك الصريحة بس)
1. الشروط قبل: ST-01 إلى ST-11 نجحت، والحالات المؤجلة انحلت أو قررت تتأجل لبعد الإطلاق ([D-182](decisions.md))، ورأي المحامي في [Q-348](open-questions.md).
2. الجزء 3 كامل بقيم production، بدون كلمة سر على الموقع.
3. `PRODUCTION_DEPLOY_KEY` في بيئة `production` في GitHub، وموافقتك على أول نشر.
4. الجزء 3.7 بدون `--seed`.
5. قائمة التحقق (الجزء 7) بند بند.
6. طلب حقيقي واحد يكتمل (معيار الإنجاز).

### 7. قائمة التحقق قبل الإطلاق
- [ ] الدومين يفتح على خادم production، و `www` يحول له.
- [ ] الشهادة شغالة، و http يحول لـ https، و `certbot renew --dry-run` ينجح.
- [ ] `APP_ENV=production` و `APP_DEBUG=false` و `LOG_LEVEL=warning`.
- [ ] `.env` صلاحيته `600`.
- [ ] الـ scheduler كل دقيقة، و `schedule:list` فيه أوامر النسخ.
- [ ] الـ queue worker شغال.
- [ ] أول نسخة احتياطية وصلت bucket production، والتنبيه بالإيميل وصل في تجربة.
- [ ] Google: دخول مشتري وتاجر بحساب حقيقي على الدومين.
- [ ] Resend: إيميل طلب وصل صندوق حقيقي من عنوان الدومين.
- [ ] ما فيه بيانات تجريبية: صفر تجار وصفر طلبات قبل أول تاجر حقيقي.
- [ ] حساب السوبر أدمن عليه الرمز الثاني.
- [ ] ما فيه كلمة سر على موقع production (`auth_basic` على staging بس).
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
- فتح الحسابات بنفسك لأن فيها بطاقة دفع وكلمات سر: Hostinger، و Cloudflare (للنسخ)، و Resend (جاهز).
- مفتاح SSH على جهازك (3.1).
- الدخول على مسجل الدومين لسجلات الـ DNS والـ DKIM.
- GitHub: الـ secrets في الجزء 4، وبيئة `production` وأنت فيها الموافق.
- كل كلمات السر والمفاتيح في `.env` على الخادم، وأنت تحطها.

### 10. المراقبة بعد الإطلاق
| وش نراقب | كيف | التنبيه |
|---|---|---|
| النسخ الاحتياطي | `backup:monitor` كل يوم 09:00 | إيميل لـ `ALERT_MAIL_TO` وإشعار في لوحة الإدارة |
| الخادم: القرص والمعالج والذاكرة | لوحة الـ VPS في hPanel | ما فيه تنبيه متأكدين منه. صاحب المتجر يشوفها كل أسبوع |
| الأخطاء | `storage/logs/` على الخادم عن طريق SSH | ما فيه تنبيه. صاحب المتجر يشوفه كل يوم أول 3 أيام ([D-183](decisions.md)) |
| الطلبات | لوحة الإدارة ← الطلبات | يشوفها صاحب المتجر كل يوم |

### 11. التعديلات على الكود
اتعملت 2026-12-06 قبل التحويل لمصر، وبعضها اتغير بعدها ([14-egypt.md](14-egypt.md)).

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

### 12. المنفذ فعلاً: استضافة مشتركة ([D-513](decisions.md))
الموقعين على خطة مشتركة واحدة في Hostinger، والدخول بـ SSH على المنفذ 65002. عنوان الخادم والمستخدم في hPanel (Advanced ← SSH Access)، وما ينكتبوا هنا لأن المستودع عام.

#### 12.1 المجلدات
كلها داخل `~/domains/talabat-farida.com/`:
| المجلد أو الملف | وش فيه |
|---|---|
| `farida-production/` | كود production، بقاعدته و `.env` حقه |
| `farida-staging/` | كود staging، بقاعدته و `.env` حقه. كلمة سر الموقع في `public/.htaccess`، فـ `git status` يعرضه معدل، وهذا طبيعي |
| `public_html/` | اللي يشوفه الزائر: `index.php` يشغل `farida-production`، وروابط (symlinks) لـ `brand` و `build` و `favicon.ico` و `storage`، ورابط `staging` لموقع التجربة |
| `public_html/.htaccess` | نسخة من `public/.htaccess`، ومعها تحويل `www` للدومين الأساسي. ملف لحاله، فما يتغير مع `git pull` |
| `backup-production.sh` | النسخ الاحتياطي (12.5) |
| `.htpasswd-staging` | كلمة سر staging، ما ينحذف |

#### 12.2 اللي ما يشتغل على الخطة المشتركة
`proc_open` و `exec` و `symlink` مقفولة في PHP، فهذي بدائلها:
| الأمر | البديل |
|---|---|
| `composer install` | `composer2 install --no-scripts`، وبعده `php artisan package:discover` (12.4) |
| `php artisan storage:link` | `ln -s` من SSH |
| خدمة `queue:work` دائمة | Cron كل دقيقة بـ `--stop-when-empty` |
| `php artisan schedule:run` و `backup:nightly` | `backup-production.sh` من Cron |

#### 12.3 رفع تعديل
staging أول، وبعد التجربة production. كل أمر يوقف عند أول خطأ.

**staging:**
```
cd ~/domains/talabat-farida.com/farida-staging && \
git pull --ff-only && \
php artisan migrate --force && \
php artisan optimize && \
git log -1 --oneline && echo "=== STAGING DONE ==="
```

**production**، وقبله نسخة احتياطية:
```
cd ~/domains/talabat-farida.com && \
bash backup-production.sh && \
cd farida-production && \
git pull --ff-only && \
php artisan migrate --force && \
php artisan optimize && \
git log -1 --oneline && echo "=== PRODUCTION DONE ==="
```
- لو ما طلع السطر الأخير، ما ينعاد الأمر قبل ما ينقرأ الخطأ.
- أي تغيير في `.env` يحتاج `php artisan optimize` بعده.

#### 12.4 لو التعديل فيه مكتبات أو تصميم
- **`composer.lock` تغير:** بعد `git pull` وقبل `migrate`:
  ```
  composer2 install --no-scripts && \
  rm -f bootstrap/cache/packages.php bootstrap/cache/services.php && \
  php artisan package:discover
  ```
- **`resources/css` أو `resources/js` تغير، أو كلاس Tailwind جديد في صفحة:** `public/build` مو في git. ينبني على جهاز التطوير وينرفع مكان القديم في مجلد كل موقع:
  ```
  npm ci
  npm run build
  scp -P 65002 -r public/build USER@HOST:domains/talabat-farida.com/farida-staging/public/
  ```
  وبعد التجربة نفس أمر `scp` على `farida-production`.

#### 12.5 المهام المجدولة والنسخ
Cron في hPanel (Advanced ← Cron Jobs)، وتوقيت الخادم UTC:
| الموعد | المهمة |
|---|---|
| كل دقيقة | `artisan queue:work --stop-when-empty --tries=3 --max-time=55`، مهمة لكل موقع |
| `0 1 * * *` | `backup-production.sh` |

- **السكربت:** `mysqldump` للقاعدة، ثم `backup:run --only-files` يحط ملف القاعدة مع الصور وملفات التجار في zip مشفر، ثم `backup:clean` و `notifications:prune`. ينتهي بـ `=== BACKUP DONE ===`، ولو فشل يرسل لـ `ALERT_MAIL_TO`.
- **المكان:** `storage/app/backups` داخل `farida-production`، وآخر 14 يوم. يعني على نفس الخادم، لين يتجهز Cloudflare R2 ([D-508](decisions.md)). بعد R2: آخر نسخة على الخادم، و 14 يوم في R2 ([D-518](decisions.md)).
- **تشغيل R2:** bucket خاص، ومفتاح Object Read & Write له بس. ثم داخل `farida-production`:
  ```
  bash deploy/r2-setup.sh BUCKET https://ACCOUNT_ID.r2.cloudflarestorage.com
  ```
  يسأل عن المفتاحين بدون ما يظهرون، ويجربهم على الـ bucket (كتابة وقراءة ومسح)، ثم يحط `BACKUP_DISK=local-backups,backups`. لو التجربة فشلت يرجع `.env` زي ما كان. وتغيير المفتاح بعدين بنفس الأمر.
- **الفحص اليومي** ([D-519](decisions.md)): من جهازك بأمر واحد، بدون ما تدخل الخادم:
  ```
  ssh -p PORT USER@HOST "bash domains/talabat-farida.com/farida-production/deploy/backup-check.sh"
  ```
  أو من داخل `farida-production`: `bash deploy/backup-check.sh`. ينتهي بـ `=== BACKUP OK ===` أو `=== BACKUP PROBLEM ===` ومعه السبب. على staging يطلع مشكلة دايماً، لأن ما له نسخ.
- **الاستعادة:** خطوات [09-security.md](09-security.md) الجزء 5.1، بفرق واحد: ملف القاعدة داخل الـ zip هو `private/backup-db/database.sql` بدل `db-dumps/`.
- staging ما له نسخ، لأن بياناته تجريبية.

#### 12.6 الرجوع
- **الكود بس:** `git revert` على جهاز التطوير، ثم رفع عادي (12.3).
- **فيه migration:** على الخادم وهو على الكود الجديد، `php artisan down` ثم `php artisan migrate:rollback --step=N` (N عدد الـ migrations في التعديل)، وبعدها رجوع الكود، ثم `php artisan up`. الرجوع لكود قبل موظفين الإدارة له تنبيه في [08-admin.md](08-admin.md) الجزء 6.1.

#### 12.7 GitHub Actions
الاختبارات تشتغل مع كل رفع. شغلتين النشر في `.github/workflows/tests.yml` تتخطى لأن روابطها مو محطوطة، والنشر يدوي بأوامر 12.3.

#### 12.8 حد اتصالات قاعدة البيانات ([D-526](decisions.md))
- **الحد:** Hostinger تسمح للخطة كلها بـ 20 اتصال MySQL جديد في الثانية، والموقعين (production و staging) يتقاسموها. كل صفحة تفتح اتصال واحد. اللي يزيد يترفض بـ `SQLSTATE[HY000] [2002] Operation not permitted`، والزائر يشوف "حدث خطأ لدينا" (500).
- **اللي حصل (2026-12-25 10:41:51 UTC):** 22 صفحة منتج انفتحت في نفس اللحظة من فحص، و 3 منها ترفضت. ما كان فيه أخطاء سيرفر غيرها في سجل Hostinger.
- **الحل:** `app/Support/RetryingMySqlConnector.php` ينتظر ويجرب تاني، لين 4 مرات، وكل انتظار أقل من ثانية (أقصى مجموع 2.7 ثانية). بعدها يطلع الخطأ مثل قبل. الرفض يصير قبل أي كتابة، فما يتكرر طلب ولا يضيع. باقي أخطاء القاعدة ما تتغير.
- **المتابعة:** الاتصالات المرفوضة تنكتب على الخادم في `.logs/mysql_connection_limit.log`. لو صارت كثيرة في الاستخدام العادي، الخطوة الجاية اتصالات دائمة (`PDO::ATTR_PERSISTENT`) أو VPS.
- **الفحص الجماعي للروابط:** يكون واحد ورا الثاني، ما يكون دفعة وحدة، لأن staging يستهلك من نفس حد production.

## القرارات المرتبطة
[D-030](decisions.md)، [D-154](decisions.md) إلى [D-159](decisions.md)، [D-166](decisions.md)، [D-174](decisions.md) إلى [D-192](decisions.md)، [D-499](decisions.md)، [D-505](decisions.md) إلى [D-508](decisions.md)، [D-513](decisions.md).

## المهام
- [x] الأسئلة (D-176 إلى D-190).
- [x] اعتماد التوثيق ([D-191](decisions.md)).
- [x] تعديلات الكود (الجزء 11) واختباراتها: `tests/Feature/DeploymentTest.php`.
- [x] اختيار Hostinger والخادم والنسخ ([D-505](decisions.md) إلى [D-508](decisions.md)).
- [ ] `deploy/deploy.sh` وتعديل شغلتين النشر من Forge لـ SSH (الجزء 4).
- [x] الحسابات والدومين: Hostinger و Resend و `talabat-farida.com`.
- [x] تجهيز staging و production على الاستضافة المشتركة (الجزء 12).
- [x] Cloudflare R2 للنسخ، وتجربة استعادة ([D-508](decisions.md))، نجحت 2026-12-27 ([09-security.md](09-security.md) الجزء 5.2).
- [ ] تجربة staging (الجزء 5).
- [ ] الحالات المؤجلة ([open-questions.md](open-questions.md)).
- [ ] موافقتك على production، ثم الجزء 6 و 7.

## معيار الإنجاز
- ST-01 إلى ST-11 نجحت.
- كل بنود قائمة التحقق (الجزء 7) عليها علامة.
- طلب حقيقي واحد على الأقل اكتمل على production.
- 00-index.md كل أقسامه "منجز" أو "ملغي حالياً".
- نفذت قائمة "قبل ما تقفل أي قسم".

## أسئلة مفتوحة
- [Q-348](open-questions.md): رأي المحامي.

## اقتراحات (غير معتمدة)
- خدمة تراقب إن الموقع شغال كل دقيقة وترسل إيميل لو وقف (مثل UptimeRobot أو Oh Dear).
- إيميل تلقائي لما ينكتب خطأ في سجل التطبيق، بدل ما ينشاف يدوي.
- النشر بدون توقف (zero-downtime): كل نشر في مجلد جديد والتحويل له في الآخر.
- لوحة إدارة للخادم مثل Forge قبل فتح المتجر للعملاء ([D-506](decisions.md)).

## ملفات مرتبطة
- [09-security.md](09-security.md): النسخ والاستعادة والإعدادات للنشر (الجزء 11).
- [10-testing.md](10-testing.md): حالات الاختبار.
- [open-questions.md](open-questions.md): جدول "اختبارات مؤجلة".
- [prompts/11-deployment.md](prompts/11-deployment.md): برومت القسم.
