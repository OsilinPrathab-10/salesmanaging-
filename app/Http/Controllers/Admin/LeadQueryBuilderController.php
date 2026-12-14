<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadStatus;
use App\Models\Product;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LeadQueryBuilderController extends Controller
{
    /**
     * Return the dynamic field schema for the query builder.
     * Reads column types from the DB schema and enriches with options.
     */
    public function fieldSchema()
    {
        // Whitelist of fields to expose (column => config overrides)
        $whitelist = [
            'full_name'       => ['label' => 'Full Name',        'type' => 'text'],
            'phone'           => ['label' => 'Phone',            'type' => 'text'],
            'email'           => ['label' => 'Email',            'type' => 'text'],
            'source_platform' => ['label' => 'Source Platform',  'type' => 'select'],
            'campaign_id'     => ['label' => 'Campaign',         'type' => 'select'],
            'product_id'      => ['label' => 'Product',          'type' => 'select'],
            'lead_status_id'  => ['label' => 'Lead Status',      'type' => 'select'],
            'sub_status_id'   => ['label' => 'Child Status',     'type' => 'select'],
            'assigned_to'     => ['label' => 'Assigned To',      'type' => 'select'],
            'priority'        => ['label' => 'Priority',         'type' => 'select'],
            'city'            => ['label' => 'City',             'type' => 'text'],
            'state'           => ['label' => 'State',            'type' => 'text'],
            'country'         => ['label' => 'Country',          'type' => 'text'],
            'location'        => ['label' => 'Location',         'type' => 'text'],
            'pincode'         => ['label' => 'Pincode',          'type' => 'text'],
            'is_blocked'      => ['label' => 'Is Blocked',       'type' => 'boolean'],
            'is_reported'     => ['label' => 'Is Reported',      'type' => 'boolean'],
            'is_contact_saved'=> ['label' => 'Contact Saved',    'type' => 'boolean'],
            'is_proper'       => ['label' => 'Is Proper Lead',   'type' => 'boolean'],
            'ticket_size'     => ['label' => 'Ticket Size',      'type' => 'number'],
            'notes'           => ['label' => 'Notes',            'type' => 'text'],
            'description'     => ['label' => 'Description',      'type' => 'text'],
            'device_type'     => ['label' => 'Device Type',      'type' => 'text'],
            'created_at'      => ['label' => 'Created Date',     'type' => 'date'],
            'updated_at'      => ['label' => 'Updated Date',     'type' => 'date'],
            'assigned_at'     => ['label' => 'Assigned Date',    'type' => 'date'],
            'reassigned_at'   => ['label' => 'Reassigned Date',  'type' => 'date'],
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

        // Options for select fields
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
            'product_id'     => array_merge([['value' => 'null', 'label' => 'No Product']], Product::orderBy('name')->get(['id as value', 'name as label'])->toArray()),
            'lead_status_id' => $statusOptions,
            'sub_status_id'  => $subStatusOptions,
            'assigned_to'    => User::role(['Sales Executive', 'Manager'])->where('is_active', true)->get(['id as value', 'name as label'])->toArray(),
        ];

        $fields = [];
        foreach ($whitelist as $column => $config) {
            $field = [
                'field'    => $column,
                'label'    => $config['label'],
                'type'     => $config['type'],
                'options'  => $selectOptions[$column] ?? [],
                'operators'=> $this->getOperatorsForType($config['type']),
            ];
            $fields[] = $field;
        }

        return response()->json(['success' => true, 'fields' => $fields]);
    }

    /**
     * Get valid operators for a given field type.
     */
    protected function getOperatorsForType(string $type): array
    {
        return match ($type) {
            'text'    => [
                ['value' => 'contains',    'label' => 'Contains'],
                ['value' => 'not_contains','label' => 'Not Contains'],
                ['value' => 'equal',       'label' => 'Equal'],
                ['value' => 'not_equal',   'label' => 'Not Equal'],
                ['value' => 'starts_with', 'label' => 'Starts With'],
                ['value' => 'ends_with',   'label' => 'Ends With'],
                ['value' => 'is_empty',    'label' => 'Is Empty'],
                ['value' => 'is_not_empty','label' => 'Is Not Empty'],
            ],
            'number'  => [
                ['value' => 'equal',       'label' => 'Equal'],
                ['value' => 'not_equal',   'label' => 'Not Equal'],
                ['value' => 'greater',     'label' => 'Greater Than'],
                ['value' => 'less',        'label' => 'Less Than'],
                ['value' => 'between',     'label' => 'Between'],
                ['value' => 'is_empty',    'label' => 'Is Empty'],
            ],
            'date'    => [
                ['value' => 'equal',       'label' => 'On'],
                ['value' => 'greater',     'label' => 'After'],
                ['value' => 'less',        'label' => 'Before'],
                ['value' => 'between',     'label' => 'Between'],
                ['value' => 'is_empty',    'label' => 'Is Empty'],
            ],
            'select'  => [
                ['value' => 'in',          'label' => 'Is Any Of'],
                ['value' => 'not_in',      'label' => 'Is None Of'],
                ['value' => 'equal',       'label' => 'Equal'],
                ['value' => 'not_equal',   'label' => 'Not Equal'],
            ],
            'boolean' => [
                ['value' => 'equal',       'label' => 'Is'],
            ],
            default   => [
                ['value' => 'equal',       'label' => 'Equal'],
            ],
        };
    }

    /**
     * Execute the query and return paginated results.
     */
    public function execute(Request $request)
    {
        $request->validate([
            'condition'        => 'required|in:AND,OR',
            'rules'            => 'required|array|min:1',
            'rules.*.field'    => 'required|string',
            'rules.*.operator' => 'required|string',
        ]);

        $condition = strtoupper($request->condition); // 'AND' | 'OR'
        $rules     = $request->rules;

        $query = Lead::with(['assignedUser', 'status', 'subStatus', 'product', 'firstCallLog'])
            ->withCount([
                'callLogs as incoming_count' => function ($q) {
                    $q->where('call_type', 'incoming');
                },
                'callLogs as outgoing_count' => function ($q) {
                    $q->where('call_type', 'outgoing');
                }
            ])
            ->latest();

        if ($condition === 'AND') {
            foreach ($rules as $rule) {
                $this->applyRule($query, $rule);
            }
        } else {
            // OR — wrap all conditions inside a single where group
            $query->where(function ($q) use ($rules) {
                foreach ($rules as $rule) {
                    $q->orWhere(function ($inner) use ($rule) {
                        $this->applyRule($inner, $rule);
                    });
                }
            });
        }

        $perPage = $request->get('per_page', 20);
        $leads   = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'total'   => $leads->total(),
            'data'    => $leads->map(fn($l) => [
                'id'              => $l->id,
                'full_name'       => $l->full_name,
                'phone'           => $l->phone,
                'source_platform' => ucfirst($l->source_platform ?? ''),
                'status'          => $l->status?->name ?? '—',
                'sub_status'      => $l->subStatus?->name ?? null,
                'sub_status_id'   => $l->sub_status_id,
                'product'         => $l->product?->name ?? '—',
                'assigned_to'     => $l->assignedUser?->name ?? 'Unassigned',
                'ticket_size'     => $l->ticket_size,
                'reentry_count'   => $l->reentry_count ?? 0,
                'created_at'      => $l->created_at?->format('d M Y'),
                'incoming_count'  => $l->incoming_count,
                'outgoing_count'  => $l->outgoing_count,
                'is_blocked'      => (bool)$l->is_blocked,
                'is_reported'     => (bool)$l->is_reported,
                'is_proper'       => (bool)$l->is_proper,
                'first_call_time' => $l->firstCallLog?->called_at?->format('Y-m-d H:i') ?? null,
                'first_call_diff' => (function () use ($l) {
                    $firstCall = $l->firstCallLog;
                    if (!$firstCall || !$firstCall->called_at) return null;
                    $diffSeconds = $l->created_at->diffInSeconds($firstCall->called_at);
                    $h = floor($diffSeconds / 3600);
                    $m = floor(($diffSeconds % 3600) / 60);
                    $s = $diffSeconds % 60;
                    if ($h > 0) return "{$h}h {$m}m";
                    if ($m > 0) return "{$m}m {$s}s";
                    return "{$s}s";
                })(),
            ]),
            'pagination' => [
                'current_page' => $leads->currentPage(),
                'last_page'    => $leads->lastPage(),
                'per_page'     => $leads->perPage(),
                'total'        => $leads->total(),
            ],
        ]);
    }

    /**
     * Apply a single rule to the query builder.
     */
    protected function applyRule($query, array $rule): void
    {
        $field    = $rule['field']    ?? null;
        $operator = $rule['operator'] ?? null;
        $value    = $rule['value']    ?? null;

        if (!$field || !$operator) return;

        // Security: only allow whitelisted fields
        $allowed = [
            'full_name','phone','email','source_platform','campaign_id','product_id',
            'lead_status_id','sub_status_id','assigned_to','priority','city','state','country',
            'location','pincode','is_blocked','is_reported','is_contact_saved','is_proper',
            'ticket_size','notes','description','device_type',
            'created_at','updated_at','assigned_at','reassigned_at',
        ];

        if (!in_array($field, $allowed)) return;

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
                } else {
                    $query->whereIn($field, $actualValues);
                }
            })(),
            'not_in'       => $query->whereNotIn($field, (array) $value),
            'is_empty'     => $query->where(function ($q) use ($field) {
                $q->whereNull($field)->orWhere($field, '');
            }),
            'is_not_empty' => $query->where(function ($q) use ($field) {
                $q->whereNotNull($field)->where($field, '!=', '');
            }),
            default        => null,
        };
    }
}

