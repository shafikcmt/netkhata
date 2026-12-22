# NetKhata

বাংলাদেশের ISP / Wi-Fi ব্যবসার জন্য বিলিং ও লাইন ম্যানেজমেন্ট SaaS। Laravel 13 + Inertia + React।

- সুপার অ্যাডমিন: কোম্পানি, সাবডোমেইন, প্ল্যান, ফি
- ISP অ্যাডমিন: কাস্টমার, প্যাকেজ, জোন, রাউটার, বিল, পেমেন্ট, খরচ, রিপোর্ট, SMS
- কালেক্টর: নিজের জোনের বকেয়া আদায়
- কাস্টমার: বিল দেখা, পেমেন্ট, অভিযোগ, প্যাকেজ বদলের অনুরোধ

## লোকালে চালানো (PHP 8.3+, Composer, Node 22)
```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed
npm run build && php artisan serve
```

ডেমো লগইন (পাসওয়ার্ড সবার `password`; production-এ seeder চলে না):

| কে | কোম্পানি কোড | লগইন |
|---|---|---|
| সুপার অ্যাডমিন | (খালি) | super@netkhata.test |
| ISP অ্যাডমিন | gita | 01700000001 |
| কালেক্টর | gita | 01700000002 |
| কাস্টমার | gita | 01800000001 |

## টেস্ট
```bash
php tests/run.php && php artisan test
```

সার্ভারে চালু করা: `docs/deploy.md`। পরিকল্পনা ও অগ্রগতি: `CLAUDE.md`।
