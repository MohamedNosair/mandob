# خطة كود تطبيق فواتير البيع الميدانية Offline بـ Laravel وVue

‏25 ديسمبر 2026‏ · @Asmaa

## 1. الملخص

تطبيق Mobile Web (PWA) للبائع الميداني اللي بيروح أماكن مفيهاش نت. البائع بيعمل فاتورة بيع، وأول ما يدوس **Create Invoice** التطبيق يلقط اللوكيشن بالـ GPS تلقائيًا ويربطه بالفاتورة. الفاتورة بتتحفظ كاملة على الموبايل في IndexedDB بحالة pending، ولما النت يرجع بتترفع لـ Laravel API وتتحفظ في قاعدة بيانات الويب من غير تكرار.

الخطة دي مبنية على شات ChatGPT اللي بعتيه. آخر الشات (business plan لعقار لانس / real estate) اتشال لأنك قلتي إنه مش الفكرة.

## 1.1 سير العمل زي ما شرحتيه

صاحب الشغل عنده منتجات، وبيطلّع مندوب توزيع يلف على مناطق ويوزعها على العملاء. لكل عميل المندوب بيعمل فاتورة، والفلوس ممكن تتقسط أو تتحصل بعدين. القسم ده هو المرجع، ولو أي قسم تحت بيقول حاجة مختلفة فده اللي بيغلب.

### الأدوار

- **Owner / Admin (صاحب الشغل):** بيدير المنتجات والعملاء والمناديب والمناطق، وبيشوف كل الفواتير والتحصيلات والخريطة.
- **Field Rep (المندوب):** بيعمل الفواتير من الموبايل Offline، وبيشوف فواتيره وعملاءه.

### خطوات الفاتورة على الموبايل

1. المندوب يختار العميل (من الـ cache على الموبايل).
2. يختار المنتجات واحد واحد ويحدد كام قطعة من كل منتج: منتج 1 × كمية، منتج 2 × كمية، منتج 3 × كمية.
3. التطبيق يحسب Total الفاتورة لوحده.
4. يحدد طريقة الدفع: كاش أو تقسيط أو تحصيل بعدين. الفاتورة إجبارية حتى في الكاش، عشان تعرفي اتباع إيه النهارده وإيه اللي كاش وإيه اللي قسط، ومفيش طريقة تنقص بضاعة من العهدة من غير فاتورة.
5. يصوّر **الفاتورة الورقية** اللي كتبها بإيده. إجباري.
6. يصوّر **المكان نفسه**. إجباري.
7. يدوس Create Invoice: التطبيق يلقط اللوكيشن تلقائيًا ويحفظ الفاتورة والصورتين على الموبايل، وتترفع لما النت يرجع.

زرار Create Invoice ما يشتغلش إلا لما الصورتين يكونوا موجودين. اللوكيشن لو فشل الفاتورة برضه تتحفظ بحالة الموقع زي ما اتقرر في الشات.

على الموبايل دي شاشة واحدة بخطوات (stepper): العميل ← المنتجات والكميات ← الدفع ← صورة الفاتورة ← صورة المكان ← مراجعة وحفظ. وكل خطوة بتتحفظ draft عشان لو التطبيق اتقفل.

### إضافات على قاعدة البيانات

- **areas:** id, name. والعميل والمندوب مربوطين بمنطقة (customers.area\_id، وجدول rep\_areas لو المندوب بيغطي أكتر من منطقة).
- **invoices** يتضاف لها: rep\_id (بدل seller\_id)، area\_id، payment\_type (cash / installments / deferred)، paid\_amount، balance\_due، payment\_status (unpaid / partial / paid).
- **invoice\_installments:** id, invoice\_id, sequence, due\_date, amount, status (due / paid / overdue). بيتعمل جدول الأقساط وقت إنشاء الفاتورة على الموبايل وبيتزامن معاها.
- **payments (التحصيلات):** id, uuid (من الجهاز)، invoice\_id، installment\_id nullable، rep\_id، amount، collected\_at، location (اختياري). التحصيل ممكن يتعمل Offline زي الفاتورة وبنفس الـ Idempotency.
- **customer balance:** مجموع balance\_due لفواتير العميل، بيتحسب (أو يتخزن ويتحدّث بـ event عند كل فاتورة أو تحصيل).
- **invoice\_photos** يتضاف لها: type (paper\_invoice / place). وفيه unique على (invoice\_id, type) لو كل نوع صورة واحدة بس.

### إضافات على الـ API

- POST /sync/payments: batch تحصيلات بنفس شكل sync الفواتير.
- GET /customers/{id}/balance و GET /invoices?payment\_status=
- السيرفر يرفض الفاتورة نهائيًا (complete) لو ناقصها صورة من النوعين، ويفضل يعرضها "ناقصة صور" لحد ما الصور توصل. **فاتورة الكاش صورها اختيارية (قرار منك)، ومش بتتعلم "ناقصة صور".**

### لوحة صاحب الشغل (Web)

دي بقت جزء من الشغل مش اقتراح:

- الفواتير حسب المندوب والمنطقة والتاريخ، مع الإجماليات.
- التحصيلات: المستحق النهارده والمتأخر، ومديونية كل عميل.
- **تحصيل من الأدمن (قرار منك):** الأدمن أو صاحب الشغل يقدر يسجّل تحصيل على أي فاتورة، ومش بيتحسب من الكاش المطلوب من المندوب.
- **نقل الفواتير لمندوب تاني (قرار منك):** لما مندوب يسيب الشغل، الأدمن ينقل فواتيره اللي عليها فلوس لمندوب تاني يحصّلها، والبيع يفضل باسم المندوب الأصلي. الأفضل موبايل المندوب القديم يعمل sync قبل النقل، ولو اتأخر تحصيلاته بتتقبل برضه. التفاصيل في ADR 0008.
- خريطة بأماكن الفواتير، ولما تدوسي على نقطة تشوفي الفاتورة وصورتها الورقية وصورة المكان.
- تنبيه للفواتير اللي من غير لوكيشن أو بدقة ضعيفة أو ناقصها صور.
- إدارة المنتجات والعملاء والمناديب والمناطق.

دي تبقى Phase 2 بعد ما الموبايل والمزامنة يشتغلوا، ومبنية بـ Vue على نفس الـ Laravel API بصلاحية Owner.

### قرارات مفتوحة جديدة

1. اتحسم: فيه كاش كمان، وكل بيع حتى الكاش لازم يطلع فاتورة.
2. التقسيط: مين يحدد عدد الأقساط ومواعيدها، المندوب ولا قواعد ثابتة من صاحب الشغل؟ وفيه مقدم؟
3. مين بيحصّل: نفس المندوب في زيارة تانية، ولا حد تاني؟
4. المندوب يقدر يعدّل السعر أو يعمل خصم، ولا السعر ثابت من صاحب الشغل؟
5. اتحسم: فيه عهدة مع كل بائع بتتخصم منها الفواتير (قسم 1.4).

## 1.2 الشغل من غير أي إنترنت خالص

التطبيق لازم يشتغل كامل في منطقة مفيهاش نت خالص، لأيام لو احتاج. النت بيتطلب في وقتين بس: أول تسجيل دخول، والمزامنة. كل حاجة تانية بتحصل على الموبايل.

