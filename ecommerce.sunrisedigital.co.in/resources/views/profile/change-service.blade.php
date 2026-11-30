@extends('profile.layout')

@section('title', 'Change service')

@section('content')
    <a href="{{ route('profile.orders') }}" class="text-sm font-medium text-[#8a8680]">← Back to orders</a>
    <h1 class="mt-3 text-3xl font-semibold tracking-tight text-[#1a1a1a]">Change service</h1>
    <p class="mt-2 text-sm text-[#6f6a64]">You are on {{ $currentService->name }}, renewing monthly. You keep the same number of months.</p>

    @if ($errors->any())
        <p class="mt-4 rounded-xl border border-[#f0c9c4] bg-[#fff4f2] px-4 py-3 text-sm font-medium text-[#9b2c2c]">{{ $errors->first() }}</p>
    @endif

    <div class="mt-6 rounded-2xl border border-[#ebe6df] bg-white p-5 text-sm text-[#3a3632]">
        <p class="font-semibold text-[#1a1a1a]">How switching works</p>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            <li>The new service is charged in full when you pay. Nothing is prorated.</li>
            <li>Your current service stays active until you pay for the new one. It is then cancelled.</li>
            <li>GST is added at checkout.</li>
        </ul>
    </div>

    <div class="mt-6 flex flex-col gap-4">
        @forelse ($services as $service)
            <article class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#ebe6df] bg-white p-5 shadow-sm">
                <div>
                    <p class="font-semibold text-[#1a1a1a]">{{ $service->name }}</p>
                    <p class="mt-1 text-sm text-[#6f6a64]">₹{{ number_format((float) $service->price, 0, '.', ',') }} per month</p>
                </div>
                <form method="POST" action="{{ route('subscriptions.service.update', $subscription) }}">
                    @csrf
                    <input type="hidden" name="service_id" value="{{ $service->id }}">
                    <button type="submit" class="rounded-lg border border-[#ece7e0] px-4 py-2 text-sm font-medium text-[#1a1a1a]">Switch to this service</button>
                </form>
            </article>
        @empty
            <p class="rounded-2xl border border-[#ebe6df] bg-white px-5 py-8 text-sm text-[#6f6a64]">There are no other monthly services you can switch to.</p>
        @endforelse
    </div>
@endsection
