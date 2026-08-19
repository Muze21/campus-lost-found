@extends('layouts.app')
@section('title', 'Admin Reports — Campus Lost & Found')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Manage Reports</h1>
        <a href="{{ route('admin.dashboard') }}" class="text-sm text-indigo-600 hover:text-indigo-700">← Back to Dashboard</a>
    </div>

    {{-- Filter --}}
    <form method="GET" class="bg-white rounded-xl shadow-sm border border-gray-200 p-4 flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Search</label>
            <input type="text" name="keyword" value="{{ $filters['keyword'] ?? '' }}" placeholder="Search..." class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Type</label>
            <select name="type" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                <option value="">All</option>
                <option value="lost" {{ ($filters['type'] ?? '') === 'lost' ? 'selected' : '' }}>Lost</option>
                <option value="found" {{ ($filters['type'] ?? '') === 'found' ? 'selected' : '' }}>Found</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
            <select name="status" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                <option value="">All</option>
                @foreach(\App\Models\Report::STATUSES as $s)
                    <option value="{{ $s }}" {{ ($filters['status'] ?? '') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Filter</button>
    </form>

    {{-- Reports Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">ID</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">Title</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">Type</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">User</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">Status</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">Date</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($reports as $report)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-500">{{ $report->id }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('reports.show', $report) }}" class="font-medium text-gray-900 hover:text-indigo-600">{{ Str::limit($report->title, 35) }}</a>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-xs px-1.5 py-0.5 rounded {{ $report->type === 'lost' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">{{ ucfirst($report->type) }}</span>
                            </td>
                            <td class="px-4 py-3 text-gray-500">{{ $report->user->name ?? 'Anonymous' }}</td>
                            <td class="px-4 py-3">
                                <span class="text-xs px-1.5 py-0.5 rounded bg-gray-100 text-gray-600">{{ ucfirst($report->status) }}</span>
                            </td>
                            <td class="px-4 py-3 text-gray-500">{{ $report->created_at->format('M d, Y') }}</td>
                            <td class="px-4 py-3">
                                @if($report->status !== 'closed')
                                    <form method="POST" action="{{ route('admin.reports.moderate', $report) }}" class="inline" onsubmit="return confirm('Close this report?')">
                                        @csrf
                                        <input type="hidden" name="action" value="close">
                                        <input type="hidden" name="reason" value="Admin moderation">
                                        <button type="submit" class="text-xs text-red-600 hover:text-red-700 font-medium">Close</button>
                                    </form>
                                @endif
                                @if($report->image_path)
                                    <form method="POST" action="{{ route('admin.reports.moderate', $report) }}" class="inline ml-2" onsubmit="return confirm('Remove image?')">
                                        @csrf
                                        <input type="hidden" name="action" value="remove_image">
                                        <input type="hidden" name="reason" value="Inappropriate content">
                                        <button type="submit" class="text-xs text-orange-600 hover:text-orange-700 font-medium">Remove Image</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No reports found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $reports->links() }}
</div>
@endsection
