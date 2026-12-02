@extends('layouts.app')

@section('title', 'Sales overview')
@section('crumb', 'SalesPilot · city and product performance')

@section('topbar-actions')
    <a class="btn sm" href="{{ route('app.products.index') }}">▦ Switch product</a>
    <a class="btn sm" href="{{ route('app.sales.template') }}">⬇ Get template</a>
@endsection

@section('content')
<section class="sales-welcome">
    <div>
        <span class="product-tile-eyebrow">SALESPILOT · SALES INTELLIGENCE</span>
        <h2>Know what’s selling,<br>where it’s selling.</h2>
        <p>Upload your sales report to compare product, city and category performance over time.</p>
    </div>
    <div class="sales-welcome-meta">
        <strong>{{ number_format($recordCount) }}</strong>
        <span>sales rows in this brand workspace</span>
    </div>
</section>

<section class="card sales-import-card" id="sales-import">
    <div class="sales-import-title">
        <div class="sales-import-icon">↑</div>
        <div><h2>Upload sales report</h2><p>Use a CSV file with item, city, category, date, quantity and sales value columns.</p></div>
        <a class="btn sm" href="{{ route('app.sales.template') }}">Download sample file</a>
    </div>
    <form method="POST" action="{{ route('app.sales.import') }}" enctype="multipart/form-data" class="sales-import-form">
        @csrf
        <div class="sales-upload-field">
            <label for="sales-file">Sales file</label>
            <input id="sales-file" class="input" type="file" name="file" accept=".csv,.txt,text/csv" required>
        </div>
        <div class="sales-upload-field">
            <label for="sales-mode">How to add this file</label>
            <select id="sales-mode" class="input" name="mode" required>
                <option value="dates">Refresh matching dates (recommended)</option>
                <option value="append">Add all rows as additional sales</option>
                <option value="replace">Replace all saved sales data</option>
            </select>
        </div>
        <button class="btn primary" type="submit">Upload sales</button>
    </form>
    <p class="form-hint">Up to 50,000 rows per upload. “Refresh matching dates” replaces only dates present in the file, so you can safely update a month without duplicating it.</p>
</section>

@if($recordCount > 0)
<section class="sales-filter-card card">
    <div class="sales-filter-top">
        <div><h2>Explore your sales</h2><p>Filter the dashboard to spot product and location trends.</p></div>
        <div class="sales-metric-switch" role="group" aria-label="Choose performance measure">
            <button type="button" class="active" data-metric="value">Sales value</button>
            <button type="button" data-metric="qty">Units sold</button>
        </div>
    </div>
    <div class="sales-filters">
        <label><span>City</span><select id="filter-city"><option value="">All cities</option></select></label>
        <label><span>Product</span><select id="filter-item"><option value="">All products</option></select></label>
        <label><span>Category</span><select id="filter-category"><option value="">All categories</option></select></label>
        <label><span>Month</span><select id="filter-month"><option value="">All available dates</option></select></label>
        <label><span>From</span><input id="filter-from" type="date"></label>
        <label><span>To</span><input id="filter-to" type="date"></label>
        <button type="button" class="btn" id="sales-reset">Reset filters</button>
    </div>
</section>

<section class="sales-kpis" id="sales-kpis" aria-live="polite"></section>
<section class="sales-comparison" id="sales-comparison" aria-live="polite"></section>

<section class="sales-dashboard-grid">
    <article class="card sales-panel sales-trend-panel">
        <div class="sales-panel-head"><div><h2>Sales trend</h2><p>Daily performance across your selected period</p></div><span class="sales-panel-tag" id="sales-period-label">All dates</span></div>
        <div id="sales-trend" class="sales-trend-chart"></div>
    </article>
    <article class="card sales-panel">
        <div class="sales-panel-head"><div><h2>Top cities</h2><p>Where your selected sales are coming from</p></div></div>
        <div id="sales-city-list" class="sales-rank-list"></div>
    </article>
    <article class="card sales-panel">
        <div class="sales-panel-head"><div><h2>Top products</h2><p>Best-performing products in this view</p></div></div>
        <div id="sales-item-list" class="sales-rank-list"></div>
    </article>
    <article class="card sales-panel sales-table-panel">
        <div class="sales-panel-head sales-table-head">
            <div><h2>Performance breakdown</h2><p>Search, sort and download the filtered results.</p></div>
            <div class="sales-table-tools">
                <input id="sales-search" class="input" type="search" placeholder="Search results…" aria-label="Search results">
                <select id="sales-group" class="input" aria-label="Group results">
                    <option value="item">By product</option><option value="city">By city</option><option value="category">By category</option><option value="month">By month</option><option value="date">By date</option>
                </select>
                <button id="sales-export" type="button" class="btn sm">⬇ Download</button>
            </div>
        </div>
        <div class="table-wrap">
            <table class="tbl sales-table" id="sales-table">
                <thead><tr><th>Group</th><th class="num">Units sold</th><th class="num">Sales value</th><th class="num">Daily average</th><th class="num">Average value / unit</th><th class="num">Share</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </article>
