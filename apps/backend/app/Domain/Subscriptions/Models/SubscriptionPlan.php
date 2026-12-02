<?php

namespace App\Domain\Subscriptions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'name',
        'description',
        'price_minor',
        'pricing_type',
        'commission_percent',
        'currency_code',
        'duration_days',
        'billing_cycle',
        'trial_enabled',
        'max_vendors',
        'max_products',
        'max_orders',
        'max_items',
        'featured_marketplace',
        'priority_support',
        'custom_domain',
        'api_access',
        'feature_items',
        'self_delivery',
        'pos_enabled',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'trial_enabled' => 'boolean',
            'featured_marketplace' => 'boolean',
            'priority_support' => 'boolean',
            'custom_domain' => 'boolean',
            'api_access' => 'boolean',
            'feature_items' => 'array',
            'self_delivery' => 'boolean',
            'pos_enabled' => 'boolean',
        ];
    }

    public function billingLabel(): string
    {
        if ($this->pricing_type === 'commission') {
            return 'No expiry';
        }

        return $this->duration_days.' days';
    }

    public function priceLabel(): string
    {
        if ($this->pricing_type === 'commission') {
            return number_format(((int) $this->commission_percent) / 100, 2).'% of sales';
        }

        return \App\Support\Money::format((int) $this->price_minor, $this->currency_code);
    }

    /**
     * @return list<string>
     */
    public function featureItems(): array
    {
        if (is_array($this->feature_items)) {
            return array_values(array_filter($this->feature_items, fn ($item) => is_string($item) && $item !== ''));
        }

        return array_values(array_filter([
            $this->featured_marketplace ? 'Featured marketplace' : null,
            $this->priority_support ? 'Priority support' : null,
            $this->custom_domain ? 'Custom domain' : null,
            $this->api_access ? 'API access' : null,
        ]));
    }

    public function featureLabel(): string
    {
        $vendors = $this->max_vendors === null ? 'Unlimited vendors' : 'Up to '.number_format((int) $this->max_vendors).' vendors';
        $products = $this->max_products === null ? 'Unlimited products' : number_format((int) $this->max_products).' products';
        $orders = $this->max_orders === null ? 'Unlimited orders' : 'Up to '.number_format((int) $this->max_orders).' orders';
        $items = $this->max_items === null ? 'Unlimited items' : 'Up to '.number_format((int) $this->max_items).' items';

        $options = array_values(array_filter([
            $this->self_delivery ? 'Self delivery' : null,
            $this->pos_enabled ? 'POS' : null,
        ]));

        return implode(' · ', array_values(array_unique(array_merge([$vendors, $products, $orders, $items], $options, $this->featureItems()))));
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class);
    }
}
