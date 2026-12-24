# Dersey

## 1. وصف المشروع

**Dersey** متجر أزياء إلكتروني B2C، بائع واحد، بيع نهائي (مفيش إرجاع/تبديل داخل النظام)، السوق المصري بعملة واحدة: الجنيه المصري (EGP).

Stack: Laravel 12 · PHP 8.2+ · MySQL 8 (`utf8mb4_unicode_ci`) · Redis · Tailwind CSS v4 · jQuery · Ajax.
بوابة الدفع: Paymob. الواجهة بلغتين (`ar`/`en`) عبر `mcamara/laravel-localization`. لوحة التحكم عربي فقط.

## 2. القيود التقنية

- ❌ ممنوع نهائيًا: Livewire · Filament · Inertia · Vue · React · Svelte · **Alpine.js** (حتى كـ dependency غير مباشر).
- ✅ كل التفاعلات والـ Ajax عبر **jQuery فقط**. أي مكتبة JS تانية لازم تكون Vanilla JS.
- قبل تركيب أي package جديد: تأكد إنه مبيجرش Livewire/Alpine/Vue/React كـ dependency (`composer why <package>` / `npm ls`). لو جرّ حاجة زي كده، بلّغ المستخدم قبل التنصيب.
- `laravel/pulse` **متشالة عمدًا** من المشروع لأنها بتفرض `livewire/livewire` كـ dependency أساسي مش اختياري — تتعارض مباشرة مع القاعدة اللي فوق. لو احتجنا Pulse لاحقًا لازم قرار صريح بقبول Livewire في vendor فقط (بدون استخدامه في أي كود تطبيقي).
- `laravel/horizon` متثبتة كـ config بس — مش هتشتغل فعليًا على Windows (بتعتمد على `ext-pcntl`/`ext-posix` مش موجودين في نسخ PHP على Windows). الـ worker الفعلي لازم يشتغل على Linux/WSL/Docker في الإنتاج ومحليًا وقت الحاجة.

## 3. قواعد الفلوس (Money)

- كل مبلغ في قاعدة البيانات يتخزن كـ `unsignedBigInteger` **بالقروش**. ممنوع `float`/`decimal` لأي مبلغ في المشروع كله.
- كل العمليات الحسابية على الفلوس تمر حصرًا عبر [`App\Support\Money`](app/Support/Money.php):
  - `Money::fromMinor(int $minor)` / `Money::fromMajor(string $major)` للإنشاء.
  - `add()` / `subtract()` / `multiply(int $qty)` / `percentage(float $rate)` — الكل immutable، بيرجع instance جديد.
  - **التقريب بيحصل في مكان واحد بس**: جوه `Money::percentage()` بـ `intval(round())`.
  - `->minor()` للقيمة اللي تتبعت لـ Paymob كـ `amount_cents`. `->format(string $locale)` للعرض.
- الأعمدة اللي بتخزن فلوس في الموديلات لازم تستخدم [`App\Casts\MoneyCast`](app/Casts/MoneyCast.php).
- للعرض في Blade استخدم الـ helper `money($value, ?string $locale = null)` ([app/Support/Helpers/money.php](app/Support/Helpers/money.php)) — ممنوع تنسيق فلوس يدوي في الـ views.

## 4. قواعد الكاش

- ❌ **`Cache::flush()` ممنوع نهائيًا** — الإبطال دايمًا مُستهدَف عبر versioning.
- ❌ **`stock_quantity` ممنوع يتكاش أبدًا** — يُقرأ من الداتابيز مباشرة دايمًا.
- ❌ ممنوع كاش لـ: السلة، الـ checkout، أي بيانات مرتبطة بمستخدم بعينه.
- كل مفاتيح الكاش تتولّد حصرًا من [`App\Support\Cache\CacheKeys`](app/Support/Cache/CacheKeys.php) — ممنوع كتابة string مفتاح كاش مباشر في أي مكان تاني.
- أي موديل قابل للكاش يستخدم trait [`App\Support\Cache\HasVersionedCache`](app/Support/Cache/HasVersionedCache.php) — أي تعديل (save/delete) بيزوّد رقم النسخة في [`App\Support\Cache\VersionedCache`](app/Support/Cache/VersionedCache.php)، وده بيبطل كل المفاتيح المرتبطة بيه دفعة واحدة تلقائيًا (المفتاح نفسه بيتغيّر بمجرد ما النسخة تتغيّر).
- استخدم `Cache::flexible($key, [$stale, $expire], $callback)` للمفاتيح التقيلة (stale-while-revalidate).
- Redis متقسّم لثلاث قواعد منفصلة (`config/database.php`): `cache` (DB 0), `session` (DB 1), `queue` (DB 2) — عشان `cache:clear` أو أي عملية على الكاش ما تلمسش جلسات العملاء ولا الوظائف المعلّقة.

## 5. قواعد التخزين (Storage)

أقراص `config/filesystems.php`:

| القرص | الاستخدام |
|---|---|
| `media` | صور المنتجات/البانرات — عام، عبر CDN (Cloudflare R2) |
| `private` | الفواتير وإيصالات الدفع — خاص، Signed URLs فقط |
| `local` | ملفات مؤقتة أثناء المعالجة |

- **قاعدة أمنية إلزامية:** أي مستند فيه بيانات عميل (فواتير، إيصالات) **ممنوع يتحط على قرص عام**. الوصول لازم يكون عبر route محمي بـ Policy يولّد `temporaryUrl` صالح 5 دقايق بس (`config('dersey.signed_url_ttl')`).
- ممنوع تقديم الصورة الأصلية للزائر — دايمًا نسخة مُحوَّلة (conversion). كل `<img>` لازم يكون له `srcset` + `width`/`height` + `aspect-ratio`.
- إعدادات تحويل الصور (المقاسات، الجودة) مركزية في `config('dersey.media')`، والمحرك الوحيد هو [`App\Services\Media\ImageVariants`](app/Services/Media/ImageVariants.php) — بيكتب نسخ WebP جنب الأصل في `{name}-variants/{width}.webp`، و`manifest.json` بيتكتب **آخر حاجة**، فوجوده معناه إن كل النسخ جاهزة. لحد ما يتكتب، الواجهة بترجع للأصل مؤقتًا بدل صورة مكسورة. إعادة الترميز بتشيل EXIF.
- أي صورة مرفوعة في الواجهة تتعرض بـ `x-ui.responsive-image` (أو `ImageVariants::url()`/`srcset()`)، ممنوع `Storage::url()` مباشر. الصورة الرئيسية فوق الـ fold تاخد `fetchpriority="high"` من غير `loading="lazy"`.
- الصور المرفوعة قبل الـ pipeline ده: `php artisan images:generate-variants` (آمن يتكرر).
- النسخ بتتولّد على الـ **queue** دايمًا (`GenerateImageVariantsJob`)، مش synchronously.
- `FILESYSTEM_DISK` في `.env` مضبوط على `public`، لأن صور المنتجات بتتخزن على القرص الافتراضي ولازم الزائر يقدر يفتحها (`local` خاص وبيرجّع 403). محتاج `php artisan storage:link`. الاختبارات مثبّتة على `local` في `phpunit.xml` و`phpunit.mysql.xml`. الكود لازم يشتغل من غير أي تغيير لو القرص اتبدّل لـ `media`. **أي مستند فيه بيانات عميل يحدد القرص `private` صراحة، وممنوع يعتمد على القرص الافتراضي** لأنه عام.

## 6. قواعد الأمان

- ممنوع إرسال أي مفاتيح أو أسرار أو بيانات عملاء لـ Sentry. الـ scrubbing إلزامي وموجود في `config/sentry.php` (`before_send`) — بيشيل أي مفتاح فيه `paymob|secret|hmac|token|key|password|address|phone`، وكل الـ cookies. المسموح فقط: `user_id`. **ممنوع تعديل أو إضعاف الـ callback ده**.
- كل استعلام على بيانات محمية (مستخدم، طلب، مستند) لازم يمر على Policy.
- كل request بياخد `request_id` فريد (`App\Http\Middleware\AssignRequestId`) — بيتحط في الـ logs وفي هيدر `X-Request-Id` عشان نربط Sentry بالـ log وبالـ activity log لنفس الطلب.
- قناة لوج مخصصة لـ Paymob (`config('logging.channels.paymob')`, احتفاظ 90 يوم) — أي تعامل مع Paymob (webhooks، callbacks) يتسجل فيها، منفصلة عن باقي اللوجات.
- `/horizon` محمي بـ Gate باسم `viewHorizon` في `HorizonServiceProvider::gate()` — حاليًا `false` دايمًا لحد ما يترتبط بدور الأدمن الحقيقي في Phase 2.

## 7. قواعد CSS

- **Logical properties فقط**: `ps-`/`pe-`/`ms-`/`me-`/`start-`/`end-`. ممنوع `left`/`right` في أي مكان — المشروع بلغتين (ar/en) وده بيكسر الـ RTL.

## 8. قواعد الخطوط

