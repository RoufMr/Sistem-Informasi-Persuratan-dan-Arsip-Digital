# Product Requirements Document (PRD)
# Sistem Informasi Persuratan dan Arsip Digital Kemenhaj Kabupaten Tabanan

**Versi:** 1.3
**Status:** Draft v1.3 — Bila bertentangan dengan DECISION-REGISTER.md, Register yang berlaku.
**Tanggal:** 7 Desember 2026
**Basis utama:** Struktur workbook `Arsip Digital Persuratan Kemenhaj Tabanan .xlsx` yang diberikan pengguna.
**Dasar:** Workbook arsip lama, keputusan pada DECISION-REGISTER.md, aturan migrasi data lama pada IMPORT-MAPPING.md

---

## 1. Ringkasan Produk

### 1.1 Nama Produk

**Sistem Informasi Persuratan dan Arsip Digital Kemenhaj Kabupaten Tabanan**

Singkatan yang dapat digunakan selama pengembangan:

**SIPADU Kemenhaj Tabanan** — nama ini hanya sebagai nama kerja dan dapat diganti.

### 1.2 Tujuan Produk

Sistem dibuat untuk mengelola proses persuratan dan arsip dokumen secara terstruktur, terpusat, terdokumentasi, dan mudah dicari.

Produk mencakup dua fungsi besar:

1. **Manajemen persuratan**
   - Pembuatan surat.
   - Pengelolaan nomor surat.
   - Pencatatan surat masuk.
   - Pembuatan/pencatatan surat keluar.
   - Surat tugas.
   - SPD.
   - SK/SE.
   - Cuti.

2. **Arsip digital**
   - Penyimpanan file dokumen.
   - Pencarian dokumen.
   - Filter berdasarkan kategori dan metadata.
   - Pelacakan status dokumen.
   - Riwayat aktivitas.

### 1.3 Masalah yang Diselesaikan

Sistem ditujukan untuk mengurangi ketergantungan pada pencatatan spreadsheet dan penyimpanan file yang tersebar.

Masalah utama yang menjadi target:

- Data surat sulit dicari apabila hanya menggunakan spreadsheet.
- Nomor surat perlu dikelola secara konsisten.
- Dokumen digital perlu dikaitkan langsung dengan metadata surat.
- Data pegawai yang berulang dapat menyebabkan inkonsistensi.
- Status arsip perlu terlihat jelas.
- Riwayat perubahan perlu dapat ditelusuri.
- Beberapa kategori dokumen memiliki field yang berbeda sehingga membutuhkan struktur data khusus.
- Operator membutuhkan cara input yang lebih terkontrol daripada mengetik seluruh data secara bebas.

---

# 2. Dasar Kebutuhan dan Sumber Data

Struktur awal produk berasal dari workbook **Arsip Digital Persuratan Kemenhaj Tabanan .xlsx**.

Workbook tersebut memiliki kategori:

1. **SURAT KELUAR**
2. **SURAT MASUK**
3. **SPD**
4. **SURAT TUGAS**
5. **SK/SE**
6. **CUTI**

Field berikut dipertahankan sebagai baseline karena berasal dari struktur arsip tersebut.

## 2.1 Surat Keluar

Field:

- No
- Nomor Surat
- Tgl Surat
- Sifat
- Perihal
- Tujuan
- Penyusun
- Jenis Surat
- Unggah Surat/Link

## 2.2 Surat Masuk

Field:

- No
- No Surat
- Tgl Surat
- Tgl Terima
- Asal Surat
- Perihal
- Jenis Surat
- Disposisi
- Link Surat

## 2.3 SPD

Field:

- No
- Tanggal
- Nama
- Pangkat Jabatan/Gol
- Dari Tanggal
- Hingga Tanggal
- Tujuan
- Maksud Tujuan
- Penyusun
- Unggah File

## 2.4 Surat Tugas

Field:

- No
- Nomor Surat
- Tanggal
- Tujuan Kegiatan
- Tujuan Tempat
- Penyusun
- Unggah Surat/Link

## 2.5 SK/SE

Field:

- No
- Jenis Surat
- Nomor
- Tanggal
- Perihal
- Penyusun
- Link Unggah Surat

## 2.6 Cuti

Field:

- No
- Nomor
- Tanggal
- Nama
- Jabatan
- Jenis Cuti
- Lama Cuti
- Tanggal Awal
- Tanggal Akhir
- Arsip

### Catatan sumber

Workbook juga memperlihatkan contoh pola nomor dan status arsip. Contoh yang terlihat antara lain pola `S-01/Kw.17/2026`, `ST-01/Kw.17/2026`, dan format SK seperti `01 Tahun 2026`. Format `SI-01/KW.18.7/2026` tidak ditemukan di workbook. `Kw.17` adalah kode Kanwil Bali, bukan kode kantor Tabanan; bukan format resmi yang dipakai sistem ini.

Status/keterangan yang digunakan dalam arsip antara lain konsep seperti:

- Belum unggah dokumen
- Salah Nomor surat
- Batal Surat
- Komplit/Lengkap

Format tersebut menjadi referensi kebutuhan sistem, tetapi daftar aturan nomor resmi dan daftar status final harus dikonfirmasi oleh pihak Kemenhaj sebelum produksi.

---

# 3. Tujuan Bisnis

## 3.1 Tujuan Utama

