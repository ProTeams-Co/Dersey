---
name: dersey-ui
description: قواعد تصميم وتنفيذ واجهة متجر Dersey — الهوية البصرية، المقاييس، الحركة بـ GSAP، وقيود المشروع الصارمة. تُستخدم في أي شغل على صفحات الواجهة أو مكوّناتها أو حركتها.
---

# Dersey — واجهة المتجر

متجر أزياء مصري. المستوى المطلوب: **واجهة علامة فاخرة** — هدوء، مساحة، صورة قوية، حركة مقصودة. مش متجر عام بقالب.

🔴 **اقرا الأول، قبل أي سطر كود:**
1. `resources/css/theme.css` — كل الـ tokens
2. `resources/views/components/ui/` — المكوّنات الموجودة
3. `resources/js/core/motion.js` — إعداد GSAP و Lenis
4. `CLAUDE.md § 2` — القيود السارية

🚫 **متخترعش token ولا مكوّن قبل ما تتأكد إنه مش موجود.**

---

## 1. القيود الصارمة — غير قابلة للتفاوض

| القيد | التفصيل |
|---|---|
| **jQuery فقط** | 🚫 Alpine · Vue · React · Livewire — ولا كـ dependency غير مباشر |
| **مفيش مكتبات جديدة** | المتاح: GSAP · Lenis · Swiper · SortableJS. أي حاجة تانية → **اسأل الأول** |
| **Logical properties** | `ps-` `pe-` `ms-` `me-` `start-` `end-` · 🚫 `left`/`right`/`ml-`/`pr-`/`text-left` |
| **مفيش hex** | كل لون من token في `theme.css` · 🚫 ولا `#RRGGBB` واحد |
| **مفيش نص في Blade** | كل حرف من ملف لغة · مفتاح في `ar` **و** `en` مع بعض |
| **الفلوس** | قروش · `MoneyCast` · العرض عبر `money()` · 🚫 `decimal`/`float` |
| **المخزون** | 🚫 أي كاش يلمس `stock_quantity` أو مشتقاته |
| **مدد Tailwind** | `duration-150` · `duration-200` · `duration-350` فقط |
| **`<script>` inline** | `type="module"` إلزامي |
| **الأرقام** | غربية `123` في اللغتين |
| **كل `<img>`** | `width` و `height` إلزاميين — CLS |

---

## 2. الهوية البصرية

**الروح:** أناقة عربية معاصرة. تناظر وشبكات هندسية **مجرّدة** — 🚫 مش زخرفة فولكلورية حرفية.

| العنصر | القاعدة |
|---|---|
| **الخطوط** | عناوين: `Clash Display` + `Alexandria` · نص: `Satoshi` + `IBM Plex Sans Arabic` |
| **الأوزان** | 🔴 **وزنان بحد أقصى في الصفحة** لكل عائلة |
| **توزيع اللون** | ~90% canvas/محايد · ~8% أخضر عميق · ~2% تراكوتا |
| **الأسود والأبيض** | 🚫 **ممنوعان الخالصان** — استخدم أطراف اللوحة |
| **الحالات** | hover = **تغيّر قيمة خفيف**، مش تغيّر لون |

⚠️ **العربي بصريًا أكبر من اللاتيني عند نفس الـ `px`.** العنوان اللي مظبوط بالإنجليزي بيبان تقيل بالعربي — عوّض بتصغير درجة أو بزيادة `line-height`.

---

## 3. المقاييس

### السُلّم الطباعي
🔴 **التباين هو اللي بيبان غالي.** سُلّم ضيق (16/18/20/24) بيبان رخيص.

```
micro    12-13   تسميات · شارات
body     15-16   نص عادي
lead     18-20   مقدمات
h3       24-28
h2       36-48
h1       64-88   عناوين الأقسام
display  96-140  الهيرو — desktop فقط
```

| البند | القاعدة |
|---|---|
| `letter-spacing` للعناوين | `-0.02em` إلى `-0.04em` — 🔴 كل ما كبر الحجم، ضيّق أكتر |
| `line-height` للعناوين | `1.0` – `1.15` |
| `line-height` للنص | `1.6` – `1.75` |
| عرض سطر النص | **60–75 حرف** — 🚫 مش عرض الشاشة |

