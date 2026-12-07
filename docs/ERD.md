# ENTITY RELATIONSHIP DIAGRAM (ERD)
# Sistem Informasi Persuratan dan Arsip Digital Kemenhaj Kabupaten Tabanan

**Versi:** 1.4
**Tanggal:** 7 Desember 2026
**Status:** Aktif — DEC-D01 (uk_document_version) disetujui OWNER 7 Desember 2026
**Dasar:** DECISION-REGISTER.md, NUMBERING-SPEC.md, ARCHITECTURE.md, IMPORT-MAPPING.md

---

## Daftar Tabel

| # | Tabel | Grup | Deskripsi |
|----|-------|------|-----------|
| 1 | users | Auth | Akun pengguna sistem |
| 2 | roles | Auth | Peran/role |
| 3 | permissions | Auth | Hak akses granular |
| 4 | role_user | Auth | Pivot users ↔ roles |
| 5 | permission_role | Auth | Pivot roles ↔ permissions |
| 6 | units | Master | Unit/bagian organisasi |
| 7 | positions | Master | Jabatan |
| 8 | employees | Master | Data pegawai |
| 9 | letter_types | Master | Jenis surat |
| 10 | letter_natures | Master | Sifat surat |
| 11 | leave_types | Master | Jenis cuti |
| 12 | signatories | Master | Pejabat penandatangan |
| 13 | numbering_rules | Numbering | Seri penomoran surat |
| 14 | numbering_rule_categories | Numbering | Seri yang diizinkan per kategori dokumen |
| 15 | numbering_sequences | Numbering | Counter per (seri, tahun) |
| 16 | settings | Config | Pengaturan instansi |
| 17 | documents | Document | Tabel induk semua dokumen |
| 18 | outgoing_letters | Document | Surat Keluar |
| 19 | incoming_letters | Document | Surat Masuk |
| 20 | travel_orders | Document | SPD — Surat Perjalanan Dinas |
| 21 | assignment_letters | Document | Surat Tugas |
| 22 | assignment_letter_employees | Document | Pivot Surat Tugas ↔ Pegawai (many-to-many) |
| 23 | decrees | Document | SK/SE |
| 24 | leave_requests | Document | Cuti |
| 25 | dispositions | Document | Disposisi Surat Masuk |
| 26 | document_files | File | File lampiran dokumen |
| 27 | audit_logs | Audit | Riwayat aktivitas (append-only) |
| 28 | letter_templates | Template | Template surat — P1, bukan MVP core |

---

## Definisi Tabel

---

### 1. users

Akun pengguna sistem. Login via email. Soft delete aktif.

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| name | VARCHAR(150) | NO | | | Nama tampilan |
| email | VARCHAR(255) | NO | | UNIQUE | Identifier login |
| password | VARCHAR(255) | NO | | | Bcrypt hash |
| employee_id | BIGINT UNSIGNED | YES | NULL | FK → employees.id | Nullable — tidak semua user adalah pegawai |
| is_active | TINYINT(1) | NO | 1 | | |
| last_login_at | TIMESTAMP | YES | NULL | | |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |
| deleted_at | TIMESTAMP | YES | NULL | | Soft delete |

Index: `UK(email)`, `IDX(employee_id)`, `IDX(is_active)`

---

### 2. roles

Peran yang dapat ditetapkan ke user.

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| name | VARCHAR(100) | NO | | UNIQUE | Slug, contoh: administrator |
| display_name | VARCHAR(150) | NO | | | Label tampilan |
| description | TEXT | YES | NULL | | |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

---

### 3. permissions

Daftar hak akses granular. Nama permission menggunakan bentuk jamak: `documents.*`.

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| name | VARCHAR(100) | NO | | UNIQUE | Slug, contoh: documents.update |
| display_name | VARCHAR(150) | NO | | | |
| module | VARCHAR(100) | NO | | | Kelompok modul |
| description | TEXT | YES | NULL | | |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

Index: `UK(name)`, `IDX(module)`

---

### 4. role_user (pivot)

| Kolom | Tipe | Nullable | Constraint |
|-------|------|----------|------------|
| role_id | BIGINT UNSIGNED | NO | FK → roles.id ON DELETE CASCADE |
| user_id | BIGINT UNSIGNED | NO | FK → users.id ON DELETE CASCADE |

PK: `(role_id, user_id)`

---

### 5. permission_role (pivot)

| Kolom | Tipe | Nullable | Constraint |
|-------|------|----------|------------|
| permission_id | BIGINT UNSIGNED | NO | FK → permissions.id ON DELETE CASCADE |
| role_id | BIGINT UNSIGNED | NO | FK → roles.id ON DELETE CASCADE |

PK: `(permission_id, role_id)`

---

### 6. units

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| name | VARCHAR(200) | NO | | | Nama unit |
| code | VARCHAR(50) | YES | NULL | UNIQUE | Kode unit — MySQL native NULL |
| is_active | TINYINT(1) | NO | 1 | | |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |
| deleted_at | TIMESTAMP | YES | NULL | | Soft delete |

---

### 7. positions

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| name | VARCHAR(200) | NO | | | Nama jabatan |
| unit_id | BIGINT UNSIGNED | YES | NULL | FK → units.id | Nullable — jabatan bisa lintas unit |
| is_active | TINYINT(1) | NO | 1 | | |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |
| deleted_at | TIMESTAMP | YES | NULL | | Soft delete |

---

### 8. employees

