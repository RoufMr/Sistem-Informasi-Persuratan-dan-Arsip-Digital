# NUMBERING SPEC
# Sistem Penomoran Surat — SIPADU Kemenhaj Kabupaten Tabanan

**Versi:** 1.0
**Tanggal:** 6 Desember 2026
**Status:** Aktif (sumber tunggal penomoran)
**Menggantikan:** ARCHITECTURE.md §7 (Numbering Architecture) dan ERD.md bagian "Uniqueness Constraints" serta tabel `numbering_rules`
**Dasar:** DECISION-REGISTER.md v3.1, jawaban owner 6 Des 2026, analisis workbook Excel

---

## 1. Mengapa dokumen ini dibuat

Rancangan lama mengasumsikan **satu kategori dokumen = satu aturan nomor = satu sequence**, dan uniqueness dijaga di level aplikasi. Data Excel dan jawaban owner menunjukkan hal berbeda:

| Fakta | Sumber |
|---|---|
| Seri `S-` dipakai **bersama** oleh Surat Keluar, SPD, dan Surat Keterangan; nomornya berbeda-beda (satu sequence) | Jawaban owner #1; contoh S-82 (Surat Keterangan) di antara S-81 dan S-86 (Surat Keluar) |
| Seri yang tercatat: `S-`, `ST-`, `BA-` | Jawaban owner #2; `BA-01/...` di sheet Surat Keluar |
| Kode kantor/format berubah di tengah tahun (`Kk.17.3/KW.17` → `Kk.17.03`) dan ada 12 variasi ejaan di Surat Tugas | Excel |
| Nomor ganda (ST-11 dua kali), nomor typo (`S-0517.3`), nomor placeholder (`S-  /...`) | Excel |

Konsekuensinya: **uniqueness dan sequence ditentukan oleh "seri nomor", bukan oleh `document_type`.**

---

## 2. Konsep

| Istilah | Arti |
|---|---|
| **Seri** (`numbering_rules`) | Satu deret nomor dengan prefix dan sequence sendiri. Seed awal: `S`, `ST`, `BA`. |
| **Periode** | Tahun penomoran (`numbering_year`). Sequence reset tiap tahun (DEC-Q12-data). |
| **Counter** (`numbering_sequences`) | Nomor terakhir yang terpakai per (seri, tahun). Dikunci saat dipakai. |
| **Sequence number** | Angka urut bulat di `documents.sequence_number`. Dasar uniqueness. |
| **Letter number** | String nomor tampilan (`S-02/KK.17.03/2026`). Snapshot, tidak diubah otomatis bila pattern berubah. |

**Prinsip:**
1. Uniqueness dijaga pada `(seri, tahun, sequence_number)`, **bukan** pada string nomor. String rentan ejaan (`Kk.`/`KK.`/spasi).
2. Penegakan uniqueness ada **di database** (UNIQUE index), bukan hanya aplikasi (BR-010).
3. Nomor yang pernah terbit tidak dipakai ulang secara otomatis.
4. Dokumen tanpa seri (SK/SE bernomor bebas, Cuti, Surat Masuk) tidak punya uniqueness (DEC-Q09 revisi, lihat DECISION-REGISTER.md v3.1).

---

## 3. Model data

### 3.1 `numbering_rules` (diredefinisi = "seri")

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED PK | NO | |
| code | VARCHAR(20) UNIQUE | NO | `S`, `ST`, `BA` |
| name | VARCHAR(200) | NO | Contoh: "Seri S (Surat Dinas, SPD, Surat Keterangan)" |
| prefix | VARCHAR(20) | NO | `S-`, `ST-`, `BA-` — dipakai memvalidasi & mengurai nomor manual |
| pattern | VARCHAR(200) | NO | `S-{sequence}/KK.17.03/{year}` |
| start_sequence | INT UNSIGNED | NO | Default 1 |
| padding | TINYINT UNSIGNED | NO | Default 2 (tidak memotong angka lebih panjang: `ST-114`) |
| reset_period | ENUM('never','yearly','monthly') | NO | Default `yearly`. **MVP hanya `yearly` yang didukung** (lihat §9) |
| is_active | TINYINT(1) | NO | |
| notes | TEXT | YES | |
| timestamps | | | |

**Dihapus dari tabel ini:** `document_category`, `current_sequence`, `year` (pindah ke tabel di bawah).

Placeholder pattern: `{sequence}`, `{year}`. Kode kantor (`KK.17.03`) ditulis langsung di pattern, tidak di-hardcode di kode aplikasi (DEC-Q11/DEC-FD18).

### 3.2 `numbering_rule_categories` (seri boleh dipakai kategori mana)

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED PK | NO | |
| numbering_rule_id | FK → numbering_rules.id | NO | |
| document_category | VARCHAR(50) | NO | `outgoing_letter`, `travel_order`, `assignment_letter`, `decree` |
| is_default | TINYINT(1) | YES | `1` = seri bawaan kategori; selain itu `NULL` |

