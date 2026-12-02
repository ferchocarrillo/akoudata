<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SurveyQuestionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'help_text' => $this->help_text,
            'type' => $this->type,
            'is_required' => $this->is_required,
            'order' => $this->order,
            'validation_rules' => $this->validation_rules,
            'options' => QuestionOptionResource::collection($this->whenLoaded('options')),
        ];
    }
}
