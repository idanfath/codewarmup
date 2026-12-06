<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="public/assets/logo/codewarmup-lockup-on-dark.svg">
  <img src="public/assets/logo/codewarmup-lockup-on-light.svg" alt="CodeWarmup" height="56">
</picture>

### Latihan coding dari materimu sendiri.

AI menyusun soal dari deskripsi atau materi kuliah (PDF, foto), kodemu dinilai di sandbox,<br>
lalu AI tutor membahas tiap percobaan sampai kamu paham.

Dibuat oleh **Deburechas** untuk **IT Competition 2026**, subtema Pendidikan dan Literasi.

Coba langsung: **[codewarmup.zidanbox.com](https://codewarmup.zidanbox.com/)**

[![CI](https://github.com/idanfath/codewarmup/actions/workflows/ci.yml/badge.svg)](https://github.com/idanfath/codewarmup/actions/workflows/ci.yml)
[![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![React 19](https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black)](https://react.dev)
[![Inertia v3](https://img.shields.io/badge/Inertia-v3-9553E9)](https://inertiajs.com)
[![Gemini on Vertex AI](https://img.shields.io/badge/Gemini-Vertex%20AI-4285F4?logo=googlegemini&logoColor=white)](https://cloud.google.com/vertex-ai)
[![Pest](https://img.shields.io/badge/tests-Pest-F28D1A)](https://pestphp.com)

<img src=".github/readme/landing.png" alt="Halaman depan CodeWarmup" width="900">

</div>

---

## Alur belajarnya

| 1. Tulis atau unggah | 2. Kerjakan | 3. Bahas |
| --- | --- | --- |
| Ceritakan topik yang mau dilatih, atau unggah slide/foto catatan. AI menyusun soal, mengujinya sendiri di sandbox, dan memastikan tidak kembar dengan soal lamamu. | Tulis kode di editor, jalankan dengan input sendiri, buka hint kalau buntu, lalu submit ke test case tersembunyi. | AI tutor membaca kodemu dan hasil test-nya, menjelaskan yang salah, dan menjawab pertanyaan lanjutan, lengkap dengan gambar dan contoh yang bisa dijalankan. |

<table>
  <tr>
    <td width="50%"><img src=".github/readme/generation.png" alt="Proses penyusunan soal oleh AI"><br><sub><b>Penyusunan soal.</b> Aktivitas AI tampil langsung: membaca materi, mencari di web, menguji solusi.</sub></td>
    <td width="50%"><img src=".github/readme/attempt.png" alt="Halaman mengerjakan soal"><br><sub><b>Mengerjakan.</b> Editor CodeMirror, input sendiri, hint berjenjang, dan skor.</sub></td>
  </tr>
  <tr>
    <td><img src=".github/readme/review.png" alt="Review dan chat dengan AI tutor"><br><sub><b>Review.</b> Pembahasan per percobaan, lalu tanya jawab dengan AI tutor.</sub></td>
    <td><img src=".github/readme/dashboard.png" alt="Dashboard"><br><sub><b>Dashboard.</b> Streak harian, skor, dan soal yang belum selesai.</sub></td>
  </tr>
  <tr>
    <td><img src=".github/readme/problems.png" alt="Daftar soal"><br><sub><b>Soal Saya.</b> Semua soal dan riwayat percobaannya.</sub></td>
    <td><img src=".github/readme/attempt-dark.png" alt="Mode gelap"><br><sub><b>Mode gelap</b> di semua halaman.</sub></td>
  </tr>
</table>

<p align="center">
  <img src=".github/readme/mobile-dashboard.png" alt="Dashboard di ponsel" width="260">
  &nbsp;&nbsp;
  <img src=".github/readme/mobile-review.png" alt="Review di ponsel" width="260">
  <br><sub>Tampilan ponsel.</sub>
</p>

## Fitur

**Soal dari AI**
- Soal dari deskripsi bebas atau materi PDF dan foto (dibaca dengan LlamaParse). Input suara lewat Groq Whisper.
- AI boleh bertanya balik kalau deskripsinya kurang jelas, dan bisa mencari di Google Search.
- Setiap soal diuji di sandbox sebelum sampai ke pengguna: solusi referensi dan solusi brute force harus sepakat di semua test case, dan batas waktunya diukur dari solusi sungguhan.
- Soal baru dibandingkan dengan soal lama (embedding) supaya tidak kembar.
- Bahasa: Python, C, C++, Java, JavaScript, dan Go, dengan starter code dari AI.

**Mengerjakan dan menilai**
- Kode dijalankan di [Piston](https://github.com/engineer-man/piston) milik sendiri, tanpa akses jaringan.
- Hint berjenjang, opsi menyerah, dan skor dengan rumus tetap. Lolos atau tidaknya hanya ditentukan oleh test case, AI tidak ikut menilai.
- Streak harian sesuai zona waktu pengguna.

**AI tutor**
- Review otomatis tiap percobaan, lalu chat lanjutan dengan kartu, saran pertanyaan, gambar (array, grid, diagram Mermaid), dan contoh kode yang dijalankan di sandbox.
- Tutor bisa membuka percobaanmu yang lebih lama untuk soal yang sama.
- Moderasi: dua peringatan, lalu chat ditutup. Salinan pesan pemicunya bisa ditinjau admin selama 90 hari.

**Admin**
- Ringkasan pemakaian, log biaya AI per panggilan (token, pencarian, audio, halaman), kelola pengguna (ubah, blokir, hapus, mode penguji), salinan moderasi, kirim notifikasi, dan status sistem.

<table>
  <tr>
    <td width="50%"><img src=".github/readme/admin.png" alt="Ringkasan admin"></td>
    <td width="50%"><img src=".github/readme/admin-moderation.png" alt="Salinan moderasi"></td>
  </tr>
</table>

## Teknologi

| Bagian | Yang dipakai |
| --- | --- |
| Backend | PHP 8.5, Laravel 13, [`laravel/ai`](https://github.com/laravel/ai), queue dan scheduler Laravel |
| Frontend | Inertia v3, React 19, TypeScript, Tailwind CSS v4, shadcn/ui, CodeMirror 6, Wayfinder |
| AI | Gemini di Vertex AI (penyusun soal, tutor, embedding), Groq Whisper, LlamaParse |
| Code runner | Piston (self-hosted) |
| Layanan lain | Pusher (notifikasi langsung), Resend (email), Cloudflare R2 (foto profil), Google Sign-In |
| Database | PostgreSQL (atau SQLite untuk coba cepat) |
| Tes dan tooling | Pest, Pint, ESLint, Prettier, `tsc` |

## Menjalankan di komputer sendiri

**Yang dibutuhkan:** PHP 8.5 (dengan `pdo_pgsql`, `gd`), PostgreSQL (atau SQLite, lihat di bawah), Composer, Node 20+, pnpm, poppler-utils (`pdftoppm` dan `pdfinfo` untuk materi PDF), dan Docker untuk Piston.

```bash
git clone https://github.com/idanfath/codewarmup.git
cd codewarmup

composer install
pnpm install

cp .env.example .env
php artisan key:generate
# buat database dulu: createdb codewarmup, lalu isi DB_* di .env
php artisan migrate --seed

composer dev   # server :8000, queue worker, log, dan Vite
```

Buka http://127.0.0.1:8000. Seeder membuat akun `admin@example.com` dan `user@example.com` (password `password`) serta beberapa soal contoh.

Supaya dashboard dan halaman admin langsung berisi, jalankan `php artisan demo:seed`. Perintah ini membuat 16 akun demo dengan aktivitas sebulan (soal, percobaan, review, chat, biaya AI, notifikasi), ditambah satu akun penguji dan satu akun admin untuk juri. Di lokal semua akun demo berpassword `password`. `php artisan demo:clear` menghapus semuanya lagi.

<details>
<summary><b>Coba cepat dengan SQLite</b></summary>

Kalau belum ada PostgreSQL, ubah bagian database di `.env` menjadi:

```dotenv
DB_CONNECTION=sqlite
# DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD dikomentari atau dihapus
```

Lalu buat file database-nya dan jalankan migrasi:

```bash
touch database/database.sqlite
php artisan migrate --seed
```

PHP butuh ekstensi `pdo_sqlite`. Tes otomatis juga berjalan di SQLite, tapi server produksi memakai PostgreSQL.

</details>

### Kunci di `.env`

`.env.example` sudah dikelompokkan dan diberi penjelasan. Yang wajib diisi:

| Kunci | Untuk |
| --- | --- |
| `PISTON_URL` | Alamat Piston, misalnya `http://127.0.0.1:2000` |
| `VERTEX_PROJECT` | Project Google Cloud. Simpan service account (role *Vertex AI User*) di `storage/app/private/google/vertex-sa.json` |
| `LLAMAPARSE_API_KEY` | Membaca materi PDF dan foto |
| `PUSHER_APP_*` | Notifikasi langsung. Tanpa Pusher, pakai `BROADCAST_CONNECTION=log` |
| `AWS_*` | Bucket R2 atau S3 untuk foto profil |

Opsional: `GROQ_API_KEY` (tombol mic disembunyikan kalau kosong), `RESEND_API_KEY` (pakai `MAIL_MAILER=log` untuk lokal), dan `GOOGLE_CLIENT_ID`/`GOOGLE_CLIENT_SECRET` untuk masuk dengan Google.

<details>
<summary><b>Menyiapkan masuk dengan Google</b></summary>

1. Buka Google Cloud Console → APIs & Services → Credentials → *Create credentials* → *OAuth client ID*, pilih *Web application*.
2. Tambahkan *Authorised redirect URI*: `http://127.0.0.1:8000/auth/google/callback` (harus sama persis dengan `APP_URL` + `/auth/google/callback`).
3. Isi `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` di `.env`.

</details>

<details>
<summary><b>Menyiapkan Piston</b></summary>

```bash
docker run -d --name piston --privileged -p 127.0.0.1:2000:2000 \
  -e PISTON_DISABLE_NETWORKING=true ghcr.io/engineer-man/piston

# pasang runtime yang dipakai CodeWarmup
for pkg in "python 3.12.0" "gcc 10.2.0" "java 15.0.2" "node 20.11.1" "go 1.16.2"; do
  set -- $pkg
  curl -s -X POST http://127.0.0.1:2000/api/v2/packages -H 'Content-Type: application/json' \
    -d "{\"language\":\"$1\",\"version\":\"$2\"}"
done
```

Piston tidak punya autentikasi. **Jangan buka ke internet**, cukup di localhost atau jaringan lokal. Piston bawaan membatasi body request 100 KB dan memotong stdin di atas ~200 KB, jadi soal dengan input besar butuh Piston yang sudah di-patch.

Cek soal contoh terhadap Piston:

```bash
php artisan problems:verify-seeds
```

</details>

### Perintah berguna

```bash
php artisan demo:seed                                  # isi data demo (demo:clear untuk menghapus)
php artisan user:make-admin email@contoh.com          # jadikan admin (tambahkan --revoke untuk mencabut)
php artisan notification:send --title="..." --body="..." --to=users
php artisan enum:types                                 # sinkronkan enum PHP ke TypeScript
php artisan schedule:work                              # scheduler: kedaluwarsa soal, heartbeat, prune moderasi
```

### Tes

```bash
php artisan test --compact
pnpm lint:check && pnpm types:check
```

Semua panggilan AI di tes memakai fake, jadi tes tidak memakan kuota Gemini.

## Catatan produksi

- Jalankan minimal **dua queue worker**. Kalau hanya ada satu, penyusunan soal yang lama bisa menahan balasan chat.
- Jalankan scheduler (`schedule:run` tiap menit). Halaman status admin menandai scheduler mati kalau heartbeat-nya terlambat.
- Naikkan batas unggah PHP: `upload_max_filesize=10M`, `post_max_size=55M`.
- Piston hanya boleh bisa dijangkau dari server aplikasi.

## Lisensi

[MIT](LICENSE) © 2026 Deburechas.