| الحاجة | إزاي بتشتغل من غير نت |
| --- | --- |
| فتح التطبيق | Service Worker مخزن كل ملفات التطبيق (precache)، فبيفتح من الأيقونة بدون أي طلب للسيرفر |
| تسجيل الدخول | أول مرة Online بس. بعدها token طويل المدة للجهاز وPIN محلي اختياري لفتح التطبيق. انتهاء الـ token ما يقفلش الشغل Offline، بيطلب دخول تاني بس وقت المزامنة |
| المنتجات والأسعار والعملاء والمناطق | بتتحمل لوحدها كل ما يفتح التطبيق وهو على نت (المنتجات والأسعار والعملاء والعهدة)، وكمان بزرار **"جهّز للخروج"** (Prepare for route)، وبيظهر آخر وقت تحديث. التطبيق ينبه لو البيانات قديمة |
| اللوكيشن | GPS بيشتغل من الأقمار الصناعية من غير داتا. أول fix ممكن ياخد أطول (مفيش Assisted GPS)، عشان كده timeout 30 ثانية وتسخين الـ GPS أول ما صفحة الفاتورة تفتح، وحالات timeout وlow\_accuracy متسجلة |
| الكاميرا | شغالة Offline عادي، والضغط على الجهاز |
| ترقيم الفاتورة | رقم محلي لكل جهاز (مثلًا D07-000123) عشان يتكتب على الفاتورة الورق في نفس اللحظة، والـ UUID هو المفتاح الحقيقي. الـ prefix بيتخصص للجهاز وقت أول دخول |
| الأقساط والتحصيل | جدول الأقساط والتحصيلات بتتعمل وتتحفظ على الموبايل، ومديونية العميل بتتحسب محليًا من آخر بيانات اتحملت + اللي اتعمل على الجهاز |
| الخريطة | مفيش خرائط على الموبايل Offline. المندوب مش محتاجها، والخريطة في لوحة صاحب الشغل بس |
| التخزين لأيام | `navigator.storage.persist()` إجباري وقت أول دخول، و`navigator.storage.estimate()` قبل كل فاتورة، وتحذير لما المساحة تقل عن حد (مثلًا 100MB). تقدير: فاتورة بصورتين حوالي 0.5 إلى 0.8MB، يعني 100 فاتورة حوالي 80MB |
| المزامنة | أول ما النت يرجع تبدأ لوحدها: الفواتير ← التحصيلات ← الصور، وبعدها تحديث المنتجات والعملاء. المندوب مش محتاج يعمل حاجة |

اختبار إجباري قبل أي release: الموبايل Airplane mode من أول اليوم لآخره (مع GPS شغال)، 50 فاتورة بصورها، Restart للموبايل في النص، وبعدين النت يرجع وكله يترفع من غير نقص ولا تكرار.

## 1.3 حسابات البائعين ودخولهم

النظام ليه جزئين: لوحة الأدمن (صاحب البروجكت) وتطبيق البائع. مفيش تسجيل حساب من البائع نفسه: **الأدمن هو اللي بيضيف البائع باسمه ورقم تليفونه**، والبائع بيدخل برقم التليفون.

### الأدمن بيعمل إيه

- يضيف بائع: الاسم + رقم التليفون (unique، بيتخزن بصيغة E.164 زي +2010… عشان ما يتكررش بشكلين).
- يعدّل بياناته، ويوقفه (deactivate) من غير ما يمسح فواتيره.
- يحدد مناطقه (والعملاء اللي يظهروا له لو اتقرر ده).
- يشوف أجهزة البائع ويلغي جهاز (revoke) لو الموبايل ضاع، فالـ token بتاعه يبطل وقت المزامنة.

### البائع بيدخل إزاي

**القرار (منك): رقم التليفون + باسورد الأدمن بيحدده ويقوله للبائع.** الأدمن وهو بيضيف البائع بيكتب الاسم والرقم والباسورد (زي أرقام بسيطة)، والبائع يدخل بيهم.

- الباسورد بيتخزن hashed (bcrypt/argon2) ومش بيظهر تاني بعد الحفظ.
- الأدمن يقدر يعمل Reset للباسورد في أي وقت، والبائع يقدر يغيره بنفسه من التطبيق وهو على نت (بالباسورد الحالي). تغيير الباسورد بيلغي tokens الأجهزة التانية ما عدا الجهاز اللي غيّر منه.
- Rate limiting على محاولات الدخول لكل رقم ولكل IP (مثلًا 5 محاولات في الدقيقة ثم قفل مؤقت)، وده اللي بيحمي الباسورد البسيط.
- توصية: أقل طول 6 أرقام، والقرار ليكي.
- OTP على SMS أو WhatsApp ممكن يتضاف بعدين كخيار، مش في MVP.

في الحالتين:

- أول دخول لازم يكون Online، وبعدها مفيش دخول تاني وهو في منطقة مفيهاش نت.
- الدخول بيسجل الجهاز في جدول devices ويديه الـ prefix بتاع أرقام الفواتير (زي D07).
- Rate limiting على محاولات الدخول والـ OTP لكل رقم.
- لو الأدمن وقف البائع وهو Offline، الفواتير اللي عملها قبل وقت الإيقاف بتتقبل عند المزامنة، واللي بعده تترفض أو تتعلم للمراجعة (قرار مفتوح).

### إضافات على الجداول والـ API

- **users**: name, phone (unique, E.164), role (admin / seller), is\_active, password (hashed، الأدمن بيحدده)، created\_by.
- **otp\_codes**: مش محتاجينه في MVP (بس لو OTP اتضاف بعدين).
- **devices** يتضاف لها: invoice\_prefix, revoked\_at.
- Admin: `POST/GET/PATCH /admin/sellers`، `PATCH /admin/sellers/{id}/deactivate`، `DELETE /admin/devices/{id}`.
- Seller: `POST /auth/login` (الرقم + الباسورد + device\_uuid)، `POST /me/password` (البائع يغير باسورده)، وAdmin: `POST /admin/sellers/{id}/reset-password`.

### شاشات البائع على الموبايل

رقم التليفون ← الكود (أو الباسورد) ← تحديد PIN ← إذن الموقع والكاميرا ← "جهّز للخروج" (تحميل المنتجات والعملاء) ← الرئيسية. المرات الجاية: PIN بس ويدخل حتى من غير نت.

### قرارات مفتوحة

1. اتحسم: الاتنين يقدروا يغيروا الباسورد. الأدمن يعمل Reset، والبائع يغيره بنفسه من التطبيق وهو على نت بعد ما يكتب الباسورد الحالي. فاضل بس أقل طول (اقتراحي 6 أرقام).
2. البائع يقدر يدخل من أكتر من موبايل في نفس الوقت؟
3. فواتير بائع اتوقف وهو Offline: تتقبل ولا تتراجع؟

## 1.4 عهدة البائع (البضاعة اللي طالعة معاه)

كل بائع وهو طالع يوزع بياخد عدد معين من كل منتج (إضافة منك). الفواتير بتخصم من العهدة دي على الموبايل حتى من غير نت، والتطبيق ما يسمحش يبيع أكتر من اللي معاه.

### الدورة

