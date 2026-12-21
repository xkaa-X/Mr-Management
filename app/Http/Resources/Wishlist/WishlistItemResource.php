<?php

namespace App\Http\Resources\Wishlist;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WishlistItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $saved = (int) ($this->saved_amount ?? $this->contributions->sum('amount'));
        $target = max(1, (int) $this->target_amount);
        $progress = min(100.0, max(0.0, round(($saved / $target) * 100, 2)));

        return [
            'id' => $this->id,
            'name' => $this->name,
            'image_path' => $this->image_path,
            'image_url' => $this->image_path ? '/storage/' . ltrim($this->image_path, '/') : null,
            'thumbnail_url' => $this->thumbnail_path
                ? '/storage/' . ltrim($this->thumbnail_path, '/')
                : ($this->image_path ? '/storage/' . ltrim($this->image_path, '/') : null),
            'icon' => $this->icon,
            'target_amount' => (int) $this->target_amount,
            'saved_amount' => $saved,
            'remaining_amount' => max(0, (int) $this->target_amount - $saved),
            'progress_percent' => $progress,
            'target_date' => $this->target_date?->toDateString(),
            'status' => $this->status,
            'contributions' => WishlistContributionResource::collection($this->whenLoaded('contributions')),
        ];
    }
}
