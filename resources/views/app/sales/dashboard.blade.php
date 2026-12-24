@extends('layouts.app')

@section('title', 'Sales overview')
@section('crumb', 'SalesPilot · city, product & DRR analytics')

@section('topbar-actions')
    <a class="btn sm" href="{{ route('app.products.index') }}">▦ Switch product</a>
    <a class="btn sm" href="{{ route('app.sales.inventory') }}">▣ Inventory</a>
    <a class="btn sm" href="{{ route('app.sales.channels') }}">▤ Marketplace reports</a>
    <a class="btn sm" href="{{ route('app.sales.dashboard') }}#report-records">◷ Sales history</a>
    <a class="btn sm" href="{{ route('app.sales.whatsapp-automation') }}">☏ WhatsApp flows</a>
    <a class="btn sm" href="{{ route('app.sales.template') }}">⬇ Get template</a>
@endsection

@section('content')
<style>
#sales-dashboard-root{--bg:#f5f6f8;--card:#fff;--tx:#1d2330;--mu:#6b7385;--bd:#e2e5ec;--ac:#2f6fed;--ac2:#f59e0b;--ok:#16a34a;--bad:#dc2626;--fe:#be185d}
@media(prefers-color-scheme:dark){#sales-dashboard-root{--bg:#12151c;--card:#1b2029;--tx:#e8ebf2;--mu:#98a1b5;--bd:#2c3340;--ac:#5b8cff;--ac2:#fbbf24;--bad:#f87171;--fe:#f472b6}}#sales-dashboard-root *{box-sizing:border-box}#sales-dashboard-root{margin:0;font:14px/1.4 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:var(--bg);color:var(--tx)}#sales-dashboard-root .sales-owner-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:14px 20px;background:var(--card);border-bottom:1px solid var(--bd)}#sales-dashboard-root h1{font-size:18px;margin:0}#sales-dashboard-root .btn,#sales-dashboard-root select,#sales-dashboard-root input[type=date],#sales-dashboard-root input[type=text]{font:inherit;color:var(--tx);background:var(--card);border:1px solid var(--bd);border-radius:8px;padding:7px 10px}#sales-dashboard-root .btn{cursor:pointer}#sales-dashboard-root .btn.pri{background:var(--ac);color:#fff;border-color:var(--ac)}#sales-dashboard-root #drop{margin:40px auto;max-width:560px;border:2px dashed var(--bd);border-radius:14px;padding:50px 20px;text-align:center;color:var(--mu);background:var(--card)}#sales-dashboard-root #drop.hover{border-color:var(--ac);color:var(--ac)}#sales-dashboard-root #app{display:block;padding:16px 20px;max-width:1500px;margin:auto}#sales-dashboard-root .filters{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;background:var(--card);border:1px solid var(--bd);border-radius:12px;padding:12px;margin-bottom:14px}#sales-dashboard-root .f{display:flex;flex-direction:column;gap:4px;position:relative}#sales-dashboard-root .f label{font-size:11px;color:var(--mu);text-transform:uppercase;letter-spacing:.04em}#sales-dashboard-root .ms-panel{display:none;position:absolute;top:100%;left:0;z-index:20;width:260px;max-height:320px;overflow:auto;background:var(--card);border:1px solid var(--bd);border-radius:10px;padding:8px;box-shadow:0 8px 24px rgba(0,0,0,.18)}#sales-dashboard-root .ms-panel.open{display:block}#sales-dashboard-root .ms-panel label.o{display:flex;gap:8px;align-items:center;font-size:13px;text-transform:none;letter-spacing:0;color:var(--tx);padding:3px 2px}#sales-dashboard-root .ms-top{display:flex;gap:6px;margin-bottom:6px}#sales-dashboard-root .ms-top input{flex:1;min-width:0}#sales-dashboard-root .seg{display:inline-flex;border:1px solid var(--bd);border-radius:8px;overflow:hidden}#sales-dashboard-root .seg button{border:0;background:var(--card);color:var(--tx);padding:7px 14px;cursor:pointer;font:inherit}#sales-dashboard-root .seg button.on{background:var(--ac);color:#fff}#sales-dashboard-root .kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px;margin-bottom:14px}#sales-dashboard-root .kpi{background:var(--card);border:1px solid var(--bd);border-radius:12px;padding:12px 14px}#sales-dashboard-root .kpi .l{font-size:12px;color:var(--mu)}#sales-dashboard-root .kpi .v{font-size:22px;font-weight:650;margin-top:2px}#sales-dashboard-root .kpi .s{font-size:11px;color:var(--mu)}#sales-dashboard-root .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(420px,1fr));gap:14px;margin-bottom:14px}#sales-dashboard-root .card{background:var(--card);border:1px solid var(--bd);border-radius:12px;padding:14px;min-width:0}#sales-dashboard-root .report-nav{position:sticky;top:0;z-index:18;display:flex;gap:6px;overflow:auto;background:var(--card);border:1px solid var(--bd);border-radius:12px;padding:7px;margin:0 0 14px;box-shadow:0 4px 14px rgba(0,0,0,.06)}#sales-dashboard-root .report-nav a{flex:0 0 auto;text-decoration:none;color:var(--mu);border-radius:8px;padding:7px 12px;font-size:12px;font-weight:650}#sales-dashboard-root .report-nav a:hover,#sales-dashboard-root .report-nav a.active{background:rgba(47,111,237,.12);color:var(--ac)}#sales-dashboard-root .report-split{display:grid;grid-template-columns:minmax(0,3fr) minmax(260px,1fr);gap:14px;align-items:start;margin-bottom:14px}#sales-dashboard-root .report-split>.card{margin-bottom:0}#sales-dashboard-root .report-insight{position:sticky;top:58px}#sales-dashboard-root .report-insight .cv{height:230px;margin:2px 0 12px}#sales-dashboard-root .smart-kpis{display:grid;grid-template-columns:1fr 1fr;gap:8px}#sales-dashboard-root .smart-kpi{border:1px solid var(--bd);border-radius:9px;padding:9px;min-width:0}#sales-dashboard-root .smart-kpi .l{font-size:10px;color:var(--mu);text-transform:uppercase;letter-spacing:.04em}#sales-dashboard-root .smart-kpi .v{font-size:16px;font-weight:700;margin-top:3px;overflow-wrap:anywhere}#sales-dashboard-root .smart-kpi .s{font-size:10px;color:var(--mu);margin-top:2px}#sales-dashboard-root .smart-takeaway{margin-top:10px;border-radius:9px;padding:10px;background:rgba(47,111,237,.08);font-size:12px;line-height:1.5}#sales-dashboard-root .report-anchor{scroll-margin-top:68px}#sales-dashboard-root .card h2{font-size:14px;margin:0 0 10px;display:flex;justify-content:space-between;gap:8px;align-items:center;flex-wrap:wrap}#sales-dashboard-root .cv{position:relative;height:300px}#sales-dashboard-root .wide{grid-column:1/-1}#sales-dashboard-root .tw{overflow:auto;max-height:460px}#sales-dashboard-root table{border-collapse:collapse;width:100%;font-size:13px}#sales-dashboard-root th,#sales-dashboard-root td{padding:7px 10px;border-bottom:1px solid var(--bd);text-align:right;white-space:nowrap}#sales-dashboard-root th:first-child,#sales-dashboard-root td:first-child{text-align:left}#sales-dashboard-root th{position:sticky;top:0;background:var(--card);cursor:pointer;user-select:none;color:var(--mu);font-weight:600}#sales-dashboard-root tr:hover td{background:rgba(120,140,200,.08)}#sales-dashboard-root .bar{display:inline-block;height:6px;background:var(--ac);border-radius:3px;vertical-align:middle;margin-left:6px;opacity:.7}#sales-dashboard-root .note{font-size:12px;color:var(--mu)}#sales-dashboard-root .chip{display:inline-flex;gap:6px;align-items:center;border:1px solid var(--bd);border-radius:999px;padding:3px 10px;cursor:pointer;font-size:12px;font-weight:400}#sales-dashboard-root #cmpTbl th,#sales-dashboard-root #wkTbl th{cursor:default}#sales-dashboard-root .skuGrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(390px,1fr));gap:6px 10px;max-height:300px;overflow:auto;padding-right:2px}#sales-dashboard-root .sku{display:flex;align-items:center;gap:8px;border:1px solid var(--bd);border-radius:8px;padding:5px 8px;font-size:12.5px;background:linear-gradient(90deg,rgba(47,111,237,.20) var(--w),transparent var(--w))}#sales-dashboard-root .sku .n{flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}#sales-dashboard-root .sku .p{font-variant-numeric:tabular-nums;color:var(--mu);white-space:nowrap}#sales-dashboard-root .sku .x{border:0;background:transparent;color:var(--mu);cursor:pointer;font-size:15px;line-height:1;padding:0 2px}#sales-dashboard-root .sku .x:hover{color:var(--bad)}#sales-dashboard-root .sku .st{color:var(--mu);font-size:11px;margin-left:5px}#sales-dashboard-root .gr{font-size:11.5px;font-weight:600;padding:1px 7px;border-radius:999px;white-space:nowrap;font-variant-numeric:tabular-nums}#sales-dashboard-root .gr.g{color:var(--ok);background:rgba(22,163,74,.14)}#sales-dashboard-root .gr.r{color:var(--bad);background:rgba(220,38,38,.14)}#sales-dashboard-root .gr.n{color:var(--mu);background:rgba(120,130,150,.15)}#sales-dashboard-root .gr.s{outline:1px solid currentColor}#sales-dashboard-root .sgbar{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:6px;font-size:12.5px}#sales-dashboard-root .sgbar input{width:92px;font:inherit;color:var(--tx);background:var(--card);border:1px solid var(--bd);border-radius:8px;padding:5px 8px}#sales-dashboard-root .up{color:var(--ok);font-weight:600}#sales-dashboard-root .dn{color:var(--bad);font-weight:600}#sales-dashboard-root .sku.off{opacity:.55;background:none}#sales-dashboard-root .sku.off .n{text-decoration:line-through}#sales-dashboard-root .sku.off .x:hover{color:var(--ok)}#sales-dashboard-root .lk{color:var(--ac);cursor:pointer;text-decoration:underline dotted;text-underline-offset:3px}#sales-dashboard-root .lk:hover{text-decoration:underline}#sales-dashboard-root .stgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(270px,1fr));gap:6px 18px}#sales-dashboard-root .stgrid label{display:flex;justify-content:space-between;gap:8px;align-items:center;font-size:13px}#sales-dashboard-root .stgrid input{width:140px;font:inherit;color:var(--tx);background:var(--card);border:1px solid var(--bd);border-radius:8px;padding:4px 8px}#sales-dashboard-root tr.tot td{font-weight:650;background:rgba(120,140,200,.07)}#sales-dashboard-root #cmpTbl td.up,#sales-dashboard-root #wkTbl td.up{color:var(--ok)}#sales-dashboard-root #cmpTbl td.dn,#sales-dashboard-root #wkTbl td.dn{color:var(--bad)}#sales-dashboard-root #cmpTbl tr.sum td{font-weight:650;background:rgba(120,140,200,.07)}#sales-dashboard-root #cmpTbl td.d{color:var(--mu);font-size:12px}#sales-dashboard-root .mini{width:100%;font-size:12.5px}#sales-dashboard-root .mini td{padding:4px 8px}#sales-dashboard-root .mini .st{color:var(--mu);font-size:11px;margin-left:5px}#sales-dashboard-root #whyTbl tr.sub>td{text-align:left;white-space:normal;background:rgba(120,140,200,.06);padding:10px 12px}#sales-dashboard-root #whyTbl tr.sub:hover>td{background:rgba(120,140,200,.06)}#sales-dashboard-root .subgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(360px,1fr));gap:16px}#sales-dashboard-root .subscroll{max-height:250px;overflow:auto}#sales-dashboard-root .subh{margin-bottom:4px;font-size:12.5px}#sales-dashboard-root .wy-up{color:var(--ok);font-weight:600}#sales-dashboard-root .wy-dn{color:var(--bad);font-weight:600}#sales-dashboard-root #whyTbl td.up{color:var(--ok);font-weight:600}#sales-dashboard-root #whyTbl td.dn{color:var(--bad);font-weight:600}#sales-dashboard-root .wd{font-size:10.5px;color:var(--mu);margin-right:4px;text-transform:uppercase;letter-spacing:.03em}#sales-dashboard-root #cmpTbl td.we,#sales-dashboard-root #wkTbl td.we{background:rgba(245,158,11,.11)}#sales-dashboard-root #cmpTbl td.fx{background:rgba(236,72,153,.13)}#sales-dashboard-root #cmpTbl .fe{font-size:10.5px;color:var(--fe);white-space:normal;max-width:170px;margin-left:auto;text-align:right;line-height:1.25;font-weight:500}

@media(max-width:760px){
  #sales-dashboard-root #app{padding:10px}
  #sales-dashboard-root .grid{grid-template-columns:minmax(0,1fr)}
  #sales-dashboard-root .report-split{grid-template-columns:minmax(0,1fr)}
  #sales-dashboard-root .report-insight{position:static}
  #sales-dashboard-root .skuGrid{grid-template-columns:minmax(0,1fr)}
  #sales-dashboard-root .filters{padding:10px}
  #sales-dashboard-root .databar{align-items:stretch}
  #sales-dashboard-root input[type=file]{max-width:100%}
}
</style>
<div id="sales-dashboard-root">

<div id="app">
  <section class="filters databar" id="sales-import" data-tour="sales-import">
    <div class="f" style="flex:1;min-width:220px"><label>Saved workspace data</label><div style="font-weight:650">{{ number_format($recordCount) }} sales rows · {{ app('currentOrganization')->name }}</div><div class="note">Uploaded reports are saved to this workspace and shared with its authorized team.</div></div>
    <form method="POST" action="{{ route('app.sales.import') }}" enctype="multipart/form-data" onsubmit="return this.querySelector('[name=mode]').value !== 'replace' || confirm('This will permanently replace all saved sales rows for this organization. Continue only if you have a backup.');" style="display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap">
      @csrf
      <div class="f"><label for="sales-file">Sales CSV</label><input id="sales-file" type="file" name="file" accept=".csv,.txt,text/csv" required></div>
      <div class="f"><label for="mode">Upload mode</label><select id="mode" name="mode" required><option value="dates">Refresh dates in file</option><option value="append">Append rows</option>@can('manage-tenant')<option value="replace">Replace all saved data</option>@endcan</select></div>
      <button class="btn pri" type="submit">Upload report</button>
    </form>
    <a class="btn" href="{{ route('app.sales.backup') }}">⬇ Download saved records</a>
    <a class="btn" href="{{ route('app.sales.template') }}">Download template</a>
  </section>
  @if($recordCount > 0)
  <nav class="report-nav" aria-label="Sales report sections">
    <a href="#report-overview" class="active">Overview</a>
    <a href="#report-trends">Trends</a>
    <a href="#report-performance">Performance</a>
    <a href="#report-compare">Month compare</a>
    <a href="#report-records">History</a>
  </nav>
  <div class="filters">
    <div class="f"><label>City</label><div id="msCity"></div></div>
    <div class="f"><label>Product</label><div id="msItem"></div></div>
    <div class="f"><label>Category</label><div id="msCat"></div></div>
    <div class="f"><label>Month</label><select id="month"></select></div>
    <div class="f"><label>From</label><input type="date" id="from"></div>
    <div class="f"><label>To</label><input type="date" id="to"></div>
    <div class="f"><label>Metric</label><div class="seg" id="metric"><button data-m="qty" class="on">Qty</button><button data-m="val">Value</button></div></div>
    <button class="btn" id="reset">Reset</button>
  </div>

  <div id="report-overview" class="report-anchor"><div class="kpis" id="kpis"></div></div>

  <div class="card" style="margin-bottom:14px">
    <h2><span>SKU contribution <span class="note">(top → low · ✕ se SKU hatao, har view bina us SKU ke dikhega · ↺ se wapas)</span></span>
      <span style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><span class="note" id="skuSum"></span><button class="btn" id="skuRestore">↺ Restore all</button></span>
    </h2>
    <div class="sgbar">
      <b>📈 Growth compare:</b>
      <select id="sgCur"></select> vs <select id="sgPrev"></select>
      <span>· Day 1 to <input type="number" id="sgN" min="1" max="31"></span>
      <span>· Sort:
        <select id="skuSort"><option value="contrib">Contribution (top → low)</option><option value="growth">Growth (high → low)</option><option value="decline">Decline pehle (low → high)</option></select></span>
    </div>
    <div class="note" id="sgInfo" style="margin-bottom:10px"></div>
    <div class="skuGrid" id="skuList"></div>
    <div class="note" style="margin-top:8px">Contribution % selected date range + City + Category filter ke hisaab se, saare SKUs me se (Qty/Value toggle follow karta hai). Hidden SKU upar ki trend me grey dotted line me "All SKUs" ke roop me dikhta rehta hai taaki farak dikhe. Growth badge hover karne par Qty aur Value dono ka compare dikhta hai.</div>
  </div>

  <div class="card" style="margin-bottom:14px">
    <h2><span>City contribution & growth <span class="note">(top → low · city naam par click → product-wise · ✕ se city hatao, ↺ se wapas)</span></span>
      <span style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><span class="note" id="citySum"></span><button class="btn" id="cityRestore">↺ Restore all</button></span>
    </h2>
    <div class="sgbar">
      <b>📈 Growth compare:</b>
      <select id="cgCur"></select> vs <select id="cgPrev"></select>
      <span>· Day 1 to <input type="number" id="cgN" min="1" max="31"></span>
      <span>· Sort:
        <select id="citySort"><option value="contrib">Contribution (top → low)</option><option value="growth">Growth (high → low)</option><option value="decline">Decline pehle (low → high)</option></select></span>
    </div>
    <div class="note" id="cgInfo" style="margin-bottom:10px"></div>
    <div class="skuGrid" id="cityList" style="max-height:340px"></div>
    <div class="note" style="margin-top:8px">Contribution % selected date range + Product + Category filter + hidden SKU ke hisaab se, saari cities me se (City filter yaha nahi lagta, taaki poori list dikhe). Compare months / day SKU panel ke saath synced hain. Hidden city har view se bahar ho jati hai, aur trend me grey dotted "All" line me dikhti rehti hai.</div>
  </div>

  <div class="grid report-anchor" id="report-trends">
    <div class="card wide"><h2><span>Date-wise trend & DRR <span class="note">(bars = daily, line = 7-day avg, dashed = running DRR)</span> <span class="note" id="trendEx" style="color:var(--bad)"></span></span></h2><div class="cv"><canvas id="cTrend"></canvas></div></div>
    <div class="card"><h2><span>Top cities <span class="note">(bar par click → product-wise)</span></span></h2><div class="cv"><canvas id="cCity"></canvas></div></div>
    <div class="card"><h2><span>Top products</span></h2><div class="cv"><canvas id="cItem"></canvas></div></div>
  </div>

  <div class="card" style="margin-bottom:14px">
    <h2><span>State-wise sales <span class="note">(state par click → city-wise · city par click → product-wise)</span></span>
      <span style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn" id="stEditBtn">✏️ City → State mapping</button><button class="btn" id="stExp">Export CSV</button></span>
    </h2>
    <div class="tw" style="max-height:none"><table id="stTbl"></table></div>
    <div class="note" id="stNote" style="margin-top:8px"></div>
    <div id="stEdit" style="display:none;margin-top:12px"></div>
  </div>

  <div class="card" id="drill" style="margin-bottom:14px;display:none">
    <h2><span id="drillTitle"></span>
      <span style="display:flex;gap:8px"><button class="btn" id="drillExp">Export CSV</button><button class="btn" id="drillClose">✕ Close</button></span>
    </h2>
    <div class="kpis" id="drillK"></div>
    <div class="tw"><table id="drillTbl"></table></div>
    <div class="note" id="drillNote" style="margin-top:8px"></div>
  </div>

  <div class="card report-anchor" id="report-compare" style="margin-bottom:14px">
    <h2><span>Day-by-day month comparison <span class="note">(same day-of-month · City / Product / Category filters + Qty/Value toggle apply · date range & month filter apply nahi hota)</span></span>
      <span style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        <span id="cmpMonths" style="display:flex;gap:6px;flex-wrap:wrap"></span>
        <span class="note">Day 1 to <input type="number" id="cmpN" min="1" max="31" style="width:84px;font:inherit;color:var(--tx);background:var(--card);border:1px solid var(--bd);border-radius:8px;padding:5px 8px"></span>
        <label class="chip"><input type="checkbox" id="festOn" checked> 🎉 Festivals</label>
        <button class="btn pri" id="whyBtn">🔍 Kaun sa SKU growth / downfall laya</button>
        <button class="btn" id="festBtn">Edit festival list</button>
        <button class="btn" id="cmpExp">Export CSV</button>
      </span>
    </h2>
    <div class="tw"><table id="cmpTbl"></table></div>
    <div class="note" id="cmpNote" style="margin-top:8px"></div>
    <div class="note" style="margin-top:4px">Har cell me din ka naam hai. <span style="background:rgba(245,158,11,.25);padding:0 5px;border-radius:4px">Sat/Sun</span> shaded hai, <span style="background:rgba(236,72,153,.22);padding:0 5px;border-radius:4px">🎉 festival</span> wale din gulabi. Same day-of-month alag-alag weekday par padta hai, isliye Δ% me weekday effect bhi hota hai — neeche weekday-wise average se saaf dikhta hai.</div>

    <div id="whyBox" style="display:none;margin-top:16px;padding-top:14px;border-top:1px solid var(--bd)">
      <h3 style="font-size:14px;margin:0 0 8px">🔍 SKU-wise growth / downfall driver <span class="note">(selected months ke beech kis SKU ne value add ki ya girayi)</span></h3>
      <div class="sgbar">
        <select id="whyPrev"></select> → <select id="whyCur"></select>
        <button class="btn" id="whyOpenAll" title="Har SKU ki growing / falling cities kholo ya band karo">⇕ Cities expand / collapse all</button>
        <button class="btn" id="whyAuto" title="Table ke selected months follow karo">↺ Table ke months</button>
        <button class="btn" id="whyExp">Export CSV</button>
      </div>
      <div class="note" id="whyInfo" style="margin-bottom:10px"></div>
      <div class="kpis" id="whyK"></div>
      <div class="cv" id="whyCv"><canvas id="cWhy"></canvas></div>
      <div class="tw" style="margin-top:12px"><table id="whyTbl"></table></div>
      <div class="note" id="whyNote" style="margin-top:8px"></div>
    </div>

    <h3 style="font-size:13px;margin:18px 0 8px">Weekday-wise average <span class="note">(Day 1–N, sirf data wale din · "1.12×" = us weekday ka average ÷ month ka DRR · "3d" = kitne din ka average)</span></h3>
    <div class="tw" style="max-height:none"><table id="wkTbl"></table></div>

    <div id="festEd" style="display:none;margin-top:14px">
      <div class="note" style="margin-bottom:6px">Har line: <code>YYYY-MM-DD | Festival naam</code>. Dates published calendars se li hain; chaand wale festivals me region ke hisaab se ±1 din ka farak ho sakta hai (jaise Durga Ashtami, Holi) — apne hisaab se edit karo. Browser me save hota hai.</div>
      <textarea id="festTa" rows="12" style="width:100%;font:12px/1.5 ui-monospace,Menlo,Consolas,monospace;color:var(--tx);background:var(--card);border:1px solid var(--bd);border-radius:8px;padding:8px"></textarea>
      <div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap;align-items:center"><button class="btn pri" id="festSave">Save</button><button class="btn" id="festReset">Reset to default</button><span class="note" id="festMsg"></span></div>
    </div>
  </div>

  <div class="report-split report-anchor" id="report-performance">
    <section class="card">
      <h2><span>Dynamic performance table</span>
        <span style="display:flex;gap:8px;flex-wrap:wrap">
          <select id="grp" aria-label="Group sales report by">
            <option value="city">By City</option>
            <option value="item">By Product</option>
            <option value="cityitem">By City × Product</option>
            <option value="cat">By Category</option>
            <option value="month">By Month</option>
            <option value="date">By Date</option>
          </select>
          <input type="text" id="q" placeholder="Search…" aria-label="Search performance table">
          <button class="btn" id="exp">Export CSV</button>
        </span>
      </h2>
      <div class="tw"><table id="tbl"></table></div>
      <div class="note" style="margin-top:8px">DRR = total ÷ days with uploaded data in the selected range. By Month uses each month’s own data days. Value is the sum of uploaded sales value (the template’s <code>mrp</code> column).</div>
    </section>
    <aside class="card report-insight" aria-label="Dynamic sales insights">
      <h2><span>Quick intelligence</span><span class="note" id="smartGroupLabel">Current selection</span></h2>
      <div class="note" id="smartPeriod">Updates with report filters, grouping and metric.</div>
      <div class="cv"><canvas id="cTableMix" aria-label="Top groups in the selected report"></canvas></div>
      <div class="smart-kpis" id="smartKpis"></div>
      <div class="smart-takeaway" id="smartTakeaway" role="status"></div>
    </aside>
  </div>

  <section class="card report-anchor" id="report-records" style="margin-bottom:14px">
    <h2>
      <span>Historical sales records <span class="note" id="rawRecordCount"></span></span>
      <span style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <select id="historyOrder" aria-label="Sort historical sales records"><option value="newest">Newest first</option><option value="oldest">Oldest first</option></select>
        <input type="search" id="rawSearch" placeholder="Search product, city, category…" aria-label="Search historical sales records">
        <button class="btn" type="button" id="rawExport">Export filtered history</button>
      </span>
    </h2>
    <div class="tw" style="max-height:520px"><table id="rawRecordsTable"></table></div>
    <div style="display:flex;justify-content:space-between;gap:10px;align-items:center;flex-wrap:wrap;margin-top:10px">
      <span class="note" id="rawPageInfo"></span>
      <span style="display:flex;gap:8px"><button class="btn" type="button" id="rawPrev">← Previous</button><button class="btn" type="button" id="rawNext">Next →</button></span>
    </div>
    <p class="note" style="margin:8px 0 0">Browse all saved sales history, search records, choose oldest-first or newest-first, and use the report filters above. Use the saved-records backup button for a complete organization-level export.</p>
  </section>
  @else
    <section class="card" style="text-align:center;padding:42px 20px;margin-top:14px">
      <h2 style="margin:0 0 8px">Your workspace sales overview is ready</h2>
      <p class="note" style="margin:0 0 16px">Upload a report above to view city, product, category, state, daily run-rate and month-by-month analysis here.</p>
      <a class="btn" href="{{ route('app.sales.template') }}">Download sales template</a>
    </section>
  @endif
</div>


</div>
@if($recordCount > 0)
<script src="https://cdnjs.cloudflare.com/ajax/libs/PapaParse/5.4.1/papaparse.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
const $=id=>document.getElementById(id);
const fmt=n=>Math.round(n).toLocaleString('en-IN');
const fmt1=n=>Number(n||0).toLocaleString('en-IN',{maximumFractionDigits:1,minimumFractionDigits:1});
const inr=n=>'₹'+fmt(n);
const SALES_DATA = {{ \Illuminate\Support\Js::from($records) }};
let rows=[],S={exclC:new Set(),excl:new Set(),city:new Set(),item:new Set(),cat:new Set(),from:null,to:null,metric:'qty',sort:{k:'m',d:-1}};
let charts={},ms={},minD,maxD,lastTable=[],rawPage=0,historyOrder='newest';
const rawPageSize=100;
function ymd(y,m,d){const t=Date.UTC(y,m-1,d),x=new Date(t);return x.getUTCFullYear()===y&&x.getUTCMonth()===m-1&&x.getUTCDate()===d?t:null}
function parseDate(s){s=String(s||'').trim();let m=s.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})/);if(m)return ymd(+m[3],+m[1],+m[2]);m=s.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);if(m)return ymd(+m[1],+m[2],+m[3]);return null}
rows=SALES_DATA.map(r=>({id:Number(r.id)||0,item:String(r.item||''),city:String(r.city||''),cat:String(r.category||'Uncategorised'),t:parseDate(r.date),qty:Number(r.qty)||0,val:Number(r.value)||0})).filter(r=>r.t!==null);
const STATES={
 'Bihar':['Arrah','Aurangabad (Bihar)','Begusarai','Bettiah','Bhagalpur','Bihar Sharif','Buxar','Chapra','Darbhanga','Gaya','Gopalganj','Jehanabad','Madhubani','Motihari','Munger','Muzaffarpur','Nawada','Patna','Samastipur','Sitamarhi','Siwan (Bihar)'],
 'Jharkhand':['Bokaro','Deoghar','Dhanbad','Dumka','Giridih','Hazaribagh','Jamshedpur','Jhumri Telaiya','Lohardaga','Ramgarh (Jharkhand)','Ranchi'],
 'West Bengal':['Asansol','Bardhaman','Bolpur','Chakdaha','Durgapur','Kharagpur (West Bengal)','Kolkata','Krishnanagar','Malda','Purulia','Ranaghat','Siliguri'],
 'Odisha':['Berhampur','Bhubaneswar','Cuttack','Puri','Rourkela'],
 'Uttar Pradesh':['Ballia']};
