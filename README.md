# EduTalim — masofaviy ta'lim platformasi

**Symfony 8.2** (REST API) + **Vue 3** (SPA) asosida qayta yozilgan versiya.
Eski PHP loyihaning `bilim_yoli` MySQL bazasi va undagi barcha ma'lumotlar
(kurslar, 40 dars, 38 test, 373 savol, foydalanuvchilar) o'zgarishsiz ishlatiladi.

## Ishga tushirish

1. XAMPP Control Panel'da **MySQL** ni yoqing.
2. `start.bat` faylini ikki marta bosing (yoki terminalda):
   ```
   C:\xampp\php\php.exe -S 127.0.0.1:8000 -t public
   ```
3. Brauzerda: <http://127.0.0.1:8000>

Frontend allaqachon yig'ilgan (`public/app`). Uni o'zgartirsangiz:

```
cd frontend
npm install
npm run dev     # http://localhost:5173 — o'zgarishlar darhol ko'rinadi (API 8000-portdan)
npm run build   # natija public/app ga yoziladi
```

## Test hisoblari (faqat lokal sinov uchun)

| Rol | Elektron pochta | Parol |
|---|---|---|
| Talaba | test.talaba@edutalim.test | Test12345 |
| O'qituvchi | test.oqituvchi@edutalim.test | Test12345 |
| Administrator | test.admin@edutalim.test | Test12345 |

Eski hisoblar (o'z parollari bilan) ham ishlaydi.

## Arxitektura

```
EduTalimSymfony/
├── src/
│   ├── Entity/User.php              # Doctrine ORM → `foydalanuvchilar` jadvali
│   ├── Security/                    # UserChecker (bloklangan/kutilayotgan hisob), JSON xato javoblari
│   ├── Service/LearningService.php  # 90% qoidasi: mavzularni ketma-ket ochish, o'zlashtirish
│   ├── Service/FileStorage.php      # Himoyalangan fayllar (storage/ — public'dan tashqarida)
│   ├── Controller/Api/
│   │   ├── AuthController.php       # /api/login, /register, /teacher-application, /profile
│   │   ├── PublicController.php     # /api/public/* — katalog, statistika
│   │   ├── StudentController.php    # /api/student/* — darslar, testlar, vazifalar, reyting, bellashuv
│   │   ├── TeacherController.php    # /api/teacher/* — kurs, dars, test, vazifa, baholash, jonli dars
│   │   ├── AdminController.php      # /api/admin/* — foydalanuvchi, moderatsiya, arizalar, to'lov, fanlar
│   │   └── FileController.php       # /api/files/* — material, video, javob fayllari (huquq tekshiruvi bilan)
│   └── Controller/SpaController.php # Qolgan barcha manzillar → Vue ilovasi
├── frontend/                        # Vue 3 + Vite + Pinia + Vue Router + Tailwind CSS 4
│   └── src/{views,components,layouts,stores,lib}
├── storage/                         # lessons (dars HTML), materials, videos, submissions
└── public/app/                      # yig'ilgan frontend
```

### Xavfsizlik
- Symfony Security: sessiya + `json_login`, rollar ierarxiyasi (`ROLE_SUPER_ADMIN` → `ROLE_ADMIN`).
- `access_control` — `/api/student`, `/api/teacher`, `/api/admin` faqat tegishli rolga ochiq.
- Har so'rovda hisob holati qayta tekshiriladi (bloklangan foydalanuvchi darhol chiqariladi).
- Parollar `password_hash` (bcrypt/argon2) — eski xeshlar kirishda avtomatik yangilanadi.
- Barcha SQL so'rovlar tayyorlangan (prepared) parametrlar bilan.
- Fayllar `public/` dan tashqarida; har bir yuklab olishda kursga a'zolik tekshiriladi.
- Test taymeri serverda saqlanadi; to'g'ri javoblar faqat topshirilgandan keyin qaytariladi.

### To'lovlar
Pullik kurslar uchun **test to'lov rejimi** qo'yilgan (haqiqiy pul yechilmaydi):
to'lov tasdiqlansa kurs ochiladi, summa 60% o'qituvchi / 40% platforma ulushiga bo'linadi.
Haqiqiy Click integratsiyasi uchun `StudentController::confirmPayment` o'rniga Click callback ulanadi.

## Click to'lov tizimi

Pullik kurslar Click SHOP API (Prepare/Complete) orqali sotiladi. Kurs faqat Click serveridan imzosi to'g'ri callback kelgandan keyin ochiladi; summa doim bazadagi kurs narxidan olinadi.

1. Click'dan merchant ma'lumotlarini oling va `.env.local` ga yozing (bu fayl gitga tushmaydi):
   ```
   CLICK_SERVICE_ID=...
   CLICK_MERCHANT_ID=...
   CLICK_SECRET_KEY=...
   CLICK_MERCHANT_USER_ID=...
   APP_PUBLIC_URL=https://saytingiz.uz
   PAYMENT_TEST_MODE=0
   ```
2. Click kabinetida callback manzillarini ko'rsating:
   - Prepare URL: `https://saytingiz.uz/api/click/prepare`
   - Complete URL: `https://saytingiz.uz/api/click/complete`
3. `php bin/console cache:clear`

Click kalitlari bo'sh bo'lsa va `PAYMENT_TEST_MODE=1` bo'lsa — sinov to'lovi ishlaydi (pul yechilmaydi). Click kalitlari kiritilishi bilan sinov to'lovi avtomatik o'chadi.
Click callback'lari internetdan ochiq HTTPS manzilga kelishi kerak — `127.0.0.1` da faqat sinov rejimi ishlaydi.
