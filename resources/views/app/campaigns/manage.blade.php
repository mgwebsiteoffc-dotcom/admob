@extends('layouts.app')

@section('title', 'Campaign toolkit')
@section('crumb', 'Blinkit · campaign toolkit')

@section('topbar-actions')
    <a class="btn" href="{{ route('app.campaigns.index') }}">← Campaigns</a>
@endsection

@section('content')
@if($errors->any())<div class="alert error" role="alert">{{ $errors->first() }}</div>@endif
@php($enabledCampaignTypes = $blinkitConfig['assets'] ?? [])
<div class="card mb-lg"><div class="card-head"><h2>Blinkit campaign workspace</h2></div><div class="card-body">
    <p class="dim" style="margin:0">This toolkit writes to the connected Blinkit advertiser account. Campaign creation is currently enabled here for <strong>PRODUCT_LISTING</strong> and <strong>BANNER_LISTING</strong> using the documented write schemas. Other visual formats have different creative/layout requirements and account-level availability; they are not falsely shown as create-ready here. @if($blinkitConfig) Enabled by Blinkit for this advertiser: {{ implode(', ', $enabledCampaignTypes) ?: 'none reported' }}.@endif</p>
    @if(!$connection)<p class="mt-lg">No connected Blinkit advertiser was found for your workspace. <a href="{{ route('app.settings.index') }}#connections">Connect Blinkit</a> to enable live actions.</p>@elseif(!$blinkitConfig)<p class="mt-lg">Blinkit’s enabled campaign configuration could not be verified. Create actions stay disabled until that read succeeds.</p>@endif
</div></div>

