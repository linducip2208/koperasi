# Simpanan & Pinjaman

## Simpanan

Produk: pokok, wajib, sukarela, berjangka/deposito, khusus (+ wadiah/mudharabah syariah). Operasi via `SimpananService`: setor, tarik (cek `saldoTersedia` = saldo − blokir, di dalam row-lock), **mutasi antar rekening** (atomic + jurnal), buka rekening. Bunga bulanan (hanya konvensional, PPh final 4(2)) via `koperasi:bunga-simpanan`; bagi hasil mudharabah via `koperasi:bagi-hasil`/halaman admin; bonus wadiah manual. Blokir saldo untuk jaminan. Semua transaksi beraudit + berjurnal; tanpa hard delete.

## Pinjaman

Produk konvensional (flat/efektif/anuitas) & syariah (murabahah/mudharabah/musyarakah/ijarah/qardh/rahn/wakalah/kafalah/hawalah/salam/istishna). Alur: pengajuan → (survey/analisa) → **approval 3 level berjenjang dengan penegakan role** (AO → Manajer → Admin/Ketua) → **akad (tanggal_akad otomatis + cetak PDF)** → pencairan → aktif → angsuran (alokasi denda→margin→pokok, perlu verifikasi) → lunas / macet. Syariah: ta'zir ke dana sosial, parameter nisbah/ujrah wajib. Denda harian otomatis, kolektabilitas 5 level, restrukturisasi, auto-debet, **pelunasan dipercepat (ibra)**, **PPAP**, **hapus buku/hapus tagih**. Jadwal deterministik (integer rupiah, tested).
