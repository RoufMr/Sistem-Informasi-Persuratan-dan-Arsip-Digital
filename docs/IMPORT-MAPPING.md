# IMPORT MAPPING
# Migrasi Workbook Arsip Excel ke SIPADU — Kemenhaj Kabupaten Tabanan

**Versi:** 1.1
**Tanggal:** 7 Desember 2026
**Status:** Aktif — disetujui owner 7 Desember 2026 (asumsi I-01 s/d I-10 diterima; lihat §13)
**Dasar:** DECISION-REGISTER.md, ERD.md, NUMBERING-SPEC.md (§7, §11), PERMISSION-MATRIX.md, analisis langsung workbook `Arsip_Digital_Persuratan_Kemenhaj_Tabanan_.xlsx`
**Prinsip:** Spreadsheet hanya sumber data migrasi, bukan cetak biru skema (AGENTS.md §7).

---

## 1. Ruang lingkup

Workbook 2026 berisi enam sheet. Hasil pemeriksaan isinya:

| Sheet | Baris data nyata | Catatan |
|---|---:|---|
| SURAT KELUAR | 18 (baris 13–30) | Termasuk seri `S-` dan satu `BA-` |
| SURAT MASUK | 13 (baris 13–25) | Nomor dari pengirim luar |
| SURAT TUGAS | 67 (baris 13–79) | Tidak ada kolom pegawai |
| CUTI | 5 (baris 13–17) | Kolom Nomor kosong semua |
| SK  SE | 1 | Baris 13 adalah contoh (`cth`); baris 14 = Surat Keterangan `S-82` |
| SPD | 0 | Hanya baris contoh (`cth`, pejabat Kanwil); tidak ada data nyata |
| **Total dokumen yang diimpor** | **104** | |

Header ada di baris 12; data mulai baris 13. Baris bernomor urut yang belum terisi (NO sudah diketik hingga 100–101 baris) dilewati.

Impor ini adalah **migrasi satu kali untuk workbook 2026**, tetapi dirancang aman dijalankan ulang (idempoten, §10).

---

## 2. Prasyarat (harus ada sebelum impor)

1. **Migration dan seeder** sesuai ERD v1.2 selesai, termasuk: `letter_natures` (Biasa, Penting, Rahasia), `leave_types` (6 jenis), `letter_types` (termasuk Surat Dinas, Berita Acara, Surat Keterangan — daftar masih ASUMSI, lihat G2-01), `numbering_rules` + `numbering_rule_categories` seri `S`, `ST`, `BA` (NUMBERING-SPEC §4).
2. **Master pegawai** berisi 5 staf dari dropdown workbook: Muh. Kodri, S.Ag (Kepala Kantor); Naisah Astiawan, S.HI (Kasubag TU); Syifa Imani Balqis; Bagas Sakti Mubarok; M. Aufa Oktavin Ramadani.
3. **Akun sistem impor**: satu baris `users` dengan `is_active = 0`, tanpa role, tanpa kata sandi yang bisa dipakai login. Dipakai untuk `documents.created_by` dan `document_files.uploaded_by` (kolom NOT NULL).
4. Salinan workbook tidak diubah; impor hanya membaca.

---

## 3. Aturan umum

| # | Aturan |
|---|---|
| U1 | Baris dilewati bila kolom kunci kosong (Surat Keluar/Masuk/Tugas/SPD: kolom Nomor; Cuti: kolom Nama; SK/SE: kolom Nomor) atau bila kolom NO berisi `cth` (tidak peduli huruf besar-kecil). |
| U2 | Semua teks di-`trim` dan spasi ganda dilipat jadi satu. Teks aslinya tetap dicatat di laporan. |
| U3 | Kolom tanggal workbook bertipe tanggal (tidak ada tanggal bertipe teks di data 2026). Bila ada nilai teks, baris ditandai `needs_review`. |
| U4 | `documents.created_by` dan `document_files.uploaded_by` = akun sistem impor. |
| U5 | `documents.legacy_source` = `{tahun}:{SHEET}!R{baris}` (contoh `2026:SURAT TUGAS!R25`). Tahun disertakan agar workbook tahun berikutnya tidak bertabrakan. |
| U6 | `documents.numbering_mode` = `manual` bila `letter_number` terisi; `NULL` bila nomor tidak ada (Surat Masuk, Cuti, draft tanpa nomor). |
| U7 | `documents.needs_review = 1` hanya untuk anomali yang butuh keputusan manusia (§8). Estimasi biasa (misalnya periode Surat Tugas) dicatat di laporan, bukan memenuhi kolom review. |
| U8 | Setiap dokumen yang dibuat menulis satu entri audit (`action = create`, `notes` memuat `legacy_source`). |
| U9 | Impor tidak membuat atau mengubah master data. Data yang tidak cocok dengan master dilaporkan, tidak dibuatkan master baru. |
| U10 | Satu transaksi database per sheet. Jika satu sheet gagal, sheet itu rollback seluruhnya. |

