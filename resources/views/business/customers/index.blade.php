@extends('layouts.app')
@section('title', 'Customers')
@section('content')
<div class="card shadow-soft mb-3"><div class="card-body">
    <form method="GET" class="filter-bar">
        <div class="flex-grow-1" style="min-width:220px"><label class="form-label small fw-semibold">Search customers</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Name, phone or email"></div>
        <button class="btn btn-outline-primary"><i class="bi bi-search me-1"></i>Search</button>
        <a href="{{ route('admin.customers.index') }}" class="btn btn-light">Reset</a>
    </form>
</div></div>
<div class="card shadow-soft">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Customer</th><th>Phone</th><th>Email</th><th>Requests</th><th>Added</th><th></th></tr></thead>
            <tbody>
            @forelse ($customers as $customer)
                <tr>
                    <td class="fw-semibold">{{ $customer->name }}</td>
                    <td>{{ $customer->phone }}</td>
                    <td class="small">{{ $customer->email ?: '—' }}</td>
                    <td>{{ $customer->submissions_count }}</td>
                    <td class="small">{{ $customer->created_at->format('M d, Y') }}</td>
                    <td class="table-actions"><a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-sm btn-outline-primary">View</a></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-people"></i><h5>No customers yet</h5><p class="mb-0">Customers are created automatically when requests are submitted.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $customers->links() }}</div>
@endsection
