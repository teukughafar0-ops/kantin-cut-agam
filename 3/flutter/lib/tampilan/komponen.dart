import 'dart:async';

import 'package:flutter/material.dart';

import '../layanan/api.dart';
import '../model.dart';
import 'tema.dart';

/// Kotak putih untuk mengelompokkan isi.
class Kotak extends StatelessWidget {
  final Widget child;
  final EdgeInsetsGeometry padding;

  const Kotak({super.key, required this.child, this.padding = const EdgeInsets.all(16)});

  @override
  Widget build(BuildContext context) => Material(
        color: Colors.white,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: const BorderSide(color: Warna.garis),
        ),
        clipBehavior: Clip.antiAlias,
        child: Padding(padding: padding, child: child),
      );
}

/// Warna latar gambar menurut kategori menu.
Color warnaKategori(Menu m) => switch (m.kategori) {
      'minuman' => const Color(0xFF0D4654),
      'camilan' => const Color(0xFF7A350F),
      _ => Warna.zamrud,
    };

/// Gambar menu: foto kalau ada, ikon kategori kalau belum ada.
class GambarMenu extends StatelessWidget {
  final Menu menu;
  final double ukuran;

  const GambarMenu({super.key, required this.menu, this.ukuran = 72});

  @override
  Widget build(BuildContext context) {
    final ikon = Icon(
      switch (menu.kategori) {
        'minuman' => Icons.local_cafe_outlined,
        'camilan' => Icons.bakery_dining_outlined,
        _ => Icons.ramen_dining_outlined,
      },
      color: Warna.emas,
      size: 34,
    );
    final foto = menu.foto;
    return ClipRRect(
      borderRadius: BorderRadius.circular(14),
      child: Container(
        width: ukuran,
        height: ukuran,
        color: warnaKategori(menu),
        child: foto == null
            ? ikon
            : Image.network(foto, fit: BoxFit.cover, errorBuilder: (_, __, ___) => ikon),
      ),
    );
  }
}

/// Tombol kurang dan tambah.
class PengaturJumlah extends StatelessWidget {
  final int jumlah;
  final String nama;
  final ValueChanged<int> ubah;
  final int maksimal;

  const PengaturJumlah({
    super.key,
    required this.jumlah,
    required this.nama,
    required this.ubah,
    this.maksimal = 20,
  });

  @override
  Widget build(BuildContext context) => Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (jumlah > 0) ...[
            IconButton.outlined(
              style: IconButton.styleFrom(
                foregroundColor: Warna.zamrud,
                side: const BorderSide(color: Warna.zamrud, width: 1.5),
              ),
              onPressed: () => ubah(jumlah - 1),
              icon: const Icon(Icons.remove),
              tooltip: 'Kurangi $nama',
            ),
            SizedBox(width: 24, child: Text('$jumlah', textAlign: TextAlign.center, style: tebal)),
          ],
          IconButton.filled(
            style: IconButton.styleFrom(backgroundColor: Warna.zamrud, foregroundColor: Warna.emas),
            onPressed: jumlah < maksimal ? () => ubah(jumlah + 1) : null,
            icon: const Icon(Icons.add),
            tooltip: 'Tambah $nama',
          ),
        ],
      );
}

/// Nomor antrean kecil: hijau tua saat berjalan, emas saat siap.
class TagAntrean extends StatelessWidget {
  final Pesanan pesanan;

  const TagAntrean(this.pesanan, {super.key});

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
        decoration: BoxDecoration(color: warnaPapan(pesanan), borderRadius: BorderRadius.circular(10)),
        child: Text(
          pesanan.antrean,
          style: TextStyle(
            fontWeight: FontWeight.w700,
            fontSize: 20,
            height: 1,
            color: warnaTeksPapan(pesanan),
          ),
        ),
      );
}

Color warnaPapan(Pesanan p) => !p.masihJalan ? Warna.mati : (p.status == 'siap' ? Warna.emas : Warna.zamrud);

Color warnaTeksPapan(Pesanan p) =>
    !p.masihJalan ? Warna.redup : (p.status == 'siap' ? Warna.zamrudTua : Warna.emas);

/// Daftar isi pesanan beserta totalnya.
class RincianPesanan extends StatelessWidget {
  final Pesanan pesanan;

  const RincianPesanan(this.pesanan, {super.key});