- `UNIQUE(numbering_rule_id, document_category)`
- `UNIQUE(document_category, is_default)` → MySQL mengizinkan banyak `NULL`, jadi **maksimal satu default per kategori** tanpa trik tambahan.

### 3.3 `numbering_sequences` (counter)

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED PK | NO | |
| numbering_rule_id | FK | NO | |
| period_year | SMALLINT UNSIGNED | NO | Tahun penomoran |
| last_number | INT UNSIGNED | NO | Sequence terakhir yang terpakai (`start_sequence - 1` saat baru dibuat) |
| timestamps | | | |

`UNIQUE(numbering_rule_id, period_year)`. Reset tahunan = baris baru untuk tahun baru → **idempoten secara alami**, tidak ada operasi "reset" yang bisa terjadi dua kali, dan tahun lama tetap bisa diisi (backfill).

### 3.4 Perubahan pada `documents`

| Kolom | Perubahan |
|---|---|
| `sequence_number` INT UNSIGNED NULL | **Baru** (lihat ERD.md v1.2) |
| `numbering_rule_id` | Tetap; sekarang berarti "seri" untuk mode auto **dan** manual |
| `numbering_year` | Tetap; default `YEAR(document_date)`, tidak di-parse dari string |

Constraint:

```sql
ALTER TABLE documents
  ADD COLUMN sequence_number INT UNSIGNED NULL AFTER numbering_year,
  ADD UNIQUE KEY uk_series_number (numbering_rule_id, numbering_year, sequence_number),
  ADD CONSTRAINT ck_sequence_requires_series CHECK (
    sequence_number IS NULL
    OR (numbering_rule_id IS NOT NULL AND numbering_year IS NOT NULL)
  ); -- CHECK: MySQL 8.0.16+ / MariaDB 10.2.1+
```

Baris dengan `sequence_number` NULL (draft, SK/SE bebas, Cuti, Surat Masuk) tidak terkena UNIQUE — perilaku native MySQL. Soft delete (`deleted_at`) **tidak** membebaskan nomor, karena baris tetap ada.

### 3.5 `letter_types`: seri bawaan per jenis

Tambah `default_numbering_rule_id` BIGINT UNSIGNED NULL FK → numbering_rules.id. Contoh: jenis "Berita Acara" → seri `BA`; "Surat Keterangan" → seri `S`.

---

## 4. Seed awal (perlu konfirmasi — lihat §12)

| Seri | prefix | pattern | Kategori (default) |
|---|---|---|---|
| S | `S-` | `S-{sequence}/KK.17.03/{year}` | outgoing_letter (✔), travel_order (✔), decree |
| ST | `ST-` | `ST-{sequence}/KK.17.03/{year}` | assignment_letter (✔) |
| BA | `BA-` | `BA-{sequence}/KK.17.03/{year}` | outgoing_letter |

Tidak ada seri untuk Surat Masuk (DEC-FD13) maupun Cuti (DEC-Q14-auto masih pending). SK/SE boleh memakai nomor bebas (mis. `01 Tahun 2026`) tanpa seri.

---

## 5. Memilih seri untuk dokumen

Urutan keputusan:
1. Pilihan eksplisit operator pada dropdown "Seri nomor" (hanya seri yang diizinkan untuk kategori itu, lewat `numbering_rule_categories`).
2. Jika kosong: `letter_types.default_numbering_rule_id` dari jenis surat terpilih.
3. Jika kosong: seri `is_default = 1` untuk kategori dokumen.
4. Jika tetap kosong: dokumen tanpa seri (hanya sah untuk `decree` dan `leave_request`).

**Kategori yang wajib punya seri:** `outgoing_letter`, `assignment_letter`, `travel_order`. Untuk kategori ini, `numbering_rule_id` wajib terisi sebelum nomor diterbitkan, baik AUTO maupun MANUAL (DEC-N09).

Aturan "nomor wajib sebelum final" berlaku **hanya** untuk tiga kategori di atas; Cuti dan SK/SE bisa final tanpa nomor.

---

## 6. Mode AUTO

```
DB::transaction (retry maks 3x bila deadlock atau error 1062):
  1. rule  = resolveSeries(document)            // §5; harus is_active
  2. year  = document.numbering_year ?? YEAR(document.document_date)
  3. INSERT IGNORE INTO numbering_sequences
        (numbering_rule_id, period_year, last_number)
        VALUES (rule.id, year, rule.start_sequence - 1)
  4. SELECT last_number FROM numbering_sequences
        WHERE numbering_rule_id = rule.id AND period_year = year
        FOR UPDATE                                // serialisasi antar-operator
  5. next = last_number + 1
  6. UPDATE numbering_sequences SET last_number = next
  7. letter_number = render(rule.pattern, sequence=LPAD(next, rule.padding, '0'), year=year)
  8. simpan documents: numbering_mode='auto', numbering_rule_id, numbering_year,
        sequence_number=next, letter_number
  9. AuditService: action='create'/'number_change'
```