Membangun satu aplikasi yang menjadi pusat pengelolaan data persuratan dan arsip digital Kemenhaj Kabupaten Tabanan.

## 3.2 Tujuan Operasional

Sistem harus mampu:

- Mengurangi input data berulang.
- Meminimalkan kesalahan nomor surat.
- Mempercepat pencarian arsip.
- Menyediakan metadata dokumen yang konsisten.
- Memudahkan operator mengunggah dan menemukan dokumen.
- Menyediakan histori aktivitas.
- Menyediakan fondasi untuk otomatisasi pembuatan surat.
- Memisahkan data umum dokumen dari data khusus setiap jenis surat.

## 3.3 Indikator Keberhasilan

MVP dianggap berhasil apabila:

1. Seluruh enam kategori arsip dapat dikelola.
2. Operator dapat membuat/mencatat dokumen tanpa mengedit database secara langsung.
3. Nomor otomatis dapat menghasilkan nomor berikutnya sesuai aturan yang dikonfigurasi.
4. Nomor manual tetap tersedia.
5. Sistem menolak nomor duplikat.
6. File dapat disimpan dan dikaitkan dengan dokumen.
7. Dokumen dapat dicari berdasarkan metadata utama.
8. Riwayat aktivitas penting tercatat.
9. Hak akses pengguna berjalan sesuai role.
10. Data lama dari spreadsheet dapat dimigrasikan setelah proses mapping dan validasi.

---

# 4. Ruang Lingkup Produk

## 4.1 In Scope — MVP

### Modul utama

- Dashboard
- Surat Keluar
- Surat Masuk
- SPD
- Surat Tugas
- SK/SE
- Cuti
- Arsip Digital
- Master Data
- Pengguna dan Role
- Audit Log
- Pengaturan instansi
- Sistem nomor surat
- Upload dan pengelolaan file
- Pencarian dan filter
- Export data dasar

## 4.2 Out of Scope untuk MVP

Fitur berikut tidak wajib pada versi pertama:

- Tanda tangan elektronik tersertifikasi.
- Integrasi langsung dengan sistem nasional.
- Integrasi WhatsApp otomatis.
- OCR seluruh dokumen.
- AI untuk membuat surat.
- Workflow approval multi-level yang kompleks.
- Integrasi cloud storage eksternal.
- QR verification publik.
- Mobile application native.

Fitur tersebut dapat masuk roadmap fase berikutnya.

---

# 5. Pengguna Sistem dan Role

Pemetaan hak per role yang berlaku ada di **PERMISSION-MATRIX.md §4** (Administrator, Operator/TU, Pimpinan, Viewer; dapat diubah admin lewat UI). Daftar di bawah adalah uraian hak secara umum.


## 5.1 Administrator

Hak:

- Mengelola pengguna.
- Mengelola role.
- Mengelola pegawai.
- Mengelola jenis surat.
- Mengelola aturan nomor.
- Mengelola template.
- Mengelola konfigurasi instansi.
- Melihat audit log.
- Mengelola arsip.

## 5.2 Operator / Tata Usaha

Hak:

- Membuat dokumen.
- Menginput surat masuk.
- Menginput surat keluar.
- Mengelola SPD.
- Mengelola surat tugas.
- Mengelola SK/SE.
- Mengelola cuti.
- Upload file.
- Mencari arsip.
- Mengubah data sesuai kewenangan.

Operator tidak boleh mengubah konfigurasi sistem kritis kecuali diberikan permission.

## 5.3 Pimpinan / Pejabat

Hak minimal:

- Melihat dashboard.
- Melihat dokumen.
- Melihat arsip.
- Melihat detail surat.
- Melihat status.
- Opsional: approval pada fase berikutnya.

## 5.4 Viewer

Hak:

- Melihat data yang diizinkan.
- Mencari arsip.
- Tidak dapat membuat atau mengubah data.

---

# 6. Arsitektur Informasi

Navigasi utama:

```text
Dashboard
│
├── Persuratan
│   ├── Surat Masuk
│   ├── Surat Keluar
│   ├── Surat Tugas
│   ├── SPD
│   ├── SK/SE
│   └── Cuti
│
├── Arsip Digital
│
├── Master Data
│   ├── Pegawai
│   ├── Jenis Surat
│   ├── Sifat Surat
│   ├── Jabatan
│   ├── Unit/Bagian
│   ├── Penandatangan
│   ├── Aturan Nomor
│   └── Template Surat
│
└── Administrasi
    ├── Pengguna
    ├── Role & Permission
    ├── Pengaturan Instansi
    └── Audit Log
```

---

# 7. Persyaratan Fungsional

## FR-001 — Login

Sistem harus menyediakan autentikasi pengguna.

Kebutuhan:

- Username/email.
- Password.
- Logout.
- Session management.
- Password hashing.
- Proteksi route berdasarkan authentication.

## FR-002 — Role dan Permission

Sistem harus membatasi akses berdasarkan role dan permission.

Daftar permission final (21) dan pemetaan role berada di **`docs/PERMISSION-MATRIX.md`** (sumber tunggal otorisasi; lihat §3 untuk daftar permission dan §4 untuk matriks role).
---

# 8. Dashboard

Dashboard menampilkan ringkasan:

