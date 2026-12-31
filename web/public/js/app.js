// Keranjang: ubah jumlah tanpa memuat ulang halaman. Tanpa JavaScript, formulir tetap berfungsi biasa.
document.querySelectorAll('form.atur[data-langsung]').forEach(function (form) {
  let sibuk = false;
  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    if (sibuk) return;
    sibuk = true;
    const jumlah = Math.min(20, Math.max(0, Number(form.dataset.jumlah) + (e.submitter.classList.contains('tambah') ? 1 : -1)));
    const data = new FormData(form);
    data.set('jumlah', jumlah);
    try {
      const r = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
      if (r.status === 419 || r.status === 401) return location.reload();
      const j = await r.json();
      if (!r.ok) { alert(j.message); return location.reload(); }
      form.dataset.jumlah = jumlah;
      form.querySelector('output').textContent = jumlah;
      form.querySelector('.kurang').value = Math.max(0, jumlah - 1);
      form.querySelector('.tambah').value = Math.min(20, jumlah + 1);
      const lencana = document.querySelector('[data-lencana]');
      lencana.textContent = j.semua;
      lencana.hidden = j.semua === 0;
      const bilah = document.querySelector('.bilah');
      if (bilah) {
        bilah.hidden = j.jumlahKios === 0;
        bilah.querySelector('[data-item]').textContent = j.jumlahKios + ' item';
        bilah.querySelector('[data-total]').textContent = j.totalKios;
      }
    } catch (err) {
      alert('Tidak tersambung. Periksa internet lalu coba lagi.');
    } finally {
      sibuk = false;
    }
  });
});

// Halaman pesanan memeriksa perubahan setiap 6 detik, hanya saat layarnya terbuka.
const pantau = document.querySelector('[data-pantau]');
if (pantau) {
  setInterval(async function () {
    if (document.hidden) return;
    const berkas = document.querySelector('input[type=file]');
    if (berkas && berkas.files.length) return;
    try {
      const r = await fetch(pantau.dataset.pantau, { headers: { Accept: 'application/json' } });
      if (r.ok && (await r.json()).tanda !== pantau.dataset.tanda) location.reload();
    } catch (err) { /* dicoba lagi 6 detik berikutnya */ }
  }, 6000);
}

// Dipasang di document, supaya tetap berlaku setelah isi halaman penjual diperbarui.
document.addEventListener('submit', function (e) {
  const form = e.target;
  if (form.dataset.tanya && !confirm(form.dataset.tanya)) return e.preventDefault();
  // Cegah pesanan terkirim dua kali karena tombol ditekan berulang.
  if ('sekali' in form.dataset) form.querySelector('button:not([type=button])').disabled = true;
});
window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });

// Halaman pilih menu: total mengikuti pilihan dan jumlahnya. Harga akhirnya tetap dihitung server.
const hitung = document.querySelector('[data-hitung]');
if (hitung && hitung.querySelector('[data-hasil]')) {
  const perbarui = function () {
    let harga = Number(hitung.dataset.hitung);
    hitung.querySelectorAll('[data-harga]:checked').forEach(function (o) { harga += Number(o.dataset.harga); });
    const total = harga * Math.max(1, Number(hitung.querySelector('#jumlah').value) || 1);
    hitung.querySelector('[data-hasil]').textContent = 'Rp' + total.toLocaleString('id-ID');
  };
  hitung.addEventListener('input', perbarui);
  perbarui();
}

// Hati favorit tanpa memuat ulang halaman.
document.querySelectorAll('form[data-hati]').forEach(function (form) {
  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    try {
      const r = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
      if (!r.ok) return location.reload();
      form.querySelector('.hati').setAttribute('aria-pressed', String((await r.json()).favorit));
    } catch (err) { alert('Tidak tersambung. Periksa internet lalu coba lagi.'); }
  });
});

// Cari menu. Promo dan bagian lain disembunyikan selama mencari.
const saring = document.querySelector('[data-saring]');
if (saring) {
  const cariMenu = function () {
    const kata = saring.value.trim().toLowerCase();
    let ada = 0;
    document.querySelectorAll('.bagian').forEach(function (bagian) {
      let n = 0;
      bagian.querySelectorAll('.menu').forEach(function (m) {
        const cocok = m.dataset.nama.includes(kata);
        m.hidden = !cocok;
        if (cocok) n++;
      });
      bagian.hidden = n === 0;
      ada += n;
    });
    document.querySelector('[data-tidak-ada]').hidden = ada > 0;
    document.querySelectorAll('[data-beranda], .kategori').forEach(function (e) { e.hidden = kata !== ''; });
  };
  saring.addEventListener('input', cariMenu);
  if (saring.value) cariMenu();
}

