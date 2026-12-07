# PERMISSION MATRIX
# Otorisasi — SIPADU Kemenhaj Kabupaten Tabanan

**Versi:** 1.1
**Tanggal:** 7 Desember 2026
**Status:** Aktif — disetujui owner 6 Desember 2026 (P-02, P-03, P-04, P-05 dikonfirmasi eksplisit; asumsi lain diterima tanpa keberatan)
**Dasar:** DECISION-REGISTER.md, ARCHITECTURE.md (§5, §6.2), ERD.md, PRD (§5, FR-002), IMPORT-MAPPING.md
**Menggantikan:** ARCHITECTURE.md §5.3 (daftar permission) dan PRD FR-002 (contoh permission)

---

## 1. Prinsip

1. Otorisasi dilakukan di **backend** (Policy + Gate). Menyembunyikan tombol bukan otorisasi (AGENTS.md §10).
2. **Permission-based**, bukan ownership-based dan bukan nama role (DEC-Q10, DEC-A20-auth, DEC-AuthArch). Kode hanya memanggil `$user->can('nama.permission')`; tidak ada `if ($user->role === ...)`.
3. Tidak ada pembatasan menurut sifat surat (Rahasia) atau kategori (Cuti): `documents.view` berlaku untuk semua dokumen (DEC-N07).
4. Setiap rute dokumen memeriksa Policy pada record yang diminta, bukan hanya middleware. Mengganti ID di URL tidak boleh membuka data tanpa permission (AGENTS.md §10).
5. Pemetaan role ke permission dapat diubah admin lewat UI. Matriks di §4 adalah **nilai awal seeder**, bukan aturan yang di-hardcode.
6. Akses file mengikuti akses dokumen: `documents.view` cukup untuk melihat dan mengunduh semua versi file (DEC-A11, DEC-Q17-pol). Tidak ada permission `documents.download` tersendiri.

---

## 2. Perubahan terhadap rancangan sebelumnya

| Sebelumnya (ARCHITECTURE §5.3 / PRD FR-002) | Sekarang | Alasan |
|---|---|---|
| `letters.incoming.view/create/update` | Dihapus; diganti `documents.*` | Dua keluarga permission tumpang tindih; DEC-N07 tidak membedakan akses per kategori |
| `letters.outgoing.view/create/update` | Dihapus; diganti `documents.*` | Sama |
| `letters.incoming.dispose` | `dispositions.manage` | Disposisi ringan (DEC-Q08); tidak perlu bernaung di bawah `letters.*` |
| (belum ada) | `documents.override_snapshot` | BR-012: override snapshot pangkat/jabatan SPD butuh permission + audit |
| (belum ada) | `import.manage` | Hanya proses import yang boleh membuat `external_link` dan menandai `needs_review` (DEC-Q16, DEC-N08) |
| `employees.manage` saja | + `masterdata.manage` | Master selain pegawai (unit, jabatan, jenis surat, sifat, jenis cuti, penandatangan) |
| (belum ada) | `roles.manage`, `settings.manage` dipisah dari `users.manage` | Pemisahan tugas |
| (belum ada) | `documents.generate` (P1) | Generator surat dari template |

---

## 3. Daftar permission final

Kolom **Modul** mengisi `permissions.module` (ERD §3).

| # | Permission | Modul | Deskripsi | Tahap |
|---|---|---|---|---|
| 1 | `documents.view` | documents | Melihat daftar, detail, dashboard, pencarian arsip; mengunduh/membuka semua versi file | MVP |
| 2 | `documents.create` | documents | Membuat dokumen semua kategori (Surat Masuk, Keluar, SPD, Surat Tugas, SK/SE, Cuti) | MVP |
| 3 | `documents.update` | documents | Mengubah dokumen yang belum final; mengubah status ke draft/belum_lengkap/lengkap | MVP |
| 4 | `documents.upload` | documents | Mengunggah file / versi baru | MVP |
| 5 | `documents.export` | documents | Ekspor daftar/data dasar | MVP |
| 6 | `documents.finalize` | documents | Mengubah status ke `final`; bersama `documents.update` untuk mengubah dokumen yang sudah final | MVP |
| 7 | `documents.correct` | documents | Menandai `salah_nomor` dan mengoreksi nomor (alasan wajib) | MVP |
| 8 | `documents.cancel` | documents | Mengubah status ke `batal` (terminal; alasan wajib) | MVP |
| 9 | `documents.override_snapshot` | documents | Mengubah snapshot pangkat/golongan/jabatan pada SPD (alasan wajib) | MVP |
| 10 | `documents.delete` | documents | Soft delete dokumen berstatus `draft` | MVP |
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

