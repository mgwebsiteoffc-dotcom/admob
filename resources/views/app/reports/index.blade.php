@extends('layouts.app')

@section('title', 'Reports')
@section('crumb', 'Exports · CSV downloads')

@section('content')
<div class="card">
    <div class="card-head"><h2>Download reports</h2><span class="sub">Generated live from your workspace data</span></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Report</th><th>Contents</th><th></th></tr></thead>
            <tbody>
            @foreach($reports as $report)
                <tr>
                    <td class="strong">{{ $report['name'] }}</td>
                    <td class="dim">{{ $report['desc'] }}</td>
                    <td style="text-align:right">
                        <a class="btn sm" href="{{ route('app.reports.download', $report['slug']) }}">⬇ CSV</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
