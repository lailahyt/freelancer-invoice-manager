# MOTION.md: Freelancer Invoice Manager (Concept)

Versi: draf 1 · 15 Desember 2026 · Pasangan dari `PRD.md` dan `DESIGN.md`
Stack: Laravel Blade + Bootstrap 5, CSS transition dan keyframe, JavaScript secukupnya, SVG inline buatan sendiri. Tanpa Lottie dan tanpa library animasi.

---

# Lapisan 1: Token & Spesifikasi Gerak

```yaml
version: "1.0"
name: "Freelancer Invoice Manager Motion"
description: >
  Gerak halus, tenang, dan cepat untuk aplikasi tagihan. Gerak terbanyak ada di
  ilustrasi halaman login. Dashboard dan umpan balik aksi bergerak sedang.
  Bagian lain hampir tanpa gerak.

durations:
  instant: 0ms
  fast: 150ms          # hover, tekan, fokus, keluar
  normal: 250ms        # alert, modal, baris form, kemunculan halaman
  slow: 400ms          # kartu dashboard, ilustrasi login masuk
  count-up: 600ms      # angka dashboard (batas tertinggi untuk gerak sekali jalan)
  ambient-short: 4000ms   # hanya untuk ilustrasi login
  ambient-medium: 5000ms
  ambient-long: 6500ms
  spinner: 700ms
  toast-visible: 4000ms   # lama alert sukses terlihat

easings:
  standard: "cubic-bezier(0.4, 0, 0.2, 1)"     # perubahan di tempat: warna, hover
  enter: "cubic-bezier(0, 0, 0.2, 1)"          # muncul: cepat di awal, melambat di akhir
  exit: "cubic-bezier(0.4, 0, 1, 1)"           # hilang: melambat di awal, cepat di akhir
  emphasis: "cubic-bezier(0.34, 1.56, 0.64, 1)" # pantulan kecil, hanya untuk badge status
  ambient: "ease-in-out"                       # gerak pelan bolak-balik
  linear: "linear"                             # hanya untuk spinner

distances:
  nudge: 4px
  float-sm: 6px
  float-md: 8px
  shift: 12px          # jarak geser saat muncul
  press-scale: 0.97
  badge-scale-from: 0.9

stagger:
  step-default: 60ms
  step-auth-form: 50ms
  max-total: 600ms     # durasi + jeda berurutan tidak boleh melewati ini

triggers:
  mount:
    event: "halaman selesai dimuat"
    repeat: "sekali per pemuatan halaman"
  hover:
    event: "pointerenter"
    media: "(hover: hover) and (pointer: fine)"   # tidak aktif di layar sentuh
  press:
    event: ":active"
  focus:
    event: ":focus-visible"
  submit:
    event: "form dikirim atau tombol unduh diklik"
  state-change:
    event: "kelas berubah (alert muncul, baris form ditambah atau dihapus, badge diperbarui)"
  ambient:
    event: "otomatis setelah ilustrasi login selesai masuk"
    repeat: "bolak-balik, hanya di halaman login dan daftar"
  scroll-view:
    used: false
    reason: "Aplikasi kerja, bukan landing page. Konten langsung tampil."

assets:
  css-transition:
    use: "hover, fokus, perubahan warna, tekan tombol"
    properties: ["transform", "opacity", "background-color", "color", "border-color"]
  css-keyframe:
    use: "kemunculan halaman, ilustrasi login, spinner, badge diperbarui"
  inline-svg:
    use: "ilustrasi login buatan sendiri, ikon"
    note: "Bagian ilustrasi dipisah per grup (id) supaya bisa digerakkan sendiri-sendiri."
  js-count-up:
    use: "angka di kartu dashboard"
    api: "requestAnimationFrame, satu loop untuk semua angka"
  js-class-toggle:
    use: "alert, baris form, tombol loading, badge, tombol jeda"
  lottie:
    used: false
  animation-library:
    used: false

motions:
  # Tingkat gerak: TINGGI (halaman login dan daftar)
  auth-illustration-entrance:
    trigger: "{triggers.mount}"
    target: "potongan ilustrasi (meja dan tokoh, tanaman kiri, tanaman kanan, benda melayang)"
    from: "opacity 0, translateY({distances.shift})"
    to: "opacity 1, translateY(0)"
    duration: "{durations.slow}"
    easing: "{easings.enter}"
    stagger: "{stagger.step-default}"
  auth-illustration-plant-left:
    trigger: "{triggers.ambient}"
    property: "rotate -2deg ke 2deg, titik putar di dasar pot"
    duration: "{durations.ambient-medium}"
    easing: "{easings.ambient}"
    repeat: "infinite alternate"
  auth-illustration-plant-right:
    trigger: "{triggers.ambient}"
    property: "rotate 2deg ke -2deg, titik putar di dasar pot"
    duration: "{durations.ambient-long}"
    easing: "{easings.ambient}"
    repeat: "infinite alternate"
  auth-illustration-coin:
    trigger: "{triggers.ambient}"
    property: "translateY 0 ke -{distances.float-md}"
    duration: "{durations.ambient-short}"
    easing: "{easings.ambient}"
    repeat: "infinite alternate"
  auth-illustration-paper:
    trigger: "{triggers.ambient}"
    property: "translateY 0 ke -{distances.float-sm}, rotate -1deg ke 1deg"
    duration: "{durations.ambient-long}"
    easing: "{easings.ambient}"
    repeat: "infinite alternate"
  ambient-pause:
    trigger: "klik tombol jeda di panel ilustrasi"
    effect: "animation-play-state: paused pada semua gerak ambient"
    duration: "{durations.instant}"
  auth-form-entrance:
    trigger: "{triggers.mount}"
    target: "logo, kalimat sambutan, kolom, baris centang, tombol, tautan"
    from: "opacity 0, translateY({distances.shift})"
    to: "opacity 1, translateY(0)"
    duration: "{durations.normal}"
    easing: "{easings.enter}"
    stagger: "{stagger.step-auth-form}"
  input-line-focus:
    trigger: "{triggers.focus}"
    property: "garis bawah melebar dari kiri (scaleX 0 ke 1)"
    duration: "{durations.normal}"
    easing: "{easings.enter}"
    exit-duration: "{durations.fast}"
    exit-easing: "{easings.exit}"
  button-auth-arrow:
    trigger: "{triggers.hover}"
    property: "ikon panah translateX 0 ke {distances.nudge}"
    duration: "{durations.fast}"
    easing: "{easings.standard}"

  # Tingkat gerak: SEDANG (dashboard)
  page-enter:
    trigger: "{triggers.mount}"
    target: "area isi halaman"
    property: "opacity 0 ke 1"
    duration: "{durations.normal}"
    easing: "{easings.enter}"
  dashboard-cards-enter:
    trigger: "{triggers.mount}"
    target: "tiga kartu angka, lalu kartu tabel Recent Invoices"
    from: "opacity 0, translateY({distances.shift})"
    to: "opacity 1, translateY(0)"
    duration: "{durations.slow}"
    easing: "{easings.enter}"
    stagger: "{stagger.step-default}"
    repeat: "sekali per sesi browser"
  stat-count-up:
    trigger: "{triggers.mount}"
    target: "angka di tiga kartu angka"
    property: "angka naik dari 0 ke nilai akhir"
    duration: "{durations.count-up}"
    easing: "{easings.enter}"
    repeat: "sekali per sesi browser"

  # Tingkat gerak: SEDANG (umpan balik aksi)
  button-loading:
    trigger: "{triggers.submit}"
    property: "tombol nonaktif, putaran loading muncul di dalam tombol"
    duration: "{durations.spinner}"
    easing: "{easings.linear}"
    repeat: "infinite sampai selesai"
  alert-toast:
    trigger: "{triggers.state-change}"
    enter: "opacity 0 ke 1, translateY(-{distances.shift}) ke 0"
    enter-duration: "{durations.normal}"
    enter-easing: "{easings.enter}"
    exit: "opacity 1 ke 0"
    exit-duration: "{durations.fast}"
    exit-easing: "{easings.exit}"
    auto-dismiss: "{durations.toast-visible}"
  status-badge-updated:
    trigger: "{triggers.mount}"
    target: "badge yang statusnya baru berubah"
    from: "scale({distances.badge-scale-from}), opacity 0.6"
    to: "scale(1), opacity 1"
    duration: "{durations.normal}"
    easing: "{easings.emphasis}"
    repeat: "sekali"
  item-row-add:
    trigger: "{triggers.state-change}"
    property: "opacity 0 ke 1, tinggi membuka (grid-template-rows 0fr ke 1fr)"
    duration: "{durations.normal}"
    easing: "{easings.enter}"
  item-row-remove:
    trigger: "{triggers.state-change}"
    property: "opacity 1 ke 0, tinggi menutup, lalu elemen dihapus"
    duration: "{durations.fast}"
    easing: "{easings.exit}"
  modal:
    trigger: "{triggers.state-change}"
    enter: "opacity 0 ke 1, translateY(-16px) ke 0; latar gelap memudar masuk"
    enter-duration: "{durations.normal}"
    enter-easing: "{easings.enter}"
    exit-duration: "{durations.fast}"
    exit-easing: "{easings.exit}"

  # Tingkat gerak: RENDAH (selebihnya)
  button-feedback:
    trigger: "{triggers.hover}"
    hover: "warna latar menjadi {colors.primary-strong-hover}"
    press: "scale({distances.press-scale})"
    duration: "{durations.fast}"
    easing: "{easings.standard}"
  table-row-hover:
    trigger: "{triggers.hover}"
    property: "background-color menjadi {colors.primary-soft}"
    duration: "{durations.fast}"
    easing: "{easings.standard}"
  nav-item-state:
    trigger: "{triggers.hover}"
    property: "warna teks dan latar item sidebar dan menu bawah"
    duration: "{durations.fast}"
    easing: "{easings.standard}"
```