- الخطوط self-hosted فقط — ممنوع أي CDN خارجي (Google Fonts أو غيره).
- أي خط جديد لازم يعدّي `scripts/subset-fonts.sh` قبل ما يدخل `resources/fonts/`.
- الأصول الكاملة غير المُصغّرة في `resources/fonts/_source/` — متجاهلة من git لأنها build inputs
  حجمها ~415KB والسكريبت بيعيد توليد المُصغّرة منها. مصادر التحميل:
  - **Clash Display** · **Satoshi** → Fontshare (fontshare.com) — مجاني للاستخدام التجاري
  - **Alexandria** · **IBM Plex Sans Arabic** → Google Fonts — رخصة OFL
  لإضافة وزن جديد: نزّل الأصل في `_source/`، شغّل السكريبت، وضيف `@font-face` في الـ partial المناسب.
- **`pyftsubset`** (من حزمة `fonttools`) لازم يكون منصّب لتشغيل سكريبت الخطوط —
  ثبّت بـ: `pip install fonttools brotli`
  (`brotli` مطلوبة لإخراج `woff2` وبتفشل بصمت من غيرها)
- **Satoshi:** أوزان 400 · 500 · 700 فقط — مفيش 600 حقيقي في الخط، والمتصفح بيرجع لـ 700 تلقائيًا عبر CSS font matching.
- `unicode-range` إلزامي في كل `@font-face` — يفصل العربي عن اللاتيني عشان صفحة بلغة واحدة ما تحمّلش خط اللغة التانية.

## 9. قواعد الألوان

- ممنوع نهائيًا كتابة قيمة hex مباشرة في أي ملف (Blade، CSS، JS) — كل الألوان من tokens `resources/css/theme.css` بس.
- ممنوع تعديل أو "تحسين" أي قيمة لون موجودة — الجدول الحالي ناتج 6 جولات مراجعة (توليد OKLCH، gamut mapping، تباين WCAG، تحقق CIEDE2000).
- `--color-neutral-950` (ink) قيمة مستقلة مقصودة، مش متولّدة من باقي المقياس — مش خطأ، ممنوع "تصحيحها".
- أي خلفية بلون دلالي (`bg-primary`, `bg-accent`, إلخ) لازم يترفق بـ `-foreground` المقابل (`text-primary-foreground`) — بعض الألوان (accent, warning) نصها الصحيح `ink` مش أبيض.
- حقول الإدخال والعناصر التفاعلية تستخدم `border-border-interactive` — ممنوع `border-line` (اللي هو للفواصل الزخرفية بس، تباينه أقل من 3:1).
- ⚠️ اسم الـ token `border-interactive` بس كلاس Tailwind بيبقى `border-border-interactive` (بادئة `border-` + اسم الـ token). الاسم المختصر **مش بيتولّد** وبيسقط للون النص في صمت.
- أسماء الـ tokens في `theme.css` لازم تتبع namespaces بتاعة Tailwind v4 (`--color-*`, `--duration-*`, `--z-index-*`, `--ease-*`) — الاسم الدلالي لوحده مش كفاية، لو الـ namespace غلط الـ utility مش بتتولّد أصلًا والغلط بيعدي صامت. اتحقق دايمًا بفحص الـ CSS المولَّد فعليًا (`npm run build` + grep)، مش بالافتراض.
- ألوان `DEFAULT` الدلالية (`--color-primary`, `--color-accent`, `--color-success`, `--color-warning`, `--color-danger`) لازم تتكتب كقيمة hex مباشرة، مش `var(--color-{name}-{anchor})` — Tailwind محتاج يحسب قيمة اللون statically عشان يولّد utilities الشفافية (`bg-primary/10`)؛ الإحالة عبر `var()` بتخليها تفشل تتولّد بصمت. القيمة لازم تفضل مطابقة لدرجة الـ anchor بالحرف.
- **استثناء صريح واحد لبند منع الـ hex**: `AttributeValue.color_hex` (لون حقيقي حرّ بيدخله الأدمن لكل قيمة خاصية، زي لون variant منتج) بيتعرض بـ `style="background-color: ..."` inline في `x-product-card` (Batch 4.2) — مش عبر token. المنع الأصلي عن قيم تصميم النظام الثابتة (`theme.css`)؛ بيانات سجل حرة زي دي مفيش أي token في `theme.css` تتحط عليه أصلًا. ممنوع يتوسّع الاستثناء ده لأي حاجة تانية من غير قرار صريح.

## 10. قواعد الـ preload

- الـ preload مشروط بلغة الصفحة الفعلية (عبر الـ locale في الرابط بعد Batch 1.3).
- ممنوع preload لخطوط عربي ولاتيني مع بعض في نفس الصفحة — الزائر بيستخدم لغة واحدة بس.

## 11. قواعد الترجمة

- مفيش نص مكتوب مباشرة (hardcoded) في أي Blade view — كل نص من ملفات الترجمة (`resources/lang/ar`, `resources/lang/en`).
- لوحة التحكم عربي فقط، لكن لازم برضه تستخدم ملفات ترجمة (مش نص مباشر) عشان سهولة التعديل والمراجعة.

## 12. قواعد التدويل (i18n)

- بنية الروابط: **الاتنين بـ prefix** — `/ar/...` و `/en/...`، مفيش لغة من غير prefix.
- اللغة الافتراضية `ar`. الجذر `/` بيعمل redirect **302** (مش 301) — الوجهة بتتغيّر حسب `Accept-Language`/الكوكي، والـ 301 بيتكاش عند الزائر بشكل دائم وبيكسر التبديل بين اللغتين.
- `x-default` (hreflang) بيشاور دايمًا على النسخة العربية.
- `locale` مش معروف (`/xx/...`) → **404** — ممنوع أي redirect (بيعمل soft-404 والـ crawler بيفهر روابط وهمية).
- `/admin` **بره نظام الـ locale تمامًا** — عربي ثابت، مفيش `/ar/admin` ولا `/en/admin`.
- الـ `canonical` لازم يكون **مطلق** وبالـ locale الحالي — canonical لنسخة بلغة تانية بيحذف صفحات كاملة من الفهرس.
- مفاتيح الترجمة إنجليزي وصفي (`common.add_to_cart`) — ممنوع اختصارات زي `btn1`.
- الجمع العربي بـ **6 صيغ** (صفر/مفرد/مثنى/قليل/كثير/غيره) عبر `trans_choice` بمدى واضح — مش صيغتين بس.
- **الأرقام الغربية (`0123456789`) في اللغتين**، مش هندية — أنسب لمتجر مصري رقمي، وبيقلل الاحتكاك البصري وقت تبديل اللغة.
- كل مفتاح ترجمة في `ar` لازم يكون له مقابل في `en` والعكس — متحقَّق تلقائيًا باختبار عبر [`App\Support\Lang\TranslationParityChecker`](app/Support/Lang/TranslationParityChecker.php).

## 13. قواعد الـ JS و Ajax

- [`App\Support\Lang`](app/Support/Lang) مالوش علاقة بالقسم ده — الملف ده عن `resources/js` بس.
- `core/ajax.js` هو النقطة الوحيدة لأي طلب Ajax في المشروع — jQuery فقط، مفيش `fetch()` ولا `axios` (اتشالت من `package.json` في Batch 1.4 بعد ما `bootstrap.js` القديم اتشال).
- `GET /ajax/csrf-token` — endpoint دائم (مش مؤقت، مش TODO)، بيرجّع CSRF token جديد بعد استجابة 419 عشان `core/ajax.js` يعيد المحاولة مرة واحدة. محمي بـ `throttle:10,1` — من غير CSRF بتاعه (GET) فمحتاج rate limit مستقل يمنع استنزافه.
- المكتبات التقيلة (GSAP/Lenis) لازم تتحمّل بـ **dynamic import بعد `window.load`**، مش جوه الـ bundle الأساسي — وتتجنّب التحميل خالص (مش بس التجاهل بعد التحميل) لو `prefers-reduced-motion: reduce`. `Dersey.motion.enabled` نفسه لازم يتحسب فورًا (قراءة `matchMedia` مباشرة) من غير ما يستنى تحميل المكتبة.
- **بق `@json` في Blade:** الـ arrays المعقّدة (متداخلة + فيها استدعاء دوال زي `route()`) لازم تتبني كمتغيّر PHP الأول (`@php $data = [...]; @endphp`) وبعدين `@json($data)` — استدعاء `@json([...])` مباشر بتعبير متداخل بيتقطع عند أول قوس إغلاق `)` يلاقيه (اتكشف في Batch 1.3 مع `window.Dersey`). كمان: تجنّب كتابة `@directive(` بصيغتها الحرفية جوه أي Blade comment (`{{-- --}}`) — بيلخبط الـ compiler ويسرّب كود PHP لناتج الصفحة.
- أي `<script>` inline في Blade بيستخدم jQuery أو `window.Dersey` لازم يكون `type="module"`. الـ bundle بيتحمّل بـ `defer` ومش بيكون جاهز وقت تنفيذ السكريبتات العادية.

## 14. قواعد طبقة البيانات

