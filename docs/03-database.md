# القسم 03: قاعدة البيانات
> الحالة: منجز — آخر تحديث: 2026-12-04

## الهدف
نصمم كل جداول المتجر متعدد التجار من الصفر في MySQL ([D-019](decisions.md)): الحسابات الثلاثة، والتجار وملفاتهم وموظفينهم، والتصنيفات، والمنتجات ومتغيراتها وموافقتها، والعمولات، والطلبات والطلبات الفرعية. الأقسام اللي بعده (12، 08، 13، 06) تبني على هذي الجداول ([D-043](decisions.md)).

## التفاصيل

### 1. اللي تقرر وتبني عليه الجداول
| الموضوع | القرار |
|---|---|
| مصدر المنتجات | التاجر يضيفها من لوحته، وما فيه ربط محاسبي حالياً ([D-030](decisions.md)) |
| أنواع المستخدمين | السوبر أدمن، والتاجر، والمشتري، وصاحب المتجر يبيع منتجاته ([D-031](decisions.md)) |
| الجداول والـ guards | ثلاث guards: `admin` على `admins`، و `merchant` على `merchant_users`، و `customer` على `customers` ([D-038](decisions.md)، [D-053](decisions.md)) |
| صاحب المتجر | تاجر باسم "طلبات فريدة" في `merchants`، ومنتجاته تنزل بدون موافقة، والطلبات والتقارير بنفس الطريقة للكل ([D-052](decisions.md)) |
| موظفين التاجر | `merchants` للمتجر (الاسم والشعار والملفات والحالة)، و `merchant_users` لحساب التاجر وموظفينه. التاجر يحدد لكل موظف وش يشوف من الخمسة: المنتجات، الطلبات، حالة الطلب، التقرير، بيانات المتجر ([D-041](decisions.md)، [D-053](decisions.md)) |
| تسجيل التاجر | البيانات: الاسم التجاري، اسم المسؤول، الجوال، الإيميل، رقم السجل، رقم الآيبان، الرقم الضريبي، المدينة ([D-054](decisions.md)). الملفات: السجل التجاري والهوية وشهادة الآيبان إجبارية، وشهادة الضريبة إجبارية بس للي يفعّل الضريبة، وخانة ملف إضافي اختيارية. PDF بس، وأقصى 2 ميجا ([D-044](decisions.md)، [D-055](decisions.md)، [D-066](decisions.md)). ينتظر الموافقة ([D-032](decisions.md)) |
| الرفض | السوبر أدمن يكتب سبب لرفض التاجر أو المنتج، والتاجر يشوفه ([D-056](decisions.md)) |
| موافقة المنتج | المنتج الجديد ينتظر الموافقة. أي تعديل على منتج معتمد يرجع للموافقة حتى الكمية، والنسخة المعتمدة تبقى معروضة وتنباع لين الموافقة ([D-032](decisions.md)، [D-046](decisions.md)، [D-057](decisions.md)) |
| حقول المنتج | الاسم، الوصف، السعر، السعر قبل الخصم، الوزن، الكمية، التصنيف، الصور ([D-058](decisions.md)). الـ SKU ينولد تلقائي ويتعدل ([D-067](decisions.md)). لين 8 صور JPG أو PNG أو WebP، وأقصى 2 ميجا للصورة ([D-068](decisions.md)) |
| التصنيفات | عند السوبر أدمن بس، والتاجر يختار منها ([D-047](decisions.md)) |
| العمولة | السوبر أدمن يحددها لكل منتج وقت الموافقة، نسبة من السعر أو مبلغ ثابت على القطعة، وما تنحسب على الشحن ([D-048](decisions.md)، [D-060](decisions.md)، [D-070](decisions.md)). منتجات صاحب المتجر بدون عمولة ([D-074](decisions.md)) |
| الشحن | كل تاجر يحدد مبلغ ثابت لكل طلب فرعي ويشحن طلبه ([D-034](decisions.md)، [D-049](decisions.md)، [D-071](decisions.md)) |
| المتغيرات | المنتج بمتغيرات أو بدونها. كل متغير له سعره وكميته و SKU خاص، مثل "أحمر / كبير"، وأسماء الخيارات يكتبها التاجر بحرية، وبحد أقصى خيارين ([D-050](decisions.md)، [D-059](decisions.md)، [D-069](decisions.md)) |
| الضريبة | كل تاجر يفعلها لمنتجاته حسب تسجيله، ولما تكون مفعلة تنضاف فوق السعر بنسبة وحدة يحددها السوبر أدمن ([D-051](decisions.md)، [D-061](decisions.md)، [D-072](decisions.md)) |
| العملة | السوبر أدمن يختارها من قائمة في لوحته، وتنطبق على الموقع كله. تغييرها يغير الاسم بس والأرقام تبقى ([D-062](decisions.md)، [D-073](decisions.md)) |
| الطلب | طلب رئيسي للمشتري، وطلب فرعي لكل تاجر ([D-034](decisions.md)). الحالات: تم استلام الطلب، تم الشحن، تم التوصيل |
| الفلوس | تجي لصاحب المتجر أول وهو يحولها للتاجر ([D-035](decisions.md)) |
| المشتري | يشتري كضيف أو بحساب، والدخول بالجوال ورمز، ويحفظ أكثر من عنوان ([D-013](decisions.md)، [D-037](decisions.md)، [D-063](decisions.md)) |
| سطر الطلب | ينسخ اسم المنتج والمتغير والسعر وقت الطلب ([D-064](decisions.md)) |
| الحذف | soft delete للتجار والمنتجات والتصنيفات والمشترين، والطلبات ما تنحذف أبداً ([D-065](decisions.md)) |
| اسم التاجر | ما يظهر للمشتري ([D-036](decisions.md)) |
| المبالغ | `decimal` وما تنحفظ float (`CLAUDE.md`) |