  @override
  Widget build(BuildContext context) => Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          for (final i in pesanan.item) ...[
            BarisNilai('${i.jumlah} × ${i.nama}', rupiah(i.subtotal)),
            if (i.opsi != null) Text(i.opsi!, style: redup),
          ],
          const Divider(color: Warna.garis),
          if (pesanan.diskon > 0) ...[
            BarisNilai('Subtotal', rupiah(pesanan.subtotal)),
            BarisNilai('Promo ${pesanan.promo ?? ''}', '−${rupiah(pesanan.diskon)}'),
          ],
          BarisNilai('Total', rupiah(pesanan.total), gaya: tebal),
          const SizedBox(height: 4),
          Text('${pesanan.labelBayar}. ${pesanan.waktu}', style: redup),
        ],
      );
}

class BarisNilai extends StatelessWidget {
  final String kiri;
  final String kanan;
  final TextStyle? gaya;

  const BarisNilai(this.kiri, this.kanan, {super.key, this.gaya});

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 5),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(child: Text(kiri, style: gaya)),
            const SizedBox(width: 12),
            Text(kanan, style: gaya),
          ],
        ),
      );
}

class Kosong extends StatelessWidget {
  final String judulTeks;
  final String keterangan;
  final Widget? tombol;

  const Kosong({super.key, required this.judulTeks, required this.keterangan, this.tombol});

  @override
  Widget build(BuildContext context) => Kotak(
        padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 36),
        child: SizedBox(
          width: double.infinity,
          child: Column(
            children: [
              Text(judulTeks, style: judul, textAlign: TextAlign.center),
              const SizedBox(height: 8),
              Text(keterangan, style: redup, textAlign: TextAlign.center),
              if (tombol != null) ...[const SizedBox(height: 20), tombol!],
            ],
          ),
        ),
      );
}

/// Mengambil data dari server, menampilkan proses muat dan galat, lalu bisa memuat ulang berkala.
class Pemuat<T> extends StatefulWidget {
  final Future<T> Function() ambil;
  final Widget Function(BuildContext context, T data, Future<void> Function() muatUlang) buat;
  final Duration? setiap;

  const Pemuat({super.key, required this.ambil, required this.buat, this.setiap});

  @override
  State<Pemuat<T>> createState() => _PemuatState<T>();
}

class _PemuatState<T> extends State<Pemuat<T>> {
  T? _data;
  String? _galat;
  Timer? _jam;
  bool _sibuk = false;

  @override
  void initState() {
    super.initState();
    _muat();
    final setiap = widget.setiap;
    if (setiap != null) _jam = Timer.periodic(setiap, (_) => _muat(otomatis: true));
  }

  @override
  void dispose() {
    _jam?.cancel();
    super.dispose();
  }

  Future<void> _muat({bool otomatis = false}) async {
    if (otomatis && _sibuk) return;
    _sibuk = true;
    try {
      final data = await widget.ambil();
      if (mounted) {
        setState(() {
          _data = data;
          _galat = null;
        });
      }
    } on GalatApi catch (e) {
      if (mounted) setState(() => _galat = e.pesan);
    } finally {
      _sibuk = false;
    }
  }

  @override
  Widget build(BuildContext context) {
    final data = _data;
    final galat = _galat;
    if (data == null) {
      if (galat == null) return const Center(child: CircularProgressIndicator());
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Kosong(
            judulTeks: 'Data belum bisa dimuat',
            keterangan: galat,
            tombol: FilledButton(
              onPressed: () {
                setState(() => _galat = null);
                _muat();
              },
              child: const Text('Coba lagi'),
            ),
          ),
        ),
      );
    }
    return Column(
      children: [
        if (galat != null)
          Container(
            width: double.infinity,
            color: const Color(0xFFFAE3E6),
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            child: Text(galat, style: const TextStyle(color: Color(0xFF83112A), fontWeight: FontWeight.w600)),
          ),
        Expanded(
          child: RefreshIndicator(onRefresh: _muat, child: widget.buat(context, data, _muat)),
        ),
      ],
    );
  }
}

/// Jalankan perintah ke server dan tampilkan pesannya kalau gagal. Menghasilkan true kalau berhasil.
Future<bool> jalankan(BuildContext context, Future<void> Function() kerja) async {
  final papan = ScaffoldMessenger.of(context);
  try {
    await kerja();
    return true;
  } on GalatApi catch (e) {
    papan
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(content: Text(e.pesan)));
    return false;
  }
}

Future<bool> tanya(BuildContext context, String pertanyaan, String jawabanYa) async {
  final ya = await showDialog<bool>(
    context: context,
    builder: (dialog) => AlertDialog(
      content: Text(pertanyaan),
      actions: [
        TextButton(onPressed: () => Navigator.pop(dialog, false), child: const Text('Tidak')),
        TextButton(onPressed: () => Navigator.pop(dialog, true), child: Text(jawabanYa)),
      ],
    ),
  );
  return ya ?? false;
}
