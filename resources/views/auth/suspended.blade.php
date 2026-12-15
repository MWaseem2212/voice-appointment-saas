@extends('layouts.guest')

@section('title', 'Account suspended')

@section('content')
    <h2 class="mb-2 text-lg font-semibold text-red-700">Account suspended</h2>
    <p class="mb-1 text-sm text-slate-600"><b dir="auto">{{ $clinic->name }}</b> cannot use the service right now.</p>
    @if ($clinic->trashed())
        <p class="mb-4 text-sm text-slate-600">This clinic account was removed.</p>
    @elseif ($clinic->suspended_reason)
        <p class="mb-4 text-sm text-slate-600">Reason: {{ $clinic->suspended_reason }}</p>
    @else
        <p class="mb-4 text-sm text-slate-600">Please contact support to activate it again.</p>
    @endif

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900">Logout</button>
    </form>
@endsection