### 2. اللي ما ينطبق من برومت القسم
برومت [prompts/03-database.md](prompts/03-database.md) انكتب على أساس النظام المحاسبي. هذي النقاط فيه ما تنطبق حالياً ([D-030](decisions.md)، [D-043](decisions.md)):
- مصدر كل حقل (محاسبي / متجر): كل الحقول من المتجر.
- حقول `external_id` و `synced_at`، وجدول `sync_logs`.
- حماية حقول المحاسبي في الموديل من التعديل.

### 3. قائمة الجداول (معتمدة، [D-075](decisions.md))
18 جدول جديد في أربع مجموعات. الحقول بالتفصيل والـ ERD تجي بعد اعتماد القائمة.

**أ. الحسابات (7)**
| # | الجدول | وش فيه |
|---|---|---|
| 1 | `admins` | السوبر أدمن وموظفين الإدارة: الاسم، الإيميل، كلمة السر، ومفتاح Google Authenticator مشفر ([D-045](decisions.md))، وهل هو سوبر أدمن (`is_primary`)، وصلاحيات الموظف، وتغيير كلمة السر الأولى، والإيقاف، والحذف الناعم ([D-509](decisions.md)) |
| 2 | `merchants` | المتجر نفسه: بيانات التسجيل الثمانية ([D-054](decisions.md))، الشعار، الحالة (ينتظر، معتمد، مرفوض، موقوف)، سبب الرفض، تفعيل الضريبة، تكلفة الشحن الثابتة ([D-071](decisions.md))، وعلامة "صاحب المتجر" لسجل "طلبات فريدة" ([D-052](decisions.md)) |
| 3 | `merchant_documents` | ملفات التاجر: نوع الملف (سجل، هوية، آيبان، ضريبة، إضافي)، ومكانه، واسمه الأصلي، وحجمه ([D-044](decisions.md)، [D-066](decisions.md)) |
| 4 | `merchant_users` | حساب التاجر وموظفينه: الاسم، الإيميل، الجوال، كلمة السر، هل هو الحساب الرئيسي، والصلاحيات الخمس لكل موظف ([D-053](decisions.md)) |
| 5 | `customers` | المشتري المسجل: الجوال والاسم ([D-013](decisions.md)) |
| 6 | `customer_addresses` | عناوين المشتري المحفوظة: الاسم، الجوال، المحافظة (`city`)، المدينة (`area`)، العنوان ([D-063](decisions.md)) |
| 7 | `phone_codes` | رموز الدخول بالجوال للمشتري والتاجر: الجوال، نوع الحساب، الرمز مشفر، وقت الانتهاء، عدد المحاولات ([D-037](decisions.md)) |

