<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Result — Loan Lineage XAI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --bs-primary: rgb(85, 64, 175);
            --bs-primary-rgb: 85, 64, 175;
            --bs-link-color: rgb(85, 64, 175);
            --bs-link-hover-color: rgb(68, 51, 140);
        }
        .btn-outline-primary {
            --bs-btn-color: rgb(85, 64, 175);
            --bs-btn-border-color: rgb(85, 64, 175);
            --bs-btn-hover-bg: rgb(85, 64, 175);
            --bs-btn-hover-border-color: rgb(85, 64, 175);
            --bs-btn-active-bg: rgb(68, 51, 140);
            --bs-btn-active-border-color: rgb(68, 51, 140);
        }
        .btn-outline-secondary {
            --bs-btn-color: rgb(85, 64, 175);
            --bs-btn-border-color: rgb(85, 64, 175);
            --bs-btn-hover-bg: rgb(85, 64, 175);
            --bs-btn-hover-border-color: rgb(85, 64, 175);
            --bs-btn-active-bg: rgb(68, 51, 140);
            --bs-btn-active-border-color: rgb(68, 51, 140);
        }
        .btn-primary {
            --bs-btn-bg: rgb(85, 64, 175);
            --bs-btn-border-color: rgb(85, 64, 175);
            --bs-btn-hover-bg: rgb(68, 51, 140);
            --bs-btn-hover-border-color: rgb(68, 51, 140);
        }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('home') }}">Loan Lineage XAI</a>
        <a href="{{ route('applications.index') }}" class="btn btn-outline-light btn-sm">All Applications</a>
    </div>
</nav>

<div class="container" style="max-width: 680px;">

    @php
        $result     = $prediction['result'] ?? 'PENDING';
        $confidence = $prediction['confidence'] ?? null;
        $isApproved = $result === 'APPROVED';
    @endphp

    {{-- Decision banner --}}
    <div class="card shadow-sm mb-4 border-0">
        <div class="card-body text-center py-5 bg-{{ $isApproved ? 'success' : 'danger' }} text-white rounded">
            <h1 class="display-4 fw-bold">{{ $result }}</h1>
            @if($confidence)
                <p class="mb-0 fs-5">Confidence: {{ number_format($confidence * 100, 1) }}%</p>
            @endif
        </div>
    </div>

    {{-- Application details --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">Application Details</div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4">Applicant</dt>
                <dd class="col-sm-8">{{ $loan['applicant_name'] }}</dd>

                <dt class="col-sm-4">Age</dt>
                <dd class="col-sm-8">{{ $loan['age'] }}</dd>

                <dt class="col-sm-4">Annual Income</dt>
                <dd class="col-sm-8">€{{ number_format($loan['income'], 2) }}</dd>

                <dt class="col-sm-4">Loan Amount</dt>
                <dd class="col-sm-8">€{{ number_format($loan['loan_amount'], 2) }}</dd>

                <dt class="col-sm-4">Credit Score</dt>
                <dd class="col-sm-8">{{ $loan['credit_score'] }}</dd>

                <dt class="col-sm-4">Employment</dt>
                <dd class="col-sm-8">{{ ucfirst($loan['employment_label'] ?? '') }}</dd>
            </dl>
        </div>
    </div>

    {{-- Actions --}}
    <div class="d-flex gap-2">
        <a href="{{ route('applications.lineage', $id) }}" class="btn btn-outline-primary">View Full Lineage</a>
        <a href="{{ route('home') }}" class="btn btn-outline-secondary">New Application</a>
        <a href="{{ route('applications.index') }}" class="btn btn-outline-secondary">All Applications</a>
    </div>

</div>

</body>
</html>
