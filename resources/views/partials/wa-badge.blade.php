{{-- WhatsApp status of an appointment. Shown only to clinics that use WhatsApp: pass 'wa' => $clinic->usesWhatsApp() --}}
@if (! ($wa ?? false))
    {{-- clinic does not use WhatsApp: nothing to show --}}
@elseif ($a->whatsapp_status === 'sent')
    <span class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-700">WhatsApp sent</span>
@elseif ($a->whatsapp_status === 'failed')
    <span class="shrink-0 rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700">Send failed</span>
@elseif ($a->whatsapp_status === 'blocked')
    <span class="shrink-0 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">No credit</span>
@elseif ($a->whatsapp_status === 'skipped')
    <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">WhatsApp off</span>
@else
    <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">Not sent yet</span>
@endif
