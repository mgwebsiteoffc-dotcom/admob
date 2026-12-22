@extends('layouts.app')

@section('title', 'WhatsApp automation')
@section('crumb', 'Meta WhatsApp · Flow builder & reports')

@section('topbar-actions')
    <a class="btn sm" href="{{ route('app.sales.dashboard') }}">▦ SalesPilot</a>
    <a class="btn sm" href="{{ route('app.settings.index') }}">⚙ WhatsApp connection</a>
@endsection

@section('content')
<style>
.wa-wrap{max-width:1280px;margin:auto}.wa-kpis{display:grid;grid-template-columns:repeat(4,minmax(130px,1fr));gap:12px;margin-bottom:16px}.wa-kpi,.wa-panel{background:var(--card);border:1px solid var(--line);border-radius:12px}.wa-kpi{padding:16px}.wa-kpi small,.wa-muted{color:var(--muted)}.wa-kpi strong{display:block;font-size:24px;margin-top:4px}.wa-grid{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(280px,.8fr);gap:16px}.wa-panel{padding:18px;margin-bottom:16px}.wa-panel h2{font-size:16px;margin:0 0 14px}.wa-fields{display:grid;gap:12px}.wa-fields input,.wa-node input,.wa-node textarea{width:100%;border:1px solid var(--line);border-radius:8px;padding:9px 11px;background:var(--card);color:inherit;font:inherit}.wa-builder{display:grid;grid-template-columns:155px minmax(0,1fr);gap:14px}.wa-palette{display:grid;align-content:start;gap:8px}.wa-palette button{border:1px dashed #9aa6bd;background:transparent;color:inherit;border-radius:9px;padding:10px;cursor:grab;text-align:left}.wa-canvas{min-height:230px;border:1px dashed #aab2c1;border-radius:10px;padding:12px;display:grid;align-content:start;gap:10px}.wa-canvas.over{background:rgba(60,110,230,.06);border-color:#5278dc}.wa-node{position:relative;border:1px solid var(--line);border-left:4px solid #5679d7;border-radius:9px;padding:12px;background:var(--card);cursor:grab}.wa-node[data-type=reply]{border-left-color:#22a06b}.wa-node header{display:flex;justify-content:space-between;gap:8px;align-items:center;margin-bottom:8px;font-size:12px;font-weight:700}.wa-node button{border:0;background:transparent;color:#a33;cursor:pointer}.wa-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}.wa-table{overflow:auto}.wa-table table{width:100%;border-collapse:collapse}.wa-table th,.wa-table td{text-align:left;padding:9px 10px;border-bottom:1px solid var(--line);font-size:13px}.wa-flow{display:flex;align-items:center;justify-content:space-between;gap:8px;border-bottom:1px solid var(--line);padding:10px 0}.wa-flow:last-child{border-bottom:0}.wa-flow form{display:inline}.wa-status{border-radius:20px;padding:3px 9px;font-size:11px;background:#e8f7ed;color:#167343}.wa-status.off{background:#f0f1f4;color:#686f7d}@media(max-width:800px){.wa-grid{grid-template-columns:1fr}.wa-builder{grid-template-columns:1fr}.wa-palette{grid-template-columns:repeat(2,1fr)}.wa-kpis{grid-template-columns:1fr 1fr}}
</style>
<div class="wa-wrap">
    <div style="display:flex;justify-content:flex-end;margin-bottom:10px"><span class="wa-status {{ $aiEnabled ? '' : 'off' }}">{{ $aiEnabled ? 'AI understanding enabled' : 'AI understanding disabled' }}</span></div>
    <div class="wa-kpis">
        <div class="wa-kpi"><small>Inbound flows today</small><strong>{{ number_format($stats['runs']) }}</strong></div>
        <div class="wa-kpi"><small>Replies sent</small><strong>{{ number_format($stats['sent']) }}</strong></div>
        <div class="wa-kpi"><small>Failed runs</small><strong>{{ number_format($stats['failed']) }}</strong></div>
        <div class="wa-kpi"><small>Unanswered / handoff</small><strong>{{ number_format($stats['unanswered']) }}</strong></div>
    </div>
    @if(session('flow_test_result'))
        @php($testResult = session('flow_test_result'))
        <section class="wa-panel" style="border-color:#7b9be8">
            <h2>Dry-run result · {{ $testResult['workflow'] }}</h2>
            <div class="wa-muted">Input: “{{ $testResult['input'] }}” · {{ $testResult['matched'] ? 'Trigger matched' : 'Trigger did not match' }} · no message was sent</div>
            @foreach($testResult['branches'] as $branch)
                <div style="margin-top:8px">Condition “{{ $branch['condition'] }}”: <strong>{{ $branch['result'] }}</strong></div>
            @endforeach
            @if($testResult['messages'])
                <ol style="margin-bottom:0">@foreach($testResult['messages'] as $message)<li style="margin-top:8px;white-space:pre-wrap">{{ $message }}</li>@endforeach</ol>
            @elseif($testResult['matched'])
                <div class="wa-muted" style="margin-top:8px">No reply steps were produced by this flow.</div>
            @endif
        </section>
    @endif
    <div class="wa-grid">
        <section class="wa-panel">
            <h2 id="editor-title">Create a flow</h2>
            <form method="POST" action="{{ route('app.sales.whatsapp-automation.save') }}" id="flow-form">
                @csrf
                <input type="hidden" name="workflow_id" id="workflow-id">
                <div class="wa-fields"><label>Flow name<input name="name" id="flow-name" maxlength="120" required placeholder="Welcome response"></label>
                    <div><div class="wa-builder"><div class="wa-palette">
                            <button type="button" draggable="true" data-add-type="reply">✉ Send reply</button>
                            <button type="button" draggable="true" data-add-type="condition">⑂ If / else condition</button>
                        </div><div class="wa-canvas" id="flow-canvas" aria-label="Automation flow steps"></div></div>
                    </div>
                    <label style="display:flex;align-items:center;gap:8px"><input type="checkbox" name="is_enabled" value="1" id="flow-enabled" style="width:auto"> Activate this flow</label>
                </div>
                @error('definition')<div class="flash error" style="margin-top:10px">{{ $message }}</div>@enderror
                <div class="wa-actions"><button class="btn primary" type="submit">Save flow</button><button class="btn" type="button" id="new-flow">New flow</button></div>
            </form>
        </section>
        <aside>
            <section class="wa-panel"><h2>Flows</h2>
                @forelse($workflows as $workflow)
                    <div class="wa-flow"><div><strong>{{ $workflow->name }}</strong><div class="wa-muted" style="font-size:12px">{{ count($workflow->definition ?? []) }} steps · {{ $workflow->updated_at->diffForHumans() }}</div></div>
                        <div style="display:flex;gap:6px;align-items:center"><span class="wa-status {{ $workflow->is_enabled ? '' : 'off' }}">{{ $workflow->is_enabled ? 'Active' : 'Paused' }}</span>
                            <button class="btn sm" type="button" data-edit="{{ $workflow->id }}" data-name="{{ $workflow->name }}" data-definition="{{ e(json_encode($workflow->definition)) }}" data-enabled="{{ $workflow->is_enabled ? '1' : '0' }}">Edit</button>
                            <form method="POST" action="{{ route('app.sales.whatsapp-automation.toggle', $workflow) }}">@csrf @method('PATCH')<button class="btn sm" type="submit">{{ $workflow->is_enabled ? 'Pause' : 'Activate' }}</button></form>
                        </div>
                    </div>
                @empty <div class="wa-muted">No flows created yet.</div> @endforelse
            </section>
            @can('manage-tenant')
                <section class="wa-panel">
                    <h2>Test a flow</h2>
                    @if($workflows->isNotEmpty())
                        <form method="POST" action="{{ route('app.sales.whatsapp-automation.test') }}" class="wa-fields">
                            @csrf
                            <label>Flow<select class="input" name="workflow_id" required>@foreach($workflows as $workflow)<option value="{{ $workflow->id }}">{{ $workflow->name }}</option>@endforeach</select></label>
                            <label>Sample customer message<textarea class="input" name="message" rows="3" maxlength="1000" required placeholder="Type a sample message to check the trigger and branches"></textarea></label>
                            <button class="btn" type="submit">Run dry test</button>
                            <div class="wa-muted">Dry tests evaluate trigger and branch logic only. They do not send WhatsApp messages or change live-run counts.</div>
                        </form>
                    @else
                        <div class="wa-muted">Save a flow before you can run a dry test.</div>
                    @endif
                </section>
            @endcan
        </aside>
    </div>
    <section class="wa-panel"><h2>Recent run reports</h2><div class="wa-table"><table><thead><tr><th>Time</th><th>Flow</th><th>Recipient</th><th>Inbound message</th><th>Status</th></tr></thead><tbody>
        @forelse($runs as $run)<tr><td>{{ $run->created_at->format('d M, H:i') }}</td><td>{{ $run->workflow_id ? ($workflows->firstWhere('id', $run->workflow_id)?->name ?? 'Deleted flow') : 'Product availability Q&A' }}</td><td>{{ $run->recipient_phone }}</td><td>{{ \Illuminate\Support\Str::limit($run->trigger_text, 70) }}</td><td><span class="wa-status {{ $run->status === 'sent' ? '' : 'off' }}">{{ ucfirst($run->status) }}</span>@if($run->error_message)<div class="wa-muted">{{ \Illuminate\Support\Str::limit($run->error_message, 100) }}</div>@endif</td></tr>
        @empty<tr><td colspan="5" class="wa-muted">No automation runs have been recorded.</td></tr>@endforelse
    </tbody></table></div></section>
</div>
<script>
(() => {
 const canvas=document.getElementById('flow-canvas'), form=document.getElementById('flow-form'); let seq=0, dragged=null;
 const field=(labelText,tag,name,value,placeholder)=>{const label=document.createElement('label');label.textContent=labelText;const input=document.createElement(tag);input.dataset.field=name;input.maxLength=tag==='input'?100:1000;if(tag==='textarea')input.rows=3;input.value=value||'';input.placeholder=placeholder;label.appendChild(input);return label};
 const makeNode=(type,value={})=>{
  const id=value.id||`step-${++seq}`,el=document.createElement('article');el.className='wa-node';el.dataset.type=type;el.dataset.id=id;el.draggable=type!=='trigger';
  const title=type==='trigger'?'WHEN A MESSAGE ARRIVES':type==='condition'?'IF / ELSE BRANCH':'SEND A REPLY';
  const head=document.createElement('header'),caption=document.createElement('span');caption.textContent=title;head.appendChild(caption);
  if(type!=='trigger'){const del=document.createElement('button');del.type='button';del.textContent='Remove';del.onclick=()=>el.remove();head.appendChild(del)}
  el.appendChild(head);
  if(type==='trigger')el.append(field('Keyword filter (blank matches any text)','input','keyword',value.keyword,'Optional keyword'));
  if(type==='reply')el.append(field('Reply message','textarea','text',value.text,'Message text'));
  if(type==='condition'){
   el.append(field('If inbound message contains','input','condition',value.condition,'Phrase to match (case-insensitive)'));
   el.append(field('Then send','textarea','true_text',value.true_text,'Reply when the phrase matches'));
   el.append(field('Otherwise send','textarea','false_text',value.false_text,'Reply when it does not match'));
  }
  el.addEventListener('dragstart',e=>{if(type!=='trigger'){dragged=el;e.dataTransfer.effectAllowed='move'}});
  el.addEventListener('dragover',e=>{if(dragged&&dragged!==el){e.preventDefault();const r=el.getBoundingClientRect();canvas.insertBefore(dragged,e.clientY<r.top+r.height/2?el:el.nextSibling)}});
  return el;
 };
 const reset=()=>{canvas.innerHTML='';canvas.append(makeNode('trigger'));canvas.append(makeNode('reply'))}; reset();
 document.querySelectorAll('[data-add-type]').forEach(btn=>{
  btn.addEventListener('dragstart',e=>e.dataTransfer.setData('text/plain',btn.dataset.addType));
  btn.addEventListener('click',()=>canvas.append(makeNode(btn.dataset.addType)));
 });
 canvas.addEventListener('dragover',e=>{e.preventDefault();canvas.classList.add('over')});canvas.addEventListener('dragleave',()=>canvas.classList.remove('over'));
 canvas.addEventListener('drop',e=>{e.preventDefault();canvas.classList.remove('over');const type=e.dataTransfer.getData('text/plain');if(type==='reply'||type==='condition')canvas.append(makeNode(type))});
 form.addEventListener('submit',()=>{
  form.querySelectorAll('.generated-definition').forEach(e=>e.remove());
  const nodes=[...canvas.children];
  nodes.sort((a,b)=>a.dataset.type==='trigger'?-1:b.dataset.type==='trigger'?1:0);
  nodes.forEach((node,i)=>{
   const type=node.dataset.type,values={id:node.dataset.id,type};
   if(type==='trigger')values.keyword=node.querySelector('[data-field=keyword]').value;
   if(type==='reply')values.text=node.querySelector('[data-field=text]').value;
   if(type==='condition'){
    values.condition=node.querySelector('[data-field=condition]').value;
    values.true_text=node.querySelector('[data-field=true_text]').value;
    values.false_text=node.querySelector('[data-field=false_text]').value;
   }
   Object.entries(values).forEach(([key,val])=>{const input=document.createElement('input');input.type='hidden';input.name=`definition[${i}][${key}]`;input.value=val;input.className='generated-definition';form.appendChild(input)});
  });
 });
 document.querySelectorAll('[data-edit]').forEach(btn=>btn.addEventListener('click',()=>{
  document.getElementById('editor-title').textContent='Edit flow';document.getElementById('workflow-id').value=btn.dataset.edit;document.getElementById('flow-name').value=btn.dataset.name;document.getElementById('flow-enabled').checked=btn.dataset.enabled==='1';canvas.innerHTML='';
  let nodes=[];try{nodes=JSON.parse(btn.dataset.definition)}catch{};nodes.forEach(node=>canvas.append(makeNode(node.type,node)));window.scrollTo({top:0,behavior:'smooth'});
 }));
 document.getElementById('new-flow').addEventListener('click',()=>{form.reset();document.getElementById('workflow-id').value='';document.getElementById('editor-title').textContent='Create a flow';reset()});
})();
</script>
@endsection
