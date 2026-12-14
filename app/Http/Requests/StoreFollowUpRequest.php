<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFollowUpRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => 'required|string|max:20',
            'follow_up_type' => 'required|in:call,whatsapp,email,meeting',
            'scheduled_at' => 'nullable|date',
            'status' => 'nullable|in:pending,completed,cancelled',
            'notes' => 'nullable|string',
            'outcome' => 'nullable|string',
            'completed_at' => 'nullable|date',
            'lead_status_id' => 'nullable|integer|exists:lead_statuses,id',
            'sub_status_id' => 'nullable|integer|exists:lead_statuses,id',
        ];
    }
}