---

# Lapisan 2: Panduan & Aturan Motion

## Overview

Gerak di proyek ini punya dua tugas: **memberi tahu pengguna apa yang sedang terjadi**, dan **membuat halaman login terasa hidup** sebagai kesan pertama di portofolio. Karena ini aplikasi tagihan, gerak tidak boleh menahan orang yang sedang bekerja atau membuat angka uang sulit dibaca.

Gerak dibagi tiga tingkat:

| Tingkat | Bagian | Bentuk gerak |
|---|---|---|
| **Tinggi** | Ilustrasi halaman login dan daftar | Masuk berurutan, lalu gerak pelan terus-menerus |
| **Sedang** | Dashboard, dan umpan balik aksi (loading, alert, badge status, baris form, modal) | Masuk atau berubah singkat, sekali jalan |
| **Rendah** | Navigasi, tabel, tombol, dan sisanya | Hanya perubahan warna dan efek tekan |

Tidak dipakai: animasi saat scroll, transisi antar-halaman, efek parallax, Lottie, dan library animasi.

## Motion Language & Feel

- **Karakter:** halus, tenang, dan cepat. Gerak ringan dan lembut, bukan tegas atau memantul.
- **Arah:** muncul dari bawah sedikit sambil memudar masuk (12px). Hilang lebih cepat daripada munculnya.
- **Kurva:** melambat di akhir (kurva `enter`). Pantulan kecil (`emphasis`) hanya dipakai di satu tempat: badge status yang baru berubah.
- **Jarak kecil:** geser 4 sampai 12px, melayang 6 sampai 8px. Tidak ada gerak lintas layar.
- **Kesan merek:** tenang dan bisa dipercaya, cocok dengan navy dan biru di `DESIGN.md`. Angka uang tidak boleh melompat, bergetar, atau memantul.
- **Aturan sebab-akibat:** setiap gerak punya pemicu (buka halaman, sorot, klik, ubah status). Satu-satunya gerak tanpa pemicu adalah ilustrasi login, dan itu hanya dekorasi.

