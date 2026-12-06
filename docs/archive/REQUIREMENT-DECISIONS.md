> ⚠️ SUPERSEDED (6 Des 2026). Dokumen arsip. Jangan dijadikan acuan implementasi. Sumber yang berlaku: docs/DECISION-REGISTER.md, docs/NUMBERING-SPEC.md, docs/ERD.md, docs/ARCHITECTURE.md.

# REQUIREMENT DECISIONS

**Versi:** 3.1 (Uniqueness & Cuti Numbering Clarification)
**Tanggal:** 19 November 2026
**Status:** Aktif — 16 keputusan bisnis telah dikonfirmasi Kemenhaj
**Dasar:** PRD v1.0, AGENTS.md, REQUIREMENT-ANALYSIS.md, Konfirmasi Kemenhaj Tabanan

---

## Panduan Membaca

| Kategori | Artinya |
|----------|---------|
| FINAL BUSINESS DECISION (FBD) | Dikonfirmasi oleh pihak Kemenhaj atau berasal dari PRD eksplisit |
| FINAL TECHNICAL DECISION (FTD) | Keputusan teknis murni, tidak bergantung kebijakan bisnis |
| PENDING_CONFIRMATION (PC) | Masih menunggu keputusan — sedikit tersisa |
| REJECTED ASSUMPTION (RA) | Asumsi yang tidak boleh digunakan |
| NEEDS_REVIEW (NR) | Perlu analisis lebih lanjut |

Sumber: [PRD] | [KEMENHAJ] dikonfirmasi langsung | [TECHNICAL] keputusan teknis | [ASSUMPTION] masih asumsi

**CATATAN FORMAT NOMOR:** Format dari Excel lama adalah data contoh arsip, BUKAN kebijakan resmi.
Format yang dikonfirmasi Kemenhaj ada di BAGIAN D dokumen ini.

---

## BAGIAN A — Authentication & User

### DEC-Q01 — Login Identifier
**Kategori:** FINAL TECHNICAL DECISION [TECHNICAL]
**Keputusan:** Login menggunakan email sebagai identifier. Tidak ada kolom username terpisah.
**Dampak DB:** Tabel users memiliki email sebagai identifier login.
**Blocking:** Tidak.

---

### DEC-A19 — users.employee_id Nullable
**Kategori:** FINAL TECHNICAL DECISION [TECHNICAL]
**Keputusan:** users.employee_id nullable. Tidak semua user adalah pegawai (admin, superadmin).
**Blocking:** Tidak.

---

## BAGIAN B — Master Data

### DEC-Q02 — NIP/NIK Pegawai
**Kategori:** FINAL BUSINESS DECISION [KEMENHAJ]
**Keputusan:** NIP/NIK adalah atribut Master Pegawai, bersifat optional/nullable.
**Konfirmasi Kemenhaj:** NIP/NIK bukan bagian wajib dari pencatatan setiap surat.
**Implementasi DB (MySQL):** UNIQUE KEY uk_employee_number (employee_number).
MySQL secara native mengizinkan banyak NULL pada kolom UNIQUE tanpa syntax khusus.
JANGAN menyebut 'partial unique index' — itu fitur PostgreSQL, tidak ada di MySQL.
**Blocking:** Tidak.

---

### DEC-Q03-schema — Skema Tabel letter_natures
**Kategori:** FINAL TECHNICAL DECISION [TECHNICAL]
**Keputusan:** Skema tabel letter_natures (id, name, code, is_active, timestamps) sudah final.
**Blocking:** Tidak.

---

### DEC-Q03-data — Data Sifat Surat
**Kategori:** FINAL BUSINESS DECISION [KEMENHAJ]
**Konfirmasi Kemenhaj:** Daftar sifat surat yang digunakan: Biasa, Penting, Rahasia.
**JANGAN** menambahkan 'Sangat Rahasia' sebagai data default.
**Seeder (nilai final):** Biasa, Penting, Rahasia.
**Blocking:** Tidak.

---

### DEC-Q18-schema — Tabel leave_types
**Kategori:** FINAL TECHNICAL DECISION [TECHNICAL]
**Keputusan:** Gunakan tabel leave_types (fleksibel, tambah jenis tanpa migrasi).
**Blocking:** Tidak.

---