// Rincian di keranjang mengikuti promo yang dipilih. Potongan akhirnya tetap dihitung server.
document.querySelectorAll('[data-total] ').forEach(function (tabel) {
  if (!tabel.matches('table')) return;
  const form = tabel.closest('form');
  const rp = function (n) { return 'Rp' + n.toLocaleString('id-ID'); };
  form.addEventListener('change', function (e) {
    if (e.target.name !== 'promo') return;
    const diskon = Number(e.target.dataset.diskon);
    tabel.querySelector('[data-baris-diskon]').hidden = diskon === 0;
    tabel.querySelector('[data-potongan]').textContent = '−' + rp(diskon);
    form.querySelector('[data-bayar]').textContent = rp(Number(tabel.dataset.total) - diskon);
  });
});

// Kategori yang menempel di atas ikut menandai bagian menu yang sedang dilihat.
const kategori = document.querySelector('.kategori');
if (kategori) {
  const tautan = Array.from(kategori.querySelectorAll('a'));
  const tandai = function () {
    const batas = kategori.getBoundingClientRect().bottom + 40;
    let aktif = tautan[0];
    tautan.forEach(function (a) {
      if (document.querySelector(a.hash).getBoundingClientRect().top <= batas) aktif = a;
    });
    if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) aktif = tautan[tautan.length - 1];
    tautan.forEach(function (a) { a === aktif ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current'); });
  };
  window.addEventListener('scroll', tandai, { passive: true });
  tandai();
}

// Foto dari kamera HP biasanya lebih dari 2 MB, jadi dipotong persegi dan diperkecil sebelum dikirim.
const kecilkan = async function (berkas) {
  try {
    const gambar = await createImageBitmap(berkas);
    const sisi = Math.min(gambar.width, gambar.height);
    const kanvas = document.createElement('canvas');
    kanvas.width = kanvas.height = Math.min(900, sisi);
    const k = kanvas.getContext('2d');
    k.fillStyle = '#fff';
    k.fillRect(0, 0, kanvas.width, kanvas.height);
    k.drawImage(gambar, (gambar.width - sisi) / 2, (gambar.height - sisi) / 2, sisi, sisi, 0, 0, kanvas.width, kanvas.height);
    const hasil = await new Promise(function (ok) { kanvas.toBlob(ok, 'image/jpeg', 0.85); });
    return hasil ? new File([hasil], 'foto.jpg', { type: 'image/jpeg' }) : berkas;
  } catch (err) {
    return berkas; // Bukan gambar yang bisa dibaca. Server yang memberi tahu alasannya.
  }
};

document.querySelectorAll('form[data-foto]').forEach(function (form) {
  const isian = form.querySelector('input[type=file]');
  const bungkus = form.parentElement;
  isian.addEventListener('change', async function () {
    if (!isian.files.length) return;
    const tulisan = form.querySelector('span');
    bungkus.classList.add('kirim');
    tulisan.textContent = 'Mengirim';
    try {
      const data = new FormData(form);
      data.set('foto', await kecilkan(isian.files[0]));
      const r = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
      if (r.status === 419 || r.status === 401) return location.reload();
      const j = await r.json();
      if (!r.ok) return alert(j.message);
      const baru = document.createElement('img');
      baru.className = 'gambar';
      baru.alt = '';
      baru.src = j.foto;
      bungkus.querySelector('.gambar').replaceWith(baru);
      const kotak = document.querySelector('[data-foto-asli]');
      if (kotak && form.dataset.asli === '0') {
        const semua = document.querySelectorAll('form[data-foto]').length;
        form.dataset.asli = '1';
        const n = document.querySelectorAll('form[data-foto][data-asli="1"]').length;
        kotak.querySelector('[data-jumlah]').textContent = n;
        kotak.querySelector('[data-batang]').style.width = (n / semua * 100) + '%';
      }
    } catch (err) {
      alert('Foto belum terkirim. Periksa internet lalu coba lagi.');
    } finally {
      isian.value = '';
      tulisan.textContent = 'Ganti foto';
      bungkus.classList.remove('kirim');
    }
  });
});

// Bukti bayar yang besar diperkecil tanpa dipotong, karena banyak server menolak berkas di atas 2 MB.
document.querySelectorAll('input[data-ringankan]').forEach(function (isian) {
  isian.addEventListener('change', async function () {
    const berkas = isian.files[0];
    if (!berkas || berkas.size < 1.5 * 1024 * 1024) return;
    const tombol = isian.form.querySelector('button');
    tombol.disabled = true;
    try {
      const gambar = await createImageBitmap(berkas);
      const skala = Math.min(1, 2000 / Math.max(gambar.width, gambar.height));
      const kanvas = document.createElement('canvas');
      kanvas.width = Math.round(gambar.width * skala);
      kanvas.height = Math.round(gambar.height * skala);
      const k = kanvas.getContext('2d');
      k.fillStyle = '#fff';
      k.fillRect(0, 0, kanvas.width, kanvas.height);
      k.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);
      const hasil = await new Promise(function (ok) { kanvas.toBlob(ok, 'image/jpeg', 0.88); });
      if (hasil && hasil.size < berkas.size) {
        const wadah = new DataTransfer();
        wadah.items.add(new File([hasil], 'bukti.jpg', { type: 'image/jpeg' }));
        isian.files = wadah.files;
      }
    } catch (err) { /* bukan gambar yang bisa dibaca: server yang memberi tahu alasannya */ }
    tombol.disabled = false;
  });
});