## Timing & Easing

**Durasi**

| Token | Nilai | Dipakai untuk |
|---|---|---|
| `fast` | 150ms | Hover, tekan, fokus, semua gerak keluar, penutupan alert dan modal |
| `normal` | 250ms | Alert masuk, modal, baris form, kemunculan halaman, form login |
| `slow` | 400ms | Kartu dashboard, ilustrasi login masuk |
| `count-up` | 600ms | Angka dashboard naik. Batas tertinggi untuk gerak sekali jalan. |
| `ambient-*` | 4 sampai 6,5 detik | Gerak pelan ilustrasi login saja |
| `spinner` | 700ms per putaran | Loading di dalam tombol |

**Aturan durasi**
- Gerak sekali jalan tidak boleh lebih dari 600ms, termasuk jeda berurutan.
- Gerak keluar selalu sama cepat atau lebih cepat dari gerak masuk.
- Gerak di bawah 150ms terasa seperti kedipan, jadi jangan dipakai kecuali memang `instant`.

**Kurva**

| Token | Fungsi |
|---|---|
| `standard` | Perubahan di tempat: warna, hover, tekan |
| `enter` | Elemen muncul: cepat di awal, melambat di akhir |
| `exit` | Elemen hilang: mulai pelan, selesai cepat |
| `emphasis` | Pantulan kecil, hanya untuk badge status yang baru berubah |
| `ambient` | Gerak bolak-balik pelan pada ilustrasi |
| `linear` | Hanya untuk spinner |

