# نظام حجز مواعيد عيادة

مشروع حجز مواعيد لعيادة. المريض يحجز من الصفحة من غير ما يعمل حساب، والاستقبال والأدمن يدخلوا لوحة يشوفوا الحجوزات ومواعيد اليوم ويغيّروا أوقات العمل.

الباك Laravel (API وSanctum) والفرونت React بـ Vite.

دي نسخة تجريبية: حسابات الأدمن والاستقبال بتدخل بأي باسورد طول ما `DEMO_MODE=true` في `.env`. في الاستخدام الحقيقي شيل السطر ده أو خليه `false`.

## تشغيل الباك

محتاج PHP 8.3+ وComposer:

```
cd backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

الـ seed بيعمل حسابات التجربة `admin@clinic.test` و`reception@clinic.test` بباسوردات عشوائية بتتطبع في التيرمنال. في وضع التجربة أي باسورد يدخل.

لو عايز تشغّل الاختبارات: `php artisan test`

## تشغيل الفرونت

```
cd frontend
cp .env.example .env
npm install
npm run dev
```

## حدود المشروع

لسه مفيش إشعارات للمريض، ومفيش دفع، ودكتور واحد بس في الـ seed. اللي ممكن يتضاف بعدين: تأكيد واتساب، أكتر من دكتور، وتقارير بسيطة.

عبدالعليم جمال
