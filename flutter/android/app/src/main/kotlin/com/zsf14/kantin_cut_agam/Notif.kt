package com.zsf14.kantin_cut_agam

import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.os.Build

/** Semua notifikasi aplikasi dibuat di sini. */
object Notif {
    private const val KANAL_PENTING = "pesanan_penting"
    private const val KANAL_BERJALAN = "pesanan_berjalan"

    fun tampilkan(context: Context, id: Int, judul: String, isi: String) {
        manajer(context).notify(id, buat(context, KANAL_PENTING, judul, isi).setAutoCancel(true).build())
    }

    fun berjalan(context: Context, isi: String): Notification =
        buat(context, KANAL_BERJALAN, "Memantau pesananmu", isi).setOngoing(true).build()

    fun manajer(context: Context): NotificationManager =
        context.getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager

    @Suppress("DEPRECATION")
    private fun buat(context: Context, kanal: String, judul: String, isi: String): Notification.Builder {
        val penting = kanal == KANAL_PENTING
        val pembuat = if (Build.VERSION.SDK_INT >= 26) {
            manajer(context).createNotificationChannel(
                NotificationChannel(
                    kanal,
                    if (penting) "Pesanan siap dan dibatalkan" else "Pesanan berjalan",
                    if (penting) NotificationManager.IMPORTANCE_HIGH else NotificationManager.IMPORTANCE_LOW,
                ).apply { enableVibration(penting) },
            )
            Notification.Builder(context, kanal)
        } else {
            Notification.Builder(context).apply {
                if (penting) {
                    setPriority(Notification.PRIORITY_HIGH)
                    setDefaults(Notification.DEFAULT_ALL)
                }
            }
        }
        val buka = PendingIntent.getActivity(
            context,
            0,
            Intent(context, MainActivity::class.java).addFlags(Intent.FLAG_ACTIVITY_SINGLE_TOP),
            if (Build.VERSION.SDK_INT >= 23) PendingIntent.FLAG_IMMUTABLE else 0,
        )
        return pembuat
            .setSmallIcon(R.drawable.ic_notif)
            .setColor(0xFF1D3FBB.toInt())
            .setContentTitle(judul)
            .setContentText(isi)
            .setStyle(Notification.BigTextStyle().bigText(isi))
            .setContentIntent(buka)
    }
}
