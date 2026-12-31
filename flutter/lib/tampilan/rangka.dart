import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'tema.dart';

typedef Tujuan = ({IconData ikon, String label, int lencana});

/// Kerangka halaman utama: menu di bawah untuk HP, di samping untuk tablet dan layar lebar.
class Rangka extends StatelessWidget {
  final int tab;
  final ValueChanged<int> pindah;
  final List<Tujuan> tujuan;
  final Widget isi;

  const Rangka({super.key, required this.tab, required this.pindah, required this.tujuan, required this.isi});

  static const _pudar = Color(0xFFA9C0B6);

  Widget _ikon(Tujuan t, Color warna) => Badge(
        isLabelVisible: t.lencana > 0,
        backgroundColor: Warna.emas,
        textColor: Warna.zamrudTua,
        label: Text('${t.lencana}'),
        child: Icon(t.ikon, color: warna),
      );

  @override
  Widget build(BuildContext context) {
    final lebar = MediaQuery.sizeOf(context).width >= 840;
    final halaman = ColoredBox(color: Warna.latar, child: isi);

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: Scaffold(
        backgroundColor: Warna.zamrudTua,
        body: SafeArea(
          child: !lebar
              ? halaman
              : Row(
                  children: [
                    NavigationRail(
                      backgroundColor: Warna.zamrudTua,
                      indicatorColor: Warna.zamrud,
                      selectedIndex: tab,
                      onDestinationSelected: pindah,
                      labelType: NavigationRailLabelType.all,
                      minWidth: 96,
                      selectedLabelTextStyle: const TextStyle(color: Warna.emas, fontWeight: FontWeight.w700),
                      unselectedLabelTextStyle: const TextStyle(color: _pudar, fontWeight: FontWeight.w600),
                      leading: const Padding(padding: EdgeInsets.symmetric(vertical: 16), child: Lambang(ukuran: 48)),
                      destinations: [
                        for (final t in tujuan)
                          NavigationRailDestination(
                            icon: _ikon(t, _pudar),
                            selectedIcon: _ikon(t, Warna.emas),
                            label: Text(t.label),
                          ),
                      ],
                    ),
                    Container(width: 2, color: Warna.emas),
                    Expanded(child: halaman),
                  ],
                ),
        ),
        bottomNavigationBar: lebar
            ? null
            : NavigationBarTheme(
                data: NavigationBarThemeData(
                  labelTextStyle: WidgetStateProperty.resolveWith(
                    (keadaan) => TextStyle(
                      fontFamily: 'Figtree',
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: keadaan.contains(WidgetState.selected) ? Warna.emas : _pudar,
                    ),
                  ),
                ),
                child: NavigationBar(
                  backgroundColor: Warna.zamrudTua,
                  indicatorColor: Warna.zamrud,
                  surfaceTintColor: Colors.transparent,
                  selectedIndex: tab,
                  onDestinationSelected: pindah,
                  destinations: [
                    for (final t in tujuan)
                      NavigationDestination(
                        icon: _ikon(t, _pudar),
                        selectedIcon: _ikon(t, Warna.emas),
                        label: t.label,
                      ),
                  ],
                ),
              ),
      ),
    );
  }
}

/// Isi halaman yang bisa digulir. Di layar lebar, isinya dibatasi supaya tetap nyaman dibaca.
class IsiHalaman extends StatelessWidget {
  final List<Widget> children;
  final Widget? sampul;
  final double lebar;

  const IsiHalaman({super.key, required this.children, this.sampul, this.lebar = 1120});

  @override
  Widget build(BuildContext context) => LayoutBuilder(
        builder: (context, batas) {
          final sisa = (batas.maxWidth - lebar) / 2;
          final tepi = sisa > 18 ? sisa : 18.0;
          return ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: EdgeInsets.zero,
            children: [
              if (sampul != null) sampul!,
              Padding(
                padding: EdgeInsets.fromLTRB(tepi, 22, tepi, 28),
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: children),
              ),
            ],
          );
        },
      );
}

/// Seperti [IsiHalaman], dengan satu baris yang tetap menempel di atas saat halaman digulir.
class IsiMenempel extends StatelessWidget {
  final Widget sampul;
  final List<Widget> atas;
  final Widget lekat;
  final double tinggiLekat;
  final List<Widget> children;

  const IsiMenempel({
    super.key,
    required this.sampul,
    required this.atas,
    required this.lekat,
    required this.tinggiLekat,
    required this.children,
  });

  @override
  Widget build(BuildContext context) => LayoutBuilder(
        builder: (context, batas) {
          final sisa = (batas.maxWidth - 1120) / 2;
          final tepi = sisa > 18 ? sisa : 18.0;
          return CustomScrollView(
            physics: const AlwaysScrollableScrollPhysics(),
            slivers: [
              SliverToBoxAdapter(child: sampul),
              if (atas.isNotEmpty)
                SliverPadding(
                  padding: EdgeInsets.fromLTRB(tepi, 16, tepi, 4),
                  sliver: SliverToBoxAdapter(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: atas),
                  ),
                ),
              SliverPersistentHeader(
                pinned: true,
                delegate: _Lekat(
                  tinggi: tinggiLekat,
                  child: Container(
                    decoration: const BoxDecoration(
                      color: Warna.latar,
                      border: Border(bottom: BorderSide(color: Warna.garis)),
                    ),
                    padding: EdgeInsets.symmetric(horizontal: tepi, vertical: 8),
                    alignment: Alignment.centerLeft,
                    child: lekat,
                  ),
                ),
              ),
              SliverPadding(
                padding: EdgeInsets.fromLTRB(tepi, 14, tepi, 28),
                sliver: SliverToBoxAdapter(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: children),
                ),
              ),
            ],
          );
        },
      );
}