- Jumlah Surat Masuk.
- Jumlah Surat Keluar.
- Jumlah Surat Tugas.
- Jumlah SPD.
- Jumlah SK/SE.
- Jumlah Cuti.
- Jumlah arsip.
- Dokumen belum lengkap.
- Dokumen batal.
- Dokumen dengan status salah nomor.
- Aktivitas terbaru.

Filter dashboard:

- Hari ini.
- Minggu ini.
- Bulan ini.
- Tahun ini.
- Custom date range.

---

# 9. Modul Surat Keluar

## 9.1 Daftar Surat Keluar

Kolom minimal:

- Nomor Surat.
- Tanggal.
- Sifat.
- Perihal.
- Tujuan.
- Penyusun.
- Jenis Surat.
- Status.
- File.

Fungsi:

- Search.
- Filter tanggal.
- Filter jenis.
- Filter sifat.
- Filter status.
- Sort.
- Pagination.
- Detail.
- Edit.
- Upload.
- Export.

## 9.2 Tambah Surat Keluar

Form:

1. Mode nomor.
2. Nomor surat.
3. Tanggal surat.
4. Sifat.
5. Perihal.
6. Tujuan.
7. Penyusun.
8. Jenis surat.
9. File surat.

---

# 10. Sistem Nomor Surat

Ini merupakan requirement inti.

## 10.1 Dua mode saja

Sistem harus menyediakan tepat dua mode:

```text
AUTO
MANUAL
```

UI dapat menggunakan toggle/radio:

```text
Nomor Surat

[● Otomatis] [○ Manual]
```

## 10.2 Mode Otomatis

Jika otomatis:

- Sistem menentukan sequence.
- Sistem mengambil numbering rule.
- Sistem membentuk nomor.
- Field nomor menjadi read-only.
- Sistem mengecek duplikasi.
- Sistem menyimpan sequence yang digunakan.

Contoh:

```text
Rule:
S-{sequence}/KK.17.03/{year}

Sequence:
1

Hasil:
S-01/KK.17.03/2026
```

## 10.3 Mode Manual

Jika manual:

- Operator memasukkan nomor.
- Field dapat diedit.
- Sistem melakukan validasi.
- Sistem tetap menolak nomor duplikat.

## 10.4 Surat Masuk

Surat masuk **tidak menggunakan auto-numbering internal**, karena nomor merupakan nomor dari surat yang diterima.

---

# 11. Numbering Rule

Tabel `numbering_rules` (seri penomoran) memiliki kolom:

- `code` — kode seri unik, contoh: `S`, `ST`, `BA`.
- `name` — nama seri, contoh: "Seri S (Surat Dinas, SPD, Surat Keterangan)".
- `prefix` — prefix statis, contoh: `S-`, `ST-`, `BA-`.
- `pattern` — pola nomor, contoh: `S-{sequence}/KK.17.03/{year}`.
- `start_sequence` — nomor awal sequence.
- `padding` — panjang padding angka urut.
- `reset_period` — kapan sequence direset (`yearly`/`monthly`/`never`).
- `is_active` — nonaktifkan seri tanpa hapus.
- `notes` — keterangan tambahan.

**Kategori dokumen** yang diizinkan per seri dikelola di tabel `numbering_rule_categories` (seri ↔ kategori, satu default per kategori).

**Counter sequence** per (seri, tahun) disimpan di tabel `numbering_sequences` — bukan di `numbering_rules`. Reset tahunan berarti baris baru untuk tahun baru.

Contoh pattern:

```text
S-{sequence}/KK.17.03/{year}
```

```text
ST-{sequence}/KK.17.03/{year}
```

```text
BA-{sequence}/KK.17.03/{year}
```

Sistem tidak boleh mengasumsikan semua kategori menggunakan pola yang sama.

## 11.1 Concurrency

Sistem harus mencegah dua operator mendapatkan nomor otomatis yang sama.

Implementasi teknis harus menggunakan transaksi database dan mekanisme locking/atomic increment.

---

# 12. Modul Surat Masuk

## 12.1 Form

- Nomor surat.
- Tanggal surat.
- Tanggal terima.
- Asal surat.
- Perihal.
- Jenis surat.
- Disposisi.
- File surat.

## 12.2 Disposisi

Disposisi bersifat ringan (DEC-Q08): mendukung banyak penerima (satu record per penerima); instruksi dan tanggal opsional; tidak ada kolom status.

Minimal:

- Penerima disposisi (dari master pegawai atau nama bebas; salah satu wajib diisi).
- Instruksi (opsional).
- Tanggal (opsional).
- Catatan (opsional).

Surat tanpa disposisi = nol baris; mayoritas surat di workbook tidak memiliki disposisi.

---

# 13. Modul SPD

SPD memiliki nomor resmi menggunakan seri `S-` bersama Surat Keluar dan Surat Keterangan — satu sequence bersama (DEC-Q13 revisi). SPD wajib berasal dari satu Surat Tugas (DEC-N04); pegawai pada SPD dipilih dari daftar penerima Surat Tugas induk.

Form:

- Surat Tugas induk (wajib dipilih; pegawai terisi dari pivot Surat Tugas).
- Mode nomor AUTO/MANUAL dengan seri S.
- Nomor surat.
- Tanggal.
- Pangkat/jabatan/golongan (snapshot dari data Surat Tugas, boleh di-override).
- Dari tanggal.
- Hingga tanggal.
- Tujuan.
- Maksud tujuan.
- Penyusun.
- File.

