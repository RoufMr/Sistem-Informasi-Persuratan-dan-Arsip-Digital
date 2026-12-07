# DECISION REGISTER
# Sistem Informasi Persuratan dan Arsip Digital Kemenhaj Kabupaten Tabanan

**Versi:** 3.4
**Tanggal:** 7 Desember 2026
**Status:** Aktif — sumber tunggal keputusan; menimpa PRD bila bertentangan
**Dasar:** PRD, REQUIREMENT-DECISIONS.md (terarsip), Konfirmasi Kemenhaj Tabanan, keputusan Owner, IMPORT-MAPPING.md

> **Catatan versi:** Versi 3.0 menggabungkan seluruh isi v2.1 dengan patch dari `ERD-v1.1-DELTA.md` bagian C (6 Des 2026). Semua dokumen keputusan sebelumnya (REQUIREMENT-ANALYSIS, REQUIREMENT-DECISIONS, REQUIREMENT-DECISIONS-REVIEW) telah diarsip dan tidak boleh dijadikan acuan implementasi.

---

## Panduan

| Kategori | Kode |
|----------|------|
| FINAL BUSINESS DECISION | FBD |
| FINAL TECHNICAL DECISION | FTD |
| PENDING_CONFIRMATION | PC |
| REJECTED ASSUMPTION | RA |
| NEEDS_REVIEW | NR |

**Blocking:**
- ERD = memblokir ERD final
- MIG = memblokir migration
- NUM = memblokir numbering service/seeder
- UI = memblokir form UI
- WF = memblokir workflow/state machine
- SEED = memblokir data seeder
- DEPLOY = memblokir deployment produksi
- POL = memblokir implementasi Laravel Policy
- NONE = tidak memblokir apapun

---

## Register Utama

