> ⚠️ SUPERSEDED (6 Des 2026). Dokumen arsip. Jangan dijadikan acuan implementasi. Sumber yang berlaku: docs/DECISION-REGISTER.md, docs/NUMBERING-SPEC.md, docs/ERD.md, docs/ARCHITECTURE.md.

# REQUIREMENT ANALYSIS
# Sistem Informasi Persuratan dan Arsip Digital Kemenhaj Kabupaten Tabanan

**Dibuat:** 19 November 2026  
**Versi:** 1.0  
**Status:** Draft — Menunggu Konfirmasi  
**Dasar Dokumen:** PRD v1.0, AGENTS.md  

---

## Daftar Isi

1. [Requirement Summary](#1-requirement-summary)
2. [Module Inventory](#2-module-inventory)
3. [Entity Inventory](#3-entity-inventory)
4. [Relationship Inventory](#4-relationship-inventory)
5. [Business Rules](#5-business-rules)
6. [Authorization Requirements](#6-authorization-requirements)
7. [Numbering Requirements](#7-numbering-requirements)
8. [File Management Requirements](#8-file-management-requirements)
9. [Unresolved Questions](#9-unresolved-questions)
10. [Assumptions](#10-assumptions)

---

## 1. Requirement Summary

### 1.1 Gambaran Sistem

SIPADU Kemenhaj Tabanan adalah sistem informasi persuratan dan arsip digital untuk Kementerian Agama Kabupaten Tabanan. Sistem menggantikan pencatatan berbasis spreadsheet dengan aplikasi web terpusat berbasis Laravel 12.

### 1.2 Fungsi Utama

| Fungsi | Deskripsi |
|--------|-----------|
| Manajemen Persuratan | Mencatat, membuat, dan mengelola enam kategori dokumen |
| Arsip Digital | Penyimpanan, pencarian, dan akses file dokumen |
| Sistem Nomor Surat | Dua mode: AUTO (sistem) dan MANUAL (operator), keduanya dengan validasi duplikat |
| Master Data | Pegawai, jabatan, unit, jenis surat, dan konfigurasi sistem |
| Authorization | RBAC berbasis role dan permission granular |
| Audit Trail | Pencatatan setiap aktivitas penting |
| Import Migrasi | Pemindahan data historis dari spreadsheet |

### 1.3 Batasan Teknis

- Backend: Laravel 12
- Database: MySQL/MariaDB
- Frontend: Blade + Bootstrap + Alpine.js
- File storage: Laravel Storage (lokal, server)
- PDF generation: Dompdf atau setara
- OS development: Windows + Laragon

### 1.4 Scope MVP

**Termasuk MVP:**  
Dashboard, Surat Masuk, Surat Keluar, Surat Tugas, SPD, SK/SE, Cuti, Arsip Digital, Master Data, Users/Roles/Permissions, Audit Log, Pengaturan, Sistem Nomor Surat, Upload File, Search/Filter, Export Dasar

**Tidak termasuk MVP:**  
Tanda tangan elektronik tersertifikasi, integrasi sistem nasional, WhatsApp otomatis, OCR massal, AI generator, approval multi-level kompleks, cloud storage eksternal, QR verification publik, mobile native

---

## 2. Module Inventory

### 2.1 Daftar Modul

| No | Modul | Kategori | Prioritas | Keterangan |
|----|-------|----------|-----------|------------|
| 1 | Dashboard | Core | P0 | Ringkasan dan statistik |
| 2 | Surat Masuk | Persuratan | P0 | Pencatatan surat diterima |
| 3 | Surat Keluar | Persuratan | P0 | Pembuatan surat dikirim |
| 4 | Surat Tugas | Persuratan | P0 | Surat penugasan pegawai |
| 5 | SPD | Persuratan | P0 | Surat Perjalanan Dinas |
| 6 | SK/SE | Persuratan | P0 | Surat Keputusan / Surat Edaran |
| 7 | Cuti | Persuratan | P0 | Permohonan cuti pegawai |
| 8 | Arsip Digital | Arsip | P0 | Pusat pencarian semua dokumen |
| 9 | Master Pegawai | Master Data | P0 | Data kepegawaian |
| 10 | Master Jabatan | Master Data | P0 | Daftar jabatan |
| 11 | Master Unit | Master Data | P0 | Daftar unit/bagian |
| 12 | Master Jenis Surat | Master Data | P0 | Klasifikasi jenis surat |
| 13 | Master Sifat Surat | Master Data | P0 | Daftar sifat surat |
| 14 | Master Penandatangan | Master Data | P0 | Pejabat penandatangan |
| 15 | Aturan Nomor | Master Data | P0 | Konfigurasi numbering rules |
| 16 | Template Surat | Master Data | P1 | Template dokumen |
| 17 | Pengguna | Administrasi | P0 | Manajemen akun |
| 18 | Role & Permission | Administrasi | P0 | Hak akses |
| 19 | Pengaturan Instansi | Administrasi | P0 | Konfigurasi sistem |
| 20 | Audit Log | Administrasi | P0 | Riwayat aktivitas |
| 21 | Generator Surat | Generator | P1 | Pembuatan dokumen dari template |
| 22 | Import Excel | Migrasi | P1 | Import data historis |
| 23 | Export Data | Arsip | P0 | Export data ke Excel/PDF |

### 2.2 Hierarki Navigasi

```
Dashboard
├── Persuratan
│   ├── Surat Masuk
│   ├── Surat Keluar
│   ├── Surat Tugas
│   ├── SPD
│   ├── SK/SE
│   └── Cuti
├── Arsip Digital
├── Master Data
│   ├── Pegawai
│   ├── Jabatan
│   ├── Unit/Bagian
│   ├── Jenis Surat
│   ├── Sifat Surat
│   ├── Penandatangan
│   ├── Aturan Nomor
│   └── Template Surat
└── Administrasi
    ├── Pengguna
    ├── Role & Permission
    ├── Pengaturan Instansi
    └── Audit Log
```

---

## 3. Entity Inventory

### 3.1 Core Entities

#### users

Akun pengguna sistem.

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| name | varchar | NOT NULL | |
| email | varchar | UNIQUE, NOT NULL | |
| password | varchar | NOT NULL | Bcrypt hash |
| employee_id | bigint | FK nullable | Relasi ke pegawai jika ada |
| is_active | boolean | DEFAULT true | |
| last_login_at | timestamp | nullable | |
| created_at | timestamp | | |
| updated_at | timestamp | | |
| deleted_at | timestamp | nullable | Soft delete |

**Catatan:** Kolom `username` belum disebutkan di PRD. Diasumsikan login menggunakan email. *(Lihat [Q-01](#unresolved-questions))*

#### roles

Role/peran pengguna.

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| name | varchar | UNIQUE | Nama unik role |
| display_name | varchar | | Label tampilan |
| description | text | nullable | |
| created_at | timestamp | | |
| updated_at | timestamp | | |

Role baseline: `administrator`, `operator`, `pimpinan`, `viewer`

#### permissions

Daftar hak akses.

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| name | varchar | UNIQUE | Slug permission |
| display_name | varchar | | Label tampilan |
| module | varchar | | Kelompok modul |
| description | text | nullable | |
| created_at | timestamp | | |
| updated_at | timestamp | | |

Contoh permission dari PRD:
```
documents.view, documents.create, documents.update, documents.delete
documents.upload, documents.export
letters.incoming.view, letters.incoming.create, letters.incoming.update
letters.outgoing.view, letters.outgoing.create, letters.outgoing.update
numbering.manage, employees.manage, templates.manage, users.manage, audit.view
```

#### role_user *(pivot)*

| Field | Tipe | Constraint |
|-------|------|------------|
| role_id | bigint | FK |
| user_id | bigint | FK |

#### permission_role *(pivot)*

| Field | Tipe | Constraint |
|-------|------|------------|
| permission_id | bigint | FK |
| role_id | bigint | FK |

---

### 3.2 Master Data Entities

#### employees

Data kepegawaian.

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| employee_number | varchar | UNIQUE nullable | NIP/NIK |
| name | varchar | NOT NULL | |
| position_id | bigint | FK nullable | Jabatan saat ini |
| rank | varchar | nullable | Pangkat |
| grade | varchar | nullable | Golongan |
| unit_id | bigint | FK nullable | Unit/bagian |
| is_active | boolean | DEFAULT true | |
| created_at | timestamp | | |
| updated_at | timestamp | | |
| deleted_at | timestamp | nullable | Soft delete |

**Catatan:** PRD menyebut "NIP/NIK bila diperlukan" — kolom bersifat opsional. *(Lihat [Q-02](#unresolved-questions))*

#### positions

Daftar jabatan.

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| name | varchar | NOT NULL | Nama jabatan |
| unit_id | bigint | FK nullable | Unit terkait |
| is_active | boolean | DEFAULT true | |
| created_at | timestamp | | |
| updated_at | timestamp | | |

#### units

Daftar unit/bagian.

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| name | varchar | NOT NULL | Nama unit |
| code | varchar | UNIQUE nullable | Kode unit |
| is_active | boolean | DEFAULT true | |
| created_at | timestamp | | |
| updated_at | timestamp | | |

#### letter_types

Jenis-jenis surat.

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| name | varchar | NOT NULL | Nama jenis |
| code | varchar | UNIQUE nullable | Kode jenis |
| category | enum | NOT NULL | Kategori dokumen |
| is_active | boolean | DEFAULT true | |
| created_at | timestamp | | |
| updated_at | timestamp | | |

Nilai `category`: `outgoing_letter`, `incoming_letter`, `assignment_letter`, `travel_order`, `decree`, `leave_request`

#### letter_natures *(sifat surat)*

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| name | varchar | NOT NULL | Contoh: Biasa, Penting, Rahasia |
| code | varchar | UNIQUE nullable | |
| is_active | boolean | DEFAULT true | |
| created_at | timestamp | | |
| updated_at | timestamp | | |

**Catatan:** PRD menyatakan daftar sifat surat harus dikonfigurasi sesuai instansi. Belum ada daftar resmi. *(Lihat [Q-03](#unresolved-questions))*

#### signatories *(penandatangan)*

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| name | varchar | NOT NULL | |
| position_name | varchar | NOT NULL | Nama jabatan |
| employee_number | varchar | nullable | NIP |
| is_active | boolean | DEFAULT true | |
| created_at | timestamp | | |
| updated_at | timestamp | | |

**Catatan:** PRD menyebut kolom `tanda_tangan jika nanti diperlukan` — tidak termasuk MVP.

---

### 3.3 Numbering Entities

#### numbering_rules

Aturan pembentukan nomor surat otomatis.

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| name | varchar | NOT NULL | Nama rule |
| document_category | varchar | NOT NULL | Kategori dokumen target |
| prefix | varchar | nullable | Prefix statis |
| pattern | varchar | NOT NULL | Pola nomor, misal: `S-{sequence}/Kw.17/{year}` |
| current_sequence | integer | DEFAULT 0 | Sequence terakhir |
| start_sequence | integer | DEFAULT 1 | Nomor awal |
| padding | integer | DEFAULT 2 | Panjang padding angka |
| reset_period | enum | NOT NULL | `never`, `yearly`, `monthly` |
| year | year | nullable | Tahun berlaku |
| is_active | boolean | DEFAULT true | |
| notes | text | nullable | Keterangan |
| created_at | timestamp | | |
| updated_at | timestamp | | |

**Catatan:** `current_sequence` harus diincrement dengan mekanisme atomic/locking untuk mencegah race condition. *(Lihat [BR-002](#business-rules))*

---

### 3.4 Document Entities

#### documents *(dokumen induk)*

Tabel pusat semua dokumen.

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| document_type | varchar | NOT NULL | Kategori: `outgoing_letter`, `incoming_letter`, dll |
| documentable_type | varchar | nullable | Polymorphic type |
| documentable_id | bigint | nullable | Polymorphic ID |
| numbering_mode | enum | NOT NULL | `auto`, `manual` |
| numbering_rule_id | bigint | FK nullable | Rule yang digunakan (jika auto) |
| letter_number | varchar | nullable | Nomor surat akhir |
| sequence_number | integer | nullable | Sequence yang digunakan |
| document_date | date | NOT NULL | Tanggal dokumen |
| letter_type_id | bigint | FK nullable | Jenis surat |
| letter_nature_id | bigint | FK nullable | Sifat surat |
| subject | varchar | nullable | Perihal |
| status | enum | NOT NULL | Status dokumen |
| created_by | bigint | FK | User pembuat |
| updated_by | bigint | FK nullable | User pengubah terakhir |
| created_at | timestamp | | |
| updated_at | timestamp | | |
| deleted_at | timestamp | nullable | Soft delete |

Nilai `status`: `draft`, `belum_lengkap`, `lengkap`, `final`, `salah_nomor`, `batal`

**Catatan arsitektur:** PRD menawarkan dua pilihan pendekatan polimorfik atau FK eksplisit. Pilihan akhir harus ditentukan pada fase desain teknis. *(Lihat [Q-04](#unresolved-questions))*

#### document_files

File yang terlampir pada dokumen.

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| document_id | bigint | FK NOT NULL | |
| original_name | varchar | NOT NULL | Nama file asli |
| stored_name | varchar | NOT NULL | Nama file di storage |
| path | varchar | NOT NULL | Storage path/key |
| mime_type | varchar | NOT NULL | |
| size | integer | NOT NULL | Bytes |
| hash | varchar | NOT NULL | SHA256 atau MD5 |
| version | integer | DEFAULT 1 | |
| status | varchar | DEFAULT 'active' | |
| uploaded_by | bigint | FK NOT NULL | |
| created_at | timestamp | | |
| updated_at | timestamp | | |

#### document_logs *(audit per dokumen)*

Riwayat perubahan pada setiap dokumen.

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| document_id | bigint | FK NOT NULL | |
| user_id | bigint | FK nullable | |
| action | varchar | NOT NULL | |
| old_values | json | nullable | |
| new_values | json | nullable | |
| notes | text | nullable | |
| created_at | timestamp | | |

---

### 3.5 Specialized Document Entities

#### incoming_letters *(Surat Masuk)*

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| document_id | bigint | FK UNIQUE | |
| letter_number | varchar | NOT NULL | Nomor dari pengirim eksternal |
| received_date | date | NOT NULL | Tanggal diterima |
| origin | varchar | NOT NULL | Asal surat |
| created_at | timestamp | | |
| updated_at | timestamp | | |

**Catatan:** `letter_number` di sini adalah nomor eksternal dari pengirim, BUKAN nomor internal sistem.

#### outgoing_letters *(Surat Keluar)*

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| document_id | bigint | FK UNIQUE | |
| recipient | varchar | NOT NULL | Tujuan surat |
| composer_id | bigint | FK nullable | Penyusun (relasi ke employees) |
| created_at | timestamp | | |
| updated_at | timestamp | | |

#### travel_orders *(SPD)*

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| document_id | bigint | FK UNIQUE | |
| employee_id | bigint | FK NOT NULL | Pegawai yang berdinas |
| rank_snapshot | varchar | nullable | Snapshot pangkat saat SPD dibuat |
| grade_snapshot | varchar | nullable | Snapshot golongan saat SPD dibuat |
| position_snapshot | varchar | nullable | Snapshot jabatan saat SPD dibuat |
| departure_date | date | NOT NULL | Tanggal berangkat |
| return_date | date | NOT NULL | Tanggal kembali |
| destination | varchar | NOT NULL | Tujuan perjalanan |
| purpose | text | NOT NULL | Maksud tujuan |
| composer_id | bigint | FK nullable | Penyusun |
| created_at | timestamp | | |
| updated_at | timestamp | | |

**Catatan:** Kolom `*_snapshot` diperlukan karena PRD menyebut operator perlu mengambil data dari master pegawai, namun data jabatan/pangkat bisa berubah seiring waktu. Snapshot menjaga konsistensi historis.

#### assignment_letters *(Surat Tugas)*

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| document_id | bigint | FK UNIQUE | |
| activity_purpose | text | NOT NULL | Tujuan kegiatan |
| destination | varchar | NOT NULL | Tujuan tempat |
| composer_id | bigint | FK nullable | Penyusun |
| created_at | timestamp | | |
| updated_at | timestamp | | |

**Catatan:** PRD Surat Tugas tidak menyebut field `nama_pegawai` secara eksplisit di form, padahal secara logis ada pegawai yang ditugaskan. *(Lihat [Q-05](#unresolved-questions))*

#### decrees *(SK/SE)*

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| document_id | bigint | FK UNIQUE | |
| decree_type | enum | NOT NULL | `SK`, `SE` |
| composer_id | bigint | FK nullable | Penyusun |
| created_at | timestamp | | |
| updated_at | timestamp | | |

**Catatan:** PRD menyebut `Jenis Surat` untuk membedakan SK dan SE, namun juga menyebut daftar jenis dapat dikembangkan melalui master data. *(Lihat [Q-06](#unresolved-questions))*

#### leave_requests *(Cuti)*

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| document_id | bigint | FK UNIQUE | |
| employee_id | bigint | FK NOT NULL | Pegawai yang cuti |
| position_snapshot | varchar | nullable | Snapshot jabatan saat pengajuan |
| leave_type | varchar | NOT NULL | Jenis cuti |
| duration_days | integer | nullable | Lama cuti (hari) |
| start_date | date | NOT NULL | Tanggal mulai cuti |
| end_date | date | NOT NULL | Tanggal akhir cuti |
| created_at | timestamp | | |
| updated_at | timestamp | | |

**Catatan:** PRD menyatakan aturan perhitungan `duration_days` (hari kalender vs hari kerja) BELUM ditetapkan. *(Lihat [Q-07](#unresolved-questions))*

#### dispositions *(Disposisi Surat Masuk)*

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| incoming_letter_id | bigint | FK NOT NULL | |
| recipient_id | bigint | FK nullable | Penerima disposisi (relasi ke employees/users) |
| recipient_name | varchar | nullable | Nama penerima jika tidak terdaftar |
| instruction | text | NOT NULL | Isi instruksi disposisi |
| disposition_date | date | NOT NULL | Tanggal disposisi |
| status | varchar | NOT NULL | Status disposisi |
| notes | text | nullable | Catatan |
| created_at | timestamp | | |
| updated_at | timestamp | | |

**Catatan:** PRD menyebut disposisi masih tahap awal dan sederhana. Status disposisi dan apakah penerima harus user terdaftar belum ditetapkan. *(Lihat [Q-08](#unresolved-questions))*

---

### 3.6 System Entities

#### audit_logs

Riwayat aktivitas sistem (append-only).

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| user_id | bigint | FK nullable | null jika sistem |
| action | varchar | NOT NULL | Tipe aksi |
| module | varchar | NOT NULL | Modul terkait |
| record_type | varchar | nullable | Model/tipe record |
| record_id | bigint | nullable | ID record terkait |
| old_values | json | nullable | Nilai sebelum perubahan |
| new_values | json | nullable | Nilai setelah perubahan |
| ip_address | varchar | nullable | |
| user_agent | text | nullable | |
| created_at | timestamp | | |

**Catatan:** Tidak ada `updated_at` atau `deleted_at` — log harus append-only dan tidak boleh diubah oleh operator biasa.

#### settings *(pengaturan instansi)*

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| key | varchar | UNIQUE NOT NULL | Kunci konfigurasi |
| value | text | nullable | Nilai |
| type | varchar | DEFAULT 'string' | string, integer, boolean, json |
| group | varchar | nullable | Kelompok setting |
| description | text | nullable | |
| created_at | timestamp | | |
| updated_at | timestamp | | |

#### letter_templates *(template surat)*

| Field | Tipe | Constraint | Keterangan |
|-------|------|------------|------------|
| id | bigint | PK | |
| name | varchar | NOT NULL | Nama template |
| letter_type_id | bigint | FK nullable | Jenis surat terkait |
| category | varchar | NOT NULL | Kategori dokumen |
| body | longtext | NOT NULL | Isi template (HTML/markdown) |
| version | integer | DEFAULT 1 | |
| is_active | boolean | DEFAULT true | |
| created_by | bigint | FK | |
| created_at | timestamp | | |
| updated_at | timestamp | | |

---

## 4. Relationship Inventory

### 4.1 Relasi Utama

```
users (1) ─── (n) documents           [created_by / updated_by]
users (n) ─── (n) roles               [pivot: role_user]
roles (n) ─── (n) permissions         [pivot: permission_role]
users (1) ─── (0..1) employees        [optional link]

employees (1) ─── (n) travel_orders
employees (1) ─── (n) leave_requests
employees (n) ─── (1) positions
employees (n) ─── (1) units

positions (n) ─── (1) units

documents (1) ─── (n) document_files
documents (1) ─── (n) document_logs
documents (1) ─── (0..1) incoming_letters
documents (1) ─── (0..1) outgoing_letters
documents (1) ─── (0..1) travel_orders
documents (1) ─── (0..1) assignment_letters
documents (1) ─── (0..1) decrees
documents (1) ─── (0..1) leave_requests
documents (n) ─── (1) letter_types
documents (n) ─── (0..1) numbering_rules

incoming_letters (1) ─── (n) dispositions

letter_types (1) ─── (n) numbering_rules
letter_types (1) ─── (n) letter_templates
```

### 4.2 Catatan Relasi

| Relasi | Catatan |
|--------|---------|
| `documents` ↔ specialized tables | PRD menawarkan pendekatan polymorphic (`documentable_type/id`) atau FK eksplisit. Keduanya valid; keputusan akhir di fase ERD. |
| `users` ↔ `employees` | Tidak semua user adalah pegawai (admin IT bisa jadi user tanpa data pegawai). Relasi opsional. |
| `dispositions.recipient_id` | Belum jelas apakah penerima disposisi harus user terdaftar atau cukup nama bebas. |
| `assignment_letters` ↔ `employees` | Belum ada field eksplisit pegawai di Surat Tugas pada PRD. Perlu konfirmasi. |
| `outgoing_letters.composer_id` | "Penyusun" di PRD bisa jadi user atau pegawai — perlu klarifikasi. |

---

## 5. Business Rules

### BR-001 — Nomor Surat Unik

Nomor surat tidak boleh duplikat. Scope uniqueness minimum: `kategori + nomor + tahun/rule`.

**Dampak DB:** Unique constraint pada kolom `letter_number` perlu scope yang tepat.  
**Status:** Scope excat belum dikonfirmasi. *(Lihat [Q-09](#unresolved-questions))*

### BR-002 — Auto Numbering

Nomor otomatis hanya boleh dibuat oleh sistem menggunakan `numbering_rules`. Implementasi harus menggunakan database transaction + locking/atomic increment untuk mencegah race condition.

**Dampak DB:** `current_sequence` pada `numbering_rules` harus diupdate secara atomic.  
**Implementasi:** `SELECT ... FOR UPDATE` atau `atomic increment` di dalam transaction.

### BR-003 — Manual Numbering

Nomor manual diinput operator tetapi tetap harus lolos validasi duplikat.

**Dampak DB:** Validasi unique sebelum `INSERT`.

### BR-004 — Surat Masuk Tanpa Auto Number

Surat masuk menggunakan nomor eksternal dari pengirim. Sistem TIDAK membuat nomor internal untuk surat masuk.

**Pengecualian:** Jika user/instansi secara eksplisit membutuhkan nomor registrasi internal di kemudian hari, hal ini harus dikonfirmasi ulang.

### BR-005 — Data Pegawai dari Master

Data jabatan, pangkat, golongan harus diambil dari master `employees`, bukan diketik bebas.

Operator dapat melakukan override hanya jika memiliki permission khusus (untuk data historis).

**Dampak DB:** SPD dan Cuti menggunakan `employee_id` sebagai FK ke master. Snapshot disimpan agar data historis tidak berubah jika master pegawai diperbarui.

### BR-006 — File Harus Terkait Dokumen

Setiap file harus memiliki `document_id`. File yatim (tanpa dokumen) tidak diizinkan.

### BR-007 — Audit Log Wajib

Aktivitas berikut harus tercatat di `audit_logs`: login, logout, create, update, delete, upload, download, perubahan status, perubahan nomor, generate surat, perubahan master data, perubahan permission.

### BR-008 — Soft Delete

Penghapusan dokumen dan data master menggunakan soft delete. Audit log tidak boleh dihapus.

### BR-009 — Dokumen Final Terlindungi

Dokumen berstatus `final` tidak dapat diedit tanpa permission khusus atau mekanisme revisi.

### BR-010 — Duplikat Nomor Harus Ditolak di Level DB

Validasi duplikat tidak cukup di application layer saja. Harus ada unique constraint di database sebagai lapisan terakhir.

**Dampak DB:** Unique index yang tepat sesuai scope yang disepakati.

### BR-011 — Import Excel Melalui Staging

Data historis dari spreadsheet harus melewati: mapping → normalisasi → validasi → staging → review error → commit. Import langsung tanpa validasi dilarang.

### BR-012 — Override Data Pegawai di SPD

PRD menyebutkan operator boleh mengubah data jabatan/pangkat/golongan pada SPD "untuk kondisi historis". Ini membutuhkan permission khusus dan harus dicatat di audit log.

---

## 6. Authorization Requirements

### 6.1 Role Baseline

| Role | Level Akses | Keterangan |
|------|-------------|------------|
| `administrator` | Penuh | Semua fitur termasuk konfigurasi sistem |
| `operator` | Operasional | CRUD dokumen, upload, cari arsip |
| `pimpinan` | Read-only + opsional approval | Lihat dashboard, dokumen, arsip |
| `viewer` | Read-only terbatas | Lihat data yang diizinkan saja |

### 6.2 Permission Granular (dari PRD)

```
# Dokumen umum
documents.view
documents.create
documents.update
documents.delete
documents.upload
documents.export

# Surat Masuk
letters.incoming.view
letters.incoming.create
letters.incoming.update

# Surat Keluar
letters.outgoing.view
letters.outgoing.create
letters.outgoing.update

# Administrasi
numbering.manage
employees.manage
templates.manage
users.manage
audit.view
```

### 6.3 Permission yang Perlu Ditambahkan (Belum Eksplisit di PRD)

| Permission | Alasan |
|------------|--------|
| `documents.final.edit` | Mengedit dokumen berstatus final |
| `numbering.change` | Mengubah nomor surat yang sudah ada |
| `documents.cancel` | Membatalkan dokumen |
| `employees.override` | Override data pegawai di SPD/Cuti |
| `audit.delete` | Tidak boleh ada (audit append-only) |
| `letters.incoming.dispose` | Membuat disposisi surat masuk |
| `letters.spd.manage` | CRUD SPD |
| `letters.assignment.manage` | CRUD Surat Tugas |
| `letters.decree.manage` | CRUD SK/SE |
| `letters.leave.manage` | CRUD Cuti |
| `master.manage` | CRUD semua master data |
| `settings.manage` | Kelola pengaturan instansi |
| `import.manage` | Import data Excel |

**Catatan:** Daftar permission final harus dikonfirmasi dengan stakeholder, terutama untuk pembatasan antar-operator (apakah seorang operator bisa mengubah surat yang dibuat operator lain). *(Lihat [Q-10](#unresolved-questions))*

### 6.4 Aturan Otorisasi Kritis

| Aturan | Implementasi |
|--------|--------------|
| Authorization di backend, bukan hanya UI | Laravel Policy + Gate |
| User tidak boleh akses data hanya dengan mengganti ID di URL | Policy `view` cek ownership atau permission |
| Dokumen final tidak boleh diedit tanpa izin | Policy `update` cek status + permission |
| Audit log tidak boleh dihapus oleh operator biasa | Tidak ada route delete untuk audit log bagi operator |
| File hanya bisa diakses sesuai permission | Download melalui controller, bukan direct URL ke storage |

---

## 7. Numbering Requirements

### 7.1 Dua Mode

```
AUTO   — Sistem menghasilkan nomor dari numbering_rules
MANUAL — Operator memasukkan nomor sendiri
```

Surat Masuk **dikecualikan** dari kedua mode ini karena menggunakan nomor eksternal.

### 7.2 Format Pattern

Pattern menggunakan placeholder:

| Placeholder | Nilai |
|-------------|-------|
| `{sequence}` | Nomor urut dengan padding |
| `{year}` | Tahun (4 digit) |
| `{month}` | Bulan (2 digit) |
| `{prefix}` | Prefix dari rule |

Contoh dari PRD:
```
S-{sequence}/Kw.17/{year}       → S-01/Kw.17/2026
ST-{sequence}/Kw.17/{year}      → ST-01/Kw.17/2026
SI-{sequence}/KW.18.7/{year}    → SI-01/KW.18.7/2026
```

**Catatan:** Format `Kw.17` dan `KW.18.7` merupakan contoh dari workbook dan belum tentu format resmi. *(Lihat [Q-11](#unresolved-questions))*

### 7.3 Concurrency Control

Dua operator yang membuat surat bersamaan tidak boleh mendapat nomor yang sama.

Mekanisme wajib: database transaction + `SELECT FOR UPDATE` atau `atomic increment` pada kolom `current_sequence`.

### 7.4 Reset Period

| Nilai | Perilaku |
|-------|----------|
| `never` | Sequence tidak pernah reset |
| `yearly` | Reset ke `start_sequence` setiap awal tahun |
| `monthly` | Reset ke `start_sequence` setiap awal bulan |

**Catatan:** Apakah sequence reset setiap tahun belum dikonfirmasi instansi. *(Lihat [Q-12](#unresolved-questions))*

### 7.5 Scope Uniqueness

Minimal uniqueness: `kategori + letter_number + year`. Namun scope excat harus dikonfirmasi apakah:
- Seluruh sistem (semua kategori)
- Per kategori dokumen
- Per numbering_rule
- Per tahun

### 7.6 Modul dengan Auto/Manual Numbering

| Modul | Auto | Manual | Catatan |
|-------|------|--------|---------|
| Surat Keluar | ✓ | ✓ | |
| Surat Masuk | ✗ | ✗ | Nomor eksternal dari pengirim |
| Surat Tugas | ✓ | ✓ | |
| SPD | Belum jelas | Belum jelas | PRD tidak eksplisit. *(Lihat [Q-13](#unresolved-questions))* |
| SK/SE | ✓ | ✓ | |
| Cuti | Belum jelas | Belum jelas | PRD hanya menyebut "Nomor" tanpa mode. *(Lihat [Q-14](#unresolved-questions))* |

---

## 8. File Management Requirements

### 8.1 Metadata File

Setiap file yang diupload harus menyimpan:
- Nama file asli (`original_name`)
- Nama file di storage (`stored_name`) — **bukan** nama asli
- Path/storage key (`path`)
- MIME type (`mime_type`)
- Ukuran file (`size`) dalam bytes
- Hash file (`hash`) untuk verifikasi integritas
- Versi (`version`)
- User yang upload (`uploaded_by`)
- Waktu upload (`created_at`)

### 8.2 Validasi Upload

| Validasi | Keterangan |
|----------|------------|
| Extension | Whitelist extension yang diizinkan |
| MIME type | Validasi MIME, bukan hanya extension |
| Ukuran | Batas maksimum (belum dikonfirmasi) |
| Filename | Jangan gunakan nama asli sebagai storage filename |
| Eksekusi | File tidak boleh dapat dieksekusi sebagai server-side script |

Format yang direkomendasikan PRD: `PDF, DOC, DOCX, XLS, XLSX, JPG, JPEG, PNG`

**Catatan:** Ukuran maksimum file belum dikonfirmasi instansi. *(Lihat [Q-15](#unresolved-questions))*

### 8.3 Storage

- File disimpan menggunakan Laravel Storage (lokal)
- Storage path tidak boleh dapat ditebak atau di-traverse
- Generated filename harus digunakan (misalnya UUID atau hash)
- File tidak boleh diakses langsung via URL statis — harus melalui controller dengan permission check
- Lokasi penyimpanan final (lokal server, NAS, dll) belum dikonfirmasi. *(Lihat [Q-16](#unresolved-questions))*

### 8.4 Download

Download file harus:
- Melalui controller yang melakukan permission check
- Dicatat di audit log (`download` action)
- Menggunakan response streaming, bukan direct link ke storage

### 8.5 Versi File

- Setiap dokumen dapat memiliki satu atau lebih file
- Field `version` pada `document_files` memungkinkan versioning
- Kebijakan apakah file lama diarsipkan atau dihapus saat ada versi baru belum dikonfirmasi. *(Lihat [Q-17](#unresolved-questions))*

### 8.6 Preview

- Arsip Digital harus mendukung preview file (terutama PDF dan gambar)
- Preview harus melalui controller, bukan direct URL
- Format yang dapat di-preview menyesuaikan kapabilitas browser

---

## 9. Unresolved Questions

Berikut adalah pertanyaan yang harus dikonfirmasi ke pihak Kemenhaj sebelum implementasi final.

### Q-01 — Login dengan Email atau Username?

**Konteks:** PRD menyebut "Username/email" di FR-001 namun tidak ada field `username` di struktur user.  
**Dampak:** Kolom `username` di tabel `users`, atau cukup email saja.  
**Rekomendasi:** Gunakan email sebagai identifier login (lebih umum dan lebih sedikit duplikasi).

### Q-02 — NIP/NIK Pegawai Wajib atau Opsional?

**Konteks:** PRD menyebut "NIP/NIK bila diperlukan" — ambigu apakah wajib.  
**Dampak:** Constraint `NOT NULL` vs `nullable` pada `employee_number`.  
**Rekomendasi:** Jadikan nullable untuk fleksibilitas, tapi tambahkan unique constraint jika diisi.

### Q-03 — Daftar Resmi Sifat Surat?

**Konteks:** PRD menyatakan sifat surat harus dikonfigurasi instansi, tidak ada daftar resmi.  
**Dampak:** Data seeder awal.  
**Rekomendasi:** Sediakan default: Biasa, Penting, Rahasia, Sangat Rahasia. Bisa diubah admin.

### Q-04 — Polymorphic atau FK Eksplisit untuk Relasi Documents?

**Konteks:** PRD menawarkan dua pilihan pendekatan untuk relasi `documents` ↔ specialized tables.  
**Dampak:** Signifikan pada skema database, query, dan maintainability.  
**Rekomendasi:** FK eksplisit lebih mudah di-maintain dan lebih explisit untuk RDBMS.

### Q-05 — Apakah Surat Tugas Memiliki Daftar Pegawai?

**Konteks:** Form Surat Tugas di PRD tidak mencantumkan field pegawai yang ditugaskan, namun secara logis bisnis pasti ada.  
**Dampak:** Perlu tabel pivot `assignment_letter_employees` jika ada banyak pegawai per surat tugas.  
**Pertanyaan:** Apakah satu surat tugas bisa untuk banyak pegawai? Atau satu per satu?

### Q-06 — SK/SE: Apakah Hanya SK dan SE, atau Ada Jenis Lain?

**Konteks:** PRD menyebut minimal membedakan SK dan SE, tapi "daftar jenis dapat dikembangkan melalui master data".  
**Dampak:** Apakah `decree_type` sebagai enum atau FK ke `letter_types`.  
**Rekomendasi:** Gunakan `letter_types` yang sudah ada dengan kategori `decree`, tidak perlu enum terpisah.

### Q-07 — Aturan Perhitungan Lama Cuti?

**Konteks:** PRD menyebut aturan belum ditetapkan: hari kalender, hari kerja, atau aturan khusus per jenis cuti.  
**Dampak:** Logic perhitungan `duration_days`, apakah perlu tabel hari libur.  
**Pertanyaan:** Apakah ada daftar jenis cuti resmi? Apakah setiap jenis cuti punya aturan hari berbeda?

### Q-08 — Status Disposisi dan Siapa Penerima?

**Konteks:** PRD menyebut disposisi masih "tahap awal sederhana". Penerima tidak jelas apakah harus user terdaftar.  
**Dampak:** Relasi `dispositions.recipient_id` ke `users` atau `employees`, atau cukup text.  
**Pertanyaan:** Status disposisi apa saja yang dibutuhkan? (Contoh: Baru, Dibaca, Ditindaklanjuti, Selesai)

### Q-09 — Scope Uniqueness Nomor Surat?

**Konteks:** PRD menyebut "scope uniqueness harus ditentukan" — belum final.  
**Dampak:** Unique constraint di DB, bisa memengaruhi validasi duplikat.  
**Rekomendasi:** Minimal unique per `document_category + letter_number + year`.

### Q-10 — Apakah Operator Bisa Edit Surat Operator Lain?

**Konteks:** PRD tidak secara eksplisit menyebut apakah surat milik A bisa diedit operator B.  
**Dampak:** Policy `update`: cek `created_by == auth()->id()` atau cukup punya permission.  
**Pertanyaan:** Apakah ownership-based atau permission-based?

### Q-11 — Format Resmi Nomor Surat?

**Konteks:** Contoh format `S-01/Kw.17/2026`, `SI-01/KW.18.7/2026` berasal dari workbook, bukan kebijakan resmi.  
**Dampak:** Data awal `numbering_rules`.  
**Pertanyaan:** Berapa rule yang ada? Apakah ada daftar resmi dari Kemenhaj pusat?

### Q-12 — Apakah Sequence Reset Setiap Tahun?

**Konteks:** PRD tidak mengonfirmasi apakah penomoran dimulai dari 1 lagi setiap tahun baru.  
**Dampak:** Logic reset sequence, field `reset_period` di `numbering_rules`.  
**Rekomendasi:** Default `yearly` adalah yang paling umum di instansi pemerintah.

### Q-13 — Apakah SPD Menggunakan Auto/Manual Numbering?

**Konteks:** Form SPD di PRD tidak mencantumkan field mode nomor atau nomor surat secara eksplisit.  
**Dampak:** Apakah SPD punya nomor surat internal seperti Surat Keluar, atau hanya nomor urut administratif.

### Q-14 — Apakah Cuti Menggunakan Auto/Manual Numbering?

**Konteks:** Form Cuti hanya menyebut "Nomor" tanpa keterangan auto/manual.  
**Dampak:** Sama seperti Q-13.

### Q-15 — Ukuran Maksimum File Upload?

**Konteks:** PRD menyebutkan perlu dikonfirmasi saat deployment.  
**Dampak:** Validasi ukuran, konfigurasi PHP `upload_max_filesize` dan `post_max_size`.  
**Rekomendasi:** Default awal 10MB per file, dapat dikonfigurasi di settings.

### Q-16 — Lokasi Penyimpanan File?

**Konteks:** PRD menyebut Laravel Storage (lokal) sebagai default, namun cloud storage eksternal out of scope MVP.  
**Dampak:** Konfigurasi `config/filesystems.php`, path storage.  
**Pertanyaan:** Apakah file disimpan di server yang sama dengan aplikasi? Apakah ada server NAS?

### Q-17 — Kebijakan Versioning File?

**Konteks:** PRD mencantumkan field `version` pada `document_files` namun tidak mendefinisikan kebijakan versioning.  
**Dampak:** Apakah file lama dihapus, diarsipkan, atau tetap tersedia.  
**Pertanyaan:** Berapa banyak versi yang perlu disimpan? Siapa yang bisa melihat versi lama?

### Q-18 — Apakah Ada Jenis Cuti Resmi?

**Konteks:** PRD hanya menyebut "jenis cuti" tanpa daftar.  
**Dampak:** Data seeder `leave_types` atau apakah cukup field text bebas.  
**Rekomendasi:** Master tabel jenis cuti agar konsisten, dengan data awal: Cuti Tahunan, Cuti Besar, Cuti Sakit, Cuti Alasan Penting, Cuti Bersalin.

### Q-19 — Retensi Arsip?

**Konteks:** PRD menyebut retensi arsip perlu dikonfigurasi namun tidak ada aturan defaultnya.  
**Dampak:** Kebijakan kapan dokumen boleh dihapus permanen (hard delete setelah soft delete sekian tahun).

### Q-20 — Approval Workflow?

**Konteks:** PRD memasukkan approval sebagai fase berikutnya, tapi tidak mendefinisikan apakah ada approval dasar di MVP.  
**Dampak:** Apakah status `final` cukup diset manual oleh operator, atau perlu approval pimpinan.

---

## 10. Assumptions

Asumsi-asumsi berikut dibuat berdasarkan analisis PRD dan best practice umum. Harus dikonfirmasi sebelum implementasi produksi.

| ID | Asumsi | Dasar |
|----|--------|-------|
| A-01 | Login menggunakan email (bukan username terpisah) | PRD menyebut "Username/email", email lebih praktis |
| A-02 | Sequence reset setiap tahun (yearly) untuk semua kategori | Praktik umum instansi pemerintah |
| A-03 | Scope uniqueness nomor: per kategori + nomor + tahun | Rekomendasi PRD |
| A-04 | Soft delete diterapkan pada: users, employees, documents, positions, units, letter_types | Sesuai BR-008 PRD |
| A-05 | File disimpan di local disk server (storage/app/private) | Laravel default, cloud out of scope MVP |
| A-06 | Generated filename menggunakan UUID v4 | Standar Laravel, non-guessable |
| A-07 | Polymorphic approach TIDAK digunakan; FK eksplisit per specialized table | Lebih maintainable untuk RDBMS |
| A-08 | Penyusun surat (composer) merujuk ke `employees`, bukan `users` | PRD menyebut "Penyusun" dalam konteks pegawai |
| A-09 | Jenis cuti menggunakan master tabel, bukan enum | Fleksibilitas konfigurasi instansi |
| A-10 | Sifat surat default: Biasa, Penting, Rahasia, Sangat Rahasia | Umum di instansi pemerintah Indonesia |
| A-11 | Download file harus melalui controller dengan auth check | Keamanan sesuai AGENTS.md |
| A-12 | Audit log tidak memiliki route delete untuk peran apapun | PRD: audit append-only |
| A-13 | SPD menggunakan nomor surat internal (auto/manual) | Konsistensi dengan modul lain yang punya nomor |
| A-14 | Cuti menggunakan nomor surat internal (auto/manual) | Konsistensi dengan modul lain yang punya nomor |
| A-15 | Satu surat tugas dapat berisi beberapa pegawai | Praktik umum surat tugas instansi |
| A-16 | Ukuran file default maksimum 10MB, dapat dikonfigurasi | Praktis untuk dokumen perkantoran |
| A-17 | Hash file menggunakan SHA-256 | Standar industri untuk integritas file |
| A-18 | Permission-based (bukan ownership-based) untuk edit surat | Lebih fleksibel untuk manajemen TU |
| A-19 | `users.employee_id` opsional (nullable) | Tidak semua user adalah pegawai |
| A-20 | Status dokumen bersifat universal untuk semua kategori (dengan subset per modul) | PRD menyebut "tidak semua status untuk setiap modul" |

---

*Dokumen ini merupakan analisis awal dan harus diverifikasi dengan stakeholder sebelum implementasi database dan business logic.*

