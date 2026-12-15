# DESIGN.md: Freelancer Invoice Manager (Concept)

Versi: draf 2 · 15 Desember 2026 · Pasangan dari `PRD.md` · Halaman login dan daftar mengikuti gambar referensi
Stack UI: Laravel Blade + Bootstrap 5, token ditulis sebagai CSS variable yang menimpa variabel Bootstrap.

---

# Lapisan 1: Token & Spesifikasi Teknis

```yaml
version: "1.0"
name: "Freelancer Invoice Manager"
description: >
  Aplikasi web tagihan untuk freelancer. Tampilan terang, lega, dan rapi,
  dengan sidebar navy di desktop dan menu bawah di ponsel.

colors:
  primary: "#0080FF"              # biru cerah: aksen, ikon, fokus
  primary-strong: "#0066CC"       # biru untuk elemen ber-teks (tombol, tautan)
  primary-strong-hover: "#0052A3"
  primary-soft: "#E5F2FF"         # latar ikon dan baris terpilih
  secondary: "#040957"            # navy: sidebar, judul, teks utama
  neutral: "#F1F1F1"              # latar halaman
  surface: "#FFFFFF"              # latar kartu, tabel, form
  on-primary: "#FFFFFF"
  on-secondary: "#FFFFFF"
  on-secondary-muted: "#C7CAEB"   # teks menu tidak aktif di atas navy
  text-muted: "#5B6078"           # teks pendukung
  border: "#DADCE6"
  success: "#166534"
  success-bg: "#DCFCE7"
  warning: "#92400E"
  warning-bg: "#FEF3C7"
  danger: "#B91C1C"
  danger-bg: "#FEE2E2"

typography:
  h1:
    fontFamily: "Inter, 'Segoe UI', system-ui, sans-serif"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 36px
  h2:
    fontFamily: "Inter, 'Segoe UI', system-ui, sans-serif"
    fontSize: 22px
    fontWeight: 600
    lineHeight: 30px
  h3:
    fontFamily: "Inter, 'Segoe UI', system-ui, sans-serif"
    fontSize: 18px
    fontWeight: 600
    lineHeight: 26px
  body:
    fontFamily: "Inter, 'Segoe UI', system-ui, sans-serif"
    fontSize: 16px
    fontWeight: 400
    lineHeight: 24px
  body-sm:
    fontFamily: "Inter, 'Segoe UI', system-ui, sans-serif"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 20px
  label:
    fontFamily: "Inter, 'Segoe UI', system-ui, sans-serif"
    fontSize: 14px
    fontWeight: 600
    lineHeight: 20px
  caption:
    fontFamily: "Inter, 'Segoe UI', system-ui, sans-serif"
    fontSize: 12px
    fontWeight: 500
    lineHeight: 16px
  stat:
    fontFamily: "Inter, 'Segoe UI', system-ui, sans-serif"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 36px

rounded:
  sm: 6px
  md: 8px
  lg: 12px
  pill: 999px

spacing:
  xs: 4px
  sm: 8px
  md: 16px
  lg: 24px
  xl: 32px
  2xl: 48px

# Kunci tambahan di luar daftar awal
elevation:
  flat: "none"
  card: "0 1px 2px rgba(4, 9, 87, 0.06)"
  overlay: "0 8px 24px rgba(4, 9, 87, 0.16)"
  focus-ring: "0 0 0 3px rgba(0, 128, 255, 0.35)"

layout:
  sidebar-width: 240px
  bottom-nav-height: 64px
  content-max-width: 1200px
  breakpoint-desktop: 992px       # di bawah ini: menu pindah ke bawah
  auth-panel-width: 50%           # panel ilustrasi di halaman login (desktop)
  auth-panel-mobile-height: 240px
  auth-form-max-width: 400px

components:
  button-primary:
    backgroundColor: "{colors.primary-strong}"
    textColor: "{colors.on-primary}"
    typography: "{typography.label}"
    rounded: "{rounded.md}"
    padding: "{spacing.sm} {spacing.md}"
  button-primary-hover:
    backgroundColor: "{colors.primary-strong-hover}"
    textColor: "{colors.on-primary}"
  button-secondary:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.primary-strong}"
    border: "1px solid {colors.primary-strong}"
    typography: "{typography.label}"
    rounded: "{rounded.md}"
    padding: "{spacing.sm} {spacing.md}"
  button-danger:
    backgroundColor: "{colors.danger}"
    textColor: "{colors.on-primary}"
    typography: "{typography.label}"
    rounded: "{rounded.md}"
    padding: "{spacing.sm} {spacing.md}"
  card:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.secondary}"
    border: "1px solid {colors.border}"
    rounded: "{rounded.lg}"
    padding: "{spacing.lg}"
    shadow: "{elevation.card}"
  stat-card:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.secondary}"
    border: "1px solid {colors.border}"
    rounded: "{rounded.lg}"
    padding: "{spacing.lg}"
    valueTypography: "{typography.stat}"
    labelTypography: "{typography.body-sm}"
    labelColor: "{colors.text-muted}"
  stat-icon:
    backgroundColor: "{colors.primary-soft}"
    textColor: "{colors.primary-strong}"
    rounded: "{rounded.md}"
    size: 44px
  sidebar:
    backgroundColor: "{colors.secondary}"
    textColor: "{colors.on-secondary}"
    width: "{layout.sidebar-width}"
    padding: "{spacing.lg} {spacing.md}"
  sidebar-nav-item:
    textColor: "{colors.on-secondary-muted}"
    typography: "{typography.label}"
    rounded: "{rounded.pill}"
    padding: "{spacing.sm} {spacing.md}"
  sidebar-nav-item-active:
    backgroundColor: "{colors.neutral}"
    textColor: "{colors.secondary}"
    typography: "{typography.label}"
    rounded: "{rounded.pill}"
  bottom-nav:
    backgroundColor: "{colors.surface}"
    border: "1px solid {colors.border}"
    height: "{layout.bottom-nav-height}"
  bottom-nav-item:
    textColor: "{colors.text-muted}"
    typography: "{typography.caption}"
  bottom-nav-item-active:
    textColor: "{colors.primary-strong}"
    typography: "{typography.caption}"
  topbar:
    backgroundColor: "{colors.neutral}"
    textColor: "{colors.secondary}"
    typography: "{typography.h2}"
    padding: "{spacing.md} {spacing.xl}"
  input:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.secondary}"
    border: "1px solid {colors.border}"
    typography: "{typography.body}"
    rounded: "{rounded.md}"
    padding: "{spacing.sm} {spacing.md}"
  input-focus:
    border: "1px solid {colors.primary}"
    shadow: "{elevation.focus-ring}"
  input-error:
    border: "1px solid {colors.danger}"
  table-header:
    backgroundColor: "{colors.neutral}"
    textColor: "{colors.text-muted}"
    typography: "{typography.caption}"
    padding: "{spacing.sm} {spacing.md}"
  table-row:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.secondary}"
    typography: "{typography.body-sm}"
    borderBottom: "1px solid {colors.border}"
    padding: "{spacing.sm} {spacing.md}"
  table-row-hover:
    backgroundColor: "{colors.primary-soft}"
  badge-paid:
    backgroundColor: "{colors.success-bg}"
    textColor: "{colors.success}"
    typography: "{typography.caption}"
    rounded: "{rounded.pill}"
    padding: "{spacing.xs} {spacing.sm}"
  badge-unpaid:
    backgroundColor: "{colors.warning-bg}"
    textColor: "{colors.warning}"
    typography: "{typography.caption}"
    rounded: "{rounded.pill}"
    padding: "{spacing.xs} {spacing.sm}"
  badge-overdue:
    backgroundColor: "{colors.danger-bg}"
    textColor: "{colors.danger}"
    typography: "{typography.caption}"
    rounded: "{rounded.pill}"
    padding: "{spacing.xs} {spacing.sm}"
  tab:
    textColor: "{colors.text-muted}"
    typography: "{typography.label}"
    padding: "{spacing.sm} {spacing.md}"
  tab-active:
    textColor: "{colors.primary-strong}"
    borderBottom: "2px solid {colors.primary-strong}"
  alert-success:
    backgroundColor: "{colors.success-bg}"
    textColor: "{colors.success}"
    rounded: "{rounded.md}"
    padding: "{spacing.md}"
  alert-error:
    backgroundColor: "{colors.danger-bg}"
    textColor: "{colors.danger}"
    rounded: "{rounded.md}"
    padding: "{spacing.md}"
  summary-card:
    backgroundColor: "{colors.surface}"
    border: "1px solid {colors.border}"
    rounded: "{rounded.lg}"
    padding: "{spacing.lg}"
    totalTypography: "{typography.stat}"
  empty-state:
    textColor: "{colors.text-muted}"
    typography: "{typography.body}"
    padding: "{spacing.2xl}"
  modal:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.secondary}"
    rounded: "{rounded.lg}"
    padding: "{spacing.lg}"
    shadow: "{elevation.overlay}"
  auth-panel:
    backgroundColor: "{colors.primary}"
    width: "{layout.auth-panel-width}"
    rounded: "0 {rounded.pill} {rounded.pill} 0"   # tepi dalam melengkung besar
    roundedMobile: "0 0 {rounded.pill} {rounded.pill}"
  auth-form:
    backgroundColor: "{colors.surface}"
    maxWidth: "{layout.auth-form-max-width}"
    padding: "{spacing.lg}"
    gap: "{spacing.lg}"
  auth-logo:
    textColor: "{colors.secondary}"
    typography: "{typography.h2}"
  auth-tagline:
    textColor: "{colors.text-muted}"
    typography: "{typography.body-sm}"
  input-line:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.secondary}"
    iconColor: "{colors.text-muted}"
    borderBottom: "1px solid {colors.text-muted}"
    typography: "{typography.body}"
    padding: "{spacing.sm} {spacing.xs}"
  input-line-focus:
    iconColor: "{colors.primary-strong}"
    borderBottom: "2px solid {colors.primary-strong}"
  input-line-error:
    borderBottom: "2px solid {colors.danger}"
  checkbox-remember:
    textColor: "{colors.text-muted}"
    typography: "{typography.body-sm}"
    accentColor: "{colors.primary-strong}"
  link:
    textColor: "{colors.primary-strong}"
    typography: "{typography.body-sm}"
    textDecoration: "underline"
  button-auth:
    backgroundColor: "{colors.primary-strong}"
    textColor: "{colors.on-primary}"
    typography: "{typography.label}"
    rounded: "{rounded.pill}"
    padding: "{spacing.sm} {spacing.lg}"
    width: "100%"
  button-auth-hover:
    backgroundColor: "{colors.primary-strong-hover}"
    textColor: "{colors.on-primary}"
  button-auth-icon:
    backgroundColor: "{colors.primary-soft}"
    textColor: "{colors.primary-strong}"
    rounded: "{rounded.pill}"
    size: 32px
  button-auth-secondary:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.primary-strong}"
    border: "1px solid {colors.primary-strong}"
    typography: "{typography.label}"
    rounded: "{rounded.pill}"
    padding: "{spacing.sm} {spacing.lg}"
    width: "100%"
  invoice-pdf:
    fontFamily: "'DejaVu Sans', Helvetica, Arial, sans-serif"
    textColor: "{colors.secondary}"
    accentColor: "{colors.primary-strong}"
    tableHeaderBackground: "{colors.neutral}"
    pageMargin: "40px"
```