const DEFMAP={};Object.entries(STATES).forEach(([st,cs])=>cs.forEach(c=>DEFMAP[c]=st));
let stateMap={};try{stateMap=JSON.parse(localStorage.getItem('qcomos-sales-state-map')||'{}')||{}}catch(e){}
const stateOf=c=>stateMap[c]||DEFMAP[c]||'Unmapped';
const escA=s=>String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
const monthLabel=k=>['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'][+k.slice(5,7)-1]+' '+k.slice(0,4);
const iso=t=>new Date(t).toISOString().slice(0,10);
let loadedDays=[];
// ---------- multiselect ----------
function makeMS(host,key,label,values){
  host.innerHTML='';
  const btn=document.createElement('button');btn.className='btn';btn.style.minWidth='150px';btn.style.textAlign='left';
  const panel=document.createElement('div');panel.className='ms-panel';
  panel.innerHTML='<div class="ms-top"><input type="text" placeholder="Search"><button class="btn">All</button></div><div class="list"></div>';
  host.append(btn,panel);
  const list=panel.querySelector('.list'),search=panel.querySelector('input');
  values.forEach(v=>{
    const l=document.createElement('label');l.className='o';l.dataset.v=v.toLowerCase();
    l.innerHTML='<input type="checkbox"> <span></span>';l.querySelector('span').textContent=v;
    l.firstElementChild.checked=S[key].has(v);
    l.firstElementChild.onchange=e=>{e.target.checked?S[key].add(v):S[key].delete(v);upd();render()};
    list.append(l);
  });
  search.oninput=()=>list.querySelectorAll('.o').forEach(l=>l.style.display=l.dataset.v.includes(search.value.toLowerCase())?'':'none');
  panel.querySelector('.ms-top .btn').onclick=()=>{S[key].clear();list.querySelectorAll('input').forEach(c=>c.checked=false);upd();render()};
  btn.onclick=e=>{e.stopPropagation();document.querySelectorAll('.ms-panel.open').forEach(p=>p!==panel&&p.classList.remove('open'));panel.classList.toggle('open')};
  panel.onclick=e=>e.stopPropagation();
  function upd(){btn.textContent=label+': '+(S[key].size?S[key].size+' selected':'All')+' ▾'}
  ms[key]={upd,list};upd();
}
document.addEventListener('click',()=>document.querySelectorAll('.ms-panel.open').forEach(p=>p.classList.remove('open')));

