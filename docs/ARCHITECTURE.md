# ARCHITECTURE DESIGN
# Sistem Informasi Persuratan dan Arsip Digital Kemenhaj Kabupaten Tabanan (SIPADU)

**Versi:** 1.4
**Tanggal:** 7 Desember 2026
**Status:** Draft v1.4
**Dasar:** DECISION-REGISTER.md, NUMBERING-SPEC.md, ERD.md, PRD, PERMISSION-MATRIX.md, IMPORT-MAPPING.md

---

## 1. System Overview

SIPADU adalah aplikasi web monolith berbasis Laravel 12 yang menggantikan pencatatan
persuratan berbasis spreadsheet di Kementerian Agama Kabupaten Tabanan.

Sistem berjalan di server lokal instansi. Cloud storage dan integrasi eksternal berada di luar
scope MVP.

### 1.1 Teknologi Stack

| Layer | Teknologi | Versi |
|-------|-----------|-------|
| Backend | Laravel | 12 (PHP 8.2+) |
| Database | MySQL / MariaDB | 8.0+ / 10.6+ |
| Frontend | Blade + Bootstrap + Alpine.js | BS5, Alpine 3 |
| PDF | Dompdf | latest compatible |
| File Storage | Laravel Storage — disk lokal | storage/app/private |
| Web Server | Apache (Laragon) atau Nginx | — |
| OS Development | Windows + Laragon | — |
| Version Control | Git | — |

### 1.2 Prinsip Arsitektur

| Prinsip | Penjelasan |
|---------|-----------|
| Monolith modular | Tidak ada microservice, CQRS, event sourcing, atau repository pattern yang tidak perlu |
| Laravel conventions | Form Request, Policy, Eloquent, Service class untuk logik kompleks |
| Database adalah sumber kebenaran | Spreadsheet lama hanya sumber migrasi historis |
| Authorization di backend | Tidak hanya sembunyikan tombol di UI |
| Audit trail wajib | Setiap perubahan penting tercatat di audit_logs |
| No over-engineering | Abstraksi hanya jika dibutuhkan oleh requirement nyata |

---

## 2. Application Architecture

```
┌─────────────────────────────────────────────────────┐
│                    Browser                          │
└──────────────────────┬──────────────────────────────┘
                       │ HTTP/HTTPS
┌──────────────────────▼──────────────────────────────┐
│            Web Server (Apache / Nginx)              │
└──────────────────────┬──────────────────────────────┘
                       │
┌──────────────────────▼──────────────────────────────┐
│              Laravel 12 Application                 │
│                                                     │
│  Routes  ──▶  Middleware (auth, throttle, csrf)     │
│               ──▶  Form Request (validate + authz)  │
│                     ──▶  Controller                 │
│                           ──▶  Service Layer        │
│                                 ──▶  Eloquent Model │
└───────────────────────────────────────┬─────────────┘
                                        │
              ┌─────────────────────────┼──────────────┐
              │                         │              │
   ┌──────────▼──────┐    ┌────────────▼──────┐   ┌───▼──────┐
   │  MySQL Database │    │  File Storage     │   │  Logs    │
   │  (documents,    │    │  storage/app/     │   │  laravel │
   │   audit, etc.)  │    │  private/         │   │  .log    │
   └─────────────────┘    └───────────────────┘   └──────────┘
```

### 2.1 Layer Responsibilities

| Layer | Tanggung Jawab |
|-------|---------------|
| Routes | Mapping URL ke controller method, middleware assignment |
| Middleware | Auth check, CSRF, rate limiting, session |
| Form Request | Validasi input + authorize() memanggil Policy |
| Controller | Orkestrasi — memanggil Service, mengembalikan response |
| Service | Business logic kompleks (numbering, file upload, audit) |
| Eloquent Model | Data access, relasi, $fillable, $casts |
| Policy | Authorization rules per model per action |

---

## 3. Module Boundaries

### 3.1 Controllers