---

# Lapisan 2: Panduan & Aturan Visual

## Overview

Tampilannya **terang, lega, dan tenang**, seperti aplikasi keuangan ringan. Kesan yang dikejar: pemilik usaha kecil bisa percaya dan langsung paham tanpa dilatih.

- **Tata letak desktop** mengikuti gambar referensi: sidebar navy di kiri (profil di atas, menu di tengah, *Logout* di bawah), bilah atas dengan judul halaman, lalu area isi berlatar abu-abu muda berisi kartu putih.
- **Tata letak ponsel:** sidebar berpindah menjadi menu di bagian bawah layar.
- **Halaman login dan daftar** punya tata letak sendiri tanpa sidebar: desktop dibagi dua (panel ilustrasi biru di kiri, formulir di kanan), ponsel satu kolom dengan ilustrasi di atas. Kolom isian bergaris bawah dan tombol berbentuk pil.
- **Kepadatan:** lega di dashboard dan form, agak rapat di tabel supaya banyak invoice terlihat sekaligus.
- **Hanya mode terang.** Tombol mode gelap dan ikon lonceng pada gambar referensi tidak dipakai.

## Colors

| Token | Nilai | Dipakai untuk |
|---|---|---|
| `primary` | #0080FF | Ikon, garis fokus, latar panel ilustrasi di halaman login. **Bukan** untuk latar tombol atau teks. |
| `primary-strong` | #0066CC | Latar tombol utama, tautan, tab aktif. Putih di atasnya cukup terbaca (sekitar 5,6 : 1). |
| `primary-strong-hover` | #0052A3 | Tombol utama saat disorot. |
| `primary-soft` | #E5F2FF | Latar ikon kartu angka, baris tabel saat disorot. |
| `secondary` | #040957 | Sidebar, judul, dan teks utama. |
| `neutral` | #F1F1F1 | Latar halaman, header tabel, item menu aktif. |
| `surface` | #FFFFFF | Kartu, tabel, form, modal. |
| `on-primary`, `on-secondary` | #FFFFFF | Teks di atas biru dan navy. |
| `on-secondary-muted` | #C7CAEB | Menu sidebar yang tidak aktif. |
| `text-muted` | #5B6078 | Label, keterangan, header tabel. |
| `border` | #DADCE6 | Garis kartu, tabel, dan input. |