**ب. المنتجات (7)**
| # | الجدول | وش فيه |
|---|---|---|
| 8 | `categories` | التصنيفات: الاسم، الرابط، الترتيب ([D-047](decisions.md)) |
| 9 | `products` | المنتج المعتمد اللي يشوفه المشتري: التاجر، التصنيف، الاسم، الوصف، الوزن، الحالة (ينتظر، معتمد، مرفوض)، سبب الرفض، ونوع العمولة وقيمتها ([D-058](decisions.md)، [D-060](decisions.md)) |
| 10 | `product_options` | أسماء الخيارات اللي يكتبها التاجر، مثل "اللون"، وبحد أقصى خيارين للمنتج ([D-059](decisions.md)، [D-069](decisions.md)) |
| 11 | `product_option_values` | قيم كل خيار، مثل "أحمر" و "كبير" |
| 12 | `product_variants` | المتغيرات: SKU، السعر، السعر قبل الخصم، الكمية، وقيمة كل خيار ([D-059](decisions.md)، [D-067](decisions.md)) |
| 13 | `product_images` | صور المنتج وترتيبها، لين 8 صور ([D-068](decisions.md)) |
| 14 | `product_revisions` | التعديل اللي ينتظر الموافقة: نسخة كاملة من المنتج المعدل (الحقول، الخيارات، المتغيرات، الصور)، ومين عدله، والحالة، وسبب الرفض، ومين راجعه ومتى ([D-057](decisions.md)) |

**ج. الطلبات (3)**
| # | الجدول | وش فيه |
|---|---|---|
| 15 | `orders` | الطلب الرئيسي للمشتري: الرقم، المشتري (فاضي للضيف)، الاسم والجوال والعنوان منسوخة، طريقة الدفع، العملة منسوخة، والمجاميع |
| 16 | `merchant_orders` | الطلب الفرعي لكل تاجر: التاجر، الحالة (تم استلام الطلب، تم الشحن، تم التوصيل) وتواريخها، تكلفة الشحن، الضريبة، العمولة، والمجموع ([D-034](decisions.md)، [D-070](decisions.md)) |
| 17 | `order_items` | سطور الطلب الفرعي: المنتج والمتغير، واسم المنتج والمتغير و SKU والسعر منسوخة، الكمية، الضريبة، والعمولة منسوخة وقت الطلب ([D-064](decisions.md)) |

**د. الإعدادات (1)**
| # | الجدول | وش فيه |
|---|---|---|
| 17.1 | `merchant_shipping_rates` | سعر شحن التاجر لمحافظة: السعر، والكيلو الزائد، والمدة، ويوصل أو لا. فريد بالتاجر والمحافظة ([D-511](decisions.md)، [14-egypt.md](14-egypt.md) الجزء 5.1) |
| 18 | `settings` | إعدادات السوبر أدمن: العملة ([D-062](decisions.md))، ونسبة الضريبة ([D-072](decisions.md)) |

**جداول Laravel الموجودة:** `sessions` و `cache` و `cache_locks` و `jobs` و `job_batches` و `failed_jobs` و `password_reset_tokens` تبقى.

**أربع نقاط في التصميم (معتمدة مع القائمة):**
1. **المنتج بدون متغيرات له متغير واحد تلقائي.** فيه الـ SKU والسعر والكمية. كذا السلة والطلبات تتعامل مع المتغيرات بس، بطريقة وحدة للنوعين، والتاجر ما يشوف هذا المتغير.
2. **التعديل اللي ينتظر الموافقة ينحفظ في `product_revisions`.** النسخة المعتمدة في `products` تبقى معروضة وتنباع. لما توافق، التعديل ينسخ على المنتج. المنتج الجديد ما يحتاج هذا الجدول، لأنه ينتظر بحالته في `products`.
3. **جدول `users` الافتراضي من Laravel ينحذف.** الحسابات في الجداول الثلاثة ([D-038](decisions.md))، وجدول `users` فاضي.
4. **مو في هذا القسم:**
   - تحويل فلوس التاجر ([D-035](decisions.md)): مكانه القسم 07.
   - مراحل الدفع والشحنات: القسم 07.