Tidak dibuat di MVP: `documents.restore` (pemulihan soft delete; usulan P1), `audit.export`, permission per modul.

---

## 4. Matriks role × permission (nilai awal seeder)

Empat role dari PRD §5. ✓ = diberikan, — = tidak.

| Permission | Administrator | Operator / TU | Pimpinan | Viewer |
|---|:-:|:-:|:-:|:-:|
| `documents.view` | ✓ | ✓ | ✓ | ✓ |
| `documents.create` | ✓ | ✓ | — | — |
| `documents.update` | ✓ | ✓ | — | — |
| `documents.upload` | ✓ | ✓ | — | — |
| `documents.export` | ✓ | ✓ | ✓ | — |
| `documents.finalize` | ✓ | ✓ | — | — |
| `documents.correct` | ✓ | ✓ | — | — |
| `documents.cancel` | ✓ | ✓ | — | — |
| `documents.override_snapshot` | ✓ | ✓ | — | — |
| `documents.delete` | ✓ | ✓ | — | — |
| `dispositions.manage` | ✓ | ✓ | — | — |
| `employees.manage` | ✓ | — | — | — |
| `masterdata.manage` | ✓ | — | — | — |
| `numbering.manage` | ✓ | — | — | — |
| `import.manage` | ✓ | — | — | — |
| `users.manage` | ✓ | — | — | — |
| `roles.manage` | ✓ | — | — | — |
| `settings.manage` | ✓ | — | — | — |
| `audit.view` | ✓ | — | — | — |
| `templates.manage` (P1) | ✓ | — | — | — |
| `documents.generate` (P1) | ✓ | ✓ | — | — |

Catatan:
- Pimpinan = Viewer + ekspor (asumsi P-03). Approval tidak ada di MVP (DEC-Q20).
- Operator memegang `finalize`, `correct`, `cancel`, dan `override_snapshot` dengan alasan wajib dan audit (asumsi P-02). Karena pemetaan dapat diubah lewat UI, pembatasan nanti tidak memerlukan perubahan kode.
- User tanpa role tidak punya permission apa pun; setelah login hanya melihat halaman "tidak ada akses".
- Master data (dropdown di form) dibaca lewat `documents.view`/`documents.create`; yang membutuhkan permission `*.manage` hanya perubahannya.

---

## 5. Aturan otorisasi per aksi

### 5.1 Dokumen

| Aksi | Syarat |
|---|---|
| Daftar, detail, pencarian, dashboard | `documents.view`; dokumen soft-deleted tidak tampil |
| Unduh/buka file (lokal atau `external_link`) | `documents.view` pada dokumennya; audit `download` |
| Buat dokumen | `documents.create` |
| Ubah dokumen non-final | `documents.update` (tanpa cek pembuat; DEC-Q10) |
| Ubah dokumen final | `documents.update` **dan** `documents.finalize` (ARCHITECTURE §5.5) |
| Ubah dokumen `batal` | Tidak diizinkan (terminal) |
| Unggah file | `documents.upload`; pada dokumen final juga butuh `documents.finalize` (P-04) |
| Ekspor | `documents.export`; audit `export` (aksi baru, P-08) |
| Ubah snapshot SPD | `documents.override_snapshot` + alasan |
| Soft delete | `documents.delete` dan status `draft` (P-05). Dokumen bernomor yang tidak jadi dipakai dibatalkan, bukan dihapus |