**Contoh CSS variable** (tulis sekali di `:root`, jangan menulis angka langsung di komponen):
```css
:root {
  --motion-fast: 150ms;
  --motion-normal: 250ms;
  --motion-slow: 400ms;
  --ease-standard: cubic-bezier(0.4, 0, 0.2, 1);
  --ease-enter: cubic-bezier(0, 0, 0.2, 1);
  --ease-exit: cubic-bezier(0.4, 0, 1, 1);
  --ease-emphasis: cubic-bezier(0.34, 1.56, 0.64, 1);
}
```

## Scroll & Section Motion

- **Tidak ada animasi scroll.** Isi halaman langsung tampil saat digulir, karena orang membuka aplikasi ini untuk bekerja.
- **Pengganti: animasi saat halaman dibuka, sekali saja.**
  - Semua halaman aplikasi: area isi memudar masuk 250ms (`page-enter`).
  - **Dashboard:** tiga kartu angka lalu kartu tabel muncul berurutan (jeda 60ms, geser 12px, 400ms). Angka di kartu naik dari 0 ke nilai akhir dalam 600ms. Total urutannya sekitar 580ms.
  - **Login dan Register:** ilustrasi masuk berurutan (jeda 60ms), lalu formulir masuk berurutan (jeda 50ms, 250ms).
- **Sekali per sesi:** urutan dan hitung naik di dashboard hanya jalan saat dashboard pertama kali dibuka dalam satu sesi browser (simpan penanda di `sessionStorage`, dibungkus `try/catch`). Kunjungan berikutnya, termasuk tombol kembali, menampilkan dashboard langsung penuh dengan pudar 250ms saja.
- **Tidak ada jeda berurutan di tabel dan daftar.** Baris tabel muncul bersamaan, supaya tidak terasa lambat saat datanya banyak.
- Kartu `summary-card` di form invoice yang menempel saat digulir tidak punya gerak tambahan.

## Graphic & Asset Motion

**Ilustrasi halaman login (gerak terbanyak)**
- Format: **SVG inline buatan sendiri**, dipecah per grup (id) agar bisa digerakkan terpisah. Bukan Lottie, bukan GIF.
- Setelah masuk, empat bagian bergerak pelan dan terus-menerus:

| Bagian | Gerak | Durasi |
|---|---|---|
| Tanaman kiri | Bergoyang -2° ke 2°, titik putar di dasar pot | 5 detik |
| Tanaman kanan | Bergoyang berlawanan arah, 2° ke -2° | 6,5 detik |
| Koin | Melayang naik turun 8px | 4 detik |
| Lembar invoice | Melayang 6px sambil miring tipis ±1° | 6,5 detik |

- Durasi dibuat berbeda, dan dua bagian yang sama-sama 6,5 detik (tanaman kanan dan lembar invoice) diberi jeda awal yang berbeda, supaya gerakannya tidak serempak dan terasa wajar.
- Tokoh dan meja **diam**. Gerak hanya di sekeliling mereka, dan formulir di sebelahnya tetap diam supaya perhatian tertuju ke kolom isian.
- Gerak ini dimulai setelah animasi masuk selesai (jeda sekitar 600ms).
- Berhenti saat tab tidak terlihat (`document.hidden`), saat pengguna memencet tombol jeda, dan saat pengaturan "kurangi gerakan" aktif.
- Kalau SVG belum siap, pakai gambar statis. Yang tetap jalan hanya animasi masuk formulir.

