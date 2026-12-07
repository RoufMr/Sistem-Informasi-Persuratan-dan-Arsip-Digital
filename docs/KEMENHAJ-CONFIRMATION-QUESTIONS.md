# PERTANYAAN KONFIRMASI UNTUK KEMENHAJ KABUPATEN TABANAN

**Versi:** 1.3
**Tanggal:** 7 Desember 2026
**Status:** Gelombang 1 (terjawab) dan Gelombang 2 (terbuka)
**Dasar:** Workbook arsip, DECISION-REGISTER.md, IMPORT-MAPPING.md
**Tujuan:** Memastikan sistem yang dibangun sesuai dengan kebutuhan dan kebijakan resmi Kemenhaj Tabanan
**Penting:** Jawaban atas pertanyaan ini akan menentukan desain sistem secara langsung

---

## Catatan Pembaca

Pertanyaan ini dikelompokkan berdasarkan prioritas. Pertanyaan KRITIS harus dijawab terlebih dahulu sebelum pengembangan dimulai. Pertanyaan PENTING harus dijawab sebelum sistem siap digunakan. Pertanyaan TAMBAHAN dapat dijawab selama pengembangan berlangsung.

Pertanyaan **Gelombang 2** ditambahkan pada 6 Desember 2026 — belum pernah ditanyakan ke Kemenhaj.

---

## Status Pertanyaan Gelombang 1

| ID | Pertanyaan | Status | Sumber jawaban |
|----|-----------|--------|----------------|
| K-01 | Cardinality Surat Tugas | **Dijawab** | DEC-Q05: many-to-many, pivot assignment_letter_employees (sumber: KEMENHAJ) |
| K-02 | SPD nomor resmi | **Dijawab** | DEC-Q13 revisi: nomor resmi seri S- bersama Surat Keluar (sumber: OWNER, belum verifikasi Kemenhaj) |
| K-03 | Cuti nomor resmi | **Dijawab parsial** | DEC-Q14: nomor nullable, format belum ditetapkan; auto-numbering masih PENDING (DEC-Q14-auto) |
| K-04 | Scope uniqueness | **Dijawab** | DEC-Q09 revisi: uniqueness per seri+tahun via UNIQUE index di DB (sumber: OWNER + KEMENHAJ) |
| P-01 | Format nomor per jenis | **Dijawab** | DEC-Q11: seri S, ST, BA dengan format KK.17.03 (sumber: OWNER, belum verifikasi Kemenhaj) |
| P-02 | Reset sequence tiap tahun | **Dijawab** | DEC-Q12-data: yearly (sumber: KEMENHAJ) |
| P-03 | NIP/NIK wajib | **Dijawab** | DEC-Q02: nullable (sumber: KEMENHAJ) |
| P-04 | Sifat surat | **Dijawab** | DEC-Q03-data: Biasa, Penting, Rahasia (sumber: KEMENHAJ) |
| P-05 | Perhitungan lama cuti | **Dijawab** | DEC-Q07-calc: input manual (sumber: KEMENHAJ) |
| P-06 | Hak edit operator lain | **Dijawab** | DEC-Q10: permission-based (sumber: KEMENHAJ) |
| T-01 | Disposisi Surat Masuk | **Dijawab** | DEC-Q08 revisi: ringan, banyak penerima, instruksi opsional, tanpa status (sumber: OWNER, belum verifikasi Kemenhaj) |
| T-02 | Jenis Cuti | **Dijawab** | DEC-Q18-data: 6 jenis (sumber: KEMENHAJ) |
| T-03 | Ukuran maksimum file | **Belum** | 10 MB hanya default teknis (DEC-Q15-val) |
| T-04 | Retensi arsip | **Belum** | — |
| T-05 | Pembatalan dan koreksi surat | **Dijawab** | DEC-A20-auth: permission-based (sumber: KEMENHAJ) |
| T-06 | Lokasi server penyimpanan | **Dijawab** | DEC-Q16: storage lokal server; data lama via external_link (sumber: OWNER) |

---

## KELOMPOK 1: KRITIS
Jawaban wajib ada sebelum desain sistem dapat dimulai.

---

### K-01: Surat Tugas - Satu atau Beberapa Pegawai?

**Pertanyaan:**
Apakah satu Surat Tugas bisa diberikan kepada beberapa pegawai sekaligus dalam satu surat yang sama?

