<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class UserController extends Controller
{
    public function showRegister() {
        return view("user.register");
    }

    public function register(Request $request) {
        $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $request->certus_api_key,
                'issuer-impersonate' => "lembahsarisdnbhd",
            ])
            ->get(env('CERTUS_BASE_API_URL') . '/batches', ['limit'=>10]);

        if ($response->successful()) {
            $validated = $request->validate([
                'name'     => 'required|string|max:255',
                'email'    => 'required|string|email|max:255|unique:users',
                'password' => 'required|string|min:8|confirmed',
            ]);

            return redirect()->route('landing');
        }

        $error = $response->json();

        return back()->with("api_key",$request->certus_api_key)->with('url',env('CERTUS_BASE_API_URL') . '/batches')
        ->with('error',$response->status())->with('message',$error['endUserMsg'] ?? $error['msg'] ?? 'Unknown error');
    }

    public function showLogin() {
        return view('user.login');
    }

    public function login(Request $request) {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        if (Auth::attempt($validated)) {
            $request->session()->regenerate();

            return redirect()->route('landing');
        }

        return back()->with('error', 'Incorrect login details. Please try again');
    }

    public function logout(Request $request) {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
