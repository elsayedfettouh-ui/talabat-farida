# سجل الشغل

## 2026-12-04
- حفظ القواعد العامة في `CLAUDE.md`.
- نموذج عرض مؤقت بطلب صاحب المشروع، وهو مو كود المتجر: `preview/index.html`، `preview/server.mjs`، `.claude/launch.json`.
- تعديل ترتيب الأقسام حسب [D-001](decisions.md): `CLAUDE.md`.
- حفظ برومت مرحلة الواجهات: `docs/05-storefront-prompt.md`.
- تسجيل D-002 و D-003 و D-004، ومسودة `docs/05-design-system.md`.
- إعادة تصميم النموذج المؤقت باسم المتجر مع 3 لوحات ألوان وصفحة نظام التصميم: `preview/index.html`.
- إعادة بناء النموذج المؤقت بمستوى متجر كامل (رئيسية، تصنيف بفلترة وترتيب، منتج، بحث، سلة) و3 خلطات ألوان، وتحديث `docs/05-design-system.md` وتسجيل D-005.
- تحويل ألوان النموذج ورسوماته إلى ثلاثة ألوان سادة، وتسجيل D-006: `preview/index.html`، `docs/05-design-system.md`.
- تحويل النموذج لدرجات الأزرق ومنتجات وتصنيفات أدوات منزلية، وتسجيل D-007: `preview/index.html`، `docs/05-design-system.md`.
- اعتماد الألوان D-008، وتثبيتها في النموذج، وإضافة صفحة Checkout بثلاث خطوات وصفحة تأكيد (الدفع والشحن شكلي): `preview/index.html`، `docs/05-design-system.md`.
- تغيير ألوان النموذج لألوان eamar.store وتسجيل D-009: `preview/index.html`، `docs/05-design-system.md`.
- تبديل الذهبي بذهبي غامق وتسجيل D-010: `preview/index.html`، `docs/05-design-system.md`.
- تبديل الذهبي الغامق بذهبي لامع وتسجيل D-011: `preview/index.html`، `docs/05-design-system.md`.
- تثبيت الألوان الثلاثة وتسجيل D-012: `docs/decisions.md`، `docs/05-design-system.md`.
- إضافة صفحات تسجيل الدخول برقم الجوال ورمز تحقق (شكلي)، وحسابي، وطلباتي، وتفاصيل الطلب. الطلب الجديد من الـ checkout يظهر في طلباتي: `preview/index.html`.
- اعتماد صفحات الحساب وتسجيل D-013، وإغلاق Q-11: `docs/decisions.md`، `docs/open-questions.md`.
- إضافة صفحة تتبع الطلب (رقم الطلب والجوال، أو مباشرة لصاحب الحساب) بثلاث مراحل وتواريخها، وإظهار رقم الطلب ورابط التتبع في صفحة التأكيد، وطلبات تجريبية جاهزة من أول فتح مع تلميح للتجربة: `preview/index.html`.
- اعتماد صفحة التتبع وتسجيل D-014: `docs/decisions.md`.
- إضافة الصفحات الثابتة (من نحن، تواصل معنا، سياسة الاسترجاع، الشحن والتوصيل) بقائمة جانبية ونصوص مسودة، والقيم الناقصة مظللة، وتسجيل Q-19: `preview/index.html`، `docs/open-questions.md`.
- اعتماد شكل الصفحات الثابتة وتسجيل D-015: `docs/decisions.md`.
- اختيار الستاك Laravel وتسجيل D-016، وإغلاق Q-03: `docs/decisions.md`، `docs/open-questions.md`.
- اختيار Laravel Herd لبيئة التطوير وتسجيل D-017: `docs/decisions.md`.
- تثبيت Laravel Herd 2.2.0 على جهاز التطوير: PHP 8.5.13، و Composer 2.11.2، و Laravel Installer 5.33.0.
- نقل المشروع من `Downloads\project` إلى `C:\Users\h.gamal\Projects\talabat-farida`، وتسجيل D-018.
- إنشاء مستودع خاص فاضي على GitHub: https://github.com/elsayedfettouh-ui/talabat-farida
- حفظ برومتات الأقسام في `docs/prompts/`، وإضافة `.gitignore`، وأول commit ورفعه على GitHub.
- إنشاء `docs/00-index.md` و `docs/decisions.md` و `docs/changelog.md` و `docs/open-questions.md`.