### 5.2 Transisi status (melengkapi ARCHITECTURE §6.2)

| Transisi | Permission |
|---|---|
| draft → belum_lengkap / lengkap; belum_lengkap ↔ lengkap | `documents.update` |
| lengkap → final | `documents.finalize` (+ nomor terisi untuk Keluar/Tugas/SPD, DEC-N09) |
| lengkap atau final → salah_nomor | `documents.correct` + alasan |
| salah_nomor → lengkap | `documents.correct` |
| salah_nomor → final | `documents.correct` + `documents.finalize` (P-06) |
| status apa pun (kecuali batal) → batal | `documents.cancel` + alasan |
| dari batal | Tidak ada |

### 5.3 Modul lain

| Aksi | Syarat |
|---|---|
| Disposisi (tambah/ubah/hapus) | `dispositions.manage`; surat masuk tidak berstatus `batal` |
| CRUD pegawai | `employees.manage`; penonaktifan/soft delete, bukan hapus fisik |
| CRUD master lain | `masterdata.manage` |
| CRUD seri, kategori seri, aktifkan/nonaktifkan | `numbering.manage`; audit `config_change` |
| Jalankan import, tinjau staging, selesaikan konflik | `import.manage` |
| Akun user | `users.manage` |
| Menugaskan role ke user, mengubah role dan permission-nya | `roles.manage`; audit `permission_change` |
| Pengaturan | `settings.manage`; audit `config_change` |
| Lihat audit log | `audit.view`; hanya `viewAny`/`view`, tidak ada rute ubah atau hapus (DEC-A12) |

---

## 6. Aturan pengaman (di luar permission)

| # | Aturan | Tujuan |
|---|---|---|
| G1 | User tidak boleh menonaktifkan atau menghapus akunnya sendiri | Mencegah kunci sendiri |
| G2 | Minimal satu user aktif harus memegang `users.manage` **dan** `roles.manage`; aksi yang membuat jumlahnya nol ditolak (berbasis permission, bukan nama role) | Mencegah sistem tanpa admin |
| G3 | Menugaskan role ke user memerlukan `roles.manage`, bukan hanya `users.manage` | Mencegah eskalasi hak |
| G4 | Pemegang `roles.manage` tidak dapat memberikan permission yang tidak ia miliki sendiri ke role | Anti-eskalasi bila `roles.manage` didelegasikan |
| G5 | User `is_active = 0` tidak dapat login; sesi aktif dan cache permission dibuang saat user dinonaktifkan atau role-nya berubah | Perubahan hak berlaku segera |
| G6 | Alasan (`notes`) wajib saat: mengubah dokumen buatan user lain, `correct`, `cancel`, `override_snapshot`, mengubah dokumen final, dan mengunggah pada dokumen final (DEC-AuditEdit) | Jejak who/when/what/why |
| G7 | `external_link` hanya dibuat oleh **layanan import (CLI atau UI)**; tidak ada rute UI untuk membuatnya (DEC-Q16) | Mencegah tautan sembarang |
| G8 | `numbering_rules.code` dan `prefix` tidak dapat diubah setelah ada dokumen yang memakai seri itu; `pattern` boleh diubah dan hanya berlaku untuk nomor baru | Menjaga parsing nomor manual dan integritas data |
| G9 | Audit log tidak punya rute create/update/delete dari UI; hak `UPDATE`/`DELETE` dicabut dari user DB aplikasi (ARCHITECTURE §9.1) | Append-only (DEC-A12) |
| G10 | Tidak ada restore soft delete di MVP (P-07) | Menghindari nomor hidup kembali tanpa kontrol |

---

## 7. Policy dan Gate

Memperbarui ARCHITECTURE §5.4.