</section>
@else
<section class="sales-empty card">
    <div class="sales-empty-icon">◩</div>
    <h2>Your first sales report is one upload away</h2>
    <p>Start with the sample file to see sales trends by city, product and category. You can replace or refresh dates at any time.</p>
    <a class="btn primary" href="{{ route('app.sales.template') }}">Download the sample file</a>
</section>
@endif

<script>
const SALES_DATA = {{ \Illuminate\Support\Js::from($records) }};
</script>
@if($recordCount > 0)
<script>
(() => {
    const rows = SALES_DATA.map(r => ({...r, day: String(r.date).slice(0,10), month: String(r.date).slice(0,7)}));
    const $ = (selector) => document.querySelector(selector);
    const fmt = (value, digits = 0) => new Intl.NumberFormat('en-IN', { maximumFractionDigits: digits, minimumFractionDigits: digits }).format(value || 0);
    const money = (value) => '₹' + fmt(value, 0);
    const esc = (value) => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const all = (key) => [...new Set(rows.map(r => r[key]).filter(Boolean))].sort((a,b) => String(a).localeCompare(String(b)));
    const fill = (selector, values) => values.forEach(value => $(selector).add(new Option(value, value)));
    fill('#filter-city', all('city'));
    fill('#filter-item', all('item'));
    fill('#filter-category', all('category'));
    all('month').forEach(month => $("#filter-month").add(new Option(new Date(month+'-01T00:00:00').toLocaleDateString('en-IN',{month:'short',year:'numeric'}), month)));

    let metric = 'value';
    let exportRows = [];
    const controls = ['#filter-city','#filter-item','#filter-category','#filter-month','#filter-from','#filter-to','#sales-group','#sales-search'];
    controls.forEach(selector => $(selector)?.addEventListener('input', render));
    controls.slice(0,7).forEach(selector => $(selector)?.addEventListener('change', () => {
        if (selector === '#filter-month' && $(selector).value) {
            const [year, month] = $(selector).value.split('-').map(Number);
            const start = `${year}-${String(month).padStart(2,'0')}-01`;
            const last = new Date(year, month, 0).getDate();
            $('#filter-from').value = start;
            $('#filter-to').value = `${year}-${String(month).padStart(2,'0')}-${String(last).padStart(2,'0')}`;
        }
        render();
    }));
    $('#sales-reset').addEventListener('click', () => {
        ['#filter-city','#filter-item','#filter-category','#filter-month','#filter-from','#filter-to','#sales-search'].forEach(selector => $(selector).value = '');
        render();
    });
    document.querySelectorAll('.sales-metric-switch button').forEach(button => button.addEventListener('click', () => {
        metric = button.dataset.metric;
        document.querySelectorAll('.sales-metric-switch button').forEach(b => b.classList.toggle('active', b === button));
        render();
    }));
    $('#sales-export').addEventListener('click', () => {
        if (!exportRows.length) return;
        const cols = Object.keys(exportRows[0]);
        const csv = [cols.join(','), ...exportRows.map(row => cols.map(col => `"${String(row[col] ?? '').replaceAll('"','""')}"`).join(','))].join('\r\n');
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob([csv], {type:'text/csv'}));
        link.download = 'salespilot-report.csv'; link.click(); URL.revokeObjectURL(link.href);
    });

    function filteredRows() {
        const city = $('#filter-city').value, item = $('#filter-item').value, category = $('#filter-category').value;
        const from = $('#filter-from').value, to = $('#filter-to').value;
        return rows.filter(r => (!city || r.city === city) && (!item || r.item === item) && (!category || r.category === category) && (!from || r.day >= from) && (!to || r.day <= to));
    }
    function aggregate(data, key) {
        const map = new Map();
        data.forEach(row => {
            const k = row[key] || 'Uncategorised';
            const item = map.get(k) || { key:k, qty:0, value:0, days:new Set() };
            item.qty += row.qty; item.value += row.value; item.days.add(row.day); map.set(k,item);
        });
        return [...map.values()];
    }
    function render() {
        const data = filteredRows();
        const days = new Set(data.map(r => r.day)).size || 1;
        const qty = data.reduce((sum,r)=>sum+r.qty,0), value = data.reduce((sum,r)=>sum+r.value,0);
        const cities = new Set(data.map(r=>r.city)).size, items = new Set(data.map(r=>r.item)).size;
        const focus = metric === 'value' ? value : qty;
        const metricLabel = metric === 'value' ? 'Sales value' : 'Units sold';
        $('#sales-period-label').textContent = data.length ? `${days} active day${days===1?'':'s'}` : 'No matching data';
        $('#sales-kpis').innerHTML = [
            ['Total sales value', money(value), `${fmt(qty,1)} units sold`],
            ['Units sold', fmt(qty,1), `${items} products`],
            ['Average per active day', money(value/days), `${fmt(qty/days,1)} units per day`],
            ['Active cities', fmt(cities), `${items} products represented`],
        ].map(([label,val,note])=>`<article class="sales-kpi"><span>${label}</span><strong>${val}</strong><small>${note}</small></article>`).join('');
        renderComparison();
        renderTrend(data, metric, focus);
        renderRanks('#sales-city-list', aggregate(data,'city'), focus, metricLabel);
        renderRanks('#sales-item-list', aggregate(data,'item'), focus, metricLabel);
        renderTable(data, days, focus);
    }
    function renderComparison() {
        const city = $('#filter-city').value, item = $('#filter-item').value, category = $('#filter-category').value;
        const base = rows.filter(r => (!city || r.city === city) && (!item || r.item === item) && (!category || r.category === category));
        if (!base.length) { $('#sales-comparison').innerHTML = ''; return; }
        const sortedDays = base.map(r => r.day).sort();
        const start = $('#filter-from').value || sortedDays[0];
        const end = $('#filter-to').value || sortedDays[sortedDays.length - 1];
        if (start > end) { $('#sales-comparison').innerHTML = ''; return; }
        const startDate = new Date(start+'T00:00:00');
        const endDate = new Date(end+'T00:00:00');
        const span = Math.round((endDate - startDate) / 86400000) + 1;
        const priorEnd = new Date(startDate); priorEnd.setDate(priorEnd.getDate() - 1);
        const priorStart = new Date(priorEnd); priorStart.setDate(priorStart.getDate() - span + 1);
        const iso = date => `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;
        const priorFrom = iso(priorStart), priorTo = iso(priorEnd);
        const current = base.filter(r => r.day >= start && r.day <= end);
        const prior = base.filter(r => r.day >= priorFrom && r.day <= priorTo);
        const sum = (list, key) => list.reduce((n,r) => n + r[key], 0);
        const amount = list => metric === 'value' ? sum(list,'value') : sum(list,'qty');
        const currentMetric = amount(current), priorMetric = amount(prior);
        const delta = priorMetric > 0 ? ((currentMetric-priorMetric)/priorMetric)*100 : null;
        const trend = delta === null ? (currentMetric > 0 ? 'new' : 'flat') : (delta > 0.05 ? 'up' : (delta < -0.05 ? 'down' : 'flat'));
        const change = delta === null ? (currentMetric > 0 ? 'New activity' : 'No change') : `${delta > 0 ? '+' : ''}${fmt(delta,1)}%`;
        const priorLabel = `${new Date(priorFrom+'T00:00:00').toLocaleDateString('en-IN',{day:'numeric',month:'short'})} – ${new Date(priorTo+'T00:00:00').toLocaleDateString('en-IN',{day:'numeric',month:'short'})}`;
        $('#sales-comparison').innerHTML = `<div class="sales-comparison-copy"><strong>Period comparison</strong><span>${new Date(start+'T00:00:00').toLocaleDateString('en-IN',{day:'numeric',month:'short'})} – ${new Date(end+'T00:00:00').toLocaleDateString('en-IN',{day:'numeric',month:'short'})} compared with ${priorLabel}</span></div><div class="sales-comparison-values"><span>Current <strong>${metric==='value'?money(currentMetric):fmt(currentMetric,1)}</strong></span><span>Previous <strong>${metric==='value'?money(priorMetric):fmt(priorMetric,1)}</strong></span><b class="sales-change ${trend}">${change}</b></div>`;
    }
    function renderRanks(selector, values, total, label) {
        const top = values.sort((a,b)=>b[metric]-a[metric]).slice(0,7);
        $(selector).innerHTML = top.length ? top.map((entry,index)=>{
            const amount = entry[metric], width = total ? Math.max(2, amount/total*100) : 0;
            return `<div class="sales-rank-row"><div class="sales-rank-meta"><span><i>${String(index+1).padStart(2,'0')}</i>${esc(entry.key)}</span><strong>${metric==='value'?money(amount):fmt(amount,1)}</strong></div><div class="sales-rank-track"><span style="width:${width}%"></span></div></div>`;
        }).join('') : '<div class="sales-no-data">No results for these filters.</div>';
    }
    function renderTrend(data, kind, total) {
        const values = aggregate(data,'day');
        const ordered = values.sort((a,b)=>a.key.localeCompare(b.key));
        if (!ordered.length) { $('#sales-trend').innerHTML='<div class="sales-no-data">No sales in this date range.</div>'; return; }
        const max = Math.max(1,...ordered.map(v=>v[kind]));
        const width = 760, height = 220, left = 38, bottom = 28, top = 16;
        const plotW = width-left-12, plotH=height-top-bottom;
        const x = i => left+(ordered.length===1?plotW/2:i*plotW/(ordered.length-1));
        const y = val => top+plotH-(val/max)*plotH;
        const points = ordered.map((v,i)=>`${x(i)},${y(v[kind])}`).join(' ');
        const bars = ordered.length <= 45 ? ordered.map((v,i)=>{
            const bw=Math.max(2,Math.min(18,plotW/ordered.length*.55));
            return `<rect x="${x(i)-bw/2}" y="${y(v[kind])}" width="${bw}" height="${top+plotH-y(v[kind])}" rx="3" class="sales-chart-bar"><title>${esc(v.key)} · ${kind==='value'?money(v[kind]):fmt(v[kind],1)}</title></rect>`;
        }).join('') : '';
        const labels = [ordered[0],ordered[Math.floor((ordered.length-1)/2)],ordered[ordered.length-1]].filter((v,i,a)=>a.findIndex(x=>x.key===v.key)===i).map((v,i)=>`<text x="${x(ordered.findIndex(o=>o.key===v.key))}" y="${height-5}" text-anchor="middle">${esc(new Date(v.key+'T00:00:00').toLocaleDateString('en-IN',{day:'numeric',month:'short'}))}</text>`).join('');
        $('#sales-trend').innerHTML = `<svg viewBox="0 0 ${width} ${height}" role="img" aria-label="Daily ${esc(kind==='value'?'sales value':'units sold')} trend"><line x1="${left}" y1="${top+plotH}" x2="${width-12}" y2="${top+plotH}" class="sales-chart-axis"/><line x1="${left}" y1="${top}" x2="${left}" y2="${top+plotH}" class="sales-chart-axis"/><text x="3" y="${top+4}" class="sales-chart-y">${kind==='value'?'₹'+fmt(max):fmt(max,0)}</text>${bars}<polyline points="${points}" class="sales-chart-line"/>${ordered.map((v,i)=>`<circle cx="${x(i)}" cy="${y(v[kind])}" r="3" class="sales-chart-dot"><title>${esc(v.key)} · ${kind==='value'?money(v[kind]):fmt(v[kind],1)}</title></circle>`).join('')}${labels}</svg>`;
    }
    function renderTable(data, days, total) {
        const group = $('#sales-group').value, search = $('#sales-search').value.trim().toLowerCase();
        const by = group === 'item' ? 'item' : group === 'city' ? 'city' : group === 'category' ? 'category' : group === 'date' ? 'day' : 'month';
        const list = aggregate(data,by).filter(x=>String(x.key).toLowerCase().includes(search)).sort((a,b)=>b[metric]-a[metric]);
        const body = $('#sales-table tbody');
        exportRows = list.map(x=>({[group==='item'?'Product':group==='city'?'City':group==='category'?'Category':group==='date'?'Date':'Month']:x.key,'Units sold':x.qty,'Sales value':x.value,'Daily average':x.value/Math.max(1,x.days.size),'Average value per unit':x.qty?x.value/x.qty:0,'Share (%)':total?x[metric]/total*100:0}));
        body.innerHTML = list.length ? list.map(x=>`<tr><td class="strong">${esc(group==='month'?new Date(x.key+'-01T00:00:00').toLocaleDateString('en-IN',{month:'short',year:'numeric'}):x.key)}</td><td class="num">${fmt(x.qty,1)}</td><td class="num">${money(x.value)}</td><td class="num">${money(x.value/Math.max(1,x.days.size))}</td><td class="num">${money(x.qty?x.value/x.qty:0)}</td><td class="num">${total?fmt(x[metric]/total*100,1):'0.0'}%</td></tr>`).join('') : '<tr><td colspan="6" class="empty">No matching results.</td></tr>';
    }
    render();
})();
</script>
@endif
@endsection
