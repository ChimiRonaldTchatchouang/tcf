<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NclcBand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NclcBandController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'exam' => ['sometimes', 'in:tcf,tef'],
        ]);

        $bands = NclcBand::query()
            ->where('exam', $validated['exam'] ?? 'tcf')
            ->orderBy('skill_code')
            ->orderByDesc('nclc')
            ->get(['exam', 'skill_code', 'nclc', 'min_score', 'max_score']);

        return response()->json(['data' => $bands]);
    }
}