### DEC-Q18-data — Data Jenis Cuti
**Kategori:** FINAL BUSINESS DECISION [KEMENHAJ]
**Konfirmasi Kemenhaj:** Jenis cuti yang digunakan:
  1. Tahunan
  2. Besar
  3. Sakit
  4. Alasan Penting
  5. Melahirkan
  6. Di Luar Tanggungan Negara
**Seeder (nilai final):** Gunakan daftar di atas.
**Blocking:** Tidak.

---

## BAGIAN C — Arsitektur Database

### DEC-Q04 — FK Eksplisit per Tabel Specialized
**Kategori:** FINAL TECHNICAL DECISION [TECHNICAL]
**Keputusan:** FK eksplisit. TIDAK menggunakan polymorphic (documentable_type/id).
**Kolom documentable_type dan documentable_id TIDAK dibuat.**
**Kolom document_type VARCHAR tetap ada di documents sebagai discriminator.**
**Setiap tabel specialized:** document_id BIGINT UNSIGNED NOT NULL UNIQUE FK ke documents.id
**Blocking:** Tidak.

---

### DEC-A04 — Soft Delete
**Kategori:** FINAL BUSINESS DECISION [PRD BR-008]
**Keputusan:** Soft delete wajib pada: users, employees, documents, positions, units, letter_types.
**Pengecualian:** audit_logs (append-only). document_files menggunakan status active/superseded.
**Blocking:** Tidak.

---

### DEC-Q06 — SK/SE via letter_types
**Kategori:** FINAL TECHNICAL DECISION [TECHNICAL]
**Keputusan:** Pembedaan SK vs SE via documents.letter_type_id -> letter_types.code. Kolom decree_type TIDAK dibuat.
**Catatan:** Jika tabel decrees tidak memiliki field spesifik selain document_id, perlu evaluasi apakah tabel ini diperlukan saat ERD.
**Blocking:** Tidak.

---

### DEC-Schema-ny — Kolom numbering_year di Documents
**Kategori:** FINAL TECHNICAL DECISION [TECHNICAL]
**Keputusan:** Kolom numbering_year SMALLINT UNSIGNED NULL di tabel documents.
**Alasan nama numbering_year:** Tahun penomoran bisa berbeda dari tahun dokumen.
**JANGAN** mengekstrak/parsing tahun dari string letter_number.
**Nullable:** Ya — draft belum punya nomor.
**Kapan diisi:** Saat nomor pertama kali diterbitkan.
**Blocking:** Tidak. Kolom ini diperlukan untuk mendukung uniqueness pada tiga kategori yang diwajibkan (Surat Keluar, Surat Tugas, SPD). Detail constraint ditetapkan pada fase ERD.

---

### DEC-Q05 — Surat Tugas: Multiple Assigned Employees
**Kategori:** FINAL BUSINESS DECISION [KEMENHAJ]
**Konfirmasi Kemenhaj:** Satu Surat Tugas dapat menugaskan beberapa pegawai sekaligus.
**Contoh pegawai yang dapat ditugaskan dalam satu surat:** Muh. Kodri, Naisah Astiawa, Syifa Imani Balqis, Bagas Sakti Mubarok, M. Aufa Oktavin Ramadani, dan lainnya.
**Penyusun tetap satu orang.**
**Arsitektur:** Tabel pivot assignment_letter_employees wajib dibuat.
**Skema pivot:** assignment_letter_employees(id, assignment_letter_id FK, employee_id FK, position_snapshot VARCHAR NULL, rank_snapshot VARCHAR NULL, notes TEXT NULL, created_at)
**Relasi:** assignment_letters (1) -> (N) assignment_letter_employees -> (N) employees (many-to-many)
**Blocking:** Tidak lagi — keputusan sudah FINAL.

---

## BAGIAN D — Numbering System

### DEC-FD13 — Surat Masuk: Tanpa Auto-Numbering Internal
**Kategori:** FINAL BUSINESS DECISION [PRD BR-004] [AGENTS.md]
**Keputusan:** Surat Masuk menggunakan nomor eksternal dari pengirim.
**Kolom:** incoming_letters.external_letter_number NOT NULL.
**JANGAN** masukkan Surat Masuk ke sistem numbering_rules.
**Blocking:** Tidak.

---

