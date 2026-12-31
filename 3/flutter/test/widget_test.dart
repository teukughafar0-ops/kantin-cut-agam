import 'package:flutter_test/flutter_test.dart';
import 'package:kantin_cut_agam/layanan/keranjang.dart';
import 'package:kantin_cut_agam/model.dart';

void main() {
  test('rupiah memakai titik pemisah ribuan', () {
    expect(rupiah(500), 'Rp500');
    expect(rupiah(15000), 'Rp15.000');
    expect(rupiah(1250000), 'Rp1.250.000');
  });

  test('keranjang menghitung total dan kosong saat jumlah nol', () {
    final kios = Kios.dariJson({
      'id': 1,
      'nama': 'Warung',
      'warna': '#1D3FBB',
      'buka': true,
      'menu': [
        {'id': 1, 'nama': 'Nasi', 'kategori': 'makanan', 'harga': 15000, 'tersedia': true},
      ],
    });
    final keranjang = Keranjang.saya;
    keranjang.atur(kios, Keranjang.kunci(kios.menu.first), 2);
    expect(keranjang.total(kios), 30000);
    keranjang.atur(kios, Keranjang.kunci(kios.menu.first), 0);
    expect(keranjang.jumlahSemua, 0);
  });

  test('menu dengan pilihan berbeda menjadi baris berbeda dan harganya bertambah', () {
    final kios = Kios.dariJson({
      'id': 2,
      'nama': 'Geprek',
      'warna': '#0C3B2E',
      'buka': true,
      'menu': [
        {
          'id': 9,
          'nama': 'Ayam geprek',
          'kategori': 'makanan',
          'harga': 14000,
          'tersedia': true,
          'stok': 3,
          'grup': [
            {
              'nama': 'Level pedas',
              'jenis': 'satu',
              'pilihan': [
                {'id': 4, 'nama': 'Level 1', 'harga': 0, 'tersedia': true},
                {'id': 5, 'nama': 'Level 3', 'harga': 1000, 'tersedia': true},
              ],
            },
          ],
        },
      ],
    });
    final menu = kios.menu.first;
    final level = menu.grup.first.pilihan;
    final keranjang = Keranjang.saya..kosongkan();
    keranjang.atur(kios, Keranjang.kunci(menu, [level[0]]), 1);
    keranjang.atur(kios, Keranjang.kunci(menu, [level[1]]), 2);
    expect(Keranjang.kunci(menu, [level[1]]), '9:5');
    expect(keranjang.baris(kios).length, 2);
    expect(keranjang.total(kios), 14000 + 2 * 15000);
    expect(keranjang.baris(kios).first.masalah, isNull);

    keranjang.atur(kios, Keranjang.kunci(menu, [level[1]]), 3);
    expect(keranjang.baris(kios).first.masalah, 'Ayam geprek tinggal 3.');
    keranjang.kosongkan();
  });
}