| ID | Keputusan | Kategori | Status | Dikonfirmasi oleh | Bukti/Referensi | Business Impact | Technical Impact | Blocking | Catatan |
|----|-----------|----------|--------|-------------------|-----------------|-----------------|-----------------|----------|---------|
| DEC-Q01 | Login menggunakan email, tidak ada kolom username | FTD | FINAL | TECHNICAL | Konvensi Laravel default | Form login email+password | Kolom email sebagai identifier | NONE | |
| DEC-A19 | users.employee_id nullable | FTD | FINAL | TECHNICAL | Desain sistem | Admin non-pegawai bisa akses | FK nullable ke employees | NONE | |
| DEC-Q02 | NIP/NIK nullable, bukan wajib | FBD | FINAL | KEMENHAJ | Belum terdokumentasi — mohon dilengkapi | NIP/NIK atribut pegawai, bukan surat | UNIQUE KEY biasa di MySQL (native NULL support) | NONE | JANGAN partial unique index (hanya PostgreSQL) |
| DEC-Q03-schema | Skema tabel letter_natures | FTD | FINAL | TECHNICAL | Desain sistem | Sifat surat configurable | id, name, code, is_active, timestamps | NONE | |
| DEC-Q03-data | Sifat surat: Biasa, Penting, Rahasia | FBD | FINAL | KEMENHAJ | Belum terdokumentasi — mohon dilengkapi | 3 sifat surat resmi instansi | Seeder 3 baris | NONE | JANGAN tambah Sangat Rahasia |
| DEC-Q18-schema | Tabel leave_types untuk jenis cuti | FTD | FINAL | TECHNICAL | Desain sistem | Jenis cuti fleksibel | Tabel leave_types | NONE | |
| DEC-Q18-data | 6 jenis cuti: Tahunan, Besar, Sakit, Alasan Penting, Melahirkan, Di Luar Tanggungan | FBD | FINAL | KEMENHAJ | Belum terdokumentasi — mohon dilengkapi | Daftar resmi jenis cuti instansi | Seeder 6 baris | NONE | |
| DEC-Q04 | FK eksplisit per tabel specialized, bukan polymorphic | FTD | FINAL | TECHNICAL | Desain sistem | Semua dokumen linked ke tabel khusus | document_id FK UNIQUE per specialized table | NONE | documentable_type/id TIDAK dibuat |
| DEC-A04 | Soft delete wajib 6 entitas | FBD | FINAL | PRD BR-008 | PRD v1.0 §BR-008 | Data tidak hilang | deleted_at di users, employees, documents, positions, units, letter_types | NONE | audit_logs tidak punya deleted_at |
| DEC-Q06 | SK/SE via letter_types.code, bukan decree_type | FTD | FINAL | TECHNICAL | Desain sistem | SK/SE dari master data | Tabel decrees mungkin minimal | NONE | Evaluasi decrees saat ERD |
| DEC-Schema-ny | Kolom numbering_year SMALLINT NULL di documents; tambah sequence_number INT UNSIGNED NULL | FTD | FINAL | TECHNICAL | NUMBERING-SPEC.md §3.4; ERD.md v1.1 | Tahun penomoran terpisah dari tahun dokumen; sequence dasar uniqueness | NULL saat draft, diisi saat nomor terbit; UNIQUE(numbering_rule_id, numbering_year, sequence_number) | NONE | JANGAN parsing dari letter_number |
| DEC-Q05 | Surat Tugas: many-to-many dengan pegawai via pivot, dengan opsi pegawai manual di luar master | FBD | FINAL | OWNER | Owner proyek, 6 Des 2026 (percakapan) — belum diverifikasi Kemenhaj; versi sebelumnya berlabel KEMENHAJ digantikan oleh keputusan OWNER 6 Des 2026 | 1 surat bisa untuk banyak pegawai; staf di luar 5 pegawai utama bisa diinput | Tabel pivot assignment_letter_employees + kolom manual_name, manual_position, manual_rank, manual_grade, manual_employee_number | NONE | Penyusun tetap 1 orang |
| DEC-FD13 | Surat Masuk tanpa auto-numbering, external_letter_number NOT NULL | FBD | FINAL | PRD BR-004 | PRD v1.0 §BR-004 | Nomor dari pengirim eksternal | incoming_letters.external_letter_number | NONE | |
| DEC-FD19 | Dua mode: auto dan manual saja | FBD | FINAL | PRD Section 10 | PRD v1.0 §10 | UI toggle auto/manual | Enum numbering_mode | NONE | |
| DEC-FD18 | Format nomor dari numbering_rules (seri), tidak hardcode | FTD | FINAL | AGENTS.md | AGENTS.md §4 (diperbarui) | Format bisa diubah tanpa deploy | Tabel numbering_rules = seri; pattern configurable | NUM (seeder) | Seeder menggunakan format yang dikonfirmasi; KK.17.03 ada di pattern, bukan di kode |
| DEC-FD17 | Concurrency: DB transaction + SELECT FOR UPDATE pada baris numbering_sequences | FTD | FINAL | PRD Section 11.1 | PRD v1.0 §11.1; NUMBERING-SPEC.md §10 | Nomor tidak duplikat | Lock pada baris numbering_sequences (bukan numbering_rules.current_sequence) | NONE | |
| DEC-Q11 | Seri: S- (Keluar, SPD, Surat Keterangan), ST- (Surat Tugas), BA- (Berita Acara). SK/SE bervariasi; Cuti belum ditetapkan. KK.17.03 = kode kantor di pattern. | FBD | FINAL | OWNER | Owner proyek, 6 Des 2026 (percakapan) — belum diverifikasi Kemenhaj; versi sebelumnya berlabel KEMENHAJ digantikan oleh keputusan OWNER 6 Des 2026 | Format resmi untuk modul utama; SK/SE bervariasi; Cuti belum ditetapkan | Seeder numbering_rules hanya untuk seri S, ST, BA | NONE | Contoh format: S-02/KK.17.03/2026, ST-69/KK.17.03/2026, BA-01/KK.17.03/2026 |
| DEC-Q12-arch | Arsitektur counter di numbering_sequences per (seri, tahun); MVP hanya yearly | FTD | FINAL | TECHNICAL | NUMBERING-SPEC.md §3.3, §9 | Sequence bisa reset per rule; baris baru tiap tahun baru | Tabel numbering_sequences; reset idempoten secara alami | NONE | Menggantikan counter di numbering_rules |
| DEC-Q12-data | Sequence reset setiap tahun (yearly) | FBD | FINAL | KEMENHAJ | Belum terdokumentasi — mohon dilengkapi | Nomor mulai dari 1 setiap tahun baru | Seeder default reset_period=yearly | NONE | |
| DEC-Q09 | Nomor yang diterbitkan dari sebuah seri (S-, ST-, BA-) unik per seri per tahun penomoran. Dokumen tanpa seri (SK/SE bernomor bebas, Cuti, Surat Masuk) tidak memiliki uniqueness nomor internal. | FBD | FINAL | OWNER | Owner proyek, 6 Des 2026 (percakapan) — belum diverifikasi Kemenhaj; versi sebelumnya berlabel KEMENHAJ digantikan oleh keputusan OWNER 6 Des 2026 | Nomor duplikat dicegah per seri+tahun; lintas seri boleh sama angkanya | UNIQUE(numbering_rule_id, numbering_year, sequence_number) di tabel documents | NONE | Sebelumnya: unik per document_type. Ditegakkan di DB. |
| DEC-Q13 | SPD punya nomor resmi dan memakai seri S- bersama Surat Keluar dan Surat Keterangan (satu sequence, nomor berbeda-beda). | FBD | FINAL | OWNER | Owner proyek, 6 Des 2026 (percakapan) — belum diverifikasi Kemenhaj; versi sebelumnya berlabel KEMENHAJ digantikan oleh keputusan OWNER 6 Des 2026 | SPD punya identifikasi formal | Tidak ada rule tersendiri untuk SPD; memakai seri S bersama | NONE | Sebelumnya: sequence terpisah. Contoh: S-02/KK.17.03/2026 |
| DEC-Q14 | Cuti: nomor opsional (nullable), tidak ada format baku, automatic numbering belum ditetapkan | FBD | PARTIAL | KEMENHAJ (parsial) | Belum terdokumentasi — mohon dilengkapi | Cuti kadang punya nomor kadang tidak; cara pemberian nomor belum final | letter_number nullable; tidak ada numbering_rule untuk Cuti | NONE | Auto-numbering Cuti masih PENDING (lihat DEC-Q14-auto) |
| DEC-Q14-auto | Apakah Cuti menggunakan automatic numbering jika nomor tersedia? | PC | PENDING | — | — | Mekanisme pemberian nomor Cuti belum ditetapkan | Tidak ada seeder numbering_rules untuk Cuti | NONE | Jangan asumsikan Cuti pakai AUTO mode |
| DEC-A20 | Status dokumen: 6 nilai, berlaku universal per modul | FTD | FINAL | PRD + KEMENHAJ | PRD v1.0; Belum terdokumentasi — mohon dilengkapi (KEMENHAJ bagian) | Alur kerja dokumen terdefinisi | documents.status enum | NONE | salah_nomor Surat Masuk = input error operator |
| DEC-A20-trans | State transitions terdefinisi (draft→..→final, koreksi, batal) | FTD | FINAL | PRD | PRD v1.0 | Alur kerja jelas | State machine di service layer | NONE | batal adalah terminal state |
| DEC-A20-auth | Koreksi/batal via permission, bukan hardcode role | FBD | FINAL | KEMENHAJ | Belum terdokumentasi — mohon dilengkapi | Semua role dengan permission bisa koreksi/batal | documents.correct, documents.cancel, documents.finalize | NONE | Nama permission jamak (documents.*). Daftar lengkap permission: PERMISSION-MATRIX.md |
| DEC-Q10 | Operator boleh edit dokumen operator lain (permission-based) | FBD | FINAL | KEMENHAJ | Belum terdokumentasi — mohon dilengkapi | Kolaboratif, tidak ada ownership-lock | Laravel Policy: cek permission bukan created_by | NONE | |
| DEC-AuditEdit | Setiap perubahan dokumen wajib meninggalkan riwayat lengkap | FBD | FINAL | KEMENHAJ | Belum terdokumentasi — mohon dilengkapi | Riwayat who/when/what/change/reason | audit_logs dengan notes wajib diisi saat edit orang lain | NONE | |
| DEC-Q16 | File baru di storage lokal (storage/app/private). Tautan Google Drive hanya untuk data lama hasil import, dibuat hanya oleh proses import (storage_type=external_link). | FBD | FINAL | OWNER | Owner proyek, 6 Des 2026 (percakapan) — belum diverifikasi Kemenhaj | Cloud out of scope MVP; data lama tetap dapat diakses via tautan | Storage::disk('local'); external_url hanya di import; operator tidak bisa tambah tautan dari UI | NONE | Validasi URL: https, host drive.google.com atau docs.google.com |
| DEC-A06 | Path file: documents/{document_type}/{YYYY dari document_date}/{uuid}.{ext} | FTD | FINAL | TECHNICAL | ARCHITECTURE.md §8.1 | Filename tidak bisa ditebak | Str::uuid(); YYYY dari document_date bukan numbering_year (bisa NULL) | NONE | |
| DEC-A17 | Hash SHA-256 | FTD | FINAL | TECHNICAL | Desain sistem | Verifikasi integritas | hash_file('sha256') | NONE | |
| DEC-A11 | Download via controller + auth check | FTD | FINAL | PRD + AGENTS.md | PRD; AGENTS.md §11 | File hanya diakses yang berwenang | Controller streaming; external_link: redirect dengan permission check dan audit download | NONE | Dicatat audit log |
| DEC-Q15-arch | Mekanisme batas file via settings tabel | FTD | FINAL | TECHNICAL | Desain sistem | Admin bisa ubah tanpa deploy | settings.max_file_upload_mb | NONE | |
| DEC-Q15-val | 10 MB adalah nilai default teknis MVP, bukan kebijakan Kemenhaj | FTD | FINAL | TECHNICAL | Tidak ada angka dari instansi | Nilai configurable via settings | PHP upload_max_filesize dikonfigurasi | NONE | Nilai 10 MB bukan kebijakan resmi |
| DEC-Q17-pol | File lama boleh dilihat user yang punya akses dokumen | FBD | FINAL | KEMENHAJ | Belum terdokumentasi — mohon dilengkapi | documents.view sudah cukup untuk melihat semua versi | Policy: cek akses dokumen, bukan versi khusus | NONE | |
| DEC-Q17-mech | Setiap upload menambah record baru; version incremental; status active/superseded; file fisik lama tidak auto-delete | FTD | FINAL | TECHNICAL | archive/REQUIREMENT-DECISIONS.md DEC-Q17 | Versioning file terdefinisi | document_files.version increment; status = active/superseded | NONE | |
| DEC-AuthArch | Arsitektur: Laravel Policy + Permission-based Gate | FTD | FINAL | AGENTS.md | AGENTS.md §10 | Authorization di backend wajib | Policy per model, N:N roles-permissions | NONE | JANGAN hanya sembunyikan tombol |
| DEC-Q07-schema | duration_days SMALLINT NULL di leave_requests | FTD | FINAL | TECHNICAL | Desain sistem | Lama cuti tersimpan | Kolom nullable | NONE | |
| DEC-Q07-calc | Lama cuti diinput manual, tidak dihitung otomatis | FBD | FINAL | KEMENHAJ | Belum terdokumentasi — mohon dilengkapi | Operator yang input, bukan sistem | Tidak ada auto-kalkulasi | NONE | Boleh tampilkan selisih tanggal sebagai referensi |
| DEC-Q08 | Disposisi ringan: banyak penerima tetap (1 record per penerima), instruction dan disposition_date opsional, tanpa status. | FBD | FINAL | OWNER | Owner proyek, 6 Des 2026 (percakapan) — belum diverifikasi Kemenhaj | 1 surat masuk bisa ke banyak penerima; mayoritas surat tanpa disposisi | Hapus kolom status dari dispositions; instruction dan disposition_date NULL | NONE | CHECK: employee_id IS NOT NULL OR recipient_name IS NOT NULL |
| DEC-A08 | composer_id FK + composer_name_override untuk migrasi data lama | FTD | FINAL | TECHNICAL + EXCEL | Analisis workbook Excel | Data historis Penyusun tidak hilang | composer_name_override VARCHAR(200) NULL | NONE | Excel lama simpan teks bebas |
| DEC-A12 | Audit log append-only, tidak ada route DELETE | FBD | FINAL | PRD | PRD v1.0 | Riwayat tidak bisa dihapus | Tidak ada deleted_at di audit_logs; hardening: cabut UPDATE/DELETE dari user DB aplikasi | NONE | |
| DEC-Q19 | Tidak ada auto-delete, soft delete, tidak ada scheduled deletion | FBD | FINAL | KEMENHAJ | Belum terdokumentasi — mohon dilengkapi | Arsip aman, belum ada JRA | deleted_at pada entitas dokumen | NONE | |
| DEC-Q20 | Tidak ada approval workflow di MVP | FBD | FINAL | PRD Section 4.2 | PRD v1.0 §4.2 | Status final oleh operator | Tidak ada tabel approvals | NONE | |
| DEC-N01 | Seri nomor = entitas sendiri (numbering_rules); dokumen memilih seri: pilihan eksplisit → default jenis surat → default kategori | FTD | FINAL | OWNER | Owner proyek, 6 Des 2026 (percakapan) — belum diverifikasi Kemenhaj | Seri dipakai bersama lintas jenis surat | Tabel numbering_rules diredefinisi sebagai "seri"; lihat NUMBERING-SPEC.md §5 | NONE | |
| DEC-N02 | Uniqueness: UNIQUE(numbering_rule_id, numbering_year, sequence_number) di documents; bukan berbasis string | FTD | FINAL | TECHNICAL | NUMBERING-SPEC.md §3.4; DEC-Schema-ny | Nomor unik per seri+tahun | Index UNIQUE di DB, bukan hanya application-level | NONE | |
| DEC-N03 | Manual yang lebih besar dari counter menggeser counter; nomor tidak dipakai ulang otomatis | FTD | FINAL | TECHNICAL | NUMBERING-SPEC.md §7 langkah 6 | AUTO berikutnya tidak bertabrakan dengan nomor manual | last_number = GREATEST(last_number, sequence_number) | NONE | |
| DEC-N04 | Surat Tugas boleh tanpa SPD; SPD wajib berasal dari satu Surat Tugas (via assignment_letter_employee_id FK NOT NULL) | FBD | FINAL | OWNER | Owner proyek, 6 Des 2026 (percakapan) — belum diverifikasi Kemenhaj | SPD pasti ada Surat Tugas induk | travel_orders.assignment_letter_employee_id FK NOT NULL; hapus travel_orders.employee_id | NONE | |
| DEC-N05 | Surat Tugas memiliki periode (start_date, end_date); kegiatan sehari → end = start | FBD | FINAL | OWNER | Owner proyek, 6 Des 2026 (percakapan) — belum diverifikasi Kemenhaj | Periode kegiatan tercatat | assignment_letters.start_date, end_date; CHECK(end_date >= start_date) | NONE | |
| DEC-N06 | Pegawai di luar 5 staf utama dapat diinput manual (nama, jabatan, pangkat/gol, NIP opsional) di Surat Tugas | FBD | FINAL | OWNER | Owner proyek, 6 Des 2026 (percakapan) — belum diverifikasi Kemenhaj | Staf eksternal atau baru bisa masuk surat | Kolom manual_name, manual_position, manual_rank, manual_grade, manual_employee_number di assignment_letter_employees | NONE | employee_id menjadi NULL di pivot |
| DEC-N07 | Tidak ada pembatasan akses berdasarkan sifat Rahasia atau kategori Cuti; documents.view berlaku semua kategori | FBD | FINAL | OWNER | Owner proyek, 6 Des 2026 (percakapan) — belum diverifikasi Kemenhaj | Akses seragam per permission, bukan per sifat | Tidak ada filter tambahan di DocumentPolicy berdasarkan sifat | NONE | |
| DEC-N08 | Dokumen hasil import ditandai needs_review bila ada anomali | FTD | FINAL | TECHNICAL | NUMBERING-SPEC.md §11; ERD.md §17 | Import anomali terdeteksi | documents.needs_review TINYINT(1) default 0 | NONE | |
| DEC-N09 | Nomor wajib sebelum final hanya untuk Surat Keluar, Surat Tugas, SPD | FTD | FINAL | TECHNICAL | NUMBERING-SPEC.md §5; ARCHITECTURE.md §6.3 | Cuti dan SK/SE bisa final tanpa nomor | DocumentService: validasi nomor sebelum status final hanya untuk 3 kategori | NONE | Menggantikan usulan NR-01 |
| DEC-P01 | Satu keluarga permission `documents.*` tanpa permission per modul; `letters.*` dihapus | FTD | FINAL | TECHNICAL | PERMISSION-MATRIX.md §2, §3 | Dua keluarga permission tumpang tindih; DEC-N07 tidak membedakan akses per kategori | Hapus letters.incoming/outgoing/dispose; tambah documents.override_snapshot, import.manage, masterdata.manage, roles.manage, settings.manage | NONE | Daftar lengkap 21 permission di PERMISSION-MATRIX.md §3 |
| DEC-P02 | Pemetaan role awal (Administrator, Operator/TU, Pimpinan, Viewer) sesuai PERMISSION-MATRIX §4; dapat diubah lewat UI. Operator memegang finalize, correct, cancel, override_snapshot, delete (draft) dengan alasan wajib. Pimpinan = Viewer + ekspor. | FBD | FINAL | OWNER | Owner proyek, 6 Des 2026 (percakapan) — belum diverifikasi Kemenhaj; P-02, P-03 dikonfirmasi eksplisit | Nilai awal seeder role × permission | Matriks PERMISSION-MATRIX.md §4; seeder hanya saat instalasi awal | NONE | Bukti: PERMISSION-MATRIX.md §4, §11 (P-02, P-03) |
| DEC-P03 | Aturan pengaman G1–G10 (lihat PERMISSION-MATRIX §6), termasuk: soft delete hanya untuk status draft; ubah/unggah pada dokumen final butuh documents.finalize | FTD | FINAL | TECHNICAL (P-04 dan P-05 dikonfirmasi OWNER 6 Des 2026) | PERMISSION-MATRIX.md §5, §6, §11 | Pengaman di luar permission (anti-eskalasi, append-only, external_link hanya import, dst.) | Guard di service layer; tanpa roles.is_system (G2 berbasis permission) | NONE | P-04, P-05, P-06 s/d P-09 lihat PERMISSION-MATRIX.md §11 |
| DEC-I01 | Migrasi awal workbook lewat perintah CLI `import:legacy-workbook` (dry-run lalu apply, berkas resolusi CSV, idempoten lewat `legacy_source`); UI impor ditunda P1 | FTD | FINAL | TECHNICAL (diterima OWNER 7 Des 2026) | Bukti: IMPORT-MAPPING.md §10, §13 (I-01) | Impor data lama berjalan tanpa UI dan tanpa staging | Perintah artisan satu kali pakai; UNIQUE(documents.legacy_source) untuk idempotensi; tanpa tabel staging | NONE | |
| DEC-I02 | Baris lama berstatus `lengkap`, bukan `final`; aturan warna sel hanya petunjuk tambahan | FBD | FINAL | OWNER | "Owner proyek, 7 Des 2026 (percakapan) — belum diverifikasi Kemenhaj" | Bukti: IMPORT-MAPPING.md §4, §13 (I-02) | Arsip lama tidak langsung terkunci; penguncian belakangan oleh pemegang `documents.finalize` | Warna sel (kuning/hijau/merah) memetakan belum_lengkap/salah_nomor/batal; tanpa warna = lengkap | NONE | |
| DEC-I03 | Aturan data lama: nomor ber`Kw` tanpa `Kk` dicatat tanpa seri; duplikat seri → tanggal paling awal memegang urutan; nomor tanpa urutan terurai tidak ikut menentukan counter; Surat Tugas lama tanpa pegawai (nol baris pivot) | FTD | FINAL | TECHNICAL (diterima OWNER 7 Des 2026) | Bukti: IMPORT-MAPPING.md §5.3, §6, §10, §13 (I-04…I-07) | Nomor instansi lain tetap tercatat; konflik lama teratasi tanpa input operator | `numbering_rule_id`/`sequence_number` NULL untuk nomor tanpa seri; counter hanya dari `sequence_number` terurai; `assignment_letter_employees` nol baris untuk Surat Tugas lama | NONE | Pegawai Surat Tugas lama diisi saat koreksi manual |
| DEC-D01 | UNIQUE(document_id, version) pada document_files mencegah versi ganda saat upload paralel | FTD | FINAL | TECHNICAL (disetujui OWNER 7 Des 2026) | Bukti: ERD.md document_files | Versi file per dokumen unik; versi lama tidak tertimpa | `UNIQUE KEY uk_document_version (document_id, version)` pada tabel document_files; menggantikan index non-uniq document_id+version | NONE | |
---