1. **الأدمن يسلّم العهدة:** يعمل "تسليم" (stock assignment) للبائع: منتج 1 × كمية، منتج 2 × كمية… لليوم (عهدة واحدة لكل بائع في اليوم).
2. **البائع يستلمها على الموبايل** أول ما يفتح التطبيق وهو على نت، ويأكد الاستلام (اقتراح) عشان يبقى فيه إثبات.
3. **أثناء التوزيع (Offline):** كل فاتورة بتنقص الرصيد المحلي. الـ ProductPicker بيعرض المتاح جنب كل منتج، والكمية ما تعديش الرصيد.
4. **لما النت يرجع:** الفواتير بتترفع والسيرفر يحسب الرصيد من نفس الفواتير، فمفيش رقمين يختلفوا.
5. **آخر اليوم (تسوية):** البائع يرجّع اللي فضل، والأدمن يشوف: المستلم − المباع بالفواتير = المفروض يرجع، ويسجل المرتجع الفعلي وأي عجز، ويقفل العهدة بموافقته.

### الجداول

- **stock\_assignments:** id, seller\_id, business\_date (unique مع seller\_id)، assigned\_by, status (open / reconciling / closed), assigned\_at, closed\_at, notes.
- **stock\_assignment\_items:** assignment\_id, product\_id, quantity\_assigned, quantity\_returned nullable, quantity\_short nullable.
- **stock\_movements** (سجل لا يتعدل — append-only): id, seller\_id, product\_id, assignment\_id, type (assign / sale / return / adjustment), quantity (+ أو −), reference (invoice\_id أو غيره)، occurred\_at. الرصيد = مجموع الحركات، وده بيخلي أي فرق ممكن تتبعيه.
- كل فاتورة بترتبط بـ assignment\_id، والـ Sync بيعمل حركات sale في نفس الـ transaction بتاع الفاتورة.

على الموبايل (IndexedDB): store اسمه `stock` فيه العهدة المفتوحة والرصيد المتاح، وبيتحدث في نفس الـ Dexie transaction اللي بتحفظ الفاتورة، عشان ما يحصلش إن الفاتورة تتحفظ والرصيد لأ.

### الـ API

- Admin: `POST /admin/stock-assignments`، `GET /admin/stock-assignments?seller=`، `POST /admin/stock-assignments/{id}/reconcile`، `POST /admin/stock-assignments/{id}/close`.
- Seller: `GET /me/stock` (العهدة المفتوحة والرصيد)، و`POST /me/stock-assignments/{id}/acknowledge` (لو اتعمل تأكيد الاستلام).
- السيرفر بيتحقق وقت الـ Sync إن الفاتورة ما تعديش الرصيد. لو عدت (مثلًا الأدمن عدّل العهدة والبائع Offline) الفاتورة بتتقبل وتتعلم للمراجعة بدل ما تترفض، لأن البيع حصل فعلًا (قرار مفتوح).

### لوحة الأدمن

شاشة عهدة لكل بائع: المستلم والمباع والمتبقي لكل منتج، وسجل العهد القديمة، وزرار التسوية.

**تقرير اليوم لكل بائع** (على الموبايل حتى Offline، وفي لوحة الأدمن): عدد الفواتير، إجمالي المبيعات، مقسوم كاش / تقسيط / بعدين، والكاش اللي المفروض يكون معاه، والكميات المباعة من كل منتج قدام العهدة. التسوية آخر اليوم بتقارن: المستلم − المباع بالفواتير = المرتجع، والكاش المسلّم = إجمالي فواتير الكاش + التحصيلات. أي فرق بيظهر كعجز.

### قرارات مفتوحة

1. اتحسم: العهدة يومية. كل يوم الأدمن يسلم البائع كمياته، واليوم يتقفل بتسوية.
2. اتحسم: الأدمن يقدر يعدّل عهدة النهارده أو يزوّدها بعد التسليم. كل تعديل بيتسجل بوقته ومين عمله، والبائع بيشوفه مع أول مزامنة (ADR 0009).
3. البائع يأكد استلام العهدة من الموبايل؟
4. فاتورة بتعدي الرصيد على السيرفر: تتقبل وتتعلم للمراجعة (ترشيحي) ولا تترفض؟

## 1.5 جاهز يبقى SaaS بعدين

الخطة: تجربة أولى مع عميل واحد، ولو نجحت تتحول SaaS باشتراكات (إضافة منك). القرار (منك، وهيتبني من Phase 0): **Multi-tenant من أول يوم، والاشتراكات والدفع بعدين.** إضافة tenant لاحقًا لسيستم شغال أغلى بكتير من إضافته دلوقتي.

### اللي يتعمل من أول يوم

- جدول **tenants** (الشركة): id, name, slug, status, settings (JSON: العملة، حد دقة الـ GPS، حدود الصور)، timestamps. العميل التجريبي = أول tenant.
- عمود **tenant\_id** على كل جدول بيانات: users, devices, areas, customers, products, invoices, invoice\_items, invoice\_locations, invoice\_photos, installments, payments, stock\_assignments, stock\_movements.
- **Global scope** في Laravel (trait `BelongsToTenant`) بيفلتر كل query بالـ tenant الحالي وبيحط tenant\_id لوحده وقت الـ create. الـ tenant بيتحدد من الـ token بتاع المستخدم، مش من الـ request body.
- الـ unique constraints كلها جوه الـ tenant: (tenant\_id, phone) للمستخدمين، (tenant\_id, sku) للمنتجات، (tenant\_id, invoice\_number). الـ UUIDs بتاعة الفواتير والصور فضلت global unique.
- ترقيم الفواتير وprefix الأجهزة لكل tenant لوحده.
- مسار الصور: `tenants/{tenant_id}/invoices/{invoice_uuid}/{photo_uuid}.webp`.
- الأدوار جوه الـ tenant: admin وseller. ودور **super\_admin** محجوز (بره أي tenant) لإدارة الشركات بعدين، من غير شاشات دلوقتي.
- تسجيل دخول البائع بالرقم: لو نفس الرقم موجود في أكتر من شركة، شاشة الدخول محتاجة كود الشركة أو subdomain. في التجربة شركة واحدة فمش هتظهر، بس الـ API يقبل tenant code من دلوقتي.
- اختبارات Pest إجبارية للعزل: مستخدم tenant A ما يشوفش ولا يعدّل أي حاجة من tenant B، ولا حتى بـ UUID معروف. وArch test إن كل Model بيانات بيستخدم BelongsToTenant.

### اللي يتأجل لبعد التجربة

- Plans وSubscriptions والدفع (Laravel Cashier مع Stripe، أو Paymob لو العملاء في مصر).
- حدود الخطة (عدد البائعين، مساحة الصور) وفترة تجريبية.
- Onboarding لشركة جديدة (تسجيل ذاتي + أول أدمن)، ولوحة super\_admin.
- Subdomain أو custom domain لكل شركة لو احتجتي.

دي تبقى **Phase 4: SaaS** بعد الموبايل والمزامنة ولوحة الأدمن.

اتعمل منها (2026-12-26، ADR 0011): دخول super\_admin، إضافة شركة وأدمن، تجديد الاشتراك بتاريخ ومبلغ يدوي، وإيقاف الشركة. وبعدها (ADR 0014): super\_admin يدخل لوحة أي عميل ويتحكم فيها، والعميل يشوف اشتراكه ومدفوعاته. الباقي مؤجل.

### قرار مفتوح

- قاعدة بيانات واحدة بـ tenant\_id (ترشيحي، أبسط وأرخص) ولا قاعدة لكل شركة (عزل أقوى وتشغيل أتقل)؟

## 2. اللي اتقرر في الشات (Requirements)

