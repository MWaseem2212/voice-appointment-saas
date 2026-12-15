{{-- The appointment fields. Used for the editable preview (after voice) and for editing. --}}
@php $ap = $appointment ?? null; @endphp
<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="customer_name" class="mb-1 block text-sm font-medium text-slate-700">Patient name</label>
        <input id="customer_name" name="customer_name" type="text" dir="auto" required
               value="{{ old('customer_name', $ap->customer_name ?? '') }}"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
        @error('customer_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="phone" class="mb-1 block text-sm font-medium text-slate-700">Patient WhatsApp number</label>
        <input id="phone" name="phone" type="tel" inputmode="tel" required placeholder="+92 300 1234567"
               value="{{ old('phone', isset($ap) ? '+' . $ap->phone : '') }}"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-lg font-medium tracking-wide text-slate-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
        <p class="mt-1 text-xs text-slate-400">The WhatsApp message goes to this number. Check every digit.</p>
        @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="appointment_date" class="mb-1 block text-sm font-medium text-slate-700">Date</label>
        <input id="appointment_date" name="appointment_date" type="date" required
               value="{{ old('appointment_date', isset($ap) ? $ap->appointment_date->format('Y-m-d') : '') }}"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
        @error('appointment_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="appointment_time" class="mb-1 block text-sm font-medium text-slate-700">Time</label>
        <input id="appointment_time" name="appointment_time" type="time" required
               value="{{ old('appointment_time', $ap->appointment_time ?? '') }}"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
        @error('appointment_time') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    @php
        $docs   = auth()->user()->clinic->doctorList();
        $curDoc = (string) old('doctor_name', $ap->doctor_name ?? '');
        if ($curDoc !== '' && ! in_array($curDoc, $docs, true)) { $docs[] = $curDoc; }
    @endphp
    @if (count($docs) > 0)
        <div class="sm:col-span-2">
            <label for="doctor_name" class="mb-1 block text-sm font-medium text-slate-700">Doctor <span class="font-normal text-slate-400">(optional)</span></label>
            <select id="doctor_name" name="doctor_name" dir="auto"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                <option value="">{{ count($docs) === 1 ? 'Default (' . $docs[0] . ')' : 'Not specified' }}</option>
                @foreach ($docs as $d)
                    <option value="{{ $d }}" @selected($curDoc === $d)>{{ $d }}</option>
                @endforeach
            </select>
            @error('doctor_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    @endif

    <div class="sm:col-span-2">
        <label for="details" class="mb-1 block text-sm font-medium text-slate-700">Reason / details <span class="font-normal text-slate-400">(optional)</span></label>
        <textarea id="details" name="details" rows="3" dir="auto"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">{{ old('details', $ap->details ?? '') }}</textarea>
        @error('details') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>
</div>