**Warna status (tetap, jangan ditukar):**
| Status | Teks | Latar |
|---|---|---|
| Paid | `success` hijau tua | `success-bg` |
| Unpaid | `warning` cokelat kuning | `warning-bg` |
| Overdue | `danger` merah tua | `danger-bg` |

Status tidak boleh hanya dibedakan lewat warna: selalu ada teks "Paid", "Unpaid", atau "Overdue" di dalam badge.

**Kenapa ada `primary-strong`:** putih di atas #0080FF hanya sekitar 3,8 : 1, kurang untuk teks kecil. Jadi #0080FF dipakai untuk aksen, dan #0066CC untuk elemen yang memuat teks.

**Pemetaan ke Bootstrap:** deklarasikan token sebagai CSS variable di `:root` (contoh `--color-primary-strong`), lalu timpa variabel Bootstrap seperti `--bs-primary`, `--bs-body-bg`, `--bs-body-color`, `--bs-border-color`, dan `--bs-border-radius`. Jangan menulis kode warna langsung di file Blade.

## Typography

- **Font:** Inter (Google Fonts, bobot 400, 500, 600, 700), cadangan `Segoe UI` dan font sistem.
- **Hierarki:**

| Token | Ukuran / bobot | Dipakai untuk |
|---|---|---|
| `h1` | 28 / 700 | Judul halaman di desktop |
| `h2` | 22 / 600 | Judul bagian, salam di dashboard |
| `h3` | 18 / 600 | Judul kartu |
| `body` | 16 / 400 | Isi, teks input |
| `body-sm` | 14 / 400 | Isi tabel, label kartu angka |
| `label` | 14 / 600 | Tombol, label form, tab |
| `caption` | 12 / 500 | Header tabel, badge, label menu bawah |
| `stat` | 28 / 700 | Angka besar di dashboard dan total invoice |