document.querySelectorAll('input[data-kecilkan]').forEach(function (isian) {
  isian.addEventListener('change', async function () {
    if (!isian.files.length) return;
    const wadah = new DataTransfer();
    wadah.items.add(await kecilkan(isian.files[0]));
    isian.files = wadah.files;
  });
});

// Tekan gambar menu untuk melihat fotonya lebih besar.
const dialogFoto = document.querySelector('[data-dialog-foto]');
if (dialogFoto) {
  document.querySelectorAll('[data-foto-besar]').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
      dialogFoto.querySelector('img').src = tombol.dataset.fotoBesar;
      dialogFoto.querySelector('h2').textContent = tombol.dataset.judul;
      dialogFoto.querySelector('.redup').textContent = tombol.dataset.isi;
      dialogFoto.querySelector('.harga').textContent = tombol.dataset.harga;
      dialogFoto.showModal();
    });
  });
  dialogFoto.addEventListener('click', function (e) {
    if (e.target === dialogFoto || e.target.closest('button')) dialogFoto.close();
  });
}

// Tombol untuk melihat kata sandi yang sedang diketik.
document.querySelectorAll('.ruas input[type=password]').forEach(function (isian) {
  const bungkus = document.createElement('div');
  bungkus.className = 'sandi';
  isian.replaceWith(bungkus);
  const tombol = document.createElement('button');
  tombol.type = 'button';
  const atur = function (lihat) {
    isian.type = lihat ? 'text' : 'password';
    tombol.textContent = lihat ? 'Tutup' : 'Lihat';
    tombol.setAttribute('aria-label', lihat ? 'Sembunyikan kata sandi' : 'Lihat kata sandi');
  };
  bungkus.append(isian, tombol);
  tombol.addEventListener('click', function () { atur(isian.type === 'password'); isian.focus(); });
  isian.form.addEventListener('submit', function () { atur(false); });
  atur(false);
});

// Harga diberi titik sambil diketik: 14000 menjadi 14.000. Server menerima keduanya.
document.querySelectorAll('[data-rupiah]').forEach(function (isian) {
  isian.addEventListener('input', function () {
    const kanan = isian.value.slice(isian.selectionStart).replace(/\D/g, '').length;
    const angka = isian.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 7);
    isian.value = angka.replace(/\B(?=(\d{3})+$)/g, '.');
    let letak = isian.value.length;
    for (let sisa = kanan; sisa > 0 && letak > 0; letak--) if (/\d/.test(isian.value[letak - 1])) sisa--;
    isian.setSelectionRange(letak, letak);
  });
});

// Gambar yang baru dipilih langsung terlihat sebelum disimpan.
document.querySelectorAll('input[data-pratinjau]').forEach(function (isian) {
  const gambar = document.querySelector(isian.dataset.pratinjau);
  isian.addEventListener('change', function () {
    if (!isian.files.length) return;
    gambar.src = URL.createObjectURL(isian.files[0]);
    gambar.hidden = false;
    const status = gambar.parentElement.querySelector('[data-status]');
    if (status) status.textContent = 'Foto baru. Tekan Simpan menu untuk memakainya.';
  }, true);
});