Data master pegawai. NIP/NIK nullable (DEC-Q02).

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| employee_number | VARCHAR(50) | YES | NULL | UNIQUE KEY uk_employee_number | NIP/NIK — MySQL native mengizinkan banyak NULL |
| name | VARCHAR(200) | NO | | | Nama pegawai |
| position_id | BIGINT UNSIGNED | YES | NULL | FK → positions.id | Jabatan saat ini |
| rank | VARCHAR(100) | YES | NULL | | Pangkat |
| grade | VARCHAR(50) | YES | NULL | | Golongan |
| unit_id | BIGINT UNSIGNED | YES | NULL | FK → units.id | Unit/bagian |
| is_active | TINYINT(1) | NO | 1 | | |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |
| deleted_at | TIMESTAMP | YES | NULL | | Soft delete |

Index: `UK(employee_number)`, `IDX(position_id)`, `IDX(unit_id)`, `IDX(is_active)`

**Catatan:** `UNIQUE KEY uk_employee_number (employee_number)` — MySQL native mengizinkan banyak NULL sekaligus menolak nilai non-NULL yang sama. Tidak diperlukan syntax khusus (berbeda dari PostgreSQL).

---

### 9. letter_types

Jenis surat. Soft delete aktif. Dapat menyimpan seri penomoran bawaan.

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| name | VARCHAR(200) | NO | | | Nama jenis, contoh: Surat Keputusan |
| code | VARCHAR(50) | YES | NULL | UNIQUE | Kode, contoh: SK, SE, BA |
| category | VARCHAR(50) | NO | | | Kategori dokumen terkait |
| default_numbering_rule_id | BIGINT UNSIGNED | YES | NULL | FK → numbering_rules.id | Seri bawaan; contoh: Berita Acara → seri BA |
| is_active | TINYINT(1) | NO | 1 | | |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |
| deleted_at | TIMESTAMP | YES | NULL | | Soft delete |

Index: `UK(code)`, `IDX(category)`, `IDX(default_numbering_rule_id)`

**Seed usulan (perlu konfirmasi — ASUMSI N-02):**

| name | code | category | seri bawaan |
|------|------|----------|-------------|
| Surat Dinas | SD | outgoing_letter | (default kategori: S) |
| Berita Acara | BA | outgoing_letter | BA |
| Surat Keputusan | SK | decree | — |
| Surat Edaran | SE | decree | — |
| Surat Keterangan | SKET | decree | S |

<!-- TODO-OWNER: Daftar resmi jenis surat belum pernah ditanyakan ke Kemenhaj. Lihat KEMENHAJ-CONFIRMATION-QUESTIONS.md Gelombang 2 butir 1. -->

---

### 10. letter_natures

Sifat surat. Seeder: Biasa, Penting, Rahasia (DEC-Q03-data). Tanpa Sangat Rahasia.

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| name | VARCHAR(100) | NO | | | Nama sifat |
| code | VARCHAR(50) | YES | NULL | UNIQUE | Kode |
| is_active | TINYINT(1) | NO | 1 | | |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

---

### 11. leave_types

Jenis cuti. Seeder: 6 jenis (DEC-Q18-data).

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| name | VARCHAR(100) | NO | | | Nama jenis cuti |
| code | VARCHAR(50) | YES | NULL | UNIQUE | Kode |
| is_active | TINYINT(1) | NO | 1 | | |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

Seeder: Tahunan, Besar, Sakit, Alasan Penting, Melahirkan, Di Luar Tanggungan Negara.

---

### 12. signatories

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| name | VARCHAR(200) | NO | | | Nama |
| position_name | VARCHAR(200) | NO | | | Nama jabatan |
| employee_number | VARCHAR(50) | YES | NULL | | NIP (opsional) |
| is_active | TINYINT(1) | NO | 1 | | |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

---

### 13. numbering_rules

Seri penomoran. Satu baris = satu seri (S, ST, BA, dst). Lihat NUMBERING-SPEC.md §3.1 untuk detail lengkap.
**NR-03 PENDING:** is_active flag digunakan, bukan soft delete.

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| code | VARCHAR(20) | NO | | UNIQUE | `S`, `ST`, `BA` |
| name | VARCHAR(200) | NO | | | Contoh: "Seri S (Surat Dinas, SPD, Surat Keterangan)" |
| prefix | VARCHAR(20) | NO | | | `S-`, `ST-`, `BA-` |
| pattern | VARCHAR(200) | NO | | | Pola nomor, contoh: `S-{sequence}/KK.17.03/{year}` |
| start_sequence | INT UNSIGNED | NO | 1 | | Nomor awal sequence |
| padding | TINYINT UNSIGNED | NO | 2 | | Panjang padding angka urut |
| reset_period | ENUM('never','yearly','monthly') | NO | 'yearly' | | Kapan sequence direset. MVP hanya 'yearly'. |
| is_active | TINYINT(1) | NO | 1 | | Nonaktifkan seri tanpa hapus (NR-03) |
| notes | TEXT | YES | NULL | | Keterangan tambahan |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

Index: `UK(code)`, `IDX(is_active)`

**Dihapus dari versi 1.0:** `document_category`, `current_sequence`, `year` (dipindah ke tabel `numbering_rule_categories` dan `numbering_sequences`).

**Design note:** Kode seperti `KK.17.03` adalah kode kantor yang configurable sebagai bagian dari `pattern` — tidak di-hardcode di kode aplikasi (DEC-FD18). `Kw.17` adalah kode Kanwil Bali dan tidak dipakai sebagai format resmi.

---

### 14. numbering_rule_categories

