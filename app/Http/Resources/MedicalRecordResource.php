<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicalRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'appointment_id' => $this->appointment_id,
            'diagnosis' => $this->diagnosis,
            'prescription' => $this->prescription,
            'procedures' => $this->procedures,
            // The notes are private, only the doctor side can see them.
            $this->mergeWhen((bool) $request->user()->can('medical-records.manage-assigned'), [
                'notes' => $this->notes,
            ]),
            'updated_at' => $this->updated_at->format('Y-m-d H:i'),
        ];
    }
}
