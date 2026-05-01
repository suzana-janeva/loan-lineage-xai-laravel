<?php

namespace App\Http\Controllers;

use App\Models\LoanApplication;
use App\Models\Transformation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransformationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'loan_application_id' => 'required|integer|exists:loan_applications,id',
            'field_name'          => 'required|string|max:255',
            'old_value'           => 'nullable|string',
            'new_value'           => 'nullable|string',
            'transformation_type' => 'required|string|max:255',
        ]);

        $transformation = Transformation::create($validated);

        return response()->json($transformation, 201);
    }

    public function show(LoanApplication $loan): JsonResponse
    {
        return response()->json($loan->transformations()->latest()->get());
    }
}
