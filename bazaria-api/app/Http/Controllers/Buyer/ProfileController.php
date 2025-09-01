<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Exception;

class ProfileController extends Controller
{
    public function show(Request $req)
    {
        $u = $req->user()->only([
            'id', 'first_name', 'last_name', 'email', 'phone', 'avatar', 'role', 'status', 'created_at'
        ]);

        $u['avatar_url'] = $req->user()->avatar
            ? Storage::disk('public')->url($req->user()->avatar)
            : null;

        return response()->json($u);
    }

    public function update(Request $req)
    {
        $data = $req->validate([
            'first_name' => 'sometimes|string|max:120',
            'last_name'  => 'sometimes|string|max:120',
            'phone'      => 'sometimes|nullable|string|max:32',
        ]);

        $req->user()->update($data);

        return response()->json(['message' => 'Profile updated', 'user' => $req->user()->fresh()]);
    }

 public function avatar(Request $req)
{
    try {
        Log::info("Entering avatar upload function for user: " . $req->user()->id);

        
        Log::info("Validating avatar upload...");
        $validated = $req->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);
        Log::info("Avatar validated successfully for user: " . $req->user()->id);

        $user = $req->user();

        
        if (!$req->hasFile('avatar')) {
            Log::error("No avatar file found in request for user: " . $user->id);
            return response()->json(['message' => 'No file uploaded'], 400);
        }

        $file = $req->file('avatar');

        if (!$file->isValid()) {
            Log::error("Invalid avatar file for user: " . $user->id);
            return response()->json(['message' => 'Invalid file uploaded'], 400);
        }

        $fileName = $file->getClientOriginalName();
        $fileSize = $file->getSize();
        Log::info("Processing avatar file: {$fileName}, Size: {$fileSize} bytes for user: " . $user->id);

        
        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            $deleted = Storage::disk('public')->delete($user->avatar);
            Log::info("Old avatar deleted: " . ($deleted ? 'success' : 'failed') . " for user: " . $user->id);
        } else {
            Log::info("No old avatar found to delete for user: " . $user->id);
        }

        
        Log::info("Storing new avatar...");
        $path = $file->store('avatars', 'public');

        if (!$path) {
            Log::error("Failed to store avatar file for user: " . $user->id);
            return response()->json(['message' => 'Failed to store file'], 500);
        }

        Log::info("Avatar file stored at path: " . $path . " for user: " . $user->id);

        
        Log::info("Updating avatar path in database for user: " . $user->id);
        $updateResult = $user->update(['avatar' => $path]);

        if (!$updateResult) {
            Log::error("Failed to update user avatar in database for user: " . $user->id);
            
            Storage::disk('public')->delete($path);
            return response()->json(['message' => 'Failed to update avatar in database'], 500);
        }

        Log::info("Avatar updated successfully in database for user: " . $user->id);

        
        $avatarUrl = Storage::disk('public')->url($path);

        Log::info("Returning avatar URL: " . $avatarUrl);

        return response()->json([
            'message' => 'Avatar updated successfully',
            'avatar'  => $path,
            'avatar_url' => $avatarUrl,
        ], 200);

    } catch (Exception $e) {
        Log::error("Avatar upload exception for user " . $req->user()->id . ": " . $e->getMessage());
        Log::error("Stack trace: " . $e->getTraceAsString());

        return response()->json([
            'message' => 'Avatar upload failed: ' . $e->getMessage()
        ], 500);
    }
}

}
