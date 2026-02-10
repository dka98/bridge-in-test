<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $this->validate($request, [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'company_name' => 'required|string|max:255',
        ]);

        $company = Company::create(['name' => $request->company_name]);

        $user = User::create([
            'company_id' => $company->id,
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'api_token' => Str::random(60),
        ]);

        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'company_id']),
            'token' => $user->api_token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $this->validate($request, [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !app('hash')->check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        if (!$user->api_token) {
            $user->update(['api_token' => Str::random(60)]);
        }

        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'company_id']),
            'token' => $user->api_token,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'company_id']),
        ]);
    }
}