| Policy | Model | Method → permission |
|---|---|---|
| DocumentPolicy | Document | viewAny/view → `documents.view`; create → `documents.create`; update → §5.1; delete → `documents.delete` + draft; finalize → `documents.finalize`; correct → `documents.correct`; cancel → `documents.cancel`; overrideSnapshot → `documents.override_snapshot`; export → `documents.export` |
| FilePolicy | DocumentFile | view/download → DocumentPolicy::view atas dokumennya; upload → `documents.upload` (+ aturan final) |
| DispositionPolicy | Disposition | create/update/delete → `dispositions.manage` |
| EmployeePolicy | Employee | CRUD → `employees.manage`; viewAny/view → `documents.view` (untuk dropdown; NIP/NIK hanya tampil bagi pemegang `employees.manage`) |
| MasterDataPolicy | Unit, Position, LetterType, LetterNature, LeaveType, Signatory | CRUD → `masterdata.manage`; view → `documents.view` |
| NumberingRulePolicy | NumberingRule | CRUD → `numbering.manage`; aturan G8 |
| ImportPolicy | ImportBatch (staging) — P1 (UI impor; migrasi awal via CLI) | semua → `import.manage` |
| UserPolicy | User | CRUD → `users.manage`; aturan G1–G3 |
| RolePolicy | Role | CRUD dan assign → `roles.manage`; aturan G2, G4 |
| SettingPolicy | Setting | update → `settings.manage`; view → `settings.manage` |
| AuditLogPolicy | AuditLog | viewAny/view → `audit.view`; tidak ada method lain |

Penamaan: `documents.*` jamak, huruf kecil, dipisah titik (DEC-A20-auth).

---

## 8. Seeder

- `PermissionSeeder`: membuat 21 permission di §3 dengan `updateOrCreate` pada `name` (idempoten). Permission P1 boleh ikut dibuat.
- `RoleSeeder`: `administrator`, `operator`, `pimpinan`, `viewer` (+ `display_name`).
- `RolePermissionSeeder`: mengisi matriks §4 **hanya saat instalasi awal**. Seeder ulang tidak boleh menimpa perubahan yang sudah dibuat admin lewat UI; untuk permission baru, gunakan penambahan saja (`syncWithoutDetaching`).
- Akun admin pertama dibuat lewat perintah artisan, bukan seeder; kata sandi tidak disimpan di repositori.

---

## 9. Dampak ke dokumen lain

1. **ARCHITECTURE.md** §5.3 diganti daftar §3; §5.4 diganti tabel §7; §6.2 ditambah tabel §5.2; §9.2 ditambah aksi `export`.
2. **PRD** FR-002: daftar contoh permission diganti rujukan ke dokumen ini; §5 (role) dirujuk ke matriks §4.
3. **DECISION-REGISTER.md**: tambah DEC-P01 s/d DEC-P03 (lihat §10) setelah dikonfirmasi.
4. **AGENTS.md**: Peta Dokumen ditambah `docs/PERMISSION-MATRIX.md`; Source of Truth butir 3 menjadi "NUMBERING-SPEC dan PERMISSION-MATRIX".
5. **ERD.md**: tidak ada perubahan skema. Aturan G2 berbasis permission sehingga kolom `roles.is_system` tidak diperlukan.

## 10. Calon keputusan Register

| ID | Keputusan | Kategori | Status |
|---|---|---|---|
| DEC-P01 | Satu keluarga permission `documents.*` tanpa permission per modul; `letters.*` dihapus | FTD | FINAL |
| DEC-P02 | Pemetaan role awal sesuai §4; dapat diubah lewat UI | FBD | FINAL (OWNER, 6 Des 2026; P-02 dan P-03 dikonfirmasi) |
| DEC-P03 | Aturan pengaman G1–G10 | FTD | FINAL |

## 11. Asumsi dan status konfirmasi

**Dikonfirmasi eksplisit oleh owner (6 Des 2026, percakapan):** P-02, P-03, P-04, P-05. **Diterima tanpa keberatan owner:** P-01, P-06, P-07, P-08, P-09. Semua belum diverifikasi ke Kemenhaj; role dan permission dapat diubah lewat UI tanpa ubah kode.

