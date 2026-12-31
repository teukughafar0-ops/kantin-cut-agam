import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../layanan/api.dart';
import '../layanan/sesi.dart';
import '../tampilan/komponen.dart';
import '../tampilan/rangka.dart';
import '../tampilan/tema.dart';

class HalamanMasuk extends StatefulWidget {
  const HalamanMasuk({super.key});

  @override
  State<HalamanMasuk> createState() => _HalamanMasukState();
}

class _HalamanMasukState extends State<HalamanMasuk> {
  final _formulir = GlobalKey<FormState>();
  final _nama = TextEditingController();
  final _nim = TextEditingController();
  final _email = TextEditingController();
  final _sandi = TextEditingController();
  final _ulangi = TextEditingController();
  bool _mendaftar = false;
  bool _sibuk = false;
  bool _lihat = false;

  @override
  void dispose() {
    for (final c in [_nama, _nim, _email, _sandi, _ulangi]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _kirim() async {
    if (_sibuk || !_formulir.currentState!.validate()) return;
    setState(() => _sibuk = true);
    await jalankan(
      context,
      () => _mendaftar
          ? Api.daftarAkun(
              nama: _nama.text.trim(),
              nim: _nim.text.trim(),
              email: _email.text.trim(),
              sandi: _sandi.text,
              ulangi: _ulangi.text,
            )
          : Api.masuk(_email.text.trim(), _sandi.text),
    );
    if (mounted) setState(() => _sibuk = false);
  }

  Future<void> _lupaSandi() async {
    final isian = TextEditingController(text: _email.text);
    final email = await showDialog<String>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: Text('Lupa kata sandi', style: judul),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('Admin akan memberi kata sandi sementara setelah memeriksa kartu mahasiswamu.'),
            const SizedBox(height: 12),
            TextField(
              controller: isian,
              keyboardType: TextInputType.emailAddress,
              autocorrect: false,
              decoration: const InputDecoration(labelText: 'Email akunmu'),
            ),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialog), child: const Text('Batal')),
          TextButton(onPressed: () => Navigator.pop(dialog, isian.text.trim()), child: const Text('Kirim permintaan')),
        ],
      ),
    );
    if (email == null || email.isEmpty || !mounted) return;
    String? pesan;
    await jalankan(context, () async => pesan = await Api.lupaSandi(email));
    final isi = pesan;
    if (isi == null || !mounted) return;
    await showDialog<void>(
      context: context,
      builder: (dialog) => AlertDialog(
        content: Text(isi),
        actions: [TextButton(onPressed: () => Navigator.pop(dialog), child: const Text('Mengerti'))],
      ),
    );
  }

  Future<void> _ubahServer() async {
    final isian = TextEditingController(text: Sesi.saya.server);
    final alamat = await showDialog<String>(
      context: context,
      builder: (dialog) => AlertDialog(
        title: Text('Alamat server', style: judul),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('Isi dengan IPv4 laptop, contoh: http://192.168.1.5:8000'),
            const SizedBox(height: 12),
            TextField(controller: isian, keyboardType: TextInputType.url, autocorrect: false),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialog), child: const Text('Batal')),
          TextButton(onPressed: () => Navigator.pop(dialog, isian.text), child: const Text('Simpan')),
        ],
      ),
    );
    if (alamat == null || alamat.trim().isEmpty) return;
    await Sesi.saya.aturServer(alamat);
    if (mounted) setState(() {});
  }

  Widget _ruas(
    String label,
    TextEditingController c, {
    bool rahasia = false,
    TextInputType? papanKetik,
    String? Function(String nilai)? periksa,
  }) =>
      Padding(
        padding: const EdgeInsets.only(bottom: 14),
        child: TextFormField(
          controller: c,
          obscureText: rahasia && !_lihat,
          autocorrect: false,
          keyboardType: papanKetik,
          decoration: InputDecoration(
            labelText: label,
            suffixIcon: rahasia
                ? IconButton(
                    tooltip: _lihat ? 'Sembunyikan kata sandi' : 'Lihat kata sandi',
                    icon: Icon(_lihat ? Icons.visibility_off_outlined : Icons.visibility_outlined),
                    onPressed: () => setState(() => _lihat = !_lihat),
                  )
                : null,
          ),
          validator: (v) {
            final nilai = v ?? '';
            if (nilai.trim().isEmpty) return '$label wajib diisi.';
            return periksa?.call(nilai);
          },
        ),
      );

  @override
  Widget build(BuildContext context) {
    final lebar = MediaQuery.sizeOf(context).width >= 840;
    final pembuka = Songket(
      warna: Warna.zamrud,
      garisEmas: !lebar,
      padding: EdgeInsets.fromLTRB(lebar ? 56 : 24, MediaQuery.paddingOf(context).top + 32, 24, 32),
      child: Column(
        mainAxisSize: lebar ? MainAxisSize.max : MainAxisSize.min,
        mainAxisAlignment: MainAxisAlignment.center,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Lambang(ukuran: lebar ? 108 : 72),
          const SizedBox(height: 18),
          Text('Kantin Cut Agam', style: judulBesar.copyWith(fontSize: lebar ? 56 : 40, color: Colors.white)),
          const SizedBox(height: 8),
          const Text(
            'Pesan dari kelas, ambil saat pesananmu siap.',
            style: TextStyle(color: Color(0xFFD5E3DC), fontSize: 16),
          ),
        ],
      ),
    );
    final formulir = Center(
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 440),
        child: Padding(padding: const EdgeInsets.all(24), child: _isian()),
      ),
    );

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: Scaffold(
        body: lebar
            ? Row(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Expanded(flex: 11, child: pembuka),
                  Container(width: 4, color: Warna.emas),
                  Expanded(flex: 10, child: Center(child: SingleChildScrollView(child: formulir))),
                ],
              )
            : ListView(padding: EdgeInsets.zero, children: [pembuka, formulir]),
      ),
    );
  }

  Widget _isian() => Form(
        key: _formulir,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(_mendaftar ? 'Daftar akun' : 'Masuk', style: judulBesar),
            const SizedBox(height: 20),
            if (_mendaftar) ...[
              _ruas('Nama lengkap', _nama),
              _ruas('NIM', _nim),
            ],
            _ruas('Email', _email, papanKetik: TextInputType.emailAddress),
            _ruas(
              'Kata sandi',
              _sandi,
              rahasia: true,
              periksa: (v) => _mendaftar && v.length < 8 ? 'Kata sandi minimal 8 karakter.' : null,
            ),
            if (_mendaftar)
              _ruas(
                'Ulangi kata sandi',
                _ulangi,
                rahasia: true,
                periksa: (v) => v != _sandi.text ? 'Kata sandi harus sama.' : null,
              ),
            FilledButton(
              onPressed: _sibuk ? null : _kirim,
              child: Text(_sibuk ? 'Tunggu sebentar' : (_mendaftar ? 'Daftar' : 'Masuk')),
            ),
            const SizedBox(height: 8),
            if (!_mendaftar) TextButton(onPressed: _lupaSandi, child: const Text('Lupa kata sandi?')),
            TextButton(
              onPressed: () => setState(() => _mendaftar = !_mendaftar),
              child: Text(_mendaftar ? 'Sudah punya akun? Masuk' : 'Belum punya akun? Daftar'),
            ),
            TextButton.icon(
              onPressed: _ubahServer,
              icon: const Icon(Icons.dns_outlined),
              label: Text(Sesi.saya.server, overflow: TextOverflow.ellipsis),
            ),
          ],
        ),
      );
}
