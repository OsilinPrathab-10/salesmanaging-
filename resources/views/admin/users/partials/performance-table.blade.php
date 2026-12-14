@forelse($users as $user)
    @php
        $conversionRate = $user['conversion_rate'];
        $performanceClass = $conversionRate >= 20 ? 'success' : ($conversionRate >= 10 ? 'warning' : 'danger');
        $performanceText = $conversionRate >= 20 ? 'Excellent' : ($conversionRate >= 10 ? 'Good' : 'Needs Improvement');
    @endphp
    <tr>
        <td>
            <div class="d-flex align-items-center">
                <div class="flex-shrink-0 me-2">
                    <div class="letter-avatar rounded-circle bg-light-primary text-primary"
                        style="width: 35px; height: 35px; line-height: 35px; text-align: center; font-weight: bold;">
                        {{ substr($user['name'], 0, 1) }}
                    </div>
                </div>
                <div>
                    <h6 class="mb-0">{{ $user['name'] }}</h6>
                </div>
            </div>
        </td>
        <td>{{ $user['assigned_leads'] }}</td>
        <td>{{ $user['conversions'] }}</td>
        <td>
            <div class="progress" style="height: 5px;">
                <div class="progress-bar bg-{{ $performanceClass }}" role="progressbar"
                    style="width: {{ $conversionRate }}%" aria-valuenow="{{ $conversionRate }}" aria-valuemin="0"
                    aria-valuemax="100"></div>
            </div>
            <small class="text-{{ $performanceClass }}">{{ $conversionRate }}%</small>
        </td>
        <td>₹{{ number_format($user['total_conversion_value'], 2) }}</td>
        <td><span class="badge badge-{{ $performanceClass }}">{{ $performanceText }}</span></td>
    </tr>
@empty
    <tr>
        <td colspan="6" class="text-center py-4">
            <div class="text-muted">No performance data found for the selected criteria.</div>
        </td>
    </tr>
@endforelse