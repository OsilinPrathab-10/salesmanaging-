<?php

namespace App\Imports;

use App\Models\Lead;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Validators\Failure;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class LeadsImport implements ToModel, WithHeadingRow, WithValidation, WithBatchInserts, SkipsOnError, SkipsOnFailure
{
    protected $errors = [];
    protected $successCount = 0;
    protected $failureCount = 0;

    /**
     * Transform each row into a Lead model
     */
    public function model(array $row)
    {
        // Skip empty rows
        if (empty($row['full_name']) && empty($row['phone'])) {
            return null;
        }

        $this->successCount++;

        return new Lead([
            'full_name' => $row['full_name'] ?? null,
            'phone' => $row['phone'] ?? null,
            'email' => $row['email'] ?? null,
            'source_platform' => $row['source_platform'] ?? 'manual',
            'campaign_name' => $row['campaign_name'] ?? null,
            'ad_name' => $row['ad_name'] ?? null,
            'utm_source' => $row['utm_source'] ?? null,
            'utm_campaign' => $row['utm_campaign'] ?? null,
            'utm_medium' => $row['utm_medium'] ?? null,
            'lead_stage' => $row['lead_stage'] ?? 'new',
            'priority' => $row['priority'] ?? 'medium',
            'city' => $row['city'] ?? null,
            'state' => $row['state'] ?? null,
            'country' => $row['country'] ?? null,
            'language' => $row['language'] ?? null,
            'interested_product' => $row['interested_product'] ?? null,
            'notes' => $row['notes'] ?? null,
        ]);
    }

    /**
     * Validation rules for each row
     */
    public function rules(): array
    {
        return [
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'source_platform' => ['nullable', Rule::in(['facebook', 'google', 'instagram', 'website', 'referral', 'manual', 'other'])],
            'campaign_name' => 'nullable|string|max:255',
            'lead_stage' => ['nullable', Rule::in(['new', 'contacted', 'qualified', 'converted', 'lost'])],
            'priority' => ['nullable', Rule::in(['low', 'medium', 'high'])],
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'language' => 'nullable|string|max:50',
            'interested_product' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ];
    }

    /**
     * Custom validation messages
     */
    public function customValidationMessages()
    {
        return [
            'full_name.required' => 'Full name is required',
            'phone.required' => 'Phone number is required',
            'email.email' => 'Email must be a valid email address',
            'source_platform.in' => 'Source platform must be one of: facebook, google, instagram, website, referral, manual, other',
            'lead_stage.in' => 'Lead stage must be one of: new, contacted, qualified, converted, lost',
            'priority.in' => 'Priority must be one of: low, medium, high',
        ];
    }

    /**
     * Batch insert size for performance
     */
    public function batchSize(): int
    {
        return 100;
    }

    /**
     * Handle errors during import
     */
    public function onError(\Throwable $e)
    {
        $this->errors[] = $e->getMessage();
        $this->failureCount++;
    }

    /**
     * Handle validation failures
     */
    public function onFailure(Failure ...$failures)
    {
        foreach ($failures as $failure) {
            $this->errors[] = "Row {$failure->row()}: " . implode(', ', $failure->errors());
            $this->failureCount++;
        }
    }

    /**
     * Get import errors
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Get success count
     */
    public function getSuccessCount(): int
    {
        return $this->successCount;
    }

    /**
     * Get failure count
     */
    public function getFailureCount(): int
    {
        return $this->failureCount;
    }
}
