import 'package:flutter/material.dart';

import '../layanan/api.dart';
import '../model.dart';
import '../tampilan/komponen.dart';
import '../tampilan/rangka.dart';
import '../tampilan/tema.dart';

/// Daftar uang pembeli yang perlu dikembalikan karena pesanannya batal setelah dibayar.
class HalamanPengembalian extends StatelessWidget {
  const HalamanPengembalian({super.key});

  Future<void> _catat(BuildContext context, Pesanan p, Future<void> Function() muatUlang) async {
    final catatan = TextEditingController();
    final cara = await showDialog<String>(
      context: context,
      builder: (dialog) => SimpleDialog(
        title: Text('Kembalikan ${rupiah(p.total)}', style: judul),
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(24, 4, 24, 12),
            child: TextField(
              controller: catatan,
              maxLength: 150,
              decoration: const InputDecoration(labelText: 'Catatan (boleh kosong)', counterText: ''),
            ),
          ),
          for (final c in {
            'tunai': 'Sudah dikembalikan tunai',
            'transfer': 'Sudah dikembalikan lewat transfer',
            if (p.statusBayar != 'lunas') 'tidak_masuk': 'Pembayaran ternyata tidak masuk',
          }.entries)
            SimpleDialogOption(
              onPressed: () => Navigator.pop(dialog, c.key),
              child: Padding(padding: const EdgeInsets.symmetric(vertical: 8), child: Text(c.value, style: tebal)),
            ),
        ],
      ),
    );
    if (cara == null || !context.mounted) return;
    if (!await tanya(context, 'Catat pengembalian ${p.antrean}? Ini tidak bisa diubah lagi.', 'Catat')) return;
    if (!context.mounted) return;
    await jalankan(context, () => Api.kembalikanUang(p.id, cara, catatan.text.trim()));
    await muatUlang();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('Pengembalian uang')),
        body: Pemuat<List<Pesanan>>(
          ambil: Api.pengembalian,
          buat: (context, pesanan, muatUlang) => IsiHalaman(
            children: [
              if (pesanan.isEmpty)
                const Kosong(
                  judulTeks: 'Tidak ada uang yang perlu dikembalikan',
                  keterangan: 'Pesanan yang batal setelah dibayar akan muncul di sini.',
                ),
              Kisi(
                minimal: 330,
                children: [
                  for (final p in pesanan)
                    Kotak(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Row(
                            children: [
                              TagAntrean(p),
                              const SizedBox(width: 12),
                              Expanded(child: Text(p.pembeli ?? '', style: judulKecil)),
                            ],
                          ),
                          const SizedBox(height: 10),
                          RincianPesanan(p),
                          const SizedBox(height: 10),
                          if (p.pengembalian == 'perlu')
                            FilledButton(
                              onPressed: () => _catat(context, p, muatUlang),
                              child: Text('Catat pengembalian ${rupiah(p.total)}'),
                            )
                          else
                            const Text('Sudah selesai', style: tebal),
                        ],
                      ),
                    ),
                ],
              ),
            ],
          ),
        ),
      );
}