### DEC-FD19 — Dua Mode Numbering
**Kategori:** FINAL BUSINESS DECISION [PRD Section 10] [AGENTS.md]
**Keputusan:** Tepat dua mode: auto dan manual. Tidak ada mode ketiga.
**Blocking:** Tidak.

---

### DEC-FD18 — Numbering Harus Configurable
**Kategori:** FINAL TECHNICAL DECISION [AGENTS.md]
**Keputusan:** Format nomor dari tabel numbering_rules, tidak boleh di-hardcode.
**Format dikonfirmasi Kemenhaj sebagai contoh (lihat DEC-Q11), bukan nilai hardcode.**
**Blocking:** Tidak.

---

### DEC-FD17 — Concurrency Numbering
**Kategori:** FINAL TECHNICAL DECISION [PRD Section 11.1]
**Keputusan:** DB transaction + SELECT ... FOR UPDATE pada numbering_rules.current_sequence.
**Blocking:** Tidak.

---

### DEC-Q11 — Format Nomor yang Dikonfirmasi
**Kategori:** FINAL BUSINESS DECISION [KEMENHAJ]
**Konfirmasi Kemenhaj:**
  Surat Keluar: prefix S-, contoh: S-02/KK.17.03/2026
  Surat Tugas: prefix ST-, contoh: ST-69/KK.17.03/2026
  SPD: prefix S-, sequence TERPISAH dari Surat Keluar (tidak boleh bercampur)
  SK: format bervariasi, tidak ada satu format baku
  SE: format bervariasi, tidak ada satu format baku
  Cuti: nomor bersifat opsional (nullable), belum ada format nomor Cuti yang ditetapkan
**Implementasi:** Seeder numbering_rules menggunakan format yang dikonfirmasi di atas.
**PENTING:** Kode KK.17.03 kemungkinan kode kantor — masukkan sebagai bagian pattern configurable di numbering_rules, tidak hardcode.
**Catatan:** Format SK dan SE bervariasi dan tidak ada format baku — jangan membuat seeder numbering_rules untuk SK/SE.
Format Cuti belum ditetapkan — jangan membuat seeder numbering_rules untuk Cuti.
**Blocking:** Tidak.

---

### DEC-Q12-arch — Arsitektur reset_period
**Kategori:** FINAL TECHNICAL DECISION [TECHNICAL]
**Keputusan:** Kolom reset_period (never/yearly/monthly) di numbering_rules — configurable per rule.
**Logic reset harus idempotent.**
**Blocking:** Tidak.

---

### DEC-Q12-data — Nilai Default Reset Sequence
**Kategori:** FINAL BUSINESS DECISION [KEMENHAJ]
**Konfirmasi Kemenhaj:** Sequence nomor kembali ke 1 setiap tahun.
**Default seeder:** reset_period = 'yearly' untuk semua kategori.
**Blocking:** Tidak.

---

### DEC-Q09 — Scope Uniqueness Nomor Surat
**Kategori:** FINAL BUSINESS DECISION [KEMENHAJ]
**Konfirmasi Kemenhaj:** Nomor surat wajib unik hanya pada tiga kategori berikut:
  - Surat Keluar: nomor unik dalam kategori Surat Keluar per tahun penomoran
  - Surat Tugas: nomor unik dalam kategori Surat Tugas per tahun penomoran
  - SPD: nomor unik dalam kategori SPD per tahun penomoran

**Kategori berikut TIDAK memiliki aturan uniqueness nomor internal:**
  - Surat Masuk: nomor berasal dari pihak eksternal, tidak melalui sistem penomoran internal
  - SK: tidak ada aturan uniqueness berdasarkan keputusan bisnis
  - SE: tidak ada aturan uniqueness berdasarkan keputusan bisnis
  - Cuti: tidak ada aturan uniqueness berdasarkan keputusan bisnis

**Nomor antar-kategori TIDAK harus unik.**
Contoh yang diperbolehkan: Surat Keluar S-02/KK.17.03/2026 dan SPD S-02/KK.17.03/2026 boleh ada bersamaan.

**Implementasi database:**
Mekanisme database harus mampu menegakkan uniqueness hanya pada tiga kategori yang diwajibkan.
Tidak ada satu unique constraint global yang berlaku untuk seluruh tabel documents.
Detail implementasi SQL ditetapkan pada fase ERD/migration, bukan pada tahap requirement ini.

**Blocking:** Tidak.
---

