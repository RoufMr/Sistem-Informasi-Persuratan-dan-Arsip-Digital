> ⚠️ SUPERSEDED (6 Des 2026). Dokumen arsip. Jangan dijadikan acuan implementasi. Sumber yang berlaku: docs/DECISION-REGISTER.md, docs/NUMBERING-SPEC.md, docs/ERD.md, docs/ARCHITECTURE.md.

# REQUIREMENT DECISIONS REVIEW
# Sistem Informasi Persuratan dan Arsip Digital Kemenhaj Kabupaten Tabanan

**Dibuat:** 19 November 2026  
**Versi:** 1.0  
**Status:** Review Aktif  
**Dasar Review:** PRD v1.0, AGENTS.md, REQUIREMENT-ANALYSIS.md, REQUIREMENT-DECISIONS.md  

---

## Panduan Membaca

Dokumen ini adalah lapisan review yang mendeteksi masalah, kontradiksi, dan keputusan yang perlu direvisi sebelum masuk ke Architecture dan ERD. Bukan pengganti REQUIREMENT-DECISIONS.md.

| Status Review | Artinya |
|--------------|---------|
| `APPROVED` | Keputusan aman untuk architecture/database |
| `REVISED` | Perlu diperbaiki sebelum digunakan |
| `PENDING_CONFIRMATION` | Harus dikonfirmasi Kemenhaj |
| `NEEDS_DEEPER_REVIEW` | Belum cukup informasi |

---

## Bagian 1 - Deteksi Kontradiksi

### KONTRA-01 - Nullable letter_number vs Unique Constraint

**Dokumen A:** REQUIREMENT-ANALYSIS.md - kolom `letter_number` nullable di `documents`
**Dokumen B:** REQUIREMENT-DECISIONS.md Q-09 - unique constraint `(document_type, letter_number, year_extracted)`
**Masalah:** MySQL memperbolehkan banyak baris NULL pada kolom UNIQUE. Jika `letter_number` nullable (untuk status draft), unique constraint tidak mencegah banyak draft tanpa nomor - yang benar secara fungsional. Namun ketika dokumen sudah punya nomor, constraint ini baru aktif. Desain ini perlu dieksplisitkan agar tidak ambigu.
**Dampak:** Dua dokumen berstatus final tanpa nomor secara teknis lolos constraint. Validasi di application layer wajib melengkapi: nomor harus diisi sebelum dokumen berpindah dari draft.
**Rekomendasi:** Tambahkan application-level rule: `letter_number` WAJIB diisi sebelum status berpindah dari `draft`. DB constraint tetap nullable untuk mengakomodasi state draft. Tambahkan kolom `year SMALLINT UNSIGNED NOT NULL` di `documents` untuk mendukung unique constraint yang bersih.

---

### KONTRA-02 - year_extracted dari String: Tidak Aman

**Dokumen A:** REQUIREMENT-DECISIONS.md Q-09 - unique constraint menyebut `year_extracted` yang diparse dari `letter_number`
**Dokumen B:** REQUIREMENT-ANALYSIS.md - tidak ada kolom `year` terpisah di `documents`
**Masalah:** Format nomor surat belum dikonfirmasi (Q-11 masih PENDING). Parsing tahun dari string nomor sebelum format dikonfirmasi adalah operasi fragile. Jika format berubah, logic parsing rusak.
**Dampak:** Unique constraint tidak dapat dibuat dengan aman berbasis string parsing. Schema akan rapuh.
**Rekomendasi:** Tambahkan kolom `year SMALLINT UNSIGNED NOT NULL` eksplisit di tabel `documents`. Diisi dari `YEAR(document_date)` saat record dibuat. Unique constraint: `UNIQUE(document_type, letter_number, year)`. Tidak ada parsing string.

---

### KONTRA-03 - Penyusun FK vs Data Excel Teks Bebas

**Dokumen A:** REQUIREMENT-DECISIONS.md A-08 - `composer_id` FK ke `employees`, status FINAL
**Dokumen B:** PRD Section 2.1 (Excel baseline) - kolom Penyusun berisi nama teks bebas, bukan ID
**Masalah:** A-08 di-mark FINAL, padahal Excel lama menyimpan teks bebas untuk Penyusun. Data historis berisi nama yang mungkin tidak ada di master pegawai.
**Dampak:** Import data lama akan gagal untuk baris Penyusun yang tidak cocok master. Informasi historis bisa hilang.
**Rekomendasi:** Pertahankan `composer_id` FK sebagai target desain sistem baru. Tambahkan kolom `composer_name_override VARCHAR(200) NULL` untuk data historis yang tidak cocok master. Ini bukan mengubah keputusan bisnis, hanya memastikan migrasi tidak membuang data.

