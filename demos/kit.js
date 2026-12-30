var D=(function(){
  var cfg=null, DB={}, route=null;
  function $(s,r){return (r||document).querySelector(s);}
  function $$(s){return Array.prototype.slice.call(document.querySelectorAll(s));}
  function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}
  function num(n){n=Number(n)||0;return n.toLocaleString('en-PK');}
  function money(n){return 'Rs '+num(n);}
  function today(){return new Date().toISOString().slice(0,10);}
  function addDays(d,n){var x=new Date(d||today());x.setDate(x.getDate()+n);return x.toISOString().slice(0,10);}
  function uid(p){return (p||'x')+Date.now().toString(36)+Math.random().toString(36).slice(2,5);}
  function badge(cls,txt){return '<span class="badge '+cls+'">'+esc(txt)+'</span>';}
  function kpi(cls,l,v,d){return '<div class="kpi '+cls+'"><div class="l">'+esc(l)+'</div><div class="v">'+v+'</div>'+(d?'<div class="d">'+esc(d)+'</div>':'')+'</div>';}
  function barRow(l,v,max,col,disp){var w=max?Math.round(v/max*100):0;return '<div class="bar-row"><span>'+esc(l)+'</span><span class="bar"><i style="width:'+w+'%;background:'+col+'"></i></span><span class="num">'+(disp==null?v:disp)+'</span></div>';}
  function toast(m){var t=$('#toast');if(!t)return;t.textContent=m;t.classList.add('on');clearTimeout(toast._t);toast._t=setTimeout(function(){t.classList.remove('on');},2000);}
  function save(){try{localStorage.setItem(cfg.key,JSON.stringify(DB));}catch(e){}}
  function load(){try{var r=localStorage.getItem(cfg.key);if(r)return JSON.parse(r);}catch(e){}return null;}
  function coll(c){return DB[c]||(DB[c]=[]);}
  function find(c,id){return coll(c).filter(function(x){return x.id===id;})[0];}
  function upsert(c,rec){var a=coll(c),i=a.map(function(x){return x.id;}).indexOf(rec.id);if(i>-1)a[i]=rec;else a.push(rec);save();render();}
  function remove(c,id){var a=coll(c),i=a.map(function(x){return x.id;}).indexOf(id);if(i>-1)a.splice(i,1);save();render();}
  function openModal(html){var bg=document.createElement('div');bg.className='modal-bg';bg.innerHTML='<div class="modal">'+html+'</div>';bg.addEventListener('click',function(e){if(e.target===bg)bg.remove();});document.body.appendChild(bg);var c=bg.querySelector('[data-close]');if(c)c.addEventListener('click',function(){bg.remove();});return bg;}
  function field(label,id,val,type,ph){return '<div class="fld"><label>'+esc(label)+'</label><input id="'+id+'" type="'+(type||'text')+'" value="'+esc(val==null?'':val)+'" placeholder="'+esc(ph||'')+'"></div>';}
  function textField(label,id,val,ph){return '<div class="fld full"><label>'+esc(label)+'</label><textarea id="'+id+'" placeholder="'+esc(ph||'')+'">'+esc(val||'')+'</textarea></div>';}
  function selField(label,id,val,opts){var o=opts.map(function(x){return '<option '+(x===val?'selected':'')+'>'+esc(x)+'</option>';}).join('');return '<div class="fld"><label>'+esc(label)+'</label><select id="'+id+'">'+o+'</select></div>';}
  function val(bg,id){var e=bg.querySelector('#'+id);return e?e.value:'';}
  function toolbar(btnLabel,act){return '<div class="toolbar"><div class="search"><input id="search" placeholder="Search..."></div>'+(btnLabel?'<button class="btn btn-pri btn-sm" data-act="'+act+'">+ '+esc(btnLabel)+'</button>':'')+'</div>';}
  function go(k){route=k;$$('.tabs button').forEach(function(b){b.classList.toggle('on',b.getAttribute('data-k')===k);});render();}
  function render(){
    var body=$('#body');if(!body)return;
    body.innerHTML=cfg.views[route]?cfg.views[route](DB):'';
    $$('#body [data-act]').forEach(function(b){b.addEventListener('click',function(){var fn=cfg.actions&&cfg.actions[b.getAttribute('data-act')];if(fn)fn(b.getAttribute('data-id'));});});
    var s=$('#body #search');if(s)s.addEventListener('input',function(){var q=s.value.toLowerCase();$$('#body tbody tr').forEach(function(tr){tr.style.display=tr.textContent.toLowerCase().indexOf(q)!==-1?'':'none';});});
  }
  function boot(c){
    cfg=c;DB=load()||JSON.parse(JSON.stringify(c.seed));
    document.title='4M '+c.code+' Demo';
    var nav=c.nav.map(function(n){return '<button data-k="'+n.k+'">'+esc(n.label)+'</button>';}).join('');
    var embed=/[?&]embed=1/.test(location.search);
    var shell;
    if(embed){
      shell='<div class="wrap embed"><div class="sysname"><span class="code">'+esc(c.code)+'</span><h1>'+esc(c.name)+'</h1></div><p class="hint" style="margin:2px 0 0">'+esc(c.sub)+' — sample data. <a href="#" id="reset" style="color:var(--machine);font-weight:700">Reset</a></p><div class="tabs">'+nav+'</div><div id="body"></div></div><div class="toast" id="toast"></div>';
    } else {
      shell='<div class="stripe"><span></span><span></span><span></span><span></span></div>'
      +'<div class="top"><div class="in"><a class="brand" href="/#digital"><span class="logo"><span></span><span></span><span></span><span></span></span><div class="nm">4M<small>CONSULTANTS</small></div></a>'
      +'<div style="display:flex;align-items:center;gap:10px"><span class="demo-badge">Live demo</span><a class="btn btn-ghost btn-sm" href="/#demo">Book a demo</a><a class="btn btn-wa btn-sm" href="https://wa.me/923399118855" target="_blank" rel="noopener">WhatsApp</a></div></div></div>'
      +'<div class="wrap"><div class="sysname"><span class="code">'+esc(c.code)+'</span><h1>'+esc(c.name)+'</h1></div><p class="hint" style="margin-top:4px">'+esc(c.sub)+' — sample data, try adding and updating records. <a href="#" id="reset" style="color:var(--machine);font-weight:700">Reset demo</a></p>'
      +'<div class="tabs">'+nav+'</div><div id="body"></div></div>'
      +'<div class="foot"><span>4M Consultants — '+esc(c.code)+' demo. Figures are illustrative.</span><a href="/#digital" style="color:var(--machine);font-weight:700">← All systems</a></div>'
      +'<div class="toast" id="toast"></div>';
    }
    var root=document.getElementById('approot'); if(!root){root=document.createElement('div');root.id='approot';document.body.appendChild(root);}
    root.innerHTML=shell;
    $$('.tabs button').forEach(function(b){b.addEventListener('click',function(){go(b.getAttribute('data-k'));});});
    var rs=$('#reset'); if(rs) rs.addEventListener('click',function(e){e.preventDefault();if(confirm('Reset this demo to its sample data?')){DB=JSON.parse(JSON.stringify(c.seed));save();render();toast('Demo reset');}});
    go(c.nav[0].k);
  }
  return {boot:boot,esc:esc,num:num,money:money,today:today,addDays:addDays,uid:uid,badge:badge,kpi:kpi,barRow:barRow,toast:toast,
    upsert:upsert,remove:remove,find:find,coll:coll,openModal:openModal,field:field,textField:textField,selField:selField,selFld:selField,val:val,toolbar:toolbar,go:go,render:render,DB:function(){return DB;}};
})();