### المسافات
أساس **8px**. بس **إيقاع الأقسام أكبر بكتير**:

```
داخل المكوّن      8 · 12 · 16 · 24
بين المكوّنات      32 · 48 · 64
padding القسم     96 (موبايل 56) · 128 · 160
```

🔴 **المساحة الفاضية مش هدر — دي اللي بتقول "غالي".** لما تشك، زوّد.

### الزوايا والحدود والظلال

| البند | القاعدة |
|---|---|
| الزوايا | `0` أو `2px` أو `4px` · 🚫 **ممنوع فوق 8px** |
| الحدود | شعرة واحدة بلون محايد من الـ tokens |
| **الظلال** | 🔴 **ممنوعة تقريبًا.** الفصل بالمساحة واللون مش بالظل |
| الصور | 🚫 **بلا إطار وبلا ظل** — تطفو على الـ canvas |

### نسب الصور
🔴 **ثابتة عبر الموقع كله** — أي اختلاف بيبان إهمال.

```
منتج       3:4
تحريري     16:9  أو  21:9
تصنيف      1:1   أو  4:5
```

---

## 4. الحركة — GSAP

🔴 **اقرا `motion.js` الأول واستخدم الـ instances المصدّرة منه.** 🚫 متعملش `gsap.registerPlugin` تاني ومتعملش Lenis instance جديدة.

### المبدأ
الحركة الفاخرة **بطيئة في الخروج وسريعة في البداية**، وبتحصل **مرة واحدة**. الحركة المرتدة أو المتكررة بتبان رخيصة فورًا.

### الـ easing

| الاستخدام | الـ ease |
|---|---|
| دخول العناصر | `power3.out` |
| الهيرو والصور الكبيرة | `expo.out` |
| التفاعلات الصغيرة | `power2.out` |
| الخروج | `power2.in` |

🚫 **ممنوع:** `elastic` · `back` · `bounce` · `linear` · `ease` الافتراضي.

### المدد

```
micro (hover · focus)        0.15 – 0.25s
دخول عنصر                    0.5  – 0.7s
الهيرو / كشف صورة             0.9  – 1.2s
stagger بين عناصر الشبكة      0.06 – 0.08s
```

⚠️ **قاعدة `duration-150/200/350` بتاعة المشروع للـ Tailwind transitions بس** — مدد GSAP بالثواني في JS ومش محكومة بيها.

### أنماط معتمدة

**كشف عند التمرير** — الأساسي، يتعمل مرة واحدة:
```js
gsap.from(el, {
  opacity: 0,
  y: 24,                     // 16–32 بس
  duration: 0.7,
  ease: 'power3.out',
  scrollTrigger: { trigger: el, start: 'top 85%', once: true }
});
```
🔴 `once: true` **إجباري**. 🚫 ممنوع `toggleActions` بيعيد التشغيل.

**شبكة منتجات** — stagger:
```js
gsap.from(cards, {
  opacity: 0, y: 20, duration: 0.6,
  stagger: 0.07, ease: 'power3.out',
  scrollTrigger: { trigger: grid, start: 'top 80%', once: true }
});
```

**كشف صورة** — التوقيع البصري للمتجر:
```js
gsap.fromTo(img,
  { scale: 1.08, clipPath: 'inset(0 0 100% 0)' },
  { scale: 1, clipPath: 'inset(0 0 0% 0)', duration: 1.1, ease: 'expo.out' }
);
```

**parallax** — 🔴 **للهيرو التحريري بس**:
```js
gsap.to(heroImg, {
  yPercent: 12,              // 🚫 أكتر من 15 بيبان رخيص
  ease: 'none',
  scrollTrigger: { trigger: hero, scrub: true }
});
```
🚫 **ممنوع parallax على بطاقات المنتج** نهائيًا.

### `SplitText` والعربي
🔴 **`words` أو `lines` بس — 🚫 `chars` ممنوع.** الحروف العربية متصلة، وتقسيمها بيفصلها عن بعض ويكسر الكلمة. وبعد `document.fonts.ready`، لأن السطور بتتحسب بالخط النهائي. أي استخدام جديد لازم يتشاف في المتصفح على نص عربي طويل.

