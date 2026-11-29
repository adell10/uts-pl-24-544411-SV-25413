<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CafePlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'planned_on' => $this->planned_on,
            'note' => $this->note,
            'cafe' => [
                'id' => $this->cafe->id,
                'name' => $this->cafe->name,
                'area' => $this->cafe->area,
                'color' => $this->cafe->color,
            ],
        ];
    }
}
