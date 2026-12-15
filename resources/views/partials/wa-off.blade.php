{{-- Shown when the clinic has a paid plan (WhatsApp available) but has not switched WhatsApp on yet --}}
@if (auth()->check() && auth()->user()->clinic && auth()->user()->clinic->whatsappAvailable() && ! auth()->user()->clinic->whatsapp_enabled)
    <form method="POST" action="{{ route('settings.whatsapp') }}"
          class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
        @csrf
        @method('PUT')
        <input type="hidden" name="whatsapp_enabled" value="1">
        <input type="hidden" name="back" value="1">
        <span>WhatsApp is included in your plan but it is <strong>turned off</strong> for your clinic, so the "Send on WhatsApp" button is hidden.</span>
        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">Turn on WhatsApp</button>
    </form>
@endif
