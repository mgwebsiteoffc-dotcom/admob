@php
$map = [
    'green' => ['ACTIVE', 'active', 'paid', 'recovered', 'reconciled', 'completed', 'approved', 'resolved', 'connected', 'matched', 'ready', 'published', 'processed', 'success', 'auto'],
    'red' => ['INVALID', 'invalid', 'failed', 'rejected', 'suspended', 'cancelled', 'overdue', 'error', 'critical', 'written_off', 'urgent'],
    'amber' => ['UNDER_REVIEW', 'SCHEDULED', 'under_review', 'pending', 'past_due', 'trialing', 'investigating', 'evidence_ready', 'processing', 'queued', 'draft', 'DRAFT', 'ON_HOLD', 'high', 'warning'],
    'blue' => ['submitted', 'claim_raised', 'raised', 'in_progress', 'running', 'info', 'normal'],
    'gray' => ['COMPLETED', 'STOPPED', 'closed', 'disabled', 'inactive', 'archived', 'low', 'void'],
];
$color = 'gray';
foreach ($map as $c => $values) {
    if (in_array($value, $values, true)) { $color = $c; break; }
}
$label = [
    'INVALID' => 'Needs attention',
    'ON_HOLD' => 'Paused',
    'UNDER_REVIEW' => 'Under review',
    'evidence_ready' => 'Evidence ready',
    'claim_raised' => 'Claim raised',
    'in_progress' => 'In progress',
    'past_due' => 'Past due',
][$value] ?? ucwords(str_replace(['_', '-'], ' ', (string) $value));
@endphp
<span class="badge {{ $color }}">{{ $label }}</span>
