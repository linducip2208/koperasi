# Koperasi Syariah

Aktif bila `operation_mode` = `syariah`/`dual` (Profil Koperasi). Mode ini sekarang **ditegakkan**, bukan sekadar label:

- Produk/akad di form menyesuaikan mode (`CalculatorFactory::optionsForMode`, `akadOptionsForMode`).
- `PinjamanService::ajukan()` menolak produk konvensional di mode syariah (dan sebaliknya), serta menolak kombinasi akad ↔ metode yang tidak konsisten (mis. murabahah + flat).

## Akad yang didukung

| Akad | Kalkulator | Perilaku |
|---|---|---|
| murabahah | `MurabahahCalculator` | Koperasi membeli aset dulu (aksi **Beli Aset**), piutang harga jual, margin ditangguhkan (2.1.4) diakui saat angsuran |
| salam | `SalamCalculator` | Koperasi bayar di muka; **serah terima barang** menyelesaikan piutang salam → persediaan (bukan pelunasan tunai) |
| istishna | `IstishnaCalculator` | Uang muka (DP, default 20%) di angsuran pertama **atau** termin per milestone (`termin_persen`/`termin_bulan`); progres produksi mengaktifkan termin otomatis |
| mudharabah, musyarakah | `MudharabahCalculator` / `MusyarakahCalculator` | Bagi hasil dari **ekspektasi pendapatan usaha** × nisbah; `nilai 0` ditolak |
| ijarah | `IjarahCalculator` | Ujrah tetap; pokok **tidak** menjadi piutang (aset ijarah) |
| ijarah_mb | `IjarahCalculator` (mb) | Sewa-beli; pokok diamortisasi |
| qardh | `QardhCalculator` | Pokok saja, tanpa margin |
| rahn | `RahnCalculator` | Pokok bullet + ujrah penitipan, wajib jaminan & LTV |
| wakalah, hawalah | `WakalahCalculator` | Pokok bullet + ujrah |
| kafalah | `KafalahCalculator` | Ujrah penjaminan, tanpa pokok |

Parameter akad diisi saat pengajuan (Pinjaman → Parameter Akad Syariah):
`ekspektasi_pendapatan_bulanan` (mudharabah/musyarakah), `ujrah_per_bulan` (ijarah/rahn/wakalah/kafalah/hawalah), `cicil_pokok`, `uang_muka_persen` (istishna).

## Bunga vs bagi hasil

- Bunga simpanan **hanya** untuk produk `akad_type = konvensional`. Produk wadiah/mudharabah tidak pernah menerima bunga.
- `koperasi:bunga-simpanan --periode=bulanan` (jadwal tiap tgl 1 untuk bulan lalu):
  menghitung sesuai `metode_bunga` (saldo harian/rata-rata/akhir), memotong PPh final 4(2) di atas Rp 240.000/bulan, dan **selalu membuat jurnal** (Beban Bunga → Simpanan + Hutang Pajak).
- Bagi hasil mudharabah: `koperasi:bagi-hasil --periode=YYYY-MM [--pool=N]`
  atau halaman **Distribusi Bagi Hasil**. Pool default = margin/ujrah syariah yang diterima pada periode. Distribusi memakai `ProfitSharingCalculator` (integer + largest remainder), dijurnal ke Beban Bagi Hasil → Simpanan Mudharabah, dan idempotent per periode.

## Ta'zir (denda) syariah

- Denda syariah **bukan pendapatan**: jurnal kredit ke **Dana Sosial (3.6)**, bukan Pendapatan Denda.
- Dihitung dari pokok terutang (bukan margin), dan dibatasi maksimal satu angsuran.
- Produk konvensional memakai `coa_denda_id` produk (fallback 4.2.1.03).

## Wadiah

- Bonus wadiah (athaya) bersifat sukarela: aksi **Bonus Wadiah** di daftar Simpanan, selalu berjurnal (Beban → Simpanan Wadiah), tidak dijadwalkan otomatis.

## DPS (Dewan Pengawas Syariah)

- Setiap pembiayaan syariah baru berstatus `dps_status = pending`; pencairan diblokir sampai DPS menyetujui.
- Aksi **Review DPS** di daftar Pinjaman (role `dps` atau super-admin): setuju/tolak + catatan.
- Penolakan DPS otomatis menolak pinjaman dan approval pending.

## Rahn (gadai)

- Pencairan rahn wajib memiliki jaminan aktif dan lolos **LTV** (`nilai_taksiran × ltv` ≥ plafon; default LTV 80%).
- Aksi **Eksekusi** pada tab Agunan: hasil jual melunasi pokok lalu margin; kelebihan masuk **Titipan Anggota (2.1.2.01)**, kekurangan tetap menjadi piutang.
- Status jaminan menjadi `dieksekusi`; pinjaman otomatis `lunas` bila hasil menutup seluruh kewajiban.

## Akad & dokumen

- Approval terakhir mengisi `tanggal_akad`; cetak dokumen lewat aksi **Kontrak PDF**.
- Template `documents/kontrak-pinjaman.blade.php` menampilkan nomor akad, jenis akad, nisbah, margin/ujrah, DP/termin istishna, persetujuan DPS, dan klausul ta'zir/dana sosial.
- **Dokumen akad bertanda tangan**: tab **Dokumen Akad (Signed)** di Pinjaman — unggah PDF, versi, tanggal/penanda tangan; file disimpan privat + **hash SHA-256** untuk integritas, diunduh lewat route ber-otorisasi.

## Laporan Keuangan Syariah

Menu **REPORTS → Laporan Keuangan Syariah** (`LaporanSyariahPage`):