### 4. تفاصيل الجداول (معتمدة، [D-076](decisions.md))

#### قواعد عامة لكل الجداول
- **المفتاح:** `id` رقم `bigint unsigned` يزيد تلقائي، إلا `settings` مفتاحه `key`.
- **الوقت:** `created_at` و `updated_at` في كل جدول.
- **الحذف:** `deleted_at` (soft delete) في `merchants` و `merchant_users` و `customers` و `categories` و `products` و `product_variants` ([D-065](decisions.md)). موظفين التاجر ومتغيرات المنتج داخلين تحت "التجار" و"المنتجات" عشان الطلبات القديمة تبقى مربوطة فيهم. الطلبات ما تنحذف أبداً.
- **المبالغ:** `decimal(12,3)`، وما فيه float ([D-077](decisions.md)). العرض حسب العملة، والريال برقمين. النسب (الضريبة) `decimal(5,2)`، مثل `15.00`.
- **الحالات:** عمود نص `varchar(20)` بقيم ثابتة في الكود (PHP enum)، مو `ENUM` في MySQL، عشان إضافة حالة ما تحتاج تعديل جدول.
- **الملفات:** ملفات التاجر في قرص خاص (`storage/app/private`) ما ينفتح من المتصفح مباشرة. صور المنتجات والشعار في قرص `public`.
- **العلاقات:** كل `_id` عليه foreign key. حذف الأب الفعلي يحذف الأبناء (cascade) في الجداول التابعة بس: ملفات التاجر، العناوين، الخيارات، القيم، الصور، التعديلات. الطلبات تمنع حذف التاجر والمنتج (restrict).

#### أ. الحسابات

**1. `admins`** (guard `admin`)
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `name` | varchar(100) | لا | | |
| `email` | varchar(191) | لا | | unique |
| `password` | varchar(255) | لا | | مشفرة (hash) |
| `two_factor_secret` | text | نعم | null | مفتاح Google Authenticator، مشفر ([D-045](decisions.md)) |
| `two_factor_confirmed_at` | timestamp | نعم | null | وقت تفعيل الرمز الثاني |
| `remember_token` | varchar(100) | نعم | null | |

**2. `merchants`**
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `trade_name` | varchar(150) | لا | | الاسم التجاري |
| `contact_name` | varchar(100) | لا | | اسم المسؤول |
| `phone` | varchar(20) | لا | | index |
| `email` | varchar(191) | لا | | index |
| `cr_number` | varchar(30) | نعم | null | رقم السجل. null لسجل صاحب المتجر بس، ونموذج التسجيل يطلبه |
| `iban` | varchar(34) | نعم | null | نفس الملاحظة |
| `vat_number` | varchar(20) | نعم | null | الرقم الضريبي، إجباري في النموذج لو فعّل الضريبة |
| `city` | varchar(100) | نعم | null | نفس ملاحظة رقم السجل |
| `logo_path` | varchar(255) | نعم | null | |
| `status` | varchar(20) | لا | `pending` | `pending` ينتظر، `approved` معتمد، `rejected` مرفوض، `suspended` موقوف. index |
| `rejection_reason` | text | نعم | null | يشوفه التاجر ([D-056](decisions.md)) |
| `approved_at` | timestamp | نعم | null | |
| `tax_enabled` | boolean | لا | false | [D-061](decisions.md) |
| `shipping_fee` | decimal(12,3) | لا | 0 | مبلغ ثابت لكل طلب فرعي ([D-071](decisions.md)) |
| `is_owner` | boolean | لا | false | true لسجل "طلبات فريدة" بس: منتجاته بدون موافقة وبدون عمولة ([D-052](decisions.md)، [D-074](decisions.md)). سجل واحد بس، والكود يمنع الثاني |
| `deleted_at` | timestamp | نعم | null | |

**3. `merchant_documents`**
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `merchant_id` | FK → merchants | لا | | cascade |
| `type` | varchar(20) | لا | | `cr` سجل، `id` هوية، `iban` آيبان، `vat` ضريبة، `extra` إضافي |
| `path` | varchar(255) | لا | | في القرص الخاص |
| `original_name` | varchar(255) | لا | | |
| `size` | int unsigned | لا | | بالبايت، وأقصى 2 ميجا ([D-044](decisions.md)) |
- unique على (`merchant_id`، `type`): ملف واحد من كل نوع، والرفع من جديد يستبدله.

