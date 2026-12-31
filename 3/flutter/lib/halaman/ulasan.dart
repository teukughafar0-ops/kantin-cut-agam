import 'package:flutter/material.dart';

import '../layanan/api.dart';
import '../model.dart';
import '../tampilan/komponen.dart';
import '../tampilan/penilaian.dart';
import '../tampilan/rangka.dart';
import '../tampilan/tema.dart';

/// Ulasan kantin. Kalau [kios] kosong, halaman ini untuk penjual dan ulasannya bisa dibalas.
class HalamanUlasan extends StatelessWidget {
  final Kios? kios;

  const HalamanUlasan({super.key, this.kios});

  Future<void> _balas(BuildContext context, Ulasan u, Future<void> Function() muatUlang) async {
    final isian = TextEditingController();
    final teks = await showDialog<String>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: Text('Balas ${u.nama}', style: judul),
        content: TextField(controller: isian, autofocus: true, maxLength: 300, minLines: 2, maxLines: 5),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialog), child: const Text('Batal')),
          TextButton(onPressed: () => Navigator.pop(dialog, isian.text.trim()), child: const Text('Kirim balasan')),
        ],
      ),
    );
    if (teks == null || teks.isEmpty || !context.mounted) return;
    await jalankan(context, () => Api.balasUlasan(u.id, teks));
    await muatUlang();
  }

  @override
  Widget build(BuildContext context) {
    final k = kios;
    return Scaffold(
      appBar: AppBar(title: const Text('Ulasan')),
      body: Pemuat<List<Ulasan>>(
        ambil: () => k == null ? Api.ulasanSaya() : Api.ulasan(k.id),
        buat: (context, ulasan, muatUlang) => IsiHalaman(
          lebar: 760,
          children: [
            if (ulasan.isEmpty)
              const Kosong(
                judulTeks: 'Belum ada ulasan',
                keterangan: 'Ulasan muncul setelah pembeli mengambil pesanan dan memberi nilai.',
              ),
            for (final u in ulasan)
              Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: Kotak(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      IsiUlasan(u),
                      if (k == null && u.balasan == null)
                        TextButton(onPressed: () => _balas(context, u, muatUlang), child: const Text('Balas')),
                    ],
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}