// Penjual: bunyi, angka, dan pemberitahuan setiap ada pesanan baru, di halaman penjual mana pun.
const lonceng = document.querySelector('[data-lonceng]');
if (lonceng) {
  const ingat = function (kunci, nilai) {
    try {
      if (nilai === undefined) return JSON.parse(localStorage.getItem(kunci));
      localStorage.setItem(kunci, JSON.stringify(nilai));
    } catch (err) { /* penyimpanan dimatikan: bunyi tetap jalan selama halaman terbuka */ }
    return null;
  };
  let suara = null;
  let nyala = ingat('kca-bunyi') !== false;
  let dikenal = ingat('kca-dikenal');

  const tampilBunyi = function () {
    const tombol = document.querySelector('[data-bunyi]');
    if (!tombol) return;
    tombol.hidden = false;
    tombol.setAttribute('aria-pressed', String(nyala));
    tombol.querySelector('span').textContent = !nyala ? 'Bunyi pesanan baru mati. Tekan untuk menyalakan.'
      : (suara && suara.state === 'running' ? 'Bunyi pesanan baru menyala' : 'Tekan di sini supaya pesanan baru berbunyi');
  };
  // Peramban baru mengizinkan bunyi setelah layar disentuh.
  const siapkan = function () {
    if (!suara && window.AudioContext) suara = new AudioContext();
    return suara ? suara.resume().then(tampilBunyi) : Promise.resolve();
  };
  const bunyikan = function () {
    if (!nyala || !suara || suara.state !== 'running') return;
    [[0, 784], [0.18, 1047], [0.6, 784], [0.78, 1047]].forEach(function (n) {
      const nada = suara.createOscillator();
      const keras = suara.createGain();
      const mulai = suara.currentTime + n[0];
      nada.frequency.value = n[1];
      keras.gain.setValueAtTime(0.0001, mulai);
      keras.gain.exponentialRampToValueAtTime(0.5, mulai + 0.02);
      keras.gain.exponentialRampToValueAtTime(0.0001, mulai + 0.32);
      nada.connect(keras).connect(suara.destination);
      nada.start(mulai);
      nada.stop(mulai + 0.34);
    });
    lonceng.dataset.berbunyi = Number(lonceng.dataset.berbunyi || 0) + 1;
  };
  const umumkan = function (baru) {
    const lama = document.querySelector('.umum');
    if (lama) lama.remove();
    const kotak = document.createElement('a');
    kotak.className = 'umum';
    kotak.href = lonceng.dataset.tuju;
    kotak.setAttribute('role', 'alert');
    kotak.textContent = 'Pesanan baru ' + baru.map(function (p) { return p.antrean; }).join(', ');
    document.body.append(kotak);
    setTimeout(function () { kotak.remove(); }, 8000);
    if (navigator.vibrate) navigator.vibrate([200, 100, 200]);
    bunyikan();
  };
  const catat = function (perlu) {
    const baru = dikenal === null ? [] : perlu.filter(function (p) { return !dikenal.includes(p.id); });
    dikenal = perlu.map(function (p) { return p.id; });
    ingat('kca-dikenal', dikenal);
    lonceng.textContent = perlu.length;
    lonceng.hidden = perlu.length === 0;
    if (baru.length) umumkan(baru);
  };
  // Hanya isi daftarnya yang diganti. Kalau halaman dimuat ulang, izin bunyinya hilang.
  const perbarui = async function () {
    const r = await fetch(location.href);
    const baru = new DOMParser().parseFromString(await r.text(), 'text/html');
    if (!baru.querySelector('[data-antrean]')) return location.reload();
    document.querySelector('main').innerHTML = baru.querySelector('main').innerHTML;
    document.title = baru.title;
    tampilBunyi();
  };

  document.addEventListener('pointerdown', siapkan, { once: true });
  document.addEventListener('keydown', siapkan, { once: true });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-bunyi]')) return;
    const sudahJalan = suara && suara.state === 'running' && lonceng.dataset.dicoba;
    nyala = sudahJalan ? !nyala : true;
    lonceng.dataset.dicoba = '1';
    ingat('kca-bunyi', nyala);
    siapkan().then(bunyikan);
    tampilBunyi();
  });

  // Di sebagian peramban, izin bunyi ikut terbawa saat berpindah halaman.
  if (window.AudioContext) suara = new AudioContext();
  tampilBunyi();
  catat(JSON.parse(lonceng.dataset.perlu));
  setInterval(async function () {
    try {
      const r = await fetch(lonceng.dataset.lonceng, { headers: { Accept: 'application/json' } });
      if (r.status === 401) return location.reload();
      if (!r.ok) return;
      const j = await r.json();
      catat(j.perlu);
      const antrean = document.querySelector('[data-antrean]');
      if (antrean && antrean.dataset.antrean !== j.tanda) await perbarui();
    } catch (err) { /* dicoba lagi 6 detik berikutnya */ }
  }, 6000);
}