**4. `merchant_users`** (guard `merchant`)
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `merchant_id` | FK → merchants | لا | | index |
| `google_id` | varchar(64) | نعم | null | unique، حساب Google المربوط ([D-502](decisions.md)) |
| `name` | varchar(100) | لا | | |
| `email` | varchar(191) | لا | | unique، للدخول بالإيميل وكلمة السر |
| `phone` | varchar(20) | لا | | unique، للدخول بالجوال والرمز ([D-037](decisions.md)) |
| `password` | varchar(255) | لا | | مشفرة |
| `is_primary` | boolean | لا | false | حساب التاجر نفسه: يشوف كل شي ويضيف الموظفين |
| `permissions` | json | نعم | null | صلاحيات الموظف: `products`، `orders`، `order_status`، `reports`، `store` ([D-053](decisions.md)). ما تنقرأ للحساب الرئيسي |
| `remember_token` | varchar(100) | نعم | null | |
| `deleted_at` | timestamp | نعم | null | |

**5. `customers`** (guard `customer`)
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `phone` | varchar(20) | لا | | unique، بعد التوحيد (أرقام إنجليزية بدون مسافات) |
| `name` | varchar(100) | نعم | null | ينحفظ من أول طلب |
| `remember_token` | varchar(100) | نعم | null | |
| `deleted_at` | timestamp | نعم | null | |

**6. `customer_addresses`**
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `customer_id` | FK → customers | لا | | cascade |
| `name` | varchar(100) | لا | | نفس حقول صفحة الدفع |
| `phone` | varchar(20) | لا | | |
| `city` | varchar(100) | لا | | |
| `area` | varchar(100) | لا | | المدينة (كان اسمها "الحي" في الشاشات لحد [D-495](decisions.md)) |
| `address` | varchar(255) | لا | | |

**7. `phone_codes`**
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `phone` | varchar(20) | لا | | |
| `guard` | varchar(20) | لا | | `customer` أو `merchant` |
| `code_hash` | varchar(255) | لا | | الرمز مشفر، ما ينحفظ كنص |
| `expires_at` | timestamp | لا | | |
| `attempts` | tinyint unsigned | لا | 0 | |
| `used_at` | timestamp | نعم | null | |
- index على (`phone`، `guard`). مدة الرمز وعدد المحاولات تتحدد في القسم 12.

#### ب. المنتجات

**8. `categories`**
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `name` | varchar(100) | لا | | |
| `slug` | varchar(100) | لا | | unique، رابط التصنيف `/c/{slug}` |
| `art` | varchar(30) | نعم | null | اسم الرسمة الحالية في الواجهة |
| `sort_order` | smallint unsigned | لا | 0 | |
| `deleted_at` | timestamp | نعم | null | |

**9. `products`**
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `merchant_id` | FK → merchants | لا | | restrict، index |
| `category_id` | FK → categories | لا | | restrict، index |
| `name` | varchar(200) | لا | | |
| `description` | text | لا | | |
| `weight` | decimal(8,3) | نعم | null | بالكيلو مع التغليف، وينحسب عليه الشحن. إجباري في النموذج |
| `length`، `width`، `height` | smallint | نعم | null | أبعاد الشحنة بالسنتيمتر، الثلاثة أو ولا واحد ([D-510](decisions.md)) |
| `has_variants` | boolean | لا | false | false = المنتج له متغير تلقائي واحد ما يشوفه التاجر ([D-075](decisions.md)) |
| `brand` | varchar(70) | نعم | null | الماركة لبيانات جوجل، تكتبها الإدارة بس ([D-525](decisions.md)) |
| `market_price` | decimal(12,3) | نعم | null | أقل سعر لنفس الموديل في متجر تاني، تكتبه الإدارة بس، للمنتج من غير متغيرات ([D-543](decisions.md)) |
| `on_request` | boolean | لا | false | يتباع حسب الطلب لما الكمية تخلص، لمنتجات المتجر بس ([D-551](decisions.md)) |
| `on_request_days` | varchar(50) | نعم | null | مدة توفير المنتج ده، وفاضي يعني مدة الإعدادات ([D-551](decisions.md)) |
| `status` | varchar(20) | لا | `pending` | `pending` ينتظر، `approved` معتمد، `rejected` مرفوض. index |
| `rejection_reason` | text | نعم | null | |
| `approved_at` | timestamp | نعم | null | |
| `commission_type` | varchar(10) | نعم | null | `percent` نسبة أو `fixed` مبلغ على القطعة ([D-060](decisions.md)). null لمنتجات صاحب المتجر |
| `commission_value` | decimal(12,3) | نعم | null | النسبة (مثل `10.00`) أو المبلغ |
| `deleted_at` | timestamp | نعم | null | |
- المشتري يشوف المنتج لو: `status = approved`، والتاجر `approved`، والمنتج والتصنيف مو محذوفين.