## 13.1 Data Pegawai

Pegawai di SPD diambil dari baris pivot `assignment_letter_employees` Surat Tugas induk (termasuk pegawai manual). Snapshot jabatan/pangkat/golongan disalin dari pivot saat SPD dibuat dan boleh di-override dengan permission + audit.

---

# 14. Modul Surat Tugas

Satu Surat Tugas dapat menugaskan banyak pegawai (DEC-Q05). Pegawai di luar 5 staf utama dapat diinput manual (DEC-N06). Surat Tugas memiliki periode `start_date` - `end_date`; kegiatan sehari mengisi end = start (DEC-N05).

Form:

- Mode nomor (AUTO/MANUAL, seri ST).
- Nomor surat.
- Tanggal.
- Tujuan kegiatan.
- Tujuan tempat.
- Pegawai yang ditugaskan (banyak; dari master atau input manual; minimal 1).
- Tanggal mulai.
- Tanggal selesai (default = tanggal mulai).
- Penyusun.
- File surat.

Nomor mendukung:

```text
Otomatis
Manual
```
---

# 15. Modul SK/SE

Form:

- Jenis surat.
- Mode nomor.
- Nomor.
- Tanggal.
- Perihal.
- Penyusun.
- File.

Jenis surat minimal membedakan:

```text
SK
SE
```

Daftar jenis dapat dikembangkan melalui master data.

Surat Keterangan termasuk dalam modul ini **(ASUMSI N-02 — belum dikonfirmasi ke Kemenhaj)**. Surat Keterangan menggunakan seri `S-` bersama Surat Keluar dan SPD (konfirmasi diperlukan — lihat G2-04 di KEMENHAJ-CONFIRMATION-QUESTIONS.md).

---

# 16. Modul Cuti

Form:

- Nomor.
- Tanggal.
- Nama pegawai.
- Jabatan.
- Jenis cuti.
- Lama cuti.
- Tanggal awal.
- Tanggal akhir.
- Arsip.

## 16.1 Lama Cuti

Lama cuti **diinput manual** oleh operator; sistem tidak menghitung otomatis (DEC-Q07-calc, dikonfirmasi). Kolom selisih tanggal boleh ditampilkan sebagai referensi UI saja.

Nomor cuti bersifat opsional (nullable). Kolom Nomor di sheet Cuti pada workbook kosong (tidak terisi). Automatic numbering Cuti masih pending konfirmasi (DEC-Q14-auto).

---

# 17. Arsip Digital

Arsip Digital menjadi pusat pencarian seluruh dokumen.

## 17.1 Fitur

- Search global.
- Filter kategori.
- Filter tahun.
- Filter tanggal.
- Filter status.
- Filter penyusun.
- Filter jenis surat.
- Filter nomor.
- Filter perihal.
- Preview file.
- Download file sesuai permission.
- Detail metadata.
- Riwayat dokumen.

## 17.2 Search

Search dapat mencakup:

```text
Nomor surat
Perihal
Nama pegawai
Tujuan
Asal surat
Jenis surat
```

---

# 18. Manajemen File

Setiap dokumen dapat memiliki satu atau beberapa file. File baru selalu diupload ke storage lokal server (DEC-Q16). Untuk data lama hasil import, tautan Google Drive disimpan sebagai `storage_type = external_link` — hanya dibuat oleh proses import, operator tidak dapat menambah tautan dari UI.

Metadata file:

- Nama file asli.
- Nama file sistem.
- MIME type.
- Ukuran.
- Path/storage key.
- Hash file.
- Uploaded by.
- Uploaded at.
- Versi.
- Status file.

## 18.1 Validasi

Sistem harus:

- Memvalidasi extension.
- Memvalidasi MIME type.
- Membatasi ukuran file.
- Menolak file berbahaya.
- Menghindari filename langsung sebagai storage path.
- Menyimpan file menggunakan generated filename.

Format yang diperbolehkan perlu ditentukan saat deployment. Rekomendasi awal:

```text
PDF
DOC
DOCX
XLS
XLSX
JPG
JPEG
PNG
```

---

# 19. Status Dokumen

Status baseline:

```text
DRAFT
BELUM_LENGKAP
LENGKAP
FINAL
SALAH_NOMOR
BATAL
```

Tidak semua status harus tersedia untuk setiap modul.

Contoh:

```text
Draft
  ↓
Belum Lengkap
  ↓
Lengkap
  ↓
Final
```

Cabang:

```text
SALAH NOMOR
BATAL
```

Perubahan status harus masuk audit log.

---

# 20. Master Data

## 20.1 Pegawai

Field:

- Nama.
- NIP/NIK bila diperlukan.
- Jabatan.
- Pangkat.
- Golongan.
- Unit.
- Status aktif/nonaktif.

## 20.2 Jabatan

- Nama jabatan.
- Unit.
- Status.

## 20.3 Unit/Bagian

- Nama unit.
- Kode.
- Status.

## 20.4 Jenis Surat

- Nama.
- Kode.
- Kategori.
- Status.

## 20.5 Sifat Surat

Tiga sifat surat resmi instansi (DEC-Q03-data): **Biasa, Penting, Rahasia**. Tanpa `Sangat Rahasia`.

## 20.5b Jenis Cuti

