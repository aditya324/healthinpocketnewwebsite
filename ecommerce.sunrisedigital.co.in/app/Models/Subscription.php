<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'order_id',
    'name',
    'period',
    'total_count',
    'paid_count',
    'cycle_amount',
    'status',
    'razorpay_plan_id',
    'razorpay_subscription_id',
    'razorpay_payment_id',
    'short_url',
    'renewal_reminded_for',
    'replaces_subscription_id',
])]
class Subscription extends Model
{
    use HasPublicUuid;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cycle_amount' => 'decimal:2',
            'paid_count' => 'integer',
            'renewal_reminded_for' => 'datetime',
        ];
    }

    public function canManage(): bool
    {
        return in_array($this->status, ['active', 'paused', 'past_due', 'halted'], true);
    }

    /**
     * Only an active plan subscription can switch plans. Service subscriptions have no plan.
     */
    public function canChangePlan(): bool
    {
        return $this->status === 'active' && $this->currentPlan() !== null;
    }

    /**
     * Only an active monthly service subscription can switch to another service.
     */
    public function canChangeService(): bool
    {
        return $this->status === 'active' && $this->currentService() !== null;
    }

    /**
     * The monthly service this subscription pays for, or null for a plan subscription.
     */
    public function currentService(): ?Service
    {
        return $this->order?->items()
            ->whereNotNull('service_id')
            ->whereHas('service', fn ($query) => $query->where('billing_type', 'monthly'))
            ->with('service')
            ->first()
            ?->service;
    }

    /**
     * The plan this subscription was bought from, or null for a monthly service subscription.
     */
    public function currentPlan(): ?Plan
    {
        return $this->order?->items()
            ->whereNotNull('plan_id')
            ->with('plan')
            ->first()
            ?->plan;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'active' => 'Active',
            'paused' => 'Paused',
            'past_due' => 'Payment failed',
            'halted' => 'Halted',
            'cancelled' => 'Cancelled',
            'completed' => 'Completed',
            default => 'Pending',
        };
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * The subscription this one replaced when the customer switched plans.
     *
     * @return BelongsTo<Subscription, $this>
     */
    public function replacesSubscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'replaces_subscription_id');
    }
}