**Contoh situasi:**
- Pak Ahmad, Ibu Sari, dan Pak Budi berangkat ke Jakarta bersama dalam satu kegiatan. Apakah mereka dibuatkan satu Surat Tugas bersama, atau masing-masing mendapat Surat Tugas terpisah?

**Pilihan jawaban yang membantu:**
- [ ] Satu Surat Tugas hanya untuk SATU pegawai
- [ ] Satu Surat Tugas bisa untuk BEBERAPA pegawai sekaligus
- [ ] Keduanya ada - tergantung jenis kegiatan

**Dampak terhadap sistem:**
Jika satu pegawai: form input cukup sederhana dengan satu pilihan pegawai.
Jika bisa beberapa: form perlu fitur tambah/hapus nama pegawai dalam satu surat.

**Status: ✅ DIJAWAB** — Konfirmasi Kemenhaj: satu Surat Tugas bisa untuk banyak pegawai (DEC-Q05). Implementasi: pivot `assignment_letter_employees`.

---

### K-02: SPD - Apakah Memiliki Nomor Surat Resmi?

**Pertanyaan:**
Apakah Surat Perjalanan Dinas (SPD) di Kemenhaj Tabanan memiliki nomor surat resmi (seperti Surat Keluar), atau hanya memiliki nomor urut pencatatan biasa?

**Konteks:**
Di spreadsheet lama, SPD hanya memiliki kolom No (1, 2, 3, ...) yang merupakan nomor urut baris. Tidak ada kolom Nomor Surat terpisah.

**Pilihan jawaban:**
- [ ] SPD memiliki nomor surat resmi (contoh format: SPD-01/KK.17.03/2026)
- [ ] SPD hanya memiliki nomor urut pencatatan (1, 2, 3, ...)
- [ ] SPD tidak memerlukan nomor

Jika memiliki nomor resmi, contoh formatnya seperti apa?

**Dampak:**
Jika punya nomor resmi: sistem akan menghasilkan nomor otomatis untuk SPD seperti Surat Keluar.
Jika hanya nomor urut: sistem cukup mencatat urutan tanpa format nomor surat.

**Status: ✅ DIJAWAB (parsial)** — SPD memiliki nomor resmi menggunakan seri `S-` bersama Surat Keluar dan Surat Keterangan (DEC-Q13 revisi, sumber: OWNER). Konfirmasi ke Kemenhaj masih dibutuhkan untuk memverifikasi bahwa format yang dipakai adalah seri S bukan prefix khusus SPD.

---

### K-03: Cuti - Apakah Memiliki Nomor Dokumen Resmi?

**Pertanyaan:**
Apakah dokumen cuti di Kemenhaj Tabanan memiliki nomor dokumen resmi? Jika ya, seperti apa formatnya?

**Konteks:**
Di spreadsheet lama, kolom Nomor di sheet Cuti **kosong** (tidak terisi). Contoh format "01 Tahun 2026" berasal dari sheet SK/SE, bukan sheet Cuti. Kami perlu memastikan apakah Cuti memerlukan nomor atau tidak.

**Pilihan jawaban:**
- [ ] Cuti memiliki nomor dokumen resmi, formatnya: ___________
- [ ] Cuti hanya memiliki nomor urut biasa
- [ ] Nomor di spreadsheet lama hanyalah penomoran manual, bukan format resmi

**Dampak:**
Menentukan apakah modul Cuti perlu sistem penomoran otomatis atau cukup pencatatan nomor manual.

**Status: ✅ DIJAWAB (parsial)** — Nomor Cuti bersifat opsional/nullable (DEC-Q14). Auto-numbering Cuti masih PENDING konfirmasi (DEC-Q14-auto). Jangan asumsikan Cuti pakai AUTO mode.

---

### K-04: Nomor Surat - Bolehkah Dua Jenis Surat Berbeda Memiliki Nomor yang Sama?

**Pertanyaan:**
Jika Surat Keluar dan Surat Tugas masing-masing bernomor 01/KK.17.03/2026, apakah itu dianggap konflik atau diperbolehkan karena jenis suratnya berbeda?

**Contoh:**
- Surat Keluar No. S-01/KK.17.03/2026
- Surat Tugas No. ST-01/KK.17.03/2026

Angka 01 muncul di keduanya di tahun yang sama - apakah ini masalah?