6 jenis cuti resmi (DEC-Q18-data): Tahunan, Besar, Sakit, Alasan Penting, Melahirkan, Di Luar Tanggungan Negara.

## 20.6 Penandatangan

- Nama.
- Jabatan.
- NIP.
- Tanda tangan jika nanti diperlukan.
- Status aktif.

## 20.7 Template Surat

- Nama template.
- Jenis.
- File/template body.
- Version.
- Status aktif.

---

# 21. Template Surat dan Generator

Fitur generator surat dirancang agar metadata dapat digunakan untuk mengisi template.

Contoh placeholder:

```text
{{ nomor_surat }}
{{ tanggal_surat }}
{{ perihal }}
{{ tujuan }}
{{ nama_pegawai }}
{{ jabatan }}
```

Flow:

```text
Pilih jenis surat
        ↓
Pilih template
        ↓
Isi metadata
        ↓
Preview
        ↓
Generate dokumen
        ↓
Simpan
        ↓
Upload/arsipkan PDF
```

Template generator tidak boleh mengubah data metadata secara diam-diam.

---

# 22. Audit Log

Audit log harus mencatat aktivitas penting.

Minimal:

- Login.
- Logout.
- Create.
- Update.
- Delete.
- Upload.
- Download.
- Perubahan status.
- Perubahan nomor.
- Generate surat.
- Perubahan master data.
- Perubahan permission.

Field:

```text
id
user_id
action
module
record_type
record_id
old_values
new_values
ip_address
user_agent
created_at
```

Data audit sebaiknya append-only untuk pengguna biasa.

---

# 23. Data Model Konseptual

## 23.1 Core

```text
users
roles
permissions
employees
units
positions
letter_types
letter_templates
numbering_rules
documents
document_files
document_logs
```

## 23.2 Specialized

```text
incoming_letters
outgoing_letters
travel_orders
assignment_letters
decrees
leave_requests
dispositions
```

---

# 24. Relasi Konseptual

```text
users
  │
  ├───────────────┐
  │               │
  ▼               ▼
documents       document_logs
  │
  ├── document_files
  │
  ├── incoming_letters
  │       └── dispositions
  │
  ├── outgoing_letters
  │
  ├── travel_orders
  │
  ├── assignment_letters
  │
  ├── decrees
  │
  └── leave_requests

employees
  ├── documents
  ├── outgoing_letters
  ├── travel_orders
  ├── assignment_letters
  └── leave_requests

letter_types
  ├── documents
  └── numbering_rules
```

Relasi fisik final harus ditentukan pada ERD dan migration.

---

# 25. Struktur Tabel Konseptual

## documents

```text
id
document_type
numbering_mode
numbering_rule_id
letter_number
numbering_year
sequence_number
document_date
status
needs_review
legacy_source
created_by
updated_by
created_at
updated_at
deleted_at
```

Pendekatan polymorphic (`documentable_type`/`documentable_id`) **tidak digunakan** (DEC-Q04). Gunakan FK eksplisit per tabel specialized.

## document_files

```text
id
document_id
original_name
stored_name
path
mime_type
size
hash
version
uploaded_by
created_at
updated_at
```

## employees

```text
id
employee_number
name
position_id
rank
grade
unit_id
status
created_at
updated_at
```

## numbering_rules

```text
id
code
name
prefix
pattern
start_sequence
padding
reset_period
is_active
created_at
updated_at
```

---

# 26. Business Rules

## BR-001 — Nomor unik

Nomor yang diterbitkan dari sebuah seri (S-, ST-, BA-) unik per seri per tahun penomoran (DEC-Q09 revisi, DEC-N02). Uniqueness ditegakkan via `UNIQUE(numbering_rule_id, numbering_year, sequence_number)` di database. Dokumen tanpa seri (SK/SE bernomor bebas, Cuti, Surat Masuk) tidak memiliki uniqueness nomor internal.

## BR-002 — Auto number

Nomor otomatis hanya boleh dibuat oleh sistem.

## BR-003 — Manual number

Nomor manual harus melalui validasi duplicate.

## BR-004 — Surat Masuk

Nomor surat masuk berasal dari pihak eksternal.

## BR-005 — Pegawai

Data pegawai dipilih dari master agar data konsisten.

## BR-006 — File

File harus dikaitkan dengan dokumen.

## BR-007 — Audit

Aktivitas penting harus dicatat.

## BR-008 — Delete

Penghapusan dokumen sebaiknya menggunakan soft delete dan tidak menghapus audit log.

## BR-009 — Status

Dokumen yang sudah final sebaiknya tidak dapat diedit sembarangan.

Perubahan setelah final harus menggunakan permission khusus atau mekanisme revisi.

---

# 27. Non-Functional Requirements

## NFR-001 — Security

- Password di-hash.
- CSRF protection.
- Authorization berbasis permission.
- Validasi server-side.
- Escape output.
- Proteksi upload.
- Rate limiting untuk autentikasi.
- Session security.
- Audit trail.
- File storage tidak boleh langsung dieksekusi sebagai script.

## NFR-002 — Performance

Target awal:

- Halaman daftar normal < 2 detik pada jaringan lokal/hosting yang memadai.
- Pagination wajib untuk data besar.
- Query harus menggunakan index.
- File tidak dimuat pada listing kecuali diperlukan.