### Lenis
إعداد هادي: `lerp ≈ 0.08–0.1`. 🚫 مفيش smooth scroll على الموبايل — بيتعارك مع سلوك النظام.

### 🔴 حدود صارمة

| الحد | السبب |
|---|---|
| **`transform` و `opacity` فقط** | 🚫 ممنوع animate لـ `width`/`height`/`top`/`left`/`margin` — layout thrashing |
| **`prefers-reduced-motion`** | 🔴 بيلغي **كل** حركة — العناصر تظهر في مكانها النهائي فورًا |
| **فوق الطية** | 🚫 مفيش كشف عند التمرير للمحتوى الظاهر وقت التحميل |
| **عنصر واحد في المرة** | 🚫 ممنوع 3 حركات مختلفة على نفس العنصر |

⚠️ **استثناء مقصود من قاعدة "`transform` و `opacity` بس":** `revealImage` بتستخدم `clip-path`. بتعمل repaint بس ومبتلمسش الـ layout، فتتستخدم لصورة واحدة في المرة، ومفيش بديل بـ transform يدّي نفس الكشف. 🚫 أي خاصية تانية بره الاتنين — **اسأل الأول**.

---

## 5. أنماط المكوّنات

| المكوّن | القاعدة |
|---|---|
| **بطاقة المنتج** | hover = **تبديل للصورة التانية بـ crossfade** · 🚫 مش zoom ومش رفع بظل |
| **الأزرار** | 🚫 **ممنوع التدرّج اللوني**. أساسي: أخضر عميق مصمت · ثانوي: حد شعرة · نصي: تسطير عند hover |
| **الحقول** | حد سفلي أو حد شعرة · 🚫 مش صندوق رمادي · التركيز بحد لوني مش بظل |
| **الشارات** | 🔴 **نوع واحد بحد أقصى على البطاقة** — "جديد" أو الخصم، مش الاتنين |
| **التحميل** | 🔴 **skeleton بنفس أبعاد النتيجة النهائية** · 🚫 ممنوع spinner |
| **الحالة الفارغة** | `x-ui.empty-state` الموجود — سطر واحد وإجراء واحد |
| **الـ sliders** | Swiper · 🚫 **بلا نقاط** · أسهم خفيفة · 🚫 مفيش autoplay |

---

## 6. 🚫 ممنوعات — دي اللي بتبان رخيصة

| الممنوع | البديل |
|---|---|
| ظلال على كل حاجة | مساحة وحد شعرة |
| زوايا دائرية كبيرة | `0`–`4px` |
| أزرار بتدرّج لوني | لون مصمت |
| أكتر من لون تمييز | تراكوتا بس |
| توسيط كل حاجة | محاذاة للبداية · عدم تناظر مقصود |
| أيقونة + نص + شارة مزدحمين | حاجة واحدة |
| carousel بنقاط في كل قسم | شبكة ثابتة |
| حركة بترتد أو بتتكرر | `power3.out` · `once: true` |
| نص فوق صورة بلا طبقة | طبقة تعتيم بـ token أو نص جنب الصورة |
| 5 أحجام خط في الشاشة | 3 بحد أقصى |

⚠️ **فجوة معروفة:** `x-product-card` دلوقتي بيعمل zoom عند الـ hover — مخالف للقاعدة فوق. التبديل لصورة تانية محتاج prop جديدة وتعديل الكنترولر. **يتعمل في أول باتش UI.**

---

## 7. التحقق قبل التسليم

🔴 نفّذ واطبع المخرجات الفعلية:

```bash
grep -rn '#[0-9a-fA-F]\{3,6\}' resources/views/front/ resources/css/     # = 0
grep -rnE '\b(ml-|mr-|pl-|pr-|text-left|text-right|left-|right-)' resources/views/front/   # = 0
grep -rnP '[\x{0600}-\x{06FF}]' resources/views/front/                  # = 0
grep -rn 'x-data\|x-show\|alpine' resources/                            # = 0
grep -rn 'document.querySelector\|addEventListener' resources/views/    # = 0
```