---

## 4. Penentuan status dokumen

Urutan evaluasi (pertama yang cocok berlaku):

| Kondisi | `documents.status` |
|---|---|
| Kolom Nomor kosong atau placeholder (contoh `S-  /Kk.17.3/KW.17/2026`) pada kategori yang wajib nomor | `draft` |
| Warna sel Nomor kuning (`FFFFF2CC`) atau tidak ada tautan di kolom unggah | `belum_lengkap` |
| Warna sel Nomor hijau (`FF00FF00`) | `salah_nomor` |
| Warna sel Nomor merah (`FFFF0000`) | `batal` |
| Selain itu (ada tautan, tanpa warna status) | **`lengkap`** (keputusan owner: nama sama dengan legenda "Komplit/Lengkap") |

Catatan:
- Legenda workbook: kuning = belum unggah dokumen, **hijau = salah nomor surat**, merah = batal surat, tanpa warna = komplit/lengkap.
- Pada workbook 2026 **tidak ada satu pun baris data yang diwarnai status**, jadi semua baris dengan tautan menjadi `lengkap`. Aturan warna disiapkan untuk workbook tahun berikutnya.
- Bila warna dan fakta bertentangan (misalnya sel putih tetapi tanpa tautan), fakta yang menang dan baris ditandai `needs_review`.
- Tidak ada baris yang masuk `final`. Pengunci arsip lama bisa dilakukan belakangan oleh pemegang `documents.finalize`.

---

## 5. Pemetaan per sheet

### 5.1 SURAT KELUAR → `documents` (outgoing_letter) + `outgoing_letters` + `document_files`

| Kolom | Isi | Target | Aturan |
|---|---|---|---|
| A NO | nomor urut | — | Diabaikan |
| B NOMOR SURAT | `S-01/...`, `BA-01/...` | `documents.letter_number` (apa adanya), `numbering_rule_id`, `numbering_year`, `sequence_number` | Parsing §6. `numbering_year` = tahun TGL SURAT |
| C TGL SURAT | tanggal | `documents.document_date` | |
| D SIFAT | Biasa / Penting | `documents.letter_nature_id` | Cocok persis (tanpa beda huruf). Nilai lain → `NULL` + `needs_review` |
| E PERIHAL | teks | `documents.subject` | |
| F TUJUAN | teks | `outgoing_letters.recipient` | Kosong → `NULL` + `needs_review` |
| G PENYUSUN | nama | `outgoing_letters.composer_id` | Pencocokan §7; gagal → `composer_name_override` |
| H JENIS SURAT | "Surat dinas" | `documents.letter_type_id` | Surat dinas → jenis "Surat Dinas"; **prefix `BA-` menimpa menjadi "Berita Acara"** (catat di laporan; workbook menulis "Surat dinas" untuk BA-01) |
| I UNGGAH SURAT/LINK | hyperlink + nama file | `document_files` | Aturan §9 |
| — | | `documents.document_type` = `outgoing_letter`; seri dari prefix: `S-` → S, `BA-` → BA |

### 5.2 SURAT MASUK → `documents` (incoming_letter) + `incoming_letters` + `dispositions` + `document_files`

