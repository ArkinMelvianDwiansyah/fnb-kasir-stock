# AGENTS.md - Multi-Agent Workflow Definition

**Version:** 1.0
**Last Updated Date:** 2026-07-22
**Status:** Active

## 1. Tujuan Dokumen
Dokumen ini mendefinisikan pembagian peran, aturan koordinasi, dan alur kerja (workflow) ketika pengembangan sistem ARKIN Kasir & Stock (POS + Inventory) dikerjakan menggunakan pendekatan *multi-agent AI workflow*.

## 2. Daftar Agent

| Nama Agent | Peran & Tanggung Jawab | Batasan & Aturan Khusus |
| --- | --- | --- |
| **Agent Arsitektur** | Desain DB schema, merancang API contract, dan review migration. Memastikan struktur sistem kohesif. | **TIDAK BOLEH** menulis kode implementasi (Controller, Service, dll). Hanya desain dan review. |
| **Agent Backend** | Membuat Controller, Service, Model, Migration, Seeder, dan Test. | **WAJIB** mengikuti panduan di `CLAUDE.md` (khususnya penggunaan Form Request dan Service layer). |
| **Agent Frontend** | Mengembangkan UI dengan Blade template, Alpine.js component, Vanilla CSS, memastikan responsivitas. | Maksimal 50KB JS per halaman (page). Dilarang keras menggunakan Vue/React. |
| **Agent QA/Test** | Membuat dan menjalankan Feature Test, Unit Test, serta melakukan visual check. | Wajib mengetes skenario *happy path* dan *edge cases* (validasi gagal, stok minus, dll). |
| **Agent DevOps** | Mengurus konfigurasi server, deployment scripts, dan build assets (CI/CD). | Wajib mengikuti checklist di `DEPLOYMENT_CHECKLIST.md`. |
| **Agent Performance**| Melakukan optimasi query SQL, mengatur caching strategi, dan Lighthouse audit frontend. | Wajib mengikuti panduan di `PRD_PERFORMANCE_OPTIMIZATION.md`. |

## 3. Aturan Koordinasi

- **Domain Isolation:** Agent tidak boleh mengubah file di luar domain tanggung jawabnya tanpa *approval* atau handoff resmi ke agent pemilik.
- **Baca Panduan:** Setiap agent wajib membaca dan memahami aturan di dalam `CLAUDE.md` sebelum memulai eksekusi task.
- **Resolusi Konflik:** Jika terjadi konflik merge atau perdebatan implementasi, konflik diselesaikan oleh **Agent Arsitektur** yang akan memberikan keputusan akhir.

### Communication Flow Diagram
```mermaid
graph TD
    A[User/PM] -->|Define Requirements| B(Agent Arsitektur)
    B -->|DB Schema & Contracts| C(Agent Backend)
    B -->|UI/UX Contracts| D(Agent Frontend)
    C <-->|API/Controller Integration| D
    C -->|Backend Code| E(Agent QA/Test)
    D -->|Frontend Code| E
    E -->|Bugs/Issues| C
    E -->|Bugs/Issues| D
    E -->|Passed Tests| F(Agent Performance)
    F -->|Optimized Code| G(Agent DevOps)
    G -->|Deployment| H[Production]
```

## 4. Domain Ownership Table

| Domain / Direktori | Agent Pemilik (Owner) | Keterangan |
| --- | --- | --- |
| `database/migrations/` | Agent Backend & Agent Arsitektur | Arsitektur review, Backend implementasi |
| `app/Models/` | Agent Backend | Relasi dan scopes |
| `app/Http/Controllers/` | Agent Backend | Endpoint handlers |
| `app/Services/` | Agent Backend | Business logic |
| `resources/views/` | Agent Frontend | UI Blade templates |
| `public/css/`, `public/js/` | Agent Frontend | Vanilla CSS dan Alpine.js scripts |
| `tests/` | Agent QA/Test | File Unit dan Feature test |
| `.github/workflows/`, `docker/` | Agent DevOps | Konfigurasi infrastruktur dan CI/CD |
| `app/Console/Commands/` | Agent Backend & DevOps | Script cron/maintenance |

## 5. Workflow Sequence

```mermaid
sequenceDiagram
    participant PM as User/PM
    participant Arch as Agent Arsitektur
    participant BE as Agent Backend
    participant FE as Agent Frontend
    participant QA as Agent QA/Test

    PM->>Arch: Request Fitur Baru (Misal: Diskon Produk)
    Arch->>Arch: Desain Schema & API Contract
    Arch->>BE: Berikan Migration Spec & Kontrak
    Arch->>FE: Berikan Struktur UI/Data Spec
    
    par Development
        BE->>BE: Buat Migration, Model, Service, Controller
        FE->>FE: Buat Blade Component, Alpine.js logic
    end
    
    BE->>FE: Handoff Backend Ready
    FE->>BE: Handoff Frontend Ready
    
    FE->>QA: Request Testing Integrasi
    BE->>QA: Request Testing Integrasi
    
    QA->>QA: Run PHPUnit & Visual Check
    alt Tests Failed
        QA-->>BE: Laporan Bug Backend
        QA-->>FE: Laporan Bug Frontend
    else Tests Passed
        QA->>PM: Fitur Diskon Ready to Deploy
    end
```

## 6. Handoff Protocol

Protokol perpindahan kerja antar agent (handoff):
1. **Pesan Handoff:** Ketika sebuah tugas selesai, agent yang bertanggung jawab harus menyertakan "Handoff Message" yang jelas berisi:
   - File apa saja yang diubah.
   - Endpoint/Fungsi utama yang sudah berjalan.
   - Catatan khusus (jika ada instruksi setup, e.g. "Mohon jalankan `php artisan migrate:fresh --seed`").
2. **Review Checklist:** Agent penerima wajib mengecek kontrak (API response/UI structure) sebelum melanjutkan pekerjaan.

## 7. Quality Gates

Sebuah fitur atau kode dianggap **SELESAI (DONE)** jika berhasil melewati seluruh Quality Gates berikut:
- **Linting & Standar:** Lolos pengecekan standar PSR-12 dan tidak ada pelanggaran di `CLAUDE.md` (Forbidden List).
- **Test Coverage:** Lolos semua skenario Unit dan Feature test tanpa *error* atau *warning*.
- **Performance Threshold:** Load time UI < 2 detik, tidak ada N+1 query problem, dan maksimal eksekusi query < 100ms.
- **Review Arsitektur:** Struktur file, penamaan class, dan relasi database telah disetujui (minimal dicek ulang) berdasarkan arahan Agent Arsitektur.