---

### KONTRA-04 - Partial Unique Index: Terminologi Salah untuk MySQL

**Dokumen A:** REQUIREMENT-DECISIONS.md Q-02 - menyebut "partial unique index di MySQL" untuk `employee_number` nullable
**Dokumen B:** Instruksi review - MySQL tidak mendukung partial index (filtered index) seperti PostgreSQL
**Masalah:** MySQL tidak memiliki syntax `CREATE UNIQUE INDEX idx ON t(col) WHERE col IS NOT NULL`. Menyebut "partial unique index" di konteks MySQL menyesatkan developer.
**Dampak:** Developer mengikuti instruksi ini akan kebingungan atau mencari syntax yang tidak ada.
**Rekomendasi:** Perbaiki terminologi di REQUIREMENT-DECISIONS.md: "Gunakan UNIQUE constraint biasa. MySQL secara native mengizinkan banyak NULL pada kolom UNIQUE - tidak perlu syntax khusus. `UNIQUE KEY uk_employee_number (employee_number)` di MySQL sudah benar dan mengizinkan banyak NULL."

---

### KONTRA-05 - Status salah_nomor Dihilangkan dari Surat Masuk

**Dokumen A:** REQUIREMENT-DECISIONS.md A-20 - status `salah_nomor` tidak berlaku untuk Surat Masuk
**Dokumen B:** PRD Section 19 - status baseline mencakup `SALAH_NOMOR`
**Dokumen C:** Excel baseline (PRD Section 2.2) - keterangan arsip Surat Masuk dari workbook menyebut "Salah Nomor surat" sebagai kondisi yang pernah terjadi
**Masalah:** Excel lama menunjukkan kondisi "Salah Nomor" terjadi pada Surat Masuk. Ini berarti operator memasukkan nomor eksternal yang keliru. Menghilangkan status ini menutup kemampuan menandai kesalahan input.
**Dampak:** Operator tidak bisa menandai Surat Masuk yang nomornya salah diketik. Ini kehilangan fitur yang ada di sistem lama.
**Rekomendasi:** Pertahankan status `salah_nomor` untuk Surat Masuk. Bedakan maknanya: untuk surat dengan numbering internal, `salah_nomor` = sistem atau operator membuat nomor salah; untuk Surat Masuk, `salah_nomor` = operator menginput nomor eksternal yang keliru dari dokumen fisik.

---

### KONTRA-06 - Ukuran File 10 MB dinyatakan FINAL tapi PRD minta Konfirmasi

**Dokumen A:** REQUIREMENT-DECISIONS.md Q-15 - dinyatakan FINAL dengan nilai 10 MB
**Dokumen B:** PRD Section 37 - ukuran maksimum file masuk daftar hal yang harus dikonfirmasi instansi
**Masalah:** PRD secara eksplisit memasukkan batas ukuran file sebagai item yang perlu dikonfirmasi. Menetapkan nilai spesifik sebagai FINAL bertentangan dengan instruksi PRD.
**Dampak:** Jika instansi memiliki kebutuhan berbeda, nilai ini perlu diubah setelah deploy.
**Rekomendasi:** Pisahkan: Arsitektur (via `settings`) = FINAL TECHNICAL. Nilai 10 MB = PENDING_CONFIRMATION sebagai placeholder deployment. Ini bukan mengubah implementasi, hanya mengubah status dokumentasi agar lebih jujur.

---

### KONTRA-07 - Kolom year Belum Ada di Desain Documents

**Dokumen A:** REQUIREMENT-ANALYSIS.md - tabel `documents` tidak mencantumkan kolom `year`
**Dokumen B:** REQUIREMENT-DECISIONS.md Q-09 - unique constraint membutuhkan `year`
**Masalah:** Kolom yang dibutuhkan untuk unique constraint tidak ada di desain entity.
**Dampak:** ERD dan migration tidak dapat dibuat dengan benar.
**Rekomendasi:** Tambahkan `year SMALLINT UNSIGNED NOT NULL` ke tabel `documents`. Diisi otomatis dari `YEAR(document_date)` di application layer sebelum insert.

---

### KONTRA-08 - SPD Numbering Internal vs Excel Baseline