- كل مبلغ فلوس `unsignedBigInteger` بالقروش + [`App\Casts\MoneyCast`](app/Casts/MoneyCast.php) — 🚫 ممنوع `decimal`/`float` لأي عمود فلوس في المشروع كله (زي قسم 3).
- كل حالة أو نوع = PHP Enum مدعوم بـ `string` (`App\Enums\*`) — 🚫 ممنوع تخزين string خام في العمود. كل enum بيطبّق `App\Enums\Contracts\HasEnumOption` (`label()` من `lang/{ar,en}/enums.php`، `color()` بيرجّع اسم variant من `x-ui.badge`).
- انتقالات حالة الطلب (`OrderStatus`) تمر **حصرًا** عبر `canTransitionTo()` — مفيش تعديل مباشر لعمود الحالة من غير المرور على الفحص ده. `isFinal()` بترجع `true` لـ `cancelled`/`returned` بس (الحالتين اللي مالهمش أي انتقال خارج منهم).
- **الحذف:**
  - `SoftDeletes`: الكتالوج، المستخدمين (`users`)، `admins`، `addresses`.
  - Hard delete: الجداول الرابطة والمؤقتة بس.
  - **مفيش حذف نهائي للسجلات المالية أبدًا** — الإلغاء **حالة** (`OrderStatus::Cancelled`، `PaymentStatus::Failed`...) مش حذف من الجدول.
  - **`reviews` بره الاتنين دول عمدًا — hard delete حقيقي، مفيهاش `SoftDeletes`** (Batch 2.5). حذف مراجعة بيمسحها نهائيًا من `reviews` ومن حساب `products.avg_rating`/`reviews_count` فورًا (عبر `ReviewObserver::deleted()`) — مفيش استرجاع لمراجعة اتمسحت. ده قرار مقصود (مراجعة مش سجل مالي ولا كتالوج)، مش سهو.
- الجغرافيا (`governorates`, `cities`) على `addresses` بـ `restrict` مش `cascade` — حذف محافظة أو مدينة ما يمسحش عناوين العملاء المرتبطة بيها.
- نظام الترجمة هجين: جداول `{model}_translations` منفصلة (عبر [`App\Support\Traits\HasTranslations`](app/Support/Traits/HasTranslations.php)) للمحتوى المفهرس/القابل للبحث، و`spatie/laravel-translatable` (JSON column) لباقي البيانات المرجعية (زي أسماء المحافظات/المدن). الاسمين نفس بعض (`HasTranslations`) في namespace مختلف — لازم تنتبه لأي `use` غلط.
- **أي قراءة لحقل مترجَم لازم يسبقها `withCurrentTranslation()`** — لو اتنسيت، `Model::preventLazyLoading()` (مفعّل بره الإنتاج من Batch 1.1) هيرمي `LazyLoadingViolationException` صريح في التطوير/الاختبار **قبل** ما ينفّذ أي استعلام، بدل N+1 صامت يبان كبطء غامض بعدين. مُتحقَّق فعليًا: عدد الاستعلامات ثابت على 2 مهما زاد عدد الصفوف لما تستخدم الـ scope صح.
- **`migrate:fresh` ما بيمسحش Redis** — أي seeder بيعتمد على كاش (زي `spatie/laravel-permission`، اللي بيكاش الأدوار/الصلاحيات لمدة 24 ساعة) لازم يبطّل الكاش ده في أول الـ `run()` بتاعه (`app(PermissionRegistrar::class)->forgetCachedPermissions()`)، وإلا التشغيلة الثانية لـ `migrate:fresh --seed` ممكن تقرا IDs قديمة باظت مع الجداول اللي اتمسحت.
- **`kalnoy/nestedset` (النسخة المثبتة v6) مفيهاش عمود `depth` تاني** — بيوفر بس `_lft`/`_rgt` + `parent_id`، والمستوى (depth) بيتحسب وقت الاستعلام بس عبر `->withDepth()`، مش عمود متخزّن. اتأكد من ده بقراءة الكود مباشرة (`vendor/kalnoy/nestedset`)، مش افتراض. لو محتاج المستوى في نتيجة استعلام، استخدم `withDepth()` بدل ما تضيف عمود `depth` يدوي (هيبقى مصدر حقيقة تاني ممكن يتفرقع عن `_lft`/`_rgt`).
- **`Category::descendants()` و `descendantProductsCount()` بيقروا `_lft`/`_rgt` من نسخة الموديل اللي في الذاكرة، مش من قاعدة البيانات كل مرة** — لو عدّلت الشجرة (ضفت/نقلت/مسحت تصنيف) في نفس الـ request على instance موجود عندك بالفعل، لازم تعمل `$category->refresh()` قبل ما تنادي `descendants()`/`descendantProductsCount()` عليه تاني، وإلا هترجع نتيجة قديمة (الحدود اللي كانت قبل التعديل). موديل مجلوب طازة (زي route model binding في كنترولر) مش متأثر بالمشكلة دي.
- `Category::canBeDeleted(): bool` و `Category::deletionBlockers(): array` (بترجع translation keys من `lang/{ar,en}/errors.php`, مش نص خام) — الواجهة الإدارية لازم تستخدمهم عشان تعطّل زرار الحذف بدل ما تسيب المستخدم يضغط وياخد خطأ. أي منطق منع حذف جديد (زي منتجات مرتبطة بتصنيف) لازم يتضاف هنا وفي [`App\Observers\CategoryObserver`](app/Observers/CategoryObserver.php) مع بعض، مش في مكان واحد بس، عشان الفحص في الواجهة والفحص الفعلي في الحذف ميختلفوش عن بعض.
- **`order_number` بيتولّد من `id` الطلب نفسه بعد الإدراج** (`ORD-{year}-{id:06d}`)، مش من `max(id) + 1` — الإدراج بيحصل الأول برقم مؤقت (`PENDING-{uuid}`) عشان يستوفي `NOT NULL`/`UNIQUE`، وبعدين بيتحدّث بالرقم الحقيقي المشتق من الـ auto-increment اللي MySQL نفسه ضامن تفرّده تحت التزامن. أي توليد رقم طلب جديد لازم يتبع نفس المنطق، مش يخترع sequence منفصلة.
- **حماية `coupons.used_count` من التزامن بـ `lockForUpdate()` وقت التأكيد** (`CouponService::recordUsage()`) — مُتحقَّق فعليًا بـ 5 عمليات نظام تشغيل متوازية بتضرب نفس الصف على MySQL حقيقي (مش محاكاة): كوبون بحد أقصى 3، 3 نجحوا و2 اترفضوا بـ `CouponLimitReachedException`.
- **صلاحية الكوبون على السلة لازم تتفحّص بـ `CouponService::validate()`، مش بس وجوده** — وجود `cart->coupon` وحده مش دليل إنه صالح (ممكن يبقى منتهي أو تحت `min_order_amount`). أي كود بيتفاعل مع كوبون مطبّق على سلة (الخصم، الشحن المجاني، تسجيل الاستخدام) لازم يعتمد على نتيجة `validate()` مش على مجرد `!= null`.
- **مدة صلاحية السلة: يوم للضيوف، 7 أيام للمستخدمين المسجّلين** (`CartService::findOrCreateForGuest()`/`findOrCreateForUser()`) — `ReleaseExpiredCartsJob` هو اللي بيفك الحجز ويمسح السلة بعد انتهاء الصلاحية، مش أي كود تاني.
- **منتج اتباع فعليًا (عدّى على `InventoryService::commit()`) ما ينفعش يتحذف نهائيًا** — `inventory_movements.variant_id` بـ `restrictOnDelete()` (حماية سجل التدقيق، من Batch 2.3)، و`product_variants.product_id` بـ `cascadeOnDelete()` من المنتج، فمحاولة `forceDelete()` على منتج اتباع بتترفض على مستوى الداتابيز. ده قرار متعمّد، مش خطأ — أي اختبار أو seeder محتاج يثبت "الطلب بيصمد بعد حذف منتجه" لازم يستخدم `variant` لسه ما اتباعش (مفيهوش `inventory_movements`)، مش الـ variant الحقيقي اللي في الطلب.
- **`InventoryService::commit()` بيسجّل `InventoryMovementType::Out` دايمًا** — العدّاد ده بيغطي دلوقتي كل حالة "خرج من المخزون فعليًا" (بيع عادي)، ومفيش case منفصل للمرتجعات لسه. لما المرتجعات تتضاف (المفروض Batch 2.4)، التفريق بين "خرج للعميل" و"رجع من عميل" لازم يتم عن طريق `reference_type`/`reference_id` (polymorphic) على `inventory_movements`، مش بإضافة enum case جديد بيغيّر معنى `Out` نفسه.
- **⚠️ `OrderStatus::Returned` عمدًا من غير أي استرجاع مخزون تلقائي** (Batch 3.4 قرار 2) — على عكس `Cancelled` اللي بترجّع المخزون تلقائيًا عبر `OrderService::restoreInventory()`، الانتقال لـ `Returned` **مفيهوش أي side effect خالص** جوه `transitionTo()`. الفرق مقصود، مش سهو: طلب اتلغى قبل الشحن، البضاعة أصلًا لسه في المخزن؛ طلب اترجع بعد الشحن، البضاعة ممكن تكون تالفة أو ضايعة أو ما وصلتش أصلًا — الأدمن لازم يراجعها فعليًا قبل ما يرجّعها للمخزون، مش النظام يفترض إنها سليمة ويرجّعها آليًا. شاشة الطلبات (3.4) بتوضّح ده للأدمن (تنبيه + لينك مباشر لشاشة المخزون) بدل ما ترجّع المخزون بنفسها. **ممنوع حد يضيف استرجاع تلقائي لـ `Returned` من غير قرار صريح جديد.**
- **`ProductVariant::available_quantity` accessor محسوب (`stock_quantity - reserved_quantity`)، مش عمود** — 🚫 ممنوع تستخدمه في `WHERE`/`ORDER BY` مباشر (`->where('available_quantity', ...)` هيفشل، العمود مش موجود في الجدول أصلًا). أي فلترة SQL على "المتاح بس" (زي فلاتر التصنيف في Batch 4) لازم تستخدم `whereRaw('stock_quantity - reserved_quantity > 0')` (أو المكافئ) بدل الاعتماد على الـ accessor.
- **مسارات التصنيف/المنتج (Batch 4.3، قرار نهائي)**: `Category` مسار مقطع واحد `/{locale}/{category-slug}` (أي مستوى في الشجرة — الـ slug فريد عالميًا لكل locale، مش داخل الأب، اتحقّق من الـ migration مباشرة). `Product` مسار مقطعين مبني على **الفئة الأساسية بس** `/{locale}/{category-slug}/{product-slug}` (`primary_category_id`، مش أي فئة من الـ pivot). منتج اتوصله بفئة تانية **صحيحة** (موجودة في `category_product`) بيعمل **301** للمسار الأساسي؛ فئة غلط/مش موجودة في المسار بالمرة → **404**. 🔴 **خطر ترتيب موثّق**: مسار التصنيف بمقطع واحد بيطابق أي مسار مستقبلي بمقطع واحد (زي صفحة ثابتة `/ar/about`) — **لما `Front\PagesController` يتعمل، لازم route الصفحات الثابتة يتسجّل قبل `/{categorySlug}` في `routes/web.php`**، مش بعده (مفيش تصادم فعلي دلوقتي، لأن مفيش `PagesController` أصلًا).
- **⚠️ `Product::seoPath()` و`Category::seoPath()` اتحدّثوا فعليًا في Batch 4.3 — التوقيع اتوسّع، مش القيمة بس** — القاعدة القديمة (Batch 2.5) وصفت `seoPath()` كـ"المكان الوحيد اللي يتعدّل"، لكن اتضح أثناء 4.3 إن مسار المنتج محتاج **سلاج الفئة الأساسية**، وده مش متاح بتوقيع `(slug, locale)` القديم. الحل المُتبنى:
  - `Category::seoPath(Category $category, string $slug, string $locale): string` — `$category` مش مستخدم فعليًا (مسار الفئة بيعتمد على الـ slug بس)، اتسيب في التوقيع بس عشان يتطابق مع `Product::seoPath()` (نفس شكل الاستدعاء من `GeneratesSlugRedirect`).
  - `Product::seoPath(Product $product, string $slug, string $locale): ?string` — بيرجّع `null` لو `$product->primary_category_id` فاضي (منتج مش من خلال `ProductService::changeStatus()` — نادر، بيانات seed/factory بس، مش مسار إنتاج حقيقي).
  - `App\Observers\Concerns\GeneratesSlugRedirect::handleSlugChange()` بقى بياخد **3 معاملات** `(Model $translation, Model $owner, Closure $pathBuilder)` بدل 2 — `$owner` هو الموديل نفسه (`Product`/`Category`) بتاع الـ translation، بيتجاب fresh مع `primaryCategory.translations` محمّلة قبل ما الـ Observer ينادي `handleSlugChange()` (عشان `preventLazyLoading` مفعّل بره الإنتاج). `$pathBuilder` بقى `Closure(Model $owner, string $slug, string $locale): ?string`. لو `$pathBuilder` رجّع `null` لأي طرف (من الـ old أو الـ new slug)، **الـ redirect بالكامل بيتخطّى بصمت — مش بيرمي استثناء** (منتج بلا فئة أساسية وقت تغيير الـ slug).
  - `ProductTranslationObserver`/`CategoryTranslationObserver` بقوا بيلمسوا (مصرَّح بيه صراحة في قرار 4.3 — القاعدة القديمة "الميثودان هما المكان الوحيد" **اتلغت**، `seoPath()` لسه بس المكان الوحيد اللي **شكل المسار نفسه** بيتحدد فيه).
  - **دين مسجَّل عمدًا**: تغيير فئة منتج (`primary_category_id`) مبيولّدش أي `redirect` تلقائي حاليًا — بس تغيير الـ *slug* هو اللي بيولّد. لو حد غيّر فئة منتج من غير ما يغيّر السلاج، الرابط القديم (بالفئة القديمة) هيفضل شغّال (بيعمل 301 للفئة الجديدة عبر منطق "فئة صحيحة تانية" فوق) بس مفيش صف `redirects` بيتسجّل ليه رسميًا. Phase 8، محتاج قرار صريح لو لزم.
  - **باكفيل**: أمر `php artisan redirects:backfill-seo-paths` (`App\Console\Commands\BackfillSeoRedirectPathsCommand`) — بيحوّل صفوف `redirects` القديمة (`/{locale}/products/{slug}`، `/{locale}/categories/{slug}`) للاصطلاح الجديد، idempotent (إعادة تشغيله على صفوف اتحوّلت فعلاً بيسيبها زي ما هي)، وبيتخطّى (مع تحذير) أي صف منتج مينفعش يتحل لمنتج حقيقي بفئة أساسية. صفر صفوف مطابقة على بيانات التطوير الحالية وقت الكتابة (كل الـ 4 صفوف الموجودة من `RedirectSeeder`، مش من الـ observer).