**Catatan:** Format lama di data Excel menggunakan kode `Kw.17` (kode Kanwil Bali); kode kantor Tabanan adalah `KK.17.03`.

**Pilihan jawaban:**
- [ ] Nomor dihitung terpisah per jenis surat (Surat Keluar mulai dari 01, Surat Tugas juga mulai dari 01, tidak konflik)
- [ ] Nomor harus unik secara keseluruhan (tidak boleh ada dua surat apapun jenisnya dengan nomor string yang sama dalam satu tahun)

**Dampak:**
Menentukan bagaimana sistem memvalidasi duplikasi nomor surat.

**Status: ✅ DIJAWAB** — Uniqueness per seri, bukan per jenis surat. S-01 dan ST-01 tidak konflik karena seri berbeda (DEC-Q09 revisi). Seri S dipakai bersama oleh Surat Keluar, SPD, dan Surat Keterangan — nomor tersebut unik dalam seri.

---

## KELOMPOK 2: PENTING
Jawaban diperlukan sebelum sistem siap digunakan untuk produksi.

---

### P-01: Format Resmi Nomor Surat per Jenis

**Pertanyaan:**
Mohon diinformasikan format nomor surat resmi yang berlaku di Kemenhaj Tabanan untuk setiap jenis surat berikut:

| Jenis Surat | Contoh Format Resmi | Keterangan Bagian Format |
|-------------|--------------------|-----------------------------|
| Surat Keluar | ________________ | |
| Surat Tugas | ________________ | |
| SPD | ________________ | (jika ada nomor) |
| Surat Keputusan (SK) | ________________ | |
| Surat Edaran (SE) | ________________ | |
| Cuti | ________________ | (jika ada nomor) |

**Contoh dari sistem lama yang perlu dikonfirmasi:**
Dari data lama terlihat format seperti `S-01/Kw.17/2026` dan `ST-01/Kw.17/2026`. Kode `Kw.17` adalah kode Kanwil Bali — apakah format yang digunakan kantor Tabanan menggunakan kode kantor `KK.17.03`?

**Dampak:**
Format ini akan dikonfigurasi di sistem sehingga nomor surat otomatis mengikuti format yang benar.

**Status: ✅ DIJAWAB (parsial, perlu konfirmasi Kemenhaj)**

Format yang terkonfirmasi (dari data workbook dan keputusan owner):

| Jenis Surat | Contoh Format | Seri |
|-------------|---------------|------|
| Surat Keluar | S-02/KK.17.03/2026 | S |
| Surat Tugas | ST-69/KK.17.03/2026 | ST |
| SPD | S-02/KK.17.03/2026 | S (bersama Keluar) |
| Surat Keterangan | S-82/KK.17.03/2026 | S (bersama Keluar) |
| Berita Acara | BA-01/KK.17.03/2026 | BA |
| SK/SE | (tidak baku) | — |
| Cuti | (belum ditetapkan) | — |

---

### P-02: Penomoran Surat - Reset Setiap Tahun?

**Pertanyaan:**
Apakah nomor urut surat dimulai dari 01 kembali setiap awal tahun baru, atau berlanjut terus dari tahun ke tahun?

**Contoh:**
Jika di akhir 2026 nomor terakhir adalah S-50/KK.17.03/2026:
- [ ] Tahun 2027 dimulai dari S-01/KK.17.03/2027 (reset tiap tahun)
- [ ] Tahun 2027 dimulai dari S-51/KK.17.03/2027 (tidak reset, berlanjut)

**Dampak:**
Menentukan bagaimana sistem mengelola urutan nomor dari tahun ke tahun.

**Status: ✅ DIJAWAB** — Reset tahunan (yearly) dikonfirmasi Kemenhaj (DEC-Q12-data).

---

### P-03: Data Pegawai - Apakah NIP Wajib?

**Pertanyaan:**
Apakah semua pegawai yang ada di sistem wajib memiliki NIP (Nomor Induk Pegawai)? Atau ada pegawai seperti honorer atau staf kontrak yang tidak memiliki NIP?

**Pilihan jawaban:**
- [ ] Semua pegawai di sistem WAJIB memiliki NIP
- [ ] Ada pegawai yang tidak memiliki NIP (tenaga honorer, PPNPN, dll) - NIP boleh kosong

**Dampak:**
Jika NIP wajib: sistem akan menolak data pegawai tanpa NIP.
Jika NIP opsional: sistem mengizinkan pegawai tanpa NIP, tapi memastikan tidak ada NIP yang sama untuk dua pegawai berbeda.