| # | الفحص | المتوقع |
|---|---|---|
| 1 | كل `<img>` عليها `width` و `height` | 100% |
| 2 | مفاتيح `ar` و `en` متطابقة | 0 ناقص |
| 3 | `prefers-reduced-motion` بيلغي كل حركة | مؤكّد |
| 4 | الصفحة شغّالة والـ Console نضيف | 0 errors |
| 5 | عدد استعلامات الصفحة — بارد ودافئ | رقمين فعليين |

⚠️ **الاختبارات مبتشغّلش JS.** أي حركة أو تفاعل **لازم يتشاف في المتصفح** — ده مسك بقّتين في المشروع قبل كده.

---

## 8. الـ tokens

المصدر: `resources/css/theme.css`، والخطوط في `app.css` و `admin.css`. القيم نفسها هناك بس — 🚫 متنسخهاش هنا ولا في أي ملف تاني.

⚠️ **اسم الـ utility = الـ token من غير الـ namespace**: `--color-surface` ← `bg-surface` · `text-surface` · `border-surface`.

### الألوان — الأساس

| الـ token | إمتى يتستخدم |
|---|---|
| `--color-canvas` | خلفية الصفحة |
| `--color-surface` | خلفية بطاقة أو قسم مرفوع عن الـ canvas |
| `--color-line` | فواصل زخرفية بس — 🚫 مش لحدود الحقول والأزرار |
| `--color-muted` | نص ثانوي |
| `--color-ink` | النص الأساسي والعناوين |
| `--color-border` | حد عام زخرفي (نفس درجة `line`) |
| `--color-border-interactive` | حدود الحقول والأزرار (3:1) — 🔴 الـ utility اسمها **`border-border-interactive`**. ‏`border-interactive` مش بتتولّد |
| `--color-border-strong` | حد أوضح من `interactive` — الـ utility: `border-border-strong` |

### الألوان — الدلالية

كل لون معاه `-foreground` للنص فوقه، ودرجات `50` → `900`.

| الـ token | إمتى يتستخدم | النص فوقه |
|---|---|---|
| `--color-primary` | الإجراء الأساسي · الحالة المختارة · حلقة التركيز | `text-primary-foreground` (أبيض) |
| `--color-accent` | لمسة التمييز الوحيدة (~2%) | `text-accent-foreground` (🔴 **ink** مش أبيض) |
| `--color-success` | نجاح · متوفر | `text-success-foreground` (أبيض) |
| `--color-warning` | تحذير | `text-warning-foreground` (🔴 **ink** مش أبيض) |
| `--color-danger` | خطأ · حذف · شارة الخصم | `text-danger-foreground` (أبيض) |

- **درجات المحايد:** `--color-neutral-50` · `100` · `200` · `300` · `400` · `500` · `600` · `700` · `800` · `900` · `950`. استخدم الاسم الدلالي الأول، والرقم لما مفيش اسم مناسب (زي طبقة تعتيم `bg-neutral-950/50`).
- **درجات الدلالية:** `--color-{primary|accent|success|warning|danger}-{50…900}`. للـ hover والنص الملوّن على خلفية فاتحة (زي `hover:bg-primary-700` · `text-success-700`).
- **شفافية:** `bg-primary/10` شغّالة على الأسماء اللي من غير رقم.

### الخطوط

| الـ token | فين |
|---|---|
| `--font-heading` | Clash Display + Alexandria — بيتطبّق على `h1`–`h6` تلقائيًا (واجهة) |
| `--font-body` | Satoshi + IBM Plex Sans Arabic — بيتطبّق على `body` تلقائيًا (واجهة) |
| `--font-admin` | Alexandria + IBM Plex Sans Arabic — اللوحة بس |

الأوزان المتاحة: 400 · 500 · 600 · 700، ما عدا **Satoshi مفيهوش 600**.

### مقاسات النص

كل مقاس معاه `line-height` و `letter-spacing` جاهزين.

