{{-- Account state of a clinic --}}
@if ($c->isSuspended())
    <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700">Suspended</span>
@elseif ($c->isExpired())
    <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700">Expired</span>
@elseif ($c->status === 'trial')
    <span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-medium text-sky-700">Trial</span>
@else
    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-medium text-emerald-700">Active</span>
@endif