**Dokumen A:** REQUIREMENT-DECISIONS.md A-13 - SPD "diterima sementara" menggunakan numbering internal
**Dokumen B:** Excel baseline PRD Section 2.3 - field SPD hanya: No, Tanggal, Nama, Pangkat, Dari Tanggal, Hingga Tanggal, Tujuan, Maksud Tujuan, Penyusun, Unggah File
**Masalah:** Excel SPD tidak memiliki kolom "Nomor Surat", hanya "No" (urut baris). Asumsi A-13 tidak didukung data Excel. Tidak ada kolom nomor surat di baseline sistem lama untuk SPD.
**Dampak:** Jika SPD tidak punya nomor surat, `letter_number` nullable dan tidak ada `numbering_rule` untuk SPD.
**Rekomendasi:** Pertahankan PENDING_CONFIRMATION. Jangan upgrade asumsi A-13. Desain aman: `letter_number` nullable di `documents` untuk semua tipe - SPD tidak dipaksa punya nomor sampai dikonfirmasi.

---

## Bagian 2 - Review Q-01 sampai Q-20

### Q-01 - Login via Email
**Status Lama:** FINAL TECHNICAL  **Status Review:** APPROVED
Didukung PRD FR-001. Murni keputusan teknis. Tidak ada kolom username. Tidak blocking.

---

### Q-02 - NIP/NIK Nullable
**Status Lama:** PENDING_CONFIRMATION  **Status Review:** PENDING_CONFIRMATION - tepat
Perbaikan wajib: Hapus frasa 'partial unique index'. Ganti dengan: UNIQUE KEY biasa, MySQL secara native mengizinkan banyak NULL. Lihat KONTRA-04.

---

### Q-03 - Sifat Surat
**Status Lama:** PENDING_CONFIRMATION  **Status Review:** PENDING_CONFIRMATION - tepat
Pemisahan: Skema tabel letter_natures = FINAL TECHNICAL. Data seeder = PENDING_CONFIRMATION. Blocking untuk seeder, bukan schema.

---

### Q-04 - FK Eksplisit
**Status Lama:** FINAL TECHNICAL  **Status Review:** APPROVED
FK eksplisit lebih maintainable di MySQL. Tidak blocking.

---

### Q-05 - Surat Tugas Cardinality
**Status Lama:** PENDING_CONFIRMATION  **Status Review:** PENDING_CONFIRMATION - tepat. JANGAN upgrade.
Excel tidak memiliki field pegawai sama sekali. Tidak membuktikan satu atau banyak. Label wajib di ERD: ARCHITECTURE OPTION - PENDING BUSINESS CONFIRMATION. Blocking untuk ERD: YA.

---

### Q-06 - SK/SE via letter_types
**Status Lama:** FINAL TECHNICAL  **Status Review:** APPROVED dengan catatan
Jika tabel decrees hanya berisi document_id tanpa field spesifik SK/SE, tabel ini mungkin overhead. Perlu review saat ERD.

---

### Q-07 - Perhitungan Lama Cuti
**Status Lama:** PENDING_CONFIRMATION  **Status Review:** PENDING_CONFIRMATION - tepat
Kolom duration_days nullable integer = FINAL TECHNICAL (aman untuk schema). Aturan kalkulasi = PENDING_CONFIRMATION. Blocking untuk business logic, bukan schema.

---

### Q-08 - Disposisi
**Status Lama:** PENDING_CONFIRMATION  **Status Review:** PENDING_CONFIRMATION - tepat
Tambahan teknis: CHECK (employee_id IS NOT NULL OR recipient_name IS NOT NULL). Pastikan MySQL 8.0.16+ untuk CHECK constraint support.

---

### Q-09 - Scope Uniqueness Nomor
**Status Lama:** PENDING_CONFIRMATION  **Status Review:** PENDING_CONFIRMATION + REVISED
Masalah dari KONTRA-01, KONTRA-02, KONTRA-07: ganti year_extracted dengan kolom year eksplisit di documents. UNIQUE(document_type, letter_number, year). Blocking untuk schema: YA.

---

### Q-10 - Ownership vs Permission-Based
**Status Lama:** PENDING_CONFIRMATION  **Status Review:** PENDING_CONFIRMATION - tepat
Tidak mempengaruhi schema DB. Mempengaruhi Policy logic saja. Blocking untuk schema: Tidak. Blocking untuk Policy: Ya.

---