Seri yang diizinkan dan seri bawaan per kategori dokumen. Lihat NUMBERING-SPEC.md §3.2.

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| numbering_rule_id | BIGINT UNSIGNED | NO | | FK → numbering_rules.id | |
| document_category | VARCHAR(50) | NO | | | outgoing_letter, travel_order, assignment_letter, decree |
| is_default | TINYINT(1) | YES | NULL | | 1 = seri bawaan kategori; NULL = boleh dipakai tapi bukan default |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

Constraint:
- `UNIQUE(numbering_rule_id, document_category)`
- `UNIQUE(document_category, is_default)` — MySQL mengizinkan banyak NULL; maksimal satu default per kategori secara otomatis.

---

### 15. numbering_sequences

Counter per (seri, tahun). Dikunci dengan SELECT FOR UPDATE saat digunakan. Lihat NUMBERING-SPEC.md §3.3.

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| numbering_rule_id | BIGINT UNSIGNED | NO | | FK → numbering_rules.id | |
| period_year | SMALLINT UNSIGNED | NO | | | Tahun penomoran |
| last_number | INT UNSIGNED | NO | | | Sequence terakhir yang terpakai |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

Constraint: `UNIQUE(numbering_rule_id, period_year)` (DEC-N02).

**Design note:** Reset tahunan = baris baru untuk tahun baru. Idempoten secara alami — tidak ada operasi "reset" yang bisa terjadi dua kali.

---

### 16. settings

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| key | VARCHAR(100) | NO | | UNIQUE | Kunci, contoh: max_file_upload_mb |
| value | TEXT | YES | NULL | | Nilai |
| type | VARCHAR(20) | NO | 'string' | | string, integer, boolean, json |
| group | VARCHAR(50) | YES | NULL | | Kelompok setting |
| description | TEXT | YES | NULL | | |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

Contoh entries: `max_file_upload_mb` = `10` (integer) — nilai default teknis MVP, bukan kebijakan Kemenhaj.

---

### 17. documents

Tabel induk semua dokumen. Setiap tipe dokumen memiliki satu record di sini ditambah satu record di tabel specialized.
Tidak menggunakan polymorphic (DEC-Q04).

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| document_type | VARCHAR(50) | NO | | | Discriminator: outgoing_letter, incoming_letter, dll |
| numbering_mode | ENUM('auto','manual') | YES | NULL | | NULL = belum dipilih (draft awal) |
| numbering_rule_id | BIGINT UNSIGNED | YES | NULL | FK → numbering_rules.id | Seri yang digunakan; wajib terisi sebelum nomor diterbitkan pada 3 kategori utama (DEC-N09) |
| letter_number | VARCHAR(100) | YES | NULL | | Nomor surat — NULL saat draft atau Cuti/SK/SE tanpa nomor |
| numbering_year | SMALLINT UNSIGNED | YES | NULL | | Tahun penomoran — terpisah dari tahun dokumen |
| sequence_number | INT UNSIGNED | YES | NULL | | Angka urut dalam seri; NULL bila tanpa seri/draft |
| document_date | DATE | NO | | | Tanggal dokumen |
| letter_type_id | BIGINT UNSIGNED | YES | NULL | FK → letter_types.id | NR-04 PENDING — nullable untuk fleksibilitas |
| letter_nature_id | BIGINT UNSIGNED | YES | NULL | FK → letter_natures.id | Sifat surat |
| subject | VARCHAR(500) | YES | NULL | | Perihal |
| status | ENUM('draft','belum_lengkap','lengkap','final','salah_nomor','batal') | NO | 'draft' | | Status dokumen |
| needs_review | TINYINT(1) | NO | 0 | | 1 = anomali import, perlu diperiksa (DEC-N08) |
| legacy_source | VARCHAR(100) | YES | NULL | UNIQUE (uk_legacy_source) | Asal data import, format kunci `{tahun}:{SHEET}!R{baris}` (contoh `2026:SURAT TUGAS!R25`; IMPORT-MAPPING.md U5, asumsi I-08). NULL diizinkan |
| created_by | BIGINT UNSIGNED | NO | | FK → users.id | User pembuat |
| updated_by | BIGINT UNSIGNED | YES | NULL | FK → users.id | User pengubah terakhir |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |
| deleted_at | TIMESTAMP | YES | NULL | | Soft delete |

Constraint:
```sql
UNIQUE KEY uk_series_number (numbering_rule_id, numbering_year, sequence_number)
-- MySQL: NULL tidak terkena constraint UNIQUE; baris draft/SK-SE/Cuti/Masuk aman

UNIQUE KEY uk_legacy_source (legacy_source)
-- MySQL: banyak NULL diizinkan; kunci format {tahun}:{SHEET}!R{baris} (IMPORT-MAPPING.md U5, asumsi I-08)

CONSTRAINT ck_sequence_requires_series CHECK (
  sequence_number IS NULL
  OR (numbering_rule_id IS NOT NULL AND numbering_year IS NOT NULL)
)
-- CHECK: MySQL 8.0.16+ / MariaDB 10.2.1+
```

Index: `IDX(document_type)`, `IDX(document_type, status)`, `IDX(document_type, numbering_year)`,
`IDX(letter_number)`, `IDX(document_date)`, `IDX(created_by)`, `IDX(status)`, `IDX(needs_review)`, `UK(legacy_source)`

**Design note (DEC-Schema-ny):** `numbering_year` diisi saat nomor pertama kali diterbitkan, bukan dari `YEAR(document_date)`. Jangan parsing dari string `letter_number`. `sequence_number` adalah angka urut bulat — dasar uniqueness, bukan string.

**Uniqueness:** Lihat NUMBERING-SPEC.md §2 dan §3.4. Penegakan via UNIQUE index di DB (DEC-N02), tidak hanya application-level.

---

