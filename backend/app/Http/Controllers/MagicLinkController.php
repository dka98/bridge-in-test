<?php

namespace App\Http\Controllers;

use App\Models\MagicLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MagicLinkController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $links = $request->user()
            ->company
            ->magicLinks()
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => $links]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->validate($request, [
            'name' => 'nullable|string|max:255',
        ]);

        $company = $request->user()->company;

        $link = MagicLink::create([
            'company_id' => $company->id,
            'token' => MagicLink::generateToken(),
            'name' => $request->input('name'),
        ]);

        return response()->json([
            'data' => $link,
            'url' => $this->reportUrl($link->token),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $link = MagicLink::where('company_id', $request->user()->company_id)->findOrFail($id);
        return response()->json(['data' => $link]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $link = MagicLink::where('company_id', $request->user()->company_id)->findOrFail($id);
        $link->delete();
        return response()->json(null, 204);
    }

    private function reportUrl(string $token): string
    {
        $base = rtrim(env('FRONTEND_URL', 'http://localhost:5173'), '/');
        return "{$base}/report/{$token}";
    }
}