- نوع التطبيق: **Mobile Web / PWA** بـ Vue، مش Android Native. البيانات بتتبعت لقاعدة بيانات الويب عن طريق Laravel.
- اللوكيشن بيتلقط **وقت إنشاء الفاتورة بس**، مش تتبع طول اليوم ولا عند كل زيارة.
- البائع **مش بيدخل الإحداثيات** ولا بيتعامل معاها؛ الضغط على Create Invoice هو اللي يلقطها.
- البيانات اللي بتتلقط: latitude, longitude, accuracy, captured\_at (وقت الالتقاط الفعلي على الجهاز، مش وقت الوصول للسيرفر).
- لو الـ GPS فشل: **ما نمنعش إنشاء الفاتورة**، نسجل حالة الموقع unavailable، وما نخزنش إحداثيات قديمة على إنها الحالية.
- حد أقصى مقبول للـ accuracy (مثال في الشات: 50 متر).
- مدة الأوفلاين: الشات قال ساعات / يوم بيوم، لكن في المكالمة قلتي إن فيه مناطق مفيهاش نت خالص، فالخطة متصممة لصفر إنترنت لفترات طويلة (شوفي قسم 1.2).
- التخزين المحلي في **IndexedDB** مش LocalStorage، والفاتورة تتخزن كاملة: المنتجات والكميات والأسعار والخصومات والموقع.
- المنتجات والعملاء لازم يكونوا متخزنين على الجهاز (Cache) قبل ما النت يفصل.
- كل فاتورة ليها **UUID بيتولد على الجهاز**، والسيرفر بيعامله كمفتاح فريد عشان إعادة الإرسال ما تكررش الفاتورة.
- ما نمسحش الفاتورة المحلية إلا بعد تأكيد إن السيرفر حفظها.
- المزامنة بتحصل عند فتح التطبيق وعند رجوع النت أثناء تشغيله. Background Sync تحسين إضافي، مش شرط لسلامة البيانات.
- التطبيق لازم يشتغل على **HTTPS**، وأول استخدام بيطلب إذن الموقع.
- Service Worker يخزن ملفات التطبيق عشان يفتح Offline.
- الـ Stack في الشات: Vue 3 + PWA، IndexedDB، Service Worker، Geolocation API، Laravel 12 API، MySQL، Custom Sync Engine. (هنستخدم أحدث إصدار stable من Laravel وVue وقت البدء.)
- لازم اختبار حقيقي على موبايلات Android بتاعة البائعين (GPS بدون نت، أماكن مقفولة، البطارية).

## 3. المستخدمين والأدوار

| الدور | الصلاحيات |
| --- | --- |
| Owner / Admin (صاحب الشغل) | يدير المنتجات والعملاء والمناديب والمناطق، يشوف كل الفواتير والتحصيلات والخريطة |
| Field Rep (المندوب) | يسجل دخول، يشوف المنتجات والعملاء، يعمل فواتير وتحصيلات Offline بالصور واللوكيشن، يشوف فواتيره وحالة مزامنتها |

## 4. الـ Architecture

### Backend: Laravel Modular Monolith

كل Module فيه طبقات Domain / Application / Infrastructure / Http، والـ Modules بتتكلم مع بعض عن طريق Contracts (interfaces) في Application layer مش عن طريق Eloquent models مباشرة.

| Module | المسؤولية |
| --- | --- |
| Identity | Auth بـ Sanctum، المستخدمين، الأدوار، الأجهزة (devices) |
| Catalog | المنتجات والأسعار + endpoint للـ delta sync (updated\_since) |
| Customers | العملاء + delta sync |
| Invoicing | Invoice aggregate، البنود، حساب الإجماليات، الترقيم |
| Geo | Value Object للموقع (InvoiceLocation)، validation للإحداثيات والـ accuracy، حالات الموقع |
| Sync | استقبال batches من الأجهزة، Idempotency بالـ UUID، نتيجة لكل فاتورة، Sync logs |

نقط تصميم أساسية:

- **Idempotency**: unique index على invoices.uuid. الـ use case `IngestInvoiceBatch` بيعمل لكل فاتورة transaction لوحدها، ولو الـ UUID موجود يرجع duplicate بالـ server id بدل ما يدخل تاني. نمسك `UniqueConstraintViolationException` للحالة اللي طلبين بنفس الـ UUID يوصلوا في نفس اللحظة.
- **Domain Events**: `InvoiceSynced` بعد الحفظ (للتقارير أو الإشعارات بعدين) بدل ما المنطق يتحط في الـ controller.
- **Actions / Use cases** صغيرة ومحقونة بالـ interfaces (Repository + Clock + IdGenerator) عشان تتختبر من غير DB.

### Frontend: Vue 3 PWA بـ Offline-First

- Vue 3 + Vite + TypeScript + Pinia + Vue Router.
- `vite-plugin-pwa` (Workbox) للـ Service Worker والـ manifest: precache لملفات التطبيق، ومفيش cache لطلبات الـ API الخاصة بالفواتير (هي بتمشي من الـ Sync Engine).
- `Dexie` فوق IndexedDB كـ Local DB.
- طبقات واضحة: Repositories (محلي) ← Services (Geolocation, Sync) ← Stores (Pinia) ← Pages/Components.

```
Create Invoice ← GeolocationService (auto) ← LocalInvoiceRepository (IndexedDB, pending)
        ← SyncEngine (on app start / online / manual) ← POST /api/v1/sync/invoices ← MySQL
```

## 5. قاعدة البيانات

### Server (MySQL)

**users**: id, name, phone/email, password, role (seller/admin), is\_active, timestamps.

**devices**: id, user\_id (FK), device\_uuid (unique), app\_version, last\_sync\_at, timestamps.

**products**: id, sku (unique), name, unit\_price decimal(12,2), is\_active, timestamps. index على updated\_at للـ delta sync.

**customers**: id, name, phone, address, is\_active, timestamps. index على updated\_at.

**invoices**:

- id (bigint PK)
- uuid (char 36 أو binary 16، **unique**) — بيتولد على الجهاز
- invoice\_number (unique، nullable لحد ما يتحدد — راجعي قرار الترقيم تحت)
- device\_number (الرقم اللي اتعرض على الجهاز Offline)
- seller\_id (FK users), customer\_id (FK customers), device\_id (FK devices)
- subtotal, discount\_total, total — decimal(12,2)
- issued\_at (وقت الإنشاء على الجهاز)
- received\_at (وقت وصولها للسيرفر)
- timestamps
- indexes: (seller\_id, issued\_at), (customer\_id)

**invoice\_items**: id, invoice\_id (FK cascade), product\_id (FK)، product\_name\_snapshot، quantity decimal(12,3)، unit\_price، discount، line\_total.

**invoice\_locations** (1:1 مع invoices):

- invoice\_id (PK + FK)
- status enum: captured / unavailable / permission\_denied / timeout / low\_accuracy
- latitude decimal(10,7) nullable
- longitude decimal(10,7) nullable
- accuracy\_m decimal(8,2) nullable
- captured\_at (وقت الالتقاط على الجهاز) nullable
- error\_code nullable

الشات قال ممكن الموقع يتحط في الفاتورة نفسها لو كل فاتورة ليها موقع واحد؛ أنا رشحت جدول منفصل 1:1 عشان الـ invoices تفضل نظيفة ويبقى سهل نضيف spatial index بعدين. القرار ليكي (في القرارات المفتوحة).

**sync\_batches**: id, device\_id, received\_count, created\_count, duplicate\_count, rejected\_count, created\_at — للمتابعة والـ debugging.

### Client (IndexedDB عن طريق Dexie)

