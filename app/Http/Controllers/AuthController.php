<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->all();

        $baseRules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'role' => 'required|in:admin,pelanggan,arsitek',
        ];

        // role-specific rules
        if (isset($data['role']) && $data['role'] === 'arsitek') {
            $baseRules = array_merge($baseRules, [
                'skills' => 'required|array|min:1',
                'hourly_rate' => 'required|numeric|min:0',
                'experience_years' => 'required|integer|min:0',
            ]);
        }

        if (isset($data['role']) && $data['role'] === 'pelanggan') {
            $baseRules = array_merge($baseRules, [
                'phone' => 'required|string',
                'address' => 'required|string',
            ]);
        }

        // For security, admin registration must pass a secret code (set in .env)
        if (isset($data['role']) && $data['role'] === 'admin') {
            $baseRules = array_merge($baseRules, [
                'admin_code' => 'required|string',
            ]);
        }

        $validator = Validator::make($data, $baseRules);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($data['role'] === 'admin') {
            if (env('ADMIN_REGISTRATION_CODE') !== ($data['admin_code'] ?? null)) {
                return response()->json(['message' => 'Invalid admin registration code'], 403);
            }
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'skills' => isset($data['skills']) ? $data['skills'] : null,
            'portfolio' => $data['portfolio'] ?? null,
            'hourly_rate' => $data['hourly_rate'] ?? null,
            'experience_years' => $data['experience_years'] ?? null,
            'certifications' => $data['certifications'] ?? null,
            'bio' => $data['bio'] ?? null,
        ]);

        $token = $user->generateApiToken();

        return response()->json([
            'message' => 'Registered',
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');
        $validator = Validator::make($credentials, [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $credentials['email'])->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $user->generateApiToken();

        return response()->json([
            'message' => 'Logged in',
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $user->revokeApiToken();
        }
        return response()->json(['message' => 'Logged out']);
    }

    public function me(Request $request)
    {
        return response()->json($request->user());
    }
}
