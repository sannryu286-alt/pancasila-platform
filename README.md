# Selaras - Platform Belajar Pancasila

Website pembelajaran nilai-nilai Pancasila: artikel, kuis bertimer, tantangan kebaikan, forum diskusi,
ulasan & rating, dashboard progres, dan panel admin. Dibuat dengan PHP (PDO), MySQL, HTML, CSS, dan JavaScript.

## Fitur
- Lima sila, penerapan nilai, dan artikel edukasi
- Kuis, tantangan, poin, level, dan pencapaian
- Forum diskusi dengan moderasi
- Ulasan & rating pengguna (bintang 1-5)
- Daftar, masuk, halaman selamat datang, dashboard, dan profil
- Panel admin (artikel, soal kuis, tantangan, pengguna, forum, ulasan, pesan masuk)
- Tampilan responsif untuk ponsel

## Menjalankan di komputer (XAMPP)
1. Pasang [XAMPP](https://www.apachefriends.org/) lalu jalankan **Apache** dan **MySQL**.
2. Salin folder project ini ke `C:\xampp\htdocs\pancasila-platform`.
3. Buka `http://localhost/phpmyadmin`, tab **Import**, pilih `database/database.sql`, lalu **Import**.
4. Buka `http://localhost/pancasila-platform/`.

Pengaturan koneksi ada di `config/database.php` (bawaan XAMPP: user `root`, tanpa kata sandi).
Kalau nama folder berbeda, sesuaikan `BASE_URL` di file yang sama.

## Akun demo
| Peran | Email | Kata sandi |
|-------|-------|-----------|
| Admin | admin@selaras.test | admin123 |
| Pengguna | budi@selaras.test | user12345 |

Akun demo hanya untuk percobaan lokal. Ganti atau hapus sebelum dipakai di server publik.

## Struktur singkat
- `*.php` halaman publik, `admin/` panel admin
- `includes/` header, navbar, footer, fungsi bantu
- `config/` koneksi database
- `database/` skema dan data awal (`database.sql`), serta `upgrade-ulasan.sql` untuk database lama
- `assets/` CSS dan JavaScript
