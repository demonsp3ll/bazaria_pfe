<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VendorApplicationController extends Controller
{
    public function store(Request $request)
    {


           $user = $request->user();

      
if ($user->role === 'vendor') {
    $existingVendor = Vendor::where('user_id', $user->id)->first();
    return response()->json([
        'message' => 'Vendor already exists.',
        'vendor' => $existingVendor,
    ], 200); 
}
        $request->validate([
            'shop_name' => 'required|string|unique:vendors,shop_name',
            'shop_description' => 'nullable|string',
            'business_email' => 'required|email',
            'business_phone' => 'required|string',
            'business_address' => 'nullable|string',
            'tax_id' => 'nullable|string',
        ]);

     

        
        $slug = Str::slug($request->shop_name);
        if (Vendor::where('shop_slug', $slug)->exists()) {
            return response()->json(['message' => 'Shop slug already taken.'], 400);
        }

        $vendor = Vendor::create([
            'user_id' => $user->id,
            'shop_name' => $request->shop_name,
            'shop_slug' => $slug,
            'shop_description' => $request->shop_description,
            'shop_logo' => null, 
            'shop_banner' => null,
            'business_email' => $request->business_email,
            'business_phone' => $request->business_phone,
            'business_address' => $request->business_address,
            'tax_id' => $request->tax_id,
            'status' => 'pending',
            'commission_rate' => 10.00,
        ]);

        
        $user->update(['role' => 'vendor']);

        return response()->json([
            'message' => 'Vendor registration submitted successfully.',
            'vendor' => $vendor,
        ], 201);
    }

    public function update(Request $request)
{
    $user = $request->user();
    $vendor = Vendor::where('user_id', $user->id)->firstOrFail();
    
    $request->validate([
        'shop_name' => 'sometimes|string|unique:vendors,shop_name,' . $vendor->id,
        'shop_description' => 'sometimes|string|nullable',
        'business_email' => 'sometimes|email',
        'business_phone' => 'sometimes|string',
        'business_address' => 'sometimes|string|nullable',
        'tax_id' => 'sometimes|string|nullable',
    ]);
    
    $vendor->update($request->only([
        'shop_name', 'shop_description', 'business_email', 
        'business_phone', 'business_address', 'tax_id'
    ]));
    
    return response()->json([
        'message' => 'Vendor updated successfully.',
        'vendor' => $vendor->fresh()
    ]);
}
}
