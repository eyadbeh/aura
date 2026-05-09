@extends('admin.layouts.app')
@section('page-title', 'Customers')

@section('content')
<form method="GET" class="flex gap-3 mb-6">
    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search by name or phone..." class="px-4 py-2 rounded-lg border text-sm flex-1" style="background-color: var(--bg-secondary); border-color: var(--border-color); color: var(--text-primary);">
    <button type="submit" class="px-4 py-2 text-sm font-medium text-white rounded-lg" style="background-color: var(--accent);">Search</button>
</form>

<div class="rounded-xl border overflow-hidden" style="background-color: var(--card-bg); border-color: var(--card-border);">
    <table class="w-full text-sm">
        <thead><tr style="background-color: var(--bg-tertiary);">
            <th class="text-left px-4 py-3 font-medium" style="color: var(--text-muted);">Name</th>
            <th class="text-left px-4 py-3 font-medium hidden sm:table-cell" style="color: var(--text-muted);">Phone</th>
            <th class="text-left px-4 py-3 font-medium hidden md:table-cell" style="color: var(--text-muted);">City</th>
            <th class="text-left px-4 py-3 font-medium" style="color: var(--text-muted);">Orders</th>
            <th class="text-right px-4 py-3 font-medium" style="color: var(--text-muted);">Joined</th>
        </tr></thead>
        <tbody>
            @forelse($customers as $customer)
            <tr class="border-t cursor-pointer hover:opacity-80" style="border-color: var(--border-color);" onclick="window.location='{{ route('admin.customers.show', $customer) }}'">
                <td class="px-4 py-3 font-medium" style="color: var(--text-primary);">{{ $customer->full_name }}</td>
                <td class="px-4 py-3 hidden sm:table-cell" style="color: var(--text-secondary);">{{ $customer->phone }}</td>
                <td class="px-4 py-3 hidden md:table-cell" style="color: var(--text-muted);">{{ $customer->city }}</td>
                <td class="px-4 py-3" style="color: var(--accent);">{{ $customer->orders_count }}</td>
                <td class="px-4 py-3 text-right text-xs" style="color: var(--text-muted);">{{ $customer->created_at?->format('M d, Y') }}</td>
            </tr>
            @empty
            <tr><td colspan="5" class="px-4 py-8 text-center" style="color: var(--text-muted);">No customers found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $customers->withQueryString()->links() }}</div>
@endsection
