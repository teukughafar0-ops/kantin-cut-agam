<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Support\Midtrans;
use Illuminate\Http\Request;

class PembayaranController extends Controller
{
    public function notifikasi(Request $request)
    {
        $id = $request->input('order_id');
        $pesanan = is_string($id) ? Pesanan::firstWhere('midtrans_id', $id) : null;

        if ($pesanan) {
            Midtrans::segarkan($pesanan, paksa: true);
        }

        return response()->json(['message' => 'ok']);
    }
}
