import 'package:flutter/material.dart';

import '../layanan/api.dart';
import '../layanan/sesi.dart';
import '../tampilan/komponen.dart';
import '../tampilan/rangka.dart';
import '../tampilan/tema.dart';

/// Ganti kata sandi. Kalau [wajib], pengguna sedang memakai kata sandi sementara dari admin.
class HalamanGantiSandi extends StatefulWidget {
  final bool wajib;

  const HalamanGantiSandi({super.key, this.wajib = false});

  @override
  State<HalamanGantiSandi> createState() => _HalamanGantiSandiState();
}

class _HalamanGantiSandiState extends State<HalamanGantiSandi> {
  final _formulir = GlobalKey<FormState>();
  final _lama = TextEditingController();
  final _baru = TextEditingController();
  final _ulangi = TextEditingController();
  bool _sibuk = false;
  bool _lihat = false;

  @override
  void dispose() {
    _lama.dispose();
    _baru.dispose();
    _ulangi.dispose();
    super.dispose();
  }

  Future<void> _simpan() async {
    if (_sibuk || !_formulir.currentState!.validate()) return;
    setState(() => _sibuk = true);
    final navigator = Navigator.of(context);
    final papan = ScaffoldMessenger.of(context);
    final berhasil = await jalankan(context, () async {
      final pengguna = await Api.gantiSandi(_lama.text, _baru.text, _ulangi.text);
      Sesi.saya.perbarui(pengguna);
    });
    if (mounted) setState(() => _sibuk = false);
    if (!berhasil) return;
    papan.showSnackBar(const SnackBar(content: Text('Kata sandi diganti.')));
    // Kalau wajib, halaman utama terbuka sendiri karena data penggunanya sudah berubah.
    if (!widget.wajib) navigator.pop();
  }

  Widget _ruas(String label, TextEditingController c, String? Function(String v) periksa) => Padding(
        padding: const EdgeInsets.only(bottom: 14),
        child: TextFormField(
          controller: c,
          obscureText: !_lihat,
          decoration: InputDecoration(
            labelText: label,
            suffixIcon: IconButton(
              tooltip: _lihat ? 'Sembunyikan kata sandi' : 'Lihat kata sandi',
              icon: Icon(_lihat ? Icons.visibility_off_outlined : Icons.visibility_outlined),
              onPressed: () => setState(() => _lihat = !_lihat),
            ),
          ),
          validator: (v) => periksa(v ?? ''),
        ),
      );

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('Ganti kata sandi')),
        body: Form(
          key: _formulir,
          child: IsiHalaman(
            lebar: 480,
            children: [
              if (widget.wajib) ...[
                const Text(
                  'Kamu memakai kata sandi sementara dari admin. Buat kata sandi baru untuk melanjutkan.',
                  style: tebal,
                ),
                const SizedBox(height: 18),
              ],
              _ruas('Kata sandi sekarang', _lama, (v) => v.isEmpty ? 'Wajib diisi.' : null),
              _ruas('Kata sandi baru', _baru, (v) => v.length < 8 ? 'Minimal 8 karakter.' : null),
              _ruas('Ulangi kata sandi baru', _ulangi, (v) => v != _baru.text ? 'Kata sandi harus sama.' : null),
              FilledButton(
                onPressed: _sibuk ? null : _simpan,
                child: Text(_sibuk ? 'Tunggu sebentar' : 'Simpan kata sandi'),
              ),
              if (widget.wajib) const TextButton(onPressed: Api.keluar, child: Text('Keluar')),
            ],
          ),
        ),
      );
}
