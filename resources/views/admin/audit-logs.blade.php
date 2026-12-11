@extends('layouts.app')
@section('title', 'Audit Logs — Campus Lost & Found')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-sand-300 pb-4">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-navy-900">Audit Logs</h1>
            <p class="text-sm text-slate-600 mt-0.5">Complete system record of user and moderation actions.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn-outline !py-2 !px-3.5 !text-xs shrink-0">← Back to Admin</a>
    </div>

    <div class="lf-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-navy-800 text-white">
                    <tr>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Time</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">User</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Action</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Resource</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">IP</th>
                        <th class="text-left px-4 py-3 text-xs font-bold uppercase tracking-wider">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sand-200">
                    @forelse($logs as $log)
                        <tr class="hover:bg-sand-50">
                            <td class="px-4 py-3 font-mono text-xs text-slate-600 whitespace-nowrap">{{ $log->created_at->format('M d, H:i:s') }}</td>
                            <td class="px-4 py-3 font-bold text-navy-900">{{ $log->user->name ?? 'System' }}</td>
                            <td class="px-4 py-3">
                                <span class="font-mono text-[11px] font-semibold px-2 py-0.5 rounded bg-sand-200 text-navy-900">{{ $log->action }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-700 text-xs font-semibold">
                                @if($log->auditable_type)
                                    {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $log->ip_address }}</td>
                            <td class="px-4 py-3">
                                @if($log->new_values)
                                    <details class="text-xs">
                                        <summary class="font-bold text-signal-600 cursor-pointer hover:underline">View</summary>
                                        <pre class="mt-2 p-3 bg-navy-900 text-slate-100 rounded-lg font-mono text-[11px] overflow-x-auto">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </details>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No audit logs yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        {{ $logs->links() }}
    </div>
</div>
@endsection