**10. `product_options`**
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `product_id` | FK → products | لا | | cascade |
| `name` | varchar(50) | لا | | يكتبه التاجر، مثل "اللون" |
| `position` | tinyint unsigned | لا | | 1 أو 2 ([D-069](decisions.md)) |
- unique على (`product_id`، `position`).

**11. `product_option_values`**
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `product_option_id` | FK → product_options | لا | | cascade |
| `value` | varchar(50) | لا | | مثل "أحمر" |
| `position` | smallint unsigned | لا | 0 | ترتيب العرض |
- unique على (`product_option_id`، `value`).

**12. `product_variants`**
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `product_id` | FK → products | لا | | restrict، index |
| `sku` | varchar(50) | لا | | unique. ينولد تلقائي مثل `TF-0013` ويتعدل ([D-067](decisions.md)) |
| `option_value1_id` | FK → product_option_values | نعم | null | قيمة الخيار الأول |
| `option_value2_id` | FK → product_option_values | نعم | null | قيمة الخيار الثاني |
| `price` | decimal(12,3) | لا | | قبل الضريبة ([D-061](decisions.md)) |
| `compare_at_price` | decimal(12,3) | نعم | null | السعر قبل الخصم ([D-058](decisions.md)) |
| `qty` | int unsigned | لا | 0 | |
| `deleted_at` | timestamp | نعم | null | |

**13. `product_images`**
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `product_id` | FK → products | لا | | cascade |
| `path` | varchar(255) | لا | | لين 8 صور، JPG أو PNG أو WebP، وأقصى 2 ميجا ([D-068](decisions.md)). مشتركة بين متغيرات المنتج ([D-078](decisions.md)) |
| `position` | tinyint unsigned | لا | 0 | الأولى هي صورة الكرت |

**14. `product_revisions`**
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `product_id` | FK → products | لا | | cascade |
| `merchant_user_id` | FK → merchant_users | نعم | null | مين عدل |
| `data` | json | لا | | نسخة كاملة من المنتج المعدل: الحقول والخيارات والمتغيرات والصور |
| `status` | varchar(20) | لا | `pending` | `pending` ينتظر، `approved` معتمد، `rejected` مرفوض |
| `rejection_reason` | text | نعم | null | |
| `reviewed_by` | FK → admins | نعم | null | |
| `reviewed_at` | timestamp | نعم | null | |
- index على (`product_id`، `status`).
- تعديل واحد ينتظر لكل منتج. لو التاجر عدل مرة ثانية قبل موافقتك، التعديل الجديد يحل محل اللي ينتظر.
- مثال: التاجر يغير سعر "قدر طبخ" من 149.00 إلى 139.00. المنتج يبقى ينباع بـ 149.00، وينضاف سطر هنا بحالة `pending`. لما توافق، السعر يصير 139.00 والسطر يصير `approved`.

#### ج. الطلبات

