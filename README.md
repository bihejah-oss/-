# مشروع "قطعتي" — واجهة أمامية + Backend مربوطان فعليًا

هذا المجلد يحتوي على **المشروع كاملاً**: صفحات HTML الأصلية مربوطة فعليًا بالـ API
(لا حاجة لكتابة أي كود ربط إضافي)، بالإضافة لمجلد `backend/` (PHP + MySQL).

## الصفحات المربوطة فعليًا بالـ API
| الصفحة | تتصل بـ |
|---|---|
| `login.html` | `backend/api/auth/login.php` |
| `register-user.html` | `backend/api/auth/register-user.php` |
| `register-merchant.html` | `backend/api/auth/register-merchant.php` (multipart + شعار) |
| `dashboard.html` | `backend/api/dashboard/stats.php` |
| `products.html` | `backend/api/products/list.php?mine=1` + `toggle-status.php` |
| `add-product.html` | `backend/api/products/create.php` (multipart + حتى 6 صور) |
| `orders.html` | `backend/api/orders/list.php` + `update-status.php` |
| `earnings.html` | `backend/api/earnings/summary.php` + `withdraw-request.php` |

> ملاحظة: `index.html` و `products.html` (عرض المتجر للزبائن) و `product-detail.html` لا تزال تستخدم بيانات ثابتة داخل الصفحة (Static Demo Data) لعرض تجربة الزبون؛ يمكن ربطها بـ `products/list.php` و `products/detail.php` بنفس الطريقة عند الحاجة.



## 1. المتطلبات
- PHP 8.0+ مع امتداد `pdo_mysql`
- MySQL 5.7+ / MariaDB 10.3+
- خادم Apache (مع mod_rewrite) أو Nginx، أو `php -S` للتجربة المحلية

## 2. التركيب

### أ. إنشاء قاعدة البيانات
```bash
mysql -u root -p < backend/database.sql
```

### ب. إعداد الاتصال
افتح `backend/config/database.php` وعدّل فقط بيانات قاعدة البيانات (اسم المستخدم/كلمة المرور):
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'qit3ti_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```
`BASE_URL` (المستخدم لبناء روابط الصور) يُكتشف تلقائيًا من عنوان السيرفر، لا حاجة لتعديله يدويًا.

### ج. التشغيل
ضع **مجلد المشروع كاملاً** (بما فيه `backend/`) داخل `htdocs` (في XAMPP) أو جذر موقعك،
ثم افتح: `http://localhost/project/login.html`

> **مهم:** يجب فتح الصفحات عبر سيرفر PHP حقيقي (`http://localhost/...`)، وليس بفتح الملف مباشرة
> (`file:///...`)، وإلا لن تعمل استدعاءات `fetch()` للـ API.

للتجربة السريعة بدون Apache:
```bash
cd project
php -S localhost:8000
```
ثم افتح `http://localhost:8000/login.html`

## 3. هيكل المشروع
```
backend/
├── config/
│   └── database.php        # إعدادات الاتصال بقاعدة البيانات
├── includes/
│   └── functions.php       # دوال مشتركة (جلسات، ردود JSON، رفع صور...)
├── uploads/                # صور المنتجات وشعارات المتاجر (تُنشأ تلقائياً)
├── database.sql            # هيكل قاعدة البيانات الكامل
└── api/
    ├── auth/
    │   ├── register-user.php
    │   ├── register-merchant.php
    │   ├── login.php
    │   ├── logout.php
    │   └── check-session.php
    ├── products/
    │   ├── list.php
    │   ├── detail.php
    │   ├── create.php
    │   ├── toggle-status.php
    │   └── delete.php
    ├── orders/
    │   ├── list.php
    │   └── update-status.php
    ├── dashboard/
    │   └── stats.php
    └── earnings/
        ├── summary.php
        └── withdraw-request.php
```

## 4. نقاط الـ API (Endpoints)

جميع الردود بصيغة JSON بالشكل:
```json
{ "success": true, "message": "...", "data": { ... } }
```
المصادقة تعتمد على **جلسات PHP (Session Cookies)** — عند تسجيل الدخول يُنشأ كوكي جلسة، ويجب إرساله مع كل طلب لاحق (`credentials: 'include'` في fetch).

### المصادقة
| Method | Endpoint | الوصف |
|---|---|---|
| POST | `/api/auth/register-user.php` | تسجيل مستخدم عادي `{full_name, phone, email?, password}` |
| POST | `/api/auth/register-merchant.php` | تسجيل تاجر (multipart لدعم رفع الشعار) `{store_name, description, city, phone, password, logo?}` |
| POST | `/api/auth/login.php` | تسجيل الدخول `{identifier, password}` |
| POST | `/api/auth/logout.php` | تسجيل الخروج |
| GET  | `/api/auth/check-session.php` | التحقق من الجلسة الحالية |

