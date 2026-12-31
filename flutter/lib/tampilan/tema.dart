import 'package:flutter/material.dart';

/// Warna diambil dari songket: hijau zamrud tua dengan benang emas.
class Warna {
  Warna._();
  static const zamrud = Color(0xFF0C3B2E);
  static const zamrudTua = Color(0xFF072A20);
  static const emas = Color(0xFFD4AF5A);
  static const emasMuda = Color(0xFFFBF6E8);
  static const emasTua = Color(0xFF7A5B14);
  static const tinta = Color(0xFF12211B);
  static const redup = Color(0xFF55655E);
  static const garis = Color(0xFFDCE5E0);
  static const bingkai = Color(0xFF93A69D);
  static const latar = Color(0xFFF1F5F3);
  static const merah = Color(0xFFA3182F);
  static const mati = Color(0xFFDDE5E1);
}

const _hias = TextStyle(fontFamily: 'Marcellus', fontFamilyFallback: ['Figtree'], color: Warna.tinta);

final judulBesar = _hias.copyWith(fontSize: 32, height: 1.15);
final judul = _hias.copyWith(fontSize: 22, height: 1.2);
const judulKecil = TextStyle(fontFamily: 'Figtree', fontWeight: FontWeight.w700, fontSize: 17, height: 1.25, color: Warna.tinta);
const angkaBesar = TextStyle(fontFamily: 'Figtree', fontWeight: FontWeight.w600, fontSize: 40, height: 1.1, letterSpacing: -1, color: Warna.tinta);
const tebal = TextStyle(fontWeight: FontWeight.w700);
const harga = TextStyle(fontWeight: FontWeight.w700, color: Warna.emasTua);
const redup = TextStyle(color: Warna.redup, fontSize: 14);

ThemeData buatTema() {
  final bentuk = RoundedRectangleBorder(borderRadius: BorderRadius.circular(14));
  const teksTombol = TextStyle(fontFamily: 'Figtree', fontWeight: FontWeight.w700, fontSize: 16);

  OutlineInputBorder garis(Color warna, double tebalGaris) => OutlineInputBorder(
        borderRadius: BorderRadius.circular(14),
        borderSide: BorderSide(color: warna, width: tebalGaris),
      );

  return ThemeData(
    useMaterial3: true,
    fontFamily: 'Figtree',
    colorScheme: ColorScheme.fromSeed(
      seedColor: Warna.zamrud,
      primary: Warna.zamrud,
      onPrimary: Colors.white,
      secondary: Warna.emas,
      onSecondary: Warna.zamrudTua,
      secondaryContainer: const Color(0xFFE4EDE8),
      onSecondaryContainer: Warna.zamrud,
      error: Warna.merah,
      surface: Colors.white,
      onSurface: Warna.tinta,
    ),
    scaffoldBackgroundColor: Warna.latar,
    appBarTheme: AppBarTheme(
      backgroundColor: Warna.zamrudTua,
      foregroundColor: Colors.white,
      elevation: 0,
      scrolledUnderElevation: 0,
      titleTextStyle: judul.copyWith(color: Colors.white),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(minimumSize: const Size(64, 52), shape: bentuk, textStyle: teksTombol),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        minimumSize: const Size(64, 52),
        shape: bentuk,
        textStyle: teksTombol,
        side: const BorderSide(color: Warna.zamrud, width: 1.5),
      ),
    ),
    textButtonTheme: TextButtonThemeData(
      style: TextButton.styleFrom(minimumSize: const Size(48, 48), textStyle: teksTombol),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: Colors.white,
      border: garis(Warna.bingkai, 1.5),
      enabledBorder: garis(Warna.bingkai, 1.5),
      focusedBorder: garis(Warna.zamrud, 2),
    ),
  );
}

/// Tombol emas untuk langkah utama pembeli.
ButtonStyle get gayaEmas => FilledButton.styleFrom(
      backgroundColor: Warna.emas,
      foregroundColor: Warna.zamrudTua,
      disabledBackgroundColor: Warna.garis,
      disabledForegroundColor: Warna.redup,
    );
