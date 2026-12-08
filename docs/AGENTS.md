# AGENTS.md

**Versi:** 1.6
**Tanggal:** 8 Desember 2026
**Status:** Aktif — panduan operasional agent AI
**Dasar:** DECISION-REGISTER.md, NUMBERING-SPEC.md, PERMISSION-MATRIX.md, ERD.md, ARCHITECTURE.md, IMPORT-MAPPING.md

## Project Identity

Project ini adalah:

**Sistem Informasi Persuratan dan Arsip Digital Kemenhaj Kabupaten Tabanan**

Project menggunakan Laravel 12.

Tujuan utama aplikasi adalah mengelola persuratan dan arsip digital yang mencakup:

- Surat Keluar
- Surat Masuk
- SPD
- Surat Tugas
- SK/SE
- Cuti
- Arsip Digital
- Master Data
- Administrasi
- Audit Log
- Sistem penomoran surat
- Generator/template surat

---

## Peta Dokumen

| File | Fungsi | Status |
|------|--------|--------|
| `docs/DECISION-REGISTER.md` | Sumber tunggal keputusan bisnis dan teknis; menimpa PRD bila bertentangan | **Aktif** |
| `docs/NUMBERING-SPEC.md` | Sumber tunggal semua hal penomoran surat | **Aktif** |
| `docs/PERMISSION-MATRIX.md` | Sumber tunggal otorisasi (permission, role, aturan pengaman) | **Aktif** |
| `docs/ERD.md` | Skema database resmi | **Aktif** |
| `docs/ARCHITECTURE.md` | Desain arsitektur aplikasi | **Aktif** |
| `docs/IMPORT-MAPPING.md` | Sumber tunggal migrasi workbook Excel ke database | **Aktif** |
| `docs/PRD_Sistem_Persuratan_Arsip_Digital_Kemenhaj_Tabanan.md` | Konteks bisnis dan requirement; bila bertentangan dengan Register, Register yang berlaku | **Aktif** |
| `docs/KEMENHAJ-CONFIRMATION-QUESTIONS.md` | Pertanyaan terbuka ke Kemenhaj | **Aktif** |
| `docs/archive/REQUIREMENT-ANALYSIS.md` | Analisis awal — arsip, jangan digunakan | **SUPERSEDED** |
| `docs/archive/REQUIREMENT-DECISIONS.md` | Keputusan awal — arsip, jangan digunakan | **SUPERSEDED** |
| `docs/archive/REQUIREMENT-DECISIONS-REVIEW.md` | Review awal — arsip, jangan digunakan | **SUPERSEDED** |

---

# 1. Source of Truth

Urutan sumber kebenaran (**diperbarui 6 Des 2026**):

1. Requirement eksplisit dari user pada percakapan saat ini.
2. `docs/DECISION-REGISTER.md` (keputusan final; menimpa PRD bila bertentangan).
3. `docs/NUMBERING-SPEC.md` dan `docs/PERMISSION-MATRIX.md` (penomoran dan otorisasi).
4. `docs/ERD.md` dan `docs/ARCHITECTURE.md`.
5. `docs/PRD_Sistem_Persuratan_Arsip_Digital_Kemenhaj_Tabanan.md` (konteks bisnis).
6. Laravel conventions, lalu best practice umum.

Dokumen berstatus **SUPERSEDED** (`docs/archive/REQUIREMENT-ANALYSIS.md`, `docs/archive/REQUIREMENT-DECISIONS.md`, `docs/archive/REQUIREMENT-DECISIONS-REVIEW.md`) hanya arsip — **jangan dijadikan acuan implementasi**.

Agent WAJIB membaca **DECISION-REGISTER.md, NUMBERING-SPEC.md, ERD.md, dan ARCHITECTURE.md** sebelum mengimplementasikan fitur yang berkaitan dengan requirement bisnis; **PERMISSION-MATRIX.md** wajib dibaca untuk fitur yang menyangkut akses, role, atau permission; **IMPORT-MAPPING.md** wajib dibaca untuk pekerjaan yang menyangkut impor data lama (migrasi workbook Excel). PRD dibaca untuk konteks bisnis tambahan.