// ---------- init ----------
function fillMonths(){
  loadedDays=[...new Set(rows.map(r=>r.t))].sort((a,b)=>a-b);
  const by=new Map();loadedDays.forEach(t=>{const k=iso(t).slice(0,7);by.set(k,(by.get(k)||0)+1)});
  const o=['<option value="all">All data</option>'];
  by.forEach((n,k)=>{const [y,m]=k.split('-').map(Number);const dim=new Date(Date.UTC(y,m,0)).getUTCDate();
    o.push(`<option value="${k}">${monthLabel(k)} · ${n===dim?n+' days':n+'/'+dim+' days'}</option>`)});
  o.push('<option value="custom">Custom range</option>');
  $('month').innerHTML=o.join('');$('month').value='all';
}
function init(keep){
  $('app').style.display='block';
  const u=k=>[...new Set(rows.map(r=>r[k]))].sort((a,b)=>a.localeCompare(b));
  ['city','item','cat'].forEach(k=>{
    if(keep){const ok=new Set(u(k));[...S[k]].forEach(v=>!ok.has(v)&&S[k].delete(v))}else S[k].clear();
  });
  if(keep){const ok=new Set(u('item'));[...S.excl].forEach(v=>!ok.has(v)&&S.excl.delete(v))}else S.excl.clear();
  if(keep){const okc=new Set(u('city'));[...S.exclC].forEach(v=>!okc.has(v)&&S.exclC.delete(v))}else S.exclC.clear();
  fillMonths();setupCmp();if($('stEdit').style.display!=='none')buildStEdit();
  makeMS($('msCity'),'city','City',u('city'));
  makeMS($('msItem'),'item','Product',u('item'));
  makeMS($('msCat'),'cat','Category',u('cat'));
  minD=Math.min(...rows.map(r=>r.t));maxD=Math.max(...rows.map(r=>r.t));
  S.from=minD;S.to=maxD;$('from').value=iso(minD);$('to').value=iso(maxD);
  render();
}
$('from').onchange=e=>{S.from=parseDate(e.target.value)??minD;$('month').value='custom';render()};
$('to').onchange=e=>{S.to=parseDate(e.target.value)??maxD;$('month').value='custom';render()};
$('month').onchange=e=>{const v=e.target.value;if(v==='custom')return;
  const ds=v==='all'?loadedDays:loadedDays.filter(t=>iso(t).startsWith(v));
  S.from=ds[0];S.to=ds[ds.length-1];$('from').value=iso(S.from);$('to').value=iso(S.to);render()};
$('reset').onclick=()=>{S.drill=null;init(false)};
$('metric').onclick=e=>{const m=e.target.dataset.m;if(!m)return;S.metric=m;
  [...$('metric').children].forEach(b=>b.classList.toggle('on',b.dataset.m===m));render()};
$('grp').onchange=()=>{S.sort=$('grp').value==='month'?{k:'k',d:1}:{k:'m',d:-1};render()};
$('q').oninput=render;
$('rawSearch').oninput=()=>{rawPage=0;renderRawRecords(filtered())};
$('historyOrder').onchange=e=>{historyOrder=e.target.value;rawPage=0;renderRawRecords(filtered())};
$('rawPrev').onclick=()=>{rawPage=Math.max(0,rawPage-1);renderRawRecords(filtered())};
$('rawNext').onclick=()=>{rawPage++;renderRawRecords(filtered())};



// ---------- state table + city/state drill-down ----------
S.stSort={k:'m',d:-1};S.drill=null;S.drillSort={k:'m',d:-1};
let stOut=[],drillOut=[];
const cmpv=(sk,sd)=>(x,y)=>(typeof x[sk]==='string'?x[sk].localeCompare(y[sk]):x[sk]-y[sk])*sd;
const csvDown=(rowsArr,name)=>{const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([Papa.unparse(rowsArr)],{type:'text/csv'}));a.download=name;a.click()};
function openDrill(type,key){S.drill={type,key};S.drillSort={k:'m',d:-1};render();$('drill').scrollIntoView({behavior:'smooth',block:'start'})}
document.addEventListener('click',e=>{
  const a=e.target.closest('.lk');if(!a)return;
  if(a.dataset.city!==undefined)openDrill('city',a.dataset.city);
  else if(a.dataset.state!==undefined)openDrill('state',a.dataset.state);
});
$('drillClose').onclick=()=>{S.drill=null;render()};
$('drillExp').onclick=()=>csvDown(drillOut,'drilldown.csv');
$('stExp').onclick=()=>csvDown(stOut,'state_wise_sales.csv');

