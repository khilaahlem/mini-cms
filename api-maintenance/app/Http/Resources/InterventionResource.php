<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InterventionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'priority' => $this->priority,
            'status' => $this->status,
            'estimated_cost' => $this->estimated_cost,
            'reported_at' => $this->reported_at?->toDateString(),
            'resolved_at' => $this->resolved_at?->toDateString(),
            'is_urgent' => $this->is_urgent,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'user' => new UserResource($this->whenLoaded('user')),
            'equipment' => new EquipmentResource($this->whenLoaded('equipment')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
        ];
    }
}