| Kolom | Isi | Target | Aturan |
|---|---|---|---|
| B NO SURAT | `S-295/Kw.17/2026`, `UND-37/SJ.3/2026`, `SE-16/SJ/2026` | `incoming_letters.external_letter_number` | Apa adanya, tanpa parsing seri, tanpa uniqueness (DEC-Q09, DEC-FD13). `documents.letter_number` = `NULL` |
| C TGL SURAT | tanggal | `documents.document_date` | |
| D TGL TERIMA | tanggal | `incoming_letters.received_date` | |
| E ASAL SURAT | teks | `incoming_letters.origin` | NOT NULL; kosong → baris diblokir (§8) |
| F PERIHAL | teks | `documents.subject` | |
| G JENIS SURAT | kosong di semua baris | `documents.letter_type_id` | `NULL` |
| H DISPOSISI | "Muh. Kodri, S. Ag" | `dispositions` (1 baris) | `employee_id` bila cocok §7, selain itu `recipient_name`. `instruction`, `disposition_date`, `notes` = `NULL`. Diperlakukan sebagai **penerima** (asumsi I-03; G2-07 belum dijawab) |
| I LINK SURAT | hyperlink | `document_files` | §9 |
| — | | `documents.letter_nature_id` = `NULL` (workbook tidak punya kolom sifat); `numbering_mode` = `NULL` |

### 5.3 SURAT TUGAS → `documents` (assignment_letter) + `assignment_letters` + `document_files`

| Kolom | Isi | Target | Aturan |
|---|---|---|---|
| B NOMOR SURAT | `ST-06/Kk.17.03/02/2026` | `documents.letter_number`, seri `ST` | Parsing §6 |
| C TANGGAL | tanggal | `documents.document_date` | |
| D TUJUAN KEGIATAN | teks | `assignment_letters.activity_purpose` | NOT NULL |
| E TUJUAN TEMPAT | teks | `assignment_letters.destination` | NOT NULL |
| F PENYUSUN | nama | `assignment_letters.composer_id` / `composer_name_override` | §7 |
| G UNGGAH SURAT/LINK | hyperlink | `document_files` | §9 |
| — | periode kegiatan | `start_date`, `end_date` | Bila teks tautan berisi rentang (`ST-114_3-7 Juli 2026.pdf`) → rentang itu (7 baris di data 2026). Selain itu = `document_date` (estimasi, dicatat di laporan; asumsi I-04) |
| — | pegawai | `assignment_letter_employees` | **Tidak ada di workbook → nol baris.** Tidak membuat pegawai fiktif. Pegawai diisi saat dokumen dikoreksi nanti |

### 5.4 CUTI → `documents` (leave_request) + `leave_requests` + `document_files`

| Kolom | Isi | Target | Aturan |
|---|---|---|---|
| B NOMOR | kosong semua | `documents.letter_number` | `NULL`, tanpa seri (DEC-Q14) |
| C TANGGAL | tanggal | `documents.document_date` | |
| D NAMA | nama | `leave_requests.employee_id` | Wajib cocok §7; gagal → **baris diblokir** (kolom NOT NULL) |
| E JABATAN | teks | `leave_requests.position_snapshot` | Apa adanya |
| F JENIS CUTI | "Cuti Tahunan" | `leave_requests.leave_type_id` | Normalisasi §7.3; gagal → baris diblokir |
| G LAMA CUTI | angka | `leave_requests.duration_days` | Bulatkan ke integer; tidak dihitung ulang (DEC-Q07-calc) |
| H TANGGAL AWAL | tanggal | `leave_requests.start_date` | |
| I TANGGAL AKHIR | tanggal | `leave_requests.end_date` | Wajib `>= start_date`, jika tidak → `needs_review` |
| J ARSIP | hyperlink | `document_files` | §9 |
| — | | `documents.subject` = `NULL`; `letter_nature_id` = `NULL`; `composer_*` = `NULL` | Tidak ada penyusun di sheet Cuti |

Selisih antara `duration_days` dan jumlah hari kalender hanya dicatat sebagai informasi di laporan, bukan error. Data menunjukkan lama cuti kemungkinan dihitung dalam hari kerja tanpa libur nasional.

### 5.5 SK  SE → `documents` (decree) + `decrees` + `document_files`

| Kolom | Isi | Target | Aturan |
|---|---|---|---|
| B JENIS SURAT | "Surat Keterangan" | `documents.letter_type_id` | Pencocokan nama jenis surat (SK, SE, Surat Keterangan); tidak cocok → `NULL` + `needs_review` |
| C NOMOR | `S-82/Kk. 17.03/2026` | `documents.letter_number` + seri bawaan jenis (Surat Keterangan → `S`) | Parsing §6; nomor tanpa pola seri (mis. `01 Tahun 2026`) → tanpa seri |
| D TANGGAL | tanggal | `documents.document_date` | |
| E PERIHAL | kosong pada Surat Keterangan | `documents.subject` | Kosong → `NULL` + `needs_review` |
| F PENYUSUN | nama | `decrees.composer_id` / `composer_name_override` | §7 |
| G LINK UNGGAH SURAT | hyperlink | `document_files` | §9 |