## NFR-003 — Availability

Sistem harus dapat digunakan selama jam operasional instansi sesuai availability server.

## NFR-004 — Backup

Backup minimal:

- Database.
- File arsip.

Backup harus memiliki jadwal dan retensi yang dapat dikonfigurasi.

## NFR-005 — Maintainability

Teknologi harus mendukung:

- Migration.
- Seeder.
- Testing.
- Logging.
- Version control.
- Modular code.

---

# 28. Teknologi yang Direkomendasikan

Baseline:

```text
Backend:
Laravel

Database:
MySQL/MariaDB

Frontend:
Blade
Bootstrap
Alpine.js

PDF:
Dompdf atau library PDF setara

Web Server:
Apache/Nginx

OS development:
Windows + Laragon

Version Control:
Git
```

Versi Laravel/PHP final harus mengikuti compatibility matrix pada saat implementasi.

---

# 29. UX/UI Requirements

## 29.1 Prinsip

Antarmuka harus:

- Sederhana.
- Formal.
- Cocok untuk lingkungan administrasi pemerintahan.
- Konsisten.
- Tidak terlalu banyak field dalam satu layar.
- Memiliki validasi yang jelas.

## 29.2 Form

Field wajib diberi indikator.

Contoh:

```text
Nomor Surat *
Tanggal Surat *
Perihal *
```

Error harus muncul dekat field.

## 29.3 Tabel

Setiap tabel harus mendukung:

- Pagination.
- Search.
- Sort.
- Filter.
- Action detail.
- Action edit sesuai permission.

---

# 30. Workflow Surat Keluar

```text
Operator
   │
   ▼
Tambah Surat Keluar
   │
   ▼
Pilih AUTO/MANUAL
   │
   ├── AUTO ──► Generate nomor
   │
   └── MANUAL ► Input nomor
                    │
                    ▼
              Validasi duplicate
                    │
                    ▼
                Isi metadata
                    │
                    ▼
                Simpan draft
                    │
                    ▼
              Upload dokumen
                    │
                    ▼
             Lengkap / Final
```

---

# 31. Workflow Surat Masuk

```text
Surat diterima
     ↓
Input metadata
     ↓
Nomor surat eksternal
     ↓
Upload surat
     ↓
Input disposisi jika diperlukan
     ↓
Simpan
     ↓
Arsip Digital
```

---

# 32. Workflow Generator Surat

```text
Pilih kategori
      ↓
Pilih jenis surat
      ↓
Pilih template
      ↓
Nomor AUTO/MANUAL
      ↓
Isi data
      ↓
Preview
      ↓
Generate
      ↓
Validasi
      ↓
Final
      ↓
Arsip
```

---

# 33. Import Data Excel

Sistem perlu memiliki rencana migrasi dari workbook lama.

Tahapan:

```text
Excel lama
   ↓
Mapping kolom
   ↓
Normalisasi data
   ↓
Validasi
   ↓
Import staging
   ↓
Review error
   ↓
Commit
   ↓
Data produksi
```

Import tidak boleh langsung memasukkan data tanpa validasi.

> **Catatan (v1.3):** Migrasi awal workbook 2026 dilakukan lewat perintah CLI sesuai IMPORT-MAPPING.md; UI impor adalah P1.

## 33.1 Data yang perlu diperiksa

- Nomor duplikat.
- Nomor kosong.
- Tanggal invalid.
- Nama pegawai tidak cocok.
- Link/file hilang.
- Status tidak dikenal.
- Format nomor tidak konsisten.

---

# 34. Acceptance Criteria MVP

## Surat Keluar

- [ ] Operator dapat membuat surat.
- [ ] AUTO menghasilkan nomor.
- [ ] MANUAL dapat memasukkan nomor.
- [ ] Nomor duplikat ditolak.
- [ ] File dapat diunggah.
- [ ] Data dapat dicari.
- [ ] Data dapat difilter.
- [ ] Status dapat berubah.
- [ ] Aktivitas dicatat.

## Surat Masuk

- [ ] Operator dapat mencatat surat.
- [ ] Nomor eksternal dapat disimpan.
- [ ] File dapat diunggah.
- [ ] Disposisi dapat dicatat.
- [ ] Surat dapat dicari.

## SPD

- [ ] Surat Tugas induk wajib dipilih.
- [ ] Pegawai terisi dari pivot Surat Tugas induk.
- [ ] Nomor AUTO/MANUAL (seri S, bersama Surat Keluar).
- [ ] Periode perjalanan tersimpan.
- [ ] Tujuan tersimpan.
- [ ] File dapat diarsipkan.

## Surat Tugas

- [ ] Nomor AUTO/MANUAL (seri ST).
- [ ] Banyak pegawai dapat ditambahkan (dari master + input manual).
- [ ] Periode start_date – end_date tersimpan.
- [ ] Metadata tersimpan.
- [ ] File dapat diarsipkan.

## SK/SE

- [ ] Jenis surat dapat dipilih.
- [ ] Nomor AUTO/MANUAL.
- [ ] Metadata tersimpan.
- [ ] File dapat diarsipkan.

## Cuti

- [ ] Pegawai dapat dipilih.
- [ ] Jenis cuti dapat dipilih.
- [ ] Periode cuti tersimpan.
- [ ] Lama cuti diinput manual oleh operator (DEC-Q07-calc).
- [ ] Nomor bersifat opsional (nullable).
- [ ] Arsip dapat disimpan.

