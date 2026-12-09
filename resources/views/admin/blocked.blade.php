@extends('admin.auth')
@section('title', 'Too many attempts')
@section('panel')
    <p class="font-eyebrow text-sm uppercase tracking-[3px] text-brand-red-dark">Admin</p>
    <h1 class="mt-2 text-[40px] leading-[1.1] text-brand-navy-dark">Sign-in <span class="italic text-brand-red-dark">paused</span></h1>
    <p class="mt-3 text-ink-soft" role="alert">Too many failed attempts from your network. For security the sign-in is locked for a while. Please try again later, or ask another administrator to unblock you.</p>
    <p class="mt-6 text-sm text-ink-soft"><a href="{{ url('/') }}" class="underline hover:text-brand-navy">&larr; Back to the website</a></p>
@endsection
