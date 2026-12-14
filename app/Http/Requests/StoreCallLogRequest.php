<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreCallLogRequest extends FormRequest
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
            'call_type' => 'required|in:incoming,outgoing',
            'duration' => 'required|integer|min:0',
            'status' => 'required|in:answered,failed,missed',
            'recording_url' => 'nullable|file|max:512000', // Max 500MB
            'called_at' => 'nullable|date',
            'called_end' => 'nullable|date',
            'lead_status_id' => 'nullable|exists:lead_statuses,id',
            'sub_status_id' => 'nullable|exists:lead_statuses,id',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'Phone number is required',
            'phone.max' => 'Phone number must not exceed 20 characters',
            'call_type.required' => 'Call type is required',
            'call_type.in' => 'Call type must be either incoming or outgoing',
            'duration.required' => 'Call duration is required',
            'duration.integer' => 'Call duration must be a number',
            'duration.min' => 'Call duration cannot be negative',
            'status.required' => 'Call status is required',
            'status.in' => 'Call status must be answered, missed, busy, or failed',
            'called_at.date' => 'Called at must be a valid date',
        ];
    }

    /**
     * Handle a failed validation attempt.
     *
     * @param  \Illuminate\Contracts\Validation\Validator  $validator
     * @return void
     *
     * @throws \Illuminate\Http\Exceptions\HttpResponseException
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validation errors',
            'errors' => $validator->errors()
        ], 422));
    }
}
