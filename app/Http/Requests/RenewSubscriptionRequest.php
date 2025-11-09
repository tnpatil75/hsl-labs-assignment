<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use App\Models\Subscription;
use App\Support\DTOs\RenewSubscriptionDto;

class RenewSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization is handled later in the policy (SubscriptionPolicy::renew)
        return true;
    }

    public function rules(): array
    {
        return [
            'subscription_id' => ['required', function ($attribute, $value, $fail) {
                // allow UUID or numeric ID
                $column = Str::isUuid($value) ? 'uuid' : 'id';

                if (! Subscription::where($column, $value)->exists()) {
                    $fail("The selected subscription is invalid.");
                }
            }],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function toDto(): RenewSubscriptionDto
    {
        // Accept either numeric or UUID and normalize to actual subscription id
        $value  = $this->input('subscription_id');
        $column = Str::isUuid($value) ? 'uuid' : 'id';
        $subscription = Subscription::where($column, $value)->firstOrFail();

        return new RenewSubscriptionDto(
            $subscription->id,   // internal id, not uuid
            $this->input('note')
        );
    }
}
