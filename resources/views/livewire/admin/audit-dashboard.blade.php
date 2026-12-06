<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Audit & Compliance</h1>

    {{-- Filters --}}
    <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs text-gray-500 mb-1">Action</label>
                <select wire:model.live="filterAction" class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="">All Actions</option>
                    @foreach($distinctActions as $action)
                        <option value="{{ $action }}">{{ str_replace('_', ' ', $action) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-gray-500 mb-1">Search</label>
                <input wire:model.live.debounce.300ms="search" class="w-full rounded-lg border-gray-300 text-sm" placeholder="User, action, model...">
            </div>
        </div>
    </div>

    {{-- Audit Table --}}
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Target</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tenant</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($logs as $log)
                    <tr>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                        <td class="px-6 py-4 text-sm font-medium">{{ $log->user_name ?? 'System' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $log->user_role ?? '—' }}</td>
                        <td class="px-6 py-4 text-sm">
                            <span class="px-2 py-0.5 text-xs rounded-full bg-blue-100 text-blue-700">
                                {{ str_replace('_', ' ', $log->action) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            {{ $log->model_type ? $log->model_type . ' #' . $log->model_id : '—' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $log->tenant_id ?? 'Global' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">No audit logs found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $logs->links() }}
    </div>
</div>