- Field nomor read-only di UI.
- Seluruh langkah berada dalam transaksi yang sama dengan penyimpanan dokumen. Jika simpan gagal, counter ikut rollback (tidak ada nomor "bocor").

## 7. Mode MANUAL

```
DB::transaction:
  1. rule  = resolveSeries(document)
     - Jika kategori wajib seri dan rule = null → tolak
     - Jika rule = null (decree/cuti): simpan letter_number apa adanya,
       sequence_number = NULL, lewati langkah 2–6
  2. Validasi string: setelah trim, harus diawali rule.prefix (case-insensitive).
     sequence_number = bilangan bulat tepat setelah prefix (abaikan nol di depan).
     Karakter setelah angka harus "/" atau spasi; jika tidak → tolak
     ("Nomor tidak sesuai format seri S-").
  3. year  = numbering_year dari form (default YEAR(document_date)) — BUKAN dari string.
  4. Pastikan baris counter ada (INSERT IGNORE) lalu SELECT ... FOR UPDATE
  5. Cek duplikat: documents WHERE rule, year, sequence_number (kecuali dirinya sendiri)
     → ada: tolak, tampilkan dokumen yang memakai nomor itu
  6. Simpan; counter: last_number = GREATEST(last_number, sequence_number)
```

- Langkah 6 mencegah AUTO berikutnya bertabrakan dengan nomor manual yang lebih besar (DEC-N03).
- Manual dengan nomor lebih kecil dari counter (isi nomor lama) tidak menggeser counter.
- UI menampilkan pratinjau "Seri S, urutan 50, tahun 2026" sebelum simpan.

## 8. Siklus hidup nomor

| Kejadian | Perlakuan nomor |
|---|---|
| Status `batal` | Nomor tetap terpakai (baris dan sequence_number tetap). Tidak bisa dipakai ulang. |
| Soft delete dokumen | Nomor tetap terpakai. |
| `salah_nomor` lalu dikoreksi | `letter_number`, `sequence_number` diganti dengan nomor baru dalam transaksi + audit `number_change` (old/new + notes wajib). Nomor lama menjadi terlewat; hanya bisa dipakai lagi lewat mode MANUAL oleh pemegang `documents.correct`. |
| Nomor terlewat | Diizinkan (data nyata punya banyak lubang). Laporan "nomor terlewat per seri/tahun" disarankan sebagai fitur P1 untuk merapikan kondisi arsip. |
| Perubahan pattern/kode kantor | Hanya berlaku untuk nomor baru. Nomor lama tidak dihitung ulang. |
| Edit `numbering_year` setelah nomor terbit | Tidak diizinkan kecuali lewat alur koreksi nomor. |

## 9. Reset period

Hanya `yearly` yang didukung di MVP (DEC-Q12-data). Alasan: kunci uniqueness `(seri, tahun, sequence)` tidak memuat bulan, jadi `monthly` akan menghasilkan duplikat palsu, dan `never` membuat tahun berbeda tidak saling terdeteksi. Kolom enum tetap ada; `NumberingRuleRequest` menolak nilai selain `yearly` sampai kunci diperluas (misal menambah `numbering_month`).

## 10. Concurrency dan error

- Serialisasi lewat `SELECT ... FOR UPDATE` pada **satu baris counter** di `numbering_sequences` (seri+tahun, DEC-N02). Berbeda dengan `SELECT COUNT(*) ... FOR UPDATE` pada baris yang belum ada, penguncian baris counter deterministik.
- Pertahanan kedua: UNIQUE `uk_series_number`. Error 1062 diterjemahkan menjadi `DuplicateNumberException` ("Nomor ini sudah digunakan pada seri S tahun 2026").
- Deadlock: retry maksimum 3 kali dengan jeda singkat, lalu tampilkan error yang bisa dicoba ulang.

## 11. Aturan import data lama

Import melalui staging (BR-011). Khusus nomor:

