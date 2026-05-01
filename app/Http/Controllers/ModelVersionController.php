<?php

namespace App\Http\Controllers;

use App\Models\ModelVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ModelVersionController extends Controller
{
    public function index(): JsonResponse
    {
        $versions = ModelVersion::latest()->get();

        return response()->json($versions);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'version_name' => 'required|string|max:255|unique:model_versions,version_name',
            'n_estimators' => 'required|integer|min:1',
            'max_depth'    => 'nullable|integer|min:1',
            'status'       => 'sometimes|string|in:active,inactive,deprecated',
        ]);

        $flaskUrl = config('services.flask.url');

        // Train the model in Flask
        $trainResponse = Http::post("{$flaskUrl}/train", [
            'version_name' => $validated['version_name'],
            'n_estimators' => $validated['n_estimators'],
            'max_depth'    => $validated['max_depth'] ?? null,
        ]);

        if ($trainResponse->failed()) {
            return response()->json(['error' => 'Flask training failed: ' . $trainResponse->body()], 502);
        }

        $trainData = $trainResponse->json();

        // Save to model_versions with accuracy and hyperparameters
        $version = ModelVersion::create([
            'version_name' => $validated['version_name'],
            'algorithm'    => 'RandomForest',
            'accuracy'     => $trainData['accuracy'],
            'description'  => json_encode([
                'n_estimators' => $validated['n_estimators'],
                'max_depth'    => $validated['max_depth'] ?? null,
                'samples'      => $trainData['samples'],
            ]),
            'status'       => $validated['status'] ?? 'active',
        ]);

        return response()->json([
            'model_version' => $version,
            'training'      => $trainData,
        ], 201);
    }
}