### 18. outgoing_letters

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| document_id | BIGINT UNSIGNED | NO | | FK → documents.id, UNIQUE | Relasi 1:1 ke documents |
| recipient | VARCHAR(300) | YES | NULL | | Tujuan surat — wajib via Form Request untuk dokumen baru; NULL diizinkan untuk data import |
| composer_id | BIGINT UNSIGNED | YES | NULL | FK → employees.id | Penyusun (dari master) |
| composer_name_override | VARCHAR(200) | YES | NULL | | Penyusun teks bebas — untuk data historis migrasi |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

Index: `UK(document_id)`, `IDX(composer_id)`

---

### 19. incoming_letters

Nomor berasal dari pengirim eksternal — tidak melalui numbering_rules (DEC-FD13).

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| document_id | BIGINT UNSIGNED | NO | | FK → documents.id, UNIQUE | |
| external_letter_number | VARCHAR(100) | NO | | | Nomor dari pengirim — NOT NULL |
| received_date | DATE | NO | | | Tanggal diterima |
| origin | VARCHAR(300) | NO | | | Asal surat / instansi pengirim |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

Index: `UK(document_id)`, `IDX(external_letter_number)`, `IDX(received_date)`

---

### 20. travel_orders

Data spesifik SPD. Nomor menggunakan seri S- bersama Surat Keluar (DEC-Q13 revisi). SPD wajib berasal dari satu Surat Tugas (DEC-N04).

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| document_id | BIGINT UNSIGNED | NO | | FK → documents.id, UNIQUE | |
| assignment_letter_employee_id | BIGINT UNSIGNED | NO | | FK → assignment_letter_employees.id | Pegawai di SPD = baris pivot Surat Tugas induk (DEC-N04) |
| rank_snapshot | VARCHAR(100) | YES | NULL | | Snapshot pangkat saat SPD dibuat |
| grade_snapshot | VARCHAR(50) | YES | NULL | | Snapshot golongan saat SPD dibuat |
| position_snapshot | VARCHAR(200) | YES | NULL | | Snapshot jabatan saat SPD dibuat |
| departure_date | DATE | NO | | | Tanggal berangkat |
| return_date | DATE | NO | | | Tanggal kembali |
| destination | VARCHAR(300) | NO | | | Tujuan perjalanan |
| purpose | TEXT | NO | | | Maksud tujuan |
| composer_id | BIGINT UNSIGNED | YES | NULL | FK → employees.id | Penyusun |
| composer_name_override | VARCHAR(200) | YES | NULL | | Untuk migrasi data historis |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

Index: `UK(document_id)`, `IDX(assignment_letter_employee_id)`, `IDX(departure_date, return_date)`

**Design note:** Surat Tugas induk diperoleh lewat `assignment_letter_employee_id → assignment_letter_employees → assignment_letters`. Snapshot kolom disalin dari pivot saat SPD dibuat; dapat di-override dengan permission + audit (BR-012).

---

### 21. assignment_letters

Data spesifik Surat Tugas. Pegawai disimpan di pivot terpisah (DEC-Q05). Periode kegiatan tersimpan (DEC-N05).

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| document_id | BIGINT UNSIGNED | NO | | FK → documents.id, UNIQUE | |
| activity_purpose | TEXT | NO | | | Tujuan kegiatan |
| destination | VARCHAR(300) | NO | | | Tujuan tempat |
| start_date | DATE | NO | | | Tanggal mulai kegiatan |
| end_date | DATE | NO | | | Tanggal selesai; kegiatan sehari → end = start |
| composer_id | BIGINT UNSIGNED | YES | NULL | FK → employees.id | Penyusun |
| composer_name_override | VARCHAR(200) | YES | NULL | | Untuk migrasi data historis |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

Constraint: `CHECK (end_date >= start_date)` — MySQL 8.0.16+ / MariaDB 10.2.1+.

Index: `UK(document_id)`, `IDX(composer_id)`, `IDX(start_date, end_date)`

---

### 22. assignment_letter_employees

Pivot many-to-many Surat Tugas ↔ Pegawai. Mendukung pegawai manual di luar master (DEC-N06).

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| assignment_letter_id | BIGINT UNSIGNED | NO | | FK → assignment_letters.id ON DELETE CASCADE | |
| employee_id | BIGINT UNSIGNED | YES | NULL | FK → employees.id | NULL bila pegawai diinput manual |
| manual_name | VARCHAR(200) | YES | NULL | | Nama pegawai manual |
| manual_position | VARCHAR(200) | YES | NULL | | Jabatan manual |
| manual_rank | VARCHAR(100) | YES | NULL | | Pangkat manual |
| manual_grade | VARCHAR(50) | YES | NULL | | Golongan manual |
| manual_employee_number | VARCHAR(50) | YES | NULL | | NIP/NIK opsional untuk pegawai manual |
| position_snapshot | VARCHAR(200) | YES | NULL | | Snapshot jabatan dari master saat surat dibuat |
| rank_snapshot | VARCHAR(100) | YES | NULL | | Snapshot pangkat |
| grade_snapshot | VARCHAR(50) | YES | NULL | | Snapshot golongan |
| notes | TEXT | YES | NULL | | Catatan tambahan |
| created_at | TIMESTAMP | YES | NULL | | |

Constraint:
```sql
CHECK (employee_id IS NOT NULL OR manual_name IS NOT NULL)
-- MySQL 8.0.16+ / MariaDB 10.2.1+

UNIQUE(assignment_letter_id, employee_id)
-- NULL diizinkan berulang oleh MySQL; hanya non-NULL yang diperiksa
```

