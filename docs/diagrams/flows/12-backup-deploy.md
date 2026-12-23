# 12. النسخ الاحتياطي والنشر
> القسم 20 ([20-diagrams.md](../../20-diagrams.md)). بيوصف الكود يوم 2026-12-17. الرجوع للفهرس: [README.md](../README.md).

> **تنبيه (2026-12-24):** المخططين على خطة الـ VPS. المنفذ الحين استضافة مشتركة: النشر يدوي، والنسخ من Cron ([11-deployment.md](../../11-deployment.md) الجزء 12، [D-513](../../decisions.md)).

## 1. النسخ الاحتياطي
كل المواعيد بتوقيت القاهرة، والـ scheduler بيشغلها على السيرفر ([09-security.md](../../09-security.md) الجزء 5).

```mermaid
flowchart TB
  subgraph SCH["الـ scheduler"]
    direction TB
    C1["3:00 backup:nightly"]
    C2["3:30 backup:clean"]
    C3["9:00 backup:monitor"]
  end
  subgraph SYS["النظام"]
    direction TB
    S1["نسخة من قاعدة البيانات والملفات<br/>على BACKUP_DISK"]
    S2["يمسح النسخ القديمة"]
    S3{"فيه نسخة من آخر يوم؟"}
    S4{"حصل فشل؟"}
    S5["إيميل لـ ALERT_MAIL_TO<br/>والسبب التقني في السجل بس"]
    S6["خلاص"]
  end

  C1 --> S1 --> S4
  C2 --> S2 --> S4
  C3 --> S3
  S3 -->|"لا"| S5
  S3 -->|"أيوه"| S6
  S4 -->|"أيوه"| S5
  S4 -->|"لا"| S6
```

## 2. النشر
من الجهاز لحد staging و production ([11-deployment.md](../../11-deployment.md)، [D-438](../../decisions.md)).

```mermaid
flowchart TB
  subgraph DEV["المطور"]
    direction TB
    D1["commit و push على main"]
    D2["Run workflow من GitHub Actions"]
  end
  subgraph GH["GitHub Actions"]
    direction TB
    G1["tests: pint<br/>والاختبارات على SQLite<br/>وعلى MySQL"]
    G2{"نجحت؟"}
    G3["deploy-staging<br/>SSH بـ STAGING_DEPLOY_KEY"]
    G4{"اتشغل بـ Run workflow؟"}
    G5["deploy-production<br/>environment: production<br/>SSH بـ PRODUCTION_DEPLOY_KEY"]
    G6["وقف، مفيش نشر"]
  end
  subgraph FOR["خادم Hostinger"]
    direction TB
    F1["staging يتحدث"]
    F2["production يتحدث"]
  end
  subgraph OWN["صاحب المتجر"]
    O1["موافقة production<br/>لو Required reviewers متفعل"]
  end

  D1 --> G1
  D2 --> G1
  G1 --> G2
  G2 -->|"لا"| G6
  G2 -->|"أيوه"| G3 --> F1 --> G4
  G4 -->|"لا، push عادي"| G6
  G4 -->|"أيوه"| O1 --> G5 --> F2
```

## ملاحظات
- **production:** ما بيتنشرش من push أبداً، بس من زر "Run workflow" على main ([D-438](../../decisions.md)). والموافقة قبله محتاجة "Required reviewers" للـ environment على GitHub، ودي لسه عليك.
- **مفاتيح النشر:** في GitHub secrets بس، ومش مكتوبة في الكود. الرسمة على خطة [D-506](../../decisions.md)، والملف نفسه لسه بينادي رابط Forge لحد ما يتعدل.
- **الكود:** `routes/console.php`، `config/backup.php`، `.github/workflows/tests.yml`.
