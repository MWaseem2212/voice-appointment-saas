{{-- Credit history. Needs $transactions (paginated). --}}
@if ($transactions->count())
    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Note</th>
                    <th class="px-4 py-3 text-right">Amount (Rs)</th>
                    <th class="px-4 py-3 text-right">Balance after</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($transactions as $t)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ $t->created_at->format('d M Y, h:i A') }}</td>
                        <td class="px-4 py-3">{{ $t->label() }}</td>
                        <td dir="auto" class="px-4 py-3 text-slate-600">{{ $t->note }}</td>
                        <td class="px-4 py-3 text-right font-medium {{ (float) $t->amount >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                            {{ (float) $t->amount >= 0 ? '+' : '-' }}{{ number_format(abs((float) $t->amount), 2) }}
                        </td>
                        <td class="px-4 py-3 text-right">{{ number_format((float) $t->balance_after, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $transactions->links() }}</div>
@else
    <p class="rounded-2xl border border-dashed border-slate-300 bg-white py-10 text-center text-sm text-slate-500">No transactions yet.</p>
@endif
