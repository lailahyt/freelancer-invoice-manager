# PRD: Freelancer Invoice Manager (Concept)

Versi: draf 1 · 15 Desember 2026 · Proyek portofolio, data rekaan

---

## 1. Ringkasan Produk & Tujuan

### Latar belakang
Freelancer yang membuat invoice secara manual bisa lupa siapa yang sudah bayar, siapa yang belum, dan mana yang sudah lewat jatuh tempo. Ini masalah yang diandaikan untuk proyek konsep, belum diuji lewat wawancara pengguna.

### Tujuan
1. Freelancer bisa membuat invoice, mengunduhnya sebagai PDF, dan memantau pembayaran di satu tempat.
2. Menjadi portofolio Upwork yang menunjukkan kemampuan Laravel: akun, relasi data, hitungan tagihan, PDF, dan dashboard.

### Metrik keberhasilan (target, bukan hasil)
| Metrik | Target |
|---|---|
| Alur daftar → tambah klien → buat invoice → unduh PDF → tandai lunas | Jalan tanpa error |
| Waktu membuat satu invoice (klien sudah ada) | Di bawah 2 menit |
| Total di layar, PDF, dan hitungan manual | Sama persis |
| Pengguna A membuka data pengguna B | Selalu ditolak |
| Aplikasi, screenshot, dan video demo | Selesai dalam 7 hari |

### Batasan
- Tampilan berbahasa Inggris, mata uang USD.
- Tech stack: Laravel, PHP, MySQL, Bootstrap.
- Demo cukup screenshot dan video. Online jika masih sempat.

---

## 2. Profil Pengguna & User Stories

### Aktor
| Aktor | Keterangan |
|---|---|
| Freelancer (pengguna) | Mendaftar sendiri dan hanya melihat datanya sendiri. |
| Akun demo | Akun freelancer berisi data rekaan untuk dicoba. |
| Klien | Penerima PDF. Tidak login. |

### User stories
| ID | User story |
|---|---|
| US-01 | Sebagai freelancer, saya ingin mendaftar dan login, supaya data tagihan saya terpisah dari pengguna lain. |
| US-02 | Sebagai freelancer, saya ingin menyimpan data klien, supaya tidak mengetik ulang setiap membuat invoice. |
| US-03 | Sebagai freelancer, saya ingin membuat invoice berisi beberapa layanan, supaya satu pekerjaan bisa ditagih rinci. |
| US-04 | Sebagai freelancer, saya ingin mengisi diskon dan pajak bila perlu, supaya totalnya dihitung otomatis. |
| US-05 | Sebagai freelancer, saya ingin mengunduh PDF, supaya bisa mengirimnya ke klien. |
| US-06 | Sebagai freelancer, saya ingin menandai invoice lunas, supaya tahu siapa yang belum bayar. |
| US-07 | Sebagai freelancer, saya ingin melihat invoice yang terlambat, supaya bisa segera menagih. |
| US-08 | Sebagai freelancer, saya ingin melihat ringkasan di dashboard, supaya tahu total uang yang masih ditunggu. |
| US-09 | Sebagai freelancer, saya ingin mengatur nama usaha, logo, dan cara pembayaran, supaya PDF terlihat profesional. |

---

## 3. Prioritas Fitur (MVP Scope)

### Wajib (Must-Have)
| No | Fitur | Selesai jika |
|---|---|---|
| F1 | Akun | Daftar, login, logout jalan. Data tiap pengguna terpisah. Akun demo tersedia. |
| F2 | Kelola klien | Tambah, lihat, ubah, hapus. Klien yang punya invoice tidak bisa dihapus. |
| F3 | Invoice & status | Buat, ubah, hapus, filter status, tandai lunas. Invoice lunas terkunci. |
| F4 | PDF & profil usaha | PDF berisi nama usaha, logo opsional, rincian, total, dan catatan pembayaran. |
| F5 | Dashboard | Total belum dibayar, total terlambat, pemasukan bulan ini, 5 invoice terbaru. |