Jika terjadi konflik antara dokumen-dokumen di atas, gunakan urutan prioritas di atas.

---

# 2. Requirement Priority

Urutan prioritas: lihat §1 (Source of Truth).

Jika terjadi konflik, requirement terbaru dari user memiliki prioritas lebih tinggi.

Jangan mengubah requirement bisnis hanya karena framework memiliki cara lain.

---

# 3. Important Business Rule — Letter Numbering

Sistem nomor surat memiliki TEPAT dua mode:

- AUTO
- MANUAL

UI dapat menggunakan toggle/radio:

`Otomatis / Manual`

### AUTO

Jika AUTO:

- sistem menghasilkan nomor;
- nomor menggunakan `numbering_rules` (seri) + counter di `numbering_sequences`;
- field nomor read-only;
- sequence harus aman terhadap concurrency (SELECT FOR UPDATE pada `numbering_sequences`);
- duplicate number dicegah via UNIQUE(numbering_rule_id, numbering_year, sequence_number).

### MANUAL

Jika MANUAL:

- operator memasukkan nomor sendiri;
- field nomor editable;
- nomor divalidasi: prefix harus cocok dengan seri, sequence_number di-parse dari string;
- duplicate ditolak.

### Surat Masuk

Surat Masuk TIDAK menggunakan automatic numbering internal.

Nomor Surat Masuk berasal dari surat eksternal.

Jangan membuat mode AUTO untuk nomor Surat Masuk kecuali user secara eksplisit mengubah requirement.

---

# 4. Do Not Hard-Code Numbering Rules

Format nomor tidak boleh di-hard-code langsung ke controller/model.

Gunakan database/configurable numbering rules (seri di tabel `numbering_rules`).

Contoh format terkonfirmasi:

`S-02/KK.17.03/2026` (Surat Keluar, SPD, Surat Keterangan)

`ST-69/KK.17.03/2026` (Surat Tugas)

`BA-01/KK.17.03/2026` (Berita Acara)

`KK.17.03` adalah kode kantor yang configurable sebagai bagian pattern — tidak di-hardcode.

**Uniqueness nomor ditentukan oleh seri (`numbering_rules`) + tahun + `sequence_number`, bukan `document_type` atau string nomor.**

Contoh `S-01/Kw.17/2026`, `ST-01/Kw.17/2026`, `SI-01/KW.18.7/2026` berasal dari PRD v1.0 dan tidak terverifikasi di workbook; bukan format resmi.

---

# 5. Main Modules

Implementasi MVP mencakup:

1. Dashboard
2. Surat Masuk
3. Surat Keluar
4. SPD
5. Surat Tugas
6. SK/SE
7. Cuti
8. Arsip Digital
9. Master Data
10. Users/Roles/Permissions
11. Audit Log
12. Pengaturan

---

# 6. Development Method

Jangan langsung membangun seluruh aplikasi sekaligus.

Gunakan urutan:

PRD
↓
Architecture
↓
ERD
↓
Database Schema
↓
Migrations
↓
Models/Relations
↓
Authorization
↓
Service Layer
↓
Feature
↓
Validation
↓
Tests
↓
UI
↓
Documentation

Setiap fase harus dapat diperiksa sebelum melanjutkan ke fase berikutnya.

---

# 7. Database Rules

Database harus dirancang berdasarkan domain bisnis.

Gunakan:

- primary key
- foreign key
- unique constraint
- index
- timestamps
- soft delete jika diperlukan
- database transaction untuk operasi kritis

Jangan menggunakan database sebagai sekadar mirror dari spreadsheet.

Spreadsheet lama hanya merupakan sumber data/migrasi.

---

# 8. Document Architecture

Gunakan konsep document sebagai pusat arsip.

Dokumen memiliki metadata umum (tabel `documents`).

Data khusus masing-masing jenis surat berada pada tabel specialized.

Kategori utama:

