<div class="space-y-5">

    <div>
        <label for="title" class="mb-1 block text-sm font-medium text-slate-700">
            Title <span class="font-normal text-slate-400">(optional)</span>
        </label>
        <input id="title" name="title" type="text" dir="auto"
               value="{{ old('title', $note->title ?? '') }}"
               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
        @error('title')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
            <label for="content" class="block text-sm font-medium text-slate-700">Content</label>

            <div class="flex items-center gap-2">
                <label for="mode" class="text-sm text-slate-500">Voice language</label>
                <select id="mode"
                        class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-sm text-slate-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <option value="en">English (live)</option>
                    <option value="ur">اردو Urdu (live)</option>
                    <option value="roman">Roman Urdu (live)</option>
                    <option value="auto">Auto detect (text after stop)</option>
                </select>
            </div>
        </div>

        {{-- Microphone status bar: always visible, tells the user what to do --}}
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

        <div class="relative">
            <textarea id="content" name="content" rows="7" dir="auto" required
                      placeholder="Type here, or press the mic and speak"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 pr-16 text-slate-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">{{ old('content', $note->content ?? '') }}</textarea>

            <button type="button" id="micBtn" data-url="{{ route('transcribe') }}" data-roman-url="{{ route('romanize') }}" aria-label="Record voice"
                    class="absolute right-3 top-3 flex h-11 w-11 items-center justify-center rounded-full bg-indigo-600 text-white shadow transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                <svg id="micIcon" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.5a4 4 0 0 0 4-4V7a4 4 0 1 0-8 0v7.5a4 4 0 0 0 4 4Zm0 0V22m-6-7.5a6 6 0 0 0 12 0"/></svg>
                <svg id="micSpin" class="hidden h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"></path></svg>
            </button>
        </div>

        <p id="voiceStatus" class="mt-2 min-h-[1.25rem] text-sm text-slate-500">Choose a language, press the mic and speak. Text types live as you talk.</p>

        @error('content')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>

@push('scripts')
    <script src="{{ asset('js/voice.js') }}?v={{ filemtime(public_path('js/voice.js')) }}"></script>
@endpush