| الـ token | px | الدور حسب §3 |
|---|---|---|
| `--text-xs` | 12 | micro |
| `--text-sm` | 14 | نص مساعد |
| `--text-base` | 16 | body |
| `--text-lg` · `--text-xl` | 18 · 20 | lead |
| `--text-2xl` | 24 | h3 |
| `--text-3xl` | 30 | بين h3 و h2 |
| `--text-4xl` · `--text-5xl` | 36 · 48 | h2 |
| `--text-6xl` | 60 | بين h2 و h1 |
| `--text-7xl` | 72 | h1 |
| `--text-8xl` · `--text-9xl` | 96 · 128 | display |

### المسافات والحاوية

| الـ token | الاستخدام |
|---|---|
| `--spacing` | وحدة كل `p-` `m-` `gap-` — ‏4px في الواجهة، و `0.2rem` في اللوحة (أكثف) |
| `--width-container` | أقصى عرض للـ `container` (‏1280px) |
| `--container-gutter` · `-md` · `-lg` | هامش الـ `container` الجانبي: 16 · 32 · 48px |

استخدم `class="container"` — الهامش بيتظبط لوحده. 🚫 متضيفش `px-` فوقيه.

### الزوايا

| الـ token | القيمة | مسموح حسب §3؟ |
|---|---|---|
| `--radius-sm` | 4px | ✅ |
| `--radius-md` | 8px | ⚠️ الحد الأقصى |
| `--radius-lg` · `-xl` · `-2xl` · `-3xl` | 12 · 16 · 24 · 32px | 🚫 في أي تصميم جديد |
| `--radius-full` | دائرة | للدواير الفعلية بس (swatch · زرار أيقونة) |

⚠️ مكوّنات موجودة (زي `product-card` و `x-ui.card`) لسه بتستخدم `rounded-xl`. متغيّرهاش من غير قرار صريح.

### الظلال

`--shadow-sm` · `--shadow-md` · `--shadow-lg` · `--shadow-xl`. موجودة، بس §3 بيمنعها تقريبًا — للطبقات العايمة فوق المحتوى بس (drawer · mega menu).

### الحركة

| الـ token | الـ utility |
|---|---|
| `--duration-fast` · `--duration-base` · `--duration-slow` | `duration-150` · `duration-200` · `duration-350` — 🔴 `duration-fast` مش موجودة |
| `--ease-smooth` | `ease-smooth` |

### الطبقات (z-index)

من تحت لفوق: `z-dropdown` · `z-sticky` · `z-drawer` · `z-modal` · `z-toast` · `z-tooltip`. 🚫 ممنوع `z-[…]`.

### Dark mode

🔴 **مفيش.** لا tokens ولا `prefers-color-scheme` ولا `dark:`. متضيفش أي حاجة منه من غير قرار صريح.

### Utilities مش tokens

- `icon-directional` — بتقلب الأيقونة في RTL. لأي سهم أو chevron.

---

## 9. المكوّنات المتاحة

### 🔴 الأهم في الواجهة

| المكوّن | `@props` | إمتى |
|---|---|---|
| **`x-product-card`** | `name` · `price` · `originalPrice` · `image` · `imageSrcset` · `imageAlt` · `imageWidth` · `imageHeight` · `discountPercent` · `colors` · `href` · `isNew` · `eager` | أي منتج في شبكة أو قائمة |
| **`x-ui.responsive-image`** | `path` · `disk` (`public`) · `sizes` (`100vw`) + أي attribute لـ `<img>` | أي صورة **مرفوعة** (بانر · تصنيف · مقال) |

**`x-product-card`:**
- `image` و `imageSrcset` بييجوا جاهزين من الكنترولر عبر `ImageVariants::url()` / `srcset()` — 🚫 مش `Storage::url()`.
- `price` كائن `Money`، والمكوّن بيعرضه بـ `money()`.
- `eager` = `true` لأول صف ظاهر من غير تمرير بس.
- شارة واحدة بس: الخصم له الأولوية على "جديد".
- ⚠️ زرار السلة شكل بس، مش مربوط بحاجة لسه.

**`x-ui.responsive-image`:**
- `sizes` لازم توصف العرض الفعلي — سيبها `100vw` لصورة صغيرة بيحمّل نسخة أكبر من اللازم.
- `width` و `height` و `alt` إلزاميين وبيتبعتوا كـ attributes.
- فوق الطية: `fetchpriority="high"` من غير `loading="lazy"`. تحتها: `loading="lazy"`.
- 🚫 مش للأصول الثابتة في `public/assets/` — دي `<img>` عادي بـ `asset()`.