### 5.6 SPD → `travel_orders`

**Tidak ada baris yang diimpor.** Sheet hanya memuat baris contoh. SPD baru wajib berasal dari Surat Tugas melalui `assignment_letter_employee_id` (DEC-N04), sedangkan Surat Tugas lama tidak memiliki daftar pegawai, sehingga SPD historis tidak dapat dihubungkan otomatis.

Bila suatu hari ada baris SPD di workbook: baris itu dilaporkan sebagai "tidak dapat diimpor otomatis" dan diinput manual setelah Surat Tugas induknya dilengkapi. Untuk bantuan input, kolom `PANGKAT JABATAN/GOL` memuat tiga data dalam satu sel (contoh `Kakanwil Kemenhaj/\nPembina Tk.I (IV/b)`). Aturan pemisahan: golongan = isi kurung terakhir yang cocok `([IVX]+/[a-e])`; pangkat = teks sebelum kurung pada baris terakhir; jabatan = teks baris pertama tanpa garis miring penutup.

---

## 6. Parsing nomor surat

Berlaku untuk Surat Keluar, Surat Tugas, dan SK/SE. Melengkapi NUMBERING-SPEC §7 langkah 2 dan §11.

**Pola dasar:** `^\s*(BA|ST|S)\s*-\s*(\d+)(?=[\s/]|$)` (tidak peduli huruf besar-kecil). Alternatif `ST` dicoba sebelum `S`. Prefix menentukan seri; angka menentukan `sequence_number`; tahun penomoran = tahun `document_date` (tidak diambil dari string).

**Aturan tambahan:**

| Kasus | Perlakuan |
|---|---|
| Nomor tanpa angka urut (placeholder `S-  /...`) | `letter_number = NULL`, `status = draft`, `needs_review = 1`. Berkas tetap ditautkan |
| Angka urut langsung diikuti `Kk` tanpa garis miring (`S-55Kk. 17.3/2026`) | Diurai sebagai urutan 55, `needs_review = 1` (asumsi I-05) |
| Angka urut diikuti karakter lain (`S-0517.3/KW.17/2026`) | `letter_number` disimpan apa adanya, `sequence_number = NULL`, `needs_review = 1`; diselesaikan lewat berkas resolusi (§10) |
| Mengandung `Kw` tetapi tidak mengandung `Kk` (`ST-114/Kw. 17/2026`, kemungkinan terbitan Kanwil) | **Tanpa seri**: `numbering_rule_id = NULL`, `sequence_number = NULL`, `needs_review = 1` (asumsi I-06). Tidak ikut menentukan counter |
| Nomor sama dalam (seri, tahun, urutan) dengan baris lain di batch | Baris bertanggal paling awal memegang urutan; baris lain `sequence_number = NULL`, `needs_review = 1`, catatan menyebut baris yang bentrok (asumsi I-07) |
| Tahun di string berbeda dengan tahun dokumen, atau kode bulan tidak cocok | Hanya peringatan di laporan |
| Prefix lain (`SK`, `01 Tahun 2026`) | Tanpa seri, `letter_number` apa adanya |

Kode kantor yang bervariasi (`Kk.17.3/KW.17`, `Kk. 17.03`, `KK.17.03`) **tidak divalidasi dan tidak diseragamkan**; string asli dipertahankan sebagai riwayat.

---

## 7. Pencocokan master

### 7.1 Pegawai
Nama dinormalisasi: huruf kecil, buang gelar (teks setelah koma pertama), buang titik, lipat spasi. Contoh: `Muh. Kodri, S. Ag` → `muh kodri`; `Naisah Astiawan, S.HI` → `naisah astiawan`. Pencocokan **persis** pada nama ternormalisasi di `employees` (tidak ada pencocokan samar).

| Tujuan | Bila tidak cocok |
|---|---|
| `composer_id` | `composer_name_override` = teks asli (DEC-A08), dilaporkan |
| `dispositions.employee_id` | `recipient_name` = teks asli |
| `leave_requests.employee_id` | Baris diblokir |