**Angka dashboard (hitung naik)**
- Hanya di tiga kartu angka dan hanya sekali per sesi.
- Format `$1,250.00` dengan angka sejajar (`tabular-nums`, lihat `DESIGN.md`) supaya lebar angka tidak berubah-ubah selama menghitung.
- Nilai akhir selalu ada di DOM (`data-value` dan `aria-label`), jadi pembaca layar dan tangkapan layar tidak pernah melihat angka 0.
- Satu loop `requestAnimationFrame` untuk ketiga angka. Nilai uang disimpan dalam sen, dihitung naik dalam sen, lalu diformat.

**Ikon dan grafik lain**
- Ikon tidak bergerak, kecuali spinner dan panah di tombol login (geser 4px saat disorot).
- Tidak ada grafik atau bagan bergerak di MVP ini.

## Components & Interactions

| Komponen | Perilaku | Reset atau pembatalan |
|---|---|---|
| `button-feedback` | Sorot: warna latar menggelap (150ms). Tekan: mengecil ke 0,97. Fokus keyboard: cincin fokus langsung muncul tanpa jeda. | Lepas klik atau kursor keluar: kembali ke semula. Tombol nonaktif tidak punya efek sorot atau tekan. |
| `button-loading` (Save, Download PDF) | Setelah diklik, tombol nonaktif dan putaran muncul di dalam tombol. Lebar tombol dikunci agar tidak melompat. | Simpan: halaman dimuat ulang, atau galat validasi mengembalikan tombol. Unduh PDF: tombol aktif lagi setelah 2 detik atau saat `pageshow`, karena unduhan tidak punya tanda selesai. |
| `input-line-focus` | Garis bawah melebar dari kiri (250ms). Pesan galat memudar masuk 150ms. | Saat fokus pindah, garis menyempit (150ms). Tidak ada efek getar saat galat. |
| `button-auth-arrow` | Panah di tombol login bergeser 4px saat disorot. | Kembali saat kursor keluar. Tidak aktif di layar sentuh. |
| `table-row-hover` | Latar baris berubah ke `primary-soft` (150ms). | Kembali saat kursor keluar. Di layar sentuh tidak ada efek sorot. |
| `nav-item-state` | Warna item sidebar dan menu bawah berubah (150ms). Ikon tidak bergerak. | Mengikuti halaman aktif. |
| `alert-toast` | Turun 12px dari atas sambil memudar masuk (250ms). | **Sukses:** hilang sendiri setelah 4 detik (keluar 150ms). **Galat:** menetap sampai ditutup. Timer berhenti saat kursor atau fokus ada di alert. Hanya satu alert terlihat, yang terbaru menggantikan yang lama. |
| `status-badge-updated` | Setelah *Mark as paid* atau *Mark as unpaid*, halaman dimuat ulang dan badge yang baru berubah memantul kecil dari 0,9 ke 1 (250ms). Server menandainya dengan flash session (`is-updated`). | Kelas dilepas setelah animasi selesai. Tidak berulang saat halaman dimuat ulang lagi. |
| `item-row-add` dan `item-row-remove` | Baris layanan baru membuka dan memudar masuk (250ms). Saat dihapus, memudar keluar dan menutup (150ms), lalu elemen dihapus. | Tombol hapus diabaikan selama animasi berjalan. Minimal satu baris, jadi tombol hapus nonaktif jika tinggal satu. Fokus pindah ke kolom deskripsi baris baru, atau ke baris berikutnya setelah hapus. |
| `modal` (konfirmasi hapus) | Jendela turun 16px sambil memudar masuk, latar gelap memudar (250ms). | Keluar 150ms. Esc, klik latar, atau tombol batal menutupnya. Fokus kembali ke tombol yang membukanya. |
| Total di `summary-card` | Berubah **langsung tanpa animasi** saat baris diubah. | Angka uang yang sedang diedit harus selalu terbaca. |
| Pertama kali halaman login | Mengikuti `auth-illustration-entrance` dan `auth-form-entrance`. | Sekali per pemuatan halaman. |
| **Tombol jeda ilustrasi** | Tombol ikon kecil di sudut panel ilustrasi, menghentikan semua gerak ambient. Memakai `aria-pressed` dan label "Pause animation". | Klik lagi untuk melanjutkan. Pilihan tidak perlu disimpan. |