function renderState(d,days,M,ML){
  const sm=new Map();
  d.forEach(r=>{const k=stateOf(r.city);let o=sm.get(k);if(!o){o={k,qty:0,val:0,cs:new Set()};sm.set(k,o)}o.qty+=r.qty;o.val+=r.val;o.cs.add(r.city)});
  const a=[...sm.values()].map(o=>({k:o.k,nc:o.cs.size,qty:o.qty,val:o.val,m:o[M],dq:o.qty/days,dv:o.val/days,asp:o.qty?o.val/o.qty:0}));
  const {k:sk,d:sd}=S.stSort;a.sort(cmpv(sk,sd));
  const tq=a.reduce((x,o)=>x+o.qty,0),tv=a.reduce((x,o)=>x+o.val,0),tm=a.reduce((x,o)=>x+o.m,0)||1,mx=Math.max(1,...a.map(o=>o.m));
  const ncAll=new Set(d.map(r=>r.city)).size;
  const cols=[['k','State'],['nc','Cities'],['qty','Qty'],['val','Value'],['dq','DRR Qty'],['dv','DRR Value'],['asp','Avg ₹/unit'],['m','Share of '+ML]];
  stOut=a.map(o=>({State:o.k,Cities:o.nc,Qty:o.qty,Value:o.val,'DRR Qty':+o.dq.toFixed(2),'DRR Value':+o.dv.toFixed(2),'Avg Price':+o.asp.toFixed(2),['Share of '+ML+' %']:+(o.m/tm*100).toFixed(2)}));
  $('stTbl').innerHTML='<thead><tr>'+cols.map(([k,l])=>`<th data-k="${k}">${l}${sk===k?(sd<0?' ▼':' ▲'):''}</th>`).join('')+'</tr></thead><tbody>'+
    `<tr class="tot"><td>Total</td><td>${ncAll}</td><td>${fmt(tq)}</td><td>${inr(tv)}</td><td>${fmt1(tq/days)}</td><td>${inr(tv/days)}</td><td>₹${fmt1(tq?tv/tq:0)}</td><td>100%</td></tr>`+
    a.map(o=>`<tr><td><span class="lk" data-state="${escA(o.k)}">${esc(o.k)}</span></td><td>${o.nc}</td><td>${fmt(o.qty)}</td><td>${inr(o.val)}</td><td>${fmt1(o.dq)}</td><td>${inr(o.dv)}</td><td>₹${fmt1(o.asp)}</td><td>${(o.m/tm*100).toFixed(1)}%<span class="bar" style="width:${Math.round(o.m/mx*60)}px"></span></td></tr>`).join('')+'</tbody>';
  $('stTbl').querySelectorAll('th').forEach(th=>th.onclick=()=>{const k=th.dataset.k;S.stSort={k,d:S.stSort.k===k?-S.stSort.d:-1};render()});
  const unm=[...new Set(d.map(r=>r.city))].filter(c=>stateOf(c)==='Unmapped');
  const all=new Set(rows.map(r=>r.city));
  let n='City → state mapping file me nahi hai, isliye built-in list use hui hai.';
  if(all.has('Berhampur')&&stateOf('Berhampur')==='Odisha'&&!stateMap['Berhampur'])n+=' Berhampur ko Odisha maana hai (West Bengal wala bhi ho sakta hai, galat ho to "City → State mapping" se badlo).';
  if(unm.length)n='⚠ '+unm.length+' city ka state nahi mila ("Unmapped"): '+unm.join(', ')+' — "City → State mapping" se set karo. '+n;
  $('stNote').textContent=n;
}

function renderDrill(days,M,ML){
  const dr=S.drill,box=$('drill');
  if(!dr){box.style.display='none';drillOut=[];return}
  const isCity=dr.type==='city';
  const sub=rows.filter(r=>!S.excl.has(r.item)&&!S.exclC.has(r.city)&&r.t>=S.from&&r.t<=S.to&&(!S.item.size||S.item.has(r.item))&&(!S.cat.size||S.cat.has(r.cat))&&(isCity?r.city===dr.key:stateOf(r.city)===dr.key));
  const allM=rows.filter(r=>!S.excl.has(r.item)&&!S.exclC.has(r.city)&&r.t>=S.from&&r.t<=S.to&&(!S.item.size||S.item.has(r.item))&&(!S.cat.size||S.cat.has(r.cat))).reduce((x,r)=>x+r[M==='qty'?'qty':'val'],0)||1;
  box.style.display='';
  const st=isCity?stateOf(dr.key):null;
  $('drillTitle').innerHTML=isCity
    ?`📍 <b>${esc(dr.key)}</b> <span class="note">(<span class="lk" data-state="${escA(st)}">${esc(st)}</span>)</span> — product-wise sales`
    :`🗺 <b>${esc(dr.key)}</b> — city-wise sales`;
  const gk=isCity?(r=>r.item):(r=>r.city);
  const a=agg(sub,gk).map(o=>({...o,m:o[M],dq:o.qty/days,dv:o.val/days,asp:o.qty?o.val/o.qty:0}));
  const {k:sk,d:sd}=S.drillSort;a.sort(cmpv(sk,sd));
  const tq=a.reduce((x,o)=>x+o.qty,0),tv=a.reduce((x,o)=>x+o.val,0),tm=a.reduce((x,o)=>x+o.m,0)||1,mx=Math.max(1,...a.map(o=>o.m));
  $('drillK').innerHTML=[
    ['Total Qty',fmt(tq),''],['Total Value',inr(tv),''],['DRR – Qty',fmt1(tq/days),'units / day'],['DRR – Value',inr(tv/days),'per day'],
    ['Share of total '+ML,(tm/allM*100).toFixed(1)+'%','selected filters me'],[isCity?'Products':'Cities',String(a.length),'']
  ].map(([l,v,x])=>`<div class="kpi"><div class="l">${l}</div><div class="v">${v}</div><div class="s">${x}</div></div>`).join('');
  const nm=isCity?'Product':'City';
  const cols=[['k',nm],['qty','Qty'],['val','Value'],['dq','DRR Qty'],['dv','DRR Value'],['asp','Avg ₹/unit'],['m','Share of '+ML]];
  drillOut=a.map(o=>({[nm]:o.k,Qty:o.qty,Value:o.val,'DRR Qty':+o.dq.toFixed(2),'DRR Value':+o.dv.toFixed(2),'Avg Price':+o.asp.toFixed(2),['Share of '+ML+' %']:+(o.m/tm*100).toFixed(2)}));
  $('drillTbl').innerHTML='<thead><tr>'+cols.map(([k,l])=>`<th data-k="${k}">${l}${sk===k?(sd<0?' ▼':' ▲'):''}</th>`).join('')+'</tr></thead><tbody>'+
    (a.length?a.map(o=>`<tr><td>${isCity?esc(o.k):`<span class="lk" data-city="${escA(o.k)}">${esc(o.k)}</span>`}</td><td>${fmt(o.qty)}</td><td>${inr(o.val)}</td><td>${fmt1(o.dq)}</td><td>${inr(o.dv)}</td><td>₹${fmt1(o.asp)}</td><td>${(o.m/tm*100).toFixed(1)}%<span class="bar" style="width:${Math.round(o.m/mx*60)}px"></span></td></tr>`).join('')
      :'<tr><td colspan="7" style="text-align:left">Selected date range / filters me is '+(isCity?'city':'state')+' ki koi sales nahi.</td></tr>')+'</tbody>';
  $('drillTbl').querySelectorAll('th').forEach(th=>th.onclick=()=>{const k=th.dataset.k;S.drillSort={k,d:S.drillSort.k===k?-S.drillSort.d:-1};render()});
  $('drillNote').textContent='Date range, Product aur Category filters lagte hain. City filter is panel par nahi lagta (clicked '+(isCity?'city':'state')+' hi dikhta hai).';
}

// city -> state mapping editor
function buildStEdit(){
  const cs=[...new Set(rows.map(r=>r.city))].sort((a,b)=>((stateOf(a)==='Unmapped'?0:1)-(stateOf(b)==='Unmapped'?0:1))||a.localeCompare(b));
  const states=[...new Set([...Object.keys(STATES),...Object.values(stateMap)])].sort();
  $('stEdit').innerHTML='<datalist id="stList">'+states.map(x=>`<option value="${escA(x)}">`).join('')+'</datalist>'+
    '<div class="note" style="margin-bottom:8px">City ke saamne state likho ya badlo — browser me save hota hai. Unmapped cities sabse upar.</div><div class="stgrid">'+
    cs.map(c=>`<label><span>${esc(c)}</span><input type="text" list="stList" data-c="${escA(c)}" placeholder="State" value="${escA(stateOf(c)==='Unmapped'?'':stateOf(c))}"></label>`).join('')+'</div>';
  $('stEdit').querySelectorAll('input[data-c]').forEach(i=>i.onchange=async()=>{
    const c=i.dataset.c,v=i.value.trim();
    if(!v||v===DEFMAP[c])delete stateMap[c];else stateMap[c]=v;
    i.value=stateOf(c)==='Unmapped'?'':stateOf(c);
    try{localStorage.setItem('qcomos-sales-state-map',JSON.stringify(stateMap))}catch(e){}
    render();
  });
}
$('stEditBtn').onclick=()=>{const e=$('stEdit');const open=e.style.display==='none';e.style.display=open?'':'none';if(open)buildStEdit()};


// ---------- SKU contribution + exclude ----------
S.sg={cur:null,prev:null,n:null};
const _md=new Map();
function mdOf(t){let v=_md.get(t);if(!v){const x=iso(t);v=[x.slice(0,7),+x.slice(8,10)];_md.set(t,v)}return v}
// latest month ka day 1..N  vs  pichhle month ka day 1..N (sirf wo days jinka data dono me hai)
// dim='item' -> SKU growth (City+Category filter, hidden city nahi)   dim='city' -> city growth (Product+Category filter, hidden SKU nahi)
function growthCalc(dim){
  const av=[];loadedDays.forEach(t=>{const k=mdOf(t)[0];if(av[av.length-1]!==k)av.push(k)});
  const cur=S.sg.cur&&av.includes(S.sg.cur)?S.sg.cur:av[av.length-1];
  const pc=k=>{let [y,m]=k.split('-').map(Number);m--;if(!m){m=12;y--}return y+'-'+String(m).padStart(2,'0')};
  const prev=S.sg.prev&&av.includes(S.sg.prev)?S.sg.prev:(av.includes(pc(cur))?pc(cur):(av[av.indexOf(cur)-1]||''));
  const g={av,cur,prev,ok:false,map:new Map(),D:[],N:0,nAuto:0};
  const lc=new Set(),lp=new Set();
  loadedDays.forEach(t=>{const [k,d]=mdOf(t);if(k===cur)lc.add(d);if(k===prev)lp.add(d)});
  g.nAuto=lc.size?Math.max(...lc):0;g.N=S.sg.n||g.nAuto;
  if(!prev||prev===cur)return g;
  g.D=[...lc].filter(d=>d<=g.N&&lp.has(d)).sort((x,y)=>x-y);
  if(!g.D.length)return g;
  g.ok=true;const Ds=new Set(g.D);
  for(const r of rows){
    if(S.cat.size&&!S.cat.has(r.cat))continue;
    if(dim==='item'){if(S.city.size&&!S.city.has(r.city))continue;if(S.exclC.has(r.city))continue}
    else{if(S.item.size&&!S.item.has(r.item))continue;if(S.excl.has(r.item))continue}
    const [k,d]=mdOf(r.t);if(!Ds.has(d))continue;
    const isC=k===cur;if(!isC&&k!==prev)continue;
    const key=r[dim];let o=g.map.get(key);if(!o){o={cq:0,cv:0,pq:0,pv:0};g.map.set(key,o)}
    if(isC){o.cq+=r.qty;o.cv+=r.val}else{o.pq+=r.qty;o.pv+=r.val}
  }
  return g;
}
function gfmt(c,p){            // -> {t,cls,x,strong}
  if(p===0&&c===0)return{t:'–',cls:'n',x:null};
  if(p===0)return{t:'new',cls:'g',x:1e9};
  const x=(c-p)/p*100;
  if(Math.abs(x)<0.05)return{t:'0.0%',cls:'n',x:0};
  return{t:(x>0?'▲ +':'▼ ')+x.toFixed(1)+'%',cls:x>0?'g':'r',x,strong:Math.abs(x)>=20};
}
const hidTxt=()=>[S.excl.size?S.excl.size+' SKU':'',S.exclC.size?S.exclC.size+' city':''].filter(Boolean).join(' + ');
const CFG={
  item:{list:'skuList',cur:'sgCur',prev:'sgPrev',n:'sgN',sort:'skuSort',info:'sgInfo',sum:'skuSum',rest:'skuRestore',nm:'SKU',sortv:'contrib'},
  city:{list:'cityList',cur:'cgCur',prev:'cgPrev',n:'cgN',sort:'citySort',info:'cgInfo',sum:'citySum',rest:'cityRestore',nm:'city',sortv:'contrib'}};