**FINAL TECHNICAL DECISIONS (FTD) — tidak butuh konfirmasi bisnis:**

DEC-Q01, DEC-A19, DEC-Q03-schema, DEC-Q18-schema, DEC-Q04, DEC-A04, DEC-Q06, DEC-Schema-ny, DEC-FD18, DEC-FD17, DEC-Q12-arch, DEC-A20, DEC-A20-trans, DEC-A06, DEC-A17, DEC-A11, DEC-Q15-arch, DEC-Q15-val, DEC-AuthArch, DEC-Q07-schema, DEC-A08, DEC-N01, DEC-N02, DEC-N03, DEC-N08, DEC-N09, DEC-Q17-mech, DEC-P01, DEC-P03, DEC-I01, DEC-I03, DEC-D01

---

## PENDING CONFIRMATIONS

| ID | Item | Dampak | Blocking |
|----|------|--------|---------|
| DEC-Q14-auto | Apakah Cuti menggunakan auto-numbering jika nomor tersedia? | Ringan — schema sudah siap | NONE |
| NR-01 | Kriteria "lengkap" per modul | Ringan — hanya validasi UI; terselesaikan sebagian oleh DEC-N09 | NONE |
| NR-02 | Tabel decrees overhead | ERD minor — tetap pertahankan sebagai placeholder | NONE |
| NR-03 | Soft delete numbering_rules vs is_active | Migration minor — gunakan is_active | NONE |
| NR-04 | letter_type_id wajib di documents | Validation minor — nullable di DB, wajib di Form Request modul tertentu | NONE |
| N-01 | Pattern BA-, reset tahunan, sequence terpisah dari S- | Ubah seed BA; non-blocking-schema | NONE |
| N-02 | Surat Keterangan di modul SK/SE dengan seri S bawaan | Seed letter_types; non-blocking-schema | NONE |
| N-03 | AUTO untuk dokumen bertanggal tahun lalu diperbolehkan | Validasi UI minor | NONE |
| N-04 | Nomor hasil koreksi boleh dipakai ulang via MANUAL | Jika dilarang, tambah tabel retired_numbers | NONE |
| N-05 | SPD memakai seri S- (tanpa prefix khusus SPD) | Konfirmasi seed; non-blocking-schema | NONE |

