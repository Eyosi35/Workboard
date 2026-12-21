<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaskSubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'description' => $this->description,
            'file_path' => $this->file_path,

            'submitter' => UserResource::make(
                $this->whenLoaded('submitter')
            ),

            'reviews' => TaskReviewResource::collection(
                $this->whenLoaded('reviews')
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
