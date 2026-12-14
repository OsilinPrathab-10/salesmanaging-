<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LeadResource;
use App\Models\Campaign;
use App\Models\Lead;
use App\Models\LeadStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;

class LeadQueryBuilderApiController extends Controller
{
    /**
     * Return the dynamic field schema for the mobile query builder.
     *
     * GET /api/leads/query-builder/field-schema
     */
    public function fieldSchema()
    {
        $whitelist = [
            'full_name'        => ['label' => 'Full Name',       'type' => 'text'],
            'phone'            => ['label' => 'Phone',           'type' => 'text'],
            'email'            => ['label' => 'Email',           'type' => 'text'],
            'source_platform'  => ['label' => 'Source Platform', 'type' => 'select'],
            'campaign_id'      => ['label' => 'Campaign',        'type' => 'select'],
            'product_id'       => ['label' => 'Product',         'type' => 'select'],
            'lead_status_id'   => ['label' => 'Lead Status',     'type' => 'select'],
            'sub_status_id'    => ['label' => 'Child Status',    'type' => 'select'],
            'assigned_to'      => ['label' => 'Assigned To',     'type' => 'select'],
            'priority'         => ['label' => 'Priority',        'type' => 'select'],
            'city'             => ['label' => 'City',            'type' => 'text'],
            'state'            => ['label' => 'State',           'type' => 'text'],
            'country'          => ['label' => 'Country',         'type' => 'text'],
            'location'         => ['label' => 'Location',        'type' => 'text'],
            'pincode'          => ['label' => 'Pincode',         'type' => 'text'],
            'is_blocked'       => ['label' => 'Is Blocked',      'type' => 'boolean'],
            'is_reported'      => ['label' => 'Is Reported',     'type' => 'boolean'],
            'is_contact_saved' => ['label' => 'Contact Saved',   'type' => 'boolean'],
            'ticket_size'      => ['label' => 'Ticket Size',     'type' => 'text'],
            'notes'            => ['label' => 'Notes',           'type' => 'text'],
            'description'      => ['label' => 'Description',     'type' => 'text'],
            'device_type'      => ['label' => 'Device Type',     'type' => 'text'],
            'created_at'       => ['label' => 'Created Date',    'type' => 'date'],
            'updated_at'       => ['label' => 'Updated Date',    'type' => 'date'],
            'assigned_at'      => ['label' => 'Assigned Date',   'type' => 'date'],
            'reassigned_at'    => ['label' => 'Reassigned Date', 'type' => 'date'],
        ];

        $statusOptions = [];
        $subStatusOptions = [];
        $parentStatuses = LeadStatus::onlyParents()->active()->ordered()->with(['children' => fn($q) => $q->active()->ordered()])->get();
        foreach ($parentStatuses as $parent) {
            $statusOptions[] = ['value' => $parent->id, 'label' => $parent->name];
            foreach ($parent->children as $child) {
                $statusOptions[] = ['value' => $child->id, 'label' => '— ' . $child->name];
                $subStatusOptions[] = ['value' => $child->id, 'label' => $parent->name . ' → ' . $child->name];
            }
        }

        $selectOptions = [
            'source_platform' => [
                ['value' => 'facebook',     'label' => 'Facebook'],
                ['value' => 'instagram',    'label' => 'Instagram'],
                ['value' => 'google',       'label' => 'Google'],
                ['value' => 'whatsapp',     'label' => 'WhatsApp'],
                ['value' => 'landing_page', 'label' => 'Landing Page'],
                ['value' => 'manual',       'label' => 'Manual'],
                ['value' => 'website',      'label' => 'Website'],
                ['value' => 'referral',     'label' => 'Referral'],
                ['value' => 'other',        'label' => 'Other'],
            ],
            'priority' => [
                ['value' => 'low',    'label' => 'Low'],
                ['value' => 'medium', 'label' => 'Medium'],
                ['value' => 'high',   'label' => 'High'],
            ],
            'campaign_id'    => Campaign::active()->orderBy('name')->get(['id as value', 'name as label'])->toArray(),
            'product_id'     => Product::orderBy('name')->get(['id as value', 'name as label'])->toArray(),
            'lead_status_id' => $statusOptions,
            'sub_status_id'  => $subStatusOptions,
            'assigned_to'    => User::role(['Sales Executive', 'Manager'])->where('is_active', true)->get(['id as value', 'name as label'])->toArray(),
        ];

        $fields = [];
        foreach ($whitelist as $column => $config) {
            $fields[] = [
                'field'      => $column,
                'label'      => $config['label'],
                'type'       => $config['type'],
                'input_type' => $this->getDefaultInputType($config['type']),
                'options'    => $selectOptions[$column] ?? [],
                'operators'  => $this->getOperatorsForType($config['type']),
            ];
        }

        return response()->json([
            'success' => true,
            'fields'  => $fields,
        ]);
    }

