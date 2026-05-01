<?php

namespace App\Http\Controllers;

use App\Models\FeatureImportance;
use App\Models\Prediction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeatureImportanceController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'prediction_id'    => 'required|integer|exists:predictions,id',
            'feature_name'     => 'required|string|max:255',
            'importance_score' => 'required|numeric|min:-1|max:1',
            'explanation_text' => 'nullable|string',
        ]);

        $importance = FeatureImportance::create($validated);

        return response()->json($importance, 201);
    }

    public function show(Prediction $prediction): JsonResponse
    {
        $importances = $prediction->featureImportances()
            ->orderByDesc('importance_score')
            ->get();

        return response()->json($importances);
    }
}
