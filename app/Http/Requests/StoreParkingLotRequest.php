<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreParkingLotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isOwner();
    }

    /**
     * @return array<string, array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'hourly_rate' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'total_capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'available_spots' => ['nullable', 'integer', 'min:0'],
            'default_space_size' => ['nullable', 'string', 'in:standard,compact,large,oversize'],
            'default_open_time' => ['nullable', 'date_format:H:i'],
            'default_close_time' => ['nullable', 'date_format:H:i', 'after:default_open_time'],
        ];
    }

    /**
     * @param  string|int|null  $key
     * @param  mixed  $default
     * @return array<string, mixed>|mixed
     */
    public function validated($key = null, $default = null)
    {
        $validated = parent::validated();

        if (! is_array($validated)) {
            return $validated;
        }

        $capacity = (int) ($validated['total_capacity'] ?? 0);

        if (! array_key_exists('available_spots', $validated) || $validated['available_spots'] === null) {
            $validated['available_spots'] = $capacity;
        } else {
            $validated['available_spots'] = min((int) $validated['available_spots'], $capacity);
        }

        if ($key === null) {
            return $validated;
        }

        return data_get($validated, $key, $default);
    }
}