### 7.2 Sifat surat
Cocok persis (Biasa, Penting, Rahasia). Lainnya → `NULL` + `needs_review`.

### 7.3 Jenis cuti
Normalisasi: huruf kecil, buang awalan "cuti ". Tabel alias awal: `tahunan` → Tahunan; `besar` → Besar; `sakit` → Sakit; `alasan penting` atau `karena alasan penting` → Alasan Penting; `melahirkan` atau `bersalin` → Melahirkan; `di luar tanggungan negara` atau `diluar tanggungan negara` → Di Luar Tanggungan. Tidak cocok → baris diblokir.

---

## 8. Hasil per baris: tiga kemungkinan

| Hasil | Arti |
|---|---|
| **IMPOR** | Masuk tanpa catatan |
| **IMPOR + REVIEW** | Masuk dengan `needs_review = 1` dan alasan di laporan |
| **DIBLOKIR** | Tidak masuk karena kolom NOT NULL tidak bisa dipenuhi (contoh: pegawai Cuti tidak cocok, `origin` Surat Masuk kosong, tanggal wajib kosong). Muncul di laporan; diperbaiki lewat berkas resolusi lalu dijalankan ulang |

Prinsipnya: lebih baik data masuk dengan tanda review daripada hilang.

---

## 9. Berkas dan tautan

Setiap dokumen dengan tautan mendapat satu baris `document_files`:

| Kolom | Nilai |
|---|---|
| storage_type | `external_link` |
| external_url | Target hyperlink sel (bukan teks tampil) |
| original_name | Teks tampil sel (contoh `ST-06_6 Februari 2026.pdf`) |
| stored_name, path, mime_type, size, hash | `NULL` |
| version / status | `1` / `active` |
| uploaded_by | Akun sistem impor |

Validasi: skema `https`, host `drive.google.com` atau `docs.google.com`. Selain itu tautan **tidak dimasukkan**, status dokumen jadi `belum_lengkap`, `needs_review = 1`.

Catatan data: 9 dari 18 tautan Surat Keluar berupa **Google Docs** (`docs.google.com/document`) yang masih bisa diubah pemiliknya, bukan PDF final. Diimpor apa adanya (asumsi I-09). Hak akses isi berkas ditentukan Google Drive, bukan SIPADU, dan tautan bisa mati.

---

## 10. Mekanisme eksekusi

Perintah artisan satu kali pakai (asumsi I-01):

```
php artisan import:legacy-workbook {path} --year=2026 --dry-run
php artisan import:legacy-workbook {path} --year=2026 --resolutions=resolusi.csv --apply
```

- `--dry-run`: tidak menulis ke database; menghasilkan laporan (CSV): sheet, baris, `legacy_source`, hasil (IMPOR / IMPOR + REVIEW / DIBLOKIR), alasan, nilai asli, nilai yang akan disimpan.
- **Berkas resolusi** (CSV): `legacy_source,field,value`. Contoh: `2026:SURAT KELUAR!R20,letter_number,S-05/Kk.17.3/2026`. Nilai ini menimpa isi workbook sebelum parsing.
- **Idempoten**: baris dengan `legacy_source` yang sudah ada dilewati. Menjalankan dua kali tidak menggandakan data.
- **Setelah `--apply`**: untuk setiap (seri, tahun), `numbering_sequences.last_number = MAX(sequence_number)` dokumen yang diimpor (NUMBERING-SPEC §11 butir 4). Dokumen tanpa seri dan baris yang `sequence_number`-nya NULL tidak ikut menentukan counter.
- Pengecekan rekonsiliasi otomatis di akhir: jumlah dokumen per sheet, jumlah per status, dan nilai counter dibandingkan dengan §11.

---

## 11. Hasil yang diharapkan (untuk rekonsiliasi)

Angka di bawah berasal dari pemeriksaan langsung workbook dan berlaku untuk `--dry-run` **tanpa** berkas resolusi. Angka dengan berkas `resolusi-2026.csv` ada di §11.1.

**Jumlah dokumen:** outgoing 18, incoming 13, assignment 67, leave 5, decree 1 = **104**. `document_files` 104. `dispositions` 13. `assignment_letter_employees` 0. `travel_orders` 0.

**Status:** `draft` 2; `lengkap` 102.

**Counter setelah impor (tahun 2026):** seri `S` = **87**, seri `ST` = **91**, seri `BA` = **1**. (ST-114 sengaja tidak dihitung; bila ikut, nomor berikutnya melompat ke ST-115.)