### Q-11 - Format Nomor Resmi
**Status Lama:** PENDING_CONFIRMATION EXCEL  **Status Review:** PENDING_CONFIRMATION - tepat
Format Excel adalah contoh data arsip, BUKAN kebijakan resmi. Tambahkan ke deployment checklist: seeder numbering_rules harus diupdate admin sebelum produksi.

---

### Q-12 - Sequence Reset Tahunan
**Status Lama:** PENDING_CONFIRMATION  **Status Review:** PENDING_CONFIRMATION - tepat
Arsitektur reset_period sudah final. Logic reset harus idempotent. Blocking untuk business logic, bukan schema.

---

### Q-13 - SPD Numbering
**Status Lama:** PENDING_CONFIRMATION  **Status Review:** PENDING_CONFIRMATION - tepat. JANGAN upgrade.
Dari KONTRA-08: Excel SPD tidak ada kolom Nomor Surat. letter_number nullable aman untuk semua tipe. Blocking untuk validation logic, bukan schema.

---

### Q-14 - Cuti Numbering
**Status Lama:** PENDING_CONFIRMATION  **Status Review:** PENDING_CONFIRMATION - tapi lebih terdukung dari Q-13
Excel Cuti memiliki kolom Nomor (berbeda dari kolom No SPD). Mengindikasikan nomor formal ada. Tetap PENDING karena format belum dikonfirmasi.

---

### Q-15 - Ukuran File
**Status Lama:** FINAL  **Status Review:** REVISED
Dari KONTRA-06: PRD Section 37 eksplisit minta konfirmasi instansi. Arsitektur via settings = FINAL TECHNICAL. Nilai 10 MB = PENDING_CONFIRMATION sebagai placeholder.

---

### Q-16 - Lokasi Storage
**Status Lama:** FINAL PRD  **Status Review:** APPROVED
PRD eksplisit: cloud out of scope MVP. Tidak blocking.

---

### Q-17 - File Versioning
**Status Lama:** NEEDS_REVIEW  **Status Review:** NEEDS_REVIEW - dapat dipisah
Mekanisme teknis = FINAL TECHNICAL: version incremental, status active/superseded, tidak auto-delete, query default filter active. Kebijakan bisnis = PENDING_CONFIRMATION. Blocking untuk schema: Tidak.

---

### Q-18 - Jenis Cuti
**Status Lama:** PENDING_CONFIRMATION  **Status Review:** PENDING_CONFIRMATION - tepat
PP 11/2017 basis yang baik. Kemenhaj sebagai instansi vertikal Kemenag mungkin punya ketentuan Kemenag tambahan. Blocking untuk seeder.

---

### Q-19 - Retensi Arsip
**Status Lama:** PENDING_CONFIRMATION  **Status Review:** PENDING_CONFIRMATION - tepat untuk nilai
Keputusan tidak ada auto-delete di MVP = FINAL TECHNICAL. Soft delete cukup untuk MVP. Tidak blocking untuk MVP.

---

### Q-20 - Approval Workflow
**Status Lama:** FINAL PRD  **Status Review:** APPROVED
PRD Section 4.2 eksplisit: approval multi-level out of scope MVP. Status final diset manual oleh operator berwenang.

---


## Bagian 3 - Review A-01 sampai A-20

A-01 Login via Email: FINAL -> APPROVED. Didukung PRD.
A-02 Sequence Reset: PENDING -> PENDING tepat. Jangan upgrade.
A-03 Scope Uniqueness: PENDING -> PENDING + catatan kolom year eksplisit diperlukan di documents.
A-04 Soft Delete: FINAL -> APPROVED. PRD BR-008 eksplisit.
A-05 Local Storage: FINAL -> APPROVED. PRD eksplisit.
A-06 UUID v4: FINAL -> APPROVED. Keputusan teknis.
A-07 FK Eksplisit: FINAL -> APPROVED.
A-08 Penyusun FK: FINAL -> REVISED. Tambahkan composer_name_override VARCHAR NULL untuk data historis migrasi. Lihat KONTRA-03.
A-09 Jenis Cuti Tabel: FINAL -> APPROVED. Tidak perlu migrasi untuk jenis baru.
A-10 Sifat Surat Default: PENDING -> PENDING tepat. Skema FINAL, seeder PENDING.
A-11 Download via Controller: FINAL -> APPROVED. AGENTS.md + PRD eksplisit.
A-12 Audit Append-Only: FINAL -> APPROVED. Tidak ada route DELETE.
A-13 SPD Numbering Internal: PENDING -> PENDING. JANGAN upgrade. Excel tidak mendukung asumsi ini.
A-14 Cuti Numbering Internal: PENDING -> PENDING. Lebih terdukung Excel dari A-13 tapi tetap perlu konfirmasi.
A-15 Surat Tugas Banyak Pegawai: PENDING -> PENDING. ARCHITECTURE OPTION saja. Jangan masukkan ke ERD sebagai fakta.
A-16 Ukuran File 10 MB: FINAL -> REVISED. Nilai pending, arsitektur FINAL TECHNICAL. Lihat KONTRA-06.
A-17 SHA-256: FINAL -> APPROVED. Keputusan teknis.
A-18 Permission-Based: PENDING -> PENDING tepat. Tidak pengaruhi schema.
A-19 employee_id Nullable: FINAL -> APPROVED. Logis.
A-20 Status Universal: FINAL -> REVISED. Status salah_nomor HARUS dipertahankan untuk Surat Masuk. Lihat KONTRA-05.

