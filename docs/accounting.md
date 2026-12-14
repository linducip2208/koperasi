# Akuntansi (SAK EP)

- **COA** per koperasi + mapping otomatis per produk (simpanan/pinjaman/kas). Akun khusus syariah tersedia.
- **Jurnal**: semua transaksi finansial (setoran, tarikan, mutasi, pencairan, angsuran, gaji, susut, POS) auto-jurnal via `JurnalService::create()` dengan validasi `debit == kredit`, atomic (`DB::transaction`), nomor unik.
- **Immutability**: jurnal posted tidak bisa edit/hapus (model guard) — koreksi via **Reverse** (jurnal pembalik tertaut) atau Unpost (draft + audit log). Transaksi simpanan immutable (kecuali penautan jurnal); pembayaran terverifikasi nominalnya immutable.
- **Periode**: tutup buku di Periode Akuntansi (`closed`) — service menolak create/posting pada periode locked.
- **Laporan** (dari jurnal posted nyata, filter cabang + ekspor PDF/Excel): Buku Besar, Neraca Saldo, Neraca, Laba Rugi (SHU), Arus Kas, Perubahan Ekuitas, CALK, Aging piutang, Ringkasan produk, ODS Kemenkop.
- **Bunga simpanan** (konvensional): Debit Beban Bunga (5.1.2) / Kredit Simpanan + Hutang Pajak (PPh final 4(2)); idempotent per bulan.
- **Bagi hasil mudharabah**: Debit Beban Bagi Hasil (5.1.3) / Kredit Simpanan Mudharabah (2.2.1.06), idempotent per periode.
- **Ta'zir syariah**: Kredit Dana Sosial (3.6), bukan pendapatan.
- **PPAP**: `koperasi:ppap` — Debit Beban PPAP (5.1.5) / Kredit PPAP (1.1.6), berdasarkan kolektabilitas (1%/5%/15%/50%/100%).
- **Hapus buku**: Debit PPAP / Kredit Piutang; **hapus tagih** off-book (tanpa jurnal).
- **Ijarah murni/kafalah**: pencairan ke Aset Ijarah (1.2.8), bukan piutang; saldo pokok 0.
- **Zakat/infaq**: Debit Kas / Kredit Dana Zakat (2.3.1) atau Dana Infaq (2.3.2).
- **Laporan Keuangan Syariah**: menu REPORTS → Laporan Keuangan Syariah; memisahkan Dana Syirkah Temporer (simpanan mudharabah) dari kewajiban, plus ringkasan zakat/ta'zir/bagi hasil (PDF).
- **Dokumen akad signed**: tabel `pinjaman_akad_dokumen` + hash SHA-256 + unduhan privat.
- **Repair jurnal**: `koperasi:repair-jurnal-detail` melengkapi jurnal tanpa detail (data demo).
- **Simpanan Wajib** diklasifikasikan sebagai ekuitas (3.2), Simpanan Pokok (3.1).
