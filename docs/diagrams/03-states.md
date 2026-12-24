# مخططات الحالات
> القسم 20 ([20-diagrams.md](../20-diagrams.md)). بيوصف الكود يوم 2026-12-17. الرجوع للفهرس: [README.md](README.md).

كل حالة ممكن تتنقل لأنهي حالة، ومين اللي بينقلها. أي نقلة مش في المخطط بيرفضها الكود.

## 1. الشحنة (`MerchantOrderStatus`)
الجدول في `App\Orders\Transitions::TABLE`. الطلب الواحد فيه شحنة لكل تاجر، وكل شحنة ليها حالتها.

```mermaid
stateDiagram-v2
  state "جديد new" as New
  state "مؤكد confirmed" as Confirmed
  state "مشحون shipped" as Shipped
  state "موصّل delivered" as Delivered
  state "ملغي cancelled" as Cancelled
  state "مرتجع returned" as Returned

  [*] --> New : المشتري أكد الطلب
  New --> Confirmed : الإدارة أكدت الطلب كله
  Confirmed --> Shipped : التاجر أو الإدارة
  Shipped --> Delivered : التاجر أو الإدارة
  New --> Cancelled : المشتري أو الإدارة، أو ما ردّش
  Confirmed --> Cancelled : المشتري أو التاجر أو الإدارة
  Shipped --> Cancelled : الإدارة بس
  Delivered --> Returned : الإدارة، خلال 14 يوم
  Confirmed --> New : الإدارة ترجّعها
  Shipped --> Confirmed : الإدارة ترجّعها
  Delivered --> Shipped : الإدارة ترجّعها
  Cancelled --> [*]
  Returned --> [*]
```

- **الإلغاء:** بيرجّع الكمية للمخزون. والمرتجع ما بيرجّعهاش ([D-125](../decisions.md)).
- **التاجر:** الجدول بيسمحله يلغي "جديد"، بس هو ما بيشوفش الشحنة غير بعد التأكيد.

## 2. التاجر (`MerchantStatus`)
`App\Admin\MerchantReview`.

```mermaid
stateDiagram-v2
  state "قيد المراجعة pending" as Pending
  state "مقبول approved" as Approved
  state "مرفوض rejected" as Rejected
  state "موقوف suspended" as Suspended

  [*] --> Pending : خلص التسجيل
  Pending --> Approved : الإدارة قبلت
  Pending --> Rejected : الإدارة رفضت بسبب
  Rejected --> Pending : التاجر عدل وبعت تاني
  Approved --> Suspended : الإدارة أوقفته بسبب
  Suspended --> Approved : الإدارة رجّعته
```

## 3. المنتج (`ProductStatus`)
`App\Admin\ProductReview` و `App\Merchant\ProductSubmit` و `App\Admin\ProductEditor`.

```mermaid
stateDiagram-v2
  state "مسودة draft" as Draft
  state "قيد المراجعة pending" as Pending
  state "مقبول approved" as Approved
  state "مرفوض rejected" as Rejected
  state "موقوف suspended" as Suspended

  [*] --> Pending : التاجر أضافه
  [*] --> Approved : السوبر أدمن أضافه من الفورم
  [*] --> Draft : السوبر أدمن رفعه من Excel
  Draft --> Approved : اتحفظ بالصور من الفورم
  Pending --> Approved : الإدارة قبلت بعمولة
  Pending --> Rejected : الإدارة رفضت بسبب
  Rejected --> Pending : التاجر عدل وبعت تاني
  Approved --> Suspended : الإدارة أوقفته بسبب
  Suspended --> Approved : الإدارة رجّعته
```

- **الحذف:** حذف ناعم من أي حالة، والطلبات القديمة بتفضل شايفاه ([D-115](../decisions.md)).
- **المتجر:** بيعرض "مقبول" بس، وتصنيفه موجود، وتاجره "مقبول".

## 4. تعديل المنتج المقبول (`ReviewStatus`)
صف في `product_revisions`. المنتج بيفضل معروض بنسخته القديمة طول ما التعديل مستني.

```mermaid
stateDiagram-v2
  state "مستني pending" as Pending
  state "اتقبل approved" as Approved
  state "اترفض rejected" as Rejected

  [*] --> Pending : التاجر عدل منتج مقبول
  Pending --> Pending : تعديل جديد بيحل مكانه
  Pending --> Approved : الإدارة قبلت والتعديل اتطبق
  Pending --> Rejected : الإدارة رفضت بسبب
  Pending --> [*] : التاجر سحبه، الصف بيتمسح
```

## 5. الدفع (`PaymentStatus`)
الدفع عند الاستلام بس دلوقتي ([D-217](../decisions.md))، فكل طلب جديد بيتسجل `on_delivery` وما بيتغيرش. باقي الحالات قيم محفوظة للطلبات القديمة ولبوابة الدفع اللي جاية، ومفيش كود دلوقتي بينقل بينها.

```mermaid
stateDiagram-v2
  state "عند الاستلام on_delivery" as OnDelivery
  state "قيم محفوظة، مش مستخدمة دلوقتي" as Reserved {
    state "مستني pending" as PayPending
    state "مدفوع paid" as Paid
    state "ملغي void" as Void
    state "مسترد جزئياً partially_refunded" as Partial
    state "مسترد refunded" as Refunded
  }

  [*] --> OnDelivery : كل طلب جديد
```

- **التاجر:** بيشوف الطلبات اللي حالة دفعها `on_delivery` أو `paid` أو `partially_refunded` أو `refunded` بس (`PaymentStatus::SHOWN`).