@if($connection)
<div class="card mb-lg"><div class="card-head"><h2>Blinkit product catalogue</h2><span class="sub">{{ number_format($products->count()) }} cached products</span></div><div class="card-body"><form method="POST" action="{{ route('app.campaigns.catalogue.sync') }}">@csrf<button class="btn" type="submit">⟳ Refresh product catalogue</button></form>@if($products->isNotEmpty())<div class="dim mt-lg">Recent products: @foreach($products->take(8) as $p) {{ $p->name }} (#{{ $p->external_id }}){{ !$loop->last ? ' · ' : '' }}@endforeach</div>@endif</div></div>
@endif

<div class="grid grid-2">
<div class="card"><div class="card-head"><h2>Create a PRODUCT_LISTING campaign</h2><span class="sub">1 campaign per safe write</span></div><div class="card-body">
@if($errors->has('create'))<div class="alert error">{{ $errors->first('create') }}</div>@endif
<form method="POST" action="{{ route('app.campaigns.create-blinkit') }}">@csrf<input type="hidden" name="asset_type" value="PRODUCT_LISTING">
    <label class="fl">Campaign name</label><input class="input" name="campaign_name" required maxlength="120" value="{{ old('campaign_name') }}" placeholder="e.g. Summer search – Ghaziabad">
    <label class="fl mt-lg">Blinkit product IDs (1–50)</label><input class="input" name="product_ids" required value="{{ old('product_ids') }}" placeholder="523812, 523815">
    <div class="form-hint">Use product IDs from your Blinkit catalogue. If the catalogue below is empty, add/sync products from Product Hub or enter IDs supplied by Blinkit.</div>
    @if($products->isNotEmpty())<div class="form-hint">Select catalogue products, then click Use selected IDs:</div><div class="table-wrap" style="max-height:180px;overflow:auto"><table class="tbl"><tbody>@foreach($products->take(80) as $p)<tr><td><input type="checkbox" class="catalogue-product" value="{{ $p->external_id }}"></td><td>{{ $p->name }}</td><td class="mono">{{ $p->external_id }}</td></tr>@endforeach</tbody></table></div><button class="btn sm mt-lg" type="button" onclick="document.querySelector('[name=product_ids]').value=Array.from(document.querySelectorAll('.catalogue-product:checked')).map(el=>el.value).join(', ')">Use selected IDs</button>@endif
    <div class="form-row cols-2 mt-lg"><div><label class="fl">Start date</label><input class="input" type="date" name="campaign_start" required min="{{ now()->toDateString() }}" value="{{ old('campaign_start', now()->toDateString()) }}"></div><div><label class="fl">End date</label><input class="input" type="date" name="campaign_end" required value="{{ old('campaign_end', now()->addDays(30)->toDateString()) }}"></div></div>
    <div class="form-row cols-2 mt-lg"><div><label class="fl">Blinkit city IDs</label><input class="input" name="city_ids" value="{{ old('city_ids', '-1') }}" placeholder="-1 for All India"><div class="form-hint">Use -1 for All India, or enter IDs from Blinkit /config.</div></div><div><label class="fl">Daily or total budget (₹)</label><input class="input" name="total_budget" type="number" min="1" step="1" required value="{{ old('total_budget', 5000) }}"></div></div>
    <label class="fl mt-lg">Budget pacing</label><select class="input" name="pacing_type"><option value="DAILY">Daily budget</option><option value="NONPACED">Total campaign budget</option></select>
    <label class="fl mt-lg">Keyword targeting (optional)</label><textarea class="input" name="keyword_lines" rows="4" placeholder="keyword | EXACT CPM | SMART CPM&#10;soap case | 450 | 300">{{ old('keyword_lines') }}</textarea><div class="form-hint">One per line. Enter the keyword then EXACT and/or SMART CPM, separated by |. Example: bath soap case | 450 | 300.</div>
    <div class="mt-lg"><button class="btn primary" type="submit" @disabled(!$connection || !in_array('PRODUCT_LISTING', $enabledCampaignTypes, true))>Create on Blinkit</button></div>
</form>
</div></div>

<div class="card"><div class="card-head"><h2>Keyword suggestions & watchlist</h2></div><div class="card-body">
@if($errors->has('suggest'))<div class="alert error">{{ $errors->first('suggest') }}</div>@endif
<form method="POST" action="{{ route('app.campaigns.keywords.suggest') }}">@csrf<label class="fl">Product IDs for suggestions</label><input class="input" name="product_ids" required placeholder="One or more product IDs (up to 50)"><label class="fl mt-lg">City IDs (optional)</label><input class="input" name="city_ids" placeholder="-1 for All India"><div class="mt-lg"><button class="btn" type="submit" @disabled(!$connection || !in_array('PRODUCT_LISTING', $enabledCampaignTypes, true))>Fetch keyword suggestions</button></div></form>
<form method="POST" action="{{ route('app.campaigns.keywords.refresh-bids') }}" class="mt-lg">@csrf<label class="fl">Bid guidance city IDs (optional)</label><div class="form-row cols-2"><input class="input" name="city_ids" placeholder="Leave blank for All India"><button class="btn" type="submit" @disabled(!$connection || !in_array('PRODUCT_LISTING', $enabledCampaignTypes, true) || !$keywords->where('is_watched', true)->count())>Refresh bids for watched keywords</button></div><div class="form-hint">Blinkit bid ranges are limited to ten keywords per request; the platform batches your watchlist safely.</div></form>
<form method="POST" action="{{ route('app.campaigns.keywords.watch') }}" class="form-row cols-2 mt-lg">@csrf<input class="input" name="keyword" maxlength="160" required placeholder="Add a keyword manually"><input type="hidden" name="watched" value="1"><button class="btn" type="submit" @disabled(!$connection)>Add to watchlist</button></form>
<div class="table-wrap mt-lg"><table class="tbl"><thead><tr><th>Keyword</th><th>Suggested CPM</th><th>Search volume</th><th>Watchlist</th></tr></thead><tbody>
@forelse($keywords as $keyword)<tr><td class="strong">{{ $keyword->keyword }}</td><td>₹{{ $keyword->suggested_min ?? '—' }} – ₹{{ $keyword->suggested_max ?? '—' }}</td><td>{{ number_format($keyword->searches) }}</td><td><form method="POST" action="{{ route('app.campaigns.keywords.watch') }}">@csrf<input type="hidden" name="keyword" value="{{ $keyword->keyword }}"><input type="hidden" name="watched" value="{{ $keyword->is_watched ? 0 : 1 }}"><button class="btn sm" type="submit" @disabled(!$connection)>{{ $keyword->is_watched ? '★ Watching · Remove' : '☆ Watch' }}</button></form></td></tr>
@empty<tr><td colspan="4" class="empty">Fetch suggestions to start a keyword list, then watch keywords you want to track.</td></tr>@endforelse
</tbody></table></div>
</div></div>
</div>

@include('app.campaigns.banner-listing-form')

<div class="card mt-lg"><div class="card-head"><h2>Creative asset library</h2><span class="sub">Upload assets to Blinkit CDN</span></div><div class="card-body">
@if($errors->has('asset'))<div class="alert error">{{ $errors->first('asset') }}</div>@endif
<p class="dim">Upload a creative image (maximum 5 MB). Blinkit returns the CDN URL; use that URL in compatible visual-campaign creative fields. Uploading alone does not create a campaign or imply creative approval; use the BANNER_LISTING form above to create that supported visual format.</p>
<form method="POST" action="{{ route('app.campaigns.creatives.upload') }}" enctype="multipart/form-data">@csrf<div class="form-row cols-2"><div><label class="fl">Asset name</label><input class="input" name="name" maxlength="160" placeholder="Campaign creative"></div><div><label class="fl">Image file</label><input class="input" type="file" name="asset" accept="image/*" required></div></div><div class="mt-lg"><button class="btn primary" type="submit" @disabled(!$connection)>Upload to Blinkit</button></div></form>
<div class="table-wrap mt-lg"><table class="tbl"><thead><tr><th>Name</th><th>Format</th><th>Size</th><th>Status</th><th>CDN URL</th></tr></thead><tbody>@forelse($assets as $asset)<tr><td>{{ $asset->name }}</td><td>{{ $asset->mime ?? '—' }}</td><td>{{ number_format($asset->bytes/1024,1) }} KB</td><td>{{ ucfirst($asset->status) }}</td><td>@if($asset->cdn_url)<a href="{{ $asset->cdn_url }}" target="_blank" rel="noopener">View uploaded asset</a>@else — @endif</td></tr>@empty<tr><td colspan="5" class="empty">No uploaded creatives yet.</td></tr>@endforelse</tbody></table></div>
</div></div>
@endsection
