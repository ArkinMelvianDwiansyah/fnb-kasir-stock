# Implementasi Cetak Struk Langsung (Hardware Print Integration)

Integrasi untuk mendukung pencetakan struk termal secara langsung ke hardware (tanpa pop-up print browser) menggunakan QZ Tray (untuk PC/Laptop) dan RawBT (untuk Android).

## Ringkasan Fitur
- **Database & Model**: Menambahkan kolom `receipt_print_method` (untuk memilih *default method*) dan `receipt_qz_printer_name` (opsional untuk menargetkan nama printer QZ tray tertentu) di tabel `stores`.
- **Pengaturan UI**: Menambahkan antarmuka pemilihan metode cetak di menu Pengaturan > Struk & Printer, lengkap dengan pesan instruksional/peringatan tentang instalasi QZ Tray / RawBT.
- **Backend API**: Membuat rute baru (`/transactions/{transaction}/raw-receipt`) yang merender data transaksi ke format teks mentah (ESC/POS style) dengan *padding* spasial yang rapi sesuai lebar kertas (58mm/80mm).
- **POS UI**: 
  - Mengintegrasikan CDN `qz-tray.js`.
  - Mengubah tampilan sukses transaksi: Tombol utama "Cetak Struk" kini dinamis mengikuti metode cetak bawaan toko.
  - Menambahkan _dropdown_ "Opsi Cetak Lain" yang memungkinkan kasir sewaktu-waktu mencetak dengan metode lain (misalnya Browser, QZ Tray, atau RawBT).
- **Transaction History**: Menambahkan tombol _dropdown_ di kolom Aksi pada halaman Riwayat Transaksi agar Admin juga bisa melakukan pencetakan ulang (*re-print*) menggunakan pilihan ketiga metode cetak tersebut.

## Cara Konfigurasi (Testing & Production)
1. Buka **Pengaturan > Struk & Printer** dan ubah metode cetak bawaan Anda (misalnya ke QZ Tray atau RawBT), lalu Simpan.
2. Jika menggunakan **QZ Tray** (Windows/Mac/Linux):
   - Install aplikasi [QZ Tray](https://qz.io/download/).
   - Biarkan kolom "Nama Printer QZ Tray" kosong jika ingin menggunakan _Default Printer_ di PC tersebut.
   - Atau, isi dengan nama printer persis sesuai di pengaturan Windows (misal: `POS-58` atau `Microsoft Print to PDF`).
3. Jika menggunakan **RawBT** (Android):
   - Kasir Android harus menginstall aplikasi RawBT dari Play Store.
   - Saat tombol cetak ditekan, sistem web memanggil *Intent URI* (`intent://`) yang akan otomatis membuka aplikasi RawBT untuk mencetak ke Bluetooth printer yang dikonfigurasi.
4. (Opsional untuk testing tanpa printer asli) Anda bisa mensimulasikan cetak dengan mengisi nama `Microsoft Print to PDF` pada kolom nama QZ, maka QZ akan memunculkan pop-up _Save as PDF_ milik Windows.

> **Note Keamanan QZ Tray:** Karena versi ini menggunakan QZ Tray *free/open source* tanpa sertifikat tersertifikasi, akan muncul pop-up peringatan dari QZ ("Untrusted website"). Cukup klik _"Remember this decision"_ dan _"Allow"_ sebanyak dua kali pada pemakaian pertama. Setelahnya tidak akan muncul lagi.