| Store | Key | محتواه |
| --- | --- | --- |
| invoices | uuid | الفاتورة كاملة بالبنود والموقع + sync\_status (pending / syncing / synced / failed) + attempts + last\_error + server\_id |
| products | id | نسخة من الكتالوج + updated\_at |
| customers | id | نسخة من العملاء + updated\_at |
| meta | key | آخر cursor للكتالوج والعملاء، device\_uuid، بيانات المستخدم |

## 6. الـ API Endpoints (v1)

كلها تحت `/api/v1` وبتتطلب Sanctum token ما عدا login.

| Method | Endpoint | الوظيفة |
| --- | --- | --- |
| POST | /auth/login | تسجيل دخول البائع + تسجيل الجهاز (device\_uuid) وإرجاع token |
| POST | /auth/logout | إلغاء الـ token |
| GET | /me | بيانات المستخدم |
| GET | /catalog/products?updated\_since= | delta sync للمنتجات (paginated cursor) |
| GET | /customers?updated\_since= | delta sync للعملاء |
| POST | /sync/invoices | استقبال batch فواتير (مثلًا لحد 50) |
| GET | /invoices | فواتير البائع (paginated) |
| GET | /invoices/{uuid} | تفاصيل فاتورة |

شكل رد الـ sync (نتيجة لكل فاتورة، والرد 200 حتى لو فيه فواتير اترفضت):

```json
{
  "results": [
    { "uuid": "…", "status": "created", "server_id": 1021, "invoice_number": "INV-2026-001021" },
    { "uuid": "…", "status": "duplicate", "server_id": 1007 },
    { "uuid": "…", "status": "rejected", "errors": { "items.0.product_id": ["…"] } }
  ]
}
```

الـ client بيعلّم created و duplicate كـ synced، وrejected كـ failed مع الخطأ عشان يتعرض للبائع.

Validation على السيرفر عن طريق FormRequest: latitude بين -90 و90، longitude بين -180 و180، accuracy\_m موجبة، captured\_at مش في المستقبل (مع سماحية لفرق ساعة الجهاز)، الموقع nullable لما status مش captured.

Rate limiting على `/sync/invoices` لكل جهاز.

## 7. صفحات وComponents الـ Vue

### Pages

- **LoginPage**: أول مرة لازم تكون Online. بعدها التطبيق يفتح Offline بالـ token المحفوظ.
- **HomePage**: حالة الاتصال، عدد الفواتير pending، زرار فاتورة جديدة، زرار مزامنة يدوي.
- **NewInvoicePage**: اختيار عميل + منتجات من الـ cache، الكميات والخصومات، زرار Create Invoice.
- **InvoiceListPage**: الفواتير مع Badge لحالة المزامنة.
- **InvoiceDetailPage**: تفاصيل الفاتورة وحالة المزامنة.
- **SyncQueuePage**: الفواتير المعلقة والفاشلة وسبب الفشل وإعادة المحاولة.

### Components

OnlineIndicator, SyncStatusBadge, CustomerPicker, ProductPicker, InvoiceLinesEditor, InvoiceTotals, LocationPermissionPrompt (أول استخدام).

### Composables / Services

- **useGeolocation / GeolocationService**: `getCurrentPosition` بـ enableHighAccuracy: true و timeout: 30000 و maximumAge: 0 (زي الشات). بيرجع Result فيه status بدل ما يرمي exception: captured / permission\_denied / timeout / unavailable / low\_accuracy (لو accuracy أكبر من الحد).
- **CreateInvoiceUseCase** (frontend): يولد UUID (`crypto.randomUUID`) ← يلقط الموقع ← يحسب الإجماليات ← يحفظ في IndexedDB بحالة pending. الفاتورة بتتحفظ حتى لو الموقع فشل.
- **SyncEngine**:
  - Triggers: فتح التطبيق، event `online`، `visibilitychange` لما التطبيق يرجع للواجهة، زرار يدوي، و interval خفيف وهو Online.
  - Lock عشان ما يشتغلش مرتين في نفس الوقت (Web Locks API، أو flag في الـ store كـ fallback).
  - يبعت batches بالترتيب، ويحدّث كل فاتورة حسب نتيجتها.
  - Exponential backoff للأخطاء الشبكية و 5xx؛ الأخطاء 422 تتعلم failed من غير إعادة تلقائية.
  - ما يمسحش أي فاتورة محليًا إلا بعد created أو duplicate.
- **CatalogSync**: يحدّث المنتجات والعملاء بالـ updated\_since كل ما يكون Online.
- **useOnlineStatus**: `navigator.onLine` + events، مع ملاحظة إن online مش معناها إن السيرفر reachable، فالـ SyncEngine هو الحكم الأخير.

## 7.1 الصور المرفقة بالفاتورة

البائع بيرفع صور مع الفاتورة (إضافة منك في المكالمة)، والصور لازم تشتغل Offline زي الفاتورة بالظبط: تتصور وتتحفظ على الموبايل، وتترفع لما النت يرجع من غير ما تضيع ولا تتكرر.

### الالتقاط على الموبايل

- `<input type="file" accept="image/*" capture="environment">` بيفتح الكاميرا مباشرة على Android ويشتغل Offline، ومعاه اختيار من المعرض.
- **Compression على الجهاز قبل التخزين**: resize لأقصى ضلع 1600px وتحويل لـ WebP أو JPEG بجودة حوالي 0.75 عن طريق `createImageBitmap` + `OffscreenCanvas` جوه Web Worker عشان الواجهة ما تهنجش. صورة 4MB بتنزل لحوالي 200 إلى 400KB، وده بيوفر مساحة الموبايل وباقة البائع.
- إزالة بيانات EXIF (فيها لوكيشن ووقت) من الصورة نفسها، لأن اللوكيشن الرسمي هو بتاع الفاتورة.
- Thumbnail صغير بيتعمل مع الصورة عشان قايمة الفواتير تبقى خفيفة.
- حدود: عدد صور أقصى لكل فاتورة وحجم أقصى للصورة بعد الضغط (قرار مفتوح تحت).

### التخزين على الجهاز (IndexedDB)

Store جديد `invoice_photos` في Dexie:

| Field | الاستخدام |
| --- | --- |
| uuid (PK) | بيتولد على الجهاز، وهو مفتاح الـ Idempotency للصورة |
| invoice\_uuid (index) | الفاتورة اللي الصورة تبعها |
| blob | الصورة بعد الضغط (Blob مباشرة، مش base64) |
| thumb\_blob | الـ thumbnail |
| mime, size\_bytes, width, height | بيانات الملف |
| sha256 | checksum للتأكد إن الملف وصل سليم |
| captured\_at | وقت التصوير على الجهاز |
| sync\_status | pending / uploading / uploaded / failed |
| attempts, last\_error | للـ retry |

`navigator.storage.estimate()` قبل الحفظ عشان لو المساحة قربت تخلص البائع ياخد تنبيه بدل ما الحفظ يفشل. والـ `navigator.storage.persist()` هنا بقى مهم جدًا مش مجرد اقتراح، لأن الصور بتاخد مساحة والمتصفح ممكن يمسح بياناته.

### ترتيب المزامنة

