# J-ZAKAT — Smart Asnaf Eligibility System

Sistem pengurusan kelayakan asnaf pintar untuk **Majlis Agama Islam Johor (MAIJ)**. Aplikasi ini membolehkan pentadbir mengurus profil pemohon, menjalankan pengiraan Had Kifayah, menjana surat kelulusan/penolakan, dan membuat penilaian menggunakan AI.

## Ciri-ciri Utama

- **Profil Asnaf** — Pengurusan CRUD pemohon, carian, penapisan, dan padam pukal
- **Had Kifayah** - Kalkulator berstruktur MAIJ dengan kadar boleh konfigurasikan mengikut lokasi dan status rumah
- **Penilaian AI** - Pembantu AI dengan Groq (function calling) dan fallback Mock; OpenAI, Gemini dan Ollama masih stub
- **Borang Bantuan MAIJ** — Muat turun borang kosong melalui portal pemohon
- **Surat Kelulusan** — Jana PDF kelulusan/penolakan dan hantar emel automatik
- **Audit Log** — Log masuk, log aktiviti, log keselamatan dengan 3-tier audit
- **Audit Kewangan** — Ledger transaksi bantuan + jejak audit kewangan
- **Notifikasi Real-time** — Laravel Reverb WebSocket untuk notifikasi push
- **Two-Factor Auth** — TOTP (Google Authenticator / Authy) untuk pentadbir
- **Laporan** — Eksport PDF/Excel, statistik bulanan, status kelayakan

## Stack

| Lapisan | Teknologi |
|---|---|
| **Backend** | Laravel 13.7, PHP 8.3+ |
| **Frontend** | Vite 8, Tailwind CSS 4, Alpine.js 3.14, Chart.js 4.4 |
| **Ikon & Font** | Font Awesome 6, Inter (Bunny Fonts) |
| **Database** | MySQL (production), SQLite (development) |
| **Real-time** | Laravel Reverb + Pusher protocol |
| **PDF** | barryvdh/laravel-dompdf |
| **Excel** | maatwebsite/excel |

## Prasyarat

- PHP 8.3+ dengan extensions: `pdo_sqlite` atau `pdo_mysql`, `mbstring`, `gd`
- Composer 2.x
- Node.js 20+ dan npm

## Pemasangan

```bash
# 1. Pasang dependency PHP
composer install

# 2. Salin dan konfigurasi persekitaran
cp .env.example .env
php artisan key:generate

# 3. Konfigurasi pangkalan data dalam .env
#    Untuk SQLite (lalai pembangunan):
DB_CONNECTION=sqlite

#    Untuk MySQL (lalai pengeluaran):
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=j-zakat
DB_USERNAME=root
DB_PASSWORD=

# 4. Jalankan migrasi dan seeder
php artisan migrate --seed

# 5. Pasang dependency JavaScript dan bina aset
npm install
npm run build

# 6. Jana symlink storage untuk upload profil
php artisan storage:link

# 7. Mulakan server pembangunan
php artisan serve
```

Buka `http://127.0.0.1:8000` dalam pelayar.

## Pengeluaran (VPS)

Panduan penuh untuk Ubuntu + Nginx + MySQL + Reverb + OCR ada di [`deploy/README.md`](deploy/README.md). Ringkasnya, selepas repository di-push:

```bash
sudo bash deploy/provision.sh your-domain.com admin@example.com
```

Skrip ini memasang PHP 8.4/8.5, Nginx, MySQL, Supervisor, Certbot dan Docker, menyediakan pangkalan data, `.env`, SSL, queue worker, scheduler dan backup. Kemas kini seterusnya:

```bash
sudo bash deploy/deploy.sh
```

## Akaun Lalai

Selepas `php artisan migrate --seed`:

| Peranan | Emel | Kata Laluan |
|---|---|---|
| Pentadbir | `admin@example.com` | `password` |
| Pemohon (portal) | `user@example.com` | `password` |

## Skrip Pembangunan

```bash
# Server + queue + log + vite (semua serentak)
composer dev

# Jalankan ujian
php artisan test

# Lint kod
./vendor/bin/pint

# Pantau log
php artisan pail
```

## Pembolehubah Persekitaran

| Pembolehubah | Tujuan | Lalai |
|---|---|---|
| `APP_NAME` | Nama aplikasi | `J-ZAKAT` |
| `APP_URL` | URL asas | `http://127.0.0.1:8000` |
| `DB_CONNECTION` | Pemandu pangkalan data | `sqlite` |
| `MAIJ_SUPER_ADMIN_EMAIL` | Emel pentadbir utama | — |
| `BROADCAST_CONNECTION` | Pemandu WebSocket | `reverb` |
| `REVERB_APP_ID`/`KEY`/`SECRET` | Kredensial Reverb | dijana automatik |
| `AI_PROVIDER` | `mock` / `groq` / `openai` / `gemini` / `ollama` | `mock` |
| `AI_GROQ_API_KEY` | API key Groq untuk pembantu AI | - |
| `MAIL_MAILER` | `smtp` / `log` / `array` | `log` |
| `FIREBASE_*` | Kredensial Firebase Auth | — |

