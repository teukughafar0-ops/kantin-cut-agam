import 'package:flutter/material.dart';

import '../layanan/keranjang.dart';
import '../model.dart';
import '../tampilan/komponen.dart';
import '../tampilan/penilaian.dart';
import '../tampilan/tema.dart';
import 'pilih_menu.dart';

/// Satu menu dengan foto, harga, hati, dan tombol pesan. Dipakai di daftar menu dan favorit.
class BarisMenu extends StatelessWidget {
  final Kios kios;
  final Menu menu;

  final bool terlaris;

  const BarisMenu({super.key, required this.kios, required this.menu, this.terlaris = false});

  @override
  Widget build(BuildContext context) => Kotak(
        padding: const EdgeInsets.fromLTRB(12, 5, 6, 5),
        child: Row(
          children: [
            Expanded(
              child: Opacity(
                opacity: menu.tersedia && kios.buka ? 1 : 0.55,
                child: Row(
                  children: [
                    InkWell(
                      borderRadius: BorderRadius.circular(14),
                      onTap: menu.foto == null ? null : () => _lihatFoto(context),
                      child: Semantics(
                        button: menu.foto != null,
                        label: 'Lihat foto ${menu.nama}',
                        child: GambarMenu(menu: menu, ukuran: 84),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(child: _keterangan()),
                  ],
                ),
              ),
            ),
            Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [TombolHati(menu), _pesan(context)],
            ),
          ],
        ),
      );

  void _lihatFoto(BuildContext context) {
    FocusManager.instance.primaryFocus?.unfocus();
    showDialog<void>(
        context: context,
        builder: (dialog) => Dialog(
          clipBehavior: Clip.antiAlias,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 420),
            child: SingleChildScrollView(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  AspectRatio(
                    aspectRatio: 1,
                    child: Image.network(
                      menu.foto!,
                      fit: BoxFit.cover,
                      errorBuilder: (_, __, ___) => const Center(child: Text('Foto belum bisa dimuat', style: redup)),
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(20, 16, 20, 16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text(menu.nama, style: judul),
                        if (menu.deskripsi != null) Text(menu.deskripsi!, style: redup),
                        Text(rupiah(menu.harga), style: harga),
                        const SizedBox(height: 14),
                        OutlinedButton(onPressed: () => Navigator.pop(dialog), child: const Text('Tutup')),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      );
  }

  Widget _keterangan() {
    final stok = menu.stok;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(menu.nama, style: judulKecil),
        if (menu.deskripsi != null) Text(menu.deskripsi!, style: redup, maxLines: 2, overflow: TextOverflow.ellipsis),
        Wrap(
          spacing: 8,
          crossAxisAlignment: WrapCrossAlignment.center,
          children: [
            Text(rupiah(menu.harga), style: harga),
            if (stok != null && stok > 0 && stok <= 5)
              Text('Tinggal $stok', style: const TextStyle(color: Warna.merah, fontWeight: FontWeight.w700, fontSize: 14))
            else if (terlaris)
              const Text('Terlaris', style: TextStyle(color: Warna.emasTua, fontWeight: FontWeight.w600, fontSize: 13)),
          ],
        ),
      ],
    );
  }

  Widget _pesan(BuildContext context) {
    if (!kios.buka || !menu.tersedia) {
      return Padding(
        padding: const EdgeInsets.all(12),
        child: Text(kios.buka ? 'Habis' : 'Tutup', style: tebal),
      );
    }
    return ListenableBuilder(
      listenable: Keranjang.saya,
      builder: (context, _) {
        final jumlah = Keranjang.saya.jumlah(kios, menu);
        if (menu.grup.isNotEmpty) {
          return Padding(
            padding: const EdgeInsets.only(right: 8),
            child: OutlinedButton(
              style: OutlinedButton.styleFrom(
                minimumSize: const Size(64, 44),
                padding: const EdgeInsets.symmetric(horizontal: 14),
              ),
              onPressed: () => bukaPilihMenu(context, kios, menu),
              child: Text(jumlah == 0 ? 'Pilih' : 'Pilih ($jumlah)'),
            ),
          );
        }
        return PengaturJumlah(
          jumlah: jumlah,
          nama: menu.nama,
          maksimal: menu.stok ?? Keranjang.maksimal,
          ubah: (n) => Keranjang.saya.atur(kios, Keranjang.kunci(menu), n),
        );
      },
    );
  }
}