1. `letter_number` disimpan **apa adanya** (string asli, termasuk ejaan berbeda). `numbering_mode = 'manual'`.
2. Seri ditentukan dari prefix (`S-`, `ST-`, `BA-`). `sequence_number` diurai dengan aturan §7 langkah 2. `numbering_year` = `YEAR(document_date)`.
3. Ditandai `needs_review` (DEC-N08) dan tidak diimpor otomatis bila:
   - angka urut diikuti karakter selain `/` atau spasi (contoh: `S-0517.3/KW.17/2026`, `S-55Kk. 17.3/2026`);
   - nomor placeholder (`S-  /Kk.17.3/KW.17/2026`) → diimpor sebagai draft tanpa nomor;
   - prefix tak dikenal (`SK`, `01 Tahun 2026`) → tanpa seri, tanpa uniqueness;
   - duplikat dalam batch (contoh: ST-11 dua kali di 2026) → operator memilih: ubah salah satu menjadi `salah_nomor` dengan `sequence_number` kosong plus catatan, atau koreksi nomornya;
   - nomor dari seri luar kantor (contoh `ST-114/Kw. 17/2026`, kemungkinan terbitan Kanwil) → tentukan apakah dicatat tanpa seri.
4. Setelah import, counter diset ke `MAX(sequence_number)` per (seri, tahun).
5. Kode kantor tidak diverifikasi terhadap pattern saat import; hanya sequence dan prefix yang diperiksa.

## 12. Asumsi yang perlu dikonfirmasi

Status semua asumsi di bawah ini: **ASUMSI / PENDING** (belum diverifikasi ke Kemenhaj). Detail ada di DECISION-REGISTER.md v3.1 bagian PENDING.

| ID | Asumsi | Dampak bila salah |
|---|---|---|
| N-01 | Pattern `BA-{sequence}/KK.17.03/{year}`, reset tahunan, sequence terpisah dari `S-` | Ubah seed |
| N-02 | Surat Keterangan tetap di modul SK/SE (sesuai sheet Excel) dengan jenis surat sendiri dan seri bawaan `S` | Bisa dipindah ke Surat Keluar tanpa ubah skema |
| N-03 | AUTO untuk tanggal dokumen tahun lalu diperbolehkan (mengambil counter tahun itu) dengan peringatan nomor tidak berurutan tanggal | Bila dilarang, tolak saat `numbering_year ≠ tahun berjalan` |
| N-04 | Nomor lama hasil koreksi boleh dipakai ulang hanya via MANUAL | Bila dilarang, tambah tabel `retired_numbers` |
| N-05 | Satu SPD dapat memakai seri `S` bersama; contoh format SPD hanya `S-` (tanpa prefix khusus SPD) | Tambah seri baru |

## 13. Test yang wajib (prioritas AGENTS.md §13)

1. AUTO menghasilkan S-01, S-02, S-03 berurutan untuk seri S.
2. AUTO Surat Keluar, SPD, dan Surat Keterangan **berbagi** counter (S-01, S-02, S-03 lintas jenis tanpa duplikat).
3. AUTO `ST` dan `BA` memiliki counter terpisah dari `S`.
4. Pergantian tahun: dokumen bertanggal 2027 mulai dari 01; dokumen bertanggal 2026 tetap bisa AUTO lanjut dari counter 2026.
5. MANUAL: nomor duplikat (seri+tahun+urutan sama) ditolak walau ejaan kode kantor berbeda (`Kk.17.03` vs `KK. 17.03`).
6. MANUAL: prefix salah atau angka diikuti huruf ditolak.
7. MANUAL S-50 saat counter 48 → AUTO berikutnya S-51.
8. MANUAL nomor lama (S-20) tidak menggeser counter.
9. Dua request AUTO paralel (≥20 proses) tidak menghasilkan nomor ganda dan tidak ada lubang karena rollback.
10. Rollback simpan dokumen mengembalikan counter.
11. Dokumen `batal` dan soft-deleted tetap memblokir pemakaian nomor yang sama.
12. SK/SE tanpa seri, Cuti tanpa nomor, dan Surat Masuk **tidak** terkena uniqueness.
13. Nomor wajib sebelum `final` hanya untuk Surat Keluar/Tugas/SPD; Cuti dan SK/SE bisa final tanpa nomor.
14. Koreksi nomor (`salah_nomor`) menulis audit `number_change` dengan old/new dan notes.
15. Import: parsing `S-0517.3/...` → `needs_review`; placeholder → draft tanpa nomor; ST-11 ganda → konflik terdeteksi.

---

## Riwayat Perubahan

| Versi | Tanggal | Perubahan | Alasan |
|---|---|---|---|
| 1.0 | 6 Desember 2026 | Dibuat; menggantikan ARCHITECTURE.md §7 dan bagian uniqueness ERD.md v1.0 | Rancangan lama bertentangan dengan data Excel dan keputusan owner 6 Des 2026 |
| 1.0 (patch) | 6 Desember 2026 | Ganti rujukan `ERD-v1.1-DELTA.md` → `DECISION-REGISTER.md v3.1` dan `ERD.md v1.2` | ERD-v1.1-DELTA.md diarsip setelah merge ke ERD.md v1.2 |
| 1.0 (patch 2) | 6 Desember 2026 | Perbarui rujukan DECISION-REGISTER.md v3.0 → v3.1 dan ERD.md v1.1 → v1.2 | Kerapian versi |
