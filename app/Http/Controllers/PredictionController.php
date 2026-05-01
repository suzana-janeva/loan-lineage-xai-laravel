<?php

namespace App\Http\Controllers;

use App\Models\LoanApplication;
use App\Models\Prediction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PredictionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'loan_application_id' => 'required|integer|exists:loan_applications,id',
            'model_version_id'    => 'required|integer|exists:model_versions,id',
            'result'              => 'required|string|in:APPROVED,REJECTED',
            'confidence'          => 'nullable|numeric|min:0|max:1',
        ]);

        $prediction = Prediction::create($validated);

        return response()->json($prediction->load(['loanApplication', 'modelVersion']), 201);
    }

    public function show(LoanApplication $loan): JsonResponse
    {
        $prediction = $loan->predictions()
            ->with(['modelVersion', 'featureImportances'])
            ->latest()
            ->firstOrFail();

        return response()->json($prediction);
    }
}