const exOf=dim=>dim==='item'?S.excl:S.exclC;
function renderContrib(dim,M,ML){
  const c=CFG[dim],ex=exOf(dim),f=M==='qty'?'qty':'val',gc=growthCalc(dim);
  const base=rows.filter(r=>r.t>=S.from&&r.t<=S.to&&(!S.cat.size||S.cat.has(r.cat))&&(dim==='item'
    ?((!S.city.size||S.city.has(r.city))&&!S.exclC.has(r.city))
    :((!S.item.size||S.item.has(r.item))&&!S.excl.has(r.item))));
  const a=agg(base,r=>r[dim]);
  ex.forEach(k=>{if(!a.some(o=>o.k===k))a.push({k,qty:0,val:0})});
  a.sort((x,y)=>y[f]-x[f]||x.k.localeCompare(y.k));
  const tot=a.reduce((x,o)=>x+o[f],0)||1,mx=Math.max(1,...a.map(o=>o[f]));
  const exV=a.filter(o=>ex.has(o.k)).reduce((x,o)=>x+o[f],0);
  // growth controls (dono panels synced)
  const oh=sel=>gc.av.map(k=>`<option value="${k}"${k===sel?' selected':''}>${monthLabel(k)}</option>`).join('');
  $(c.cur).innerHTML=oh(gc.cur);$(c.prev).innerHTML='<option value="">–</option>'+oh(gc.prev);
  const ne=$(c.n);ne.placeholder='auto ('+gc.nAuto+')';if(document.activeElement!==ne)ne.value=S.sg.n||'';
  $(c.sort).value=c.sortv;
  const cf=f==='qty'?'cq':'cv',pf=f==='qty'?'pq':'pv';
  const list=a.map((o,i)=>{const gi=gc.map.get(o.k)||{cq:0,cv:0,pq:0,pv:0};
    return{...o,rank:i+1,gi,gr:gc.ok?gfmt(gi[cf],gi[pf]):{t:'–',cls:'n',x:null}}});
  if(c.sortv==='growth')list.sort((x,y)=>(y.gr.x??-1e12)-(x.gr.x??-1e12));
  else if(c.sortv==='decline')list.sort((x,y)=>(x.gr.x??1e12)-(y.gr.x??1e12));
  $(c.list).innerHTML=list.map(o=>{const off=ex.has(o.k),gi=o.gi;
    const tip=gc.ok?`${ML} growth · ${monthLabel(gc.cur)} vs ${monthLabel(gc.prev)} (day 1–${gc.N})\nQty: ${fmt(gi.cq)} vs ${fmt(gi.pq)}\nValue: ${inr(gi.cv)} vs ${inr(gi.pv)}`:'Compare ke liye 2 month ka data chahiye';
    const nameH=dim==='city'?`<span class="lk" data-city="${escA(o.k)}">${esc(o.k)}</span><span class="st">${esc(stateOf(o.k))}</span>`:esc(o.k);
    return `<div class="sku${off?' off':''}" style="--w:${(o[f]/mx*100).toFixed(1)}%" title="${escA(o.k)} · ${ML}: ${M==='val'?inr(o[f]):fmt(o[f])}"><span class="p">#${o.rank}</span><span class="n">${nameH}</span><span class="p">${(o[f]/tot*100).toFixed(1)}%</span><span class="gr ${o.gr.cls}${o.gr.strong?' s':''}" title="${escA(tip)}">${o.gr.t}</span><button class="x" data-k="${escA(o.k)}" title="${off?'Wapas add karo':'Ise hatao'}">${off?'↺':'✕'}</button></div>`}).join('');
  let info;
  if(!gc.ok)info='Growth ke liye 2 alag months ka data (aur dono me common days) chahiye — upar se months chuno.';
  else{
    let ic=0,ip=0,ac=0,ap=0;gc.map.forEach((v,k)=>{ac+=v[cf];ap+=v[pf];if(!ex.has(k)){ic+=v[cf];ip+=v[pf]}});
    const fo=(x,y)=>{const r=gfmt(x,y);return`<span class="${r.cls==='g'?'up':r.cls==='r'?'dn':''}">${r.t}</span>`};
    const flt=dim==='item'?'City + Category':'Product + Category + hidden SKU';
    info=`Day 1–${gc.N} ${monthLabel(gc.cur)} vs Day 1–${gc.N} ${monthLabel(gc.prev)} · ${gc.D.length} din (sirf wo days jinka data dono months me hai) · ${ML} · ${flt} filter lagta hai, date range nahi · Overall: ${fo(ac,ap)}`+(ex.size?` (hidden ${c.nm} ke bina: ${fo(ic,ip)})`:'');
  }
  $(c.info).innerHTML=info;
  $(c.sum).textContent=ex.size?`🚫 ${ex.size} ${c.nm} hidden = ${(exV/tot*100).toFixed(1)}% of ${ML} · baaki ${(100-exV/tot*100).toFixed(1)}%`:`Koi ${c.nm} hidden nahi`;
  $(c.rest).style.display=ex.size?'':'none';
  $('trendEx').textContent=(S.excl.size||S.exclC.size)?'· '+hidTxt()+' hidden (grey dotted = All)':'';
}
['item','city'].forEach(dim=>{const c=CFG[dim];
  $(c.list).addEventListener('click',e=>{const b=e.target.closest('.x[data-k]');if(!b)return;
    const k=b.dataset.k,ex=exOf(dim);ex.has(k)?ex.delete(k):ex.add(k);render()});
  $(c.rest).onclick=()=>{exOf(dim).clear();render()};
  $(c.cur).onchange=e=>{S.sg.cur=e.target.value;render()};
  $(c.prev).onchange=e=>{S.sg.prev=e.target.value;render()};
  $(c.n).oninput=e=>{const v=parseInt(e.target.value);S.sg.n=v>=1&&v<=31?v:null;render()};
  $(c.sort).onchange=e=>{c.sortv=e.target.value;render()};
});


// ---------- festivals (editable) ----------
const FEST_DEFAULT=[
['2026-01-01',"New Year's Day"],['2026-01-14','Makar Sankranti'],['2026-01-23','Vasant Panchami / Saraswati Puja'],['2026-01-26','Republic Day'],
['2026-02-15','Maha Shivratri'],['2026-03-03','Holika Dahan'],['2026-03-04','Holi'],['2026-03-21','Eid-ul-Fitr'],['2026-03-26','Ram Navami'],
['2026-03-31','Mahavir Jayanti'],['2026-04-02','Hanuman Jayanti'],['2026-04-03','Good Friday'],['2026-04-19','Akshaya Tritiya'],['2026-05-01','Buddha Purnima'],
['2026-05-27','Bakrid (Eid-ul-Adha)'],['2026-06-26','Muharram'],['2026-07-16','Rath Yatra'],['2026-07-29','Guru Purnima'],
['2026-08-15','Independence Day'],['2026-08-17','Nag Panchami'],['2026-08-26','Onam / Milad-un-Nabi'],['2026-08-28','Raksha Bandhan'],
['2026-09-04','Janmashtami'],['2026-09-14','Ganesh Chaturthi'],
['2026-10-02','Gandhi Jayanti'],['2026-10-10','Mahalaya'],['2026-10-11','Navratri starts'],
['2026-10-16','Durga Puja: Shashthi'],['2026-10-17','Durga Puja: Saptami'],['2026-10-18','Durga Puja: Ashtami'],['2026-10-19','Durga Puja: Navami'],['2026-10-20','Dussehra / Dashami'],
['2026-10-29','Karva Chauth'],['2026-11-06','Dhanteras'],['2026-11-08','Diwali'],['2026-11-11','Bhai Dooj'],
['2026-11-13','Chhath: Nahay Khay'],['2026-11-14','Chhath: Kharna'],['2026-11-15','Chhath: Sandhya Arghya'],['2026-11-16','Chhath: Usha Arghya'],
['2026-11-24','Guru Nanak Jayanti'],['2026-12-25','Christmas']];
const festTextDefault=()=>FEST_DEFAULT.map(([d,n])=>d+' | '+n).join('\n');
let festText=localStorage.getItem('qcomos-sales-festivals')||null,festOn=true,festMap=new Map();
function buildFest(text){
  const m=new Map();let bad=0;
  String(text).split(/\r?\n/).forEach(l=>{l=l.trim();if(!l)return;
    const x=l.match(/^(\d{4})-(\d{1,2})-(\d{1,2})\s*[|,]\s*(.+)$/);const t=x?ymd(+x[1],+x[2],+x[3]):null;
    if(t==null){bad++;return}
    const key=iso(t),nm=x[4].trim();m.set(key,m.has(key)?m.get(key)+' / '+nm:nm)});
  festMap=m;return bad;
}
buildFest(festTextDefault());
$('festBtn').onclick=()=>{const e=$('festEd'),open=e.style.display==='none';e.style.display=open?'':'none';if(open)$('festTa').value=festText??festTextDefault()};
$('festOn').onchange=e=>{festOn=e.target.checked;renderCmp()};
$('festSave').onclick=async()=>{const t=$('festTa').value,bad=buildFest(t);festText=t;try{localStorage.setItem('qcomos-sales-festivals',t)}catch(e){}
  $('festMsg').textContent='Saved'+(bad?' · ⚠ '+bad+' line samajh nahi aayi (format: YYYY-MM-DD | Naam)':'');renderCmp()};
$('festReset').onclick=async()=>{festText=null;buildFest(festTextDefault());try{localStorage.removeItem('qcomos-sales-festivals')}catch(e){}
  $('festTa').value=festTextDefault();$('festMsg').textContent='Default list wapas aa gayi';renderCmp()};

