@extends('layouts.app')
@section('title', 'Audit Logs — Campus Lost & Found')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">Audit Logs</h1>
        <a href="{{ route('admin.dashboard') }}" class="text-sm text-indigo-600 hover:text-indigo-700">← Back to Dashboard</a>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">Time</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">User</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">Action</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">Resource</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">IP</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ $log->created_at->format('M d, H:i:s') }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $log->user->name ?? 'System' }}</td>
                            <td class="px-4 py-3">
                                <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-700 font-mono">{{ $log->action }}</span>
                            </td>
                            <td class="px-4 py-3 text-gray-500">
                                @if($log->auditable_type)
                                    {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-400 text-xs">{{ $log->ip_address }}</td>
                            <td class="px-4 py-3">
                                @if($log->new_values)
                                    <details class="text-xs">
                                        <summary class="text-indigo-600 cursor-pointer hover:text-indigo-700">View</summary>
                                        <pre class="mt-1 p-2 bg-gray-50 rounded text-xs overflow-x-auto">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </details>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No audit logs yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $logs->links() }}
</div>
@endsection