| Modul | Controller | Tanggung Jawab |
|-------|-----------|----------------|
| Auth | Auth\LoginController | Login, logout |
| Dashboard | DashboardController | Statistik ringkasan |
| Surat Masuk | Letters\IncomingLetterController | CRUD + disposisi |
| Surat Keluar | Letters\OutgoingLetterController | CRUD + numbering |
| Surat Tugas | Letters\AssignmentLetterController | CRUD + multi-pegawai (master + manual) |
| SPD | Letters\TravelOrderController | CRUD + numbering; wajib ada Surat Tugas induk |
| SK/SE | Letters\DecreeController | CRUD |
| Cuti | Letters\LeaveRequestController | CRUD + leave_types; nomor opsional |
| Arsip Digital | ArchiveController | Search + filter + download |
| Master Pegawai | Master\EmployeeController | CRUD pegawai |
| Master Jabatan | Master\PositionController | CRUD jabatan |
| Master Unit | Master\UnitController | CRUD unit |
| Master Jenis Surat | Master\LetterTypeController | CRUD |
| Master Sifat Surat | Master\LetterNatureController | CRUD |
| Master Jenis Cuti | Master\LeaveTypeController | CRUD |
| Master Penandatangan | Master\SignatoryController | CRUD |
| Aturan Nomor (Seri) | Master\NumberingRuleController | CRUD seri penomoran |
| Pengguna | Admin\UserController | Manajemen akun |
| Role & Permission | Admin\RoleController | RBAC |
| Audit Log | Admin\AuditLogController | Viewer read-only |
| Pengaturan | Admin\SettingController | Konfigurasi instansi |
| File | FileController | Download/preview (authorization gate); redirect external_link |
| Import | Admin\ImportController | **P1 — UI impor.** Migrasi awal workbook 2026 dilakukan lewat perintah artisan `import:legacy-workbook` (dry-run lalu apply, idempoten) sesuai IMPORT-MAPPING.md; permission `import.manage` |

### 3.2 Service Classes

| Service | Tanggung Jawab |
|---------|---------------|
| NumberingService | Generate nomor AUTO (pilih seri, counter per seri+tahun, concurrency-safe via SELECT FOR UPDATE pada numbering_sequences), validasi duplikat MANUAL (parse prefix, cek sequence), retry deadlock/error 1062 maks 3x |
| DocumentService | Buat/update dokumen + specialized record dalam satu DB transaction; validasi nomor wajib sebelum final hanya untuk 3 kategori (DEC-N09) |
| FileService | Upload (UUID, SHA-256, path pakai document_date YYYY, versioning), download stream, redirect external_link |
| AuditService | Record ke audit_logs (append-only, tidak pernah update/delete) |
| DispositionService | Buat dan kelola disposisi ringan Surat Masuk (multiple recipients, instruction opsional) |

---

## 4. Authentication

- **Login identifier:** email — tidak ada kolom username (DEC-Q01)
- **Password hashing:** bcrypt via `Hash::make()`
- **Session driver:** file (MVP)
- **Guard:** `web` (default Laravel)
- **Route middleware:** `auth` pada semua route yang memerlukan login
- **Rate limiting:** `throttle:5,1` pada route login
- **CSRF protection:** Laravel `@csrf` token pada semua form POST/PUT/DELETE/PATCH

**Login flow:**
1. POST /login → validate email + password via Form Request
2. `Auth::attempt()` → throttle + return error jika gagal
3. `session()->regenerate()` (cegah session fixation)
4. `AuditService::log('login', null, ['email' => $email])`
5. Redirect ke dashboard

---

## 5. Authorization

### 5.1 Strategi

Authorization **wajib di backend** — bukan hanya sembunyikan tombol di UI.

- **Permission-based**, bukan ownership-based (DEC-Q10)
- Tidak ada pembatasan akses berdasarkan sifat Rahasia atau kategori Cuti (DEC-N07) — `documents.view` berlaku semua kategori

### 5.2 Struktur RBAC

```
users ──N:N── roles ──N:N── permissions
```

Semua permission dicek via `$user->can('permission.name')`, bukan via nama role.

### 5.3 Permission Granular

Daftar permission final (21 permission). **Sumber tunggal otorisasi: `docs/PERMISSION-MATRIX.md`** — detail, pemetaan role, dan aturan pengaman ada di dokumen tersebut (DEC-P01).