- **Angka uang:** aktifkan angka sejajar (`font-variant-numeric: tabular-nums`) di tabel, dashboard, dan ringkasan, supaya digit di tiap baris lurus.
- **Format uang:** `$1,250.00`, rata kanan di tabel.
- **Judul** berwarna `secondary`, teks pendukung `text-muted`. Tidak ada teks kecil di bawah 12px.
- **Di ponsel**, `h1` mengecil jadi 24px.

## Layout

**Desktop (lebar 992px ke atas)**
- Sidebar tetap di kiri, lebar 240px. Isi halaman di kanannya, lebar maksimal 1200px.
- Bilah atas: judul halaman di kiri. Kolom pencarian di kanan hanya dipasang jika fitur pencarian sudah dibuat.
- Padding halaman 32px (`xl`). Jarak antar-bagian 24px (`lg`). Padding dalam kartu 24px (`lg`).
- **Dashboard:** baris pertama tiga kartu angka sama lebar (*Total Unpaid*, *Overdue*, *Paid This Month*), lalu kartu tabel *Recent Invoices* selebar penuh.
- **Form invoice:** dua kolom. Kiri berisi klien, tanggal, dan baris layanan. Kanan berisi `summary-card` (subtotal, diskon, pajak, total) yang menempel saat digulir.

