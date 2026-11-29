<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'room_id' => ['sometimes', 'exists:rooms,id'],
            'customer_name' => ['sometimes', 'string', 'max:255'],
            'customer_email' => ['sometimes', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:20'],
            'check_in' => ['required_with:check_out', 'date'],
            'check_out' => ['required_with:check_in', 'date', 'after:check_in'],
            'status' => ['sometimes', 'in:pending,confirmed,cancelled'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
            'departamento_origen' => ['nullable', 'string', 'max:100'],
            'ciudad_origen' => ['nullable', 'string', 'max:100'],
        ];
    }
}