| ID | Asumsi | Bila salah |
|---|---|---|
| P-01 | Tidak perlu permission per modul (Cuti, Surat Masuk, dst.); konsisten dengan DEC-N07 | Tambah permission per kategori; ubah Policy |
| P-02 | Operator boleh `finalize`, `correct`, `cancel`, `override_snapshot`, `delete` (draft) dengan alasan wajib | Cabut dari role Operator lewat UI; tanpa ubah kode |
| P-03 | Pimpinan = Viewer + `documents.export` | Sesuaikan matriks |
| P-04 | Mengunggah file pada dokumen final butuh `documents.finalize` | Longgarkan ke `documents.upload` saja |
| P-05 | Soft delete hanya untuk status `draft`; selebihnya `batal` | Perluas syarat status |
| P-06 | salah_nomor → final butuh `correct` + `finalize` | Cukup `correct` |
| P-07 | Tidak ada restore soft delete di MVP | Tambah `documents.restore` (P1) |
| P-08 | Ekspor dicatat di audit dengan aksi baru `export` | Tidak dicatat |
| P-09 | Empat role dari PRD tidak berubah; role tambahan dibuat admin lewat UI | Ubah seeder |

## 12. Test otorisasi yang wajib (AGENTS.md §13, prioritas 5)

1. Setiap method Policy di §7: user dengan permission lolos; tanpa permission mendapat 403.
2. IDOR: user tanpa `documents.view` mendapat 403 pada `/documents/{id}`, unduh file, dan tautan `external_link`, walau ID valid.
3. User tanpa role tidak dapat mengakses halaman apa pun selain "tidak ada akses".
4. Operator dapat mengubah dokumen buatan operator lain; `notes` wajib diisi.
5. Ubah dokumen final: `documents.update` saja ditolak; `update` + `finalize` diterima.
6. Setiap transisi §5.2 diuji dengan dan tanpa permission; transisi dari `batal` selalu ditolak.
7. `documents.delete` ditolak pada dokumen non-draft.
8. Aturan G1 s/d G4: tidak bisa menonaktifkan diri sendiri; tidak bisa membuat jumlah pemegang `users.manage` + `roles.manage` menjadi nol; `users.manage` saja tidak bisa menugaskan role; tidak bisa memberi permission yang tidak dimiliki.
9. G5: setelah user dinonaktifkan atau role berubah, request berikutnya memakai permission terbaru.
10. G7: tidak ada rute yang membuat `external_link`; **layanan import (CLI atau UI)** yang membuatnya.
11. G8: `code`/`prefix` seri yang sudah dipakai tidak dapat diubah.
12. G9: tidak ada rute ubah atau hapus audit log; AuditLogPolicy hanya `viewAny`/`view`.
13. Seeder: dijalankan dua kali tidak menduplikasi dan tidak menimpa perubahan role dari UI.
14. NIP/NIK tidak tampil bagi user tanpa `employees.manage`.

---

## Riwayat Perubahan

| Versi | Tanggal | Perubahan | Alasan |
|---|---|---|---|
| 0.1 | 6 Desember 2026 | Dibuat (draft) | Prasyarat fase Authorization; menggantikan daftar permission ARCHITECTURE §5.3 |
| 1.0 | 6 Desember 2026 | Disetujui owner: P-02, P-03, P-04, P-05 dikonfirmasi; DEC-P01 s/d DEC-P03 berstatus FINAL | Review owner |
| 1.0 (patch) | 6 Desember 2026 | Baris Dasar tanpa nomor versi | Perapian |
| 1.1 | 7 Desember 2026 | §3 `import.manage` kolom Tahap jadi "P1 (UI impor; migrasi awal via CLI)"; §7 ImportPolicy ditandai P1; §6 G7 dan §12 test #10 tambah kata "layanan import (CLI atau UI)"; Dasar tambah IMPORT-MAPPING.md | Integrasi IMPORT-MAPPING.md v1.0 |
