<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class CustomerPurchases
{
    private const LIMIT = 10;

    /**
     * Subscriptions a customer can still see in their account.
     */
    private const SUBSCRIPTION_STATUSES = ['active', 'paused', 'past_due', 'halted', 'cancelled', 'completed'];

    /**
     * Describes the signed-in customer's own packages and orders for the chatbot
     * prompt. Only the customer on the request is read, so one customer never sees
     * another's purchases. Payment IDs, billing details, and payment links are left out.
     */
    public function forPrompt(?User $customer): string
    {
        if ($customer === null) {
            return "SIGNED-IN CUSTOMER: nobody is signed in on this chat, so you cannot see anyone's packages, subscriptions, or orders.\n"
                .'If a visitor asks about their own packages or orders, tell them to sign in to their account ([Sign in]('.route('login').')) and their purchases will be listed here.';
        }

        $subscriptions = $customer->subscriptions()
            ->whereIn('status', self::SUBSCRIPTION_STATUSES)
            ->with('order')
            ->latest('id')
            ->limit(self::LIMIT)
            ->get();

        $orders = $customer->orders()
            ->whereIn('status', Order::settledStatuses())
            ->with('items')
            ->latest('id')
            ->limit(self::LIMIT)
            ->get();

        return "SIGNED-IN CUSTOMER'S OWN PURCHASES (the visitor is signed in as this customer. Share these details only when they ask about their own packages, subscriptions, or orders. Never mention any other customer. For changes, refunds, or anything not listed here, send them to the support form.):\n"
            ."Subscriptions:\n".$this->subscriptionLines($subscriptions)
            ."\n\nOrders:\n".$this->orderLines($orders);
    }

    /**
     * @param  Collection<int, Subscription>  $subscriptions
     */
    private function subscriptionLines(Collection $subscriptions): string
    {
        if ($subscriptions->isEmpty()) {
            return '(none)';
        }

        return $subscriptions->map(fn (Subscription $subscription): string => '- '.implode(' | ', array_filter([
            $subscription->name,
            'Status: '.$subscription->statusLabel(),
            $subscription->period ? 'Billing: '.ucfirst($subscription->period).', ₹'.number_format((float) $subscription->cycle_amount, 0, '.', ',').' per cycle' : null,
            'Started: '.$subscription->created_at->format('j M Y'),
            $subscription->order ? 'Order: '.$subscription->order->number : null,
        ])))->implode("\n");
    }

    /**
     * @param  Collection<int, Order>  $orders
     */
    private function orderLines(Collection $orders): string
    {
        if ($orders->isEmpty()) {
            return '(none)';
        }

        return $orders->map(fn (Order $order): string => '- '.implode(' | ', array_filter([
            $order->number,
            'Placed: '.$order->created_at->format('j M Y'),
            'Status: '.$order->statusLabel(),
            'Total: '.$order->money(),
            $order->items->isEmpty() ? null : 'Items: '.$order->items
                ->map(fn ($item): string => $item->service_name.($item->duration_label ? ' ('.$item->duration_label.')' : ''))
                ->implode('; '),
        ])))->implode("\n");
    }
}