---


## Bagian 4 - Focus Review: Numbering

### Klasifikasi Jenis Nomor

| Jenis | Definisi | Contoh |
|-------|----------|--------|
| Nomor Surat Eksternal | Nomor dari surat yang diterima dari luar | Nomor di surat masuk dari Kemenag Pusat |
| Nomor Surat Internal | Nomor yang diterbitkan Kemenhaj Tabanan | S-01/Kw.17/2026 |
| Nomor Urut Spreadsheet | Kolom No di Excel, urutan baris saja | 1, 2, 3 |
| Sequence Auto-Numbering | Angka urut untuk membentuk nomor otomatis | 1 -> 01 dalam S-01/Kw.17/2026 |

### Status Nomor per Modul

| Modul | Jenis Nomor | Sumber PRD | Status |
|-------|-------------|-----------|--------|
| Surat Keluar | Internal AUTO/MANUAL | PRD Section 9+10 eksplisit | FINAL |
| Surat Masuk | Eksternal dari pengirim | PRD BR-004 + AGENTS.md eksplisit | FINAL |
| Surat Tugas | Internal AUTO/MANUAL | PRD Section 14 menyebut mode nomor | FINAL |
| SPD | TIDAK JELAS | Excel tidak ada kolom Nomor Surat | PENDING_CONFIRMATION |
| SK | Internal AUTO/MANUAL | PRD Section 15 menyebut mode nomor | FINAL |
| SE | Internal AUTO/MANUAL | PRD Section 15 menyebut mode nomor | FINAL |
| Cuti | Kemungkinan Internal | Excel ada kolom Nomor | PENDING_CONFIRMATION |

### Catatan Khusus Surat Masuk

Surat Masuk MEMILIKI letter_number di incoming_letters.letter_number - ini nomor eksternal dari pengirim.
Kolom ini WAJIB diisi (NOT NULL) karena itu adalah data utama Surat Masuk.
Nomor ini tidak melalui numbering_rules sistem.
Nomor ini BISA salah diinput operator - maka status salah_nomor harus tersedia (lihat KONTRA-05).

Rekomendasi arsitektur: rename incoming_letters.letter_number menjadi incoming_letters.external_letter_number untuk kejelasan dan menghindari kebingungan dengan documents.letter_number.

### Format Contoh vs Kebijakan Resmi

Format dari Excel/PRD (S-01/Kw.17/2026, ST-01/Kw.17/2026, SI-01/KW.18.7/2026, 01 Tahun 2026) adalah DATA CONTOH DARI EXCEL, BUKAN KEBIJAKAN RESMI.
Semua format harus dikonfirmasi sebelum seeder numbering_rules dibuat.
Yang tidak diketahui: arti Kw.17, arti KW.18.7, arti prefix SI, apakah ada prefix berbeda per jenis surat.

---

## Bagian 5 - Review Status Dokumen

### Klasifikasi Status

| Status | Klasifikasi | Definisi |
|--------|-------------|----------|
| draft | Workflow Status | Dokumen baru dibuat, belum lengkap, bisa diedit bebas |
| belum_lengkap | Workflow Status | Dokumen sudah disubmit tapi file atau data masih kurang |
| lengkap | Workflow Status | Semua data dan file sudah ada, siap difinalkan |
| final | Workflow Status | Dokumen sudah resmi, terlindungi dari edit sembarangan |
| salah_nomor | Correction State | Nomor surat ditemukan salah, perlu koreksi |
| batal | Cancellation State | Dokumen dibatalkan, tidak berlaku |