**Tidak ada keputusan BLOCKING yang masih pending.** Semua pending di atas bersifat non-blocking-schema.

**Catatan impor data lama (IMPORT-MAPPING.md):** I-03 (arti kolom Disposisi) dan I-06 (nomor dari Kanwil) bergantung pada G2-07 dan G2-03 (KEMENHAJ-CONFIRMATION-QUESTIONS.md).

---

## REJECTED ASSUMPTIONS

| ID | Asumsi yang Ditolak | Alasan |
|----|---------------------|--------|
| RA-02 | Parsing tahun dari string letter_number | Format nomor dikonfirmasi. Gunakan kolom numbering_year eksplisit. |
| RA-03 | Format Excel (Kw.17 dll) sebagai kebijakan resmi | Data Excel contoh arsip lama. Format resmi sudah dikonfirmasi. Kw.17 = kode Kanwil Bali, bukan kode kantor Tabanan. |
| RA-04 | SPD tidak punya nomor surat formal | TERBANTAH — SPD punya nomor resmi (dikonfirmasi). |
| RA-05 | salah_nomor tidak berlaku untuk Surat Masuk | TERBANTAH — berlaku untuk input error operator. |
| RA-06 | Nilai 10 MB sebagai batas file final/kebijakan resmi | Kemenhaj tidak memberikan angka khusus — gunakan default configurable. |
| RA-07 | Lama cuti dihitung otomatis dari selisih tanggal | TERBANTAH — input manual sesuai konfirmasi (DEC-Q07-calc). |
| RA-08 | Satu Surat Tugas hanya untuk satu pegawai | TERBANTAH — many-to-many dikonfirmasi (DEC-Q05). |
| RA-07b | Uniqueness nomor berlaku global untuk semua document_type | TERBANTAH — uniqueness per seri+tahun (DEC-Q09 revisi). |
| RA-08b | Cuti pasti menggunakan automatic numbering | BELUM TERBANTAH — auto-numbering Cuti masih PENDING. Jangan asumsikan. |
| RA-09 | Uniqueness nomor harus global untuk seluruh dokumen | TERBANTAH — uniqueness per seri (DEC-Q09 revisi). |
| RA-10 | SPD memiliki sequence S- terpisah dari Surat Keluar | TERBANTAH — seri S dipakai bersama (DEC-Q13 revisi). |
| RA-11 | Uniqueness berdasarkan document_type | TERBANTAH — seri bisa lintas jenis (DEC-N02). |
| RA-12 | SPD bisa berdiri tanpa Surat Tugas | TERBANTAH — SPD wajib dari Surat Tugas (DEC-N04). |
| RA-13 | Disposisi membutuhkan status dan instruksi wajib | TERBANTAH — mayoritas surat tanpa disposisi; hanya nama penerima (DEC-Q08 revisi). |

