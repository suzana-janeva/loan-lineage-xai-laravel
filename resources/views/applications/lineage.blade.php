<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Lineage #{{ $id }} — Loan Lineage XAI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --bs-primary: #6f42c1;
            --bs-primary-rgb: 111, 66, 193;
            --bs-link-color: #6f42c1;
            --bs-link-hover-color: #58359a;
        }
        .btn-outline-primary {
            --bs-btn-color: #6f42c1;
            --bs-btn-border-color: #6f42c1;
            --bs-btn-hover-bg: #6f42c1;
            --bs-btn-hover-border-color: #6f42c1;
            --bs-btn-active-bg: #58359a;
            --bs-btn-active-border-color: #58359a;
        }
        .btn-outline-secondary {
            --bs-btn-color: #6f42c1;
            --bs-btn-border-color: #6f42c1;
            --bs-btn-hover-bg: #6f42c1;
            --bs-btn-hover-border-color: #6f42c1;
            --bs-btn-active-bg: #58359a;
            --bs-btn-active-border-color: #58359a;
        }
        .timeline { border-left: 3px solid #6f42c1; padding-left: 1.5rem; }
        .timeline-step { position: relative; margin-bottom: 2rem; }
        .timeline-step::before {
            content: '';
            width: 14px; height: 14px;
            background: #6f42c1;
            border-radius: 50%;
            position: absolute;
            left: -1.9rem; top: 4px;
        }
        .bar-fill { height: 10px; border-radius: 4px; transition: width .4s; }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('home') }}">Loan Lineage XAI</a>
        <div class="d-flex gap-2">
            <a href="{{ route('applications.result', $id) }}" class="btn btn-outline-light btn-sm">Result</a>
            <a href="{{ route('applications.index') }}" class="btn btn-outline-light btn-sm">All Applications</a>
        </div>
    </div>
</nav>

<div class="container" style="max-width: 820px;">

    <h5 class="mb-4">Full Audit Trail — Application #{{ $id }}</h5>

    <div class="timeline">

        {{-- Step 1: Application --}}
        <div class="timeline-step">
            <h6 class="fw-bold text-primary">1. Original Application</h6>
            <div class="card shadow-sm">
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Applicant</dt>
                        <dd class="col-sm-8">{{ $lineage['application']['applicant_name'] }}</dd>

                        <dt class="col-sm-4">Age</dt>
                        <dd class="col-sm-8">{{ $lineage['application']['age'] }}</dd>

                        <dt class="col-sm-4">Income</dt>
                        <dd class="col-sm-8">€{{ number_format($lineage['application']['income'], 2) }}</dd>

                        <dt class="col-sm-4">Loan Amount</dt>
                        <dd class="col-sm-8">€{{ number_format($lineage['application']['loan_amount'], 2) }}</dd>

                        <dt class="col-sm-4">Credit Score</dt>
                        <dd class="col-sm-8">{{ $lineage['application']['credit_score'] }}</dd>

                        <dt class="col-sm-4">Employment</dt>
                        <dd class="col-sm-8">{{ ucfirst($lineage['application']['employment_label'] ?? '') }}</dd>

                        <dt class="col-sm-4">Submitted</dt>
                        <dd class="col-sm-8">{{ \Carbon\Carbon::parse($lineage['application']['created_at'])->format('d M Y, H:i') }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        {{-- Step 2: Transformations --}}
        <div class="timeline-step">
            <h6 class="fw-bold text-primary">2. Data Transformations</h6>
            @if(empty($lineage['transformations']))
                <p class="text-muted small">No transformations recorded.</p>
            @else
                <div class="card shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Field</th>
                                    <th>Old Value</th>
                                    <th>New Value</th>
                                    <th>Type</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($lineage['transformations'] as $t)
                                    <tr>
                                        <td><code>{{ $t['field_name'] }}</code></td>
                                        <td class="text-muted">{{ $t['old_value'] }}</td>
                                        <td>{{ $t['new_value'] }}</td>
                                        <td><span class="badge bg-secondary">{{ $t['transformation_type'] }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        {{-- Step 3: Model Version --}}
        <div class="timeline-step">
            <h6 class="fw-bold text-primary">3. Model Used</h6>
            @if($lineage['model_version'])
                <div class="card shadow-sm">
                    <div class="card-body small">
                        <dl class="row mb-0">
                            <dt class="col-sm-4">Version</dt>
                            <dd class="col-sm-8">{{ $lineage['model_version']['version_name'] }}</dd>

                            <dt class="col-sm-4">Algorithm</dt>
                            <dd class="col-sm-8">{{ $lineage['model_version']['algorithm'] }}</dd>

                            <dt class="col-sm-4">Status</dt>
                            <dd class="col-sm-8">
                                <span class="badge bg-{{ $lineage['model_version']['status'] === 'active' ? 'success' : 'secondary' }}">
                                    {{ $lineage['model_version']['status'] }}
                                </span>
                            </dd>
                        </dl>
                    </div>
                </div>
            @else
                <p class="text-muted small">No model version recorded.</p>
            @endif
        </div>

        {{-- Step 4: Prediction --}}
        <div class="timeline-step">
            <h6 class="fw-bold text-primary">4. Prediction Result</h6>
            @if($lineage['prediction'])
                @php $isApproved = $lineage['prediction']['result'] === 'APPROVED'; @endphp
                <div class="card shadow-sm border-{{ $isApproved ? 'success' : 'danger' }}">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3">
                            <span class="fs-4 fw-bold text-{{ $isApproved ? 'success' : 'danger' }}">
                                {{ $lineage['prediction']['result'] }}
                            </span>
                            <div>
                                <div class="text-muted small">Confidence</div>
                                <div class="fw-semibold">
                                    {{ number_format($lineage['prediction']['confidence'] * 100, 1) }}%
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <p class="text-muted small">No prediction recorded.</p>
            @endif
        </div>

        {{-- Step 5: SHAP Feature Importance --}}
        <div class="timeline-step">
            <h6 class="fw-bold text-primary">5. SHAP Feature Importance</h6>
            @if(empty($lineage['feature_importance']))
                <p class="text-muted small">No explanations recorded.</p>
            @else
                <div class="card shadow-sm">
                    <div class="card-body">
                        @php
                            $maxScore = collect($lineage['feature_importance'])->max(fn($f) => abs($f['importance_score']));
                        @endphp
                        @foreach($lineage['feature_importance'] as $feature)
                            @php
                                $score    = $feature['importance_score'];
                                $pct      = $maxScore > 0 ? (abs($score) / $maxScore) * 100 : 0;
                                $positive = $score >= 0;
                            @endphp
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="fw-semibold">{{ $feature['feature_name'] }}</span>
                                    <span class="text-{{ $positive ? 'success' : 'danger' }}">
                                        {{ $positive ? '+' : '' }}{{ number_format($score, 6) }}
                                    </span>
                                </div>
                                <div class="bg-light rounded" style="height:10px;">
                                    <div class="bar-fill bg-{{ $positive ? 'success' : 'danger' }}"
                                         style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        @endforeach
                        <p class="text-muted small mb-0 mt-2">
                            Positive scores push toward APPROVED. Negative scores push toward REJECTED.
                        </p>
                    </div>
                </div>
            @endif
        </div>

    </div>{{-- end timeline --}}

</div>

</body>
</html>