### Aturan bisnis
- **Status:** database hanya menyimpan `unpaid` dan `paid`. **Overdue** dihitung saat tampil: `unpaid` dan tanggal jatuh tempo sebelum hari ini.
- **Urutan hitung:** subtotal → diskon (%) → pajak (%) dari nilai setelah diskon → total.
- **Total belum dibayar:** semua invoice `unpaid`, termasuk yang terlambat.
- **Pemasukan bulan ini:** invoice `paid` yang tanggal bayarnya di bulan berjalan.
- **Nomor invoice:** otomatis per pengguna (INV-0001, INV-0002, dan seterusnya).
- **Koreksi salah klik:** invoice lunas bisa dikembalikan lewat tombol *Mark as unpaid* dengan konfirmasi, lalu baru bisa diubah.

### Bagus Kalau Ada (Nice-to-Have)
1. **Kirim invoice lewat email** dengan lampiran PDF. Dikerjakan pertama jika masih ada waktu.
2. Duplikasi invoice.
3. Cari invoice berdasarkan nomor atau nama klien.
4. Ekspor daftar invoice ke CSV.
5. Demo online.

### Nanti Dulu (Out of Scope)
Payment gateway, cicilan atau DP, portal klien, banyak mata uang, invoice berulang, pengingat otomatis, tim atau banyak role.

---

## 4. User Flow & Daftar Halaman

### Alur utama
```mermaid
flowchart TD
    A[Register / Login] --> B[Isi Business Settings]
    B --> C[Tambah Client]
    C --> D[Buat Invoice]
    D --> E[Detail Invoice]
    E --> F[Unduh PDF dan kirim ke klien]
    F --> G{Sudah dibayar?}
    G -- Ya --> H[Mark as Paid]
    G -- Belum, lewat jatuh tempo --> I[Tampil sebagai Overdue]
    H --> J[Dashboard diperbarui]
    I --> J
```
Business Settings boleh dilewati. Nama pengguna dipakai sebagai nama usaha.

### Daftar halaman
| Halaman | Komponen utama |
|---|---|
| Register | Nama, email, password, konfirmasi password |
| Login | Email, password, tombol *Try demo account* |
| Dashboard | 3 kartu angka, tabel 5 invoice terbaru, tombol *New invoice* |
| Clients | Tabel klien, tombol tambah, ubah, hapus |
| Client form | Nama, email, perusahaan, alamat |
| Invoices | Tab *All / Unpaid / Overdue / Paid*, tabel, pagination |
| Invoice form | Pilih klien, tanggal terbit, jatuh tempo, baris layanan (tambah/hapus), diskon, pajak, catatan, total langsung terhitung |
| Invoice detail | Rincian, label status, tombol *Download PDF*, *Mark as paid*, *Edit*, *Delete* |
| Business settings | Nama usaha, alamat, logo, catatan pembayaran |

Semua halaman punya tampilan kosong yang jelas (contoh: "No invoices yet") dan nyaman dibuka di ponsel.

---

## 5. Rancangan Database Awal

Uang disimpan sebagai **bilangan bulat dalam sen** (USD 12.50 = 1250) supaya tidak ada selisih pembulatan.

### `users`
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint | PK |
| name, email, password | string | email unik |
| business_name | string, null | |
| business_address | text, null | |
| logo_path | string, null | |
| payment_notes | text, null | data rekaan untuk demo |
| next_invoice_number | unsigned int | default 1 |
| is_demo | boolean | default false |
| created_at, updated_at | timestamp | |

### `clients`
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint | PK |
| user_id | FK → users | |
| name | string | |
| email, company | string, null | |
| address | text, null | |
| created_at, updated_at | timestamp | |