## Performance & Accessibility

**Performa**
- Animasikan hanya `transform` dan `opacity`. Perubahan warna (`color`, `background-color`, `border-color`) boleh untuk elemen kecil.
- **Satu pengecualian terkontrol:** `grid-template-rows` (0fr ke 1fr) untuk membuka dan menutup baris layanan di form. Hanya satu baris yang bergerak dan bukan di daftar panjang.
- Dilarang `transition: all`. Sebutkan properti yang dianimasikan.
- `will-change` hanya di empat grup SVG ilustrasi login, dan tidak dipasang di tempat lain.
- Tidak ada gerak berurutan di tabel atau daftar panjang.
- Tidak ada *scroll listener*. Tidak ada animasi yang membaca ukuran elemen berulang-ulang. Baca ukuran dulu, tulis kemudian, agar tidak memaksa tata letak dihitung ulang.
- Spinner dan tombol tidak boleh mengubah ukuran, supaya tata letak tidak bergeser.
- Target: lancar di ponsel kelas menengah. Periksa dengan tab *Performance* di DevTools, dan pastikan tidak ada pergeseran tata letak saat animasi masuk.

**Aksesibilitas**
- Hormati `prefers-reduced-motion: reduce`. Saat aktif:
  - Ilustrasi login diam (tampil statis, tanpa gerak ambient).
  - Semua animasi masuk, geser, dan skala dimatikan. Isi langsung tampil, atau paling jauh memudar 150ms.
  - Angka dashboard langsung menampilkan nilai akhir.
  - Spinner diganti teks "Saving…" pada tombol.
  - Perubahan warna (hover, status) tetap jalan, karena itu bukan gerak.
```css
@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.01ms !important;
    scroll-behavior: auto !important;
  }
}
```
- Gerak otomatis lebih dari 5 detik sebaiknya bisa dihentikan (pedoman WCAG 2.2.2). Karena itu ada tombol jeda di panel ilustrasi.
- Tidak ada kedipan lebih dari tiga kali per detik.
- Informasi tidak boleh hanya disampaikan lewat gerak. Perubahan status selalu disertai teks dan warna badge.
- Alert sukses memakai `role="status"`, alert galat memakai `role="alert"`. Tombol loading memakai `aria-busy="true"` dan teks "Saving…" tetap terbaca pembaca layar.
- Efek hover tidak boleh menjadi satu-satunya penanda. Layar sentuh memakai efek tekan.

## Do's and Don'ts

**Do**
- Pakai token durasi dan easing di atas. Tulis sebagai CSS variable.
- Beri gerak terbanyak di ilustrasi login, gerak sedang di dashboard dan umpan balik aksi, dan biarkan bagian lain nyaris diam.
- Jaga total urutan masuk di bawah 600ms.
- Buat gerak keluar sama cepat atau lebih cepat dari gerak masuk.
- Mainkan animasi masuk sekali saja, bukan setiap kali pengguna kembali ke halaman.
- Tampilkan nilai akhir angka di DOM sejak awal.
- Pasang `prefers-reduced-motion` dan tombol jeda sebelum menambah gerak baru.
- Tahan alert galat sampai ditutup pengguna.

**Don't**
- Jangan membuat animasi lebih dari 600ms (di luar gerak ambient login dan spinner).
- Jangan menggerakkan banyak elemen sekaligus. Maksimal empat gerak ambient di ilustrasi login dan tidak ada di halaman lain.
- Jangan membuat angka uang memantul, bergetar, atau naik turun di tempat yang sedang diedit.
- Jangan memakai animasi scroll, parallax, atau transisi antar-halaman.
- Jangan memakai Lottie atau library animasi untuk gerak yang bisa dibuat dengan CSS.
- Jangan menganimasikan `width`, `height`, `top`, atau `left`, kecuali pengecualian baris form yang sudah disebut.
- Jangan memakai `transition: all` atau `will-change` di sembarang elemen.
- Jangan mengabaikan `prefers-reduced-motion`.
- Jangan menyalin gerak atau ilustrasi dari gambar referensi. Buat sendiri.