**15. `orders`**
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `number` | bigint unsigned | لا | | unique. رقم الطلب للمشتري، يبدأ من 1001 زي الواجهة الحالية |
| `customer_id` | FK → customers | نعم | null | null للضيف |
| `name` | varchar(100) | لا | | منسوخ وقت الطلب |
| `phone` | varchar(20) | لا | | index، للتتبع برقم الطلب والجوال |
| `city` | varchar(100) | لا | | |
| `area` | varchar(100) | لا | | |
| `address` | varchar(255) | لا | | |
| `note` | text | نعم | null | |
| `payment_method` | varchar(20) | لا | | `cod` عند الاستلام، `card` بطاقة، `bank` تحويل ([D-023](decisions.md)) |
| `currency` | char(3) | لا | | العملة وقت الطلب، مثل `SAR` |
| `subtotal` | decimal(12,3) | لا | | مجموع المنتجات قبل الضريبة |
| `shipping_total` | decimal(12,3) | لا | | مجموع شحن الطلبات الفرعية |
| `tax_total` | decimal(12,3) | لا | | |
| `total` | decimal(12,3) | لا | | |

**16. `merchant_orders`**
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `order_id` | FK → orders | لا | | restrict |
| `merchant_id` | FK → merchants | لا | | restrict، index |
| `status` | varchar(20) | لا | `new` | `new` تم استلام الطلب، `confirmed` تم تأكيد الطلب، `ready` تم التجهيز، `shipped` تم الشحن، `delivered` تم التوصيل، `cancelled` ملغي، `returned` مرتجع. index |
| `ready_at` | timestamp | نعم | null | وقت التجهيز. فاضي للطلبات اللي انشحنت قبل [D-535](decisions.md) |
| `shipped_at` | timestamp | نعم | null | |
| `delivered_at` | timestamp | نعم | null | |
| `buyer_told_shipped_at`، `buyer_told_delivered_at` | timestamp | نعم | null | وقت رسالتي الشحن والتوصيل للمشتري ([06-orders.md](06-orders.md) الجزء 11، [D-209](decisions.md)) |
| `subtotal` | decimal(12,3) | لا | | |
| `shipping_fee` | decimal(12,3) | لا | | منسوخ من التاجر وقت الطلب |
| `tax_total` | decimal(12,3) | لا | | |
| `commission_total` | decimal(12,3) | لا | 0 | على المنتجات بس ([D-070](decisions.md)) |
| `total` | decimal(12,3) | لا | | subtotal + shipping_fee + tax_total |
| `deposit` | decimal(12,3) | لا | 0 | عربون الطلب الخاص، مدفوع قبل الطلب، وبيتخصم من المطلوب عند الاستلام ([D-555](decisions.md)) |
- unique على (`order_id`، `merchant_id`).

**17. `order_items`**
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `merchant_order_id` | FK → merchant_orders | لا | | restrict |
| `product_id` | FK → products | نعم | null | restrict. فاضي لمنتج اتجاب بطلب خاص ومش من منتجات المتجر ([D-555](decisions.md)) |
| `product_variant_id` | FK → product_variants | نعم | null | restrict. فاضي زي اللي فوق |
| `product_name` | varchar(200) | لا | | منسوخ ([D-064](decisions.md)) |
| `variant_name` | varchar(100) | نعم | null | منسوخ، مثل "أحمر / كبير" |
| `sku` | varchar(50) | لا | | منسوخ |
| `unit_price` | decimal(12,3) | لا | | منسوخ، قبل الضريبة |
| `qty` | int unsigned | لا | | |
| `tax_rate` | decimal(5,2) | لا | 0 | منسوخ، 0 لو التاجر ما فعّل الضريبة |
| `tax_amount` | decimal(12,3) | لا | 0 | |
| `commission_type` | varchar(10) | نعم | null | منسوخ من المنتج |
| `commission_value` | decimal(12,3) | نعم | null | منسوخ |
| `commission_amount` | decimal(12,3) | لا | 0 | |
| `line_total` | decimal(12,3) | لا | | unit_price × qty + tax_amount |
- مثال بنسبة ضريبة 15٪ وعمولة 10٪: قدر 149.00 × 2. `tax_amount` = 44.70، و `line_total` = 342.70، و `commission_amount` = 29.80 (10٪ من 298.00 قبل الضريبة).

#### د. الإعدادات

**18. `settings`**
| الحقل | النوع | null | الافتراضي | ملاحظة |
|---|---|---|---|---|
| `key` | varchar(50) | لا | | المفتاح الأساسي |
| `value` | text | نعم | null | |
- المفاتيح: `currency` (مثل `SAR`، [D-062](decisions.md))، و `tax_rate` (مثل `15.00`، [D-072](decisions.md)).

