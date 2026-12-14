# Progress Log

## 2026-12-14 — Landing Page Premium Sesuai Mockup

- Landing `/` dirombak mengikuti mockup premium enterprise SaaS: hero + dashboard, quick strip, fitur unggulan, band konvensional/syariah, showcase, akuntansi, keamanan, langkah instalasi, harga, FAQ, CTA, footer.
- Visual memakai **screenshot aplikasi asli** (`public/marketing/screens/02-dashboard`, `05-simpanan`, `07-pinjaman`, `12-jurnal`, `16-laporan-keuangan`) — bukan mockup dashboard ilustratif.
- Navigasi mobile, tab showcase (Dashboard/Simpanan/Pinjaman/Laporan), accordion FAQ, dan reveal-on-scroll berfungsi.
- Build aset Vite dijalankan ulang; landing test diperluas (section utama + file screenshot) — total **163 test / 664 assertion** hijau.

## 2026-12-14 — Sesi Kepatuhan Syariah & Perbaikan Mesin Finansial

- **Bunga simpanan**: hanya produk konvensional, selalu berjurnal (beban → simpanan/pajak), PPh final 4(2) dipotong, idempotent; jadwal harian diganti bulanan (menghindari double-post).
- **Bagi hasil mudharabah**: `BagiHasilService` + command `koperasi:bagi-hasil` + halaman Filament; memakai `ProfitSharingCalculator` (sebelumnya tidak terpakai), jurnal 5.1.3 → 2.2.1.06, idempotent per periode.
- **Ta'zir syariah** masuk Dana Sosial (3.6), dasar pokok terutang + cap satu angsuran; `coa_denda_id` produk dipakai untuk konvensional.
- **Akad syariah**: parameter `ekspektasi_pendapatan_bulanan`/`ujrah_per_bulan`/`cicil_pokok` disimpan di `meta` dan dipakai saat regenerasi jadwal; mudharabah/musyarakah tidak lagi bermargin 0; kalkulator Rahn/Wakalah/Kafalah ditambahkan.
- **Ijarah murni/kafalah**: tidak lagi menyisakan piutang menggantung (debit Aset Ijarah 1.2.8, saldo pokok 0).
- **Kontrak/akad PDF** diperbaiki (nomor akad, akad_type, angsuran, nisbah, klausul ta'zir/dana sosial); `tanggal_akad` diisi saat approval final.
- **Mode operasi ditegakkan** (form + validasi service) dan akad↔metode divalidasi.
- **PPAP** (`koperasi:ppap`, jadwal bulanan), **hapus buku/hapus tagih**, **pelunasan dipercepat/ibra**.
- **Zakat & Infaq** (tabel, model, service, Filament resource, COA 2.3.1/2.3.2), role **DPS**.
- **DPS sign-off**: kolom `dps_status/dps_user_id/dps_at/dps_catatan`, aksi Review DPS, pencairan syariah diblokir sampai disetujui.
- **Salam/Istishna**: kalkulator khusus (Salam bullet akhir tenor; Istishna DP + cicilan), migrasi metode produk lama.
- **Rahn**: validasi jaminan + LTV saat pencairan, aksi eksekusi agunan dengan jurnal ke titipan anggota.
- **Laporan Keuangan Syariah**: `LaporanSyariahService` + halaman Filament + PDF (dana syirkah temporer, laba rugi, ekuitas, arus kas, zakat); selisih neraca memperhitungkan SHU kumulatif.
- **Istishna termin**: pola DP atau termin per milestone (`termin_persen`/`termin_bulan`), tanggal jatuh tempo mengikuti bulan termin.
- **Dokumen akad signed**: tabel `pinjaman_akad_dokumen` + relasi manager + hash SHA-256 + route unduh privat.
- **Repair jurnal**: `koperasi:repair-jurnal-detail` — 800 jurnal demo dilengkapi 1.600 detail (debit = kredit), laporan live kembali berisi.
- **Kalkulator Zakat** (maal/fitrah), widget **Menunggu Review DPS**, checklist Syariah di Compliance Center.
- **Salam serah terima**: COA Piutang Salam 1.1.3.07, aksi Serah Terima Salam (piutang → persediaan) + test.
- **Murabahah**: aksi Beli Aset (Persediaan → Kas), pencairan mencatat piutang harga jual + **Margin Ditangguhkan 2.1.4**, realisasi margin per angsuran + test.
- **Konsolidasi Cabang**: report 33 (anggota, simpanan, outstanding, pendapatan, beban, SHU per cabang) + chart.
- **CALK Syariah**: dasar/kebijakan, rincian dana syirkah per produk, pembiayaan per akad.
- **PSAK 106 Investasi Terikat**: tabel penyertaan & bagi hasil, service + Filament + report; COA 2.4.1/2.4.2 + 5.1.12.
- **Tanda tangan akad**: HMAC-SHA256 lokal + status valid/tidak valid di relation manager.
- **PSAK 109**: report `zakat-dana` (saldo awal, penerimaan, penyaluran, saldo akhir zakat/infaq).
- **Istishna progres produksi**: tabel `istishna_progres`, aksi Catat Progres; termin otomatis menjadi `jatuh_tempo`.
- **Signature provider**: lokal HMAC atau HTTP PSrE via Pengaturan; `signature_provider`/`signature_ref` disimpan.
- **Portal Syariah**: menu portal + API `/api/v1/syariah/*`.
- **Rate snapshot**: jadwal memakai rate pinjaman saat akad (bukan rate produk yang berubah).
- Test baru: total **163 test / 656 assertion** hijau.
- Simpanan Wajib dipetakan ke ekuitas 3.2 (seeder + migration data fix); COA Aset Ijarah & dana sosial ditambahkan.
- Label bunga produk diperbaiki menjadi **% per tahun** (kalkulator memang tahunan); seeder konvensional 18/24/21,6%.
- Test baru `SyariahComplianceTest` (15 test) + unit kalkulator Salam/Istishna: total **152 test / 597 assertion** hijau.
## 2026-10-31 — Sesi Valuasi 100/100: fix SeedDemoData + Pint bersih

- Fix parse error `SeedDemoData.php:580-584` (duplikat `}` + flush ganda jurnal) → `php -l` OK
- `php vendor/bin/pint` auto-fix seluruh codebase → `pint --test` PASSED
- Verifikasi: Test 135 OK (535 assertion), `reports:health` 33/33 OK, grep TODO/Coming Soon/CDN/href="#" = NOL
- Valuasi per modul Rp 662 jt replacement-cost (26 modul, ~336 fitur)

## 2026-10-07 — Sesi Smoke-hijau: view demo + feed order + SEO regression

- `demo/index.blade.php` dibuat (direktori kosong → /demo 500); tanpa password di tabel akun
- Route `blog/feed.xml` dipindah sebelum `{slug}` (sebelumnya tertangkap 404)
- Slug SEO invalid → 404 proper (bukan 500); `PublicPagesTest` permanen (valid 200 + invalid 404)
- Smoke: 111/120, sisa 9 = 404 by-design + placeholder tester; 500 = NOL
- Test 135 OK (535 assertion)

---

- AssetService::lepas (jurnal laba/rugi + aksi Lepas); Anggaran workflow draft→approved→closed (laporan hanya approved)
- AuditFinding close/reopen; Pint file baru; Test 133 OK (528 assertion)

---

## 2026-10-07 — Sesi Penuntasan II: SHU payout, penjamin, locale, AI settings

- SHU `bagikan()`: kredit sukarela + jurnal ringkas/chunk + idempotent + kunci status; aksi Setujui/Bagikan di resource
- Approval calon anggota diperbaiki (status calon, bukan kategori); filter + badge + Today's Actions
- Penjamin di agunan; locale session via settings + middleware; AI provider via settings + section Pengaturan
- Test 129 OK (519 assertion)

---

- Ledger single-query + cache + flush (neraca/LR 1 query; budget 12 query); whereDate/driver-safe; DATEDIFF → PHP
- AI Generic HTTP (endpoint/model/key via settings) + fallback lokal; AiInsight tetap berlabel
- i18n nav 24 halaman (`HasTranslatedNav` + id/en), Tabler theme layer resmi Filament
- Penjamin di agunan (migrasi + relation manager); SHU snapshot+lock; idempotency offline-ready
- Installer: fix fatal `$this->middleware()` → guard (test 2/2); verifikasi QR publik; API transaksi/notifikasi
- Pint: file baru bersih; Test 127 OK (512 assertion)

---

- Executive Dashboard: Today's Actions (approval pending, jatuh tempo hari ini, dokumen expiring, temuan critical, lisensi)
- Verifikasi kartu publik (`/portal/verifikasi`, signed + throttle + masking) + tautan di kartu
- API: `/api/v1/transaksi` (paginasi, milik sendiri) + `/api/v1/notifikasi` di v1 & legacy
- Idempotency offline-ready: kolom unik + `device_id` di simpanan/pinjaman pembayaran; service + portal + PPOB/webhook dukung; docs API
- SHU: snapshot di `meta` + kunci hitung-ulang bila disetujui/distribusi
- DATEDIFF → PHP diffInDays (driver-safe); Credit Scoring UI; Procurement terima-barang; en.json +15 keys
- Test 125 OK (FinalHardeningTest 6 baru)

---

### Navigasi
- Grup Filament baru: DASHBOARD, OPERASIONAL, ACCOUNTING, REPORTS, OPERATIONS, GOVERNANCE, SYSTEM (ganti 73 resource/page, permission-aware tetap)

### Kredit & koleksi
- Simulasi Pinjaman (semua kalkulator, jadwal integer), CreditScoringService (8 faktor, configurable, tested)
- Collection Center: bucket 1–7…180+, assign kolektor, follow-up + PTP + bukti, WA reminder, performa; migrasi `kolektor_id` + `collection_followups`

### Workflow & approval & pengadaan
- WorkflowService generik (transisi + izin + audit); Approval Center (pinjaman/pembayaran/pengadaan/calon anggota); Procurement + resource + nomor PR

### Dokumen, OCR, audit, compliance
- MemberDocument + resource (upload aman, random filename, versi, expiry, unduh via controller privat); DocumentController::memberDoc (IDOR + traversal guard)
- OCR abstraction (interface + manual + propose-tanpa-timpa); AuditFinding + resource; Compliance checklist (settings)

### Akuntansi & laporan baru
- Year-End Closing wizard (checklist + job + lock tahun); Buku: kas-forecast, anggaran-realisasi, valuasi persediaan (registry 33)
- Portal statement PDF + tombol unduh; API notifikasi anggota

### Quality, fraud, search, notif, webhook
- Data Quality (8 cek: NIK ganda, jurnal bocor, …); Fraud rule-based (besar/malam/duplikat/reversal, driver-aware); Universal Search (permission-aware); Notification Center (activity); Webhook Center (status + replay)
- Fix driver: whereDate, DATEDIFF/julianday, HOUR/strftime; seed jurnal balance; index hotpath

### Dead-UI & CDN
- href="#"/Coming Soon dibersihkan (semua beraksi nyata); grep CDN views/js/css = NOL

### Test
- 119 OK (458 assertion): CollectionWorkflowTest 6 + ReportCenterTest 12 + suite lama; `reports:health` 33/33 OK

---

### Arsitektur
- `CooperativeContext` — ganti semua `Tenant::find(1)` (8 titik) + view-share
- `app/Reports/`: ReportDefinition/Filter/Result/Registry(30)/Runner(audit)/Exporter(CSV stream/Excel/PDF)/Archiver(checksum)/CustomReportRunner(whitelist)
- `ReportPermissionSeeder` (aman rerun), `ReportArchive/SavedReport/ScheduledReport/CustomReport/ImportBatch` + migrasi
- Filament: ReportCenter (search/favorit/recent), ReportViewer (filter dinamis + chips + chart + export), ExecutiveDashboard (9 KPI + periode), Member360, ExportCenter, ReportArchive, ScheduledReports, CustomBuilder, AiInsight
- API `/api/v1/reports*` + legacy alias; commands `reports:list|health|generate|scheduled` (scheduler 06:30)
- Import Center: engine CSV/XLSX (delimiter/BOM/ID-number/date), preview valid/invalid/duplikat + Error CSV, atomic 500/batch + jurnal penyeimbang, queue >1000 (`ProcessImport`), template per tipe
- ProfitSharingCalculator (integer + largest-remainder + snapshot) + AiManager (interface + local-heuristic + sanitasi + label)
- Portal: statement PDF + tombol unduh di transaksi
- Tabler lokal (@tabler/core + chart.js via npm), `koperasi.css` design system (tema koperasi), portal pakai tabler-app, admin dapat kop-* — 0 CDN di views
- Fix nyata: groupSaldo roll-up akun anak; whereDate tahan-driver (sqlite artifact); SeedDemoData jurnal kini balance berbaris; NIK unique; index hotpath; SecurityHeaders; installer/license bypass RequirePair; CSRF-except webhook
- Portal statement PDF; error pages; i18n id/en reports; docs reports/import-export/syariah; README produk
- Test: 113 OK (444 assertion) termasuk ReportCenterTest 12 (neraca balance, profit sharing, import, archive immutable, custom whitelist, AI sanitize, API auth)

---

### SAK EP (baru)
- `LaporanKeuanganService::perubahanEkuitas()` + `::calk()` — SAK EP koperasi
- Route `/laporan/perubahan-ekuitas`, `/laporan/calk` (+ Excel), kartu baru di page admin
- View PDF `laporan/perubahan-ekuitas.blade.php`, `laporan/calk.blade.php`

### E-RAT (baru)
- Model `RatKehadiran` + `Rat::refreshQuorum()` (arsip selesai dipertahankan, live dari baris hadir)
- `RatController`: QR check-in `/rat/{id}/checkin` + Buku Tahunan `/rat/{id}/buku-tahunan` (SAK EP + SHU + voting + hadir)
- `RatVotingResource` admin (dulu stub kosong) + aksi QR & Buku Tahunan di `RatResource`
- Portal voting diperketat: periode, opsi valid, anggota aktif, anti-double
- Command `koperasi:rat-sync-quorum` (100 RAT disinkron) + `RatVotingSeeder` (2 voting contoh)

### Stabilisasi operasional
- Denda: `GenerateDenda` → delegasi ke `PinjamanService::hitungDendaHarian` (single source) + dukung `denda_flat_per_hari`
- Schedule: tambah `koperasi:update-kolektabilitas` daily 01:30 (sebelumnya belum terjadwal)
- Test baru `tests/Feature/SakEpRatTest.php` (5 test) — full suite: **88 test, 383 assertion, OK**

---

## 2026-04-27 — Sesi Inisial: Build Lengkap All Phases

### Sesi 1: Foundation (Fase 0–2 core)
- Init Laravel 12 + Filament 3.3.50 + 7 package wajib
- 11 migrasi → 50+ tabel, 33 model, 8 seeders (89 COA + 6 produk simpanan + 9 produk pinjaman + 8 roles + 150 permissions)
- License system terintegrasi `whitelabel.co.id` (validate, activate, revoke, version-check + offline checksum HMAC)
- Multi-tenant ready: trait `BelongsToTenant` + `CurrentTenant` + middleware resolver
- 9 calculator (3 konvensional + 6 syariah) + factory pattern — diverify via tinker
- 3 service utama (PinjamanService, SimpananService, JurnalService) dengan auto-jurnal
- 19 Filament resource + Dashboard widget (NPL, total simpanan, pinjaman aktif)
- Portal Anggota web + API Sanctum (mobile-ready)
- 3 console command + scheduler harian/bulanan

### Sesi 2: Enhancement (lanjutan)
- ✅ Customize 13 Filament resource: ProdukSimpanan, ProdukPinjaman, Coa, Kas, Tenant, User, Tagihan, Karyawan, Asset, Rat, TokoBarang, Jurnal — semua tab Indonesia + filter + actions
- ✅ Laporan Keuangan PDF: Service `LaporanKeuanganService` + 3 blade template (Neraca, Laba/Rugi, Arus Kas) via DomPDF, plus Filament page `LaporanKeuangan`
- ✅ 6 Relation Manager: Anggota → AhliWaris/Simpanan/Pinjaman, Pinjaman → Jadwal/Pembayaran, Simpanan → Transaksi
- ✅ WhatsApp Gateway (Fonnte + WAblas) + NotifikasiService (reminder angsuran, konfirmasi setoran, approval pinjaman)
- ✅ Console command `koperasi:reminder-angsuran --days=N` + schedule H-3 & H-1
- ✅ Filament Setting page `Pengaturan Sistem` (WA gateway + persen SHU + POS settings)
- ✅ Landing page SEO lengkap di `/` — meta title/description/keywords, OpenGraph, Twitter Card, 3 schema.org JSON-LD (SoftwareApplication, Organization, FAQPage), 18 fitur showcase, 3 paket harga, 6 FAQ accordion, floating WhatsApp, **CTA WA: 0812-9605-2010**
- ✅ Sitemap.xml dinamis + robots.txt dengan disallow admin/portal/activation/api

### Verified Live
| Endpoint | Status | Size |
|---|---|---|
| `/` (Landing SEO) | ✅ HTTP 200 | 36 KB |
| `/sitemap.xml` | ✅ HTTP 200 | 1 KB |
| `/robots.txt` | ✅ HTTP 200 | 138 B |
| `/admin/login` (Filament) | ✅ HTTP 200 | 43 KB |
| `/portal/login` | ✅ HTTP 200 | 2 KB |

### Stats Final

| Kategori | Jumlah |
|---|---|
| Migrasi | 11 file (50+ tabel) |
| Model Eloquent | 33 |
| Filament Resource | 19 + 6 Relation Manager + 2 Page Custom |
| Domain Service | 6 (Pinjaman, Simpanan, Jurnal, SHU, LaporanKeuangan, NotifikasiWA) |
| Calculator | 9 (Flat, Efektif, Anuitas, Murabahah, Mudharabah, Musyarakah, Ijarah, IjarahMB, Qardh) |
| Console Command | 4 (kolektabilitas, denda, susut aset, reminder angsuran) |
| Scheduled Job | 6 (daily kolektabilitas + denda + 2x reminder, monthly susut, daily backup) |
| Routes | API 4 + Web 9 + Filament admin (40+) |
| Default Data | 89 COA, 6 produk simpanan, 9 produk pinjaman, 8 roles, 150 permissions, 2 kas, 1 tenant, 1 admin |

### Cara Akses

```
Landing (publik):     http://localhost:8000/
Admin Panel:          http://localhost:8000/admin
                      Login: admin@koperasi.local / admin123
Portal Anggota:       http://localhost:8000/portal/login
Aktivasi Lisensi:     http://localhost:8000/activation
Laporan Keuangan PDF: http://localhost:8000/admin → Laporan → Laporan Keuangan
SEO:                  /sitemap.xml, /robots.txt
API Mobile (Sanctum): POST /api/login, GET /api/me, /simpanan, /pinjaman
```

### Kontak Sales (di Landing)
WhatsApp: **0812-9605-2010** (auto-link via wa.me)

### Dokumentasi
- `PROJECT.md` — Vision & scope
- `FEATURES.md` — 336 fitur dengan checklist
- `ROADMAP.md` — Progress per fase
- `ARCHITECTURE.md` — Tech decisions
- `LICENSE_API.md` — Spec API lisensi
- `PROGRESS.md` — File ini