- Posisi keuangan: Aset, Kewajiban, **Dana Syirkah Temporer** (simpanan mudharabah), Ekuitas + cek selisih.
- Laba rugi (margin/ujrah/bagi hasil), perubahan ekuitas, arus kas.
- Informasi syariah: margin diterima, bagi hasil dibagikan, ta'zir ke dana sosial.
- Rekap zakat/infaq/sedekah + catatan kebijakan; ekspor PDF.
- **CALK Syariah ringkas**: dasar penyusunan, kebijakan akuntansi syariah, rincian dana syirkah temporer per produk, dan pembiayaan per akad.
- Selisih neraca dihitung setelah memasukkan **SHU belum ditutup** (laba rugi kumulatif), sehingga saldo aset = kewajiban + dana syirkah + ekuitas + SHU berjalan.

## Investasi Terikat (PSAK 106)

- Menu **Investasi Terikat**: catat penyertaan investor (mudharabah muqayyadah/musyarakah), nisbah, kas, jatuh tempo.
- Jurnal penyertaan: Debit Kas → Kredit **Dana Investasi Terikat (2.4.1/2.4.2)**.
- Distribusi bagi hasil per periode: porsi investor = pool × nisbah; Debit **Beban Bagi Hasil Investasi (5.1.12)** → Kredit Kas; idempotent per periode.
- Pengembalian dana: Debit Dana Investasi Terikat → Kredit Kas; status selesai.
- Report **Investasi Terikat (PSAK 106)** menampilkan penyertaan, nisbah, bagi hasil, dan status.
- Report **Sumber & Penggunaan Dana Zakat (PSAK 109)** menampilkan saldo awal, penerimaan, penyaluran, dan saldo akhir dana zakat/infaq.

## Progres Produksi Istishna

- Aksi **Catat Progres Produksi** pada pinjaman istishna: persentase (harus naik), tanggal, keterangan.
- Progres dicatat di `istishna_progres`; termin yang cumulative persentasenya tercapai otomatis berstatus `jatuh_tempo`.
- Tab **Progres Produksi Istishna** menampilkan riwayat.

## Tanda tangan dokumen akad

- Provider dapat dipilih di **Pengaturan Sistem → Tanda Tangan / e-Meterai**:
  - `local`: HMAC-SHA256 (tanpa layanan luar).
  - `http`: endpoint PSrE/e-Meterai generik (`{payload} → {signature, reference}`; verifikasi ke `/verify`).
- Tanda tangan disimpan bersama `signature_provider` & `signature_ref`; status valid dihitung ulang terhadap hash file.
- Jika endpoint belum diatur, sistem jatuh ke provider lokal.

## Portal & API Anggota

- Portal web: menu **Syariah** menampilkan simpanan wadiah/mudharabah, akad pembiayaan (nisbah/margin, status DPS), dan riwayat bagi hasil.
- API mobile: `/api/v1/syariah/ringkasan`, `/api/v1/syariah/akad`, `/api/v1/syariah/bagi-hasil` (scope anggota pemilik token).

## Perbaikan data jurnal

- `koperasi:repair-jurnal-detail [--tenant=ID] [--dry-run]`: melengkapi header jurnal yang tidak punya baris detail (data demo lama) dengan 2 baris debit/kredit balance sesuai tipe jurnal. Idempotent; sudah dijalankan pada DB lokal (800 jurnal → 1.600 detail, debit = kredit).

## Akuntansi & risiko

- Ijarah murni/kafalah: pencairan didebit ke **Aset Ijarah (1.2.8)**, `saldo_pokok = 0` sehingga bisa lunas.
- PPAP: `koperasi:ppap --periode=YYYY-MM` (tiap tgl 1) — tarif lancar 1%, DPK 5%, kurang lancar 15%, diragukan 50%, macet 100%, jurnal Beban PPAP → PPAP.
- Hapus buku (jurnal PPAP → Piutang) dan hapus tagih (off-book) tersedia di aksi Pinjaman.
- Pelunasan dipercepat dengan diskon margin (ibra); pokok tidak didiskon.
- Zakat/infaq/sedekah/wakaf: menu **Zakat & Infaq**, jurnal Kas ↔ Dana Zakat (2.3.1) / Dana Infaq (2.3.2).
- **Kalkulator Zakat**: menu Kalkulator Zakat — zakat maal 2,5% di atas nisab (default Rp 85 juta) dan zakat fitrah (jiwa × 2,5 kg × harga beras).
- Peran **DPS** ditambahkan; widget dashboard **Menunggu Review DPS** menampilkan akad yang belum disetujui.
- Compliance Center menyertakan checklist **Syariah/DPS** otomatis saat mode syariah/dual.

## Catatan implementasi

- Murabahah: pembelian aset diposting ke Persediaan (1.1.4); saat akad, piutang harga jual didebit dan **Margin Ditangguhkan (2.1.4)** dikredit; margin direalisasi bertahap saat angsuran.
- Salam: pencairan mendebit **Piutang Salam (1.1.3.07)**; aksi **Serah Terima Salam** mereklasifikasi ke **Persediaan (1.1.4)** dan menutup pinjaman. Penjualan barang selanjutnya dicatat di modul POS/toko.
- Istishna: DP atau termin per milestone (`termin_persen`/`termin_bulan`); termin per progres produksi berbayar otomatis belum dimodelkan.
- Laporan SAK Syariah disajikan sebagai ringkasan (posisi, laba rugi, ekuitas, arus kas, dana syirkah temporer, zakat, CALK ringkas). Rincian PSAK 106 (investasi terikat) masih dapat dikembangkan.
