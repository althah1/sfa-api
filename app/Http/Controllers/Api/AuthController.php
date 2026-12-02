<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $email = strtolower(trim($request->input('email', '')));
        $password = $request->input('password', '');

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (!$user) {
            return response()->json(['message' => 'Email atau kata sandi yang Anda masukkan salah.'], 401);
        }

        if ($user->locked_until && now()->lt($user->locked_until)) {
            $minutes = now()->diffInMinutes($user->locked_until) + 1;
            return response()->json(['blocked' => true, 'minutes' => $minutes], 429);
        }

        if (!Hash::check($password, $user->password)) {
            $count = ($user->failed_login_count ?? 0) + 1;
            $lockedUntil = $count >= 5 ? now()->addMinutes(15) : null;

            $user->update([
                'failed_login_count' => $lockedUntil ? 0 : $count,
                'locked_until' => $lockedUntil,
            ]);

            if ($lockedUntil) {
                return response()->json(['blocked' => true, 'minutes' => 15], 429);
            }
            return response()->json(['message' => 'Email atau kata sandi yang Anda masukkan salah.'], 401);
        }

        if ($user->status !== 'active') {
            return response()->json(['message' => 'Akun Anda terblokir / non-aktif. Hubungi Administrator.'], 403);
        }

        $user->update([
            'failed_login_count' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ]);

        // Terbitkan Bearer Token Sanctum
        $token = $user->createToken('sfa-auth-token')->plainTextToken;

        // Ambil relasi sales_id jika role = Sales
        $sales = DB::table('sales')->where('user_id', $user->id)->first();

        return response()->json([
            'ok' => true,
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'nama' => $user->nama,
                'name' => $user->nama,
                'email' => $user->email,
                'role' => strtolower($user->role),
                'status' => $user->status,
                'sales_id' => $sales?->id,
                'salesId' => $sales?->id,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Berhasil keluar dan token telah dicabut.',
        ]);
    }
}