//  Structured data
// Dish: {id,name,price,cat,allergens[],traces[],ingredients[],note,updated(ISO)}
const ALLERGENS=["nuts","dairy","gluten","egg","shellfish","sesame","fish"];
const STALE=30;

//  Data layer talks to the PHP server with fetch
async function request(method, body) {
  const res = await fetch("api/dishes.php", {
    method,
    headers: { "Content-Type": "application/json" },
    body: body ? JSON.stringify(body) : undefined
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || "Request failed (" + res.status + ")");
  return data;
}
const api = {
  async list()     { return (await request("GET")).dishes; },
  async save(d)    { throw new Error("Saving is not connected yet."); },
  async remove(id) { throw new Error("Deleting is not connected yet."); }
};

let dishes=[];
const $=id=>document.getElementById(id);
const rs=n=>"Rs "+Math.round(n).toLocaleString("en-PK");
const esc=s=>String(s).replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const split=s=>s.split(",").map(x=>x.trim().toLowerCase()).filter(Boolean);
const days=iso=>Math.floor((Date.now()-new Date(iso))/864e5);
const when=n=>n<=0?"today":n===1?"yesterday":n+" days ago";
const old=d=>days(d.updated)>STALE;
const chips=(el,name,sel=[])=>el.innerHTML=ALLERGENS.map(a=>`<label class="chip"><input type="checkbox" name="${name}" value="${a}"${sel.includes(a)?" checked":""}> ${a}</label>`).join("");
const picked=name=>[...document.querySelectorAll(`input[name=${name}]:checked`)].map(c=>c.value);
const tags=a=>a.length?a.map(x=>`<span class="tag">${x}</span>`).join(""):'<span class="meta">none</span>';

//  Overviewwing stats
function renderStats(){
 const s=[["Dishes on menu",dishes.length,""],["Need review (over "+STALE+" days)",dishes.filter(old).length,dishes.some(old)?"warn":""],
  ["With cross-contact notes",dishes.filter(d=>d.note).length,""],["Allergen-free dishes",dishes.filter(d=>!d.allergens.length).length,""]];
 $("stats").innerHTML=s.map(x=>`<article class="stat ${x[2]}"><p class="num">${x[1]}</p><p>${x[0]}</p></article>`).join("");
}

//  Guest lookup
function lookup(){
 const avoid=picked("la"),other=split($("lkOther").value);
 if(!avoid.length&&!other.length){$("lkOut").innerHTML='<p class="empty">Tick what the guest avoids to see which dishes to offer.</p>';return}
 const hit=d=>d.allergens.some(a=>avoid.includes(a))||other.some(o=>d.ingredients.some(i=>i.includes(o)));
 const no=dishes.filter(hit),ask=dishes.filter(d=>!hit(d)&&d.traces.some(a=>avoid.includes(a))),ok=dishes.filter(d=>!hit(d)&&!ask.includes(d));
 const list=(t,cls,a,note)=>`<div class="res ${cls}"><h3>${t} (${a.length})</h3>${a.length?`<ul>${a.map(d=>`<li>${esc(d.name)}${note?` <span class="meta">${esc(note(d))}</span>`:""}</li>`).join("")}</ul>`:'<p class="meta">None.</p>'}</div>`;
 $("lkOut").innerHTML=list("Can offer","ok",ok)+list("Ask the chef first (traces)","ask",ask,d=>"traces: "+d.traces.filter(a=>avoid.includes(a)).join(", "))+list("Do not offer","no",no);
}

// Menu table to search, filter, sort
function renderMenu(){
 const q=$("search").value.trim().toLowerCase(),cat=$("cat").value,has=$("has").value,free=$("free").value,st=$("state").value,s=$("sort").value;
 const list=dishes.filter(d=>(!q||d.name.toLowerCase().includes(q)||d.ingredients.some(i=>i.includes(q)))&&(!cat||d.cat===cat)
  &&(!has||d.allergens.includes(has))&&(!free||!d.allergens.includes(free))&&(st===""||(st==="old"?old(d):!!d.note)));
 list.sort((a,b)=>s==="low"?a.price-b.price:s==="high"?b.price-a.price:s==="old"?new Date(a.updated)-new Date(b.updated):a.name.localeCompare(b.name));
 $("rows").innerHTML=list.map(d=>`<tr class="${old(d)?"stale":""}">
  <th scope="row" data-label="Dish">${esc(d.name)}<br><span class="meta">${esc(d.cat)} · ${esc(d.ingredients.join(", "))}</span>${d.note?`<br><span class="cross">${esc(d.note)}</span>`:""}</th>
  <td data-label="Price">${rs(d.price)}</td><td data-label="Contains">${tags(d.allergens)}</td><td data-label="Traces">${tags(d.traces)}</td>
  <td data-label="Updated">${when(days(d.updated))}<br>${old(d)?'<span class="flag">Needs review</span>':'<span class="meta">Up to date</span>'}</td>
  <td data-label="Actions" class="actions"><button type="button" class="ghost" data-act="edit" data-id="${d.id}" aria-label="Edit ${esc(d.name)}">Edit</button>
  <button type="button" class="ghost" data-act="ok" data-id="${d.id}" aria-label="Mark ${esc(d.name)} as reviewed">Mark reviewed</button>
  <button type="button" class="ghost" data-act="del" data-id="${d.id}" aria-label="Delete ${esc(d.name)}">Delete</button></td></tr>`).join("");
 $("status").textContent=list.length?`Showing ${list.length} of ${dishes.length} dishes.`:(dishes.length?"No dishes match these filters. Clear a filter or the search box.":"The menu is empty. Click Add dish to start.");
 const cur=[["cat",[...new Set(dishes.map(d=>d.cat))],"All"],["has",ALLERGENS,"Any allergen"],["free",ALLERGENS,"No filter"]];
 cur.forEach(([id,opts,first])=>{const el=$(id),v=el.value;el.innerHTML=`<option value="">${first}</option>`+opts.map(o=>`<option${o===v?" selected":""}>${o}</option>`).join("")});
}
function renderRecent(){
 const r=[...dishes].sort((a,b)=>new Date(b.updated)-new Date(a.updated)).slice(0,5);
 $("recentList").innerHTML=r.length?r.map(d=>`<li><strong>${esc(d.name)}</strong> <span class="meta">${new Date(d.updated).toLocaleString()}</span></li>`).join(""):'<li class="empty">No changes yet.</li>';
}
const renderAll=()=>{renderStats();lookup();renderMenu();renderRecent()};

//  Loading from the server: loading, success, empty and error states
async function load() {
  $("status").textContent = "Loading menu…";
  try {
    dishes = await api.list();
    renderAll();   // renderMenusets the "Showing N of N" or empty message
  } catch (err) {
    dishes = [];
    renderAll();
    $("status").textContent = "Could not load the menu: " + err.message;
  }
}

//  Events
$("toolbar").addEventListener("input",renderMenu);
$("lookup").addEventListener("input",lookup);
$("rows").addEventListener("click",async e=>{
 const b=e.target.closest("button[data-act]");if(!b)return;
 const d=dishes.find(x=>x.id===+b.dataset.id);
 if(b.dataset.act==="edit")openEditor(d);
 if(b.dataset.act==="ok"){
  try{await api.save(d);await load();$("status").textContent=d.name+" marked as reviewed. Timestamp updated."}
  catch(err){$("status").textContent="Could not mark as reviewed: "+err.message}
 }
 if(b.dataset.act==="del"&&confirm(`Delete ${d.name} from the menu?`)){
  try{await api.remove(d.id);await load();$("status").textContent=d.name+" deleted."}
  catch(err){$("status").textContent="Could not delete: "+err.message}
 }
});
$("csv").addEventListener("click",()=>{
 if(!dishes.length){$("status").textContent="Nothing to export. The menu is empty.";return}
 const q=s=>`"${String(s).replace(/"/g,'""')}"`;
 const rows=[["Name","Category","Price","Contains","Traces","Ingredients","Note","Updated"],...dishes.map(d=>[d.name,d.cat,d.price,d.allergens.join("; "),d.traces.join("; "),d.ingredients.join("; "),d.note,d.updated])];
 const a=document.createElement("a");a.href=URL.createObjectURL(new Blob([rows.map(r=>r.map(q).join(",")).join("\n")],{type:"text/csv"}));
 a.download="menu.csv";a.click();URL.revokeObjectURL(a.href);
});

//  Adding / edit dish
function openEditor(d){
 $("editForm").reset();$("eMsg").textContent="";$("eTitle").textContent=d?"Edit "+d.name:"Add dish";$("eId").value=d?d.id:"";
 if(d){$("eName").value=d.name;$("ePrice").value=d.price;$("eCat").value=d.cat;$("eIng").value=d.ingredients.join(", ");$("eNote").value=d.note}
 chips($("eAll"),"ea",d?d.allergens:[]);chips($("eTr"),"et",d?d.traces:[]);$("editor").showModal();$("eName").focus();
}
$("addDish").addEventListener("click",()=>openEditor());
$("eCancel").addEventListener("click",()=>$("editor").close());
$("editForm").addEventListener("submit",async e=>{e.preventDefault();
 const id=+$("eId").value||null,name=$("eName").value.trim(),ings=split($("eIng").value),all=picked("ea");
 $("eName").setCustomValidity(dishes.some(d=>d.name.toLowerCase()===name.toLowerCase()&&d.id!==id)?"A dish with this name already exists.":"");
 $("eIng").setCustomValidity(ings.length?"":"Add at least one ingredient.");
 if(!e.target.checkValidity()){const bad=e.target.querySelector(":invalid");$("eMsg").textContent=bad.validationMessage;bad.focus();return}
 const tr=picked("et").filter(a=>!all.includes(a));
 try{
  await api.save({id,name,price:+$("ePrice").value,cat:$("eCat").value,allergens:all,traces:tr,ingredients:ings,note:$("eNote").value.trim()});
  $("editor").close();await load();$("status").textContent=name+" saved. Timestamp updated.";
 }catch(err){$("eMsg").textContent=err.message}
});

// Counting the overview numbers up from 0 once on page load
function countUp(){
 if(matchMedia("(prefers-reduced-motion:reduce)").matches)return;
 document.querySelectorAll(".num").forEach(el=>{const to=+el.textContent,t0=performance.now();
  (function f(t){const p=Math.min((t-t0)/700,1);el.textContent=Math.round(to*(1-Math.pow(1-p,3)));if(p<1)requestAnimationFrame(f)})(t0)});
}

// Startingg: build the allergen chips, then load the menu from the server
(async()=>{chips($("lkChips"),"la");await load();countUp()})();