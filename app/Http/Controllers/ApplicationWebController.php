<?php

namespace App\Http\Controllers;

use App\Models\LoanApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationWebController extends Controller
{
    public function home(): View
    {
        return view('home');
    }

    public function submit(Request $request): RedirectResponse
    {
        $request->validate([
            'applicant_name'    => 'required|string|max:255',
            'age'               => 'required|integer|min:18|max:100',
            'income'            => 'required|numeric|min:0',
            'loan_amount'       => 'required|numeric|min:1',
            'credit_score'      => 'required|integer|min:300|max:850',
            'employment_status' => 'required|string|in:employed,self-employed,unemployed,retired',
        ]);

        $apiController = app(LoanApplicationController::class);
        $response      = $apiController->store($request);
        $data          = $response->getData(true);

        if ($response->getStatusCode() !== 201) {
            return back()
                ->withErrors(['api' => $data['error'] ?? 'Failed to process application. Please try again.'])
                ->withInput();
        }

        return redirect()->route('applications.result', $data['loan_application']['id']);
    }

    public function index(Request $request): View
    {
        $sortBy  = in_array($request->query('sort_by'), ['id', 'applicant_name', 'age', 'income', 'loan_amount', 'credit_score', 'employment_status', 'status', 'created_at'])
            ? $request->query('sort_by')
            : 'created_at';
        $sortDir = $request->query('sort_dir') === 'asc' ? 'asc' : 'desc';

        $paginator    = LoanApplication::orderBy($sortBy, $sortDir)->paginate(15);
        $applications = collect($paginator->items())->map->toArray()->all();
        $currentPage  = $paginator->currentPage();
        $lastPage     = $paginator->lastPage();
        $total        = $paginator->total();

        return view('applications.index', compact('applications', 'currentPage', 'lastPage', 'total', 'sortBy', 'sortDir'));
    }

    public function result(int $id): View
    {
        $loan       = LoanApplication::with(['transformations', 'predictions'])->findOrFail($id);
        $prediction = $loan->predictions->last()?->toArray();

        return view('applications.result', [
            'loan'       => $loan->toArray(),
            'prediction' => $prediction,
            'id'         => $id,
        ]);
    }

    public function lineage(int $id): View
    {
        $loan       = LoanApplication::findOrFail($id);
        $prediction = $loan->predictions()->with(['modelVersion', 'featureImportances'])->latest()->first();

        $lineage = [
            'application'        => $loan->toArray(),
            'transformations'    => $loan->transformations()->oldest()->get()->toArray(),
            'model_version'      => $prediction?->modelVersion?->toArray(),
            'prediction'         => $prediction ? [
                'result'     => $prediction->result,
                'confidence' => $prediction->confidence,
                'created_at' => $prediction->created_at,
            ] : null,
            'feature_importance' => $prediction
                ? $prediction->featureImportances()->orderByDesc('importance_score')->get()->toArray()
                : [],
        ];

        return view('applications.lineage', compact('lineage', 'id'));
    }
}
