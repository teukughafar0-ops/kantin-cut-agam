import 'package:flutter/material.dart';

import '../layanan/keranjang.dart';
import '../model.dart';
import '../tampilan/komponen.dart';
import '../tampilan/tema.dart';

/// Tampilkan lembar untuk memilih level pedas, tambahan, dan jumlah.
Future<void> bukaPilihMenu(BuildContext context, Kios kios, Menu menu) {
  // Kalau kotak cari masih aktif, papan ketik muncul lagi setelah lembar ini ditutup dan menutupi tab Keranjang.
  FocusManager.instance.primaryFocus?.unfocus();
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    backgroundColor: Warna.latar,
    constraints: const BoxConstraints(maxWidth: 600),
    builder: (_) => _PilihMenu(kios: kios, menu: menu),
  );
}

class _PilihMenu extends StatefulWidget {
  final Kios kios;
  final Menu menu;

  const _PilihMenu({required this.kios, required this.menu});

  @override
  State<_PilihMenu> createState() => _PilihMenuState();
}

class _PilihMenuState extends State<_PilihMenu> {
  final Set<Pilihan> _dipilih = {};
  int _jumlah = 1;

  int get _harga => _dipilih.fold(widget.menu.harga, (a, p) => a + p.harga) * _jumlah;

  /// Kelompok wajib pertama yang belum dipilih.
  GrupPilihan? get _kurang =>
      widget.menu.grup.where((g) => g.wajib && !g.pilihan.any(_dipilih.contains)).firstOrNull;

  int get _sisa {
    final stok = widget.menu.stok ?? Keranjang.maksimal;
    final sisa = stok - Keranjang.saya.jumlah(widget.kios, widget.menu);
    return sisa > Keranjang.maksimal ? Keranjang.maksimal : sisa;
  }

  void _tekan(GrupPilihan g, Pilihan p) => setState(() {
        if (g.wajib) {
          _dipilih
            ..removeAll(g.pilihan)
            ..add(p);
        } else if (!_dipilih.remove(p)) {
          _dipilih.add(p);
        }
      });

  void _simpan() {
    final kunci = Keranjang.kunci(widget.menu, _dipilih);
    final lama = Keranjang.saya.jumlahKunci(widget.kios, kunci);
    Keranjang.saya.atur(widget.kios, kunci, lama + _jumlah);
    Navigator.pop(context);
  }

  @override
  Widget build(BuildContext context) {
    final m = widget.menu;
    final kurang = _kurang;
    final habis = _sisa < 1;
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Flexible(
          child: ListView(
            shrinkWrap: true,
            padding: const EdgeInsets.all(18),
            children: [
              Row(
                children: [
                  GambarMenu(menu: m),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(m.nama, style: judul.copyWith(fontSize: 26)),
                        Text(rupiah(m.harga), style: harga),
                        if (m.stok != null) Text('Tinggal ${m.stok}', style: redup),
                      ],
                    ),
                  ),
                ],
              ),
              for (final g in m.grup) ...[
                const SizedBox(height: 16),
                Kotak(
                  padding: const EdgeInsets.fromLTRB(16, 14, 8, 6),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text(g.nama, style: judulKecil),
                      Text(g.wajib ? 'Pilih satu' : 'Boleh lebih dari satu', style: redup),
                      for (final p in g.pilihan) _baris(g, p),
                    ],
                  ),
                ),
              ],
              const SizedBox(height: 16),
              Row(
                children: [
                  const Expanded(child: Text('Jumlah', style: tebal)),
                  PengaturJumlah(
                    jumlah: _jumlah,
                    nama: m.nama,
                    maksimal: habis ? 1 : _sisa,
                    ubah: (n) => setState(() => _jumlah = n < 1 ? 1 : n),
                  ),
                ],
              ),
            ],
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(18, 8, 18, 18),
          child: SizedBox(
            width: double.infinity,
            child: FilledButton(
              style: gayaEmas,
              onPressed: kurang == null && !habis ? _simpan : null,
              child: Text(
                habis
                    ? 'Stok sudah habis'
                    : (kurang != null
                        ? 'Pilih ${kurang.nama.toLowerCase()} dulu'
                        : 'Masukkan keranjang, ${rupiah(_harga)}'),
              ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _baris(GrupPilihan g, Pilihan p) {
    final aktif = _dipilih.contains(p);
    final ikon = g.wajib
        ? (aktif ? Icons.radio_button_checked : Icons.radio_button_unchecked)
        : (aktif ? Icons.check_box : Icons.check_box_outline_blank);
    return Semantics(
      checked: aktif,
      inMutuallyExclusiveGroup: g.wajib,
      child: InkWell(
        onTap: p.tersedia ? () => _tekan(g, p) : null,
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 13),
          child: Row(
            children: [
              Icon(ikon, color: p.tersedia ? Warna.zamrud : Warna.bingkai),
              const SizedBox(width: 12),
              Expanded(child: Text(p.nama, style: p.tersedia ? null : redup)),
              Text(!p.tersedia ? 'Habis' : (p.harga > 0 ? '+${rupiah(p.harga)}' : ''), style: redup),
              const SizedBox(width: 8),
            ],
          ),
        ),
      ),
    );
  }
}