**Dokumen ber-`sequence_number`:** 81. **Dokumen ber-`letter_number`:** 84 (Surat Keluar 16, Surat Tugas 67, SK/SE 1; Surat Masuk memakai nomor eksternal, Cuti tidak bernomor).

**Anomali yang sudah diketahui** (importer harus menemukan semuanya):

| Lokasi | Nomor / data | Perlakuan |
|---|---|---|
| SURAT KELUAR R14, R15 | `S-  /Kk.17.3/KW.17/2026` | draft tanpa nomor, review |
| SURAT KELUAR R20 | `S-0517.3/KW.17/2026` | nomor apa adanya, urutan kosong, review (dugaan: S-05) |
| SURAT KELUAR R23, R24 | `S-55Kk. 17.3/2026`, `S-56Kk. 17.3/2026` | urutan 55 dan 56, review |
| SURAT KELUAR R13, R15 | Tujuan kosong | recipient `NULL`, review |
| SURAT TUGAS R16, R17 | `ST-11/Kk. 17.03/06/2026` (5 Mar) dan `ST-11/KK. 17.03/2026` (11 Mei) | R16 memegang urutan 11; R17 urutan kosong, review |
| SURAT TUGAS R18 | `ST-114/Kw. 17/2026` | tanpa seri, review |
| SK  SE R14 | Perihal kosong | subject `NULL`, review |

**`needs_review = 1`: 9 dokumen** (Keluar 6: R13, R14, R15, R20, R23, R24; Tugas 2: R17, R18; SK/SE 1: R14). Surat Tugas dengan periode dari nama file: 7; sisanya 60 diestimasi dari tanggal surat.


### 11.1 Setelah `resolusi-2026.csv`

Owner memeriksa dokumen aslinya di Drive (7 Desember 2026) dan menetapkan:

| Baris | Tertulis di workbook | Nomor sebenarnya |
|---|---|---|
| SURAT KELUAR R20 | `S-0517.3/KW.17/2026` | `S-05/KK 17.3/KW.17/2026` |
| SURAT KELUAR R23 | `S-55Kk. 17.3/2026` | `S-55/Kk. 17.3/2026` |
| SURAT KELUAR R24 | `S-56Kk. 17.3/2026` | `S-56/Kk. 17.3/2026` |

Ketiganya dimasukkan ke `resolusi-2026.csv` dan setelah itu terurai bersih (tanpa `needs_review`). S-05 mengisi satu-satunya lubang pada deret S-01 s/d S-06.

**ST-11 ganda:** owner menetapkan nomor ST-11 dipegang dokumen **5 Maret 2026** (R16), sesuai aturan I-07. Dokumen 11 Mei 2026 (R17) tetap diimpor apa adanya dengan urutan kosong dan `needs_review = 1`, sehingga tidak ada data yang hilang. Nomor sebenarnya R17 belum diketahui.

**Hasil yang diharapkan dengan resolusi:**
- `needs_review = 1`: **6** dokumen (SURAT KELUAR R13, R14, R15; SURAT TUGAS R17, R18; SK  SE R14).
- Dokumen ber-`sequence_number`: **82** (S 16, ST 65, BA 1).
- Jumlah dokumen (104), status (`draft` 2, `lengkap` 102), jumlah `letter_number` (84), dan counter (S = 87, ST = 91, BA = 1) tidak berubah.

---

## 12. Test impor yang wajib (AGENTS.md §13, prioritas 10)

1. Dry-run tidak menulis apa pun ke database.
2. Apply dua kali tidak menggandakan dokumen (idempoten).
3. Jumlah dokumen, status, `needs_review`, dan counter sesuai §11.
4. Setiap anomali di tabel §11 terdeteksi dengan perlakuan yang tertulis.
5. Berkas resolusi menimpa nilai (mis. R20 menjadi `S-05/...` dan memperoleh `sequence_number = 5`).
6. Pelanggaran UNIQUE seri/tahun/urutan tidak terjadi; konflik (ST-11) ditangani lewat aturan, bukan exception.
7. Baris Cuti dengan pegawai tak cocok diblokir; baris lain tetap masuk.
8. Baris contoh (`cth`) dan baris kosong dilewati.
9. Tautan di luar host yang diizinkan tidak masuk dan baris menjadi `belum_lengkap`.
10. Rollback satu sheet tidak memengaruhi sheet lain.
11. Akun sistem impor tidak bisa login dan tidak punya permission.
12. Dokumen hasil impor dapat dibuka, dicari, dan diedit sesuai Policy biasa.