### State Transition

Alur normal: draft -> belum_lengkap -> lengkap -> final
Shortcut: draft -> lengkap (jika semua data langsung lengkap)
Mundur: belum_lengkap -> lengkap (data dilengkapi), lengkap -> belum_lengkap (data dihapus)

Ke Correction State: final/lengkap -> salah_nomor, lalu salah_nomor -> lengkap/final (setelah koreksi)
Ke Cancellation State: draft/belum_lengkap/lengkap/final/salah_nomor -> batal
Terminal: batal tidak bisa kembali ke status apapun
Terlindungi: final tidak bisa mundur ke draft/belum_lengkap/lengkap tanpa permission khusus

### Status per Modul - REVISI dari A-20

| Status | Surat Keluar | Surat Masuk | SPD | Surat Tugas | SK/SE | Cuti |
|--------|:---:|:---:|:---:|:---:|:---:|:---:|
| draft | V | V | V | V | V | V |
| belum_lengkap | V | V | V | V | V | V |
| lengkap | V | V | V | V | V | V |
| final | V | V | V | V | V | V |
| salah_nomor | V | V (revisi dari A-20) | V | V | V | V |
| batal | V | V | V | V | V | V |

Makna salah_nomor di Surat Masuk: nomor eksternal yang diinput operator tidak sesuai dokumen fisik (bukan kesalahan sistem).
Siapa yang berwenang mengubah ke salah_nomor dan batal = PENDING_CONFIRMATION.

---

## Bagian 6 - Review File Versioning

### Mekanisme Teknis = FINAL TECHNICAL
- Setiap upload baru menambah record di document_files, tidak menimpa record lama
- Kolom version integer incremental per document_id
- Kolom status: active (terbaru) atau superseded (versi lama)
- Query default: WHERE status = 'active'
- File fisik lama tidak auto-delete, hanya manual oleh admin
- UUID v4 filename, SHA-256 hash, private storage, download via controller

### Kebijakan Bisnis = PENDING_CONFIRMATION
- Siapa yang bisa melihat file versi lama (superseded)
- Kapan file versi lama boleh dihapus permanen
- Berapa versi maksimum yang disimpan per dokumen

Schema document_files sudah final secara teknis: id, document_id, original_name, stored_name, path, mime_type, size, hash, version, status, uploaded_by, created_at, updated_at.

---

## Bagian 7 - Review Authorization

### Arsitektur = FINAL TECHNICAL
Laravel Policy per model, permission-based Gate, roles-permissions N:N pivot, authorization di backend wajib, tidak hanya sembunyikan tombol, file download via controller + auth.

### Konfigurasi Bisnis = PENDING_CONFIRMATION
- Role mana yang bisa edit surat orang lain
- Siapa yang bisa finalize dokumen
- Siapa yang bisa cancel dokumen
- Siapa yang bisa koreksi nomor salah

Ketidaktahuan konfigurasi bisnis TIDAK memblokir pembuatan skema database. Schema tidak perlu berubah.

---

## Bagian 8 - Review Database Assumptions

### Nullable vs Required - Item yang Perlu Perhatian

| Kolom | Tabel | Status |
|-------|-------|--------|
| letter_number | documents | APPROVED nullable - draft boleh tanpa nomor |
| year | documents | REVISED - harus ditambahkan NOT NULL |
| employee_number | employees | APPROVED nullable - PRD menyebut opsional |
| composer_id | outgoing/assignment dll | APPROVED nullable |
| composer_name_override | outgoing/assignment dll | REVISED - perlu ditambahkan NULL |
| letter_type_id | documents | NEEDS_REVIEW - apakah wajib untuk semua jenis? |

### Unique Constraint

| Constraint | Status |
|------------|--------|
| UNIQUE(email) di users | APPROVED |
| UNIQUE KEY (employee_number) di employees - MySQL native NULL | APPROVED, perbaiki terminologi |
| UNIQUE(document_id) di specialized tables | APPROVED |
| UNIQUE(document_type, letter_number, year) di documents | REVISED - ganti year_extracted dengan year eksplisit |

### Soft Delete

| Tabel | Soft Delete | Status |
|-------|-------------|--------|
| users, employees, documents, positions, units, letter_types | Ya | APPROVED |
| audit_logs | Tidak (append-only) | APPROVED |
| document_files | Status active/superseded, bukan deleted_at | APPROVED |
| numbering_rules | is_active saja atau soft delete? | NEEDS_REVIEW |