### `components/ui/`

| المكوّن | `@props` | إمتى |
|---|---|---|
| `x-ui.accordion` | `items` | أسئلة وتفاصيل قابلة للطي — ‏`<details>` أصلي بلا JS |
| `x-ui.alert` | `type` (`info` · `success` · `warning` · `danger`) · `closable` | رسالة ثابتة جوه الصفحة. للرسائل العابرة: `Dersey.toast` |
| `x-ui.badge` | `variant` (`neutral` · `success` · `warning` · `danger` · `accent`) · `size` (`sm` · `md` · `lg`) | حالة أو تصنيف قصير |
| `x-ui.breadcrumb` | `items` (`label` · `href`) | مسار الصفحة |
| `x-ui.button` | `variant` (`primary` · `secondary` · `outline` · `ghost` · `danger`) · `size` (`sm` · `md` · `lg`) · `href` · `loading` · `fullWidth` · slots: `iconStart` · `iconEnd` | أي زرار، أو لينك بشكل زرار (`href`) |
| `x-ui.card` | — · slots: `header` · `footer` | تجميع محتوى مرتبط |
| `x-ui.chip` | `removable` | فلتر مطبّق. ⚠️ الحذف بيشيله من الشاشة بس |
| `x-ui.empty-state` | `title` · `description` · slots: `icon` · `action` | قائمة فاضية |
| `x-ui.icon` | `name` | أيقونة من القايمة الثابتة جوه الملف — اسم مش موجود بيطلع فاضي بصمت |
| `x-ui.pagination` | `currentPage` · `totalPages` · `baseUrl` | ترقيم صفحات |
| `x-ui.rating` | `value` · `max` · `readonly` · `name` · `size` | عرض نجوم. ⚠️ `readonly=false` شكل بس، كتابة المراجعات مش متاحة |
| `x-ui.skeleton` | `type` (`text` · `card` · `image`) · `lines` | أثناء تحميل Ajax |
| `x-ui.spinner` | `size` | 🚫 موجود، بس §5 بيمنع الـ spinner في الواجهة — استخدم `skeleton` |
| `x-ui.tabs` | `tabs` · `id` | تبويبات. شكل الـ panels المطلوب مكتوب جوه الملف |
| `x-ui.tooltip` | `text` · `position` (`top` · `bottom`) · `id` | توضيح قصير. 🚫 مش لمعلومة أساسية |

### `components/layout/`

بيتركّبوا مرة واحدة على مستوى الصفحة كلها. 🚫 متستدعيهمش جوه صفحة.

| المكوّن | `@props` | الدور |
|---|---|---|
| `x-layout.header` | — | الهيدر الثابت + شريط البحث |
| `x-layout.mega-menu` | `categories` | قايمة التصنيفات — desktop بس |
| `x-layout.mobile-nav` | — | درج التنقل — موبايل |
| `x-layout.search-overlay` | — | شاشة البحث. ⚠️ مفيش backend لسه |
| `x-layout.cart-drawer` | — | درج السلة. ⚠️ بيانات وهمية لحد باتش السلة |
| `x-layout.footer` | — | الفوتر |

### مكوّنات تانية

- `x-locale-switcher` — مبدّل اللغة، لينكات عادية بلا JS.
- `x-developer-modal` — نافذة بيانات المطوّر.
- `x-form.*` — حقول الفورم: `input` · `textarea` · `select` · `checkbox` · `radio` · `toggle` · `file` · `quantity`.

### 🔴 محمي — متعدّلش من غير قرار صريح

| الحاجة | ليه |
|---|---|
| `App\Support\Admin\AdminTable` + `x-admin.table` | المحرك الوحيد لكل جداول اللوحة (`CLAUDE.md § 17`) |
| `resources/js/admin/table.js` | النص التاني من نفس المحرك |
| `resources/js/core/ajax.js` | النقطة الوحيدة لأي Ajax (`CLAUDE.md § 13`) |
| `resources/js/core/motion.js` | مصدر `gsap` و `ScrollTrigger` و Lenis — استخدم الـ instances المصدّرة منه |