| # | Permission | Modul | Deskripsi | Tahap |
|---|-----------|-------|-----------|-------|
| 1 | `documents.view` | documents | Melihat daftar, detail, dashboard, pencarian arsip; mengunduh/membuka semua versi file | MVP |
| 2 | `documents.create` | documents | Membuat dokumen semua kategori (Surat Masuk, Keluar, SPD, Surat Tugas, SK/SE, Cuti) | MVP |
| 3 | `documents.update` | documents | Mengubah dokumen yang belum final; mengubah status ke draft/belum_lengkap/lengkap | MVP |
| 4 | `documents.upload` | documents | Mengunggah file / versi baru | MVP |
| 5 | `documents.export` | documents | Ekspor daftar/data dasar | MVP |
| 6 | `documents.finalize` | documents | Mengubah status ke final; bersama documents.update untuk mengubah dokumen yang sudah final | MVP |
| 7 | `documents.correct` | documents | Menandai salah_nomor dan mengoreksi nomor (alasan wajib) | MVP |
| 8 | `documents.cancel` | documents | Mengubah status ke batal (terminal; alasan wajib) | MVP |
| 9 | `documents.override_snapshot` | documents | Mengubah snapshot pangkat/golongan/jabatan pada SPD (alasan wajib) | MVP |
| 10 | `documents.delete` | documents | Soft delete dokumen berstatus draft | MVP |
| 11 | `dispositions.manage` | dispositions | Tambah/ubah/hapus disposisi Surat Masuk | MVP |
| 12 | `employees.manage` | master | CRUD pegawai (memuat NIP/NIK) | MVP |
| 13 | `masterdata.manage` | master | CRUD unit, jabatan, jenis surat, sifat surat, jenis cuti, penandatangan | MVP |
| 14 | `numbering.manage` | numbering | CRUD seri penomoran, kategori seri, aktif/nonaktif | MVP |
| 15 | `import.manage` | import | Menjalankan import, meninjau staging, menyelesaikan konflik nomor | P1 (UI impor; migrasi awal via CLI) |
| 16 | `users.manage` | admin | Membuat/ubah/nonaktifkan akun, reset password | MVP |
| 17 | `roles.manage` | admin | Mengatur role, permission role, dan penugasan role ke user | MVP |
| 18 | `settings.manage` | admin | Mengubah pengaturan instansi dan batas upload | MVP |
| 19 | `audit.view` | admin | Melihat audit log (read-only) | MVP |
| 20 | `templates.manage` | templates | CRUD template surat | P1 |
| 21 | `documents.generate` | documents | Membuat surat dari template | P1 |

Tidak ada permission `letters.*` per modul dan tidak ada `documents.download` (unduh file mengikuti `documents.view` — lihat PERMISSION-MATRIX.md §2 dan §6).
### 5.4 Laravel Policy per Model

Daftar Policy dari PERMISSION-MATRIX.md §7 (ringkas: Policy → model → permission utama). Detail method dan aturan pengaman G1–G10 ada di PERMISSION-MATRIX.md.

| Policy | Model | Permission utama |
|--------|-------|------------------|
| DocumentPolicy | Document | `documents.view/create/update/delete/finalize/correct/cancel/override_snapshot/export` |
| FilePolicy | DocumentFile | view/download → DocumentPolicy::view atas dokumennya; upload → `documents.upload` (+ aturan final) |
| DispositionPolicy | Disposition | `dispositions.manage` |
| EmployeePolicy | Employee | `employees.manage` (viewAny/view → `documents.view`; NIP/NIK hanya bagi pemegang `employees.manage`) |
| MasterDataPolicy | Unit, Position, LetterType, LetterNature, LeaveType, Signatory | `masterdata.manage`; view → `documents.view` |
| NumberingRulePolicy | NumberingRule | `numbering.manage`; aturan G8 (code/prefix tidak berubah bila seri sudah dipakai) |
| ImportPolicy | ImportBatch (staging) — P1 (UI impor; migrasi awal via CLI) | `import.manage` |
| UserPolicy | User | `users.manage`; aturan G1–G3 |
| RolePolicy | Role | `roles.manage`; aturan G2, G4 |
| SettingPolicy | Setting | `settings.manage` |
| AuditLogPolicy | AuditLog | `audit.view`; hanya viewAny/view, tidak ada method lain |
### 5.5 Contoh Policy Pattern

```php
// DocumentPolicy::update()
if ($document->status === 'final') {
    return $user->can('documents.update') && $user->can('documents.finalize');
}
return $user->can('documents.update');

// DocumentPolicy::correct() — ubah ke salah_nomor
return $user->can('documents.correct');

// DocumentPolicy::cancel()
return $user->can('documents.cancel');
```

