{{-- Clinic information. It goes into every WhatsApp message, so it is asked once here and never spoken again. --}}
@php $c = $clinic ?? null; @endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="name" class="mb-1 block text-sm font-medium text-slate-700">Clinic name</label>
        <input id="name" name="name" type="text" dir="auto" required value="{{ old('name', $c->name ?? '') }}"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="doctors" class="mb-1 block text-sm font-medium text-slate-700">Doctors <span class="font-normal text-slate-400">(optional)</span></label>
        <textarea id="doctors" name="doctors" rows="3" dir="auto" placeholder="Dr. Ali Khan&#10;Dr. Sara Ahmed"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">{{ old('doctors', $c->doctors ?? '') }}</textarea>
        <p class="mt-1 text-xs text-slate-400">One name per line. You can choose the doctor for each appointment (or say the name in your voice). With only one doctor, the message uses that name. Leave empty if you do not want a doctor in the message.</p>
        @error('doctors') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="phone" class="mb-1 block text-sm font-medium text-slate-700">Clinic phone <span class="font-normal text-slate-400">(optional)</span></label>
        <input id="phone" name="phone" type="text" value="{{ old('phone', $c->phone ?? '') }}"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
        @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="address" class="mb-1 block text-sm font-medium text-slate-700">Address</label>
        <textarea id="address" name="address" rows="2" dir="auto" required
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">{{ old('address', $c->address ?? '') }}</textarea>
        @error('address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="arrive_before_minutes" class="mb-1 block text-sm font-medium text-slate-700">Patient should arrive (minutes before)</label>
        <input id="arrive_before_minutes" name="arrive_before_minutes" type="number" min="0" max="240" required value="{{ old('arrive_before_minutes', $c->arrive_before_minutes ?? 15) }}"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
        <p class="mt-1 text-xs text-slate-400">The message says "Please arrive by 9:45 AM" for a 10:00 AM appointment. Use 0 to hide it.</p>
        @error('arrive_before_minutes') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="maps_link" class="mb-1 block text-sm font-medium text-slate-700">Google Maps link <span class="font-normal text-slate-400">(optional)</span></label>
        <input id="maps_link" name="maps_link" type="url" placeholder="https://maps.google.com/..." value="{{ old('maps_link', $c->maps_link ?? '') }}"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
        @error('maps_link') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="instructions" class="mb-1 block text-sm font-medium text-slate-700">Instructions for every patient</label>
        <textarea id="instructions" name="instructions" rows="2" dir="auto"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">{{ old('instructions', $c->instructions ?? config('saas.default_instructions')) }}</textarea>
        <p class="mt-1 text-xs text-slate-400">For example: bring previous reports, come fasting, bring your CNIC.</p>
        @error('instructions') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>
</div>