### DEC-Q13 — SPD Numbering
**Kategori:** FINAL BUSINESS DECISION [KEMENHAJ]
**Konfirmasi Kemenhaj:** SPD memiliki nomor resmi dengan prefix S-.
**SPD menggunakan sequence TERSENDIRI** — tidak boleh bercampur dengan sequence Surat Keluar.
**Implementasi:** Dua baris di numbering_rules:
  Rule 1: document_category='outgoing_letter', prefix='S-' (untuk Surat Keluar)
  Rule 2: document_category='travel_order', prefix='S-' (untuk SPD, sequence terpisah)
**Uniqueness:** Unique dalam kategori travel_order saja (sesuai DEC-Q09).
**Contoh valid:** Surat Keluar S-02 dan SPD S-02 boleh ada di tahun yang sama.
**Blocking:** Tidak.

---

### DEC-Q14 — Cuti: Nomor Opsional
**Kategori:** FINAL BUSINESS DECISION [KEMENHAJ] (parsial — lihat PENDING di bawah)
**Konfirmasi Kemenhaj:** Cuti kadang memiliki nomor dan kadang tidak memiliki nomor.

**Aturan yang sudah dikonfirmasi:**
  - Nomor Cuti bersifat opsional (nullable)
  - Kolom letter_number di documents harus nullable untuk kategori Cuti
  - Belum ada format nomor Cuti yang ditetapkan — jangan mengarang format
  - Jangan mengasumsikan format Cuti mengikuti format Surat Keluar atau Surat Tugas
  - Tidak ada aturan uniqueness nomor untuk Cuti berdasarkan keputusan bisnis

**Aturan yang BELUM dikonfirmasi (PENDING DEC-Q14-auto):**
  - Apakah Cuti menggunakan automatic numbering (mode AUTO) jika nomor tersedia?
  - Mekanisme pemberian nomor pada Cuti belum ditetapkan

**Requirement sementara:**
  Nomor Cuti bersifat opsional. Jika nomor tersedia, nomor dapat dicatat secara manual sesuai dokumen aktual.
  Automatic numbering untuk Cuti belum ditetapkan dan tidak boleh diasumsikan.

**Blocking:** Tidak untuk schema (letter_number nullable sudah cukup).
---

## BAGIAN E — Status Dokumen

### DEC-A20 — Status Dokumen dan State Transitions
**Kategori:** FINAL TECHNICAL DECISION [PRD + KEMENHAJ]

**Klasifikasi status:**

| Status | Klasifikasi | Definisi |
|--------|-------------|----------|
| draft | Workflow Status | Dokumen baru dibuat, dapat diedit bebas |
| belum_lengkap | Workflow Status | Data minimal ada tapi file/data pendukung belum lengkap |
| lengkap | Workflow Status | Semua data dan file tersedia, siap difinalkan |
| final | Workflow Status | Dokumen resmi, terlindungi dari edit sembarangan |
| salah_nomor | Correction State | Nomor ditemukan salah, perlu koreksi |
| batal | Cancellation State | Dokumen dibatalkan, tidak berlaku lagi |

**State transitions yang valid:**
  draft -> belum_lengkap -> lengkap -> final
  draft -> lengkap (shortcut jika semua data langsung lengkap)
  lengkap -> belum_lengkap (data berubah/dihapus)
  final/lengkap -> salah_nomor -> lengkap/final (setelah nomor dikoreksi)
  draft/belum_lengkap/lengkap/final/salah_nomor -> batal
  batal: terminal state, tidak bisa kembali ke status apapun
  final: tidak bisa mundur tanpa permission khusus

**Status per modul:**

| Status | Keluar | Masuk | SPD | Tugas | SK/SE | Cuti |
|--------|:------:|:-----:|:---:|:-----:|:-----:|:----:|
| draft | V | V | V | V | V | V |
| belum_lengkap | V | V | V | V | V | V |
| lengkap | V | V | V | V | V | V |
| final | V | V | V | V | V | V |
| salah_nomor | V | V* | V | V | V | V |
| batal | V | V | V | V | V | V |

*salah_nomor di Surat Masuk = operator menginput nomor eksternal yang keliru dari dokumen fisik.

**Blocking:** Tidak.

---

