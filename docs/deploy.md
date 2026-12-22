# সার্ভারে চালু করা (VPS + Docker)

> এই ধাপগুলোর Docker image বিল্ড এখনো চালিয়ে দেখা হয়নি (ডেভেলপমেন্টের জায়গায় image নামানো বন্ধ ছিল)।
> Caddy কনফিগ, `.env` আর অ্যাপ আলাদাভাবে যাচাই করা হয়েছে। প্রথমবার কোথাও আটকালে error-টা পাঠান।

## ১. যা লাগবে
- Ubuntu 24.04 VPS (অন্তত ২ GB RAM), public IP
- একটা ডোমেইন। DNS-এ দুটো A record: `@` এবং `*`, দুটোই VPS-এর IP-তে
- ফায়ারওয়ালে 80, 443 (আর WireGuard ব্যবহার করলে 51820/udp) খোলা

## ২. ইনস্টল
```bash
curl -fsSL https://get.docker.com | sh
git clone https://github.com/shafikcmt/netkhata.git && cd netkhata
cp .env.docker.example .env
nano .env        # APP_URL, TENANT_ROOT_DOMAIN, DB_PASSWORD, REDIS_PASSWORD
docker compose build
docker compose run --rm --no-deps --entrypoint php app artisan key:generate --show
nano .env        # উপরের লাইনটা APP_KEY-তে বসান
docker compose up -d
docker compose exec app php artisan netkhata:super-admin
```
`https://আপনার-ডোমেইন` খুলে সুপার অ্যাডমিন দিয়ে লগইন করুন (কোম্পানি কোড খালি)। কোম্পানি তৈরি করলে
`কোড.আপনার-ডোমেইন` নিজে থেকেই চলবে; প্রথম ভিজিটে SSL সার্টিফিকেট তৈরি হতে কয়েক সেকেন্ড লাগে।

**APP_KEY আলাদা নিরাপদ জায়গায় রাখুন।** এটা হারালে রাউটার পাসওয়ার্ড ও bKash key আর পড়া যাবে না।

**পুরোনো কাস্টমার তোলা:** আগে জোন, প্যাকেজ (ও রাউটার) বানান, তারপর কাস্টমার পাতার "CSV থেকে তুলুন"। প্রথমে ২-৩ জন দিয়ে দেখে নিন।

## ৩. আপডেট
```bash
git pull && docker compose build && docker compose up -d
```

## ৪. ব্যাকআপ (প্রতিদিন cron-এ দিন)
```bash
docker compose exec -T mysql sh -c 'mysqldump --single-transaction --no-tablespaces -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' | gzip > backup-$(date +%F).sql.gz
```
ফাইলটা সার্ভারের বাইরেও কপি রাখুন।

## ৫. MikroTik যুক্ত করা (পরে)
প্রথমে `ম্যানুয়াল` মোডে সব চালাতে পারেন: বন্ধ/চালুর কাজ "লাইনের কাজ" পাতায় জমা হবে।

অটো মোডের জন্য (RouterOS v7, public IP না থাকলেও চলে):
1. VPS-এ (Docker-এর বাইরে) WireGuard চালু করুন, যেমন সার্ভার `10.8.0.1`।
2. MikroTik-এ WireGuard interface বানিয়ে VPS-এর সাথে যুক্ত করুন, যেমন `10.8.0.2`, `persistent-keepalive=25s`।
3. MikroTik-এ `api` service শুধু `10.8.0.1/32` থেকে খোলা রাখুন, আর আলাদা একটা user দিন (`read,write,api` অনুমতি)।
4. প্যানেলের রাউটার পাতায় host `10.8.0.2` দিয়ে "পরীক্ষা করুন" চাপুন।
5. আগে একটা test PPPoE user দিয়ে বন্ধ/চালু দেখে নিন, তারপর আসল কাস্টমার যুক্ত করুন।

রাউটারের API কখনো সরাসরি ইন্টারনেটে খুলবেন না।

## ৬. bKash ও SMS
প্রতিটা ISP নিজের সেটিংস পাতায় নিজের merchant key ও SMS URL দেবে। আগে bKash sandbox দিয়ে পরীক্ষা করুন।
