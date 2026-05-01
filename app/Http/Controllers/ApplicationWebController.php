<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class ApplicationWebController extends Controller
{
    private string $apiBase;

    public function __construct()
    {
        $this->apiBase = env('INTERNAL_API_URL', 'http://127.0.0.1:8000/api');
    }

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

        $response = Http::post("{$this->apiBase}/loans", $request->only([
            'applicant_name', 'age', 'income', 'loan_amount', 'credit_score', 'employment_status',
        ]));

        if ($response->failed()) {
            return back()->withErrors(['api' => 'Failed to process application. Please try again.'])->withInput();
        }

        $id = $response->json('loan_application.id');

        return redirect()->route('applications.result', $id);
    }

    public function index(Request $request): View
    {
        $page    = (int) $request->query('page', 1);
        $sortBy  = in_array($request->query('sort_by'), ['id', 'applicant_name', 'age', 'income', 'loan_amount', 'credit_score', 'employment_status', 'status', 'created_at']) ? $request->query('sort_by') : 'created_at';
        $sortDir = $request->query('sort_dir') === 'asc' ? 'asc' : 'desc';

        $response = Http::get("{$this->apiBase}/loans", [
            'page'     => $page,
            'per_page' => 15,
            'sort_by'  => $sortBy,
            'sort_dir' => $sortDir,
        ]);
        $payload = $response->successful() ? $response->json() : [];

        $applications = $payload['data']        ?? [];
        $currentPage  = $payload['current_page'] ?? 1;
        $lastPage     = $payload['last_page']    ?? 1;
        $total        = $payload['total']        ?? 0;

        return view('applications.index', compact('applications', 'currentPage', 'lastPage', 'total', 'sortBy', 'sortDir'));
    }

    public function result(int $id): View
    {
        $response = Http::get("{$this->apiBase}/loans/{$id}");

        abort_if($response->failed(), 404);

        $loan       = $response->json();
        $prediction = collect($loan['predictions'] ?? [])->last();

        return view('applications.result', compact('loan', 'prediction', 'id'));
    }

    public function lineage(int $id): View
    {
        $response = Http::get("{$this->apiBase}/lineage/{$id}");

        abort_if($response->failed(), 404);

        $lineage = $response->json();

        return view('applications.lineage', compact('lineage', 'id'));
    }
}