---

## 6. Document Lifecycle

### 6.1 Status & Klasifikasi

| Status | Klasifikasi | Definisi |
|--------|-------------|----------|
| `draft` | Workflow | Baru dibuat, dapat diedit bebas |
| `belum_lengkap` | Workflow | Data minimal ada, file/data pendukung belum lengkap |
| `lengkap` | Workflow | Semua data dan file tersedia, siap difinalkan |
| `final` | Workflow | Dokumen resmi, terlindungi dari edit tanpa permission |
| `salah_nomor` | Correction | Nomor ditemukan salah, perlu koreksi |
| `batal` | Cancellation | Dibatalkan — **terminal state** |

### 6.2 Transition Matrix

| Dari / Ke | draft | belum_lengkap | lengkap | final | salah_nomor | batal |
|-----------|:-----:|:-------------:|:-------:|:-----:|:-----------:|:-----:|
| draft | — | ✓ | ✓ | ✗ | ✗ | ✓ |
| belum_lengkap | ✗ | — | ✓ | ✗ | ✗ | ✓ |
| lengkap | ✗ | ✓ | — | ✓ | ✓ | ✓ |
| final | ✗ | ✗ | ✗ | — | ✓ | ✓† |
| salah_nomor | ✗ | ✗ | ✓ | ✓ | — | ✓ |
| batal | ✗ | ✗ | ✗ | ✗ | ✗ | — |

†final → batal membutuhkan `documents.cancel`; final → salah_nomor membutuhkan `documents.correct`.

Permission per transisi (dari PERMISSION-MATRIX.md §5.2):

| Transisi | Permission |
|---|---|
| draft → belum_lengkap / lengkap; belum_lengkap ↔ lengkap | `documents.update` |
| lengkap → final | `documents.finalize` (+ nomor terisi untuk Keluar/Tugas/SPD, DEC-N09) |
| lengkap atau final → salah_nomor | `documents.correct` + alasan |
| salah_nomor → lengkap | `documents.correct` |
| salah_nomor → final | `documents.correct` + `documents.finalize` (P-06) |
| status apa pun (kecuali batal) → batal | `documents.cancel` + alasan |
| dari batal | Tidak ada |

### 6.3 Nomor wajib sebelum final (DEC-N09)

Nomor wajib terisi sebelum status bisa ke `final` **hanya** untuk:
- `outgoing_letter` (Surat Keluar)
- `assignment_letter` (Surat Tugas)
- `travel_order` (SPD)

Cuti (`leave_request`) dan SK/SE (`decree`) bisa `final` tanpa nomor.

### 6.4 DocumentService Transaction Pattern

```
DB::transaction(function() {
    1. INSERT/UPDATE documents (tabel induk)
    2. INSERT/UPDATE tabel specialized (outgoing_letters, dll)
    3. Jika assignment_letters: INSERT baris pivot assignment_letter_employees
       (minimal 1 baris — employee dari master atau nama manual)
    4. Jika assignment_letters: validate start_date <= end_date
    5. Jika travel_orders: resolve assignment_letter_employee_id
       (SPD wajib berasal dari Surat Tugas — DEC-N04)
    6. Jika numbering_mode = 'auto': panggil NumberingService::generate() — masih dalam tx
    7. Jika hendak final: DocumentService::validatePreFinal() — cek nomor untuk 3 kategori
    8. INSERT audit_logs via AuditService
});
```

---

## 7. Numbering Architecture

Arsitektur penomoran surat menggunakan dua mode (DEC-FD19): AUTO dan MANUAL.

Detail lengkap ada di **NUMBERING-SPEC.md** sebagai sumber tunggal untuk semua hal penomoran.

Ringkasan:

| Aspek | Detail |
|---|---|
| Seri (numbering_rules) | Entitas sendiri; contoh: S, ST, BA |
| Kategori yang diizinkan | Tabel numbering_rule_categories |
| Counter | Tabel numbering_sequences per (seri, tahun) |
| Uniqueness | UNIQUE(numbering_rule_id, numbering_year, sequence_number) di documents |
| Concurrency | SELECT FOR UPDATE pada baris numbering_sequences |
| Contoh format | S-02/KK.17.03/2026, ST-69/KK.17.03/2026, BA-01/KK.17.03/2026 |