**Status: ✅ DIJAWAB** — NIP/NIK nullable (DEC-Q02, dikonfirmasi Kemenhaj).

---

### P-04: Sifat Surat yang Digunakan

**Pertanyaan:**
Apa saja sifat surat yang digunakan di Kemenhaj Tabanan?

Sistem kami akan menggunakan daftar default berikut, apakah ini sudah sesuai atau perlu diubah/ditambah?

| Sifat Surat | Digunakan di Kemenhaj? |
|-------------|----------------------|
| Biasa | [ ] Ya [ ] Tidak |
| Penting | [ ] Ya [ ] Tidak |
| Rahasia | [ ] Ya [ ] Tidak |
| Sangat Rahasia | [ ] Ya [ ] Tidak |
| Lainnya: _____________ | [ ] Ya [ ] Tidak |

**Dampak:**
Daftar ini akan muncul sebagai pilihan dropdown di form pembuatan surat.

**Status: ✅ DIJAWAB** — Biasa, Penting, Rahasia (DEC-Q03-data, dikonfirmasi Kemenhaj). Tanpa Sangat Rahasia.

---

### P-05: Perhitungan Lama Cuti

**Pertanyaan:**
Bagaimana lama cuti dihitung di Kemenhaj Tabanan?

**Pilihan:**
- [ ] Dihitung berdasarkan hari kalender (semua hari dihitung termasuk Sabtu, Minggu, dan hari libur)
- [ ] Dihitung berdasarkan hari kerja saja (Sabtu, Minggu, dan hari libur nasional tidak dihitung)
- [ ] Berbeda-beda tergantung jenis cuti (jelaskan: ___________)
- [ ] Lama cuti ditentukan oleh pejabat berwenang, bukan dihitung otomatis

**Dampak:**
Jika dihitung otomatis: sistem akan menghitung dan mengisi kolom lama cuti secara otomatis.
Jika manual: operator yang mengisi lama cuti, sistem hanya membantu sebagai referensi.

**Status: ✅ DIJAWAB** — Lama cuti diinput manual oleh operator; sistem tidak menghitung otomatis (DEC-Q07-calc, dikonfirmasi Kemenhaj). Selisih tanggal boleh ditampilkan sebagai referensi.

---

### P-06: Hak Edit - Operator Bisa Edit Surat Operator Lain?

**Pertanyaan:**
Jika Operator A membuat sebuah surat, apakah Operator B boleh mengedit surat tersebut?

**Contoh situasi:**
Ibu Ani (Operator) sedang cuti. Pak Budi (Operator) perlu memperbaiki surat yang dibuat Ibu Ani. Apakah Pak Budi diizinkan?

**Pilihan jawaban:**
- [ ] Semua operator bisa mengedit surat operator lain (tidak ada pembatasan per individu)
- [ ] Operator hanya bisa mengedit surat yang dia buat sendiri. Surat orang lain hanya bisa diedit Administrator
- [ ] Ada aturan lain: ___________

**Dampak:**
Menentukan batasan akses saat operator membuka dan mencoba mengedit surat yang dibuat rekan kerjanya.

**Status: ✅ DIJAWAB** — Semua operator dengan permission `documents.update` bisa edit (DEC-Q10, dikonfirmasi Kemenhaj). Permission-based, bukan ownership-based.

---

## KELOMPOK 3: TAMBAHAN
Jawaban dapat diberikan selama pengembangan berlangsung.

---

### T-01: Disposisi Surat Masuk

**Pertanyaan:**
Ketika surat masuk perlu didisposisikan, bagaimana prosesnya di Kemenhaj Tabanan?

1. Kepada siapa biasanya disposisi ditujukan? (jabatan tertentu atau nama spesifik?)
2. Apakah satu surat bisa didisposisikan kepada lebih dari satu orang/bagian?
3. Status apa yang perlu dicatat? Contoh: Baru diterima / Sedang diproses / Sudah selesai

**Dampak:**
Menentukan desain form disposisi dan daftar status yang tersedia.

**Status: ✅ DIJAWAB (parsial, perlu verifikasi Kemenhaj)** — Disposisi ringan: banyak penerima, instruksi dan tanggal opsional, tanpa status (DEC-Q08 revisi, sumber: OWNER). Kolom Disposisi di workbook hanya berisi satu nama; mayoritas surat tanpa disposisi.