- incoming_letters
- outgoing_letters
- travel_orders (SPD — wajib dari Surat Tugas via assignment_letter_employee_id)
- assignment_letters (dengan pivot assignment_letter_employees; mendukung pegawai manual)
- decrees
- leave_requests

Seri penomoran (tabel `numbering_rules`):

- Seri `S`: Surat Keluar, SPD, Surat Keterangan (satu sequence bersama)
- Seri `ST`: Surat Tugas
- Seri `BA`: Berita Acara

File disimpan terpisah secara konseptual dari metadata dokumen. File baru: storage lokal. Data lama: `external_link` (hanya via import, operator tidak bisa menambah dari UI).

---

# 9. Security

Semua fitur harus mempertimbangkan:

- authentication
- authorization
- CSRF
- server-side validation
- secure file upload
- permission checking
- audit logging
- secure session
- mass assignment protection
- output escaping

Jangan memperbolehkan user biasa mengakses data hanya dengan mengganti ID pada URL.

---

# 10. Authorization

Jangan hanya menyembunyikan tombol pada UI.

Authorization harus dilakukan pada backend.

Contoh:

User tidak boleh mengakses:

`/documents/123`

hanya karena URL tersebut diketahui.

Policy/permission harus memverifikasi akses.

Daftar permission final, matriks role, dan aturan pengaman ada di `docs/PERMISSION-MATRIX.md` (sumber tunggal otorisasi).

---

# 11. File Upload

File harus:

- divalidasi;
- tidak menggunakan nama asli sebagai storage filename;
- memiliki generated filename (UUID v4);
- disimpan menggunakan Laravel Storage (storage/app/private);
- tidak dapat dieksekusi sebagai server-side script;
- memiliki batas ukuran (configurable via settings.max_file_upload_mb);
- memiliki validasi MIME/type;
- ditulis ke storage SEBELUM commit transaksi DB; hapus file fisik jika transaksi gagal.

Data lama hasil import: `storage_type = external_link`. Hanya proses import yang bisa membuat baris ini. Operator tidak bisa menambah tautan dari UI.

---

# 12. Audit Log

Aktivitas penting harus dicatat.

Minimal:

- create
- update
- delete
- upload
- download (termasuk redirect external_link)
- status change
- number change
- export
- login
- logout
- permission_change
- configuration change

Audit log tidak boleh mudah dihapus oleh operator biasa. Hardening: cabut hak UPDATE/DELETE dari user database aplikasi atau pasang trigger penolak.

---

# 13. Testing

Setiap business logic penting harus memiliki automated test.

Prioritas test:

1. numbering AUTO
2. numbering MANUAL
3. duplicate number
4. concurrency numbering
5. authorization
6. document creation
7. document status
8. file upload
9. search/filter
10. import validation

Jangan menganggap fitur selesai hanya karena halaman dapat dibuka.

---

# 14. Laravel Conventions

Gunakan konvensi Laravel 12.

Utamakan:

- Form Request
- Policies
- Eloquent relationships
- Service classes untuk business logic kompleks
- Jobs untuk pekerjaan asynchronous jika diperlukan
- Events/Listeners bila relevan
- Notifications bila diperlukan
- database transactions
- migrations
- seeders
- factories
- feature tests

Hindari memasukkan business logic kompleks ke controller.

---

# 15. Before Coding

Sebelum mengimplementasikan fitur baru:

1. Baca DECISION-REGISTER.md, NUMBERING-SPEC.md, dan PERMISSION-MATRIX.md.
2. Cari requirement terkait.
3. Periksa ERD.md dan ARCHITECTURE.md.
4. Periksa PRD untuk konteks bisnis.
5. Periksa kode yang sudah ada.
6. Identifikasi dependency.
7. Tentukan migration yang diperlukan.
8. Tentukan authorization.
9. Tentukan validation.
10. Tentukan test.

---

# 16. Before Changing Database

Jika perubahan membutuhkan perubahan database:

