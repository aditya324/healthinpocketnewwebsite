<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeSubscriptionPlanRequest;
use App\Http\Requests\ChangeSubscriptionServiceRequest;
use App\Models\OrderItem;
use App\Models\Plan;
use App\Models\Service;
use App\Models\Subscription;
use App\Support\Razorpay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class SubscriptionController extends Controller
{
    public function cancel(Request $request, Subscription $subscription, Razorpay $razorpay): RedirectResponse
    {
        abort_unless($subscription->user_id === $request->user()->id && $subscription->canManage(), 404);

        try {
            if ($subscription->razorpay_subscription_id !== null) {
                $razorpay->cancelSubscription($subscription->razorpay_subscription_id);
            }
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['subscription' => 'This subscription could not be cancelled.']);
        }

        $subscription->update(['status' => 'cancelled']);

        return back()->with('status', 'Subscription cancelled.');
    }

    public function pause(Request $request, Subscription $subscription, Razorpay $razorpay): RedirectResponse
    {
        abort_unless($subscription->user_id === $request->user()->id && $subscription->status === 'active', 404);

        try {
            if ($subscription->razorpay_subscription_id !== null) {
                $razorpay->pauseSubscription($subscription->razorpay_subscription_id);
            }
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['subscription' => 'This subscription could not be paused.']);
        }

        $subscription->update(['status' => 'paused']);

        return back()->with('status', 'Subscription paused. Renewals stop until you resume it.');
    }

    public function resume(Request $request, Subscription $subscription, Razorpay $razorpay): RedirectResponse
    {
        abort_unless($subscription->user_id === $request->user()->id && $subscription->status === 'paused', 404);

        try {
            if ($subscription->razorpay_subscription_id !== null) {
                $razorpay->resumeSubscription($subscription->razorpay_subscription_id);
            }
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors(['subscription' => 'This subscription could not be resumed.']);
        }

        $subscription->update(['status' => 'active']);

        return back()->with('status', 'Subscription resumed. Renewals start again.');
    }

    public function editPlan(Request $request, Subscription $subscription): View
    {
        abort_unless($subscription->user_id === $request->user()->id && $subscription->canChangePlan(), 404);

        return view('profile.change-plan', [
            'subscription' => $subscription,
            'currentPlan' => $subscription->currentPlan(),
            'plans' => Plan::query()->active()->get(),
        ]);
    }

    /**
     * Sends the customer through checkout for the new plan. The current subscription is
     * only cancelled after the new one is paid, so an abandoned checkout changes nothing.
     */
    public function changePlan(ChangeSubscriptionPlanRequest $request, Subscription $subscription): RedirectResponse
    {
        abort_unless($subscription->user_id === $request->user()->id && $subscription->canChangePlan(), 404);

        $plan = Plan::query()->whereKey($request->integer('plan_id'))->firstOrFail();
        $interval = $request->string('interval')->toString();

        if ($subscription->currentPlan()?->is($plan) && $subscription->period === $interval) {
            return back()->withErrors(['plan_id' => 'You are already on this plan and billing period.']);
        }

        $request->session()->put('checkout', [
            'source' => 'plan',
            'plan_id' => $plan->id,
            'interval' => $interval,
            'replaces_subscription_id' => $subscription->id,
        ]);

        return redirect()->route('checkout.create');
    }

    public function editService(Request $request, Subscription $subscription): View
    {
        abort_unless($subscription->user_id === $request->user()->id && $subscription->canChangeService(), 404);

        return view('profile.change-service', [
            'subscription' => $subscription,
            'currentService' => $subscription->currentService(),
            'services' => Service::query()
                ->where('billing_type', 'monthly')
                ->where('is_active', true)
                ->whereNotIn('id', OrderItem::purchasedServiceIds($request->user()->id))
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Sends the customer through checkout for the new service. The current subscription
     * is only cancelled after the new one is paid, so an abandoned checkout changes nothing.
     */
    public function changeService(ChangeSubscriptionServiceRequest $request, Subscription $subscription): RedirectResponse
    {
        abort_unless($subscription->user_id === $request->user()->id && $subscription->canChangeService(), 404);

        $service = Service::query()->whereKey($request->integer('service_id'))->firstOrFail();

        if ($service->purchasedBy($request->user())) {
            return back()->withErrors(['service_id' => 'You already have this service.']);
        }

        $request->session()->put('checkout', [
            'source' => 'service_change',
            'service_id' => $service->id,
            'replaces_subscription_id' => $subscription->id,
        ]);

        return redirect()->route('checkout.create');
    }
}
