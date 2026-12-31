import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../layanan/api.dart';
import '../model.dart';
import '../tampilan/komponen.dart';
import '../tampilan/rangka.dart';
import '../tampilan/tema.dart';

/// Atur stok, ganti foto, dan tandai menu habis. Tambah menu dan pilihannya dilakukan lewat web.
class HalamanMenuPenjual extends StatelessWidget {
  const HalamanMenuPenjual({super.key});

  Future<void> _ubahStok(BuildContext context, Menu m, Future<void> Function() muatUlang) async {
    final isian = TextEditingController(text: m.stok?.toString() ?? '');
    final teks = await showDialog<String>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: Text('Stok ${m.nama}', style: judul),
        content: TextField(
          controller: isian,
          autofocus: true,
          keyboardType: TextInputType.number,
          decoration: const InputDecoration(labelText: 'Jumlah', helperText: 'Kosongkan kalau tidak dibatasi.'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialog), child: const Text('Batal')),
          TextButton(onPressed: () => Navigator.pop(dialog, isian.text.trim()), child: const Text('Simpan')),
        ],
      ),
    );
    if (teks == null || !context.mounted) return;
    final stok = int.tryParse(teks);
    if (teks.isNotEmpty && (stok == null || stok < 0)) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Stok harus berupa angka.')));
      return;
    }
    await jalankan(context, () => Api.aturStok(m.id, stok));
    await muatUlang();
  }

  Future<void> _gantiFoto(BuildContext context, Menu m, Future<void> Function() muatUlang) async {
    final sumber = await showModalBottomSheet<ImageSource>(
      context: context,
      builder: (lembar) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const SizedBox(height: 16),
            Text('Foto ${m.nama}', style: judul, textAlign: TextAlign.center),
            const Padding(
              padding: EdgeInsets.fromLTRB(20, 6, 20, 8),
              child: Text(
                'Foto dekat jendela, dari atas, dan makanan memenuhi layar.',
                style: redup,
                textAlign: TextAlign.center,
              ),
            ),
            ListTile(
              leading: const Icon(Icons.photo_camera_outlined),
              title: const Text('Ambil dengan kamera'),
              onTap: () => Navigator.pop(lembar, ImageSource.camera),
            ),
            ListTile(
              leading: const Icon(Icons.photo_library_outlined),
              title: const Text('Pilih dari galeri'),
              onTap: () => Navigator.pop(lembar, ImageSource.gallery),
            ),
            const SizedBox(height: 8),
          ],
        ),
      ),
    );
    if (sumber == null || !context.mounted) return;
    final berhasil = await jalankan(context, () async {
      final gambar = await ImagePicker().pickImage(source: sumber, maxWidth: 1000, maxHeight: 1000, imageQuality: 85);
      if (gambar != null) await Api.gantiFoto(m.id, gambar.path);
    });
    if (berhasil) await muatUlang();
  }

  @override
  Widget build(BuildContext context) => Pemuat<List<Menu>>(
        ambil: Api.menuSaya,
        buat: (context, menu, muatUlang) => IsiHalaman(
          children: [
            Text('Menu', style: judulBesar),
            const SizedBox(height: 4),
            const Text('Matikan sakelar kalau menu habis. Tambah atau ubah menu lewat web.', style: redup),
            const SizedBox(height: 4),
            Text('${menu.where((m) => m.fotoAsli).length} dari ${menu.length} menu sudah memakai foto asli.', style: tebal),
            const SizedBox(height: 16),
            Kisi(
              minimal: 340,
              jarak: 10,
              children: [
                for (final m in menu)
                  Kotak(
                    padding: const EdgeInsets.fromLTRB(14, 12, 8, 12),
                    child: Row(
                      children: [
                        InkWell(
                          onTap: () => _gantiFoto(context, m, muatUlang),
                          child: Column(
                            children: [
                              GambarMenu(menu: m),
                              Padding(
                                padding: const EdgeInsets.symmetric(vertical: 6),
                                child: Text('Ganti foto', style: harga.copyWith(fontSize: 13)),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(m.nama, style: judulKecil),
                              Text(rupiah(m.harga), style: harga),
                              TextButton(
                                style: TextButton.styleFrom(padding: EdgeInsets.zero),
                                onPressed: () => _ubahStok(context, m, muatUlang),
                                child: Text(m.stok == null ? 'Stok tanpa batas' : 'Stok ${m.stok}'),
                              ),
                            ],
                          ),
                        ),
                        Switch(
                          value: m.sakelar,
                          onChanged: (tersedia) async {
                            await jalankan(context, () => Api.aturTersedia(m.id, tersedia));
                            await muatUlang();
                          },
                        ),
                      ],
                    ),
                  ),
              ],
            ),
          ],
        ),
      );
}
