<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    // Daftar akun baru
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'phone'    => 'nullable|string|max:20',
            'password' => 'required|string|min:8',
        ]);

        $user = User::create($data);
        $user->refresh(); // supaya kolom role (default customer) ikut tampil

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Registrasi berhasil',
            'user'    => $user,
            'token'   => $token,
        ], 201);
    }

    // Masuk
    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau password salah'], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil',
            'user'    => $user,
            'token'   => $token,
        ]);
    }

    // Keluar: hapus token yang sedang dipakai
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil']);
    }

    // Data akun yang sedang login
    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    // Ubah nama dan nomor telepon (email dan role tidak bisa diubah di sini)
    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name'  => 'sometimes|required|string|max:255',
            'phone' => 'sometimes|nullable|string|max:20',
        ]);

        $request->user()->update($data);

        return response()->json($request->user()->fresh());
    }

    // Ubah password: harus menyebutkan password lama, token di perangkat lain dicabut
    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password)) {
            return response()->json(['message' => 'Password saat ini salah'], 422);
        }

        $user->update(['password' => $data['password']]);

        // Cabut semua token lain, token yang sedang dipakai tetap berlaku
        $current = $user->currentAccessToken();

        $user->tokens()
            ->when($current instanceof PersonalAccessToken, fn ($q) => $q->where('id', '!=', $current->id))
            ->delete();

        return response()->json(['message' => 'Password berhasil diubah']);
    }

    // Minta tautan atur ulang password. Balasan selalu sama supaya email terdaftar tidak bisa ditebak.
    public function forgotPassword(Request $request)
    {
        $data = $request->validate(['email' => 'required|email']);

        $status = Password::sendResetLink($data);

        $response = [
            'message' => 'Jika email terdaftar, tautan untuk mengatur ulang password sudah dikirim',
        ];

        // MODE PENGUJIAN LOKAL SAJA: kirim tautan reset di respons supaya popup langsung terbuka.
        // Aktif hanya jika APP_ENV=local DAN DEV_SHOW_RESET_LINK=true di .env.
        if (
            app()->environment('local')
            && config('makaronie.dev_show_reset_link')
            && $status === Password::RESET_LINK_SENT
        ) {
            $response['dev_reset_url'] = $request->attributes->get('dev_reset_url');
        }

        return response()->json($response);
    }

    // Atur ulang password memakai token dari tautan email
    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token'    => 'required|string',
            'email'    => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::reset($data, function ($user, $password) {
            $user->forceFill(['password' => $password])->save();
            $user->tokens()->delete();
        });

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json(['message' => 'Token tidak valid atau sudah kedaluwarsa'], 422);
        }

        return response()->json(['message' => 'Password berhasil diatur ulang. Silakan login kembali']);
    }
}