Kode kantor (`KK.17.03`) ada di dalam `pattern` tabel `numbering_rules` — tidak di-hardcode di kode aplikasi (DEC-FD18). `Kw.17` adalah kode Kanwil Bali, bukan kode kantor Tabanan, dan tidak dipakai sebagai format resmi.

---

## 8. File Storage Architecture

### 8.1 Path Structure

```
storage/
  app/
    private/
      documents/
        outgoing_letter/
          2026/
            {uuid-v4}.pdf
        incoming_letter/
          2026/
            {uuid-v4}.docx
        travel_order/
        assignment_letter/
        decree/
        leave_request/
```

Format path: `documents/{document_type}/{YYYY}/{uuid}.{ext}`

`YYYY` diambil dari `YEAR(documents.document_date)` — bukan `numbering_year` yang bisa NULL (DEC-A06).

### 8.2 Upload Flow

```
1. Authorize: $user->can('documents.upload')
2. Form Request validation:
   - mimes: pdf,doc,docx,xls,xlsx,jpg,jpeg,png
   - max: settings('max_file_upload_mb') * 1024  (KB)
3. Generate stored_name: Str::uuid() . '.' . $file->extension()
4. Hitung SHA-256: hash_file('sha256', $tmpPath)
5. Build path: "documents/{type}/{YYYY}/{stored_name}"
6. Tulis file ke storage SEBELUM commit transaksi DB:
   Storage::disk('local')->put(path, $file->get())
7. DB::transaction():
   a. UPDATE document_files SET status='superseded' WHERE document_id=? AND status='active'
   b. INSERT document_files (original_name, stored_name, path, mime_type,
      size, hash, version=(prev+1), status='active', uploaded_by, document_id,
      storage_type='local')
   c. INSERT audit_logs (action='upload', ...)
8. Jika transaksi DB gagal: hapus file fisik yang sudah ditulis (rollback fisik)
```

Urutan ini mencegah record tanpa file (transaksi DB gagal → file fisik ikut dihapus). File yatim masih mungkin bila proses berhenti sebelum commit DB (mis. crash server setelah langkah 6); perlu job terjadwal yang membandingkan file fisik dengan `document_files` untuk membersihkannya.

### 8.3 Download Flow

```
1. Authorize: DocumentPolicy::view($user, $document)
   + FilePolicy::download($user, $documentFile)
2. Ambil DocumentFile dari DB
3a. Jika storage_type = 'local':
    Pastikan file ada: Storage::disk('local')->exists($path)
    INSERT audit_logs (action='download', ...)
    return response()->streamDownload(...)
3b. Jika storage_type = 'external_link':
    INSERT audit_logs (action='download', ...)
    return redirect()->away($documentFile->external_url)
    -- Hak akses isi file ditentukan Google Drive; SIPADU hanya memeriksa permission dokumen
```

### 8.4 External Link (hanya untuk data lama)

- Hanya dibuat oleh proses import — operator tidak bisa menambah dari UI (DEC-Q16).
- Validasi URL: skema `https`, host `drive.google.com` atau `docs.google.com`.
- Dapat diganti dengan upload lokal kapan saja (tautan menjadi `superseded`).

### 8.5 File Versioning

- Setiap upload baru → record baru dengan `version` = prev + 1; record lama: `status = 'superseded'`.
- File fisik lama tidak dihapus otomatis.
- Query default: `WHERE status = 'active'`.
- User dengan `documents.view` pada dokumen tersebut dapat melihat semua versi file (DEC-Q17-pol).

### 8.6 File Size Limit

Configurable via `settings.max_file_upload_mb`. Nilai default teknis MVP: 10 MB — bukan kebijakan resmi Kemenhaj (DEC-Q15-val).

---

## 9. Audit Logging

### 9.1 Prinsip

- **Append-only** — tidak ada `UPDATE`, `DELETE` pada `audit_logs`
- Tabel tidak memiliki `deleted_at`
- Tidak ada route `DELETE /audit-logs`
- **Hardening:** cabut hak `UPDATE`/`DELETE` pada tabel `audit_logs` dari user database aplikasi, atau pasang trigger penolak (DEC-A12). "Append-only" bukan sekadar tidak adanya route.

### 9.2 Event yang Dicatat