**Ponsel dan tablet (di bawah 992px)**
- Sidebar hilang. Menu pindah ke `bottom-nav` setinggi 64px, menempel di dasar layar, berisi 4 item: **Dashboard, Invoices, Clients, Settings**.
- Tombol *Logout* dipindah ke halaman Settings.
- Padding halaman 16px. Beri ruang bawah setinggi menu ditambah 16px, plus area aman perangkat (`env(safe-area-inset-bottom)`), supaya isi tidak tertutup.
- Kartu angka tersusun ke bawah, satu kolom.
- Tabel digulir ke samping di dalam wadahnya sendiri. Kolom tanggal terbit disembunyikan, yang selalu tampil: nomor, klien, total, status.
- Form satu kolom. `summary-card` pindah ke bawah baris layanan.
- Area sentuh tombol dan item menu minimal 44px.

**Halaman login dan daftar (mengikuti gambar referensi)**
- **Desktop (992px ke atas):** layar dibagi dua. Kiri adalah `auth-panel` selebar 50%: latar biru `primary`, ilustrasi di tengah, tepi dalam melengkung besar. Kanan berlatar putih, formulir berada di tengah (lebar maksimal 400px).
- **Ponsel dan tablet (di bawah 992px):** satu kolom. Panel ilustrasi di atas (tinggi sekitar 240px, tepi bawah melengkung), disusul logo, kalimat sambutan, formulir, dan tombol selebar penuh. Padding samping 24px.
- **Urutan isi formulir Login (atas ke bawah):**
  1. Logo teks dan kalimat "Sign in to your account".
  2. Kolom *Email* dengan ikon amplop.
  3. Kolom *Password* dengan ikon gembok.
  4. Satu baris: kotak centang *Keep me signed in* di kiri, tautan *Forgot password?* di kanan.
  5. Tombol *SIGN IN*.
  6. Tombol *Try demo account* di bawahnya.
  7. Tautan kecil *Create an account*.
- **Halaman Register** memakai tata letak yang sama: Name, Email, Password, Confirm password, tombol *CREATE ACCOUNT*, dan tautan *Already have an account? Sign in*.
- Jarak antar-kolom isian 24px (`lg`). Tidak ada sidebar atau menu bawah di halaman ini.
- *Forgot password?* hanya ditampilkan jika fitur reset password dibuat. Fitur itu butuh email dan di luar MVP, jadi untuk sementara tautannya disembunyikan.

**Skala jarak:** hanya 4, 8, 16, 24, 32, dan 48px.

## Elevation & Depth

Kedalaman dibuat sangat tipis. Aturan:

| Tingkat | Dipakai untuk | Tampilan |
|---|---|---|
| Datar | Latar halaman, sidebar, tabel di dalam kartu, form, bottom-nav | Tanpa bayangan. Pemisah memakai garis `border` 1px. |
| Kartu | Kartu, kartu angka, ringkasan invoice | `elevation.card`, ditambah garis `border`. |
| Melayang | Modal, menu dropdown | `elevation.overlay`. |
| Fokus | Input dan tombol saat difokuskan | `elevation.focus-ring` (cincin biru). |