    /**
     * Execute the dynamic query and return paginated leads.
     *
     * POST /api/leads/query-builder/execute
     *
     * Body:
     * {
     *   "condition": "AND" | "OR",
     *   "rules": [
     *     { "field": "priority", "operator": "equal", "value": "high" },
     *     { "field": "lead_status_id", "operator": "in", "value": [1, 2] }
     *   ],
     *   "per_page": 20,    // optional, default 20
     *   "page": 1          // optional, default 1
     * }
     */
    public function execute(Request $request)
    {
        $request->validate([
            'condition'        => 'required|in:AND,OR',
            'rules'            => 'required|array|min:1',
            'rules.*.field'    => 'required|string',
            'rules.*.operator' => 'required|string',
            'per_page'         => 'nullable|integer|min:1|max:100',
            'page'             => 'nullable|integer|min:1',
        ]);

        $condition = strtoupper($request->condition);
        $rules     = $request->rules;
        $perPage   = $request->get('per_page', 20);

        // Get authenticated user
        $user = $request->user();
        $userId = $user->id;

        $query = Lead::with(['assignedUser', 'status', 'subStatus', 'product'])->latest();

        // Scope to user's assigned leads if not an admin
        if (!$user->hasRole('admin') && !$user->hasRole('Admin')) {
            $query->where('assigned_to', $userId);
        }

        // Apply is_blocked and is_reported default constraints unless explicitly queried
        $hasBlockedRule = false;
        $hasReportedRule = false;
        foreach ($rules as $rule) {
            if (($rule['field'] ?? '') === 'is_blocked') {
                $hasBlockedRule = true;
            }
            if (($rule['field'] ?? '') === 'is_reported') {
                $hasReportedRule = true;
            }
        }

        if (!$hasBlockedRule) {
            $query->where('is_blocked', false);
        }
        if (!$hasReportedRule) {
            $query->where('is_reported', false);
        }

        if ($condition === 'AND') {
            foreach ($rules as $rule) {
                $this->applyRule($query, $rule);
            }
        } else {
            $query->where(function ($q) use ($rules) {
                foreach ($rules as $rule) {
                    $q->orWhere(function ($inner) use ($rule) {
                        $this->applyRule($inner, $rule);
                    });
                }
            });
        }

        $leads = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data'    => LeadResource::collection($leads),
            'meta'    => [
                'condition'    => $condition,
                'rules_count'  => count($rules),
                'total'        => $leads->total(),
                'per_page'     => $leads->perPage(),
                'current_page' => $leads->currentPage(),
                'last_page'    => $leads->lastPage(),
                'from'         => $leads->firstItem(),
                'to'           => $leads->lastItem(),
            ],
        ]);
    }

    /**
     * Apply a single rule to the Eloquent query.
     */
    protected function applyRule($query, array $rule): void
    {
        $field    = $rule['field']    ?? null;
        $operator = $rule['operator'] ?? null;
        $value    = $rule['value']    ?? null;

        if (!$field || !$operator) return;

        // Security: only allow whitelisted columns
        $allowed = [
            'full_name', 'phone', 'email', 'source_platform', 'campaign_id', 'product_id',
            'lead_status_id', 'sub_status_id', 'assigned_to', 'priority', 'city', 'state', 'country',
            'location', 'pincode', 'is_blocked', 'is_reported', 'is_contact_saved',
            'ticket_size', 'notes', 'description', 'device_type',
            'created_at', 'updated_at', 'assigned_at', 'reassigned_at',
        ];

        if (!in_array($field, $allowed)) return;

        // Check if value is empty/null for operators that require a value
        if (!in_array($operator, ['is_empty', 'is_not_empty'])) {
            if ($value === null || $value === '' || $value === 'null') {
                return;
            }
            if (is_array($value)) {
                $actual = array_filter($value, fn($v) => $v !== 'null' && $v !== null && $v !== '');
                // Allow if it explicitly checks for null
                if (empty($actual) && !in_array('null', $value, true) && !in_array(null, $value, true)) {
                    return;
                }
            }
        }

        if ($field === 'lead_status_id') {
            match ($operator) {
                'equal'        => $value === 'null' || $value === null
                    ? $query->whereNull('lead_status_id')
                    : $query->where(function ($q) use ($value) {
                        $q->where('lead_status_id', '=', $value)
                          ->orWhere('sub_status_id', '=', $value);
                    }),
                'not_equal'    => $value === 'null' || $value === null
                    ? $query->whereNotNull('lead_status_id')
                    : $query->where('lead_status_id', '!=', $value)
                            ->where(function ($q) use ($value) {
                                $q->whereNull('sub_status_id')
                                  ->orWhere('sub_status_id', '!=', $value);
                            }),
                'contains'     => $query->where('lead_status_id', 'LIKE', "%{$value}%"),
                'not_contains' => $query->where('lead_status_id', 'NOT LIKE', "%{$value}%"),
                'starts_with'  => $query->where('lead_status_id', 'LIKE', "{$value}%"),
                'ends_with'    => $query->where('lead_status_id', 'LIKE', "%{$value}"),
                'greater'      => $query->where('lead_status_id', '>', $value),
                'less'         => $query->where('lead_status_id', '<', $value),
                'between'      => (function () use ($query, $value) {
                    $parts = is_array($value) ? $value : explode(',', $value ?? '');
                    if (count($parts) === 2) {
                        $query->whereBetween('lead_status_id', [trim($parts[0]), trim($parts[1])]);
                    }
                })(),
                'in'           => (function () use ($query, $value) {
                    $values = (array) $value;
                    $hasNull = in_array('null', $values, true) || in_array(null, $values, true);
                    $actualValues = array_filter($values, fn($v) => $v !== 'null' && $v !== null && $v !== '');
                    
                    if ($hasNull && !empty($actualValues)) {
                        $query->where(function($q) use ($actualValues) {
                            $q->whereIn('lead_status_id', $actualValues)
                              ->orWhereIn('sub_status_id', $actualValues)
                              ->orWhereNull('lead_status_id');
                        });
                    } elseif ($hasNull) {
                        $query->whereNull('lead_status_id');
                    } else {
                        $query->where(function($q) use ($actualValues) {
                            $q->whereIn('lead_status_id', $actualValues)
                              ->orWhereIn('sub_status_id', $actualValues);
                        });
                    }
                })(),
                'not_in'       => $query->whereNotIn('lead_status_id', (array) $value)
                                         ->where(function($q) use ($value) {
                                             $q->whereNull('sub_status_id')
                                               ->orWhereNotIn('sub_status_id', (array) $value);
                                         }),
                'is_empty'     => $query->where(function ($q) {
                    $q->whereNull('lead_status_id')->orWhere('lead_status_id', '');
                }),
                'is_not_empty' => $query->where(function ($q) {
                    $q->whereNotNull('lead_status_id')->where('lead_status_id', '!=', '');
                }),
                default        => null,
            };
            return;
        }

        match ($operator) {
            'equal'        => $value === 'null' || $value === null ? $query->whereNull($field) : $query->where($field, '=', $value),
            'not_equal'    => $value === 'null' || $value === null ? $query->whereNotNull($field) : $query->where($field, '!=', $value),
            'contains'     => $query->where($field, 'LIKE', "%{$value}%"),
            'not_contains' => $query->where($field, 'NOT LIKE', "%{$value}%"),
            'starts_with'  => $query->where($field, 'LIKE', "{$value}%"),
            'ends_with'    => $query->where($field, 'LIKE', "%{$value}"),
            'greater'      => $query->where($field, '>', $value),
            'less'         => $query->where($field, '<', $value),
            'between'      => (function () use ($query, $field, $value) {
                $parts = is_array($value) ? $value : explode(',', $value ?? '');
                if (count($parts) === 2) {
                    $query->whereBetween($field, [trim($parts[0]), trim($parts[1])]);
                }
            })(),
            'in'           => (function () use ($query, $field, $value) {
                $values = (array) $value;
                $hasNull = in_array('null', $values, true) || in_array(null, $values, true);
                $actualValues = array_filter($values, fn($v) => $v !== 'null' && $v !== null && $v !== '');
                
                if ($hasNull && !empty($actualValues)) {
                    $query->where(function($q) use ($field, $actualValues) {
                        $q->whereIn($field, $actualValues)->orWhereNull($field);
                    });
                } elseif ($hasNull) {
                    $query->whereNull($field);
                } elseif (!empty($actualValues)) {
                    $query->whereIn($field, $actualValues);
                }
            })(),
            'not_in'       => (function () use ($query, $field, $value) {
                $values = (array) $value;
                $hasNull = in_array('null', $values, true) || in_array(null, $values, true);
                $actualValues = array_filter($values, fn($v) => $v !== 'null' && $v !== null && $v !== '');
                
                if ($hasNull && !empty($actualValues)) {
                    $query->whereNotNull($field)->whereNotIn($field, $actualValues);
                } elseif ($hasNull) {
                    $query->whereNotNull($field);
                } elseif (!empty($actualValues)) {
                    $query->whereNotIn($field, $actualValues);
                }
            })(),
            'is_empty'     => $query->where(function ($q) use ($field) {
                $q->whereNull($field)->orWhere($field, '');
            }),
            'is_not_empty' => $query->where(function ($q) use ($field) {
                $q->whereNotNull($field)->where($field, '!=', '');
            }),
            default => null,
        };
    }

    /**
     * Default input widget for a field type (before an operator is chosen).
     *
     *  text_field    → Flutter TextField
     *  number_field  → Flutter TextField (keyboardType: number)
     *  date_picker   → Flutter DatePicker
     *  dropdown      → Flutter DropdownButton / single select
     *  multi_select  → Flutter MultiSelect chip list
     *  toggle        → Flutter Switch / bool toggle
     */
    protected function getDefaultInputType(string $type): string
    {
        return match ($type) {
            'text'    => 'text_field',
            'number'  => 'number_field',
            'date'    => 'date_picker',
            'select'  => 'dropdown',
            'boolean' => 'toggle',
            default   => 'text_field',
        };
    }

    /**
     * Return operator definitions for a given field type.
     *
     * Each operator carries:
     *  - value        : operator key sent to the API
     *  - label        : human-readable label shown in Flutter UI
     *  - input_type   : Flutter widget to render for the value input
     *      text_field    → single-line text
     *      number_field  → numeric keyboard text field
     *      date_picker   → single date picker
     *      date_range    → two date pickers (from / to)
     *      number_range  → two number fields (min / max)
     *      dropdown      → single-select dropdown
     *      multi_select  → multi-select chip/checkbox list
     *      toggle        → bool switch (Yes / No)
     *      none          → no value input needed
     *  - value_count  : how many values the rule sends (1 = single, 2 = array of two)
     */
    protected function getOperatorsForType(string $type): array
    {
        return match ($type) {
            'text' => [
                ['value' => 'contains',     'label' => 'Contains',      'input_type' => 'text_field',  'value_count' => 1],
                ['value' => 'not_contains', 'label' => 'Not Contains',  'input_type' => 'text_field',  'value_count' => 1],
                ['value' => 'equal',        'label' => 'Equal',         'input_type' => 'text_field',  'value_count' => 1],
                ['value' => 'not_equal',    'label' => 'Not Equal',     'input_type' => 'text_field',  'value_count' => 1],
                ['value' => 'starts_with',  'label' => 'Starts With',   'input_type' => 'text_field',  'value_count' => 1],
                ['value' => 'ends_with',    'label' => 'Ends With',     'input_type' => 'text_field',  'value_count' => 1],
                ['value' => 'is_empty',     'label' => 'Is Empty',      'input_type' => 'none',        'value_count' => 0],
                ['value' => 'is_not_empty', 'label' => 'Is Not Empty',  'input_type' => 'none',        'value_count' => 0],
            ],
            'number' => [
                ['value' => 'equal',     'label' => 'Equal',        'input_type' => 'number_field', 'value_count' => 1],
                ['value' => 'not_equal', 'label' => 'Not Equal',    'input_type' => 'number_field', 'value_count' => 1],
                ['value' => 'greater',   'label' => 'Greater Than', 'input_type' => 'number_field', 'value_count' => 1],
                ['value' => 'less',      'label' => 'Less Than',    'input_type' => 'number_field', 'value_count' => 1],
                ['value' => 'between',   'label' => 'Between',      'input_type' => 'number_range', 'value_count' => 2],
                ['value' => 'is_empty',  'label' => 'Is Empty',     'input_type' => 'none',         'value_count' => 0],
            ],
            'date' => [
                ['value' => 'equal',    'label' => 'On',      'input_type' => 'date_picker', 'value_count' => 1],
                ['value' => 'greater',  'label' => 'After',   'input_type' => 'date_picker', 'value_count' => 1],
                ['value' => 'less',     'label' => 'Before',  'input_type' => 'date_picker', 'value_count' => 1],
                ['value' => 'between',  'label' => 'Between', 'input_type' => 'date_range',  'value_count' => 2],
                ['value' => 'is_empty', 'label' => 'Is Empty','input_type' => 'none',        'value_count' => 0],
            ],
            'select' => [
                ['value' => 'in',        'label' => 'Is Any Of',  'input_type' => 'multi_select', 'value_count' => 1],
                ['value' => 'not_in',    'label' => 'Is None Of', 'input_type' => 'multi_select', 'value_count' => 1],
                ['value' => 'equal',     'label' => 'Equal',      'input_type' => 'dropdown',     'value_count' => 1],
                ['value' => 'not_equal', 'label' => 'Not Equal',  'input_type' => 'dropdown',     'value_count' => 1],
            ],
            'boolean' => [
                ['value' => 'equal', 'label' => 'Is', 'input_type' => 'toggle', 'value_count' => 1],
            ],
            default => [
                ['value' => 'equal', 'label' => 'Equal', 'input_type' => 'text_field', 'value_count' => 1],
            ],
        };
    }
}