---

## 13. Asumsi dan status konfirmasi

**Disetujui owner 7 Desember 2026 (percakapan; belum diverifikasi ke Kemenhaj):** I-01 s/d I-10 diterima, termasuk impor lewat CLI. Isi dokumen asli di Drive untuk R20, R23, R24 (Surat Keluar) dan ST-11 (Surat Tugas) **sudah diperiksa owner**; hasilnya ada di §11.1 dan `resolusi-2026.csv`. I-03 dan I-06 tetap bergantung pada pertanyaan Kemenhaj G2-07 dan G2-03.

| ID | Asumsi | Bila salah |
|---|---|---|
| I-01 | Impor berupa perintah CLI satu kali (dry-run lalu apply), tanpa tabel staging dan tanpa layar UI. ERD saat ini memang tidak punya tabel staging | Tambah `import_batches` dan `import_rows` serta UI |
| I-02 | Baris lama berstatus `lengkap`, bukan `final` (**dikonfirmasi owner**) | Ubah aturan §4 |
| I-03 | Nama di kolom Disposisi = penerima disposisi (G2-07 belum dijawab) | Ganti semantik atau pindahkan ke catatan |
| I-04 | Periode Surat Tugas = rentang di nama file bila ada, selain itu tanggal surat; estimasi tidak membuat `needs_review` | Tandai semua sebagai review |
| I-05 | `S-55Kk. 17.3/2026` diurai sebagai urutan 55 dengan review | Perlakukan seperti R20 (urutan kosong) |
| I-06 | Nomor ber-`Kw` tanpa `Kk` adalah terbitan instansi lain dan dicatat tanpa seri (G2-03 belum dijawab) | Tolak atau masukkan ke seri |
| I-07 | Duplikat seri: tanggal paling awal memegang urutan | Operator menentukan lewat resolusi |
| I-08 | `UNIQUE(documents.legacy_source)` ditambahkan dan kuncinya `{tahun}:{SHEET}!R{baris}` | Idempotensi hanya di aplikasi |
| I-09 | Tautan Google Docs diimpor apa adanya | Minta PDF final lebih dulu |
| I-10 | Akun sistem impor `is_active = 0` tanpa role | Gunakan akun admin |

---

## 14. Dampak ke dokumen lain

1. **NUMBERING-SPEC.md §11:** ganti dengan rujukan ke dokumen ini untuk aturan impor; perbarui butir 3 (parsing toleran untuk `S-55Kk.`, aturan `Kw` tanpa `Kk`, counter tidak menghitung nomor tanpa seri) dan butir 4.
2. **ERD.md:** tambah `UNIQUE(legacy_source)` pada `documents` (I-08).
3. **ARCHITECTURE.md §3.1** dan **PERMISSION-MATRIX.md** (`ImportController`, `ImportPolicy`, `import.manage`): bila I-01 disetujui, ubah menjadi P1 (UI impor). Impor MVP dijalankan lewat CLI oleh pengembang.
4. **DECISION-REGISTER.md:** tambah DEC-I01 (impor CLI idempoten), DEC-I02 (status lama `lengkap`, OWNER), DEC-I03 (aturan nomor luar kantor dan duplikat).
5. **AGENTS.md:** Peta Dokumen ditambah `docs/IMPORT-MAPPING.md`; anti-pattern: jangan membuat master data otomatis dari workbook, jangan memakai warna sel sebagai satu-satunya sumber status.

---

## Riwayat Perubahan

| Versi | Tanggal | Perubahan | Alasan |
|---|---|---|---|
| 0.1 | 7 Desember 2026 | Dibuat (draft) | Prasyarat migration dan fase implementasi; berdasarkan pemeriksaan workbook 2026 |
| 1.0 | 7 Desember 2026 | Disetujui owner; I-01 s/d I-10 diterima | Review owner |
| 1.1 | 7 Desember 2026 | Tambah §11.1 (hasil cek dokumen asli: R20, R23, R24, ST-11) dan berkas `resolusi-2026.csv`; perbarui §13 | Verifikasi owner di Drive |