| Action | Kapan |
|--------|-------|
| `login` | Auth::attempt() sukses |
| `logout` | Auth::logout() |
| `create` | Dokumen atau master data dibuat |
| `update` | Dokumen atau master data diubah |
| `delete` | Soft delete dilakukan |
| `upload` | File diunggah |
| `download` | File diunduh (termasuk redirect external_link) |
| `export` | Ekspor daftar/data dasar dilakukan |
| `status_change` | Status dokumen berubah |
| `number_change` | Nomor surat diubah/dikoreksi |
| `generate` | Surat di-generate dari template |
| `permission_change` | Role/permission diubah |
| `config_change` | Settings diubah |

---

## 10. Master Data

### 10.1 Hierarki

```
units
  └─ positions (jabatan, FK units)
       └─ employees (FK positions, FK units, employee_number nullable)

numbering_rules (seri: S, ST, BA)
  └─ numbering_rule_categories (seri ↔ kategori dokumen; satu default per kategori)
  └─ numbering_sequences (counter per seri+tahun)

letter_types (jenis surat)
  └─ default_numbering_rule_id → FK ke numbering_rules
     (contoh: Berita Acara → seri BA; Surat Keterangan → seri S)

letter_natures  (sifat surat: Biasa, Penting, Rahasia)
leave_types     (jenis cuti: 6 jenis)
signatories     (pejabat penandatangan)
settings        (konfigurasi instansi)
```

### 10.2 Soft Delete pada Master Data

Entitas soft delete: `users`, `employees`, `documents`, `positions`, `units`, `letter_types`.
Master yang di-soft-delete tidak muncul di dropdown form baru. Record dokumen lama tetap valid.

---

## 11. Transaction Boundaries

Lihat NUMBERING-SPEC.md §6–§10 untuk detail transaksi penomoran.

Operasi berikut WAJIB `DB::transaction()`:

| Operasi | Alasan |
|---------|--------|
| Buat dokumen + specialized record | Atomicity |
| Generate nomor AUTO + save document | Harus bersamaan dengan lock pada numbering_sequences |
| Upload file + insert document_files + set superseded | Konsistensi DB; file ditulis sebelum transaksi DB |
| Ubah status dokumen + catat audit | Status change + audit log harus atomik |
| Buat Assignment Letter + pivot rows | Semua baris pivot atau rollback semua |
| Import data lama (per sheet; IMPORT-MAPPING.md §10) | Satu transaksi per sheet; sheet gagal rollback seluruhnya; idempoten via `legacy_source` |

---

## 12. Concurrency Handling

Lihat NUMBERING-SPEC.md §10 untuk detail lengkap.

### 12.1 Numbering (Critical)

`SELECT FOR UPDATE` pada baris `numbering_sequences` yang relevan (seri+tahun).
Dua request bersamaan akan serial karena yang kedua menunggu lock.
Tidak ada race condition nomor duplikat untuk mode AUTO (DEC-FD17, DEC-N02).

### 12.2 Dokumen Concurrent Edit

MVP: **last-write-wins** (tidak ada optimistic locking).
Mitigasi: audit log dengan `old_values`/`new_values`.

### 12.3 File Upload Concurrent

Version increment dilakukan di dalam `DB::transaction()`.

---

## 13. Validation Strategy

Empat lapisan (dari luar ke dalam):

| Lapisan | Mekanisme | Tujuan |
|---------|-----------|--------|
| 1. HTML5 / Alpine.js | Client-side | UX saja — bukan security |
| 2. Form Request | Server-side, wajib | Business rule, format, relasi |
| 3. Eloquent Model | `$fillable`, `$casts` | Mass assignment protection |
| 4. Database | UNIQUE, FK, NOT NULL, CHECK | Lapisan terakhir, ground truth |

---

## 14. Error Handling

| Kondisi | Response |
|---------|---------|
| Validation gagal | Redirect balik ke form + flash error per-field |
| Authorization 403 | Redirect dengan pesan, log ke audit |
| Not found 404 | Halaman error 404 |
| Duplikat nomor | Validation error: "Nomor ini sudah digunakan pada seri S tahun 2026" |
| File upload gagal | Hapus file fisik jika sudah ditulis; rollback transaction DB |
| Transaction failure | Auto-rollback, log ke `storage/logs/laravel.log` |
| File tidak ada di storage | 404 dengan pesan, log sebagai warning |

---

