@extends('profile.layout')

@section('title', 'Change plan')

@section('content')
    <a href="{{ route('profile.orders') }}" class="text-sm font-medium text-[#8a8680]">← Back to orders</a>
    <h1 class="mt-3 text-3xl font-semibold tracking-tight text-[#1a1a1a]">Change plan</h1>
    <p class="mt-2 text-sm text-[#6f6a64]">You are on {{ $currentPlan->name }}, billed {{ $subscription->period }}.</p>

    @if ($errors->any())
        <p class="mt-4 rounded-xl border border-[#f0c9c4] bg-[#fff4f2] px-4 py-3 text-sm font-medium text-[#9b2c2c]">{{ $errors->first() }}</p>
    @endif

    <div class="mt-6 rounded-2xl border border-[#ebe6df] bg-white p-5 text-sm text-[#3a3632]">
        <p class="font-semibold text-[#1a1a1a]">How switching works</p>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            <li>The new plan is charged in full when you pay. Nothing is prorated.</li>
            <li>Your current plan stays active until you pay for the new one. It is then cancelled.</li>
            <li>GST is added at checkout.</li>
        </ul>
    </div>

    <div class="mt-6 flex flex-col gap-4">
        @foreach ($plans as $plan)
            <article class="rounded-2xl border border-[#ebe6df] bg-white p-5 shadow-sm">
                <p class="font-semibold text-[#1a1a1a]">{{ $plan->name }}</p>
                <div class="mt-4 flex flex-wrap gap-3">
                    @foreach (['monthly' => $plan->monthly_price, 'yearly' => $plan->yearly_price] as $interval => $price)
                        @php
                            $isCurrent = $currentPlan->is($plan) && $subscription->period === $interval;
                        @endphp
                        <form method="POST" action="{{ route('subscriptions.plan.update', $subscription) }}">
                            @csrf
                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                            <input type="hidden" name="interval" value="{{ $interval }}">
                            <button type="submit" @disabled($isCurrent) class="rounded-lg border border-[#ece7e0] px-4 py-2 text-sm font-medium text-[#1a1a1a] disabled:opacity-50">
                                ₹{{ number_format((float) $price, 0, '.', ',') }} {{ $interval === 'yearly' ? 'per year' : 'per month' }}@if ($isCurrent) · current @endif
                            </button>
                        </form>
                    @endforeach
                </div>
            </article>
        @endforeach
    </div>
@endsection
