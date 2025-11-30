<?php
namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\KhqrService;
use App\Models\BakongTransaction;
use Illuminate\Support\Facades\Log;

class KhqrController extends Controller
{
    protected KhqrService $khqr;

    public function __construct(KhqrService $khqr)
    {
        $this->khqr = $khqr;
    }

    // POST /api/client/bakong/create
    public function create(Request $request)
    {
        $payload = $request->validate([
            'amount' => 'nullable|numeric|min:0',
            'merchant_name' => 'required|string',
            'merchant_city' => 'required|string',
            'currency' => 'nullable|string',
            'bank_account' => 'nullable|string',
            'store_label' => 'nullable|string',
            'phone_number' => 'nullable|string',
            'bill_number' => 'nullable|string',
            'terminal_label' => 'nullable|string',
            'static' => 'nullable|boolean',
        ]);

        // create QR string
        $qr = $this->khqr->createQr($payload);

        // generate md5
        $md5 = $this->khqr->generateMd5($qr);

        // generate base64 QR image (no file) - easiest for front-end
        $qrImage = $this->khqr->generateQrImageBase64($qr);

        // persist tx
        $tx = BakongTransaction::create([
            'md5' => $md5,
            'qr_string' => $qr,
            'amount' => $payload['amount'] ?? 0,
            'currency' => $payload['currency'] ?? 'KHR',
            'merchant_name' => $payload['merchant_name'],
            'merchant_city' => $payload['merchant_city'],
            'status' => 'PENDING',
            'meta' => $payload,
        ]);

        return response()->json([
            'qr_string' => $qr,
            'qr_image' => $qrImage,
            'md5' => $md5,
            'transaction_id' => $tx->id,
        ]);
    }

    // GET /api/client/bakong/status/{md5}
    public function status($md5)
    {
        // try loading saved tx
        $tx = BakongTransaction::where('md5', $md5)->first();
        if (!$tx) {
            return response()->json(['status' => 'NOT_FOUND'], 404);
        }

        // call Bakong checkPayment (or use mock)
        $result = $this->khqr->checkPayment($md5);

        // if result says PAID, update DB (map your provider's status)
        $apiStatus = strtoupper($result['status'] ?? 'PENDING');

        if ($apiStatus === 'PAID' || $apiStatus === 'SUCCESS') {
            $tx->status = 'PAID';
            $tx->save();
        }

        return response()->json([
            'status' => $tx->status,
            'raw' => $result['raw'] ?? ($result['error'] ?? null),
        ]);
    }

    // GET /api/client/bakong/get/{md5}
    public function getPayment($md5)
    {
        $tx = BakongTransaction::where('md5', $md5)->first();
        if (!$tx) {
            return response()->json(['status' => 'NOT_FOUND'], 404);
        }

        $details = $this->khqr->getPayment($md5);
        return response()->json([
            'status' => $tx->status,
            'details' => $details,
        ]);
    }
}
