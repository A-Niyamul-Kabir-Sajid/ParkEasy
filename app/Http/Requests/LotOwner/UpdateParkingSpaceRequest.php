<?php

namespace App\Http\Requests\LotOwner;

use Illuminate\Foundation\Http\FormRequest;

class UpdateParkingSpaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $parkingLot = $this->route('parking_lot');

        return $this->user() !== null
            && $parkingLot !== null
            && $this->user()->isOwner()
            && (int) $this->user()->id === (int) $parkingLot->owner_id;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'size' => ['required', 'string', 'in:compact,standard,large,oversize'],
            'status' => ['required', 'integer', 'in:10,20'],
        ];
    }
}
