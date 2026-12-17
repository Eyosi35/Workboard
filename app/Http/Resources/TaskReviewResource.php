<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'decision' => $this->decision,
            'feedback' => $this->feedback,

            'reviewer' => UserResource::make(
                $this->whenLoaded('reviewer')
            ),

            'created_at' => $this->created_at,
        ];
    }
}