1. Jelaskan perubahan schema.
2. Periksa relasi existing.
3. Buat migration.
4. Perbarui ERD.md.
5. Perbarui database documentation.
6. Perbarui model/relationship.
7. Tambahkan test.

Jangan mengubah schema produksi secara manual jika migration dapat digunakan.

---

# 17. Do Not Overengineer

Jangan menambahkan:

- microservices
- repository pattern yang tidak diperlukan
- event-driven architecture yang kompleks
- CQRS
- unnecessary abstraction

kecuali memang dibutuhkan oleh skala atau requirement.

Untuk tahap awal, gunakan Laravel monolith yang modular dan mudah dirawat.

---

# 18. Requirement Changes

Jika user meminta perubahan requirement:

1. identifikasi requirement yang berubah;
2. periksa dampak ke database;
3. periksa dampak ke UI;
4. periksa dampak ke business logic;
5. periksa dampak ke tests;
6. perbarui dokumentasi terkait.

Jangan hanya mengubah kode tanpa memperbarui dokumentasi.

---

# 19. Completion Rule

Sebuah fitur tidak dianggap selesai hanya karena implementasi berhasil.

Feature dianggap selesai apabila:

- implementation selesai;
- validation selesai;
- authorization selesai;
- migration selesai;
- test selesai;
- UI selesai;
- error handling selesai;
- documentation diperbarui.

---

# 20. Important Instruction

Jika terdapat requirement yang ambigu dan keputusan tersebut dapat memengaruhi:

- database;
- numbering;
- security;
- authorization;
- workflow;
- data integrity;

JANGAN menebak.

Tanyakan atau tandai sebagai assumption sebelum membuat perubahan permanen.

---

# 21. Anti-pattern

Jangan melakukan hal-hal berikut:

1. **Jangan buat unique constraint berbasis string nomor** (`letter_number`). Uniqueness ditentukan oleh seri + tahun + `sequence_number` via UNIQUE index di tabel `documents`.
2. **Jangan buat polymorphic `documentable_type/documentable_id`**. Gunakan FK eksplisit per tabel specialized (DEC-Q04).
3. **Jangan hitung otomatis lama cuti** dari selisih tanggal. Lama cuti diinput manual (DEC-Q07-calc).
4. **Jangan buat seeder numbering_rules untuk Cuti** (DEC-Q14-auto masih PENDING), **SK/SE** (format tidak baku), atau **Surat Masuk** (DEC-FD13).
5. **Jangan memakai `Kw.17` sebagai format resmi**. `Kw.17` adalah kode Kanwil Bali. Format resmi menggunakan `KK.17.03` di dalam `pattern` tabel `numbering_rules`.
6. **Jangan mengacu dokumen SUPERSEDED** (`REQUIREMENT-ANALYSIS.md`, `REQUIREMENT-DECISIONS.md`, `REQUIREMENT-DECISIONS-REVIEW.md`).
7. **Jangan menggunakan `current_sequence` atau `year` di tabel `numbering_rules`** — kolom-kolom ini dihapus di v1.1. Counter ada di `numbering_sequences`.
8. **Jangan menggunakan `document_category` di `numbering_rules`** — kolom ini dihapus. Gunakan `numbering_rule_categories`.
9. **Jangan tambahkan kolom `status` di `dispositions`** — kolom ini dihapus di v1.1 (DEC-Q08 revisi).
10. **Jangan memeriksa nama role** (`if ($user->role === ...)`). Gunakan `$user->can('permission')` (DEC-A20-auth, DEC-P01).
11. **Jangan membuat permission per modul `letters.*`**. Gunakan `documents.*` (DEC-P01; lihat PERMISSION-MATRIX.md §3).
12. **Jangan membuat rute UI yang membuat `external_link`**. Hanya layanan import (G7, DEC-Q16).
13. **Jangan membuat master data otomatis dari isi workbook**; data yang tidak cocok dilaporkan (IMPORT-MAPPING.md U9).
14. **Jangan memakai warna sel sebagai satu-satunya sumber status**; tautan/nomor yang menentukan (IMPORT-MAPPING.md §4).
15. **Jangan menghitung nomor tanpa seri (misal ST-114/Kw) ke dalam counter penomoran** (IMPORT-MAPPING.md §6).
16. **Jangan menjalankan perintah git yang mengubah repositori** — lihat §22.