Tidak ada bayangan di dalam kartu, dan tidak ada kartu di dalam kartu yang diberi bayangan lagi.

## Shapes

| Token | Nilai | Dipakai untuk |
|---|---|---|
| `sm` | 6px | Elemen kecil: kotak centang, tag kecil |
| `md` | 8px | Tombol, input, ikon kartu, alert |
| `lg` | 12px | Kartu, modal, ringkasan invoice |
| `pill` | 999px | Badge status, item menu aktif, tombol di halaman login dan daftar |

- Satu keluarga sudut halus. Jangan mencampur sudut tajam (0px) dengan sudut bulat dalam satu layar.
- Elemen yang ditumpuk memakai radius yang sama atau lebih kecil dari pembungkusnya.
- Template PDF **tidak** memakai sudut bulat atau bayangan.
- Tombol berbentuk pil (`button-auth`) hanya di halaman login dan daftar. Di dalam aplikasi, tombol tetap memakai `md`.

## Components

**Tombol**
- `button-primary`: satu per layar sebagai aksi utama (*New invoice*, *Save*, *Download PDF*). `button-primary-hover` lebih gelap saat disorot.
- `button-secondary`: aksi pendukung (*Cancel*, *Edit*, *Add item*).
- `button-danger`: hanya untuk hapus, dan hanya di dalam modal konfirmasi.
- Tombol dinonaktifkan setelah diklik saat menyimpan, supaya tidak terkirim dua kali.

**Navigasi**
- `sidebar`: profil di atas (lingkaran inisial dengan latar `primary-soft`, nama usaha, email), empat menu (Dashboard, Invoices, Clients, Business Settings), *Logout* di dasar.
- `sidebar-nav-item-active`: pil berlatar `neutral`, teks navy, menempel ke tepi kanan sidebar sehingga menyatu dengan area isi seperti di gambar referensi. Item tidak aktif memakai `on-secondary-muted`.
- `bottom-nav`: pengganti sidebar di ponsel. Ikon dengan label `caption`. Item aktif berwarna `primary-strong`.

**Kartu**
- `card`: wadah umum untuk tabel, form, dan daftar.
- `stat-card`: ikon di kotak `stat-icon`, angka `stat`, label `body-sm` berwarna `text-muted`. Jumlahnya tiga di dashboard.
- `summary-card`: subtotal, diskon, pajak, lalu **Total** memakai `stat`. Angka dihitung ulang langsung saat baris diubah.

**Data**
- `table-header` dan `table-row`: header berlatar `neutral`, huruf `caption`. Baris dipisah garis tipis, saat disorot berlatar `table-row-hover`. Angka uang rata kanan.
- `badge-paid`, `badge-unpaid`, `badge-overdue`: pil kecil dengan teks status. Overdue ditampilkan sebagai Overdue walau di database tetap `unpaid`.
- `tab` dan `tab-active`: filter *All / Unpaid / Overdue / Paid* di atas tabel invoice. Tab aktif bergaris bawah `primary-strong`.

**Form dan umpan balik**
- `input`: label di atas kolom, pesan galat di bawahnya berwarna `danger`. `input-focus` memberi cincin biru, `input-error` memberi garis merah.
- Baris layanan: deskripsi, jumlah, harga, total baris (hanya dibaca), tombol hapus baris, dan satu tombol *Add item*.
- `alert-success` dan `alert-error`: muncul di atas isi halaman setelah aksi (contoh: "Invoice saved").
- `empty-state`: teks singkat dan satu tombol aksi, contoh "No invoices yet" dengan *Create invoice*.
- `modal`: konfirmasi hapus, dengan `button-danger` dan tombol batal. Di dalamnya disebutkan apa yang akan dihapus.

