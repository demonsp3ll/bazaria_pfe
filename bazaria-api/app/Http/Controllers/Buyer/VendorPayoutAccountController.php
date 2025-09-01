<?php
namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\VendorPayoutAccount;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VendorPayoutAccountController extends Controller
{
    private const COUNTRY_CURRENCY = [
        'MA' => 'MAD',
        'FR' => 'EUR',
        'GB' => 'GBP',
    ];

    private const IBAN_LENGTH = [
        'MA' => 28,
        'FR' => 27,
        'GB' => 22,
    ];

    private function ensureVendor(Request $request)
    {
        $user = $request->user();
        if (!$user?->vendor) {
            abort(403, 'You are not a vendor.');
        }
        return $user->vendor;
    }

    private function rules(bool $isUpdate = false): array
    {
        $req = $isUpdate ? 'sometimes|required' : 'required';

        return [
            'account_holder' => "$req|string|max:255",
            'country'        => "$req|string|size:2|in:" . implode(',', array_keys(self::COUNTRY_CURRENCY)),
            'currency'       => "$req|string|size:3",
            'bank_name'      => "$req|string|max:255",
            'bank_address'   => "$req|string|max:255",
            'swift_code'     => "$req|string|regex:/^[A-Z0-9]{8}([A-Z0-9]{3})?$/i",
            'iban'           => "$req|string|regex:/^[A-Z]{2}[0-9A-Z]{13,32}$/i",
        ];
    }

    private function normalize(array $data): array
    {
        $data['swift_code'] = strtoupper(trim($data['swift_code'] ?? ''));
        $data['iban']       = strtoupper(preg_replace('/\s+/u', '', (string)($data['iban'] ?? '')));
        $data['country']    = strtoupper(trim($data['country'] ?? ''));
        $data['currency']   = strtoupper(trim($data['currency'] ?? ''));
        $data['account_holder'] = trim((string)($data['account_holder'] ?? ''));
        $data['bank_name']      = trim((string)($data['bank_name'] ?? ''));
        $data['bank_address']   = trim((string)($data['bank_address'] ?? ''));
        return $data;
    }

    private function enforceCrossFieldRules(array $data): void
    {
        $country = $data['country'];
        $currency = $data['currency'];

        $expected = self::COUNTRY_CURRENCY[$country] ?? null;
        if (!$expected || $currency !== $expected) {
            throw ValidationException::withMessages([
                'currency' => ["Currency must match country ($country → $expected)."],
            ]);
        }

        $needLen = self::IBAN_LENGTH[$country] ?? null;
        if ($needLen && strlen($data['iban']) !== $needLen) {
            throw ValidationException::withMessages([
                'iban' => ["IBAN length must be $needLen characters for $country."],
            ]);
        }

        if (substr($data['iban'], 0, 2) !== $country) {
            throw ValidationException::withMessages([
                'iban' => ["IBAN country ($country) does not match IBAN prefix."],
            ]);
        }
    }

    
 private function mask(string $val, int $keepTail = 4): string
{
    
    $v = preg_replace('/\s+/u', '', $val);
    $len = mb_strlen($v, 'UTF-8');

    if ($v === '' || $len <= $keepTail) return $v;

    
    $masked = str_repeat('•', max(0, $len - $keepTail)) . mb_substr($v, -$keepTail, null, 'UTF-8');

    
    $out = '';
    for ($i = 0; $i < mb_strlen($masked, 'UTF-8'); $i += 4) {
        if ($i) $out .= ' ';
        $out .= mb_substr($masked, $i, 4, 'UTF-8');
    }
    return trim($out);
}


    private function toFrontend(VendorPayoutAccount $acc): array
    {
        return [
            'payout_holder'       => $this->mask((string)$acc->account_holder, 3),
            'payout_country'      => (string)$acc->country,
            'payout_currency'     => (string)$acc->currency,
            'payout_bank_name'    => (string)$acc->bank_name,
            'payout_bank_address' => $this->mask((string)$acc->bank_address, 6),
            'payout_swift'        => $this->mask((string)$acc->swift_code, 3),
            'payout_iban'         => $this->mask((string)$acc->iban, 4),
            'masked'              => true,
        ];
    }

    public function store(Request $request)
    {
        $vendor = $this->ensureVendor($request);

        $data = $request->validate($this->rules(false));
        $data = $this->normalize($data);
        $this->enforceCrossFieldRules($data);

        $acc = VendorPayoutAccount::updateOrCreate(
            ['vendor_id' => $vendor->id],
            $data + ['vendor_id' => $vendor->id]
        );

        $status = $acc->wasRecentlyCreated ? 201 : 200;
        return response()->json([
            'message' => $acc->wasRecentlyCreated ? 'Payout account created.' : 'Payout account updated.',
            'account' => $this->toFrontend($acc),
        ], $status, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function show(Request $request)
    {
        $vendor  = $this->ensureVendor($request);
        $account = VendorPayoutAccount::where('vendor_id', $vendor->id)->first();

        return response()->json([
            'account' => $account ? $this->toFrontend($account) : null,
        ], 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function update(Request $request)
    {
        $vendor = $this->ensureVendor($request);
        $acc    = VendorPayoutAccount::where('vendor_id', $vendor->id)->firstOrFail();

        $data = $request->validate($this->rules(true));
        $data = $this->normalize($data);

        if (isset($data['country']) || isset($data['currency']) || isset($data['iban'])) {
            $merged = array_merge($acc->only([
                'country','currency','iban','swift_code','account_holder','bank_name','bank_address'
            ]), $data);
            $this->enforceCrossFieldRules($this->normalize($merged));
        }

        $acc->update($data);

        return response()->json([
            'message' => 'Payout account updated.',
            'account' => $this->toFrontend($acc),
        ], 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
