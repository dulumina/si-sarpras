<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Symfony\Component\HttpFoundation\Response;

class RegisterResponse implements RegisterResponseContract
{
    public function toResponse($request): Response
    {
        Auth::guard(config('fortify.guard'))->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->wantsJson()
            ? new JsonResponse(['message' => 'Registrasi berhasil. Akun menunggu verifikasi admin.'], 201)
            : redirect()->route('login')->with('status', 'Registrasi berhasil. Akun menunggu verifikasi admin sebelum dapat digunakan.');
    }
}