## Arsip

- [ ] Search global berjalan.
- [ ] Filter berjalan.
- [ ] Detail dokumen dapat dibuka.
- [ ] File dapat diakses sesuai permission.

---

# 35. Roadmap Pengembangan

## Phase 0 — Requirement & Design

- Finalisasi PRD.
- Validasi field dengan pengguna.
- Finalisasi business rules.
- Finalisasi ERD.
- Finalisasi permission.
- Finalisasi numbering rules.
- Finalisasi status.

## Phase 1 — Foundation

- Laravel.
- Authentication.
- Role & permission.
- Layout.
- Database.
- Logging.
- Configuration.

## Phase 2 — Master Data

- Pegawai.
- Jabatan.
- Unit.
- Jenis surat.
- Sifat surat.
- Penandatangan.
- Numbering rules.

## Phase 3 — Persuratan

- Surat masuk.
- Surat keluar.
- Surat tugas.
- SPD.
- SK/SE.
- Cuti.

## Phase 4 — Arsip

- Upload.
- File management.
- Search.
- Filter.
- Preview.
- Download.

## Phase 5 — Generator

- Template.
- Placeholder.
- Preview.
- PDF generation.

## Phase 6 — Audit & Hardening

- Audit log.
- Authorization review.
- Security review.
- Backup.
- Performance.

## Phase 7 — Migration

- Import Excel.
- Validation.
- Reconciliation.
- Final migration.

## Phase 8 — Deployment

- Production configuration.
- Database migration.
- Storage configuration.
- Backup.
- Monitoring.
- User training.

---

# 36. Risiko

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Format nomor berubah | Tinggi | Numbering rule configurable |
| Nomor duplikat | Tinggi | Unique validation + transaction |
| Data Excel tidak konsisten | Tinggi | Staging + validation |
| File hilang | Tinggi | Backup |
| User salah input | Sedang | Validation + select master |
| Dokumen final diedit | Tinggi | Permission + audit |
| Storage penuh | Sedang | Quota/monitoring |
| Akses tidak sah | Tinggi | RBAC + authentication |
| Perubahan kebutuhan | Sedang | PRD + change control |

---

# 37. Hal yang Masih Harus Dikonfirmasi

PRD ini sengaja tidak mengarang kebijakan yang belum tersedia dari workbook.

Sebelum coding production, pihak Kemenhaj perlu mengonfirmasi:

1. Format resmi setiap nomor surat. ✅ Terjawab: seri S, ST, BA dengan format KK.17.03 (DEC-Q11).
2. Apakah sequence reset setiap tahun. ✅ Terjawab: ya, yearly (DEC-Q12-data).
3. Apakah sequence berbeda untuk setiap jenis surat. ✅ Terjawab: seri, bukan jenis surat; seri S dipakai bersama oleh Keluar, SPD, dan Surat Keterangan (DEC-Q09, DEC-Q13).
4. Apakah nomor manual tetap boleh digunakan untuk setiap kategori.
5. Daftar resmi jenis surat.
6. Daftar resmi sifat surat. ✅ Terjawab: Biasa, Penting, Rahasia (DEC-Q03-data).
7. Daftar jenis cuti. ✅ Terjawab: 6 jenis (DEC-Q18-data).
8. Aturan perhitungan lama cuti. ✅ Terjawab: input manual (DEC-Q07-calc).
9. Daftar pegawai.
10. Daftar jabatan dan unit.
11. Siapa yang boleh membuat surat. ✅ Terjawab: permission-based (DEC-Q10, DEC-A20-auth, DEC-P02; pemetaan role: PERMISSION-MATRIX.md §4).
12. Siapa yang boleh mengubah nomor. ✅ Terjawab: documents.correct (DEC-A20-auth, DEC-P02; pemetaan role: PERMISSION-MATRIX.md §4).
13. Siapa yang boleh membatalkan surat. ✅ Terjawab: documents.cancel (DEC-A20-auth, DEC-P02; pemetaan role: PERMISSION-MATRIX.md §4).
14. Siapa yang boleh mengubah dokumen final. ✅ Terjawab: documents.finalize + documents.update (DEC-A20-auth, DEC-P02; pemetaan role: PERMISSION-MATRIX.md §4).
15. Retensi arsip.
16. Ukuran maksimum file.
17. Format file yang diperbolehkan.
18. Lokasi penyimpanan file. ✅ Terjawab: storage lokal server; data lama external_link (DEC-Q16).
19. Kebijakan backup.
20. Apakah approval diperlukan. ✅ Terjawab: tidak ada approval di MVP (DEC-Q20).
21. Apakah tanda tangan digital diperlukan.
22. Apakah QR verification diperlukan.

---

# 38. Prioritas Fitur

## P0 — Wajib untuk MVP

- Login.
- Role.
- Dashboard.
- Surat Masuk.
- Surat Keluar.
- Surat Tugas.
- SPD.
- SK/SE.
- Cuti.
- Arsip Digital.
- Upload file.
- Search/filter.
- Master pegawai.
- Master jenis surat.
- Numbering AUTO/MANUAL.
- Duplicate validation.
- Audit log.

## P1 — Penting

