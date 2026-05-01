<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Applications — Loan Lineage XAI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        th.sortable { cursor: pointer; user-select: none; white-space: nowrap; }
        th.sortable:hover { background-color: #e9ecef; }
        th.sortable .sort-icon { margin-left: 4px; opacity: 0.4; font-style: normal; }
        th.sortable.active .sort-icon { opacity: 1; }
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
        .page-item.active .page-link {
            background-color: rgb(85, 64, 175);
            border-color: rgb(85, 64, 175);
        }
        .page-link {
            color: rgb(85, 64, 175);
        }
        .page-link:hover {
            color: rgb(68, 51, 140);
        }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-primary mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('home') }}">Loan Lineage XAI</a>
        <a href="{{ route('home') }}" class="btn btn-outline-light btn-sm">New Application</a>
    </div>
</nav>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0">All Loan Applications</h5>
        @if($total > 0)
            <span class="text-muted small">{{ number_format($total) }} total</span>
        @endif
    </div>

    @if(empty($applications))
        <div class="alert alert-info">No applications yet.</div>
    @else
        <div class="card shadow-sm mb-3">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        @php
                            $cols = [
                                'id'                => '#',
                                'applicant_name'    => 'Applicant',
                                'age'               => 'Age',
                                'income'            => 'Income',
                                'loan_amount'       => 'Loan Amount',
                                'credit_score'      => 'Credit Score',
                                'employment_status' => 'Employment',
                                'created_at'        => 'Submitted',
                                'status'            => 'Status',
                            ];
                        @endphp
                        <tr>
                            @foreach($cols as $col => $label)
                                @php
                                    $isActive = $sortBy === $col;
                                    $nextDir  = ($isActive && $sortDir === 'asc') ? 'desc' : 'asc';
                                    $url      = route('applications.index', ['sort_by' => $col, 'sort_dir' => $nextDir, 'page' => 1]);
                                    $icon     = $isActive ? ($sortDir === 'asc' ? '▲' : '▼') : '⇅';
                                @endphp
                                <th class="sortable {{ $isActive ? 'active' : '' }}">
                                    <a href="{{ $url }}" class="text-decoration-none text-dark">
                                        {{ $label }}<i class="sort-icon">{{ $icon }}</i>
                                    </a>
                                </th>
                            @endforeach
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($applications as $app)
                            <tr>
                                <td>{{ $app['id'] }}</td>
                                <td>{{ $app['applicant_name'] }}</td>
                                <td>{{ $app['age'] }}</td>
                                <td>€{{ number_format($app['income'], 2) }}</td>
                                <td>€{{ number_format($app['loan_amount'], 2) }}</td>
                                <td>{{ $app['credit_score'] }}</td>
                                <td>{{ ucfirst($app['employment_label'] ?? '') }}</td>
                                <td class="text-muted small">
                                    {{ \Carbon\Carbon::parse($app['created_at'])->format('d M Y, H:i') }}
                                </td>
                                <td>
                                    @php $status = $app['status'] ?? 'pending'; @endphp
                                    <span class="badge bg-{{ $status === 'approved' ? 'success' : ($status === 'rejected' ? 'danger' : 'secondary') }}">
                                        {{ strtoupper($status) }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('applications.result', $app['id']) }}" class="btn btn-sm btn-outline-primary">Result</a>
                                    <a href="{{ route('applications.lineage', $app['id']) }}" class="btn btn-sm btn-outline-secondary">Lineage</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if($lastPage > 1)
            <nav>
                <ul class="pagination justify-content-center mb-0">

                    {{-- Previous --}}
                    <li class="page-item {{ $currentPage <= 1 ? 'disabled' : '' }}">
                        <a class="page-link" href="{{ route('applications.index', ['page' => $currentPage - 1, 'sort_by' => $sortBy, 'sort_dir' => $sortDir]) }}">
                            &laquo;
                        </a>
                    </li>

                    {{-- Page numbers --}}
                    @for($p = 1; $p <= $lastPage; $p++)
                        @if($p === 1 || $p === $lastPage || abs($p - $currentPage) <= 2)
                            <li class="page-item {{ $p === $currentPage ? 'active' : '' }}">
                                <a class="page-link" href="{{ route('applications.index', ['page' => $p, 'sort_by' => $sortBy, 'sort_dir' => $sortDir]) }}">{{ $p }}</a>
                            </li>
                        @elseif(abs($p - $currentPage) === 3)
                            <li class="page-item disabled"><span class="page-link">…</span></li>
                        @endif
                    @endfor

                    {{-- Next --}}
                    <li class="page-item {{ $currentPage >= $lastPage ? 'disabled' : '' }}">
                        <a class="page-link" href="{{ route('applications.index', ['page' => $currentPage + 1, 'sort_by' => $sortBy, 'sort_dir' => $sortDir]) }}">
                            &raquo;
                        </a>
                    </li>

                </ul>
            </nav>
        @endif
    @endif
</div>

</body>
</html>