### DEC-A20-auth — Permission untuk Koreksi dan Pembatalan
**Kategori:** FINAL BUSINESS DECISION [KEMENHAJ]
**Konfirmasi Kemenhaj:** Semua role yang memiliki permission terkait dapat melakukan koreksi/pembatalan.
**JANGAN hard-code berdasarkan nama role.**
**Gunakan permission granular:**
  document.update — untuk edit dokumen
  document.correct — untuk koreksi nomor salah
  document.cancel — untuk membatalkan dokumen
  document.finalize — untuk memfinalkan dokumen
**Blocking:** Tidak.

---

## BAGIAN F — File Management

### DEC-Q16 — Storage Lokal
**Kategori:** FINAL BUSINESS DECISION [PRD]
**Keputusan:** File disimpan di Laravel Storage lokal (storage/app/private). Cloud out of scope MVP.
**Blocking:** Tidak.

---

### DEC-A06 — Generated Filename UUID
**Kategori:** FINAL TECHNICAL DECISION [TECHNICAL]
**Keputusan:** Generated filename menggunakan UUID v4.
**Format path:** {document_type}/{numbering_year}/{uuid}.{ext}
**Blocking:** Tidak.

---

### DEC-A17 — Hash SHA-256
**Kategori:** FINAL TECHNICAL DECISION [TECHNICAL]
**Keputusan:** Hash file menggunakan SHA-256.
**Blocking:** Tidak.

---

### DEC-A11 — Download via Controller
**Kategori:** FINAL TECHNICAL DECISION [PRD] [AGENTS.md]
**Keputusan:** Semua akses file wajib melalui controller dengan permission check dan dicatat di audit log.
**Blocking:** Tidak.

---

### DEC-Q15 — Ukuran Maksimum File
**Kategori (mekanisme):** FINAL TECHNICAL DECISION [TECHNICAL]
**Kategori (nilai default):** TECHNICAL DEFAULT — bukan kebijakan Kemenhaj
**Konfirmasi Kemenhaj:** Tidak ada angka batas ukuran file yang ditetapkan oleh instansi.
**Mekanisme:** Batas ukuran file bersifat configurable, disimpan di tabel settings (key='max_file_upload_mb'). Admin dapat mengubah tanpa deploy ulang.
**Nilai default teknis untuk MVP:** 10 MB — ini adalah nilai implementasi teknis, BUKAN kebijakan resmi Kemenhaj.
**JANGAN** menyebut 10 MB sebagai angka yang ditetapkan atau dikonfirmasi Kemenhaj.
**Blocking:** Tidak.
---

### DEC-Q17 — File Versioning
**Kategori (mekanisme):** FINAL TECHNICAL DECISION
**Kategori (kebijakan akses):** FINAL BUSINESS DECISION [KEMENHAJ]
**Konfirmasi Kemenhaj:** Versi file lama boleh dilihat oleh user yang memiliki akses terhadap dokumen tersebut.
**Mekanisme (FINAL):** Setiap upload menambah record baru. version incremental. status: active/superseded. File fisik lama tidak auto-delete.
**Kebijakan:** Permission documents.view sudah cukup untuk melihat semua versi dokumen yang bersangkutan.
**Blocking:** Tidak.

---

## BAGIAN G — Authorization

### DEC-AuthArch — Authorization Architecture
**Kategori:** FINAL TECHNICAL DECISION [AGENTS.md] [PRD]
**Keputusan:** Laravel Policy per model, permission-based Gate, roles-permissions N:N.
**Authorization di backend wajib** — TIDAK hanya sembunyikan tombol di UI.
**Blocking:** Tidak.

---

### DEC-Q10 — Ownership vs Permission-Based untuk Edit
**Kategori:** FINAL BUSINESS DECISION [KEMENHAJ]
**Konfirmasi Kemenhaj:** Operator BOLEH mengedit dokumen yang dibuat operator lain.
**Authorization tetap permission-based** — siapa yang punya permission documents.update bisa edit.
**WAJIB:** Setiap perubahan harus meninggalkan riwayat di audit log, mencakup:
  - Siapa yang mengubah (user_id)
  - Waktu perubahan (created_at)
  - Dokumen yang diubah (record_type + record_id)
  - Data sebelum dan sesudah (old_values + new_values)
  - Alasan/keterangan perubahan (notes — wajib diisi saat edit dokumen orang lain)
**Implikasi schema:** Tabel audit_logs sudah mencakup semua field di atas. Field notes perlu diisi saat edit.
**Blocking:** Tidak.