### `invoices`
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint | PK |
| user_id | FK → users | |
| client_id | FK → clients | hapus dibatasi (restrict) |
| number | string | unik bersama user_id |
| issue_date, due_date | date | due_date ≥ issue_date |
| status | enum `unpaid`, `paid` | default unpaid |
| paid_at | timestamp, null | |
| discount_percent, tax_percent | decimal(5,2) | default 0 |
| subtotal, discount_amount, tax_amount, total | bigint | sen, dihitung di server |
| notes | text, null | |
| bill_to_name, bill_to_email, bill_to_address | string/text | salinan data klien |
| from_name, from_address, payment_notes | string/text | salinan profil usaha |
| created_at, updated_at | timestamp | |

Data klien dan profil usaha disalin ke invoice saat disimpan, supaya PDF lama tidak berubah ketika profil diperbarui.

### `invoice_items`
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint | PK |
| invoice_id | FK → invoices | ikut terhapus (cascade) |
| description | string | |
| quantity | decimal(8,2) | bisa berupa jam, mis. 1.5 |
| unit_price | bigint | sen |
| line_total | bigint | sen |

### Relasi
- `users` 1 — N `clients`
- `users` 1 — N `invoices`
- `clients` 1 — N `invoices`
- `invoices` 1 — N `invoice_items`

---

## 6. Edge Cases, Keamanan & Mitigasi Risiko

### Keamanan
| Risiko | Mitigasi |
|---|---|
| Ganti ID di URL untuk membuka data orang lain | Policy Laravel di setiap aksi, termasuk PDF. Query selalu lewat pengguna yang login. |
| Mengirim `client_id` milik orang lain | Validasi bahwa klien milik pengguna tersebut. |
| Total atau status diubah dari browser | Hitung ulang di server. Jangan terima total, user_id, atau status dari form. |
| CSRF dan XSS | Pakai `@csrf` dan `{{ }}`, hindari `{!! !!}`, juga di template PDF. |
| Unggahan logo berbahaya | Hanya JPG/PNG, maksimal 1 MB, nama file acak. SVG ditolak. |
| Tebak password | Batasi percobaan login. |
| Akun demo dirusak | Kunci ubah email dan password. Sediakan seeder untuk reset data. |
| Rahasia bocor di GitHub | `.env` tidak di-commit, `APP_DEBUG=false` saat online. |

### Kasus khusus
| Skenario | Penanganan |
|---|---|
| Invoice tanpa baris layanan | Ditolak, minimal satu. |
| Jumlah nol atau minus, harga minus | Ditolak. |
| Diskon di atas 100% atau pajak minus | Ditolak. |
| Jatuh tempo hari ini | Belum overdue. |
| Edit atau hapus invoice lunas lewat URL | Ditolak di server, bukan hanya tombolnya disembunyikan. |
| Dua invoice dibuat bersamaan | Ambil nomor di dalam transaksi dengan `lockForUpdate()`. |
| Invoice dihapus | Nomornya tidak dipakai ulang. |
| Klik *Save* dua kali | Tombol dinonaktifkan setelah diklik. |
| Deskripsi panjang atau banyak baris | Uji PDF dengan 30 baris. |
| Validasi gagal | Baris yang sudah diisi tidak hilang (`old()`). |
| Email gagal terkirim | Tampilkan pesan gagal, invoice tetap tersimpan. |

### Perhatian khusus saat coding
- **PDF:** pakai `barryvdh/laravel-dompdf`. Dukungan CSS-nya terbatas, jadi susun dengan tabel sederhana, bukan grid Bootstrap.
- **Login Bootstrap:** bisa memakai `laravel/ui`. Cek dulu kecocokannya dengan versi Laravel yang dipakai.
- **Tanggal:** tetapkan zona waktu aplikasi, karena memengaruhi status overdue dan pemasukan bulan ini.
- **Tes minimum:** hitungan total, pemisahan data antar pengguna, dan penguncian invoice lunas.

---

## Lampiran: Rencana 7 Hari
| Hari | Pekerjaan |
|---|---|
| 1 | Setup, database, akun |
| 2 | Kelola klien, profil usaha |
| 3–4 | Invoice, hitungan, status |
| 5 | PDF, dashboard |
| 6 | Seeder demo, tes, perbaikan tampilan ponsel |
| 7 | Screenshot, video, teks portofolio. Email jika sempat |