@extends('layouts.app')

@section('title', 'New appointment')

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        @include('partials.wa-off')

        {{-- STEP 1: speak --}}
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                <h1 class="text-xl font-semibold">New appointment</h1>
                <div class="flex items-center gap-2">
                    <label for="mode" class="text-sm text-slate-500">Voice language</label>
                    <select id="mode"
                            class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-sm text-slate-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="roman">Roman Urdu (live)</option>
                        <option value="en">English (live)</option>
                        <option value="ur">اردو Urdu (live)</option>
                        <option value="auto">Auto detect (text after stop)</option>
                    </select>
                </div>
            </div>
            <p class="mb-4 text-sm text-slate-500">
                Press the mic and say the patient name, WhatsApp number, date, time and reason. For example:
                <span class="text-slate-700">"Ahmed, number 0300 1234567, kal subah dus baje, dental checkup."</span>
                @if ($clinic->usesWhatsApp())
                    Nothing is sent on WhatsApp until you confirm.
                @else
                    The appointment is saved in your dashboard.
                @endif
            </p>

            {{-- Microphone status bar --}}
            <div id="micPerm" class="mb-3">
                <div data-perm="granted" class="hidden">
                    <div class="flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                        <span><b>Microphone is enabled.</b> Press the mic button and start speaking.</span>
                    </div>
                </div>

                <div data-perm="prompt" class="hidden rounded-lg border border-indigo-200 bg-indigo-50 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-indigo-900">Microphone is not enabled yet</p>
                            <p class="mt-0.5 text-sm text-indigo-700">Press the button, then click <b>Allow</b> in the small popup your browser shows near the address bar.</p>
                        </div>
                        <button type="button" id="enableMic"
                                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow hover:bg-indigo-700">Enable microphone</button>
                    </div>
                </div>

                <div data-perm="denied" class="hidden rounded-lg border border-amber-300 bg-amber-50 p-4">
                    <p class="text-sm font-medium text-amber-900">Microphone is blocked</p>
                    <p class="mt-0.5 text-sm text-amber-800">Your browser remembers the Block choice and will not ask again. Please allow it manually:</p>
                    <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm text-amber-900">
                        <li>Click the <b>lock</b> (or settings) icon at the left of the address bar</li>
                        <li>Find <b>Microphone</b> and set it to <b>Allow</b></li>
                        <li>Press <b>Reload page</b> below</li>
                    </ol>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" id="permReload"
                                class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-medium text-white shadow hover:bg-amber-700">Reload page</button>
                        <button type="button" data-recheck
                                class="rounded-lg border border-amber-400 bg-white px-4 py-2 text-sm font-medium text-amber-800 hover:bg-amber-100">I allowed it, check again</button>
                    </div>
                </div>

                <div data-perm="nodevice" class="hidden rounded-lg border border-red-200 bg-red-50 p-4">
                    <p class="text-sm font-medium text-red-900">No microphone found</p>
                    <p class="mt-0.5 text-sm text-red-700">Connect a microphone (or enable it in Windows sound settings), then try again.</p>
                    <button type="button" data-recheck
                            class="mt-3 rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-800 hover:bg-red-100">Check again</button>
                </div>

                <div data-perm="insecure" class="hidden rounded-lg border border-red-200 bg-red-50 p-4">
                    <p class="text-sm font-medium text-red-900">Microphone needs a secure address</p>
                    <p class="mt-0.5 text-sm text-red-700">Browsers allow the mic only on <b>https://</b> or on <b>http://127.0.0.1</b> / <b>http://localhost</b>. Open the app using one of these.</p>
                </div>

                <div data-perm="unsupported" class="hidden rounded-lg border border-red-200 bg-red-50 p-4">
                    <p class="text-sm font-medium text-red-900">This browser cannot use the microphone here</p>
                    <p class="mt-0.5 text-sm text-red-700">Please open the app in the latest Chrome or Edge.</p>
                </div>
            </div>

            {{-- What was heard. Locked while recording, so noise can never land inside the form below. --}}
            <div class="relative">
                <textarea id="content" rows="3" dir="auto" autocomplete="off"
                          placeholder="Your words appear here while you speak..."
                          class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 pr-16 text-slate-800 shadow-sm read-only:text-slate-500 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"></textarea>

                <button type="button" id="micBtn" data-url="{{ route('transcribe') }}" data-roman-url="{{ route('romanize') }}" aria-label="Record voice"
                        class="absolute right-3 top-3 flex h-11 w-11 items-center justify-center rounded-full bg-indigo-600 text-white shadow transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    <svg id="micIcon" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.5a4 4 0 0 0 4-4V7a4 4 0 1 0-8 0v7.5a4 4 0 0 0 4 4Zm0 0V22m-6-7.5a6 6 0 0 0 12 0"/></svg>
                    <svg id="micSpin" class="hidden h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path></svg>
                </button>
            </div>

            <p id="voiceStatus" class="mt-2 min-h-[1.25rem] text-sm text-slate-500">Choose a language, press the mic and speak. Press it again to stop.</p>

            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-400">
                <button type="button" id="parseBtn" class="hidden rounded-md border border-slate-300 bg-white px-3 py-1 text-sm text-slate-700 hover:bg-slate-100">Fill the form again from this text</button>
                <span>One voice appointment costs Rs {{ number_format((float) $clinic->voice_rate, 2) }}. Credit: Rs {{ number_format((float) $clinic->credit_balance, 2) }}</span>
                <button type="button" id="showManual" class="underline hover:text-slate-600">No microphone? Type the details instead</button>
            </div>
        </div>

        {{-- STEP 2: preview (editable), then create --}}
        <div id="previewBox" data-parse-url="{{ route('voice.parse') }}"
             class="{{ $errors->any() ? '' : 'hidden' }} rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="mb-1 text-lg font-semibold">Check the appointment</h2>
            <p class="mb-4 text-sm text-slate-500">Everything below can be changed by typing. Red boxes were not understood: please fill them.</p>

            <div id="parseNotes" class="mb-4 hidden space-y-1 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900"></div>

            <form method="POST" action="{{ route('appointments.store') }}">
                @csrf
                @include('appointments._form')

                <div class="mt-6 flex flex-wrap items-center justify-end gap-3">
                    <a href="{{ route('appointments.index') }}" class="rounded-lg px-4 py-2 text-sm text-slate-600 hover:bg-slate-100">Cancel</a>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-indigo-700">{{ $clinic->usesWhatsApp() ? 'Create appointment' : 'Save appointment' }}</button>
                </div>
                <p class="mt-2 text-right text-xs text-slate-400">
                    {{ $clinic->usesWhatsApp() ? 'Next page: you choose to send it on WhatsApp or not.' : 'It will be saved in your dashboard.' }}
                </p>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/voice.js') }}?v={{ filemtime(public_path('js/voice.js')) }}"></script>
    <script src="{{ asset('js/appointment-voice.js') }}?v={{ filemtime(public_path('js/appointment-voice.js')) }}"></script>
@endpush
