<?php


namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\UserAddress;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function index(Request $req)
    {
        return response()->json(
            $req->user()->addresses()->orderByDesc('is_default')->orderByDesc('id')->get()
        );
    }

    public function store(Request $req)
    {
        $data = $this->rules($req);
        $data['user_id'] = $req->user()->id;

        return DB::transaction(function () use ($req, $data) {
            if (!empty($data['is_default'])) {
                UserAddress::where('user_id', $req->user()->id)->update(['is_default' => false]);
            }
            $addr = UserAddress::create($data);
            return response()->json(['message' => 'Address created', 'address' => $addr], 201);
        });
    }

    public function update(Request $req, $id)
    {
        $addr = UserAddress::where('user_id', $req->user()->id)->findOrFail($id);
        $data = $this->rules($req, true);

        return DB::transaction(function () use ($req, $addr, $data) {
            if (array_key_exists('is_default', $data) && $data['is_default']) {
                UserAddress::where('user_id', $req->user()->id)->update(['is_default' => false]);
            }
            $addr->update($data);
            return response()->json(['message' => 'Address updated', 'address' => $addr->fresh()]);
        });
    }

    public function destroy(Request $req, $id)
    {
        $addr = UserAddress::where('user_id', $req->user()->id)->findOrFail($id);
        $addr->delete();
        return response()->json(['message' => 'Address deleted']);
    }

    public function makeDefault(Request $req, $id)
    {
        $addr = UserAddress::where('user_id', $req->user()->id)->findOrFail($id);
        return DB::transaction(function () use ($req, $addr) {
            UserAddress::where('user_id', $req->user()->id)->update(['is_default' => false]);
            $addr->update(['is_default' => true]);
            return response()->json(['message' => 'Default set', 'address' => $addr->fresh()]);
        });
    }

    private function rules(Request $req, bool $partial = false): array
    {
        $base = [
            'label'        => ($partial ? 'sometimes|' : '') . 'nullable|string|max:50',
            'full_name'    => ($partial ? 'sometimes|' : '') . 'string|max:120',
            'phone'        => ($partial ? 'sometimes|' : '') . 'nullable|string|max:32',
            'line1'        => ($partial ? 'sometimes|' : '') . 'string|max:255',
            'line2'        => ($partial ? 'sometimes|' : '') . 'nullable|string|max:255',
            'city'         => ($partial ? 'sometimes|' : '') . 'string|max:120',
            'region'       => ($partial ? 'sometimes|' : '') . 'nullable|string|max:120',
            'postal_code'  => ($partial ? 'sometimes|' : '') . 'nullable|string|max:32',
            'country_code' => ($partial ? 'sometimes|' : '') . 'string|size:2',
            'is_default'   => ($partial ? 'sometimes|' : '') . 'boolean',
        ];
        return $req->validate($base);
    }
}