---

## BAGIAN H — Modul Spesifik

### DEC-Q07 — Perhitungan Lama Cuti
**Kategori (schema):** FINAL TECHNICAL DECISION
**Kategori (kalkulasi):** FINAL BUSINESS DECISION [KEMENHAJ]
**Konfirmasi Kemenhaj:** Lama cuti mengikuti aturan tertentu dan diinput manual.
**JANGAN** menghitung duration_days secara otomatis berdasarkan selisih tanggal.
**Schema:** duration_days SMALLINT UNSIGNED NULL — aman.
**UI:** Kolom input manual oleh operator. Boleh tampilkan selisih end_date - start_date sebagai informasi saja.
**Blocking:** Tidak.

---

### DEC-Q08 — Disposisi Surat Masuk: Multiple Recipients
**Kategori:** FINAL BUSINESS DECISION [KEMENHAJ]
**Konfirmasi Kemenhaj:** Surat masuk dapat didisposisikan kepada beberapa penerima sekaligus.
**Contoh penerima:** Muh. Kodri S.Ag (Kepala), Naisah Astiawa S.Hi (TU).
**Arsitektur:** Tabel dispositions dengan relasi 1 incoming_letter -> N dispositions (satu record per penerima).
**Skema dispositions:**
  id, incoming_letter_id FK, employee_id FK nullable, recipient_name VARCHAR nullable,
  instruction TEXT, disposition_date DATE, status VARCHAR, notes TEXT, created_at, updated_at
**Catatan:** employee_id nullable + recipient_name nullable — satu dari keduanya harus diisi.
**CHECK constraint:** CHECK (employee_id IS NOT NULL OR recipient_name IS NOT NULL) — MySQL 8.0.16+.
**Multiple penerima:** Buat N record dispositions, satu per penerima.
**Blocking:** Tidak.

---

## BAGIAN I — Migrasi Data

### DEC-A08 — Penyusun: composer_id + Override Column
**Kategori:** FINAL TECHNICAL DECISION [TECHNICAL]
**Keputusan:** composer_id FK -> employees sebagai target sistem baru.
**Tambahan untuk migrasi:** composer_name_override VARCHAR(200) NULL pada tabel outgoing_letters, travel_orders, assignment_letters, decrees, leave_requests.
**Alasan:** Excel lama menyimpan nama Penyusun sebagai teks bebas. Data historis tidak boleh hilang saat migrasi.
**Blocking:** Tidak.

---

## BAGIAN J — Audit & Riwayat Perubahan

### DEC-A12 — Audit Log Append-Only
**Kategori:** FINAL BUSINESS DECISION [PRD]
**Keputusan:** Tidak ada route DELETE untuk audit_logs. Tabel tidak memiliki deleted_at. Append-only.
**Blocking:** Tidak.

---

### DEC-AuditEdit — Riwayat Perubahan Dokumen
**Kategori:** FINAL BUSINESS DECISION [KEMENHAJ]
**Konfirmasi Kemenhaj:** Setiap perubahan dokumen harus meninggalkan riwayat.
**Requirement:** Audit trail mencakup: who (user_id), when (created_at), what (record_type/id), change (old/new_values), reason (notes).
**Implementasi:** Field notes di audit_logs diisi WAJIB saat operator mengedit dokumen milik operator lain.
**Ini berlaku untuk semua jenis perubahan:** edit metadata, ubah status, koreksi nomor, upload file baru.
**Blocking:** Tidak (audit_logs schema sudah mencakup semua field).

---

## BAGIAN K — Retensi Arsip

### DEC-Q19 — Retensi Arsip
**Kategori (MVP):** FINAL BUSINESS DECISION [KEMENHAJ]
**Konfirmasi Kemenhaj:** Saat ini belum ada kebijakan retensi/JRA yang akan diterapkan dalam aplikasi.
**MVP:** Tidak ada hard delete otomatis. Gunakan soft delete. Tidak ada scheduled permanent deletion.
**Blocking:** Tidak.

---

## BAGIAN L — Approval

### DEC-Q20 — Tidak Ada Approval Workflow di MVP
**Kategori:** FINAL BUSINESS DECISION [PRD Section 4.2]
**Keputusan:** Tidak ada approval workflow di MVP. Status final diset manual oleh operator berwenang.
**Blocking:** Tidak.