1. **الفاتورة الأول** عن طريق `/sync/invoices` (JSON خفيف، بتتقبل بسرعة حتى لو النت ضعيف).
2. **بعدها صورها**، كل صورة لوحدها في Upload Queue منفصلة. الفاتورة ما تستناش الصور، والصورة ما تترفعش قبل ما فاتورتها تتأكد على السيرفر.
3. الـ Upload Queue بتشتغل صورة صورة (أو اتنين بالتوازي بحد أقصى) مع exponential backoff، وبتكمل من مكانها بعد قفل التطبيق أو Restart لأن كل حالة متخزنة في IndexedDB.
4. الصورة ما تتمسحش من الجهاز إلا بعد ما السيرفر يأكد إنها اتحفظت والـ checksum مطابق.

### الرفع على السيرفر: Presigned URLs

الترشيح: الموبايل يرفع الصورة **مباشرة على S3-compatible storage** (AWS S3 أو Cloudflare R2 أو MinIO) بـ presigned URL، بدل ما الملفات تعدي على PHP. ده بيخفف الضغط على السيرفر وما بيحجزش PHP workers في رفع بطيء.

| Method | Endpoint | الوظيفة |
| --- | --- | --- |
| POST | /invoices/{uuid}/photos/{photo\_uuid}/upload-url | السيرفر يتأكد إن الفاتورة بتاعة البائع، يسجل الصورة pending لو مش موجودة، ويرجع presigned PUT URL صالح دقايق قليلة + الـ object key |
| PUT | (presigned URL على الـ storage) | الموبايل يرفع الـ blob مباشرة |
| POST | /invoices/{uuid}/photos/{photo\_uuid}/complete | السيرفر يتأكد إن الملف موجود في الـ storage وإن الحجم والـ checksum مطابقين، ويعلم الصورة uploaded |
| GET | /invoices/{uuid}/photos | قايمة الصور بـ signed URLs مؤقتة للعرض |

- **Idempotency**: photo\_uuid unique. لو الموبايل طلب upload-url تاني لنفس الصورة بيرجع نفس الـ object key، ولو الصورة already uploaded بيرجع `uploaded` والموبايل يعلمها مرفوعة من غير ما يرفع تاني.
- **Object key ثابت**: `invoices/{invoice_uuid}/{photo_uuid}.webp` عشان إعادة الرفع تكتب فوق نفس الملف ومتعملش نسخة.
- **Chunked / resumable**: بعد الضغط الصورة صغيرة، فـ PUT واحد كفاية في MVP. لو اتقرر صور أكبر أو فيديو بعدين، نستخدم S3 Multipart Upload أو بروتوكول tus.
- **Fallback**: لو الـ storage مش S3-compatible، endpoint `POST /photos` بـ multipart على Laravel مع نفس الـ photo\_uuid والـ checksum.
- **الأمان**: الـ bucket private، مفيش public URLs، العرض بـ temporary signed URLs، والـ presigned URL مقفول على الـ content-type والحجم الأقصى. Laravel validation على mime (image/webp, image/jpeg) والحجم.
- **Orphans**: Scheduled job بيمسح صور فضلت pending على السيرفر أكتر من مدة معينة من غير complete.
- (اختياري) Job بعد complete لعمل thumbnail على السيرفر لو لوحة الأدمن محتاجاه.

### الجدول على السيرفر: invoice\_photos

id, uuid (unique), invoice\_id (FK cascade), storage\_disk, object\_key (unique), mime, size\_bytes, width, height, sha256, status (pending / uploaded), captured\_at, uploaded\_at, timestamps. Index على (invoice\_id).

### حالة المزامنة في الواجهة

- كل فاتورة ليها حالتين منفصلتين: **الفاتورة** (pending / synced / failed) و**الصور** (مثلًا 2 من 3 اترفعوا).
- Badge الفاتورة الإجمالي: synced بالكامل بس لما الفاتورة وكل صورها يترفعوا.
- في InvoiceDetailPage كل صورة عليها حالتها وزرار إعادة محاولة لو failed.
- في SyncQueuePage قسم للصور المعلقة وحجمها الإجمالي.
- Component جديد: `PhotoCapture` (تصوير + معاينة + حذف قبل الحفظ) و `PhotoSyncBadge`.

### Modules والاختبارات

- Module جديد في Laravel اسمه **Media** (أو جزء من Invoicing): `RequestPhotoUploadUrl`, `CompletePhotoUpload` use cases ورا interface اسمه `ObjectStorage`، والـ implementation بـ Laravel Filesystem (S3 driver) عشان الاختبار يبقى بـ `Storage::fake`.
- Pest: نفس photo\_uuid مرتين ← صورة واحدة ونفس الـ key. complete من غير ما الملف موجود ← رفض. checksum أو حجم مش مطابق ← رفض. صورة لفاتورة بائع تاني ← 403. صورة لفاتورة لسه ما اتزامنتش ← 409.
- Vitest: الضغط بيطلع حجم أقل من الحد. الـ Upload Queue ما بتبدأش صور فاتورة لسه pending. النت يفصل في نص الرفع ← الصورة ترجع pending وتتكمل من غير تكرار.
- ميداني: رفع صور على نت ضعيف (3G)، ومساحة موبايل قليلة.

### مكانها في خطة التنفيذ

بعد Phase 1 خطوة 4 (Sync الفواتير) مباشرة: **خطوة 5: الصور** (Capture + compression + IndexedDB + Upload Queue + presigned upload + الحالة في الواجهة).

### قرارات مفتوحة للصور

1. أقصى عدد صور لكل فاتورة، وهل فيه صورة إجبارية (مثلًا صورة الفاتورة الورقية أو البضاعة)؟
2. أقصى أبعاد وجودة بعد الضغط (الترشيح 1600px و0.75).
3. الـ Storage: S3 ولا R2 ولا MinIO على سيرفرك؟
4. هل الصور ممكن تتمسح أو تتغير بعد ما الفاتورة تتزامن، ولا تبقى ثابتة كإثبات؟
5. هل نسجل لوكيشن لكل صورة لوحدها، ولا لوكيشن الفاتورة كفاية؟

## 7.2 Mobile-first: التطبيق موبايل في الأساس

التطبيق بيتصمم للموبايل الأول (إضافة منك في المكالمة)، والديسكتوب مش هدف في MVP. المستخدم بائع ماشي في الشارع، بإيد واحدة، على موبايل Android متوسط أو ضعيف، والنت ضعيف أو مقطوع.

### الواجهة

- Layout مبني على 360px عرض كأساس، ويتختبر على 320px. Tailwind CSS بـ mobile-first breakpoints.
- **Bottom navigation** بـ 3 أو 4 تابات: الرئيسية، فاتورة جديدة، الفواتير، المزامنة. مفيش sidebar.
- زرار Create Invoice كبير وثابت تحت الشاشة في منطقة الإبهام (sticky bottom action bar).
- Touch targets على الأقل 48×48px، ومسافات كفاية بين الأزرار عشان اللمس الغلط.
- الكتابة أقل ما يمكن: اختيار العميل والمنتج بـ search + قائمة، والكمية بأزرار + و − ، و `inputmode="decimal"` للأرقام عشان الكيبورد الرقمي يفتح.
- RTL كامل للعربي، وخط واضح 16px على الأقل (أقل من كده Safari وبعض المتصفحات بتعمل zoom في الـ inputs).
- تباين عالي عشان الشمس برة، ومفيش اعتماد على hover.
- مؤشر Online/Offline دايم فوق، وعدد الفواتير والصور المعلقة ظاهر من غير ما يدخل صفحة.
- كل فعل مهم بيدي feedback فوري: "الفاتورة اتحفظت على الموبايل" حتى من غير نت، و `navigator.vibrate` خفيف لو متاح.
- منع ضياع الشغل: الفاتورة اللي بتتكتب بتتحفظ draft في IndexedDB مع كل تغيير، فلو المكالمة قطعت أو التطبيق اتقفل يرجع يلاقيها.

