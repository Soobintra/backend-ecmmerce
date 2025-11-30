// app/Services/KhqrService.php
<?php
namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use GuzzleHttp\Client;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class KhqrService
{
    protected string $token;
    protected string $baseUri;
    protected Client $http;

    public function __construct()
    {
        $this->token = config('services.bakong.token') ?? '';
        $this->baseUri = config('services.bakong.base_uri') ?? 'https://sit-api-bakong.nbc.gov.kh/';

        if (empty($this->token)) {
            Log::warning('Bakong token not found in config/services.php (BAKONG_TOKEN). Using empty token for local testing.');
        }

        $this->http = new Client([
            'base_uri' => $this->baseUri,
            'timeout' => 10,
            // 'verify' => false, // enable if you need to skip SSL in local test (not recommended for prod)
        ]);
    }

    /**
     * Create QR (EMV-style) string. Inputs same as Python create_qr.
     *
     * $data keys:
     * - bank_account, merchant_name, merchant_city, amount (decimal), currency, store_label,
     * - phone_number, bill_number, terminal_label, static (bool)
     */
    public function createQr(array $data): string
    {
       $defaults = [
            'bank_account' => 'thoy_kim@wing',
            'merchant_name' => 'Thoy Kim',
            'merchant_city' => 'Phnom Penh',
            'amount' => 0,
            'currency' => 'USD',
            'store_label' => 'Khmer23Shop',
            'phone_number' => '85516959242',
            'bill_number' => 'TRX' . rand(100000, 999999),
            'terminal_label' => 'Cashier-01',
            'static' => false,
        ];

        $d = array_merge($defaults, $data);

        $emv = [];

        // 00 Payload format indicator
        $emv[] = $this->tag('00', '01');

        // 01 Point of initiation: 11 static, 12 dynamic
        $emv[] = $this->tag('01', $d['static'] ? '11' : '12');

        // 29 - Merchant account info (Bakong specific)
        // A000000727 is an example RID used in EMV templates for Bakong-like implementations.
        // The Python library assembled a sub-EMV within 29; replicate with tags 00 & 01 for subfields:
        $ma = $this->tag('00', 'A000000727') . $this->tag('01', $d['bank_account']);
        $emv[] = $this->tag('29', $ma);

        // 52 - Merchant Category Code (default 0000)
        $emv[] = $this->tag('52', '0000');

        // 53 - Currency numeric
        $currencyNumeric = strtoupper($d['currency']) === 'USD' ? '840' : '116';
        $emv[] = $this->tag('53', $currencyNumeric);

        // 54 - Amount (two decimals if > 0)
        if (floatval($d['amount']) > 0) {
            $amt = number_format($d['amount'], 2, '.', '');
            $emv[] = $this->tag('54', $amt);
        }

        // 58 - Country Code
        $emv[] = $this->tag('58', 'KH');

        // 59 - Merchant Name (uppercase, max 25)
        $emv[] = $this->tag('59', Str::limit(strtoupper($d['merchant_name']), 25, ''));

        // 60 - Merchant City (uppercase, max 15)
        $emv[] = $this->tag('60', Str::limit(strtoupper($d['merchant_city']), 15, ''));

        // 62 - Additional data field template (sub-tags)
        $add = '';
        if (!empty($d['bill_number'])) $add .= $this->tag('01', $d['bill_number']);
        if (!empty($d['store_label'])) $add .= $this->tag('02', $d['store_label']);
        if (!empty($d['terminal_label'])) $add .= $this->tag('03', $d['terminal_label']);
        if ($add !== '') {
            $emv[] = $this->tag('62', $add);
        }

        // join all tags
        $payload = implode('', $emv);

        // Append CRC tag placeholder then compute CRC16-CCITT over payload + '63' + '04' (CRC tag header)
        $crcInput = $payload . '63' . '04';
        $crcValue = strtoupper($this->crc16hex($crcInput));
        $crcValue = str_pad($crcValue, 4, '0', STR_PAD_LEFT);

        $payload .= $this->tag('63', $crcValue);

        return $payload;
    }

    // helper: create tag id + len + value
    private function tag(string $id, string $value): string
    {
        $len = str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT);
        return $id . $len . $value;
    }

    // CRC16-CCITT (return hex string)
    private function crc16hex(string $input): string
    {
        $crc = 0xFFFF;
        $len = strlen($input);
        for ($i = 0; $i < $len; $i++) {
            $crc ^= ord($input[$i]) << 8;
            for ($j = 0; $j < 8; $j++) {
                if ($crc & 0x8000) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }
        return strtoupper(dechex($crc));
    }

    public function generateMd5(string $qr): string
    {
        return md5($qr);
    }

    /**
     * Generate Base64 data URI for PNG (no Imagick required).
     * returns "data:image/png;base64,...."
     */
    public function generateQrImageBase64(string $qrString, int $size = 400): string
    {
        // simple-qrcode's generate returns raw PNG bytes when format('png') used.
        $png = QrCode::format('png')->size($size)->errorCorrection('H')->generate($qrString);
        $base64 = base64_encode($png);
        return 'data:image/png;base64,' . $base64;
    }

    /**
     * If you want to save files instead, use this helper (requires write permission)
     */
    public function generateQrImageFile(string $qrString, ?string $fileName = null, int $size = 400): string
    {
        $fileName = $fileName ?? 'bakong_qr_' . md5($qrString) . '.png';
        $folder = public_path('qrcodes');
        if (!is_dir($folder)) mkdir($folder, 0755, true);
        $filePath = $folder . DIRECTORY_SEPARATOR . $fileName;

        QrCode::format('png')->size($size)->errorCorrection('H')->generate($qrString, $filePath);
        // return absolute URL
        return url('qrcodes/' . $fileName);
    }

    /**
     * Check payment via Bakong API (stub + real call if token present).
     * Returns array with at least ['status' => 'PENDING'|'PAID'|'FAILED', 'raw' => ...]
     */
    public function checkPayment(string $md5): array
    {
        // If you want to test locally without calling Bakong, return PENDING:
        // return ['status' => 'PENDING', 'raw' => null];

        // Real call example (adapt endpoint/path per Bakong docs)
        try {
            $resp = $this->http->post('/v1/khqr/checkPayment', [
                'headers' => [
                    'Authorization' => "Bearer {$this->token}",
                    'Accept' => 'application/json',
                ],
                'json' => ['md5' => $md5],
            ]);
            $body = json_decode((string) $resp->getBody(), true);
            // Map API status -> PENDING|PAID|FAILED as appropriate
            $status = $body['status'] ?? ($body['data']['status'] ?? 'PENDING');
            return ['status' => strtoupper($status), 'raw' => $body];
        } catch (\Throwable $e) {
            Log::error('Bakong checkPayment error: ' . $e->getMessage());
            return ['status' => 'PENDING', 'error' => $e->getMessage()];
        }
    }

    /**
     * Get payment full details from Bakong (calls getPayment)
     */
    public function getPayment(string $md5): array
    {
        try {
            $resp = $this->http->post('/v1/khqr/getPayment', [
                'headers' => [
                    'Authorization' => "Bearer {$this->token}",
                    'Accept' => 'application/json',
                ],
                'json' => ['md5' => $md5],
            ]);
            return json_decode((string) $resp->getBody(), true);
        } catch (\Throwable $e) {
            Log::error('Bakong getPayment error: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }
}