---


---

## FINAL BUSINESS DECISIONS

Keputusan bisnis yang sudah terkunci — dikonfirmasi Kemenhaj atau eksplisit dari PRD.

| ID | Keputusan | Sumber |
|----|-----------|--------|
| DEC-Q02 | NIP/NIK nullable, bukan wajib | KEMENHAJ |
| DEC-Q03-data | Sifat surat: Biasa, Penting, Rahasia (tanpa Sangat Rahasia) | KEMENHAJ |
| DEC-Q05 | Surat Tugas: many-to-many dengan pegawai via pivot | KEMENHAJ |
| DEC-Q09 | Uniqueness nomor hanya berlaku untuk Surat Keluar, Surat Tugas, dan SPD; masing-masing unik dalam kategorinya berdasarkan tahun penomoran. SK, SE, Cuti, dan Surat Masuk tidak memiliki kewajiban uniqueness nomor internal. | KEMENHAJ |
| DEC-Q10 | Operator boleh edit surat operator lain (permission-based) | KEMENHAJ |
| DEC-Q11 | Format nomor: S- untuk Keluar, ST- untuk Tugas, S- tersendiri untuk SPD | KEMENHAJ |
| DEC-Q12-data | Sequence reset setiap tahun (yearly) | KEMENHAJ |
| DEC-Q13 | SPD punya nomor resmi, prefix S-, sequence terpisah dari Surat Keluar | KEMENHAJ |
| DEC-Q14 | Cuti: nomor opsional (nullable), belum ada format baku, automatic numbering belum ditetapkan | KEMENHAJ (parsial) |
| DEC-Q15 | Mekanisme configurable via settings; 10 MB adalah nilai default teknis MVP, bukan kebijakan Kemenhaj | TECHNICAL |
| DEC-Q17 | File lama boleh dilihat user yang punya akses dokumen | KEMENHAJ |
| DEC-Q18-data | Jenis cuti: 6 jenis sesuai konfirmasi | KEMENHAJ |
| DEC-Q19 | Tidak ada auto-delete, soft delete, tidak ada scheduled deletion | KEMENHAJ |
| DEC-Q07 | Lama cuti diinput manual, tidak dihitung otomatis | KEMENHAJ |
| DEC-Q08 | Disposisi mendukung multiple recipients (N record per surat) | KEMENHAJ |
| DEC-A20-auth | Koreksi/batal via permission (document.correct, document.cancel) tanpa hardcode role | KEMENHAJ |
| DEC-AuditEdit | Setiap perubahan dokumen wajib meninggalkan riwayat lengkap di audit | KEMENHAJ |
| DEC-FD13 | Surat Masuk tanpa auto-numbering internal | PRD BR-004 |
| DEC-FD19 | Dua mode: auto dan manual saja | PRD Section 10 |
| DEC-A04 | Soft delete wajib 6 entitas | PRD BR-008 |
| DEC-A12 | Audit log append-only | PRD |
| DEC-Q16 | File storage lokal | PRD |
| DEC-Q20 | Tidak ada approval MVP | PRD Section 4.2 |

---

## FINAL TECHNICAL DECISIONS

Keputusan teknis yang sudah terkunci — tidak memerlukan konfirmasi bisnis tambahan.

| ID | Keputusan |
|----|-----------|
| DEC-Q01 | Login via email, tidak ada kolom username |
| DEC-A19 | users.employee_id nullable |
| DEC-Q03-schema | Skema tabel letter_natures |
| DEC-Q18-schema | Tabel leave_types |
| DEC-Q04 | FK eksplisit per tabel specialized, bukan polymorphic |
| DEC-Q06 | SK/SE via letter_types.code |
| DEC-Schema-ny | Kolom numbering_year SMALLINT NULL di documents |
| DEC-FD18 | Format nomor dari numbering_rules, tidak hardcode |
| DEC-FD17 | Concurrency: SELECT FOR UPDATE |
| DEC-Q12-arch | Arsitektur reset_period di numbering_rules |
| DEC-A20 | Status dokumen 6 nilai universal |
| DEC-A20-trans | State transitions terdefinisi |
| DEC-A06 | UUID v4 filename |
| DEC-A17 | SHA-256 hash |
| DEC-A11 | Download via controller |
| DEC-Q15-arch | Mekanisme batas file via settings |
| DEC-Q17-mech | Versioning active/superseded |
| DEC-AuthArch | Laravel Policy + Gate |
| DEC-Q07-schema | duration_days SMALLINT NULL |
| DEC-A08 | composer_id FK + composer_name_override |
| DEC-Q19-mvp | Tidak ada auto-delete MVP |

