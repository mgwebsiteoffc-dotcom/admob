<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function index(Request $request): View
    {
        $query = Lead::query();
        $status = $request->string('status')->toString();
        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        return view('superadmin.leads.index', [
            'leads' => $query->latest()->paginate(30)->withQueryString(),
            'filters' => ['status' => $status ?: 'all'],
            'counts' => Lead::query()->selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status'),
        ]);
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:new,contacted,converted,closed']]);
        $lead->update($data);

        return back()->with('status', 'Lead status updated.');
    }
}
