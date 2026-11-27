<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->order_reference,
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer?->id,
                'name' => $this->customer?->name,
                'email' => $this->customer?->email,
            ]),
            'total_amount' => (string) $this->total_amount,
            'order_status' => $this->status,
            'payment_status' => $this->payment_status,
            'fulfillment_status' => $this->overallFulfillmentStatus(),
            'vendor_count' => $this->whenLoaded(
                'suborders',
                fn () => $this->suborders->count()
            ),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}