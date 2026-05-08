<?php

namespace App\Http\Controllers;

use App\Models\FeatureImportance;
use App\Models\LoanApplication;
use App\Models\ModelVersion;
use App\Models\Prediction;
use App\Models\Transformation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class LoanApplicationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage  = (int) $request->query('per_page', 15);
        $sortBy   = in_array($request->query('sort_by'), ['id', 'applicant_name', 'age', 'income', 'loan_amount', 'credit_score', 'employment_status', 'status', 'created_at']) ? $request->query('sort_by') : 'created_at';
        $sortDir  = $request->query('sort_dir') === 'asc' ? 'asc' : 'desc';

        $applications = LoanApplication::orderBy($sortBy, $sortDir)->paginate($perPage);

        return response()->json($applications);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'applicant_name'    => 'required|string|max:255',
            'age'               => 'required|integer|min:18|max:100',
            'income'            => 'required|numeric|min:0',
            'loan_amount'       => 'required|numeric|min:1',
            'credit_score'      => 'required|integer|min:300|max:850',
            'employment_status' => 'required|string|in:employed,self-employed,unemployed,retired',
        ]);

        // 1. Capture raw input before any processing
        $raw = $request->only(['income', 'age', 'credit_score', 'employment_status']);

        // 2. Apply transformations
        $validated['income']            = (float) $validated['income'];
        $validated['age']               = (int)   $validated['age'];
        $validated['credit_score']      = (int)   $validated['credit_score'];
        $validated['employment_status'] = LoanApplication::encodeEmployment($validated['employment_status']);

        // 3. Save loan application
        $application = LoanApplication::create($validated);

        // 4. Record each transformation
        $transformationDefs = [
            ['field' => 'income',            'type' => 'type_conversion'],
            ['field' => 'age',               'type' => 'type_conversion'],
            ['field' => 'credit_score',      'type' => 'type_conversion'],
            ['field' => 'employment_status', 'type' => 'normalization'],
        ];

        $transformations = [];
        foreach ($transformationDefs as $def) {
            $field = $def['field'];
            $transformations[] = Transformation::create([
                'loan_application_id' => $application->id,
                'field_name'          => $field,
                'old_value'           => (string) $raw[$field],
                'new_value'           => (string) $validated[$field],
                'transformation_type' => $def['type'],
            ]);
        }

        $flaskUrl = config('services.flask.url');

        // 5. Resolve latest active model version
        $modelVersion = ModelVersion::where('status', 'active')->latest()->first()
            ?? ModelVersion::firstOrCreate(
                ['version_name' => 'rf-v1'],
                ['algorithm' => 'RandomForest', 'status' => 'active']
            );

        $payload = [
            'version_name'      => $modelVersion->version_name,
            'age'               => $validated['age'],
            'income'            => $validated['income'],
            'loan_amount'       => $validated['loan_amount'],
            'credit_score'      => $validated['credit_score'],
            'employment_status' => $validated['employment_status'],
        ];

        // 6. Call Flask /predict with version
        $predictResponse = Http::post("{$flaskUrl}/predict", $payload);

        if ($predictResponse->failed()) {
            return response()->json(['error' => 'Prediction service unavailable.'], 502);
        }

        $predictData = $predictResponse->json();

        // 7. Save prediction
        $prediction = Prediction::create([
            'loan_application_id' => $application->id,
            'model_version_id'    => $modelVersion->id,
            'result'              => $predictData['result'],
            'confidence'          => $predictData['confidence'],
        ]);

        // Update loan application status to match prediction result
        $application->update([
            'status' => strtolower($predictData['result']),
        ]);

        // 6. Call Flask /explain
        $explainResponse = Http::post("{$flaskUrl}/explain", $payload);
        $explainData     = $explainResponse->successful() ? $explainResponse->json() : [];

        // 7. Save feature importance scores
        $importances = [];
        foreach ($explainData['features'] ?? [] as $feature) {
            $importances[] = FeatureImportance::create([
                'prediction_id'    => $prediction->id,
                'feature_name'     => $feature['feature_name'],
                'importance_score' => $feature['importance_score'],
                'explanation_text' => "Base value: " . ($explainData['base_value'] ?? 0),
            ]);
        }

        return response()->json([
            'loan_application'   => $application,
            'transformations'    => $transformations,
            'prediction'         => $prediction,
            'feature_importance' => $importances,
        ], 201);
    }

    public function storeSimple(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'applicant_name'    => 'required|string|max:255',
            'age'               => 'required|integer|min:18|max:100',
            'income'            => 'required|numeric|min:0',
            'loan_amount'       => 'required|numeric|min:1',
            'credit_score'      => 'required|integer|min:300|max:850',
            'employment_status' => 'required|string|in:employed,self-employed,unemployed,retired',
        ]);

        $validated['employment_status'] = LoanApplication::encodeEmployment($validated['employment_status']);

        $application = LoanApplication::create($validated);

        return response()->json($application, 201);
    }

    public function show(LoanApplication $loan): JsonResponse
    {
        return response()->json($loan->load(['transformations', 'predictions']));
    }
}