---

## Bagian 9 - Review Surat Tugas

Excel baseline tidak memiliki field pegawai. PRD form tidak mencantumkan field pegawai. Secara logis bisnis pasti ada pegawai yang ditugaskan.

**ARCHITECTURE OPTION - PENDING BUSINESS CONFIRMATION**

Opsi A (satu pegawai): assignment_letters.employee_id FK nullable, position_snapshot, rank_snapshot
Opsi B (banyak pegawai): tabel pivot assignment_letter_employees(id, assignment_letter_id, employee_id, position_snapshot, rank_snapshot, notes)

Opsi B lebih aman karena mencakup kedua kasus. Jika konfirmasi menyatakan satu pegawai, pivot tetap bisa digunakan dengan max 1 record.
Jangan masukkan assignment_letter_employees ke ERD sebagai tabel pasti tanpa label PENDING.

---

## Bagian 10 - Review Cuti

**Aspek Teknis = FINAL TECHNICAL:**
- Kolom duration_days SMALLINT UNSIGNED NULL - aman untuk schema
- Kolom start_date dan end_date NOT NULL sudah ada
- Selisih tanggal ditampilkan di UI sebagai referensi informatif saja
- duration_days diisi manual sampai aturan dikonfirmasi

**Aspek Administratif = PENDING_CONFIRMATION:**
- Hari kalender atau hari kerja
- Aturan berbeda per jenis cuti
- Kebutuhan tabel hari libur nasional
- Siapa yang berwenang menyetujui lama cuti

Jika auto-kalkulasi diimplementasikan nanti, schema tidak perlu berubah - hanya logic pengisian duration_days yang berbeda.

---

## Bagian 11 - Tabel Hasil Review

| ID | Keputusan | Status Lama | Status Review | Dampak | Blocking |
|----|-----------|-------------|---------------|--------|----------|
| Q-01 | Login via email | FINAL | APPROVED | Schema users tanpa username | Tidak |
| Q-02 | NIP/NIK nullable + unique | PENDING | PENDING - perbaiki terminologi | employees | Tidak |
| Q-03 | Sifat surat configurable | PENDING | PENDING - skema FINAL, seeder pending | letter_natures | Seeder saja |
| Q-04 | FK eksplisit | FINAL | APPROVED | Semua tabel specialized | Tidak |
| Q-05 | Surat Tugas cardinality | PENDING | PENDING - jangan upgrade | Ada/tidaknya pivot | Ya - ERD |
| Q-06 | SK/SE via letter_types | FINAL | APPROVED + catatan | decrees mungkin overhead | Tidak |
| Q-07 | Lama cuti manual | PENDING | PENDING - kolom nullable FINAL TECH | duration_days nullable | Business logic |
| Q-08 | Disposisi penerima | PENDING | PENDING - tambah CHECK constraint | dispositions | MySQL versi |
| Q-09 | Scope uniqueness | PENDING | REVISED - ganti year_extracted | Tambah year di documents | Ya - schema |
| Q-10 | Permission vs ownership | PENDING | PENDING - tidak pengaruhi schema | Policy logic | Policy saja |
| Q-11 | Format nomor resmi | PENDING | PENDING - format Excel bukan resmi | Seeder numbering_rules | Seeder saja |
| Q-12 | Sequence reset tahunan | PENDING | PENDING - arsitektur sudah final | Logic reset | Business logic |
| Q-13 | SPD numbering | PENDING | PENDING - Excel tidak ada Nomor Surat | letter_number nullable | Validation |
| Q-14 | Cuti numbering | PENDING | PENDING - lebih terdukung Excel | letter_number nullable | Validation |
| Q-15 | Ukuran file | FINAL | REVISED - nilai pending, arsitektur final | Settings seeder | Deployment |
| Q-16 | Storage lokal | FINAL | APPROVED | Storage config | Tidak |
| Q-17 | File versioning | NEEDS_REVIEW | NEEDS_REVIEW dipisah - mekanisme FINAL | document_files | Policy |
| Q-18 | Jenis cuti tabel | PENDING | PENDING | Seeder leave_types | Seeder saja |
| Q-19 | Retensi arsip | PENDING | PENDING - no auto-delete MVP = FINAL TECH | Soft delete cukup | Tidak |
| Q-20 | Tidak ada approval MVP | FINAL | APPROVED | Tidak ada tabel approvals | Tidak |
| A-08 | Penyusun FK ke employees | FINAL | REVISED - tambah override column | Kolom migrasi | Migrasi data |
| A-13 | SPD numbering internal | PENDING | PENDING - Excel tidak mendukung | Jangan upgrade | ERD/validation |
| A-14 | Cuti numbering | PENDING | PENDING - lebih terdukung Excel | Jangan finalize | ERD/validation |
| A-15 | ST banyak pegawai | PENDING | PENDING - architecture option | ERD dua versi | Ya - ERD |
| A-16 | File 10 MB | FINAL | REVISED - nilai pending | Settings | Deployment |
| A-20 | Status subset per modul | FINAL | REVISED - salah_nomor tetap untuk SM | State machine | State machine |

