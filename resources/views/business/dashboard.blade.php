@extends('layouts.app')
@section('title', 'Dashboard')
@section('subtitle', $business->name . ' — business overview')
@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card stat-card shadow-soft"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon icon-blue"><i class="bi bi-inbox"></i></div>
            <div><div class="stat-value">{{ $stats['total_requests'] }}</div><div class="stat-label">Total requests</div><div class="stat-hint">{{ $stats['pending_requests'] }} pending review</div></div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card shadow-soft"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon icon-teal"><i class="bi bi-kanban"></i></div>
            <div><div class="stat-value">{{ $stats['in_progress_jobs'] }}</div><div class="stat-label">Jobs in progress</div><div class="stat-hint">{{ $stats['completed_jobs'] }} completed</div></div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card shadow-soft"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon icon-green"><i class="bi bi-cash-stack"></i></div>
            <div><div class="stat-value">{{ $settings->currency }} {{ number_format($stats['income_month'], 0) }}</div><div class="stat-label">Income this month</div><div class="stat-hint">Outstanding: {{ $settings->currency }} {{ number_format($stats['outstanding'], 0) }}</div></div>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card shadow-soft"><div class="card-body d-flex gap-3 align-items-center">
            <div class="stat-icon icon-purple"><i class="bi bi-people"></i></div>
            <div><div class="stat-value">{{ $stats['customers'] }}</div><div class="stat-label">Customers</div><div class="stat-hint">{{ $stats['staff'] }} active staff</div></div>
        </div></div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card shadow-soft mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-graph-up-arrow me-1"></i>Income vs expenses (last 6 months)</span>
                <a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-outline-primary">Reports</a>
            </div>
            <div class="card-body"><canvas id="dashMonthly" height="95"></canvas></div>
        </div>
        <div class="card shadow-soft mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-inbox me-1"></i>Recent customer requests</span>
                @if (auth()->user()->hasPermission('requests.view'))<a href="{{ route('admin.submissions.index') }}" class="btn btn-sm btn-outline-secondary">View all</a>@endif
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Reference</th><th>Customer</th><th>Form</th><th>Status</th><th>Assigned</th><th>Submitted</th></tr></thead>
                    <tbody>
                    @forelse ($recentSubmissions as $sub)
                        <tr>
                            <td class="fw-semibold small">@if (auth()->user()->hasPermission('requests.view'))<a href="{{ route('admin.submissions.show', $sub) }}" class="text-decoration-none">{{ $sub->reference_no }}</a>@else {{ $sub->reference_no }} @endif</td>
                            <td class="small">{{ $sub->customer_name }}<br><span class="text-secondary">{{ $sub->customer_phone }}</span></td>
                            <td class="small">{{ $sub->form_title }}</td>
                            <td><span class="badge bg-{{ $sub->statusBadgeClass() }}">{{ $sub->statusLabel() }}</span></td>
                            <td class="small">{{ $sub->job && $sub->job->assignee ? $sub->job->assignee->name : 'Unassigned' }}</td>
                            <td class="small text-nowrap">{{ $sub->created_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state py-4"><i class="bi bi-inbox"></i><h5>No requests yet</h5><p class="mb-0">Share your public website so customers can submit requests.</p></div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card shadow-soft mb-4">
            <div class="card-header"><i class="bi bi-pie-chart me-1"></i>Requests by status</div>
            <div class="card-body"><canvas id="dashStatus" height="190"></canvas></div>
        </div>
        <div class="card shadow-soft">
            <div class="card-header"><i class="bi bi-kanban me-1"></i>Recent jobs</div>
            <ul class="list-group list-group-flush">
                @forelse ($recentJobs as $job)
                    <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-semibold small">@if (auth()->user()->hasPermission('jobs.view'))<a href="{{ route('admin.jobs.show', $job) }}" class="text-decoration-none">{{ $job->submission->reference_no }}</a>@else {{ $job->submission->reference_no }} @endif</div>
                            <div class="small text-secondary">{{ \Illuminate\Support\Str::limit($job->title, 40) }} · {{ $job->assignee->name ?? 'Unassigned' }}</div>
                        </div>
                        <span class="badge bg-secondary">{{ $job->statusLabel() }}</span>
                    </li>
                @empty
                    <li class="list-group-item small text-secondary">No jobs yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
new Chart(document.getElementById('dashMonthly'), {
  type: 'bar',
  data: {
    labels: @json(collect($monthly)->pluck('month')),
    datasets: [
      { label: 'Income', data: @json(collect($monthly)->pluck('income')), backgroundColor: 'rgba(22,163,74,.75)', borderRadius: 5 },
      { label: 'Expenses', data: @json(collect($monthly)->pluck('expenses')), backgroundColor: 'rgba(220,38,38,.65)', borderRadius: 5 }
    ]
  },
  options: { scales: { y: { beginAtZero: true } } }
});
new Chart(document.getElementById('dashStatus'), {
  type: 'doughnut',
  data: { labels: @json(array_map(fn ($k) => \App\Models\FormSubmission::STATUSES[$k] ?? $k, array_keys($statusCounts))), datasets: [{ data: @json(array_values($statusCounts)), backgroundColor: ['#2563eb','#0ea5e9','#16a34a','#dc2626','#d97706','#0d9488','#6366f1','#22c55e','#8b5cf6','#14b8a6','#64748b'] }] },
  options: { plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } } }
});
</script>
@endpush
