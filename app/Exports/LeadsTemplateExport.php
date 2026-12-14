<?php

namespace App\Exports;

class LeadsTemplateExport
{
    /**
     * Get template data with headers and sample rows
     */
    public static function getData()
    {
        return [
            // Sample data row 1
            [
                'full_name' => 'John Doe',
                'phone' => '+919876543210',
                'email' => 'john.doe@example.com',
                'source_platform' => 'facebook',
                'campaign_name' => 'Summer Campaign 2026',
                'ad_name' => '',
                'utm_source' => '',
                'utm_campaign' => '',
                'utm_medium' => '',
                'lead_stage' => 'new',
                'priority' => 'high',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'country' => 'India',
                'language' => 'English',
                'interested_product' => 'Personal Loan',
                'notes' => 'Interested in 5L loan for home renovation'
            ],
            // Sample data row 2
            [
                'full_name' => 'Jane Smith',
                'phone' => '+918765432109',
                'email' => 'jane.smith@example.com',
                'source_platform' => 'google',
                'campaign_name' => 'Google Ads Q1',
                'ad_name' => '',
                'utm_source' => '',
                'utm_campaign' => '',
                'utm_medium' => '',
                'lead_stage' => 'new',
                'priority' => 'medium',
                'city' => 'Delhi',
                'state' => 'Delhi',
                'country' => 'India',
                'language' => 'Hindi',
                'interested_product' => 'Business Loan',
                'notes' => 'Looking for business expansion loan'
            ],
        ];
    }
}