**Pertanyaan yang masih terbuka:** Arti kolom Disposisi di Surat Masuk (penerima atau pemberi?). Lihat Gelombang 2 butir G2-07.

---

### T-02: Jenis Cuti yang Digunakan

**Pertanyaan:**
Jenis cuti apa saja yang perlu ada di sistem? Sistem kami berencana menggunakan daftar berikut berdasarkan peraturan PNS, apakah ada yang perlu ditambah atau dikurangi?

| Jenis Cuti | Digunakan? |
|------------|-----------|
| Cuti Tahunan | [ ] Ya [ ] Tidak |
| Cuti Besar | [ ] Ya [ ] Tidak |
| Cuti Sakit | [ ] Ya [ ] Tidak |
| Cuti Karena Alasan Penting | [ ] Ya [ ] Tidak |
| Cuti Bersalin | [ ] Ya [ ] Tidak |
| Cuti di Luar Tanggungan Negara | [ ] Ya [ ] Tidak |
| Tambahan: _________________ | [ ] Ya [ ] Tidak |

**Status: ✅ DIJAWAB** — 6 jenis: Tahunan, Besar, Sakit, Alasan Penting, Melahirkan, Di Luar Tanggungan Negara (DEC-Q18-data, dikonfirmasi Kemenhaj).

---

### T-03: Ukuran Maksimum File

**Pertanyaan:**
Berapa ukuran maksimum file yang perlu bisa diunggah ke sistem? Sistem kami berencana membatasi 10 MB per file sebagai default.

Apakah ada dokumen yang biasanya berukuran lebih dari 10 MB? (misalnya: dokumen dengan banyak lampiran foto, presentasi, laporan tebal)

- [ ] 10 MB sudah cukup
- [ ] Perlu lebih besar, ukuran yang dibutuhkan: _______ MB

**Dampak:**
Menentukan nilai default batas ukuran file yang dikonfigurasi di sistem.

**Status: ⏳ BELUM DIKONFIRMASI** — 10 MB hanya default teknis MVP (DEC-Q15-val). Kemenhaj tidak memberikan angka. Admin dapat mengubah via halaman Pengaturan.

---

### T-04: Retensi Arsip - Berapa Lama Disimpan?

**Pertanyaan:**
Apakah Kemenhaj Tabanan memiliki ketentuan berapa lama dokumen persuratan harus disimpan sebelum bisa dimusnahkan?

1. Apakah ada Jadwal Retensi Arsip (JRA) yang berlaku?
2. Berapa tahun minimum dokumen harus disimpan?
3. Siapa yang berwenang memutuskan pemusnahan arsip?

**Dampak:**
Sistem akan menyimpan semua dokumen tanpa batas waktu sampai ada kebijakan retensi yang ditetapkan. Jawaban ini akan menentukan kapan data lama boleh dihapus permanen.

**Status: ⏳ BELUM DIKONFIRMASI** — Sistem menyimpan semua dokumen tanpa batas waktu sampai ada kebijakan retensi (DEC-Q19).

---

### T-05: Pembatalan dan Koreksi Surat

**Pertanyaan:**
Ketika sebuah surat sudah final namun perlu dibatalkan atau nomornya perlu dikoreksi, siapa yang berwenang melakukan hal tersebut?

| Tindakan | Siapa yang Berwenang? |
|----------|----------------------|
| Membatalkan surat yang sudah final | ___________________________ |
| Mengoreksi nomor surat yang salah | ___________________________ |
| Mengedit surat yang sudah final | ___________________________ |

**Dampak:**
Menentukan hak akses (permission) di dalam sistem untuk tindakan-tindakan tersebut.

**Status: ✅ DIJAWAB** — Permission-based: `documents.cancel` untuk batal, `documents.correct` untuk koreksi nomor, `documents.finalize` + `documents.update` untuk edit final (DEC-A20-auth, dikonfirmasi Kemenhaj).

---

### T-06: Lokasi Server Penyimpanan File

**Pertanyaan:**
File dokumen yang diunggah ke sistem akan disimpan di mana?

- [ ] Di server yang sama dengan aplikasi web
- [ ] Di server penyimpanan terpisah (NAS/file server)
- [ ] Di cloud (Google Drive, OneDrive, dll) - catatan: opsi ini tidak termasuk versi pertama