---

# 22. Git

Agent **TIDAK BOLEH** menjalankan perintah git yang mengubah apa pun di repositori, baik berupa staging, commit, push, pull, fetch, merge, rebase, reset, restore, checkout, switch, stash, tag, pembuatan/penghapusan branch, clean, cherry-pick, maupun revert.

Yang DILARANG (contoh, tidak terbatas pada):

- `git add`
- `git commit`
- `git push`
- `git pull`
- `git fetch`
- `git merge`
- `git rebase`
- `git reset`
- `git restore`
- `git checkout`
- `git switch`
- `git stash`
- `git tag`
- `git branch` (membuat/menghapus branch)
- `git clean`
- `git cherry-pick`
- `git revert`

Yang DIPERBOLEHKAN — hanya perintah baca:

- `git status`
- `git diff`
- `git log`
- `git branch --show-current`
- `git ls-files`

Semua perubahan dibiarkan berada di working tree (belum di-commit). `commit`, `push`, `pull`, `merge`, dan seluruh pengelolaan branch dilakukan oleh pemilik proyek sendiri.

---

## Riwayat Perubahan

| Versi | Tanggal | Perubahan | Alasan |
|---|---|---|---|
| 1.0 | 19 November 2026 | Dibuat | Panduan awal untuk agent AI |
| 1.1 | 6 Desember 2026 | Tambah Peta Dokumen; perbarui §1 dan §2 (urutan sumber kebenaran: Register, NUMBERING-SPEC, ERD/ARCH, PRD); perbarui §4 (format terkonfirmasi KK.17.03; uniqueness per seri+tahun+sequence_number; hapus contoh Kw.17/SI); perbarui §8 (seri, travel_orders dari Surat Tugas, external_link); tambah §21 Anti-pattern | Terapkan patch ERD-v1.1-DELTA.md bagian D; keputusan owner 6 Des 2026 |
| 1.2 | 6 Desember 2026 | §2 diganti ringkasan rujuk ke §1; §4 perbaiki kalimat format lama; Peta Dokumen update ERD/ARCH ke v1.2; header ke v1.2 | Langkah 6 review + kerapian |
| 1.3 | 6 Desember 2026 | Peta Dokumen tambah PERMISSION-MATRIX.md; §1 butir 3 mencakup PERMISSION-MATRIX (penomoran dan otorisasi); §10 tambah rujukan; §21 tambah anti-pattern 10–12 | Integrasikan PERMISSION-MATRIX.md v1.0 |
| 1.4 | 6 Desember 2026 | §15 langkah 1 mencakup PERMISSION-MATRIX.md; §12 daftar Minimal tambah export dan permission_change | Perapian |
| 1.5 | 7 Desember 2026 | Peta Dokumen tambah IMPORT-MAPPING.md (dan versi ERD/ARCHITECTURE diperbarui); §1 butir 3 kalimat WAJIB-baca diperluas dengan IMPORT-MAPPING.md untuk impor data lama; §21 tambah anti-pattern 13–15; tambah baris Dasar | Integrasi IMPORT-MAPPING.md v1.0 |
| 1.5 (patch) | 7 Desember 2026 | Hapus `(v1.x)` dari kolom Deskripsi Peta Dokumen (ERD, ARCHITECTURE, PRD) | Perapian rujukan |
| 1.6 | 8 Desember 2026 | Tambah §22 Git (agent tidak boleh menjalankan perintah git yang mengubah repositori; hanya perintah baca yang diperbolehkan; commit/push/pull/merge/pengelolaan branch oleh pemilik proyek); §21 tambah anti-pattern 16 (jangan menjalankan perintah git yang mengubah repositori) | Aturan kerja DB-1c, disetujui OWNER 8 Des 2026 |