### المنتجات
| Method | Endpoint | الوصف |
|---|---|---|
| GET | `/api/products/list.php?q=&category_id=&page=` | قائمة عامة (للعرض في `index.html` / `products.html` للزبائن) |
| GET | `/api/products/list.php?mine=1` | منتجات التاجر المسجل دخوله (لصفحة `products.html` الإدارية) |
| GET | `/api/products/detail.php?id=` | تفاصيل منتج (لصفحة `product-detail.html`) |
| POST | `/api/products/create.php` | إضافة منتج (multipart، تاجر فقط) — لصفحة `add-product.html` |
| POST | `/api/products/toggle-status.php` | تبديل توفر/عدم توفر منتج `{product_id}` |
| POST | `/api/products/delete.php` | حذف منتج `{product_id}` |

### الطلبات
| Method | Endpoint | الوصف |
|---|---|---|
| GET | `/api/orders/list.php?status=all|new|shipping|done` | لصفحة `orders.html` |
| POST | `/api/orders/update-status.php` | تغيير حالة الطلب `{order_id, status}` |

### لوحة التحكم والأرباح
| Method | Endpoint | الوصف |
|---|---|---|
| GET | `/api/dashboard/stats.php` | بطاقات وإحصائيات `dashboard.html` |
| GET | `/api/earnings/summary.php` | تفاصيل ورسم بياني `earnings.html` |
| POST | `/api/earnings/withdraw-request.php` | زر "طلب سحب الأرباح" |

## 5. أمثلة الربط (للمرجعية فقط — هذا الكود مطبّق بالفعل في ملفات HTML)

الأقسام التالية توضح **كيف** تم الربط داخل الصفحات، في حال احتجت تعديلها أو فهم آليتها.

```js
async function handleLogin(e) {
  e.preventDefault();
  const identifier = document.querySelector('input[type="text"]').value;
  const password = document.getElementById('passwordInput').value;

  const res = await fetch('http://localhost:8000/api/auth/login.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    credentials: 'include', // ضروري لإرسال/استقبال كوكي الجلسة
    body: JSON.stringify({ identifier, password })
  });
  const result = await res.json();

  if (result.success) {
    window.location.href = result.data.role === 'merchant' ? 'dashboard.html' : 'index.html';
  } else {
    alert(result.message);
  }
}
```

## 6. مثال جلب المنتجات (products.html - إدارة المنتجات)

```js
async function loadMyProducts() {
  const res = await fetch('http://localhost:8000/api/products/list.php?mine=1', {
    credentials: 'include'
  });
  const result = await res.json();
  if (result.success) {
    // ابنِ عناصر .product-list-item من result.data.products
  }
}
```

## 7. مثال إضافة منتج (add-product.html)

```js
async function handlePublish(e) {
  e.preventDefault();
  const form = new FormData();
  form.append('name', document.querySelector('.form-input').value);
  form.append('category_id', /* حوّل اسم الفئة المختار إلى id */ 1);
  form.append('quantity', /* ... */ 10);
  form.append('price', /* ... */ 2500);
  form.append('description', /* ... */ '');
  document.querySelectorAll('#photoInput')[0]; // اجمع الملفات المختارة في مصفوفة photos[]

  const res = await fetch('http://localhost:8000/api/products/create.php', {
    method: 'POST',
    credentials: 'include',
    body: form
  });
  const result = await res.json();
  if (result.success) window.location.href = 'products.html';
}
```

## 8. ملاحظات أمنية مهمة قبل النشر على الإنتاج
1. غيّر `Access-Control-Allow-Origin: *` في `includes/functions.php` إلى دومين موقعك الفعلي فقط.
2. استخدم HTTPS دائماً، وفعّل `session.cookie_secure` و`SameSite=Strict/Lax`.
3. أضف حماية CSRF إذا كانت الواجهة الأمامية على دومين مختلف تماماً عن الـ API.
4. أضف Rate Limiting على `login.php` و `register-*.php` لمنع محاولات القوة الغاشمة.
5. راجع حدود حجم الرفع في `php.ini` (`upload_max_filesize`, `post_max_size`) لتتوافق مع حد 6 صور للمنتج.
6. فعّل نسخ احتياطي دوري لقاعدة البيانات.

## 9. التوسعات المقترحة (لم تُبنَ بعد لتبسيط النطاق)
- جدول `visits` لتتبع عدد الزيارات الحقيقي بدل القيمة الثابتة في `dashboard/stats.php`.
- سلة شراء وصفحة دفع فعلية (checkout) لإنشاء طلبات من جهة الزبون مباشرة.
- نظام إشعارات (Notifications) للتاجر عند وصول طلب جديد.
- لوحة تحكم أدمن لإدارة كل المتاجر والمستخدمين.