- Template surat.
- Generate PDF.
- Preview.
- Export.
- Import Excel.
- Penandatangan.

## P2 — Pengembangan

- Approval workflow.
- QR verification.
- Digital signature.
- Notifikasi.
- OCR.
- Integrasi eksternal.

---

# 39. Definition of Done

Sebuah fitur dianggap selesai apabila:

- Requirement telah diimplementasikan.
- UI tersedia.
- Validasi client-side tersedia bila relevan.
- Validasi server-side tersedia.
- Authorization tersedia.
- Database migration tersedia.
- Audit log tersedia bila diperlukan.
- Error handling tersedia.
- Unit test untuk business logic penting tersedia.
- Feature test untuk alur utama tersedia.
- Tidak terdapat duplicate data akibat race condition.
- Dokumentasi penggunaan tersedia.
- Fitur telah diuji menggunakan data representatif.

---

# 40. Prinsip Implementasi

1. **Database adalah sumber data utama**, bukan spreadsheet.
2. **Spreadsheet digunakan sebagai sumber migrasi**, bukan database produksi.
3. **Nomor otomatis harus configurable.** Seri penomoran (
umbering_rules) adalah entitas tersendiri; satu seri bisa dipakai oleh beberapa jenis surat (DEC-N01).
4. **Nomor manual tetap divalidasi.**
5. **Surat masuk tidak memakai nomor otomatis internal.**
6. **Data pegawai tidak boleh berulang tanpa alasan.**
7. **Dokumen dan file dipisahkan secara konseptual.**
8. **Dokumen final tidak boleh diubah sembarangan.**
9. **Aktivitas penting harus dapat ditelusuri.**
10. **Kebijakan resmi instansi harus menjadi sumber kebenaran untuk aturan administratif.**
11. **Fitur yang belum dikonfirmasi tidak boleh dianggap sebagai kebijakan resmi.**
12. **Desain harus memungkinkan perubahan aturan tanpa perubahan kode besar.**

---

# 41. Kesimpulan

Produk yang dibangun bukan sekadar aplikasi generator surat.

Produk merupakan **Sistem Informasi Persuratan dan Arsip Digital Kemenhaj Kabupaten Tabanan** dengan fokus pada:

- pencatatan persuratan,
- pembuatan dokumen,
- otomatisasi nomor,
- pengelolaan arsip digital,
- master data,
- pencarian,
- status dokumen,
- audit trail,
- dan fondasi workflow administrasi.

Baseline kebutuhan berasal dari enam kategori arsip pada workbook:

```text
SURAT KELUAR
SURAT MASUK
SPD
SURAT TUGAS
SK/SE
CUTI
```

Requirement paling kritis yang harus dipertahankan adalah sistem nomor surat dengan **dua mode saja**:

```text
┌──────────────────────────────┐
│     MODE NOMOR SURAT         │
├──────────────────────────────┤
│  ● OTOMATIS   ○ MANUAL       │
└──────────────────────────────┘
```

AUTO menghasilkan nomor berdasarkan `numbering_rules`, sedangkan MANUAL memungkinkan operator memasukkan nomor sendiri. Kedua mode tetap menggunakan validasi duplicate.

Setelah PRD ini disetujui, artefak teknis berikutnya yang paling tepat adalah:

```text
PRD
 ↓
ERD Final
 ↓
Database Schema
 ↓
Laravel Migrations
 ↓
Architecture / SDD
 ↓
UI/UX Specification
 ↓
Implementation
 ↓
Testing
 ↓
Migration Excel
 ↓
Deployment
```

---

## Riwayat Perubahan

| Versi | Tanggal | Perubahan | Alasan |
|---|---|---|---|
| 1.0 | 19 November 2026 | Dibuat | Baseline dari workbook Excel |
| 1.1 | 6 Desember 2026 | Tambah catatan Register sebagai sumber utama; perbaiki §2 (hapus SI-01/KW.18.7, klarifikasi Kw.17 = kode Kanwil); §10–11 update contoh format ke KK.17.03 dan seri S/ST/BA; §12.2 Disposisi ringan; §13 SPD nomor resmi seri S bersama; §14 Surat Tugas multi-pegawai dan periode; §15 tambah Surat Keterangan; §16.1 lama cuti manual; §18 tambah external_link; §20.5 daftar 3 sifat surat; tambah §20.5b 6 jenis cuti; §23–25 hapus documentable_type/id, tambah sequence_number, numbering_rule_categories, numbering_sequences; §26 BR-001 uniqueness per seri+tahun; §34 perbarui Acceptance Criteria Surat Tugas/SPD/Cuti; §37 tandai pertanyaan yang sudah terjawab; §40 prinsip seri penomoran | Terapkan keputusan dari DECISION-REGISTER.md v3.0 dan ERD-v1.1-DELTA.md |
| 1.2 | 6 Desember 2026 | FR-002 diganti rujukan ke PERMISSION-MATRIX.md; §5 tambah kalimat pemetaan role; §37 item 11–14 tambah rujukan DEC-P02 dan PERMISSION-MATRIX.md | Integrasikan PERMISSION-MATRIX.md v1.0 |
| 1.3 | 7 Desember 2026 | §33 tambah catatan migrasi awal via CLI sesuai IMPORT-MAPPING.md (UI impor P1); tambah baris Dasar | Integrasi IMPORT-MAPPING.md v1.0 |