Jika ada server terpisah, mohon informasikan spesifikasi dan kapasitasnya.

**Dampak:**
Menentukan konfigurasi penyimpanan file dalam sistem.

**Status: ✅ DIJAWAB** — Storage lokal server (`storage/app/private`). Data lama via import disimpan sebagai `external_link` (tautan Google Drive). File baru selalu upload ke server lokal (DEC-Q16).

---

## Cara Menjawab

Jawaban dapat diberikan melalui:
1. Mengisi langsung di dokumen ini dan mengirimkan kembali
2. Menjawab secara lisan dalam pertemuan dan kami akan mencatat
3. Mengirimkan jawaban melalui email atau pesan

Prioritaskan menjawab pertanyaan KRITIS (K-01 sampai K-04) terlebih dahulu, lalu Gelombang 2 (G2-01 s/d G2-04 dan G2-07).

---

## Gelombang 2 — Pertanyaan Baru (Belum Pernah Ditanyakan)

Prioritas tinggi:

---

### G2-01: Daftar Resmi Jenis Surat

**Pertanyaan:**
Apa saja jenis surat yang digunakan secara resmi di Kemenhaj Tabanan? Mohon konfirmasi apakah daftar berikut sudah lengkap atau perlu ditambah/dikurangi:

| Jenis Surat | Digunakan? |
|-------------|-----------|
| Surat Dinas (Surat Keluar) | [ ] Ya [ ] Tidak |
| Berita Acara | [ ] Ya [ ] Tidak |
| Surat Keputusan (SK) | [ ] Ya [ ] Tidak |
| Surat Edaran (SE) | [ ] Ya [ ] Tidak |
| Surat Keterangan | [ ] Ya [ ] Tidak |
| Lainnya: ______________ | [ ] Ya [ ] Tidak |

**Dampak:** Menentukan seed data `letter_types` dan modul mana yang menangani setiap jenis.

---

### G2-02: Konfirmasi Seri Nomor

**Pertanyaan:**
Mohon konfirmasi seri nomor yang berlaku:

1. Apakah seri `S-` benar-benar dipakai bersama oleh Surat Keluar, SPD, dan Surat Keterangan (satu urutan nomor bersama)?
2. Apakah seri `BA-` untuk Berita Acara? Apakah `BA-` reset tiap tahun?
3. Apakah ada seri lain selain `S-`, `ST-`, `BA-`?

**Dampak:** Menentukan seed `numbering_rules` dan `numbering_rule_categories`.

---

### G2-03: Nomor dari Instansi Lain di Arsip

**Pertanyaan:**
Di workbook terdapat nomor seperti `ST-114/Kw. 17/2026` yang kemungkinan diterbitkan oleh Kanwil Bali (kode `Kw.17`), bukan oleh kantor Tabanan (kode `KK.17.03`). Apakah nomor-nomor dari instansi lain tersebut dicatat di sistem arsip, dan di modul mana?

**Dampak:** Menentukan apakah import nomor luar kantor perlu kolom tambahan.
**Dampak impor data lama:** Memengaruhi aturan impor data lama (IMPORT-MAPPING.md I-06).

---

### G2-04: Surat Keterangan — Modul atau Kategori

**Pertanyaan:**
Apakah Surat Keterangan termasuk dalam modul SK/SE, atau lebih tepat masuk ke modul Surat Keluar?

**Dampak:** Menentukan `document_category` dan modul di SIPADU.

---

### G2-05: Nomor Hasil Koreksi — Boleh Dipakai Ulang?

**Pertanyaan:**
Jika sebuah surat dikoreksi nomornya (misalnya S-10 diubah menjadi S-11), apakah nomor lama (S-10) boleh dipakai lagi untuk surat lain?

**Pilihan jawaban:**
- [ ] Nomor lama boleh dipakai ulang oleh surat baru
- [ ] Nomor lama tidak boleh dipakai ulang; menjadi nomor terlewat permanen

**Dampak:** Jika tidak boleh dipakai ulang: implementasi saat ini sudah benar. Jika boleh: perlu tabel `retired_numbers` tambahan.

---

### G2-06: AUTO untuk Surat Bertanggal Tahun Lalu

**Pertanyaan:**
Jika operator membuat dokumen dengan tanggal dokumen tahun lalu (misalnya: tanggal dokumen 15 Maret 2025, dibuat di sistem pada Desember 2026), apakah sistem boleh memberikan nomor AUTO dari counter tahun 2025?