Index: `IDX(assignment_letter_id)`, `IDX(employee_id)`

---

### 23. decrees

Data spesifik SK/SE. Pembedaan SK vs SE via `documents.letter_type_id → letter_types.code`.
**NR-02 PENDING:** Tabel ini hanya berisi `document_id` dan `composer_id`. Jika field spesifik SK/SE ditemukan, ditambahkan ke tabel ini.

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| document_id | BIGINT UNSIGNED | NO | | FK → documents.id, UNIQUE | |
| composer_id | BIGINT UNSIGNED | YES | NULL | FK → employees.id | Penyusun |
| composer_name_override | VARCHAR(200) | YES | NULL | | Untuk migrasi data historis |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

Index: `UK(document_id)`, `IDX(composer_id)`

---

### 24. leave_requests

Nomor opsional (nullable). `duration_days` diinput manual (DEC-Q07). Nomor tanpa seri resmi.

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| document_id | BIGINT UNSIGNED | NO | | FK → documents.id, UNIQUE | |
| employee_id | BIGINT UNSIGNED | NO | | FK → employees.id | Pegawai yang cuti |
| leave_type_id | BIGINT UNSIGNED | NO | | FK → leave_types.id | Jenis cuti |
| position_snapshot | VARCHAR(200) | YES | NULL | | Snapshot jabatan saat pengajuan |
| duration_days | SMALLINT UNSIGNED | YES | NULL | | Lama cuti — diinput manual (DEC-Q07-calc) |
| start_date | DATE | NO | | | Tanggal mulai cuti |
| end_date | DATE | NO | | | Tanggal akhir cuti |
| composer_id | BIGINT UNSIGNED | YES | NULL | FK → employees.id | Penyusun |
| composer_name_override | VARCHAR(200) | YES | NULL | | Untuk migrasi data historis |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

Index: `UK(document_id)`, `IDX(employee_id)`, `IDX(leave_type_id)`, `IDX(start_date, end_date)`

**Design note:** `duration_days` nullable karena diinput manual oleh operator; jangan hitung otomatis dari selisih tanggal (DEC-Q07-calc). Selisih tanggal boleh ditampilkan sebagai referensi UI saja.

---

### 25. dispositions

Disposisi Surat Masuk. Ringan: instruksi dan tanggal opsional, tanpa status (DEC-Q08 revisi). Satu record per penerima.

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| incoming_letter_id | BIGINT UNSIGNED | NO | | FK → incoming_letters.id ON DELETE CASCADE | |
| employee_id | BIGINT UNSIGNED | YES | NULL | FK → employees.id | Penerima dari master — nullable |
| recipient_name | VARCHAR(200) | YES | NULL | | Nama penerima teks bebas — nullable |
| instruction | TEXT | YES | NULL | | Isi instruksi disposisi — opsional |
| disposition_date | DATE | YES | NULL | | Tanggal disposisi — opsional |
| notes | TEXT | YES | NULL | | Catatan tambahan |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

Constraint: `CHECK (employee_id IS NOT NULL OR recipient_name IS NOT NULL)` — MySQL 8.0.16+ / MariaDB 10.2.1+.

Index: `IDX(incoming_letter_id)`, `IDX(employee_id)`

**Design note:** Kolom `status` dihapus dari versi 1.0 (DEC-Q08 revisi). Surat tanpa disposisi = nol baris. Import: satu nama di kolom Disposisi → satu baris.

---

### 26. document_files

File lampiran dokumen. Mendukung storage lokal dan tautan eksternal (hanya untuk data lama via import).

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| document_id | BIGINT UNSIGNED | NO | | FK → documents.id | |
| storage_type | ENUM('local','external_link') | NO | 'local' | | Jenis penyimpanan |
| original_name | VARCHAR(255) | YES | NULL | | Nama file asli dari user — wajib untuk local |
| stored_name | VARCHAR(255) | YES | NULL | UNIQUE (hanya non-NULL) | UUID v4 filename: {uuid}.{ext} — hanya untuk local |
| path | VARCHAR(500) | YES | NULL | | Relative path di storage — hanya untuk local |
| mime_type | VARCHAR(100) | YES | NULL | | MIME type — hanya untuk local |
| size | BIGINT UNSIGNED | YES | NULL | | Ukuran file dalam bytes — hanya untuk local |
| hash | VARCHAR(64) | YES | NULL | | SHA-256 hash — hanya untuk local |
| external_url | VARCHAR(1000) | YES | NULL | | URL Google Drive — hanya untuk external_link (import) |
| version | SMALLINT UNSIGNED | NO | 1 | | Versi file per dokumen, incremental |
| status | ENUM('active','superseded') | NO | 'active' | | active = terbaru, superseded = versi lama |
| uploaded_by | BIGINT UNSIGNED | NO | | FK → users.id | User yang upload atau yang menjalankan import |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

Constraint:
```sql
UNIQUE KEY uk_document_version (document_id, version)
-- Mencegah versi ganda saat upload paralel (DEC-D01, disetujui OWNER 7 Des 2026)

CHECK (
  (storage_type = 'local'
     AND stored_name IS NOT NULL AND path IS NOT NULL AND mime_type IS NOT NULL
     AND size IS NOT NULL AND hash IS NOT NULL AND external_url IS NULL)
  OR
  (storage_type = 'external_link' AND external_url IS NOT NULL)
)
-- MySQL 8.0.16+ / MariaDB 10.2.1+
```

Index: `UK(stored_name)`, `UK(document_id, version)`, `IDX(document_id, status)`, `IDX(uploaded_by)`, `IDX(hash)`

