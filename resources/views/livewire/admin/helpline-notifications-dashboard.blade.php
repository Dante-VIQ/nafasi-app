<div class="p-6">
    <h1 class="text-2xl font-bold mb-6">Helpline Notifications</h1>

    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Crisis Type</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Partner</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Language</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sent At</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @foreach($notifications as $n)
                    <tr>
                        <td class="px-6 py-4 text-sm">{{ str_replace('_', ' ', $n['crisis_type']) }}</td>
                        <td class="px-6 py-4 text-sm font-medium">{{ $n['partner_name'] }}</td>
                        <td class="px-6 py-4 text-sm">{{ strtoupper($n['language']) }}</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-0.5 text-xs rounded-full {{ $n['status'] === 'sent' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                {{ ucfirst($n['status']) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ \Carbon\Carbon::parse($n['sent_at'])->diffForHumans() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>