**Pilihan jawaban:**
- [ ] Diperbolehkan, dengan peringatan
- [ ] Tidak diperbolehkan; nomor AUTO hanya untuk tahun berjalan

**Dampak:** Menentukan validasi `numbering_year` di `NumberingService`.

---

### G2-07: Arti Kolom Disposisi di Surat Masuk

**Pertanyaan:**
Di workbook Surat Masuk, kolom "Disposisi" berisi satu nama (contoh: "Muh. Kodri S.Ag"). Apakah nama tersebut adalah:

- [ ] **Penerima** disposisi (orang yang diberi tugas menindaklanjuti surat)?
- [ ] **Pemberi** disposisi (pimpinan yang mendisposisikan)?

**Dampak:** Menentukan semantik kolom `employee_id` atau `recipient_name` di tabel `dispositions`.
**Dampak impor data lama:** Memengaruhi aturan impor data lama (IMPORT-MAPPING.md I-03).

---

### G2-08: Format File yang Diizinkan dan Batas Ukuran

**Pertanyaan:**
Format file apa saja yang boleh diunggah ke sistem? Apakah ada batas ukuran per file yang ditetapkan instansi?

**Dampak:** Menentukan whitelist MIME dan nilai `max_file_upload_mb`.

---

### G2-09: Kebijakan Backup dan Retensi Backup

**Pertanyaan:**
1. Seberapa sering backup perlu dilakukan (harian, mingguan)?
2. Berapa lama data backup disimpan?
3. Di mana backup disimpan (server yang sama, storage terpisah)?

**Dampak:** Konfigurasi jadwal dan retensi backup otomatis.

---

### G2-10: Daftar Resmi Pegawai, Jabatan, dan Unit

**Pertanyaan:**
Mohon berikan daftar resmi:
1. Nama, NIP, jabatan, unit, pangkat, dan golongan semua pegawai yang perlu terdaftar di sistem.
2. Daftar jabatan resmi.
3. Daftar unit/bagian.

**Catatan:** Dari workbook teridentifikasi 5 staf: Muh. Kodri S.Ag, Naisah Astiawan S.HI, Syifa Imani Balqis, Bagas Sakti Mubarok, M. Aufa Oktavin Ramadani. Apakah ada pegawai lain?

**Dampak:** Seed data `employees`, `positions`, `units`.

---

### G2-11: Tanda Tangan Digital dan QR Verification

**Pertanyaan:**
Apakah ada kebutuhan tanda tangan digital tersertifikasi atau QR code verification pada dokumen yang dihasilkan sistem? (Ini di luar scope MVP, namun konfirmasi awal diperlukan untuk roadmap.)

**Dampak:** Menentukan apakah fitur ini perlu masuk roadmap fase berikutnya.

---

*Dokumen ini disiapkan oleh tim pengembang. Jawaban Kemenhaj akan langsung diimplementasikan ke dalam sistem.*

---

## Riwayat Perubahan

| Versi | Tanggal | Perubahan | Alasan |
|---|---|---|---|
| 1.0 | 19 November 2026 | Dibuat | Daftar pertanyaan awal ke Kemenhaj |
| 1.1 | 6 Desember 2026 | Tambah tabel Status Pertanyaan; perbaiki K-03 (kolom Nomor Cuti kosong di workbook, bukan terisi; "01 Tahun 2026" berasal dari sheet SK/SE); ganti contoh Kw.17 → KK.17.03 dengan catatan Kw.17=kode Kanwil Bali; tambah Gelombang 2 (11 pertanyaan baru) | Konsolidasi v1.1; analisis workbook Excel; keputusan owner 6 Des 2026 |
| 1.2 | 6 Desember 2026 | Pulihkan teks asli pertanyaan K-01…T-06 (terhapus di v1.1); tambahkan baris Status di bawah tiap pertanyaan; tambahkan Dampak ke T-03 dan T-04; sesuaikan contoh format K-04 dan P-02 ke KK.17.03; catatan Kw.17=kode Kanwil Bali di K-04 dan P-01 | Review perbaikan v1.1 |
| 1.3 | 7 Desember 2026 | G2-03 dan G2-07 tambah satu baris dampak impor data lama (I-06 / I-03); tambah baris Dasar | Integrasi IMPORT-MAPPING.md v1.0 |