**Design note:**
- File baru **selalu** diupload ke storage lokal server (DEC-Q16).
- `external_link` **hanya** dibuat oleh proses import untuk menyimpan tautan Google Drive data lama. Operator tidak bisa menambah tautan dari UI.
- Download external_link: redirect dari controller dengan permission check dan audit `download` tetap dilakukan. Hak akses isi file ditentukan Google Drive.
- `stored_name` bertipe UNIQUE namun nullable; MySQL mengizinkan banyak NULL.

---

### 27. audit_logs

**Append-only** — tidak ada `UPDATE`, `DELETE`, `deleted_at`. Hardening: cabut hak `UPDATE`/`DELETE` dari user database aplikasi atau pasang trigger penolak.

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| user_id | BIGINT UNSIGNED | YES | NULL | FK → users.id | NULL jika sistem/job |
| action | VARCHAR(50) | NO | | | login, logout, create, update, delete, upload, download, status_change, number_change, generate, permission_change, config_change |
| module | VARCHAR(100) | NO | | | Modul yang terpengaruh |
| record_type | VARCHAR(100) | YES | NULL | | Nama model/class, contoh: Document |
| record_id | BIGINT UNSIGNED | YES | NULL | | ID record yang terpengaruh |
| old_values | JSON | YES | NULL | | Nilai sebelum perubahan |
| new_values | JSON | YES | NULL | | Nilai setelah perubahan |
| notes | TEXT | YES | NULL | | Alasan/keterangan — wajib diisi saat edit dokumen orang lain |
| ip_address | VARCHAR(45) | YES | NULL | | IPv4 atau IPv6 |
| user_agent | TEXT | YES | NULL | | |
| created_at | TIMESTAMP | NO | | | Waktu kejadian |

Index: `IDX(user_id)`, `IDX(action)`, `IDX(module)`, `IDX(record_type, record_id)`, `IDX(created_at)`

---

### 28. letter_templates

**P1 — tidak wajib untuk MVP core.**

| Kolom | Tipe | Nullable | Default | Constraint | Keterangan |
|-------|------|----------|---------|------------|------------|
| id | BIGINT UNSIGNED | NO | auto_increment | PK | |
| name | VARCHAR(200) | NO | | | Nama template |
| letter_type_id | BIGINT UNSIGNED | YES | NULL | FK → letter_types.id | |
| category | VARCHAR(50) | NO | | | Kategori dokumen |
| body | LONGTEXT | NO | | | Isi template (HTML) |
| version | SMALLINT UNSIGNED | NO | 1 | | |
| is_active | TINYINT(1) | NO | 1 | | |
| created_by | BIGINT UNSIGNED | NO | | FK → users.id | |
| created_at | TIMESTAMP | YES | NULL | | |
| updated_at | TIMESTAMP | YES | NULL | | |

---

## Mermaid ERD Diagram

