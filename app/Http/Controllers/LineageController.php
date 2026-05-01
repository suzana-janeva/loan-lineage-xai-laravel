<?php

namespace App\Http\Controllers;

use App\Models\LoanApplication;
use Illuminate\Http\JsonResponse;

class LineageController extends Controller
{
    public function show(LoanApplication $loan): JsonResponse
    {
        $prediction = $loan->predictions()
            ->with(['modelVersion', 'featureImportances'])
            ->latest()
            ->first();

        return response()->json([
            'application'     => $loan,
            'transformations' => $loan->transformations()->oldest()->get(),
            'model_version'   => $prediction?->modelVersion,
            'prediction'      => $prediction ? [
                'result'     => $prediction->result,
                'confidence' => $prediction->confidence,
                'created_at' => $prediction->created_at,
            ] : null,
            'feature_importance' => $prediction
                ? $prediction->featureImportances()->orderByDesc('importance_score')->get()
                : [],
        ]);
    }
}