## 15. Security Considerations

| Aspek | Implementasi |
|-------|-------------|
| Authentication | Laravel session + bcrypt |
| CSRF | `@csrf` token pada semua form mutating |
| Authorization | Backend Policy + Gate, bukan hanya UI |
| SQL Injection | Eloquent parameterized query, hindari raw SQL tanpa binding |
| XSS | Blade `{{ }}` auto-escape — hindari `{!! !!}` kecuali trusted data |
| Mass Assignment | `$fillable` pada semua model |
| File Upload | Whitelist MIME + extension, UUID filename, storage di private/ |
| File Execution | storage/app/private bukan di public/ |
| Path Traversal | Gunakan `Storage::disk()->get()`, bukan `file_get_contents($userInput)` |
| Rate Limiting | throttle:5,1 pada route login |
| Session Fixation | `session()->regenerate()` setelah login |
| Sensitive Data | Audit log tidak menyimpan password atau token |

---

## 16. Backup & Recovery

| Aspek | Implementasi |
|-------|-------------|
| Database backup | mysqldump harian via scheduled command atau cron |
| File backup | Sinkronisasi `storage/app/private/` harian |
| Retensi backup | Dikonfigurasi sesuai kebijakan instansi |
| Soft delete | Arsip tidak terhapus tanpa tindakan eksplisit administrator |
| Audit log | Append-only — riwayat tidak bisa dihapus sembarangan |

<!-- TODO-OWNER: Kebijakan backup dan retensi backup belum dikonfirmasi ke Kemenhaj. Lihat KEMENHAJ-CONFIRMATION-QUESTIONS.md Gelombang 2 butir 9. -->

---

## 17. Proposed Directory Structure

```
app/
  Http/
    Controllers/
      Auth/
        LoginController.php
      Letters/
        IncomingLetterController.php
        OutgoingLetterController.php
        AssignmentLetterController.php
        TravelOrderController.php
        DecreeController.php
        LeaveRequestController.php
      Master/
        EmployeeController.php
        PositionController.php
        UnitController.php
        LetterTypeController.php
        LetterNatureController.php
        LeaveTypeController.php
        SignatoryController.php
        NumberingRuleController.php
      Admin/
        UserController.php
        RoleController.php
        AuditLogController.php
        SettingController.php
      ArchiveController.php
      DashboardController.php
      FileController.php
    Requests/
      Auth/
        LoginRequest.php
      Letters/
        StoreIncomingLetterRequest.php
        UpdateIncomingLetterRequest.php
        StoreOutgoingLetterRequest.php
        StoreAssignmentLetterRequest.php
        StoreTravelOrderRequest.php
        StoreDecreeRequest.php
        StoreLeaveRequestRequest.php
      File/
        UploadFileRequest.php
  Models/
    User.php
    Role.php
    Permission.php
    Unit.php
    Position.php
    Employee.php
    LetterType.php
    LetterNature.php
    LeaveType.php
    Signatory.php
    NumberingRule.php
    NumberingRuleCategory.php
    NumberingSequence.php
    Setting.php
    Document.php
    OutgoingLetter.php
    IncomingLetter.php
    TravelOrder.php
    AssignmentLetter.php
    AssignmentLetterEmployee.php
    Decree.php
    LeaveRequest.php
    Disposition.php
    DocumentFile.php
    AuditLog.php
    LetterTemplate.php
  Policies/
    DocumentPolicy.php
    EmployeePolicy.php
    UserPolicy.php
    AuditLogPolicy.php
    NumberingRulePolicy.php
    FilePolicy.php
  Services/
    NumberingService.php
    DocumentService.php
    FileService.php
    AuditService.php
    DispositionService.php

database/
  migrations/
    (satu file per tabel, urut dependency)
  seeders/
    DatabaseSeeder.php
    RolePermissionSeeder.php
    LetterNatureSeeder.php
    LeaveTypeSeeder.php
    LetterTypeSeeder.php
    NumberingRuleSeeder.php
    SettingSeeder.php
```

**Catatan seeder:** Jangan buat seeder `numbering_rules` untuk Cuti (DEC-Q14-auto masih PENDING). Jangan buat seeder untuk SK/SE (format tidak baku). Jangan buat seeder untuk Surat Masuk (DEC-FD13).

---

## 18. Dependency Boundaries

