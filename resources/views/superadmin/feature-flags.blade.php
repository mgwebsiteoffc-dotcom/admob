@extends('layouts.superadmin')

@section('title', 'Feature flags')
@section('crumb', 'Platform-level kill switches')

@section('content')
<div class="card">
    <div class="card-head"><h2>{{ $flags->count() }} flags</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Key</th><th>Description</th><th>Rollout</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($flags as $flag)
                <tr>
                    <td class="mono strong">{{ $flag->key }}</td>
                    <td class="dim">{{ $flag->description }}</td>
                    <td class="dim">{{ $flag->rollout ? json_encode($flag->rollout) : '100%' }}</td>
                    <td><x-status-badge :value="$flag->is_enabled ? 'active' : 'disabled'" /></td>
                    <td>
                        <form method="POST" action="{{ route('superadmin.feature-flags.toggle', $flag) }}">
                            @csrf @method('PATCH')
                            <button class="btn sm {{ $flag->is_enabled ? 'danger' : 'primary' }}" type="submit">
                                {{ $flag->is_enabled ? 'Disable' : 'Enable' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty"><div class="big">No flags defined</div>Seed default flags with the database seeder.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