### PWA على الموبايل

- Web App Manifest: `display: standalone`، `orientation: portrait`، أيقونات maskable 192 و512، `theme_color`، و `start_url` بيفتح على الرئيسية.
- شاشة "ثبّت التطبيق" بعد أول دخول باستخدام event `beforeinstallprompt` على Android.
- `viewport-fit=cover` و safe-area insets للموبايلات اللي فيها notch.
- تحديث نسخة التطبيق: Service Worker بـ prompt "فيه نسخة جديدة" بدل التحديث المفاجئ وهو بيكتب فاتورة، والتحديث ما يحصلش إلا والـ queue فاضية أو بعد ما يحفظ.

### الصلاحيات (GPS والكاميرا)

- شاشة onboarding بعد أول login بتشرح ليه التطبيق محتاج الموقع والكاميرا، وبعدين تطلب الإذن، بدل ما الطلب يظهر فجأة وقت أول فاتورة.
- لو الإذن مرفوض: رسالة بخطوات تفعيله من إعدادات المتصفح، والفاتورة برضه تتحفظ بحالة permission\_denied زي ما اتقرر.
- "تسخين" الـ GPS: نبدأ `watchPosition` خفيف أول ما صفحة الفاتورة الجديدة تفتح ونوقفه بعد الحفظ، عشان أول fix ياخد وقت أقل بدل ما يبدأ من الصفر لحظة الضغط على الزرار. (اقتراح، يتقاس أثره على البطارية.)

### الأداء على الأجهزة الضعيفة والنت الضعيف

- Bundle صغير: lazy-loaded routes، ومفيش UI library تقيلة. هدف: الصفحة الأولى أقل من 200KB gzip.
- القوايم الطويلة (منتجات، عملاء، فواتير) بـ virtual scrolling والبحث على IndexedDB indexes مش على array في الميموري.
- الضغط وحساب الـ checksum للصور في Web Worker.
- الـ API responses صغيرة، و gzip/brotli على السيرفر، و delta sync للكتالوج بدل تحميله كله كل مرة.
- الاختبار على Chrome DevTools بـ CPU throttling 4x و network "Slow 3G"، وعلى موبايل Android حقيقي رخيص.
- Lighthouse PWA + Performance على الموبايل كجزء من الـ Definition of Done.

## 8. Auth والصلاحيات

- Laravel Sanctum API tokens، token لكل جهاز مربوط بـ devices.
- البائع لازم يسجل دخول مرة Online، وبعدها التطبيق يشتغل Offline بالـ token المحفوظ. مدة صلاحية الـ token قرار مفتوح.
- Policies: البائع يشوف ويرفع فواتيره بس؛ seller\_id بيتاخد من الـ token مش من الـ payload.
- الـ Admin يشوف كل حاجة (لو اتعمل دور الـ Admin).

## 9. الاختبارات

### Backend: Pest

- Feature: إرسال نفس الـ batch مرتين ← الفواتير ما تتكررش والرد duplicate.
- Feature: batch فيه فواتير سليمة وواحدة غلط ← السليمة تتحفظ والغلط يرجع rejected.
- Feature: فاتورة بموقع unavailable تتقبل من غير إحداثيات.
- Feature: validation للإحداثيات والـ accuracy و captured\_at.
- Feature: بائع ما يقدرش يشوف فاتورة بائع تاني.
- Concurrency: طلبين بنفس الـ UUID في نفس الوقت ← فاتورة واحدة.
- Unit: حساب إجماليات الفاتورة في الـ Domain.
- Arch tests (Pest arch): Domain ما يعتمدش على Illuminate، والـ Modules ما تستخدمش Models بعض.
- Performance: endpoint الـ sync مع batch كامل في وقت مقبول، ومفيش N+1.

### Frontend: Vitest

- SyncEngine مع `fake-indexeddb` و fetch mock: النت يفصل في نص الـ batch ← الفواتير تفضل pending وإعادة المحاولة ما تكررش.
- SyncEngine: الـ lock يمنع تشغيلين مع بعض.
- GeolocationService: كل error code يتحول للـ status الصح، والـ low\_accuracy لما الدقة أكبر من الحد.
- CreateInvoiceUseCase: الفاتورة تتحفظ حتى لو الموقع فشل.

### اختبار ميداني (من الشات)

موبايلات Android حقيقية: Airplane mode والـ GPS شغال، أماكن مقفولة، قفل التطبيق وRestart للموبايل والفواتير لسه pending، واستهلاك البطارية.

## 10. ترتيب التنفيذ (تبدئي النهارده)

### Phase 0: الأساس

1. مشروع Laravel جديد بهيكل Modules (Identity, Catalog, Customers, Invoicing, Geo, Sync) + Sanctum + Pest + Pest arch.
2. مشروع Vue 3 + Vite + TypeScript + Pinia + Router + vite-plugin-pwa + Dexie + Vitest.
3. HTTPS محلي (لأن Geolocation والـ Service Worker محتاجينه) والتجربة على الموبايل.

### Phase 1: MVP (نفس المراحل الأربعة اللي في الشات)

1. **PWA + Service Worker**: التطبيق يتثبت ويفتح Offline.
2. **IndexedDB**: Catalog/Customers sync + إنشاء فاتورة كاملة Offline بحالة pending.
3. **GPS تلقائي**: GeolocationService مربوط بـ Create Invoice، بكل حالات الفشل.
4. **Sync**: endpoint الـ batch على Laravel بالـ Idempotency + SyncEngine على Vue + اختبار قطع النت.

نصيحتي إنك تبدئي بالـ API contract بتاع `/sync/invoices` والـ migrations، لأن الفرونت كله بيتبني عليه.

### Phase 2: التقوية

Backoff، شاشة الفواتير الفاشلة، رسائل واضحة للبائع، الاختبار الميداني على موبايلات البائعين، وضبط حد الـ accuracy.

### Phase 3: اقتراحات بعد الـ MVP

لوحة الأدمن والخريطة والتقارير (تحت في الاقتراحات).

## 11. قرارات مفتوحة محتاجاكي

1. **مكان الموقع**: جدول منفصل invoice\_locations (ترشيحي) ولا أعمدة في invoices؟
2. **حد الـ accuracy**: 50 متر زي مثال الشات؟ ولو الدقة أسوأ: نحفظ بحالة low\_accuracy (ترشيحي) ولا نعيد المحاولة الأول؟
3. **ترقيم الفاتورة**: العميل محتاج رقم وهو Offline؟ لو آه، رقم على الجهاز بـ prefix للجهاز (مثلًا D07-000123) والسيرفر يدي رقم رسمي بعد المزامنة.
4. **مين مصدر السعر**: السعر اللي على الجهاز وقت البيع (snapshot) ولا السيرفر يعيد الحساب؟
5. **عميل جديد Offline**: البائع يقدر يضيف عميل وهو من غير نت؟ (الشات ما ذكرش ده.)
6. **مدة الـ token** وهل البائع يتطلب منه دخول تاني بعد فترة.
7. **الفاتورة للعميل**: هتتطبع أو تتبعت للعميل؟ (مش في الشات.)
8. اتحسم: Multi-tenant من أول يوم وSaaS بعدين (قسم 1.5). كان السؤال: **شركة واحدة ولا كذا شركة** (multi-tenant)؟
9. MySQL زي الشات، ولا PostgreSQL + PostGIS لو هيبقى فيه شغل خرايط كتير؟

