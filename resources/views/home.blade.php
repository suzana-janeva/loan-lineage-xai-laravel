<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Application</title>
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

<div class="container" style="max-width: 640px;">
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0">New Loan Application</h5>
        </div>
        <div class="card-body">

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('applications.submit') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Applicant Name</label>
                    <input type="text" name="applicant_name" class="form-control" value="{{ old('applicant_name') }}" required>
                </div>

                <div class="row mb-3">
                    <div class="col">
                        <label class="form-label">Age</label>
                        <input type="number" name="age" class="form-control" min="18" max="100" value="{{ old('age') }}" required>
                    </div>
                    <div class="col">
                        <label class="form-label">Credit Score</label>
                        <input type="number" name="credit_score" class="form-control" min="300" max="850" value="{{ old('credit_score') }}" required>
                        <div class="form-text">* Enter a value between 300 (poor) and 850 (excellent).</div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col">
                        <label class="form-label">Annual Income (€)</label>
                        <input type="number" name="income" class="form-control" min="0" step="0.01" value="{{ old('income') }}" required>
                    </div>
                    <div class="col">
                        <label class="form-label">Loan Amount (€)</label>
                        <input type="number" name="loan_amount" class="form-control" min="1" step="0.01" value="{{ old('loan_amount') }}" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Employment Status</label>
                    <select name="employment_status" class="form-select" required>
                        <option value="">-- Select --</option>
                        @foreach(['employed', 'self-employed', 'unemployed', 'retired'] as $status)
                            <option value="{{ $status }}" {{ old('employment_status') === $status ? 'selected' : '' }}>
                                {{ ucfirst($status) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg">Submit Application</button>
                </div>
            </form>

        </div>
    </div>
</div>

</body>
</html>