**Halaman login dan daftar**
- `auth-panel`: panel biru berisi ilustrasi. Di desktop menempel di kiri dengan tepi kanan melengkung, di ponsel menempel di atas dengan tepi bawah melengkung. Tidak berisi teks atau tombol.
- `auth-logo` dan `auth-tagline`: logo berupa teks nama aplikasi dengan ikon dokumen kecil (ganti jika nanti punya nama merek), diikuti kalimat singkat berwarna `text-muted`.
- `input-line`: kolom bergaris bawah dengan ikon di kiri (amplop untuk email, gembok untuk password). Saat fokus, garis menebal jadi 2px `primary-strong` dan ikon ikut berwarna. Saat galat, garis merah dengan pesan di bawahnya. Tetap pasang `<label>` untuk pembaca layar, jangan hanya mengandalkan placeholder.
- `checkbox-remember`: kotak centang *Keep me signed in*, memakai fitur "remember me" bawaan Laravel.
- `button-auth`: tombol pil selebar kolom. Lingkaran ikon panah masuk (`button-auth-icon`, latar `primary-soft`) di kiri, teks huruf besar di tengah. Hover memakai `button-auth-hover`. Dinonaktifkan setelah diklik.
- `button-auth-secondary`: tombol pil bergaris untuk *Try demo account*.
- `link`: tautan biru bergaris bawah untuk *Forgot password?* dan *Create an account*.
- **Ilustrasi:** buat sendiri (misalnya lembar invoice, koin, dan tanaman dalam SVG sederhana berwarna palet) atau pakai ilustrasi bebas lisensi. Jangan memakai ilustrasi atau logo dari gambar referensi.

**Template PDF (`invoice-pdf`)**
- Font `DejaVu Sans` (bawaan DomPDF), margin 40px, tata letak dengan tabel biasa (tanpa grid Bootstrap atau flexbox).
- Logo dan nama usaha di kiri atas, nomor dan tanggal di kanan atas, lalu data klien, tabel layanan, ringkasan total, dan catatan pembayaran.
- Memakai warna yang sama: judul navy, garis dan aksen `primary-strong`, header tabel `neutral`.

## Do's and Don'ts

**Do**
- Pakai token lewat CSS variable. Setiap warna, ukuran huruf, radius, dan jarak harus ada di daftar token.
- Pakai `primary-strong` untuk semua elemen biru yang memuat teks.
- Tampilkan nama status di setiap badge, tidak hanya warna.
- Beri satu `button-primary` per layar.
- Beri status fokus yang jelas di semua elemen yang bisa diklik.
- Pastikan semua halaman nyaman dibuka di lebar 360px.
- Uji PDF dengan banyak baris layanan.
- Sediakan `empty-state` di setiap daftar.
- Pakai tata letak yang sama untuk Login dan Register: dua panel di desktop, satu kolom di ponsel.

**Don't**
- Jangan menambah warna di luar palet. Kalau butuh warna baru, tambahkan dulu ke blok `colors`.
- Jangan memakai #0080FF sebagai latar tombol berteks atau sebagai warna teks kecil.
- Jangan memakai nilai jarak di luar skala (misalnya 10px atau 20px) dan radius di luar skala.
- Jangan memberi bayangan pada tabel, form, atau sidebar.
- Jangan mencampur sudut tajam dan bulat dalam satu layar.
- Jangan memakai lebih dari satu keluarga font di aplikasi (PDF boleh berbeda).
- Jangan menyembunyikan status Overdue di balik warna saja.
- Jangan menaruh menu di sidebar pada layar sempit, atau menu bawah pada layar lebar.
- Jangan menambah mode gelap, lonceng, atau grafik di MVP ini.
- Jangan memakai tombol pil atau kolom bergaris bawah di dalam aplikasi. Keduanya khusus halaman login dan daftar.
- Jangan memakai warna hijau pada ikon tombol login seperti gambar referensi. Palet tetap tidak berubah, ikonnya memakai `primary-soft`.
- Jangan menyalin ilustrasi atau logo dari gambar referensi.