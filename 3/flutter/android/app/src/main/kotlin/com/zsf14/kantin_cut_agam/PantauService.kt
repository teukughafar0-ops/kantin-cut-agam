package com.zsf14.kantin_cut_agam

import android.app.Service
import android.content.Intent
import android.content.pm.ServiceInfo
import android.os.Build
import android.os.IBinder
import org.json.JSONObject
import java.net.HttpURLConnection
import java.net.URL

/**
 * Menanyakan status pesanan ke server setiap 10 detik, juga saat aplikasi ditutup.
 * Berhenti sendiri begitu tidak ada lagi pesanan yang ditunggu.
 */
class PantauService : Service() {
    @Volatile private var utas: Thread? = null
    @Volatile private var server = ""
    @Volatile private var token = ""
    @Volatile private var mulaiTerakhir = 0
    private val statusTerakhir = HashMap<Int, String>()

    override fun onBind(intent: Intent?): IBinder? = null

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        // Harus dipanggil segera setelah startForegroundService.
        val notifikasi = Notif.berjalan(this, "Kami beri tahu kalau sudah siap.")
        if (Build.VERSION.SDK_INT >= 29) {
            startForeground(ID, notifikasi, ServiceInfo.FOREGROUND_SERVICE_TYPE_DATA_SYNC)
        } else {
            startForeground(ID, notifikasi)
        }

        server = intent?.getStringExtra("server") ?: ""
        token = intent?.getStringExtra("token") ?: ""
        if (server.isEmpty() || token.isEmpty()) {
            stopSelf()
            return START_NOT_STICKY
        }
        mulaiTerakhir = startId
        if (utas == null) {
            utas = Thread { pantau() }.also { it.start() }
        }
        return START_REDELIVER_INTENT
    }

    override fun onDestroy() {
        utas?.interrupt()
        utas = null
        super.onDestroy()
    }

    private fun pantau() {
        val batas = System.currentTimeMillis() + BATAS_WAKTU
        try {
            while (!Thread.currentThread().isInterrupted && System.currentTimeMillis() < batas) {
                val mulai = mulaiTerakhir
                val masihDitunggu = try {
                    periksa()
                } catch (e: InterruptedException) {
                    throw e
                } catch (e: Exception) {
                    true // Sinyal putus: coba lagi pada putaran berikutnya.
                }
                // stopSelfResult gagal kalau ada pesanan baru yang masuk barusan; lanjutkan memantau.
                if (!masihDitunggu && stopSelfResult(mulai)) return
                Thread.sleep(JEDA)
            }
        } catch (e: InterruptedException) {
            return
        }
        stopSelf()
    }

    /** Menghasilkan true kalau masih ada pesanan yang belum siap. */
    private fun periksa(): Boolean {
        val koneksi = URL("$server/api/pesanan/pantau").openConnection() as HttpURLConnection
        val jawaban = try {
            koneksi.connectTimeout = 8000
            koneksi.readTimeout = 15000
            koneksi.setRequestProperty("Accept", "application/json")
            koneksi.setRequestProperty("Authorization", "Bearer $token")
            if (koneksi.responseCode == 401) return false
            koneksi.inputStream.bufferedReader().use { it.readText() }
        } finally {
            koneksi.disconnect()
        }

        val daftar = JSONObject(jawaban).getJSONArray("pesanan")
        val ringkas = ArrayList<String>()
        var masihDitunggu = false

        for (i in 0 until daftar.length()) {
            val p = daftar.getJSONObject(i)
            val id = p.getInt("id")
            val status = p.getString("status")
            val antrean = p.getString("antrean")
            val kios = p.getString("kios")
            val lama = statusTerakhir.put(id, status)

            // Hanya beri tahu saat statusnya berubah, bukan setiap kali memeriksa.
            if (lama != null && lama != status) {
                when (status) {
                    "siap" -> Notif.tampilkan(this, id, "$antrean siap diambil", "Ambil pesananmu di $kios sekarang.")
                    "batal" -> Notif.tampilkan(
                        this,
                        id,
                        "$antrean dibatalkan",
                        if (p.isNull("alasan")) "Pesanan di $kios dibatalkan." else p.getString("alasan"),
                    )
                }
            }
            if (status == "menunggu" || status == "diproses") {
                masihDitunggu = true
                ringkas.add("$antrean ${p.getString("label").lowercase()}")
            }
        }

        if (masihDitunggu) {
            Notif.manajer(this).notify(ID, Notif.berjalan(this, ringkas.joinToString(", ")))
        }
        return masihDitunggu
    }

    private companion object {
        const val ID = 1_000_014
        const val JEDA = 10_000L
        const val BATAS_WAKTU = 3 * 60 * 60 * 1000L
    }
}