> **Catatan:** Diagram ini diperbarui manual berdasarkan delta v1.1. Belum dirender dengan mermaid-cli; validasi manual dilakukan dan tidak ada error sintaks yang terdeteksi.

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        bigint employee_id FK
        tinyint is_active
        timestamp deleted_at
    }

    roles {
        bigint id PK
        varchar name UK
        varchar display_name
    }

    permissions {
        bigint id PK
        varchar name UK
        varchar module
    }

    role_user {
        bigint role_id FK
        bigint user_id FK
    }

    permission_role {
        bigint permission_id FK
        bigint role_id FK
    }

    units {
        bigint id PK
        varchar name
        varchar code UK
        tinyint is_active
        timestamp deleted_at
    }

    positions {
        bigint id PK
        varchar name
        bigint unit_id FK
        tinyint is_active
        timestamp deleted_at
    }

    employees {
        bigint id PK
        varchar employee_number UK
        varchar name
        bigint position_id FK
        varchar rank
        varchar grade
        bigint unit_id FK
        tinyint is_active
        timestamp deleted_at
    }

    letter_types {
        bigint id PK
        varchar name
        varchar code UK
        varchar category
        bigint default_numbering_rule_id FK
        tinyint is_active
        timestamp deleted_at
    }

    letter_natures {
        bigint id PK
        varchar name
        varchar code UK
        tinyint is_active
    }

    leave_types {
        bigint id PK
        varchar name
        varchar code UK
        tinyint is_active
    }

    numbering_rules {
        bigint id PK
        varchar code UK
        varchar name
        varchar prefix
        varchar pattern
        int start_sequence
        tinyint padding
        varchar reset_period
        tinyint is_active
    }

    numbering_rule_categories {
        bigint id PK
        bigint numbering_rule_id FK
        varchar document_category
        tinyint is_default
    }

    numbering_sequences {
        bigint id PK
        bigint numbering_rule_id FK
        smallint period_year
        int last_number
    }

    settings {
        bigint id PK
        varchar key UK
        text value
        varchar type
    }

    documents {
        bigint id PK
        varchar document_type
        enum numbering_mode
        bigint numbering_rule_id FK
        varchar letter_number
        smallint numbering_year
        int sequence_number
        date document_date
        bigint letter_type_id FK
        bigint letter_nature_id FK
        varchar subject
        enum status
        tinyint needs_review
        varchar legacy_source
        bigint created_by FK
        bigint updated_by FK
        timestamp deleted_at
    }

    outgoing_letters {
        bigint id PK
        bigint document_id FK,UK
        varchar recipient
        bigint composer_id FK
        varchar composer_name_override
    }

    incoming_letters {
        bigint id PK
        bigint document_id FK,UK
        varchar external_letter_number
        date received_date
        varchar origin
    }

    travel_orders {
        bigint id PK
        bigint document_id FK,UK
        bigint assignment_letter_employee_id FK
        varchar position_snapshot
        date departure_date
        date return_date
        varchar destination
        text purpose
        bigint composer_id FK
    }

    assignment_letters {
        bigint id PK
        bigint document_id FK,UK
        text activity_purpose
        varchar destination
        date start_date
        date end_date
        bigint composer_id FK
    }

    assignment_letter_employees {
        bigint id PK
        bigint assignment_letter_id FK
        bigint employee_id FK
        varchar manual_name
        varchar position_snapshot
    }

    decrees {
        bigint id PK
        bigint document_id FK,UK
        bigint composer_id FK
    }

    leave_requests {
        bigint id PK
        bigint document_id FK,UK
        bigint employee_id FK
        bigint leave_type_id FK
        varchar position_snapshot
        smallint duration_days
        date start_date
        date end_date
        bigint composer_id FK
    }

    dispositions {
        bigint id PK
        bigint incoming_letter_id FK
        bigint employee_id FK
        varchar recipient_name
        text instruction
        date disposition_date
    }

    document_files {
        bigint id PK
        bigint document_id FK
        varchar storage_type
        varchar original_name
        varchar stored_name UK
        varchar path
        varchar mime_type
        bigint size
        varchar hash
        varchar external_url
        smallint version
        enum status
        bigint uploaded_by FK
    }

    audit_logs {
        bigint id PK
        bigint user_id FK
        varchar action
        varchar module
        varchar record_type
        bigint record_id
        json old_values
        json new_values
        text notes
        timestamp created_at
    }

    signatories {
        bigint id PK
        varchar name
        varchar position_name
        varchar employee_number
        tinyint is_active
    }

    letter_templates {
        bigint id PK
        varchar name
        bigint letter_type_id FK
        varchar category
        longtext body
        smallint version
        tinyint is_active
        bigint created_by FK
    }

    %% Auth relations
    users ||--o{ role_user : "has"
    roles ||--o{ role_user : "assigned to"
    roles ||--o{ permission_role : "has"
    permissions ||--o{ permission_role : "granted via"

    %% User - Employee link (optional)
    users }o--o| employees : "linked to"

    %% Master hierarchy
    units ||--o{ positions : "contains"
    units ||--o{ employees : "has"
    positions ||--o{ employees : "held by"

    %% Numbering — seri + kategori + counter
    numbering_rules ||--o{ numbering_rule_categories : "allowed for"
    numbering_rules ||--o{ numbering_sequences : "counter"
    numbering_rules ||--o{ letter_types : "default for"

    %% Documents - Numbering & Typing
    numbering_rules ||--o{ documents : "used for"
    letter_types ||--o{ documents : "classifies"
    letter_natures ||--o{ documents : "describes"

    %% Documents - Specialized (1:1 explicit FK)
    documents ||--o| outgoing_letters : "is"
    documents ||--o| incoming_letters : "is"
    documents ||--o| travel_orders : "is"
    documents ||--o| assignment_letters : "is"
    documents ||--o| decrees : "is"
    documents ||--o| leave_requests : "is"

    %% Surat Tugas many-to-many employees
    assignment_letters ||--o{ assignment_letter_employees : "assigns"
    employees ||--o{ assignment_letter_employees : "assigned in"

    %% SPD berasal dari baris pivot Surat Tugas
    assignment_letter_employees ||--o{ travel_orders : "source for"

    %% Surat Masuk disposisi
    incoming_letters ||--o{ dispositions : "has"
    employees ||--o{ dispositions : "receives"

    %% Files
    documents ||--o{ document_files : "has"
    users ||--o{ document_files : "uploads"

    %% Audit
    users ||--o{ audit_logs : "generates"

    %% Cuti
    employees ||--o{ leave_requests : "makes"
    leave_types ||--o{ leave_requests : "typed as"

    %% Templates
    letter_types ||--o{ letter_templates : "typed as"
    users ||--o{ letter_templates : "creates"

    %% Composer (penyusun)
    employees ||--o{ outgoing_letters : "composes"
    employees ||--o{ assignment_letters : "composes"
    employees ||--o{ travel_orders : "composes"
    employees ||--o{ decrees : "composes"
    employees ||--o{ leave_requests : "composes"
```

---

## Relasi Antar Tabel — Ringkasan

| Relasi | Cardinality | Implementasi |
|--------|-------------|-------------|
| users ↔ roles | N:N | pivot role_user |
| roles ↔ permissions | N:N | pivot permission_role |
| users → employees | N:1 (nullable) | users.employee_id FK nullable |
| units → positions | 1:N | positions.unit_id FK |
| units → employees | 1:N | employees.unit_id FK |
| positions → employees | 1:N | employees.position_id FK |
| numbering_rules → numbering_rule_categories | 1:N | numbering_rule_categories.numbering_rule_id FK |
| numbering_rules → numbering_sequences | 1:N | numbering_sequences.numbering_rule_id FK |
| numbering_rules → letter_types (default) | 1:N | letter_types.default_numbering_rule_id FK |
| documents → outgoing_letters | 1:0..1 | outgoing_letters.document_id FK UNIQUE |
| documents → incoming_letters | 1:0..1 | incoming_letters.document_id FK UNIQUE |
| documents → travel_orders | 1:0..1 | travel_orders.document_id FK UNIQUE |
| documents → assignment_letters | 1:0..1 | assignment_letters.document_id FK UNIQUE |
| documents → decrees | 1:0..1 | decrees.document_id FK UNIQUE |
| documents → leave_requests | 1:0..1 | leave_requests.document_id FK UNIQUE |
| assignment_letters ↔ employees | N:N | pivot assignment_letter_employees |
| assignment_letter_employees → travel_orders | 1:N | travel_orders.assignment_letter_employee_id FK NOT NULL |
| incoming_letters → dispositions | 1:N | dispositions.incoming_letter_id FK |
| documents → document_files | 1:N | document_files.document_id FK |
| numbering_rules → documents | 1:N | documents.numbering_rule_id FK |
| letter_types → documents | 1:N | documents.letter_type_id FK |
| leave_types → leave_requests | 1:N | leave_requests.leave_type_id FK |

**Relasi dihapus dari v1.0:** `employees ||--o{ travel_orders` (digantikan `assignment_letter_employees ||--o{ travel_orders`).

---

## Pending Items — Impact on ERD

### NR-01 — Kriteria "lengkap" per modul
**Dampak schema:** Tidak ada. Kriteria untuk transisi ditetapkan di business logic (service).
Nomor wajib sebelum final hanya untuk 3 kategori utama (DEC-N09). Lihat DECISION-REGISTER.md.

### NR-02 — Tabel decrees overhead
**Dampak schema:** Pertahankan tabel `decrees`. Jika field tambahan SK/SE muncul, mudah ditambahkan.

### NR-03 — Soft delete numbering_rules
**Dampak schema:** Gunakan `is_active = 0`. Tidak ada `deleted_at` pada `numbering_rules`. Sudah diimplementasikan.

### NR-04 — letter_type_id wajib di documents
**Dampak schema:** Nullable di DB. Wajib di Form Request hanya untuk modul yang memerlukan (Surat Keluar, SK/SE).

### DEC-Q14-auto — Auto numbering Cuti
**Dampak schema:** Schema sudah siap. `documents.numbering_rule_id` nullable.
**Jika dikonfirmasi AUTO:** tambahkan satu row `numbering_rules` untuk seri Cuti.
**Jika dikonfirmasi MANUAL only:** tidak ada perubahan schema.

### NR-01 lanjutan — dikaitkan DEC-N09
Nomor wajib sebelum `final` hanya untuk `outgoing_letter`, `assignment_letter`, `travel_order` (DEC-N09). Cuti dan SK/SE bisa final tanpa nomor.

### Staging impor (catatan — tanpa perubahan skema)

Tabel staging impor (`import_batches`, `import_rows`) hanya dibuat **bila UI impor (P1) dibangun** (IMPORT-MAPPING.md §13, asumsi I-01). Migrasi awal workbook 2026 berjalan lewat perintah CLI `import:legacy-workbook` tanpa staging; tidak ada perubahan skema saat ini.

---

## Riwayat Perubahan

| Versi | Tanggal | Perubahan | Alasan |
|---|---|---|---|
| 1.0 | 19 November 2026 | Dibuat | Dasar ERD untuk migrasi |
| 1.1 | 6 Desember 2026 | Tambah `numbering_rule_categories` (#14) dan `numbering_sequences` (#15); total 28 tabel; redefinisi `numbering_rules` sebagai "seri" (hapus `document_category`, `current_sequence`, `year`; tambah `code`); tambah `default_numbering_rule_id` di `letter_types`; `outgoing_letters.recipient` → NULL; tambah `start_date`/`end_date` di `assignment_letters`; `assignment_letter_employees` tambah kolom manual + `grade_snapshot` + `employee_id` → NULL; `travel_orders` ganti `employee_id` → `assignment_letter_employee_id` NOT NULL; hapus `status` dari `dispositions`; `instruction`/`disposition_date` → NULL di `dispositions`; `document_files` tambah `storage_type` dan `external_url`; `documents` tambah `sequence_number`, `needs_review`, `legacy_source` + constraint UNIQUE + CHECK; perbaiki deskripsi SPD (seri S- bersama); perbarui Mermaid; hapus bagian "Uniqueness Constraints Opsi A/B/C" | Terapkan ERD-v1.1-DELTA.md bagian A dan B; keputusan owner 6 Des 2026 |
| 1.2 | 6 Desember 2026 | Tambah entitas signatories dan letter_templates di Mermaid; relasi letter_types dan users ke letter_templates; perbaiki TODO-OWNER block (karakter kontrol, backtick, teks literal); perbarui header ke v1.2 dan Dasar ke v3.1 | Langkah 5 review + kerapian |
| 1.3 | 7 Desember 2026 | `documents.legacy_source` diberi UNIQUE (uk_legacy_source, NULL diizinkan) dengan format kunci `{tahun}:{SHEET}!R{baris}` (IMPORT-MAPPING.md U5, asumsi I-08); index documents tambah UK(legacy_source); Pending Items tambah catatan tabel staging impor (P1) tanpa perubahan skema; Dasar tambah IMPORT-MAPPING.md | Integrasi IMPORT-MAPPING.md v1.0 |
| 1.3 (patch) | 7 Desember 2026 | Perbaiki sintaks Mermaid: tambah kurung penutup `}` entitas `audit_logs`; ubah atribut key ganda `FK UK` → `FK,UK` pada 6 entitas (outgoing_letters, incoming_letters, travel_orders, assignment_letters, decrees, leave_requests) | Perbaikan sintaks diagram |
| 1.4 | 7 Desember 2026 | `document_files` ditambah constraint `UNIQUE KEY uk_document_version (document_id, version)` di bagian Constraint dan Index (menggantikan `IDX(document_id, version)`); blok TODO-OWNER terkait dihapus dari Pending Items | Disetujui OWNER 7 Desember 2026 (DEC-D01 di DECISION-REGISTER.md v3.4) |