```
Controller  →  Service  →  Model
Controller  →  FormRequest (validate + authorize)
Controller  →  Policy (via $this->authorize())
Service     →  Model
Service     →  AuditService
AuditService → AuditLog (Model)
Policy      →  User, Permission
```

**Aturan:**
- Model tidak boleh memanggil Service
- Controller tidak boleh berisi business logic kompleks
- `NumberingService` tidak boleh dipanggil dari Model Observer tanpa transaction context yang sudah ada
- Policy tidak boleh mengakses Service — hanya User dan Permission model

---

## 19. Pending Requirements — Impact on Architecture

### NR-01 — Kriteria "lengkap" per modul (NEEDS_REVIEW)
Sebagian diselesaikan oleh DEC-N09: nomor wajib sebelum final hanya untuk 3 kategori.
Status `belum_lengkap` dan `lengkap` ditetapkan manual oleh operator. Tidak ada auto-transition berbasis rule. Tidak ada perubahan schema.

### NR-02 — Tabel decrees overhead (NEEDS_REVIEW)
Tetap pertahankan sebagai placeholder. Jika field khusus SK/SE muncul, mudah ditambah.

### NR-03 — Soft delete numbering_rules (NEEDS_REVIEW)
Gunakan `is_active` flag saja. Tidak ada `deleted_at` pada `numbering_rules`.

### NR-04 — letter_type_id wajib di documents (NEEDS_REVIEW)
Nullable di DB; required di Form Request untuk modul yang memerlukan (Surat Keluar, SK/SE).

### DEC-Q14-auto — Auto numbering Cuti (PENDING_CONFIRMATION)
Schema sudah siap. Tidak buat seeder `numbering_rules` untuk Cuti sebelum dikonfirmasi.

---

## Riwayat Perubahan

| Versi | Tanggal | Perubahan | Alasan |
|---|---|---|---|
| 1.0 | 19 November 2026 | Dibuat | Dasar untuk ERD dan implementasi |
| 1.1 | 6 Desember 2026 | §7 Numbering diganti ringkasan + rujukan ke NUMBERING-SPEC.md; §3.2 NumberingService diperbarui (pilih seri, counter per seri+tahun, retry deadlock/1062); §5.3 permission diseragamkan ke documents.* (jamak), tambah documents.correct; §6.3 tambah aturan nomor wajib sebelum final hanya 3 kategori (DEC-N09); §6.4 tambah langkah Surat Tugas (periode, pivot manual) dan SPD (wajib dari Surat Tugas); §8.1 path pakai YEAR(document_date); §8.2 upload flow: file ditulis SEBELUM commit DB, hapus file jika transaksi gagal; §8.3 tambah external_link redirect; §9.1 tambah hardening audit_logs; §10.1 hierarki diperbarui (seri ↔ kategori); §11–§12 rujukan NUMBERING-SPEC.md; model baru NumberingRuleCategory, NumberingSequence; hapus pseudo-code lama yang bertentangan | Terapkan ERD-v1.1-DELTA.md; keputusan owner 6 Des 2026 |
| 1.2 | 6 Desember 2026 | §8.5 tambah kalimat documents.view melihat semua versi (DEC-Q17-pol); §8.2 perbaiki kalimat penutup upload flow (file yatim mungkin terjadi, perlu cleanup job); perbarui header ke v1.2 dan Dasar ke v3.1 | Langkah 4 review + kerapian |
| 1.3 | 6 Desember 2026 | Integrasikan PERMISSION-MATRIX.md v1.0: §5.3 diganti daftar 21 permission; §5.4 diganti 11 Policy dari §7; §6.2 tambah tabel Permission per transisi; §9.2 tambah aksi export; §3.1 tambah Admin\ImportController | PERMISSION-MATRIX.md v1.0 disetujui |
| 1.4 | 7 Desember 2026 | §3.1 ImportController ditandai P1 (UI impor) dan migrasi awal via CLI `import:legacy-workbook`; §5.3 `import.manage` Tahap jadi "P1 (UI impor; migrasi awal via CLI)"; §5.4 ImportPolicy ditandai P1; §11 baris Import diselaraskan ke IMPORT-MAPPING.md §10 (satu transaksi per sheet, idempoten via legacy_source); Dasar tambah IMPORT-MAPPING.md | Integrasi IMPORT-MAPPING.md v1.0 |