- **حقول الصور المفردة**: `promoteUpload(null, ...)` بترجّع `null`، فأي `beforeSave()` بيسند نتيجتها مباشرة بيمسح الصورة عند التعديل. كل الكنترولرات بتحرس بـ `unset()` لما الحقل ميتبعتش. **اتصلح في 3.5-B.**
- **`Page` بتخزّن `meta_title`/`meta_description` كأعمدة على `page_translations`، مش عبر `HasSeo`/`seo_metas` زي `Product`/`Category`/`Post`** — مقصود (Batch 3.5-C1، قرار 1) — الصفحات محتواها ثابت ومفيش داعي لطبقة SEO منفصلة.
- **جدولة نشر المدونة محتاجة `php artisan schedule:work` شغّال محليًا** — `PublishScheduledPostsJob` مسجَّل في `routes/console.php` (`Schedule::job(...)->everyMinute()`, Batch 3.5-C1)، بس Laravel نفسه ملوش أي آلية تشغّل الجدول ده تلقائيًا من غير عملية `schedule:work` (أو cron حقيقي بيصدّر `schedule:run` كل دقيقة) شغّالة. **ده غير مرتبط بمشكلة Horizon على Windows** (§1) — الـ scheduler نفسه مالوش اعتمادية على `ext-pcntl`/`ext-posix`، بس برضه محتاج عملية منفصلة شغّالة عشان `PostStatus::Scheduled` يتحوّل فعليًا لـ `Published` في معاده.
- **نص المراجعة (`rating`/`title`/`comment`/`images`) غير قابل للتعديل من الأدمن** — محتوى العميل. الأدمن بيوافق أو يرفض أو يرد بس (Batch 3.5-C2، قرار 1). مفيش أي حقل منهم في `ReviewsController::rules()`/أي فورم إداري — لو اتبعتوا في request بيتجاهَلوا تمامًا (مش موجودين في الـ validation أصلًا فمش بيوصلوا لـ `fill()`).
- **`settings` هي مصدر الحقيقة للمفاتيح اللي فيها** (Batch 3.6-A، قرار 3) — `config('dersey.store.*')` بتُستخدم كقيمة بذرة في `SettingSeeder` وقت الزرع بس — تعديل `.env` بعد كده مبيغيّرش القيمة المخزّنة. المفاتيح المتاحة للتعديل من شاشة الإعدادات ثابتة ومعرّفة مركزيًا في `config/admin-settings.php` — راجع القسم ده كمان للمفاتيح اللي `.env` (Paymob، R2) لسه هي مصدر حقيقتها، مش الـ DB.
- **`addresses.user_id` هيبقى `nullable` لدعم طلبات الضيوف** (Batch 4.1) — المشروع بلا تسجيل دخول للعملاء (قرار Batch 4.1's inventory)، والـ FK إلزامي حاليًا. الـ migration يتعمل **مع باتش الـ checkout** نفسه، مش قبله بمعزل عن باقي التغييرات اللي بتحتاجها. 🚫 نمط "`Address` في الذاكرة بلا `->save()`" (تمريره كـ object غير محفوظ لـ `OrderService::createFromCart()`/`ShippingService::getAvailableMethods()`) **مرفوض كحل نهائي** — هش وسهل يتكسر بغلطة بسيطة زي `Address::create()` بدل `new Address()`، ومحدش موثّقه كنمط متعمّد.
- **PayPal مرفوض كبوابة دفع** (Batch 4.1) — المشروع Paymob و EGP فقط (قرار مقفول، زي قسم 1). أي بوابة دفع تانية محتاجة قرار صريح منفصل، خصوصًا لو بحساب أو عملة مختلفين عن الوضع الحالي.
- **page loader اتشال في 4.4-A.** كان بيغطي الرئيسية ثانيتين كحد أدنى في كل زيارة ويأخّر LCP، وكان بيخلّي أي حركة دخول تشتغل وهي مستخبية. لحظة "الوصول" بقت كشف الهيرو نفسه.

## 15. قواعد التسمية

- جداول الداتابيز: جمع (`products`, `order_items`).
- الموديلات: مفرد (`Product`, `OrderItem`).
- الـ routes: kebab-case (`/best-sellers`, `/order-confirmation`).

## 16. بنية المجلدات

```
app/
├── Casts/                    # MoneyCast
├── Enums/                    # 10 domain enums + Contracts/HasEnumOption
├── Http/
│   ├── Controllers/{Front,Admin}/
│   ├── Middleware/            # AssignRequestId + غيرها
│   ├── Requests/{Front,Admin}/
│   └── Resources/
├── Models/                    # Model.php + Translation.php (أساسيين) · User, Admin, Address, Governorate, City, Setting · Concerns/
├── Repositories/Contracts/
├── Services/{Cart,Order,Payment,Inventory,Media,Seo}/  # + SettingsService.php
├── Support/
│   ├── Money.php              # Value Object
│   ├── Cache/                 # CacheKeys, VersionedCache, HasVersionedCache
│   ├── Traits/                 # HasTranslations
│   └── Helpers/                # money()
├── Observers/                 # SettingObserver, AddressObserver
├── Policies/
├── Jobs/
└── View/Components/

resources/
├── css/{app.css,admin.css}
├── js/
│   ├── app.js / admin.js
│   ├── core/                  # ajax.js, toast.js, loader.js, form.js (jQuery)
│   ├── modules/
│   └── admin/                 # table.js, media.js, editor.js
├── fonts/
├── views/{layouts,components,front,admin,emails}/
└── lang/{ar,en}/

routes/
├── web.php
├── admin.php                  # prefix: admin, middleware: web
└── ajax.php                   # prefix: ajax, middleware: web
```

الفولدرات الفاضية دلوقتي بيها `.gitkeep` وهتتملى تدريجيًا في Phase 2 حسب الموديلات والفيتشرز الفعلية — ممنوع نعمل abstractions/كلاسات لموديلات لسه مش موجودة.

### صيغة Git

- Branch أساسي: `main`. Branch تطوير: `dev`.
- صيغة البرانشات: `abdallah/feature/branch-name`.
- صيغة الـ commits: `type: description` (`feat`, `fix`, `chore`, `refactor`, `style`, `docs`) — commit منفصل لكل وحدة منطقية.
- رسائل الـ commit لازم تتبع `type: description`. الريبو فيه commit واحدة قديمة (`8721e21 remaining files`) من Batch 1.1 مخالفة للقاعدة — متروكة عمدًا (إعادة كتابة التاريخ مخاطرة أكبر من الفايدة) ومش سابقة يُقاس عليها.
- `pint.json` بمعيار `laravel`. شغّل `vendor/bin/pint` قبل أي commit.

## 17. قواعد لوحة التحكم

- **`App\Support\Admin\AdminTable`** هي المحرك الوحيد لأي جدول في اللوحة — الترتيب/البحث/الفلترة/الترقيم/التصدير كلهم من نفس الاستعلام (`filteredQuery()`)، سواء الاستجابة JSON (Ajax) أو HTML (أول تحميل عبر `x-admin.table`). أي جدول جديد لازم يرث منها، مش يبني منطق بحث/ترتيب مستقل.
  - **البحث في الحقول المترجمة**: `translatedSearchColumns()` بيدوّر عبر علاقة `translations()` (من `HasTranslations`)، وبيطبّق نسخة SQL من قواعد `App\Support\Search\ArabicNormalizer` (توحيد الألف/الياء/التاء المربوطة عبر `REPLACE()` متداخلة) على العمود، ومصطلح البحث بيتطبّع فعليًا بنفس الكلاس قبل المقارنة. تجريد التشكيل مش متطبّق على العمود عمدًا (النصوص المخزنة عمليًا من غير تشكيل).
  - **الفرز على عمود مترجَم**: عمود بعلامة `'translatable' => true` مع `'sortable' => true` بيخلّي `applyTranslatedSort()` يعمل `LEFT JOIN` تلقائي على جدول الترجمة (فلتر الـ locale في الـ `ON` مش `WHERE` — عشان يفضل LEFT فعليًا، الصف اللي من غير ترجمة بيفضل ظاهر) بدل `orderBy()` عادي على عمود مش موجود في الجدول الأساسي أصلًا (كان بيرمي `Unknown column` على MySQL — راجع قسم 18).
  - **تصدير CSV**: مباشر (streamed) لو عدد الصفوف ≤ 1000، وإلا `ExportAdminTableJob` (queued) بيكتب الملف على قرص `local` (مش `private` — `private` مبني على S3/R2 وبيانات الاعتماد فاضية في التطوير المحلي؛ لما R2 يتظبط في الإنتاج القرار ده محتاج مراجعة).
- **`App\Http\Controllers\Admin\AdminController`** — base class لأي resource controller جديد (index/create/store/edit/update/destroy/bulkDestroy)، route params بالـ id مباشر مش route-model-binding عشان يفضل عام. أي domain exception بتتطلع من `destroy()` (زي `CategoryHasDependentsException`) **من غير try/catch** — الـ exception بترندر نفسها.
- ⚠️ **Authorization في اللوحة لازم يمر على `AdminController::authorize()`**، مش `AuthorizesRequests` الافتراضي مباشرة — الافتراضي بيقرا المستخدم من الـ guard الافتراضي (`web`) مش `admin`، فهيرفض كل حاجة صامت. لو عملت controller برّه `AdminController` واحتجت authorize، استخدم `Gate::forUser(Auth::guard('admin')->user())` بنفس المنطق.
- ⚠️ **`spatie/laravel-activitylog`**: الـ causer الافتراضي بيتحل بنفس مشكلة الـ guard بالظبط. `AppServiceProvider::boot()` فيه `CauserResolver::resolveUsing()` بيفحص `admin` الأول وبعدين `web` — أي كود تاني بيسجّل activity يدوي (زي `LoginController`'s الفشل في الدخول) لازم يعتمد على الـ resolver ده، ممنوع `causedBy(Auth::user())` مباشر (هيرجع null على طلبات اللوحة).
- ⚠️ **`App\Models\Concerns\HasDefaultActivityLog` لازم يفضل فيه `->logFillable()`** — من غيرها `logAttributes` بتفضل فاضية و`attributesToBeLogged()` بترجع `[]` دايمًا، يعني التسجيل التلقائي (`created`/`updated`/`deleted`) بيبقى no-op صامت تمامًا بغض النظر عن `logOnlyDirty()`. ده كان باگ حقيقي من Batch 2.1 اتصلح في Batch 3.0 — لو عدّلت الـ trait ده لازم تتأكد إن `logFillable()`/`logAll()`/`logOnly()` واحد منهم موجود دايمًا.
- **القائمة الجانبية** بتتبني من `config('admin-menu')` (مصفوفة PHP، مش HTML) عبر `App\Support\Admin\Menu::visible()` — بتفلتر حسب صلاحية كل عنصر وبتتأكد إن الـ route موجود فعلاً (`Route::has()`) قبل ما تعمل لينك؛ عنصر مسارَه لسه مش مُسجّل بيتعرض معطّل بـ"قريبًا" بدل ما يكسر الصفحة.
- **حالة طي القائمة الجانبية متخزنة في كوكي** (`admin_sidebar_collapsed`, سنة) — بيتقرا server-side في `layouts/admin.blade.php` عشان الحالة تتطبّق من أول render من غير flash، وJS بيحدّثه عند التبديل.
- **الحقول المترجمة في أي فورم (`x-admin.translatable-tabs` + `x-admin.form :translatable="true"`) لازم تتسمّى `translations[{locale}][{field}]`** — ده الاتفاق اللي `admin/form.js` بيعتمد عليه عشان يفتح التاب الصح تلقائيًا لما يجي خطأ 422 على لغة مش ظاهرة حاليًا.
- **FilePond و CKEditor 5 لازم يتحمّلوا بـ dynamic import**، مش جوه `admin.js` الأساسي — نفس قاعدة GSAP/Lenis في المتجر (قسم 13) بالظبط. الحزمة الأساسية لازم تفضل صغيرة (~38KB gzip)، والمكتبات التقيلة (FilePond ~43KB، CKEditor ~525KB gzip) تتحمّل بس لما `[data-media-picker]`/`[data-editor]` موجودين في الصفحة.
- **رفع الملفات المؤقت** (`MediaUploadController`, قبل ما أي resource يرتبط بيه فعليًا) بيتحقق من النوع الحقيقي (`image`/`mimes:` — فحص محتوى حقيقي عبر fileinfo مش امتداد الملف)، وبيتخزن على قرص `local` تحت `tmp-uploads/` — مش `media`/R2، لحد ما resource حقيقي يرتبط بالملف المرفوع.
- **إنشاء حساب أدمن جديد**: من داخل اللوحة لسه مش موجود (index-only دلوقتي، Batch 3.0) — الطريقة الوحيدة هي `php artisan admin:create` (تفاعلي أو بـ `--name`/`--email`/`--password`/`--role`). ممنوع تسجيل حساب ذاتي من أي مكان.

## 18. قواعد الاختبارات

- **الاختبارات بتشتغل على SQLite افتراضيًا (`phpunit.xml`, `:memory:`) — ده مش ضمان لسلوك MySQL.** SQLite بتتساهل في حاجات MySQL بترفضها، وده مش افتراض نظري — كل الحالات دي اتصادفت فعليًا في Batch 3.1:
  - فرز (`ORDER BY`) على عمود مش موجود في الجدول نفسه (زي عمود مترجَم على جدول `{model}_translations`) بيعدي بصمت على SQLite لو الاستعلام فيه `LIMIT`، بينما MySQL بيرمي `SQLSTATE[42S22]: Unknown column` صريح.
  - `Schema::fullText()` مالهاش دعم خالص على SQLite (بترمي `RuntimeException`) — الفهرس بيتشال بالكامل من الـ migration على بيئة الاختبار (`if (driver !== 'sqlite')`, راجع `create_product_translations_table`). يعني أي اختبار بيعتمد على بحث FULLTEXT لازم يشتغل على MySQL فعليًا، وإلا هيفشل (أو الأخطر: يتخطّى بصمت من غير ما يتحقق من حاجة).
  - InnoDB (MySQL) بيحدّث فهرس الـ FULLTEXT بس لما الـ transaction اللي عمل الـ INSERT يتعمله commit فعليًا — و`RefreshDatabase` بيلف كل اختبار في transaction بترجع rollback في الآخر، يعني الفهرس عمليًا **مبيتحدّثش خالص** جوه اختبار بيستخدم `RefreshDatabase`. أي اختبار FULLTEXT لازم يستخدم `Illuminate\Foundation\Testing\DatabaseMigrations` بدل `RefreshDatabase`.
  - بحث FULLTEXT الافتراضي (`NATURAL LANGUAGE MODE`) بيستبعد أي كلمة موجودة في أكتر من 50% من صفوف الجدول (بيعتبرها stopword) — على جدول صغير زي في الاختبارات ده بيحصل بسهولة شديدة. استخدم `['mode' => 'boolean']` عشان تتجنّب السلوك ده.
- **أي كود بيلمس SQL خام، joins، قيود (unique/FK)، أو FULLTEXT لازم يتأكد على MySQL فعليًا قبل ما يتقفل** — السويت الافتراضي على SQLite مش كفاية دليل.
- **بيئة اختبار MySQL منفصلة**: `phpunit.mysql.xml` بيوصّل على قاعدة `dersey_testing` — منفصلة تمامًا عن `dersey` بتاعة التطوير (`RefreshDatabase`/`DatabaseMigrations` بيمسحوا/يعيدوا بناء الجداول في كل تشغيلة، فمينفعش تتوجّه على قاعدة فيها بيانات حقيقية). تتعمل مرة واحدة بس:
  ```bash
  mysql -u root -e "CREATE DATABASE IF NOT EXISTS dersey_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
  ```
- **الاختبارات "الحرجة"** (فرز على أعمدة مترجَمة، قيود unique عبر اللغات، FULLTEXT، أي join يدوي) متعلَّمة بـ Pest group باسم `mysql-critical`. تتشغّل بـ:
  ```bash
  composer test:mysql
  ```
  (بيشغّل `vendor/bin/pest -c phpunit.mysql.xml --group=mysql-critical` بس، مش السويت كله، عشان يفضل سريع وما يبطّاش دورة التطوير العادية). أي اختبار جديد بيلمس نفس الفئات دي (SQL خام/joins/قيود/FULLTEXT) لازم يتعلّم `->group('mysql-critical')` زيهم بالظبط.

## 19. ديون تقنية معروفة (مسجّلة عمدًا، Phase 8)

البنود دي معروفة ومقبولة مؤقتًا — **ممنوع حد يصلّحها من غير قرار صريح**، الهدف بس إنها متوثّقة عشان محدّش يكتشفها من الصفر أو يفترض إنها سهو:

- **`order_items.variant_id` مش `restrictOnDelete()`** — على عكس `inventory_movements.variant_id` اللي فعلاً بـ `restrictOnDelete()` (قسم 14). يعني منتج اتباع فعليًا لسه متحمي من الحذف عن طريق `inventory_movements`، بس لو يومًا ما `inventory_movements` اتشالت أو الـ FK بتاعها اتغيّر من غير ما حد يلاحظ إن `order_items` بتعتمد على نفس الحماية بالتبعية، الحماية ممكن تختفي بصمت. لازم `order_items.variant_id` تاخد نفس `restrictOnDelete()` بشكل مستقل، مش تتكل على FK تاني.
- **`authorize()` مكرّرة بين `App\Http\Controllers\Admin\AdminController` و`App\Http\Controllers\Admin\ProductVariantsController`** — نفس منطق `Gate::forUser(Auth::guard('admin')->user())` مكتوب في المكانين لأن `ProductVariantsController` مش وارث من `AdminController` (قرار Batch 3.2-B، الأسباب موثّقة في تاريخ الـ commits). أي تعديل مستقبلي على منطق الـ authorization في الأساسي (`AdminController`) لازم يتنسخ يدويًا للنسخة التانية لحد ما تتعمل trait مشتركة.
- **تصحيح ترتيب الترقيم (id-tiebreaker، منع تكرار/إسقاط صفوف بين صفحتين متتاليتين) متطبّق في `ProductsTable` بس** — `App\Support\Admin\Tables\ProductsTable`. الجداول التانية اللي بترث من `AdminTable` (البراندات، التصنيفات، الخصائص) لسه معرّضة لنفس المشكلة (تكرار أو إسقاط صف لو فيه أكتر من صف بنفس قيمة عمود الترتيب). الإصلاح الصحيح مكانه `App\Support\Admin\AdminTable` نفسها (المحرك المشترك، قسم 17) مش كل جدول لوحده.
- **`Product::publicationBlockers()` بيتنادى مرتين في صفحة تعديل المنتج** — مرة في `edit.blade.php` (`$blockers = $model->publicationBlockers();` لعرض تنبيه الشروط الناقصة) ومرة تانية مستقلة في الـ partial المتضمّن `_tab-basic.blade.php` (نفس الاستدعاء بالظبط). كل استدعاء بيولّد نفس مجموعة الاستعلامات (بما فيها فحص الشرط 5 والشرط 6 من Batch 3.2-C) — يعني 4 استعلامات مهدورة في كل تحميل صفحة. الحل: تُحسب مرة واحدة في `ProductsController::edit()` وتتمرّر للـ view كمتغيّر (زي `$variants`/`$images`)، بدل ما الاتنين يعيدوا حسابها بشكل مستقل. مكتشَف في Batch 3.2-C-fix، مش مُصلَّح عمدًا لأنه بيلمس `edit.blade.php` (بنية مشتركة).
- **`App\Events\VariantLowStock` بيتبعت من غير أي listener** — `InventoryService::dispatchLowStockIfNeeded()` بيطلق الحدث ده كل مرة `stock_quantity` بينزل لحد `low_stock_threshold` أو أقل (عبر `adjust()`/`commit()`)، بس مفيش أي listener مسجَّل بيسمعه حاليًا (اتفحص فعليًا، صفر نتائج). إشعارات نفاد المخزون (إيميل/إشعار للأدمن) — Phase 8.
- **لينك "مراجعة variants الطلب" في شاشة الطلبات بيفتح لينك لكل SKU على حدة** — `InventoryTable` مفيهاش فلتر بـ variant ids متعددة، فلو الطلب فيه أكتر من عنصر، الأدمن بيلاقي أكتر من لينك (واحد لكل SKU) بدل لينك واحد مجمّع يعرض كل variants الطلب مرة واحدة. Phase 8.
- **إلغاء الطلب مبيرجّعش استخدام الكوبون** — `OrderService::transitionTo()`/`restoreInventory()` بيرجّعوا المخزون عند الإلغاء، بس **مفيش أي منطق مماثل لـ `Coupon`/`CouponUsage`**: `coupons.used_count` بيفضل متزوّد، وصف `coupon_usages` بيفضل موجود، حتى لو الطلب اللي استخدم الكوبون اتلغى بالكامل. مكتشَف في جرد Batch 3.5-A، مش مُصلَّح عمدًا لأنه بيلمس `CouponService`/`OrderService` (بنية مشتركة) ومحتاج قرار على دورة حياة الكوبون كاملة مع الـ checkout — Phase 5.
- **`Coupon::usage_limit_per_user` بيتفحص من غير قفل** — `CouponService::validate()` بيفحص الحد الفردي بـ `count()` عادي على `coupon_usages` وقت "تطبيق" الكوبون، بينما `recordUsage()` (وقت التأكيد الفعلي) بتاخد `lockForUpdate()` وتعيد الفحص للحد **الإجمالي** بس (`usage_limit`)، مش الفردي. يعني سباق حقيقي ممكن يخلّي نفس المستخدم يستخدم كوبون "مرة واحدة للفرد" أكتر من مرة لو طلبين اتعملوا في نفس اللحظة بالظبط. مكتشَف في جرد Batch 3.5-A، مش مُصلَّح عمدًا لنفس سبب البند اللي فوقه — Phase 5.
- **`AdminTable` مفيهاش آلية تعطيل row action حسب حالة الصف** — `AdminTable::visibleRowActions()` بتفلتر الإجراءات بالصلاحية (`permission`) بس، مفيش دعم لقاعدة عمل زي `Coupon::canBeDeleted()` (زرار يتعطّل لصف بعينه حسب بياناته، مش حسب صلاحية الأدمن). عشان كده زرار حذف الكوبون **مش موجود كـ row action في شاشة الكوبونات** — اتنقل لصفحة التعديل، اللي فيها تحكّم كامل في الـ Blade يسمح بـ `@if($canDelete)` مباشر. لو الحاجة دي هتتكرر في جداول تانية، الحل الصحيح مكانه `AdminTable` نفسها (زي بند الـ id-tiebreaker فوق) — Phase 8.
- **`CouponObserver::deleting()` مبيشتغلش على الحذف الجماعي عبر query builder** — أحداث Eloquent model (`deleting()`/`deleted()`) بتتفعّل بس على حذف موديل فردي (`$model->delete()`)، مش على `Coupon::query()->delete()` أو أي حذف جماعي مشابه. مفيش أي مسار كده في الكود حاليًا (اتفحص فعليًا، صفر نتائج) — بس أي bulk-delete مستقبلي للكوبونات (زي `bulkAction()` لو اتضافت لشاشة الكوبونات) هيتخطّى حماية `canBeDeleted()` تمامًا من غير ما حد يلاحظ. مكتشَف في Batch 3.5-A-fix — Phase 8.
- **حقول الصور المفردة في اللوحة (`banners.image` · `banners.image_mobile` · `brands.logo` · `categories.image` · `categories.icon`) مفيهاش `width`/`height`** — على عكس `product_images`. القرار مش تأجيل: كل موضع بانر (وكل مكان تاني بيعرض logo/icon) له نسبة أبعاد مصمّمة ثابتة، فالـ `aspect-ratio` بييجي من تصميم الموضع نفسه مش من أبعاد الصورة المرفوعة — قرار Batch 3.5-B، decision 2. الواجهة هتعتمد على `aspect-ratio` من تصميم كل موضع. Phase 6 (Core Web Vitals).
- **`banners.link` نص حر** — مفيش ربط منظّم (FK/polymorphic) بمنتج أو تصنيف، على عكس `couponables`. القرار مؤجّل لـ Phase 4 لما التصميم يوضّح الاحتياج الفعلي (بانر بيودّي لمنتج بالظبط ولا مجرد رابط).
- **`store.maintenance_mode` مزروع في `settings` بس مفيش middleware بيفحصه ومفيش واجهة أمامية تتقفل** — اتشال عمدًا من شاشة الإعدادات (Batch 3.6-A، قرار 2) لحد ما يبقى ليه أثر فعلي. الصف فاضل زي ما هو في `SettingSeeder`/الداتابيز، بس `config/admin-settings.php` (تعريف حقول الشاشة) متعمّد ميذكروش. Phase 4.
- **`HorizonServiceProvider` فيه `TODO(Phase 2)` بيقول "لما الأدوار تتعمل استبدل الـ gate بـ `hasRole('admin')`"** — الأدوار موجودة فعليًا من Batch 3.0 والـ TODO متروك زي ما هو، مش مرتبط بأي حاجة. Horizon نفسه مش شغّال على Windows (قسم 1)، فالـ gate ده مش مُختبَر عمليًا أصلًا. مكتشَف في مراجعة إغلاق المرحلة 3.
- **`spatie/laravel-medialibrary` مثبّتة والـ config منشور (`config/media-library.php`, 363 سطر) بس صفر استخدام لـ `HasMedia`/`Spatie\MediaLibrary` في `app/` كله** — المشروع بيستخدم pipeline تحويل صور مخصّص (`config('dersey.media')`) بدل الباكدج دي. قسم 5 نفسه بيفترض استخدام لـ `HasMedia` مش موجود فعليًا. القرار: إزالة الباكدج أو تصحيح قسم 5. مكتشَف في مراجعة إغلاق المرحلة 3.
- **`refunds` و `return_requests` (جداول + موديلات + enums) موجودين بالكامل بصفر كود تطبيقي** — لا كنترولر ولا service ولا factory ولا اختبار بيلمسهم، وده بيتعارض ظاهريًا مع قسم 1 ("بيع نهائي، مفيش إرجاع/تبديل داخل النظام"). نفس نطاق دورة حياة الطلب بعد الشحن اللي بندي إلغاء الكوبون فوق مؤجّلين ليه — Phase 5. مكتشَف في مراجعة إغلاق المرحلة 3.
- **`Faq` و `FaqCategory` مزروعين (`FaqSeeder` شغّال وقت `migrate:fresh --seed`) بس بلا أي شاشة أدمن CRUD** — البيانات متاحة للقراءة مباشرة من الموديل، بس مفيش طريقة تتعدّل من اللوحة غير التدخّل اليدوي في الداتابيز. مكتشَف في مراجعة إغلاق المرحلة 3.
- **`products.views_count` · `posts.views_count` · `banners.clicks_count` — أعمدة موجودة بصفر كود بيزوّدها في أي مكان** — ⚠️ مختلف تمامًا عن `Review.helpful_count` و`Product.avg_rating`/`reviews_count` اللي **بيتحدّثوا فعليًا** عبر `ReviewHelpfulVoteObserver`/`ReviewObserver` (قسم 14) — العدّادات التلاتة دي بس هي الميتة. `PostSeeder` بيحط أرقام عشوائية وهمية (`random_int(50, 3000)`) للعرض بس، مش حقيقية. منطق الزيادة يتضاف **مع** صفحات المنتج/المقال والبانر في Phase 4 نفسها — مش بند Phase 8 مؤجّل. مكتشَف في مراجعة إغلاق المرحلة 3. Phase 4.
- **`reviews.user_id` و `review_helpful_votes.user_id` عمودين `NOT NULL`** — بيتعارض مباشرة مع قرار "مفيش تسجيل دخول للعملاء" (Batch 4.1's inventory). كتابة مراجعة من الواجهة أو التصويت بـ"مفيد" **مستحيلين حاليًا** لأي زائر، لأن مفيش حساب يتربط بيه الصف. الجزء الإداري (موافقة/رفض/رد، Batch 3.5-C2) شغّال والمراجعات المزروعة بتظهر عادي — المشكلة في مسار الكتابة من الواجهة بس. القرار (الأعمدة تبقى `nullable` + بيانات ضيف زي `orders.guest_email`؟ ولا المراجعات تتأجل لحد ما يبقى فيه حسابات؟) محتاج نقاش معماري منفصل — Phase 5.
- **`CouponService::validate()` بتتجاهل `usage_limit_per_user` و `first_order_only` في صمت لو `$user = null`** — الفحصين الاتنين محاطين بـ `if ($user && ...)`، فبيتخطّوا تمامًا من غير أي exception أو تحذير. وبما إن "مفيش تسجيل دخول" يعني كل عميل دلوقتي ضيف، الشرطين **بلا أي أثر فعلي حاليًا** — كوبون "مرة واحدة للعميل" أو "أول طلب بس" بيشتغل كأنه مفيهوش القيد ده خالص. مكتشَف في مراجعة إغلاق المرحلة 3 — Phase 5 (نفس قرار دورة حياة الحسابات فوق).
- **`CacheKeys::navigation()` ميتة معماريًا** — مبنية على tag `navigation`، و`CategoryObserver` بيعمل `bump` على tag `category` بس (مطابق `categoryTree()`/`facets()`) — يعني مفيش أي حاجة بتبطّل `navigation()` أبدًا. Batch 4.1 استخدم `CacheKeys::categoryTree($locale)` بدلها للمينيو الحقيقية بدل ما يلمس `CategoryObserver`. القرار: حذف `navigation()` نهائيًا أو ربطها بـ observer بيعمل bump على tag `navigation` — قرار صريح محتاج، مش تصحيح تلقائي.
- **`resources/lang/{ar,en}/layout.php` لسه فيها `categories.*` الوهمية (Batch 1.5)** — الهيدر والفوتر والموبايل نافيجيشن اتربطوا بالبيانات الحقيقية (`Category`) في Batch 4.1، بس `cart-drawer.blade.php` لسه مستهلك وحيد ليها (بياناته المصنوعة بالكامل مؤجّلة لباتش السلة، Batch 4.1 اتقال صراحة "سيبه ولا تلمسه"). **المفاتيح تتشال مع باتش السلة (4.4)** لما آخر مستهلك حقيقي يختفي — مش قبل كده. Phase 4.
- **صفحات الفوتر (`Page::inFooter()->active()`) بتتحمّل باستعلامين على كل صفحة في المتجر، مش الرئيسية بس** — `PageObserver` مفيهوش `saved()`/`deleted()` فمفيش tag يتبطّل بيه. القرار في Batch 4.1 كان تركها بلا كاش (6 صفوف بس، استعلام خفيف). يتراجع مع Core Web Vitals — Phase 6.
- **المنتج اللي `is_featured` و`is_new` في نفس الوقت (Batch 4.2) بيتحمّل مرتين في الصفحة الرئيسية** — مرة في استعلام المميزة ومرة في استعلام الجديدة، بكل علاقاته (ترجمة، صور، variants، ألوان). دمج الاستعلامين اتفحص واترفض عمدًا (Batch 4.2) — `limit(8)` على مستوى الـ DB لكل قسم أدق وأسلم مع كتالوج كبير من جلب كل شيء وقصّه في PHP. التكرار مقبول بحجمه الحالي (8 منتجات كحد أقصى لكل قسم).
- 🔴 **commits من `c2b2d8b` لحد `1e69384` الموقع عندها مش شغّال** (صفحات بترجّع 500). خطوة نسخ ملفات 4.3 المعزولة ما اتطبّقتش قبل الـ 12 commit، فـ 13 ملف دخلوا بنسخة 24 ديسمبر — بتشاور على كود (المراجعات ونسخ الصور) لسه متعملهوش commit. HEAD سليم (501 اختبار · الصفحات 200). الأثر على `git bisect` و `git checkout` للمدى ده بس. 🚫 **متتصلحش** — إعادة كتابة تاريخ مرفوع.
- `CacheKeys::imageVariants()` بيستخدم tag `image-variants` و**محدش بيعمله `bump`** — نفس نمط `navigation()`. مقبول للصور المرفوعة لأن أسماؤها UUID، 🔴 **لكن مش للـ placeholders** (`placeholder-hero.png` · `placeholder-wide.png`) اللي أسماؤها ثابتة، ولا لما `config/dersey.php → sizes` تتغيّر. القرار: ربط الـ observer بالـ tag أو إبطال يدوي عند تغيير المقاسات. Phase 8. ⚠️ الـ `bump` لوحده مش حل كامل: المقاسات بتتقرا من `manifest.json` على القرص، و `images:generate-variants` بيتخطّى أي صورة ليها نسخ. أي حل لازم يعيد **توليد** النسخ مش إبطال الكاش بس. ✅ **مؤكّد تجريبيًا (24 ديسمبر):** بعد إضافة مقاسات جديدة، `images:generate-variants` رجّع `queued: 0` وما ولّدش حاجة. لزم سكربت مؤقت يقارن الـ manifest بالمطلوب.
- **`config/dersey.php` اتحذف منه `formats` و `strip_exif`** في 24 ديسمبر لأن مفيش كود كان بيقراهم. 🔴 لو كانوا محجوزين لمرحلة جاية، يترجعوا.
- **5 commits فيهم سطر `Co-Authored-By` وباقي التاريخ مفيهوش** (`1e69384` · `2dea46f` · `4770ca3` · `af9f6f7` · `a0c2622`، من 313). تناقض في صيغة الرسائل بس، بلا أثر على الكود. 🚫 **متتصلحش** — مرفوعين.
- `public/.htaccess` بيدّي `/storage/*.{webp,avif,jpg,png}` كاش 30 يوم على افتراض إن كل الملفات هناك بأسماء UUID. 🔴 **الافتراض مكسور للـ placeholders** (`banners/placeholder-hero.png` · `banners/placeholder-wide.png`) اللي `BannerSeeder` بيحطهم بأسماء ثابتة — استبدالهم على السيرفر بنفس الاسم يسيب الزائر شايف القديم لحد 30 يوم. نفس فجوة بند `image-variants`. القرار: استثناء للـ placeholders في `.htaccess` أو تسميتهم بـ hash. Phase 8.
- 🔴 صورة الـ SEO (`og_image`) بتترفع وبتتحفظ من اللوحة، بس **مفيش صفحة واجهة بتطبع `og:image`** — فالمشاركة على فيسبوك وواتساب مش بتعرض أي صورة. `SeoService::tags()` محتاجة تطبعها. يتعمل مع باتش SEO الواجهة في Phase 4.
- ⚠️ تبويب الـ SEO في المنتجات والمقالات **مبيعرضش** الصورة المحفوظة ومفيش زرار حذف — الأدمن بيرفع ومش شايف النتيجة ولا قادر يشيلها. Phase 8.
- 🔴 **قبل رفع كتالوج المنتجات الحقيقي:** `config/dersey.php → media.sizes` فيها 1920 و2560 لكل الصور، والمنتج عمره ما بيتعرض بالعرض ده. التكلفة **~372KB و2.3 ثانية زيادة لكل صورة** — على 5,000 صورة ده ~1.8GB بلا فايدة. الحل: الـ job ياخد أقصى عرض كمعامل، والبانرات بس تبعت 2560. بيلمس `ImageVariants.php` · `GenerateImageVariantsJob.php` · `HandlesMediaUploads.php` · أمر التوليد. ⚠️ **التكلفة دلوقتي صفر** (مفيش صور منتجات) — المحفّز هو أول رفع كتالوج.
- 🔴 **قبل النشر:** صور الكتالوج والهيرو الحالية **مؤقتة** — صور بائعين وصورة مولّدة بالـ AI، في `public/assets/_PLACEHOLDER_NOT_FOR_PRODUCTION/` (مستبعد من git). لازم تتبدّل بتصوير حقيقي قبل الإطلاق.
- 🔴 هيرو الرئيسية بيقلب الصورة أفقيًا في الإنجليزي (`ltr:-scale-x-100`) وبيقصّها لـ 4:5 على الموبايل، على فرضية إن **الفراغ على جنب واحد والصورة فاتحة**. ⚠️ أي بانر هيرو يترفع من اللوحة بيتطبّق عليه نفس الفرضية: صورة فيها كتابة هتتعكس في الإنجليزي، وصورة غامقة هتضيّع النص (`ink` على غامق). مفيش تحكم من اللوحة. القرار: حقل اتجاه/محاذاة على البانر، أو صورة لكل لغة. Phase 4.

Phase 8 هي اللي المفروض تتعامل مع البنود دي مع بعض، عدا البنود اللي معاها Phase مذكورة صراحة جوه نص البند نفسه (Phase 4/Phase 5/Phase 6 حسب الحالة) — دي بتتحل في الـ phase المذكورة، مش Phase 8.

### قبل النشر

البند ده مش Phase 8 — بيتفعّل لحظة النشر على سيرفر إنتاج حقيقي، مش تحسين مؤجّل:

- ✅ **`timezone` اتصال MySQL** — اتثبّتت على `+02:00` في `config/database.php`. أعمدة `TIMESTAMP` بتتحوّل بتوقيت الاتصال وقت الكتابة **والقراءة**، فالخطر الحقيقي كان تغيّر التوقيت بينهم (زي نقل dump من جهاز بتوقيت القاهرة لسيرفر UTC): طلبات أول اليوم كانت هتتحسب على اليوم اللي قبله. 🚫 **ممنوع تتغيّر القيمة بعد ما يبقى فيه بيانات**، ولا تتحوّل لـ `+03:00` في الصيف (PHP هو المسؤول عن التوقيت الصيفي عبر `APP_TIMEZONE=Africa/Cairo`، ولازم يبقى موجود في `.env` السيرفر لأن الافتراضي UTC). أي سكريبت أو أداة بتقرا الداتابيز من برّه Laravel لازم تعمل `SET time_zone = '+02:00'` الأول.

### أول باتش في Phase 4

البنود دي مش ديون مؤجّلة زي باقي القسم ده — دي شروط دخول Phase 4 نفسها، لازم تتحل كجزء من أول باتش فيها مش بعده:

- ✅ **هيدر الواجهة** — اتحل في Batch 4.1 (`NavigationService` + بيانات `categories` حقيقية).
- ✅ **`Product::seoPath()` و`Category::seoPath()`** — اتحلوا في Batch 4.3 (قسم 14 فوق فيه التفاصيل الكاملة).
- **`banners.link` نص حر بلا ربط منظّم (FK/polymorphic)** — القرار يتحسم **قبل** عرض أول بانر بلينك حقيقي (على الأرجح الصفحة الرئيسية، أول حاجة في Phase 4).

## Performance profile
- Tier: S (decided 2026-12-24)
- Expected users (6 months): 1,000–10,000 visitors/month
- Biggest growing tables: `products` (200–1,000 in the first year) and its `product_variants`
- Freshness needs: admin edits to products and prices show in the store immediately (invalidate on write); stock is never cached
- Images: many (products, banners, posts), served as WebP copies through `ImageVariants`
- Infra budget: free only, no paid services
- Always use the `speed-engineer` skill when touching DB queries/schema, lists, data fetching, images or loading states.
