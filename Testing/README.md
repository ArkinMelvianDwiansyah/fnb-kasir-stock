# Struktur Testing ARKIN

Sesuai dengan panduan PRD, folder ini menampung skenario, skrip, dan dokumentasi untuk keperluan *Testing*:

## 1. Database
Folder `Database/` berisi:
- `test_db.php`: Skrip PHP Native untuk menguji integritas seluruh Model, Relasi (Relationship), dan Tabel. Menjamin bahwa *Database Schema* berjalan lancar dan 100% OK.

## 2. Frontend
Folder `Frontend/` berisi:
- `PRD_VERIFIKASI_VISUAL.md`: Panduan (checklist) interaksi UI/UX dan Verifikasi Visual yang berpusat pada pengetesan fitur Frontend secara Manual (seperti kelancaran Modal, Form Edit, *Real-time Search*, *Lazy Loading*, dsb) yang telah diimplementasikan sebelumnya.