#### تعديل جداول Laravel
- حذف إنشاء `users` من migration Laravel الأول ([D-075](decisions.md)). `sessions` و `password_reset_tokens` يبقون. عمود `user_id` في `sessions` يبقى بدون ربط، وطريقة استرجاع كلمة السر للتاجر والسوبر أدمن تتحدد في القسم 12.

### 5. مخطط ERD
```mermaid
erDiagram
  merchants ||--o{ merchant_documents : "ملفات"
  merchants ||--o{ merchant_users : "حسابات"
  merchants ||--o{ products : "يبيع"
  merchants ||--o{ merchant_orders : "يشحن"
  customers ||--o{ customer_addresses : "عناوين"
  customers |o--o{ orders : "يطلب"
  categories ||--o{ products : "تصنيف"
  products ||--o{ product_options : "خيارات"
  product_options ||--o{ product_option_values : "قيم"
  products ||--o{ product_variants : "متغيرات"
  products ||--o{ product_images : "صور"
  products ||--o{ product_revisions : "تعديلات"
  product_option_values |o--o{ product_variants : "قيمة الخيار"
  merchant_users |o--o{ product_revisions : "عدل"
  admins |o--o{ product_revisions : "راجع"
  orders ||--|{ merchant_orders : "ينقسم"
  merchant_orders ||--|{ order_items : "سطور"
  products ||--o{ order_items : "منتج"
  product_variants ||--o{ order_items : "متغير"
```
`admins` و `phone_codes` و `settings` ما لها علاقات غير اللي فوق.

### 6. الأثر على الواجهة الحالية
- رابط المنتج اليوم `/products/{sku}`. مع المتغيرات، الـ SKU صار للمتغير مو للمنتج، فالرابط يصير برقم المنتج `/products/{id}`.
- الواجهة تقرأ من القاعدة في هذا القسم، والمنتجات الـ 12 الحالية تصير بيانات تجريبية. اختيار المتغير، وتغيير الرابط، ونقل السلة والطلبات للقاعدة في القسم 06 ([D-079](decisions.md)). لين ذاك الوقت، الواجهة تعرض أول متغير لكل منتج، والرابط يبقى `/products/{sku}`.

## القرارات المرتبطة
[D-013](decisions.md)، [D-019](decisions.md)، [D-030](decisions.md) إلى [D-079](decisions.md).

## المهام
- [x] الأسئلة، وباقي جزئين ما يغيرون القائمة: Q-09 و Q-40.
- [x] اعتماد قائمة الجداول ([D-075](decisions.md)).
- [x] اعتماد تفاصيل الجداول و ERD ([D-076](decisions.md)).
- [x] حسم دقة المبالغ وصور المتغيرات ونطاق التنفيذ ([D-077](decisions.md) إلى [D-079](decisions.md)).
- [x] الواجهة تقرأ المنتجات والتصنيفات من القاعدة: `app/Catalog/DbCatalog.php`.
- [x] migrations لكل الجداول المعتمدة: `database/migrations/2026_12_04_*`، وحذف `users`.
- [x] models والعلاقات بينها: `app/Models/`، والحالات في `app/Enums/`.
- [x] seeders للتجربة بس: `DemoCatalogSeeder` يشتغل على local والاختبارات بس. صور المنتجات التجريبية مسارها `demo/art/{اسم}.svg` وتعرض الرسومات الحالية.

## معيار الإنجاز
- `php artisan migrate:fresh --seed` يشتغل بدون أخطاء على local.
- الجداول والحقول الفعلية مطابقة للـ ERD الموثق.
- اختبارات المتجر الحالية (36) تبقى ناجحة.
- قائمة "قبل ما تقفل أي قسم" في `CLAUDE.md` منفذة.

## أسئلة مفتوحة
ما فيه أسئلة تخص هذا القسم. قائمة العملات في [Q-09](open-questions.md) للقسم 08.

## اقتراحات (غير معتمدة)
ما فيه.

## ملفات مرتبطة
- [prompts/03-database.md](prompts/03-database.md): برومت القسم الأصلي.
- [01-architecture.md](01-architecture.md): مكان `database/migrations` و `database/seeders`.
- [05-storefront.md](05-storefront.md): حقول المنتج في البيانات الوهمية.