// ---------- month-on-month, day-by-day comparison ----------
S.cmp={months:null,n:null};
let cmpOut=[];
function setupCmp(){
  const av=[];loadedDays.forEach(t=>{const k=iso(t).slice(0,7);if(av[av.length-1]!==k)av.push(k)});
  let sel=(S.cmp.months||[]).filter(m=>av.includes(m));
  if(!sel.length)sel=av.slice(-3);
  S.cmp.months=sel;
  const host=$('cmpMonths');host.innerHTML='';
  av.forEach(m=>{
    const l=document.createElement('label');l.className='chip';
    l.innerHTML='<input type="checkbox"> <span></span>';
    const c=l.firstElementChild;c.dataset.m=m;c.checked=sel.includes(m);l.lastElementChild.textContent=monthLabel(m);
    c.onchange=()=>{S.cmp.months=[...host.querySelectorAll('input')].filter(i=>i.checked).map(i=>i.dataset.m);S.why.manual=false;renderCmp()};
    host.append(l);
  });
}
$('cmpN').oninput=()=>{const v=parseInt($('cmpN').value);S.cmp.n=v>=1&&v<=31?v:null;renderCmp()};
function dlt(c,p){
  if(c===undefined||p===undefined)return['',''];
  if(c==null||p==null)return['–',''];
  if(p===0)return c===0?['0.0%','']:['new','up'];
  const x=(c-p)/p*100;return[(x>0?'▲ +':x<0?'▼ ':'')+x.toFixed(1)+'%',x>0?'up':x<0?'dn':''];
}
function renderCmp(){
  const mons=S.cmp.months||[];
  if(!mons.length){$('cmpTbl').innerHTML='<tbody><tr><td>Upar se kam se kam ek month select karo</td></tr></tbody>';$('wkTbl').innerHTML='';$('cmpNote').textContent='';cmpOut=[];return}
  const M=S.metric,fld=M==='qty'?'qty':'val',f=M==='val'?inr:fmt,f1=M==='val'?inr:fmt1;
  const ymd_=t=>{const x=iso(t);return[x.slice(0,7),+x.slice(8,10)]};
  const ld=new Map();loadedDays.forEach(t=>{const [k,d]=ymd_(t);if(!ld.has(k))ld.set(k,new Set());ld.get(k).add(d)});
  const nAuto=Math.max(...ld.get(mons[mons.length-1])),N=S.cmp.n||nAuto;
  $('cmpN').placeholder='auto ('+nAuto+')';
  const cache=new Map(),data=new Map();
  for(const r of rows){
    if(S.excl.has(r.item)||S.exclC.has(r.city))continue;if(S.city.size&&!S.city.has(r.city))continue;if(S.item.size&&!S.item.has(r.item))continue;if(S.cat.size&&!S.cat.has(r.cat))continue;
    let kd=cache.get(r.t);if(!kd){kd=ymd_(r.t);cache.set(r.t,kd)}
    if(kd[1]>N||!mons.includes(kd[0]))continue;
    const key=kd[0]+'|'+kd[1];data.set(key,(data.get(key)||0)+r[fld]);
  }
  const dim=k=>{const [y,m]=k.split('-').map(Number);return new Date(Date.UTC(y,m,0)).getUTCDate()};
  const cell=(k,d)=>d>dim(k)?undefined:(ld.get(k)&&ld.get(k).has(d)?(data.get(k+'|'+d)||0):null);
  const grid=[];for(let d=1;d<=N;d++)grid.push(mons.map(k=>cell(k,d)));
  const tot=mons.map((k,i)=>grid.reduce((a,r)=>a+(r[i]||0),0));
  const nd=mons.map((k,i)=>grid.filter(r=>r[i]!=null).length);
  const drr=mons.map((k,i)=>nd[i]?tot[i]/nd[i]:null);
  const exp=mons.map(k=>Math.min(N,dim(k)));
  const label=['Day'],out=[];
  const head='<thead><tr><th>Day</th>'+mons.map((k,i)=>`<th>${monthLabel(k)}</th>`+(i?`<th>Δ% vs ${monthLabel(mons[i-1])}</th>`:'')).join('')+'</tr></thead>';
  const WDN=['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
  const rowHtml=(name,vals,fn,cls,dv,jd)=>{
    const o={Day:name};
    const h=`<tr class="${cls||''}"><td>${name}</td>`+vals.map((v,i)=>{
      const mk=mons[i];
      o[monthLabel(mk)]=v==null?'':+(+v).toFixed(2);
      let c;
      if(jd&&v!==undefined){
        const dt=Date.UTC(+mk.slice(0,4),+mk.slice(5,7)-1,jd),dw=new Date(dt).getUTCDay(),fe=festOn?festMap.get(iso(dt)):null;
        o[monthLabel(mk)+' day']=WDN[dw];o[monthLabel(mk)+' festival']=fe||'';
        c=`<td class="${fe?'fx ':''}${dw===0||dw===6?'we':''}"><span class="wd">${WDN[dw]}</span> ${v===null?'–':fn(v)}${fe?`<div class="fe" title="${escA(fe)}">🎉 ${esc(fe)}</div>`:''}</td>`;
      }else c=`<td>${v===undefined?'':v===null?'–':fn(v)}</td>`;
      if(i){const [t,kk]=dv?dv[i]:dlt(v,vals[i-1]);c+=`<td class="${kk}">${t}</td>`;o['Δ% vs '+monthLabel(mons[i-1])]=t}
      return c}).join('')+'</tr>';
    out.push(o);return h;
  };
  let body='<tbody>';
  const lfl=mons.map((k,i)=>{ // like-for-like: sirf wo days jinka data dono months me hai
    if(!i)return['',''];let c=0,pv=0,n=0;
    grid.forEach(r=>{if(r[i]!=null&&r[i-1]!=null){c+=r[i];pv+=r[i-1];n++}});
    return n?dlt(c,pv):['–',''];});
  body+=rowHtml('Total (day 1–'+N+')',tot.map((v,i)=>nd[i]?v:null),f,'sum',lfl);
  body+=rowHtml('DRR (total ÷ days with data)',drr,f1,'sum');
  body+=rowHtml('Days with data',nd.map((v,i)=>v),v=>v+' / '+'',  'sum');
  grid.forEach((r,j)=>{body+=rowHtml('Day '+(j+1),r,f,'',null,j+1)});
  body+='</tbody>';
  $('cmpTbl').innerHTML=head+body;
  // "Days with data" row: show n / expected
  const dr=$('cmpTbl').querySelectorAll('tbody tr')[2];
  if(dr){const tds=[...dr.children].slice(1);let ci=0;mons.forEach((k,i)=>{const td=tds[ci];td.textContent=nd[i]+' / '+exp[i];ci++;if(i){tds[ci].textContent='';tds[ci].className='';ci++}})}
  cmpOut=out.map(o=>({...o}));
  // weekday-wise average
  const order=[1,2,3,4,5,6,0],fa=M==='val'?inr:fmt;
  const wk=order.map(w=>mons.map((k,i)=>{let sum=0,n=0;
    grid.forEach((r,j)=>{const v=r[i];if(v==null)return;if(new Date(Date.UTC(+k.slice(0,4),+k.slice(5,7)-1,j+1)).getUTCDay()===w){sum+=v;n++}});
    return n?{avg:sum/n,n}:null}));
  $('wkTbl').innerHTML=head+'<tbody>'+order.map((w,wi)=>'<tr><td>'+['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'][w]+'</td>'+mons.map((k,i)=>{
    const c=wk[wi][i];
    let h=`<td class="${w===0||w===6?'we':''}">${c?fa(c.avg)+` <span class="wd">${drr[i]?(c.avg/drr[i]).toFixed(2)+'× · ':''}${c.n}d</span>`:'–'}</td>`;
    if(i){const [t,kk]=dlt(c?c.avg:null,wk[wi][i-1]?wk[wi][i-1].avg:null);h+=`<td class="${kk}">${t}</td>`}
    return h}).join('')+'</tr>').join('')+'</tbody>';
  const miss=mons.map((k,i)=>exp[i]-nd[i]>0?monthLabel(k)+': '+(exp[i]-nd[i])+' din ka data upload nahi hai':null).filter(Boolean);
  $('cmpNote').textContent=(miss.length?'⚠ '+miss.join(' · ')+' — Total unfair compare ho sakta hai, DRR row dekho. ':'')+((S.excl.size||S.exclC.size)?hidTxt()+' hidden hai. ':'')+'Δ% = pichhle selected month ke same day se change; Total ka Δ% sirf un days par jinka data dono months me hai.';
}

// ---------- which SKUs drove the change between two months ----------
S.why={prev:null,cur:null,manual:false,sort:{k:'d',d:-1},open:new Set()};
let whyOut=[],whyKeys=[];
function whyData(cur,prev,N){
  const lc=new Set(),lp=new Set();
  loadedDays.forEach(t=>{const [k,d]=mdOf(t);if(k===cur)lc.add(d);if(k===prev)lp.add(d)});
  const D=[...lc].filter(d=>d<=N&&lp.has(d)).sort((a,b)=>a-b);
  const m=new Map();if(!D.length)return{D,list:[]};
  const Ds=new Set(D);
  for(const r of rows){
    if(S.excl.has(r.item)||S.exclC.has(r.city))continue;
    if(S.city.size&&!S.city.has(r.city))continue;if(S.item.size&&!S.item.has(r.item))continue;if(S.cat.size&&!S.cat.has(r.cat))continue;
    const [k,d]=mdOf(r.t);if(!Ds.has(d))continue;const isC=k===cur;if(!isC&&k!==prev)continue;
    let o=m.get(r.item);if(!o){o={k:r.item,cq:0,cv:0,pq:0,pv:0,cs:new Map()};m.set(r.item,o)}
    let cc=o.cs.get(r.city);if(!cc){cc={cq:0,cv:0,pq:0,pv:0};o.cs.set(r.city,cc)}
    if(isC){o.cq+=r.qty;o.cv+=r.val;cc.cq+=r.qty;cc.cv+=r.val}else{o.pq+=r.qty;o.pv+=r.val;cc.pq+=r.qty;cc.pv+=r.val}
  }
  return{D,list:[...m.values()]};
}
function renderWhy(){
  const box=$('whyBox');if(box.style.display==='none')return;
  const M=S.metric,ML=M==='qty'?'Qty':'Value',cf=M==='qty'?'cq':'cv',pf=M==='qty'?'pq':'pv',f=M==='val'?inr:fmt;
  const sg=v=>(v>0?'+':v<0?'−':'')+f(Math.abs(v));
  const av=[];loadedDays.forEach(t=>{const k=mdOf(t)[0];if(av[av.length-1]!==k)av.push(k)});
  const cm=(S.cmp.months||[]).filter(m=>av.includes(m));
  const pcm=k=>{let [y,m]=k.split('-').map(Number);m--;if(!m){m=12;y--}return y+'-'+String(m).padStart(2,'0')};
  const c0=cm.length?cm[cm.length-1]:av[av.length-1];
  const auto=[cm.length>1?cm[cm.length-2]:(av.includes(pcm(c0))?pcm(c0):(av[av.indexOf(c0)-1]||'')),c0];
  const [prev,cur]=(S.why.manual&&av.includes(S.why.prev)&&av.includes(S.why.cur))?[S.why.prev,S.why.cur]:auto;
  const oh=sel=>av.map(k=>`<option value="${k}"${k===sel?' selected':''}>${monthLabel(k)}</option>`).join('');
  $('whyPrev').innerHTML=oh(prev);$('whyCur').innerHTML=oh(cur);
  const nAuto=Math.max(0,...loadedDays.filter(t=>mdOf(t)[0]===cur).map(t=>mdOf(t)[1])),N=S.cmp.n||nAuto;
  const empty=msg=>{$('whyInfo').textContent=msg;$('whyK').innerHTML='';$('whyTbl').innerHTML='';$('whyNote').textContent='';$('whyCv').style.display='none';whyOut=[];if(charts.cWhy){charts.cWhy.destroy();delete charts.cWhy}};
  if(!prev||prev===cur)return empty('Do alag months chuno (pehle wala = base, doosra = compare).');
  const {D,list}=whyData(cur,prev,N);
  if(!D.length)return empty('In dono months me common days ka data nahi hai.');
  $('whyCv').style.display='';
  let totP=0,totC=0;
  const a=list.map(o=>{const p=o[pf],c=o[cf];totP+=p;totC+=c;
    const cl=[...o.cs].map(([cn,v])=>({c:cn,p:v[pf],q:v[cf],d:v[cf]-v[pf]})).filter(x=>x.p||x.q);
    const ups=cl.filter(x=>x.d>0).sort((x,y)=>y.d-x.d),dns=cl.filter(x=>x.d<0).sort((x,y)=>x.d-y.d);
    return{k:o.k,p,c,d:c-p,ups,dns,nu:ups.length,nd:dns.length}}).filter(o=>o.p||o.c);
  a.forEach(o=>{o.pct=o.p?o.d/o.p*100:1e9;o.pp=totP?o.d/totP*100:0;o.mp=totP?o.p/totP*100:0;o.mc=totC?o.c/totC*100:0});
  const tot=totC-totP,totPct=totP?tot/totP*100:null;
  const up=a.filter(o=>o.d>0).sort((x,y)=>y.d-x.d),dn=a.filter(o=>o.d<0).sort((x,y)=>x.d-y.d);
  const pc=x=>x==null?'–':(x>0?'▲ +':x<0?'▼ ':'')+x.toFixed(1)+'%';
  const cls=x=>x>0?'up':x<0?'dn':'';
  $('whyInfo').textContent=`${monthLabel(prev)} Day 1–${N} → ${monthLabel(cur)} Day 1–${N} · ${D.length} din (sirf wo days jinka data dono months me hai) · ${ML} · table wale hi filters (City / Product / Category + hidden SKU/city) lagte hain`;
  $('whyK').innerHTML=[
    [monthLabel(prev),f(totP),'base'],[monthLabel(cur),f(totC),'compare'],
    ['Net change',`<span class="${cls(tot)==='up'?'wy-up':cls(tot)==='dn'?'wy-dn':''}">${sg(tot)}</span>`,pc(totPct)],
    ['Sabse bada adder',up.length?esc(up[0].k.replace(/^Moreish /,'')):'–',up.length?`<span class="wy-up">${sg(up[0].d)}</span> · ${up[0].pp.toFixed(1)} pp`:''],
    ['Sabse bada drag',dn.length?esc(dn[0].k.replace(/^Moreish /,'')):'–',dn.length?`<span class="wy-dn">${sg(dn[0].d)}</span> · ${dn[0].pp.toFixed(1)} pp`:''],
    ['SKUs',`<span class="wy-up">▲ ${up.length}</span> · <span class="wy-dn">▼ ${dn.length}</span>`,(a.length-up.length-dn.length)+' flat']
  ].map(([l,v,x])=>`<div class="kpi"><div class="l">${l}</div><div class="v" style="font-size:${String(v).length>30?'14px':'20px'}">${v}</div><div class="s">${x}</div></div>`).join('');
  // chart: har SKU ka change, bada adder upar
  const cs=[...a].sort((x,y)=>y.d-x.d);
  $('whyCv').style.height=Math.max(240,cs.length*24+70)+'px';
  const tc=getComputedStyle(document.body).color,gr=getComputedStyle(document.documentElement).getPropertyValue('--ok').trim()||'#16a34a',rd=getComputedStyle(document.documentElement).getPropertyValue('--bad').trim()||'#dc2626';
  draw('cWhy',{type:'bar',data:{labels:cs.map(o=>o.k.replace(/^Moreish /,'').slice(0,34)),datasets:[{label:ML+' change',data:cs.map(o=>o.d),backgroundColor:cs.map(o=>o.d>=0?gr:rd)}]},
    options:{responsive:true,maintainAspectRatio:false,indexAxis:'y',
      plugins:{legend:{display:false},tooltip:{callbacks:{title:i=>cs[i[0].dataIndex].k,
        label:i=>{const o=cs[i.dataIndex];return[`${ML} change: ${sg(o.d)} (${pc(o.pct>=1e9?null:o.pct)})`,`${monthLabel(prev)}: ${f(o.p)} → ${monthLabel(cur)}: ${f(o.c)}`,`Growth contribution: ${o.pp>0?'+':''}${o.pp.toFixed(2)} pp`,`Cities: ▲ ${o.nu} · ▼ ${o.nd}`,...(o.ups.length?[`Top ▲ city: ${o.ups[0].c} ${sg(o.ups[0].d)}`]:[]),...(o.dns.length?[`Top ▼ city: ${o.dns[0].c} ${sg(o.dns[0].d)}`]:[])]}}}},
      scales:{x:{ticks:{color:tc,callback:v=>fmt(v)},grid:{color:'rgba(128,128,128,.15)'}},y:{ticks:{color:tc,autoSkip:false,font:{size:11}},grid:{display:false}}}}});
  // table
  const {k:sk,d:sd}=S.why.sort;
  a.forEach(o=>{o.cn=o.nu-o.nd});
  const rowsS=[...a].sort((x,y)=>(typeof x[sk]==='string'?x[sk].localeCompare(y[sk]):x[sk]-y[sk])*sd);
  whyKeys=rowsS.map(o=>o.k);
  const cols=[['k','SKU (click → cities)'],['p',monthLabel(prev)],['c',monthLabel(cur)],['d','Change'],['pct','Change %'],['pp','Growth contribution (pp)'],['mc','Mix % (base → compare)'],['cn','Cities ▲ / ▼']];
  const cl=x=>x.map(y=>`${y.c} ${sg(y.d)}`).join('; ');
  whyOut=rowsS.map(o=>({SKU:o.k,[monthLabel(prev)]:o.p,[monthLabel(cur)]:o.c,Change:o.d,'Change %':o.pct>=1e9?'new':+o.pct.toFixed(2),'Contribution pp':+o.pp.toFixed(2),['Mix % '+monthLabel(prev)]:+o.mp.toFixed(2),['Mix % '+monthLabel(cur)]:+o.mc.toFixed(2),'Cities growing':o.nu,'Cities falling':o.nd,'Growing cities':cl(o.ups),'Falling cities':cl(o.dns)}));
  const mini=(arr,c)=>arr.length?`<div class="subscroll"><table class="mini"><tbody>`+arr.map(x=>`<tr><td>${esc(x.c)}<span class="st">${esc(stateOf(x.c))}</span></td><td>${f(x.p)} → ${f(x.q)}</td><td class="${c}">${sg(x.d)}</td><td class="${c}">${x.p?pc(x.d/x.p*100):'new'}</td></tr>`).join('')+`</tbody></table></div>`:'<div class="note">Koi city nahi</div>';
  const sub=o=>{const su=o.ups.reduce((x,y)=>x+y.d,0),sd2=o.dns.reduce((x,y)=>x+y.d,0);
    return `<div class="subgrid"><div><div class="subh"><b class="wy-up">▲ Growing cities (${o.nu})</b> <span class="note">· total ${sg(su)}</span></div>${mini(o.ups,'up')}</div>`+
           `<div><div class="subh"><b class="wy-dn">▼ Falling cities (${o.nd})</b> <span class="note">· total ${sg(sd2)}</span></div>${mini(o.dns,'dn')}</div></div>`};
  const mxA=Math.max(1,...a.map(o=>Math.abs(o.d)));
  $('whyTbl').innerHTML='<thead><tr>'+cols.map(([k,l])=>`<th data-k="${k}">${l}${sk===k?(sd<0?' ▼':' ▲'):''}</th>`).join('')+'</tr></thead><tbody>'+
    `<tr class="tot"><td>Total</td><td>${f(totP)}</td><td>${f(totC)}</td><td class="${cls(tot)}">${sg(tot)}</td><td class="${cls(tot)}">${pc(totPct)}</td><td class="${cls(tot)}">${totPct==null?'–':(totPct>0?'+':'')+totPct.toFixed(2)+' pp'}</td><td>100% → 100%</td><td></td></tr>`+
    rowsS.map(o=>{const open=S.why.open.has(o.k);
      return `<tr class="whyrow" data-sku="${escA(o.k)}" style="cursor:pointer"><td>${open?'▾':'▸'} ${esc(o.k)}</td><td>${f(o.p)}</td><td>${f(o.c)}</td><td class="${cls(o.d)}">${sg(o.d)}<span class="bar" style="width:${Math.round(Math.abs(o.d)/mxA*50)}px;background:${o.d>=0?gr:rd}"></span></td><td class="${cls(o.d)}">${o.pct>=1e9?'new':pc(o.pct)}</td><td class="${cls(o.d)}">${(o.pp>0?'+':'')+o.pp.toFixed(2)} pp</td><td>${o.mp.toFixed(1)}% → ${o.mc.toFixed(1)}%</td><td><span class="wy-up">▲ ${o.nu}</span> · <span class="wy-dn">▼ ${o.nd}</span></td></tr>`+(open?`<tr class="sub"><td colspan="8">${sub(o)}</td></tr>`:'')}).join('')+'</tbody>';
  $('whyTbl').querySelectorAll('th').forEach(th=>th.onclick=()=>{const k=th.dataset.k;S.why.sort={k,d:S.why.sort.k===k?-S.why.sort.d:-1};renderWhy()});
  $('whyNote').textContent='Growth contribution (pp) = SKU ka change ÷ base month ka total × 100. Saare SKUs ke pp jodne par total growth % aata hai (upar ka Total row). Mix % = total me SKU ka hissa. SKU row par click karo to us SKU ki growing (▲) aur falling (▼) cities dikhti hain — jinka change zero hai wo list me nahi aati.';
}
$('whyBtn').onclick=()=>{const b=$('whyBox'),open=b.style.display==='none';b.style.display=open?'':'none';if(open){renderWhy();b.scrollIntoView({behavior:'smooth',block:'start'})}};
$('whyPrev').onchange=e=>{S.why.prev=e.target.value;S.why.cur=$('whyCur').value;S.why.manual=true;renderWhy()};
$('whyCur').onchange=e=>{S.why.cur=e.target.value;S.why.prev=$('whyPrev').value;S.why.manual=true;renderWhy()};
$('whyTbl').addEventListener('click',e=>{const tr=e.target.closest('tr.whyrow');if(!tr)return;const k=tr.dataset.sku;S.why.open.has(k)?S.why.open.delete(k):S.why.open.add(k);renderWhy()});
$('whyOpenAll').onclick=()=>{S.why.open=S.why.open.size<whyKeys.length?new Set(whyKeys):new Set();renderWhy()};
$('whyAuto').onclick=()=>{S.why.manual=false;renderWhy()};
$('whyExp').onclick=()=>csvDown(whyOut,'sku_growth_drivers.csv');

$('cmpExp').onclick=()=>{
  const fields=[];cmpOut.forEach(o=>Object.keys(o).forEach(k=>{if(!fields.includes(k))fields.push(k)}));
  const csv=Papa.unparse({fields,data:cmpOut.map(o=>fields.map(k=>o[k]??''))});const a=document.createElement('a');
  a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));a.download='day_by_day_comparison.csv';a.click();
};