## 12. اقتراحات مني (مش في الشات)

- **لوحة Admin** تعرض الفواتير على خريطة، وفلترة بالبائع والتاريخ، وتنبيه لفواتير من غير موقع أو بدقة ضعيفة.
- `navigator.storage.persist()` عشان المتصفح يقلل احتمال إنه يمسح بيانات IndexedDB.
- Background Sync API كتحسين إضافي على المتصفحات اللي بتدعمه.
- Playwright e2e بوضع offline للمسار الكامل: فاتورة Offline ثم مزامنة.
- Spatial index (POINT) لو هتعملي استعلامات قرب/مسافة.
- Audit log لأي تعديل على الفاتورة بعد المزامنة، و Sentry للفرونت والباك.
- رصد فرق ساعة الجهاز عن السيرفر (clock skew) وتسجيله مع الفاتورة.

## 13. Prompt البداية لجلسة Claude Code على الماك

انسخيه في جلسة Claude Code جديدة على الماك عشان تبدأي Phase 0 وأول Phase 1. مكتوب بالإنجليزي لأنه أوضح للكود:

```text
You are working with me (senior Laravel engineer) on a new product: a mobile-first, offline-first PWA for field sellers who create sales invoices in places with no internet.

Business flow: a business owner has products and sends field reps to areas to distribute them to customers. For each customer the rep creates an invoice: picks the customer, picks products with quantities, the app computes the total, the rep sets payment as cash, installments or deferred (collected later). Every sale, including cash, must produce an invoice, so the owner sees what was sold today split by cash vs installments vs deferred, and daily reconciliation checks stock and cash against invoices. Before saving, the rep must take two photos: the handwritten paper invoice and the place itself. On Create Invoice the GPS location is captured automatically. Later collections (payments) against invoices/installments are recorded offline too. The owner has a web dashboard: invoices per rep/area, collections due and overdue, customer balances, and a map of invoice locations with their photos.

Core behaviour (already decided, do not change without asking me):
- Must work with ZERO internet for days in some areas: internet is needed only for first login and for sync. Fully precached app shell, a "Prepare for route" download of products/prices/customers/areas with last-synced time, long-lived device token (no login offline), persistent storage + quota warnings, per-device local invoice numbers (e.g. D07-000123) for the paper invoice, no map on the rep app, automatic sync when connectivity returns.
- Two sides: an admin (project owner) web panel and the seller mobile app. No self-registration: the admin creates each seller with name + phone number (unique, E.164), can deactivate sellers and revoke devices. The seller logs in with his phone number (decided: phone + a password the admin sets and gives the seller; hashed, rate-limited login, admin can reset it and the seller can change his own (online, with the current password; changing it revokes his other devices' tokens); OTP is a possible later add-on, not MVP). First login is online; then a long-lived device token + local PIN, so he never needs to log in again while offline.
- Seller stock (custody): the admin assigns each seller a quantity per product every day (one daily assignment per seller per business_date). Invoices deduct from that stock locally offline, in the same Dexie transaction as the invoice; the app blocks selling more than he holds; the server derives stock from an append-only stock_movements ledger (assign / sale / return / adjustment); end-of-day reconciliation (assigned, sold, returned, short, and cash handed over vs cash invoices + collections) closed by the admin.
- Whenever the app opens with internet it automatically downloads all the seller's data (products, prices, customers, areas, open stock) and stores it on the device, plus a manual refresh button.
- SaaS-ready: first a pilot with one client, later a subscription SaaS. Decided: build multi-tenant from day one, starting in Phase 0 (the column can be named company_id or tenant_id, pick one and use it everywhere): tenants table, tenant_id on every data table, a BelongsToTenant global scope that filters queries and fills tenant_id on create, tenant resolved from the authenticated token (never the request body), unique constraints scoped per tenant, per-tenant invoice numbering and device prefixes, media paths under tenants/{tenant_id}/, roles admin/seller per tenant and a reserved super_admin. Pest tests must prove tenant isolation. Do NOT build plans, subscriptions, billing or tenant self-onboarding now; that is a later phase.
- Mobile web PWA (Vue 3), not native. Designed for small Android screens first: bottom navigation, big touch targets (>=48px), one-hand use, RTL Arabic, works on low-end devices and weak networks.
- When the seller taps "Create Invoice", the app captures GPS automatically (latitude, longitude, accuracy, captured_at) via the Geolocation API (enableHighAccuracy, timeout 30s, maximumAge 0). The seller never types coordinates. If GPS fails, the invoice is still saved with a location status (unavailable / permission_denied / timeout / low_accuracy) and no fake coordinates.
- Sellers attach photos to invoices. Photos are compressed on-device (max 1600px, WebP/JPEG ~0.75, EXIF stripped) in a Web Worker and stored as Blobs in IndexedDB.
- Everything is saved locally first in IndexedDB (Dexie) with sync_status pending. Each invoice and each photo gets a UUID generated on the device; the server uses it as the idempotency key so retries never create duplicates.
- Sync runs on app start, on the online event, on visibilitychange, on a manual button, and on a light interval while online. Background Sync is only an enhancement. Nothing is deleted locally until the server confirms.
- Invoice first via POST /api/v1/sync/invoices (batch, per-item result: created / duplicate / rejected). Then its photos through an upload queue using presigned PUT URLs to private S3-compatible storage, then a /complete call that verifies size and sha256.

Stack: latest stable Laravel (API only, Sanctum tokens per device, Pest incl. arch tests, MySQL) as a Modular Monolith with modules Tenancy, Identity, Catalog, Customers, Invoicing, Payments, Stock, Geo, Sync, Media, Reporting, each with Domain / Application / Infrastructure / Http layers and cross-module access through contracts only. Frontend: latest stable Vue 3 + Vite + TypeScript + Pinia + Vue Router + vite-plugin-pwa (Workbox) + Dexie + Tailwind + Vitest (fake-indexeddb).

The full plan is in PLAN.md (Arabic, I will add it to the repo as docs/PLAN.md); read it before proposing anything. Open decisions (do not decide them silently, ask me): location table vs columns, GPS accuracy threshold (default 50m), installment rules (count, dates, down payment), who collects payments, whether the seller can edit prices or give discounts, offline customer creation, minimum password length (suggested 6 digits), one or several devices per seller, invoices from a seller deactivated while offline, mid-day stock top-ups, stock acknowledgement by the seller, invoices that exceed stock on the server, photo limits, storage provider (S3 / R2 / MinIO), single database vs database per tenant.

Start now with:
1. Propose the repo layout (backend and frontend) and wait for my OK.
2. Then Phase 0: scaffold both apps, module skeletons, Sanctum, Pest + arch rules, PWA manifest (standalone, portrait, maskable icons), tenants table + BelongsToTenant scope, Dexie schema (invoices, invoice_installments, payments, invoice_photos with type paper_invoice/place, stock, products, customers, areas, meta), local HTTPS for testing on a phone.
3. Then Phase 1 step by step: migrations + POST /sync/invoices with idempotency and tests first; then the Vue offline invoice flow with automatic GPS; then the SyncEngine; then photos.

Rules: write tests with every step, keep the code production-grade (SOLID, small use cases, no business logic in controllers), work on a branch per phase, and do not commit or push unless I ask.
```
