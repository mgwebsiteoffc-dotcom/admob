<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OnboardingTourController extends Controller
{
    private const VERSION = 1;

    public function complete(Request $request): JsonResponse
    {
        $data = $request->validate([
            'version' => ['required', 'integer', 'in:'.self::VERSION],
        ]);

        $request->user()->forceFill([
            'tour_completed_version' => (int) $data['version'],
            'tour_completed_at' => now(),
        ])->save();

        return response()->json(['saved' => true, 'version' => self::VERSION]);
    }
}