class _Lekat extends SliverPersistentHeaderDelegate {
  final double tinggi;
  final Widget child;

  const _Lekat({required this.tinggi, required this.child});

  @override
  double get minExtent => tinggi;

  @override
  double get maxExtent => tinggi;

  @override
  Widget build(BuildContext context, double shrinkOffset, bool overlapsContent) => SizedBox.expand(child: child);

  @override
  bool shouldRebuild(_Lekat lama) => lama.tinggi != tinggi || lama.child != child;
}

/// Kisi yang menambah kolom sendiri saat layarnya melebar.
class Kisi extends StatelessWidget {
  final List<Widget> children;
  final double minimal;
  final double jarak;

  const Kisi({super.key, required this.children, this.minimal = 300, this.jarak = 16});

  @override
  Widget build(BuildContext context) => LayoutBuilder(
        builder: (context, batas) {
          final hitung = ((batas.maxWidth + jarak) / (minimal + jarak)).floor();
          final kolom = hitung < 1 ? 1 : hitung;
          final lebar = (batas.maxWidth - jarak * (kolom - 1)) / kolom;
          return Wrap(
            spacing: jarak,
            runSpacing: jarak,
            children: [for (final c in children) SizedBox(width: lebar.floorToDouble(), child: c)],
          );
        },
      );
}

/// Panel gelap dengan motif belah ketupat songket dan garis emas di bawahnya.
class Songket extends StatelessWidget {
  final Color warna;
  final Widget child;
  final EdgeInsetsGeometry padding;
  final bool garisEmas;

  const Songket({
    super.key,
    required this.warna,
    required this.child,
    this.padding = EdgeInsets.zero,
    this.garisEmas = true,
  });

  @override
  Widget build(BuildContext context) => Container(
        width: double.infinity,
        clipBehavior: Clip.hardEdge,
        decoration: BoxDecoration(
          color: warna,
          border: garisEmas ? const Border(bottom: BorderSide(color: Warna.emas, width: 4)) : null,
        ),
        child: CustomPaint(painter: const _MotifSongket(), child: Padding(padding: padding, child: child)),
      );
}

class _MotifSongket extends CustomPainter {
  const _MotifSongket();

  static const _petak = 72.0;

  @override
  void paint(Canvas kanvas, Size ukuran) {
    for (var x = 0.0; x < ukuran.width; x += _petak) {
      // Motif makin jelas ke arah kanan supaya tulisan di kiri mudah dibaca.
      final kuat = ((x / ukuran.width) - 0.2).clamp(0.0, 0.8) * 0.32;
      if (kuat == 0) continue;
      final warna = Warna.emas.withAlpha((kuat * 255).round());
      final garis = Paint()
        ..color = warna
        ..style = PaintingStyle.stroke
        ..strokeWidth = 1.3;
      final isi = Paint()..color = warna;
      for (var y = 0.0; y < ukuran.height; y += _petak) {
        final tengah = Offset(x + _petak / 2, y + _petak / 2);
        kanvas
          ..drawPath(_ketupat(tengah, 36), garis)
          ..drawPath(_ketupat(tengah, 24), garis);
        gambarBunga(kanvas, tengah, 12, isi);
      }
    }
  }

  @override
  bool shouldRepaint(_MotifSongket lama) => false;
}

Path _ketupat(Offset t, double r) => Path()
  ..moveTo(t.dx, t.dy - r)
  ..lineTo(t.dx + r, t.dy)
  ..lineTo(t.dx, t.dy + r)
  ..lineTo(t.dx - r, t.dy)
  ..close();

/// Bunga empat kelopak di tengah motif.
void gambarBunga(Canvas kanvas, Offset t, double r, Paint isi) {
  final s = r * 0.42;
  kanvas.drawPath(
    Path()
      ..moveTo(t.dx, t.dy - r)
      ..quadraticBezierTo(t.dx + s, t.dy - s, t.dx, t.dy)
      ..quadraticBezierTo(t.dx - s, t.dy - s, t.dx, t.dy - r)
      ..moveTo(t.dx + r, t.dy)
      ..quadraticBezierTo(t.dx + s, t.dy + s, t.dx, t.dy)
      ..quadraticBezierTo(t.dx + s, t.dy - s, t.dx + r, t.dy)
      ..moveTo(t.dx, t.dy + r)
      ..quadraticBezierTo(t.dx - s, t.dy + s, t.dx, t.dy)
      ..quadraticBezierTo(t.dx + s, t.dy + s, t.dx, t.dy + r)
      ..moveTo(t.dx - r, t.dy)
      ..quadraticBezierTo(t.dx - s, t.dy - s, t.dx, t.dy)
      ..quadraticBezierTo(t.dx - s, t.dy + s, t.dx - r, t.dy),
    isi,
  );
}

/// Lambang aplikasi.
class Lambang extends StatelessWidget {
  final double ukuran;

  const Lambang({super.key, this.ukuran = 80});

  @override
  Widget build(BuildContext context) => CustomPaint(size: Size.square(ukuran), painter: const _PelukisLambang());
}

class _PelukisLambang extends CustomPainter {
  const _PelukisLambang();

  @override
  void paint(Canvas kanvas, Size ukuran) {
    final t = ukuran.center(Offset.zero);
    final r = ukuran.width / 2;
    final garis = Paint()
      ..color = Warna.emas
      ..style = PaintingStyle.stroke
      ..strokeWidth = r * 0.075;
    kanvas.drawPath(_ketupat(t, r * 0.94), garis);
    kanvas.drawPath(_ketupat(t, r * 0.66), garis..strokeWidth = r * 0.045);
    gambarBunga(kanvas, t, r * 0.42, Paint()..color = Warna.emas);
  }

  @override
  bool shouldRepaint(_PelukisLambang lama) => false;
}