---

## STILL PENDING

Keputusan yang benar-benar masih belum memiliki jawaban.

| ID | Pertanyaan | Blocking |
|----|-----------|---------|
| NR-01 | Kriteria 'lengkap' per modul (apakah perlu definisi berbeda untuk validasi otomatis saat upload?) | Ringan - hanya mempengaruhi validasi UI |
| NR-02 | Tabel decrees overhead — jika decrees hanya berisi document_id, apakah tabel ini diperlukan? | ERD (minor) |
| NR-03 | Soft delete numbering_rules — perlu deleted_at atau cukup is_active flag? | Migration (minor) |
| NR-04 | letter_type_id wajib di documents — apakah semua dokumen harus memiliki jenis surat? | Validation |
| DEC-Q14-auto | Apakah Cuti menggunakan automatic numbering (mode AUTO) jika nomor tersedia, atau hanya manual? | Ringan - tidak memblokir schema |

---

## BLOCKING ITEMS

Penilaian apakah masih ada keputusan yang memblokir ERD atau migration.

**Tidak ada keputusan KRITIS yang masih memblokir.**

Semua keputusan yang sebelumnya menjadi BLOCKING KRITIS (K-01 s/d K-04) telah dikonfirmasi:
- K-01/Q-05: Surat Tugas many-to-many TERKONFIRMASI -> pivot assignment_letter_employees
- K-02/Q-13: SPD punya nomor resmi TERKONFIRMASI -> numbering_rule tersendiri
- K-03/Q-14: Cuti punya nomor nullable TERKONFIRMASI -> letter_number nullable
- K-04/Q-09: Uniqueness nomor TERKONFIRMASI -> berlaku untuk Surat Keluar, Surat Tugas, dan SPD masing-masing dalam kategorinya; tidak ada global constraint; SK/SE/Cuti/Masuk tidak diwajibkan

Item yang masih PENDING (NR-01 s/d NR-04) adalah keputusan teknis minor yang:
- Tidak memblokir ERD
- Tidak memblokir migration utama
- Dapat diselesaikan saat fase design/ERD

---

## PRE-ARCHITECTURE CHECK

Penilaian kesiapan requirement untuk masuk ke tahap Architecture + ERD.

**STATUS: SIAP untuk Architecture dan ERD**

Semua keputusan utama yang diperlukan untuk membuat ERD sudah final:

| Area | Status |
|------|--------|
| Arsitektur relasi documents (FK vs polymorphic) | FINAL |
| Cardinality Surat Tugas-Pegawai | FINAL (many-to-many) |
| Cardinality disposisi-penerima | FINAL (1:N) |
| Uniqueness nomor surat | FINAL (per document_type) |
| Numbering SPD | FINAL (ada, sequence terpisah) |
| Numbering Cuti | FINAL (nullable, tidak ada uniqueness); auto-numbering PENDING |
| Format nomor | FINAL (configurable) |
| Reset sequence | FINAL (yearly) |
| Status dokumen | FINAL (6 status, state machine terdefinisi) |
| Permission model | FINAL (permission-based, bukan role-hardcode) |
| Audit trail | FINAL (wajib, notes untuk edit dokumen orang lain) |
| File versioning | FINAL |
| Soft delete | FINAL |

**Catatan sebelum masuk Architecture:**
1. Putuskan apakah tabel decrees memiliki field spesifik selain document_id (NR-02).
2. Putuskan apakah numbering_rules menggunakan is_active saja atau soft delete (NR-03).
3. Tentukan apakah letter_type_id wajib di documents atau nullable (NR-04).
4. Definisikan kriteria 'lengkap' per modul jika validasi otomatis diperlukan (NR-01).

Keempat item di atas dapat diselesaikan dalam fase design/ERD tanpa perlu konfirmasi Kemenhaj.

---

*Versi 3.0. 16 keputusan bisnis dikonfirmasi Kemenhaj pada 19 November 2026.*
*Requirement siap untuk Architecture dan ERD.*


