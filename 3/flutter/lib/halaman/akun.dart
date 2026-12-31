import 'package:flutter/material.dart';

import '../layanan/api.dart';
import '../layanan/sesi.dart';
import '../model.dart';
import '../tampilan/komponen.dart';
import '../tampilan/rangka.dart';
import '../tampilan/tema.dart';
import 'ganti_sandi.dart';

/// Akun mahasiswa: data diri, ringkasan belanja, ubah nama, dan kata sandi.
class HalamanAkun extends StatelessWidget {
  const HalamanAkun({super.key});

  Future<void> _ubahNama(BuildContext context, Future<void> Function() muatUlang) async {
    final isian = TextEditingController(text: Sesi.saya.pengguna?.nama ?? '');
    final nama = await showDialog<String>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: Text('Ubah nama', style: judul),
        content: TextField(
          controller: isian,
          autofocus: true,
          maxLength: 100,
          textCapitalization: TextCapitalization.words,
          decoration: const InputDecoration(
            labelText: 'Nama lengkap',
            helperText: 'Dilihat penjual saat kamu mengambil pesanan.',
            helperMaxLines: 2,
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialog), child: const Text('Batal')),
          TextButton(onPressed: () => Navigator.pop(dialog, isian.text.trim()), child: const Text('Simpan')),
        ],
      ),
    );
    if (nama == null || nama.isEmpty || !context.mounted) return;
    final berhasil = await jalankan(context, () async => Sesi.saya.perbarui(await Api.ubahNama(nama)));
    if (berhasil) await muatUlang();
  }

  @override
  Widget build(BuildContext context) => Pemuat<RingkasAkun>(
        ambil: Api.ringkasAkun,
        buat: (context, r, muatUlang) {
          final p = Sesi.saya.pengguna;
          final nama = p?.nama ?? '';
          return IsiHalaman(
            lebar: 560,
            children: [
              Text('Akun', style: judulBesar),
              const SizedBox(height: 16),
              Kotak(
                child: Row(
                  children: [
                    CircleAvatar(
                      radius: 32,
                      backgroundColor: Warna.zamrud,
                      child: Text(
                        nama.isEmpty ? '' : nama.substring(0, 1).toUpperCase(),
                        style: judulBesar.copyWith(color: Warna.emas),
                      ),
                    ),
                    const SizedBox(width: 16),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(nama, style: judul),
                          if (p?.nim != null) Text('NIM ${p!.nim}', style: redup),
                          Text(p?.email ?? '', style: redup),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              Kotak(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text('Ringkasan', style: judul),
                    const SizedBox(height: 6),
                    if (r.pesanan == 0)
                      const Text('Belum ada pesanan yang selesai.', style: redup)
                    else ...[
                      BarisNilai('Pesanan selesai', '${r.pesanan}'),
                      BarisNilai('Total belanja', rupiah(r.belanja)),
                      if (r.hemat > 0) BarisNilai('Hemat dari promo', rupiah(r.hemat)),
                      if (r.andalan != null) BarisNilai('Paling sering dipesan', r.andalan!),
                    ],
                  ],
                ),
              ),
              const SizedBox(height: 16),
              OutlinedButton(onPressed: () => _ubahNama(context, muatUlang), child: const Text('Ubah nama')),
              const SizedBox(height: 10),
              OutlinedButton(
                onPressed: () => Navigator.push(
                  context,
                  MaterialPageRoute<void>(builder: (_) => const HalamanGantiSandi()),
                ),
                child: const Text('Ganti kata sandi'),
              ),
              const SizedBox(height: 10),
              const OutlinedButton(onPressed: Api.keluar, child: Text('Keluar')),
            ],
          );
        },
      );
}
