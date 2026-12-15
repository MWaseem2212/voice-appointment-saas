@extends('layouts.app')

@section('title', 'Clinics')

@section('content')
    <div class="mb-6 flex items-center justify-between gap-3">
        <h1 class="text-xl font-semibold">Clinics</h1>
        <p class="text-sm text-slate-500">Clinics sign up by themselves. Share the signup link: <span class="font-medium text-slate-700">{{ route('register') }}</span></p>
    </div>

    @if ($clinics->count())
        <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Clinic</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Valid until</th>
                        <th class="px-4 py-3">Credit</th>
                        <th class="px-4 py-3">WhatsApp</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($clinics as $c)
                        <tr>
                            <td class="px-4 py-3">
                                <p dir="auto" class="font-medium text-slate-900">{{ $c->name }}</p>
                                <p class="text-xs text-slate-400">{{ $c->users->first()?->email }}</p>
                            </td>
                            <td class="px-4 py-3">@include('partials.clinic-badge', ['c' => $c])</td>
                            <td class="px-4 py-3 text-slate-600">{{ $c->valid_until?->format('d M Y') ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="{{ (float) $c->credit_balance < 0 ? 'text-red-600' : '' }}">Rs {{ number_format((float) $c->credit_balance, 2) }}</span>
                                @if ($c->usesWhatsApp() && ! $c->hasCreditForMessage())
                                    <span class="ml-1 rounded-full bg-red-100 px-2 py-0.5 text-xs text-red-700">finished</span>
                                @elseif ($c->isLowOnCredit())
                                    <span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">low</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($c->usesWhatsApp())
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-700">In use</span>
                                @elseif ($c->whatsapp_blocked)
                                    <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700">Blocked</span>
                                @elseif ($c->whatsapp_enabled && $c->isTrial())
                                    <span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-medium text-sky-700">Wants it, after trial</span>
                                @elseif ($c->whatsapp_enabled)
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">Wants it, not paid</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">Not wanted</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <a href="{{ route('clinics.show', $c) }}" class="rounded-md px-3 py-1 text-indigo-600 hover:bg-indigo-50">Manage</a>
                                <form method="POST" action="{{ route('clinics.destroy', $c) }}" class="inline"
                                      onsubmit="return confirm('Remove {{ addslashes($c->name) }}? The clinic can no longer log in or send.{{ (float) $c->credit_balance > 0 ? ' It still has Rs ' . number_format((float) $c->credit_balance, 2) . ' credit.' : '' }} History is kept and you can restore it later.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-md px-3 py-1 text-red-600 hover:bg-red-50">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white py-16 text-center">
            <h2 class="text-lg font-semibold">No clinics yet</h2>
            <p class="mt-1 text-sm text-slate-500">When a clinic signs up it appears here.</p>
        </div>
    @endif

    @if ($removedClinics->count())
        <h2 class="mb-3 mt-10 text-base font-semibold text-slate-600">Removed clinics</h2>
        <div class="rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($removedClinics as $c)
                    <li class="flex items-center justify-between gap-3 px-4 py-3">
                        <div>
                            <span dir="auto" class="font-medium text-slate-700">{{ $c->name }}</span>
                            <span class="ml-2 text-slate-400">credit Rs {{ number_format((float) $c->credit_balance, 2) }}, removed {{ $c->deleted_at->format('d M Y') }}</span>
                        </div>
                        <form method="POST" action="{{ route('clinics.restore', $c->id) }}">
                            @csrf
                            <button type="submit" class="rounded-md px-3 py-1 text-emerald-700 hover:bg-emerald-50">Restore</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
@endsection
