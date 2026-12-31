package com.zsf14.kantin_cut_agam

import android.Manifest
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel

/** Jembatan antara Flutter dan notifikasi Android. */
class MainActivity : FlutterActivity() {
    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "kantin/pantau")
            .setMethodCallHandler { call, result ->
                when (call.method) {
                    "mulai" -> {
                        mintaIzin()
                        val niat = Intent(this, PantauService::class.java)
                            .putExtra("server", call.argument<String>("server"))
                            .putExtra("token", call.argument<String>("token"))
                        try {
                            if (Build.VERSION.SDK_INT >= 26) startForegroundService(niat) else startService(niat)
                            result.success(true)
                        } catch (e: RuntimeException) {
                            // Android menolak layanan baru saat aplikasi sudah di latar belakang.
                            result.success(false)
                        }
                    }
                    "berhenti" -> {
                        stopService(Intent(this, PantauService::class.java))
                        result.success(true)
                    }
                    "izin" -> {
                        mintaIzin()
                        result.success(true)
                    }
                    "beritahu" -> {
                        Notif.tampilkan(
                            this,
                            call.argument<Int>("id") ?: 1,
                            call.argument<String>("judul") ?: "",
                            call.argument<String>("isi") ?: "",
                        )
                        result.success(true)
                    }
                    else -> result.notImplemented()
                }
            }
    }

    private fun mintaIzin() {
        if (Build.VERSION.SDK_INT >= 33 &&
            checkSelfPermission(Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
        ) {
            requestPermissions(arrayOf(Manifest.permission.POST_NOTIFICATIONS), 14)
        }
    }
}