// ---------- calc ----------
function filtered(){
  return rows.filter(r=>!S.excl.has(r.item)&&!S.exclC.has(r.city)&&r.t>=S.from&&r.t<=S.to&&(!S.city.size||S.city.has(r.city))&&(!S.item.size||S.item.has(r.item))&&(!S.cat.size||S.cat.has(r.cat)));
}
function renderRawRecords(data){
  const term=$('rawSearch').value.trim().toLocaleLowerCase();
  const matches=data.filter(r=>!term||[r.id,iso(r.t),r.item,r.city,r.cat].some(v=>String(v).toLocaleLowerCase().includes(term)))
    .sort((a,b)=>historyOrder==='oldest'?(a.t-b.t||a.id-b.id):(b.t-a.t||b.id-a.id));
  const pages=Math.max(1,Math.ceil(matches.length/rawPageSize));
  rawPage=Math.min(rawPage,pages-1);
  const first=rawPage*rawPageSize;
  const visible=matches.slice(first,first+rawPageSize);
  $('rawRecordCount').textContent=`· ${fmt(matches.length)} matching rows`;
  $('rawPageInfo').textContent=matches.length?`Showing ${fmt(first+1)}–${fmt(first+visible.length)} of ${fmt(matches.length)} · current filters applied`:'No sales records match these filters.';
  $('rawPrev').disabled=rawPage===0;
  $('rawNext').disabled=rawPage>=pages-1;
  $('rawRecordsTable').innerHTML='<thead><tr><th>Record ID</th><th>Date</th><th>Product</th><th>City</th><th>Category</th><th>Units</th><th>Sales value</th></tr></thead><tbody>'+
    (visible.length?visible.map(r=>`<tr><td>#${r.id}</td><td>${iso(r.t)}</td><td>${esc(r.item)}</td><td>${esc(r.city)}</td><td>${esc(r.cat)}</td><td>${fmt1(r.qty)}</td><td>${inr(r.val)}</td></tr>`).join(''):'<tr><td colspan="7" style="text-align:left">No rows found.</td></tr>')+'</tbody>';
}
function agg(data,keyf){
  const m=new Map();
  data.forEach(r=>{const k=keyf(r);let o=m.get(k);if(!o){o={k,qty:0,val:0};m.set(k,o)}o.qty+=r.qty;o.val+=r.val});
  return [...m.values()];
}
function renderSmartReport(groups,M,ML,groupLabel,days,calendarDays,currentData,grouping,keyLabel){
  const search=grouping==='date'?'':$('q').value.trim().toLocaleLowerCase();
  const dimensionValue=r=>grouping==='city'?r.city:grouping==='item'?r.item:grouping==='cat'?r.cat:grouping==='cityitem'?r.city+' | '+r.item:grouping==='month'?iso(r.t).slice(0,7):String(r.t);
  const facetMatch=r=>!S.excl.has(r.item)&&!S.exclC.has(r.city)
    &&(!S.city.size||S.city.has(r.city))&&(!S.item.size||S.item.has(r.item))&&(!S.cat.size||S.cat.has(r.cat));
  const currentGroups=[...groups].sort((x,y)=>y[M]-x[M]);
  const total=currentGroups.reduce((sum,row)=>sum+row[M],0);
  const top=currentGroups.slice(0,5);
  const top3=currentGroups.slice(0,3).reduce((sum,row)=>sum+row[M],0);
  const topShare=total?top3/total*100:0;
  const fullLabels=top.map(keyLabel);
  const displayLabels=fullLabels.map(label=>String(label).length>24?String(label).slice(0,23)+'…':label);
  draw('cTableMix',{type:'bar',data:{labels:displayLabels,datasets:[{label:ML,data:top.map(row=>row[M]),backgroundColor:'rgba(47,111,237,.72)',borderRadius:5}]},options:hopt(fullLabels,M)});
  $('smartGroupLabel').textContent=groupLabel+' · '+ML;
  const priorEnd=S.from-864e5,rangeLength=Math.max(1,Math.round((S.to-S.from)/864e5)+1),priorStart=priorEnd-(rangeLength-1)*864e5;
  const priorRows=rows.filter(r=>r.t>=priorStart&&r.t<=priorEnd&&facetMatch(r)&&(!search||String(dimensionValue(r)).toLocaleLowerCase().includes(search)));
  const priorTotal=priorRows.reduce((sum,row)=>sum+row[M==='qty'?'qty':'val'],0);
  const currentDays=new Set(currentData.filter(r=>!search||String(dimensionValue(r)).toLocaleLowerCase().includes(search)).map(r=>r.t)).size;
  let change=null,changeText='No earlier matching data';
  if(priorRows.length){
    if(priorTotal>0){change=(total-priorTotal)/priorTotal*100;changeText=(change>0?'+':'')+change.toFixed(1)+'%'}
    else if(total>0)changeText='New · no baseline';
    else {change=0;changeText='0.0%'}
  }
  const best=top[0];
  const metrics=[
    ['Top group',best?String(keyLabel(best)):'—',best?ML+': '+(M==='val'?inr(best[M]):fmt(best[M])):'No rows in view'],
    ['Top 3 share',best?topShare.toFixed(1)+'%':'—','of visible '+ML.toLowerCase()],
    ['Change vs prior',changeText,'previous '+rangeLength+' calendar days'],
    ['Data coverage',currentDays+'/'+calendarDays+' days','days with matching rows']
  ];
  $('smartKpis').innerHTML=metrics.map(([label,value,sub])=>`<div class="smart-kpi"><div class="l">${label}</div><div class="v ${label==='Change vs prior'&&change!==null?(change>0?'up':change<0?'dn':''):''}">${esc(value)}</div><div class="s">${esc(sub)}</div></div>`).join('');
  $('smartPeriod').textContent=`Top groups use the selected ${ML.toLowerCase()} metric. Comparison uses the immediately preceding ${rangeLength}-day window and the same city, product, category and table search.`;
  $('smartTakeaway').textContent=!best
    ?'No matching groups yet. Broaden the filters or upload data for another date range.'
    :topShare>=70
      ?`Concentrated mix: the top three ${groupLabel.toLowerCase()} groups contribute ${topShare.toFixed(1)}% of the visible ${ML.toLowerCase()}. Check whether this concentration is intentional.`
      :`Distributed mix: the top three ${groupLabel.toLowerCase()} groups contribute ${topShare.toFixed(1)}% of the visible ${ML.toLowerCase()}. Use the table sort and filters to find emerging contributors.`;
}
function render(){
  const d=filtered(),M=S.metric,ML=M==='qty'?'Qty':'Value';
  const ld=loadedDays.filter(t=>t>=S.from&&t<=S.to);
  const days=Math.max(1,ld.length),cal=Math.round((S.to-S.from)/864e5)+1;
  const monthDays=new Map();ld.forEach(t=>{const k=iso(t).slice(0,7);monthDays.set(k,(monthDays.get(k)||0)+1)});
  const tq=d.reduce((a,r)=>a+r.qty,0),tv=d.reduce((a,r)=>a+r.val,0);
  const nCity=new Set(d.map(r=>r.city)).size,nItem=new Set(d.map(r=>r.item)).size;
  const activeDays=new Set(d.map(r=>r.t)).size;
  $('kpis').innerHTML=[
    ['Total Qty',fmt(tq),days+' days with data'+(cal>days?' ('+(cal-days)+' din ka data nahi)':'')],
    ['Total Value',inr(tv),(S.excl.size||S.exclC.size)?'🚫 '+hidTxt()+' hidden':''],
    ['DRR – Qty',fmt1(tq/days),'units / day'],
    ['DRR – Value',inr(tv/days),'per day'],
    ['Avg Price / unit',tq?'₹'+fmt1(tv/tq):'–',''],
    ['Cities · Products',nCity+' · '+nItem,activeDays+' active days']
  ].map(([l,v,s])=>`<div class="kpi"><div class="l">${l}</div><div class="v">${v}</div><div class="s">${s}</div></div>`).join('');

  // trend
  const byDay=new Map(agg(d,r=>r.t).map(o=>[o.k,o]));
  const labels=[],daily=[];
  const multiYear=ld.length&&iso(ld[0]).slice(0,4)!==iso(ld[ld.length-1]).slice(0,4);
  ld.forEach(t=>{labels.push(new Date(t).toLocaleDateString('en-GB',{day:'2-digit',month:'short',...(multiYear?{year:'2-digit'}:{}),timeZone:'UTC'}));
    const o=byDay.get(t);daily.push(o?o[M]:0)});
  let allDaily=null;
  if(S.excl.size||S.exclC.size){const fl=M==='qty'?'qty':'val',am=new Map();
    rows.forEach(r=>{if(r.t>=S.from&&r.t<=S.to&&(!S.city.size||S.city.has(r.city))&&(!S.item.size||S.item.has(r.item))&&(!S.cat.size||S.cat.has(r.cat)))am.set(r.t,(am.get(r.t)||0)+r[fl])});
    allDaily=ld.map(t=>am.get(t)||0)}
  let cum=0;const run=daily.map((v,i)=>(cum+=v)/(i+1));
  const ma=daily.map((_,i)=>{const s=daily.slice(Math.max(0,i-6),i+1);return s.reduce((a,b)=>a+b,0)/s.length});
  draw('cTrend',{type:'bar',data:{labels,datasets:[
    {label:'Daily '+ML,data:daily,backgroundColor:'rgba(47,111,237,.55)',order:3},
    {type:'line',label:'7-day avg',data:ma,borderColor:'#f59e0b',tension:.3,pointRadius:0,order:2},
    {type:'line',label:'Running DRR',data:run,borderColor:'#16a34a',borderDash:[6,4],tension:.3,pointRadius:0,order:1},
    ...(allDaily?[{type:'line',label:'All SKUs (hidden SKU ke saath)',data:allDaily,borderColor:'#9aa3b5',borderWidth:1.5,borderDash:[2,3],tension:.3,pointRadius:0,order:0}]:[])]},
    options:opt()});

  // top charts
  const top=(keyf,id)=>{const a=agg(d,keyf).sort((x,y)=>y[M]-x[M]).slice(0,10);
    const full=a.map(o=>o.k);
    const op=hopt(full,M);
    if(id==='cCity'){op.onClick=(e,els)=>{if(els.length)openDrill('city',full[els[0].index])};
      op.onHover=(e,els)=>{e.native.target.style.cursor=els.length?'pointer':'default'}}
    draw(id,{type:'bar',data:{labels:a.map(o=>o.k.length>30?o.k.slice(0,29)+'…':o.k),datasets:[{label:ML,data:a.map(o=>o[M]),backgroundColor:'#2f6fed'}]},
      options:op})};
  top(r=>r.city,'cCity');top(r=>r.item,'cItem');

  // table
  const g=S.grp=$('grp').value;
  const kf={city:r=>r.city,item:r=>r.item,cityitem:r=>r.city+' | '+r.item,cat:r=>r.cat,month:r=>iso(r.t).slice(0,7),date:r=>r.t}[g];
  let a=agg(d,kf).map(o=>{const dd=g==='month'?(monthDays.get(o.k)||1):g==='date'?1:days;return {...o,m:o[M],dq:o.qty/dd,dv:o.val/dd,asp:o.qty?o.val/o.qty:0}});
  const kd=o=>g==='date'?iso(o.k):g==='month'?monthLabel(o.k):o.k;
  const kcell=o=>{
    if(g==='city')return `<span class="lk" data-city="${escA(o.k)}">${esc(o.k)}</span>`;
    if(g==='cityitem'){const i=String(o.k).indexOf(' | '),c=o.k.slice(0,i);return `<span class="lk" data-city="${escA(c)}">${esc(c)}</span> | ${esc(o.k.slice(i+3))}`}
    return esc(kd(o))};
  const q=$('q').value.toLowerCase();
  if(q&&g!=='date')a=a.filter(o=>String(o.k).toLowerCase().includes(q));
  const {k:sk,d:sd}=S.sort;
  a.sort((x,y)=>(typeof x[sk]==='string'?x[sk].localeCompare(y[sk]):x[sk]-y[sk])*sd);
  const tot=a.reduce((s,o)=>s+o.m,0)||1,mx=Math.max(1,...a.map(o=>o.m));
  const colName={city:'City',item:'Product',cityitem:'City | Product',cat:'Category',month:'Month',date:'Date'}[g];
  const cols=[['k',colName],['qty','Qty'],['val','Value'],['dq','DRR Qty'],['dv','DRR Value'],['asp','Avg ₹/unit'],['m','Share of '+ML]];
  lastTable=a.map(o=>({[colName]:kd(o),Qty:o.qty,Value:o.val,'DRR Qty':+o.dq.toFixed(2),'DRR Value':+o.dv.toFixed(2),'Avg Price':+o.asp.toFixed(2)}));
  $('tbl').innerHTML='<thead><tr>'+cols.map(([k,l])=>`<th data-k="${k}">${l}${sk===k?(sd<0?' ▼':' ▲'):''}</th>`).join('')+'</tr></thead><tbody>'+
    a.slice(0,1000).map(o=>`<tr><td>${kcell(o)}</td><td>${fmt(o.qty)}</td><td>${inr(o.val)}</td><td>${fmt1(o.dq)}</td><td>${inr(o.dv)}</td><td>₹${fmt1(o.asp)}</td><td>${(o.m/tot*100).toFixed(1)}%<span class="bar" style="width:${Math.round(o.m/mx*60)}px"></span></td></tr>`).join('')+'</tbody>';
  $('tbl').querySelectorAll('th').forEach(th=>th.onclick=()=>{const k=th.dataset.k;S.sort={k,d:S.sort.k===k?-S.sort.d:-1};render()});
  renderSmartReport(a,M,ML,colName,days,cal,d,g,kd);
  renderContrib('item',M,ML);renderContrib('city',M,ML);renderState(d,days,M,ML);renderDrill(days,M,ML);
  renderCmp();renderWhy();renderRawRecords(d);
}
const esc=s=>String(s).replace(/[&<>]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;'}[c]));
function opt(){
  const c=getComputedStyle(document.body).color;
  return{responsive:true,maintainAspectRatio:false,interaction:{mode:'index',intersect:false},
    plugins:{legend:{labels:{color:c}}},
    scales:{x:{ticks:{color:c,maxRotation:60},grid:{display:false}},y:{ticks:{color:c,callback:v=>fmt(v)},grid:{color:'rgba(128,128,128,.15)'}}}};
}
function hopt(full,M){
  const c=getComputedStyle(document.body).color;
  return{responsive:true,maintainAspectRatio:false,indexAxis:'y',
    plugins:{legend:{display:false},tooltip:{callbacks:{
      title:items=>full[items[0].dataIndex],
      label:i=>(M==='val'?'Value: ₹':'Qty: ')+fmt(i.parsed.x)}}},
    scales:{
      x:{beginAtZero:true,ticks:{color:c,callback:v=>fmt(v)},grid:{color:'rgba(128,128,128,.15)'}},
      y:{ticks:{color:c,autoSkip:false,font:{size:11}},grid:{display:false}}}};
}
function draw(id,cfg){charts[id]&&charts[id].destroy();charts[id]=new Chart($(id),cfg)}

$('exp').onclick=()=>{
  const csv=Papa.unparse(lastTable);
  const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv'}));
  a.download='sales_view_'+S.grp+'.csv';a.click();
};
$('rawExport').onclick=()=>{
  const term=$('rawSearch').value.trim().toLocaleLowerCase();
  const data=filtered().filter(r=>!term||[r.id,iso(r.t),r.item,r.city,r.cat].some(v=>String(v).toLocaleLowerCase().includes(term)))
    .sort((a,b)=>historyOrder==='oldest'?(a.t-b.t||a.id-b.id):(b.t-a.t||b.id-a.id))
    .map(r=>({'Record ID':r.id,Date:iso(r.t),Product:r.item,City:r.city,Category:r.cat,Units:r.qty,'Sales value':r.val}));
  csvDown(data,'sales_records_filtered.csv');
};

const reportNavLinks=[...document.querySelectorAll('.report-nav a')];
reportNavLinks.forEach(link=>link.addEventListener('click',()=>{
  reportNavLinks.forEach(item=>item.classList.toggle('active',item===link));
}));
if('IntersectionObserver' in window){
  const reportObserver=new IntersectionObserver(entries=>{
    const visible=entries.filter(entry=>entry.isIntersecting).sort((a,b)=>a.boundingClientRect.top-b.boundingClientRect.top)[0];
    if(visible)reportNavLinks.forEach(link=>link.classList.toggle('active',link.getAttribute('href')==='#'+visible.target.id));
  },{rootMargin:'-12% 0px -72% 0px',threshold:0});
  ['report-overview','report-trends','report-performance','report-compare','report-records'].forEach(id=>{const section=$(id);if(section)reportObserver.observe(section)});
}
if(rows.length){init(false)};
</script>
@endif
@endsection