Lihat `.env.example` untuk senarai penuh.

### Konfigurasi SMTP

SMTP boleh dikonfigurasi secara interaktif:

```bash
php artisan mail:configure
```

Guna `--dry-run` untuk melihat nilai baharu tanpa menulis `.env`:

```bash
php artisan mail:configure --dry-run
```

Pilihan yang disokong:

- **Local development**: `MAIL_MAILER=log` — e-mel ditulis ke `storage/logs/laravel.log`.
- **Demo Gmail**: aktifkan 2FA, jana App Password, kemudian pilih `smtp`, host `smtp.gmail.com`, port `587`, scheme `null`.
- **Production**: gunakan SMTP domain rasmi atau provider transaksional. Konfigurasikan SPF, DKIM dan DMARC.

Selepas konfigurasi, uji penghantaran:

```bash
php artisan mail:test your-email@example.com
```

Nota:

- Jangan simpan password SMTP dalam Git. `.env` tidak boleh di-commit.
- Untuk Gmail App Password, masukkan 16 aksara tanpa ruang.
- Jika Gmail membalas `534-5.7.9 Application-specific password required`, password yang dimasukkan bukan App Password. Jana App Password di `https://myaccount.google.com/apppasswords` dan masukkan semula.
- `MAIL_FROM_ADDRESS` mesti sepadan dengan domain atau akaun SMTP yang dibenarkan.
- E-mel sistem sekarang dihantar secara synchronous. Jika jumlah e-mel meningkat, queue-kan mailable dan jalankan `php artisan queue:work`.
- Jika `MAIL_MAILER=log`, `mail:test` hanya menulis mesej ke log dan tidak menghantar ke inbox.
- E-mel memaparkan IC dalam bentuk mask (`******-**-5555`). Surat PDF rasmi masih menyimpan IC penuh untuk tujuan pengesahan.

### Bahasa / Language

Aplikasi menyokong dua bahasa:

- **BM** — Bahasa Melayu (`ms`) — lalai
- **EN** — English (`en`)

Pilihan bahasa boleh ditukar melalui **BM / EN** di header. Pilihan disimpan dalam session dan juga pada kolum `language` pengguna yang log masuk.

Fasa 1 merangkumi landing page, halaman auth, navigasi dan dashboard. Modul lain akan diterjemah dalam fasa seterusnya.

Fail terjemahan terletak di:

```text
lang/ms/
lang/en/
```

### Pembantu AI Groq

1. Cipta API key di [Groq Console](https://console.groq.com/keys).
2. Tetapkan nilai berikut dalam `.env`:

```env
AI_PROVIDER=groq
AI_GROQ_API_KEY=your-new-key
AI_GROQ_MODEL=openai/gpt-oss-120b
AI_GROQ_BASE=https://api.groq.com/openai/v1
```

3. Jangan commit `.env`. Jika key tiada, sistem akan fallback ke provider `mock`.

## Seni Bina

### Dual-Guard Authentication
- **`web` guard** (`/app/*`) — Pentadbir (`admins` table, `App\Models\Admin`)
- **`portal` guard** (`/user/*`) — Pemohon (`users` table, `App\Models\PortalUser`)

### Dual-Database Connection
Kedua-dua `admin` dan `user` connection adalah alias kepada pangkalan data yang sama (`j-zakat`) — pentadbir dan pemohon dikongsi dalam satu DB tetapi disusun melalui model berasingan.

### Service Layer
Logik perniagaan terkapsul dalam `app/Services/`:
- `HadAlKifayahService` - Pengiraan Had Kifayah berstruktur MAIJ
- `ApprovalService` — Jana surat kelulusan/penolakan
- `AiService` - Dispatcher untuk Groq/OpenAI/Gemini/Ollama/Mock
- `TwoFactorService` — TOTP generation & verification
- `NotificationService` — Notifikasi role-scoped & user-specific
- `ActivityLogger` — Tiga-tier audit logging

## Struktur Direktori

```
app/
├── Http/Controllers/    # Pengendali HTTP (admin + portal + auth)
├── Models/              # Model Eloquent (11 model)
├── Services/            # Logik perniagaan (15+ services)
├── Mail/                # Templat emel
├── Jobs/                # Queue jobs
├── Exports/             # Laravel Excel exports
└── Events/              # Event broadcasting

database/
├── migrations/          # 36 migrasi
├── factories/           # 2 factory (Admin, PortalUser)
└── seeders/             # Seeder untuk data demo

resources/
├── views/               # Templat Blade (Bahasa Malaysia)
├── css/app.css          # Design system tokens
└── js/                  # Alpine, Chart.js, Firebase, Echo

tests/
├── Unit/                # Ujian unit (HadKifayah, TwoFactor)
└── Feature/             # Ujian integrasi (Login, Approval)
```

## Ujian

```bash
php artisan test
```

Cakupan semasa merangkumi ujian unit Had Kifayah, 2FA dan peringatan gaji, serta ujian feature untuk pengesahan, portal pemohon, kelulusan, laporan dan audit. Jalankan arahan di atas untuk keputusan terkini.

## Lesen

MIT © Majlis Agama Islam Johor (MAIJ)