---

## STATUS BLOCKING

**Tidak ada blocking kritis.** Semua keputusan yang sebelumnya BLOCKING sudah terkonfirmasi.

| Sebelumnya Blocking | Status Sekarang |
|---------------------|-----------------|
| K-01 Cardinality Surat Tugas | RESOLVED: many-to-many, pivot assignment_letter_employees + kolom manual (DEC-Q05, DEC-N06) |
| K-02 SPD Numbering | RESOLVED: punya nomor, seri S- bersama (DEC-Q13 revisi) |
| K-03 Cuti Numbering | RESOLVED (parsial): punya nomor nullable; auto masih PENDING (DEC-Q14-auto) |
| K-04 Scope Uniqueness | RESOLVED: uniqueness per seri+tahun via UNIQUE index di DB (DEC-Q09 revisi, DEC-N02) |

**CONCLUSION:** Requirement sudah cukup matang untuk Architecture v1.1 dan ERD v1.1. Pending items bersifat non-blocking-schema.

---

## Riwayat Perubahan

| Versi | Tanggal | Perubahan | Alasan |
|---|---|---|---|
| 1.0 | 19 November 2026 | Dibuat dari REQUIREMENT-DECISIONS.md v1.x | Konsolidasi keputusan awal |
| 2.0 | 19 November 2026 | 16 keputusan bisnis baru | Konfirmasi Kemenhaj Tabanan |
| 2.1 | 19 November 2026 | Klarifikasi uniqueness dan Cuti numbering | Analisis ERD v1.0 |
| 3.0 | 6 Desember 2026 | Tambah dua kolom (Dikonfirmasi oleh, Bukti/Referensi); terapkan patch ERD-v1.1-DELTA.md bagian C; revisi DEC-Q09, DEC-Q13, DEC-Q11, DEC-Q05, DEC-Q08, DEC-FD18, DEC-Q16, DEC-Q12-arch, DEC-A06; tambah DEC-N01 s/d DEC-N09; tambah RA-10 s/d RA-13; perbaiki DEC-FD17 (lock pada numbering_sequences, bukan numbering_rules.current_sequence); perbaiki DEC-Schema-ny (tambah sequence_number); perbaiki DEC-A20-auth (documents.* jamak); perbaiki pending (N-01 s/d N-05 sebagai non-blocking-schema) | Jawaban owner 6 Des 2026; analisis workbook Excel; merge ERD-v1.1-DELTA.md |
| 3.1 | 6 Desember 2026 | Perbaiki Bukti DEC-A06, DEC-N08, DEC-N09 (hapus rujukan ERD-v1.1-DELTA.md); tambah DEC-Q17-pol dan DEC-Q17-mech; ubah Dikonfirmasi oleh DEC-Q05/Q09/Q11/Q13 menjadi OWNER dengan catatan | Review langkah 3 |
| 3.2 | 6 Desember 2026 | Tambah DEC-P01 (satu keluarga permission documents.*, letters.* dihapus), DEC-P02 (pemetaan role awal; OWNER), DEC-P03 (aturan pengaman G1–G10); DEC-A20-auth tambah rujukan PERMISSION-MATRIX.md; FTD list tambah DEC-P01, DEC-P03 | Integrasikan PERMISSION-MATRIX.md v1.0 |
| 3.3 | 7 Desember 2026 | Tambah DEC-I01 (migrasi awal via CLI import:legacy-workbook, idempoten, UI impor P1), DEC-I02 (baris lama berstatus lengkap; OWNER), DEC-I03 (aturan nomor Kw tanpa Kk, duplikat seri, counter, Surat Tugas lama tanpa pegawai); FTD list tambah DEC-I01, DEC-I03; PENDING tambah catatan I-03/I-06 bergantung G2-07/G2-03; baris Sumber diganti Dasar tanpa nomor versi | Integrasi IMPORT-MAPPING.md v1.0 |
| 3.4 | 7 Desember 2026 | Tambah DEC-D01 (UNIQUE(document_id, version) pada document_files mencegah versi ganda saat upload paralel; disetujui OWNER 7 Des 2026); FTD list tambah DEC-D01 | Keputusan OWNER 7 Des 2026; ERD.md v1.4 |