---

### A. APPROVED DECISIONS

Aman digunakan untuk architecture dan database design:

Q-01 (login email), Q-04 (FK eksplisit), Q-16 (storage lokal), Q-20 (tidak ada approval MVP), A-04 (soft delete), A-05 (local storage), A-06 (UUID v4), A-07 (FK eksplisit), A-09 (leave_types tabel), A-11 (download via controller), A-12 (audit append-only), A-17 (SHA-256), A-19 (employee_id nullable), FD-17 (concurrency SELECT FOR UPDATE), FD-18 (numbering dari rules tidak hardcode), FD-19 (dua mode saja), FD-13 (surat masuk tidak pakai numbering internal)

---

### B. REVISED DECISIONS

Perlu diperbaiki di REQUIREMENT-DECISIONS.md sebelum digunakan:

| ID | Keputusan Lama | Revisi yang Diperlukan |
|----|----------------|------------------------|
| Q-02 | partial unique index di MySQL | Ganti: UNIQUE KEY biasa, MySQL native NULL handling |
| Q-09 | year_extracted dari string | Ganti: kolom year SMALLINT eksplisit di documents |
| Q-15 | Nilai 10 MB FINAL | Pisahkan: arsitektur FINAL TECH, nilai 10 MB PENDING |
| A-08 | composer_id FK FINAL | Tambahkan composer_name_override VARCHAR NULL |
| A-16 | 10 MB FINAL | Sama seperti Q-15 |
| A-20 | salah_nomor tidak berlaku Surat Masuk | Pertahankan dengan makna berbeda (input error operator) |
| SCHEMA | Kolom year tidak ada di documents | Tambahkan year SMALLINT UNSIGNED NOT NULL ke documents |

---

### C. BLOCKING CONFIRMATIONS

Harus dikonfirmasi Kemenhaj sebelum production-ready ERD dan migration:

| Prioritas | Ref | Pertanyaan | Blocking Untuk |
|-----------|-----|-----------|----------------|
| KRITIS | K-01/Q-05 | Satu atau banyak pegawai per Surat Tugas | ERD - ada atau tidak pivot |
| KRITIS | K-02/Q-13 | SPD punya nomor surat formal? | Validation logic, numbering rule |
| KRITIS | K-03/Q-14 | Cuti punya nomor surat formal? Format? | Validation logic, numbering rule |
| KRITIS | K-04/Q-09 | Scope uniqueness nomor: per kategori+nomor+tahun? | Unique constraint documents |
| PENTING | P-01/Q-11 | Format nomor resmi per kategori | Seeder numbering_rules |
| PENTING | P-02/Q-12 | Sequence reset tiap tahun? | Business logic |
| PENTING | P-03/Q-02 | NIP/NIK wajib atau benar-benar opsional? | Constraint employees |
| PENTING | P-04/Q-03 | Daftar sifat surat resmi | Seeder letter_natures |
| PENTING | P-05/Q-07 | Aturan hitung lama cuti | duration_days logic |
| PENTING | P-06/Q-10 | Edit surat orang lain: permission atau ownership? | Policy logic |
| TAMBAHAN | T-01/Q-08 | Status disposisi dan tipe penerima | Seeder + dispositions |
| TAMBAHAN | T-02/Q-18 | Jenis cuti resmi | Seeder leave_types |
| TAMBAHAN | T-03/Q-15 | Batas ukuran file spesifik | Settings seeder |
| TAMBAHAN | T-04/Q-19 | JRA/kebijakan retensi arsip | Hard delete policy |
| TAMBAHAN | T-05 | Siapa yang berwenang cancel/koreksi nomor | Permission config |

---

*Review selesai. Dokumen KEMENHAJ-CONFIRMATION-QUESTIONS.md telah dibuat terpisah dengan pertanyaan dalam bahasa bisnis.*

