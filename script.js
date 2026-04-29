// ================================================================
// GymForge — DEMO MODE (No Backend — uses localStorage as JSON store)
// ================================================================
(function(){
"use strict";
const $=s=>document.querySelector(s),$$=s=>document.querySelectorAll(s);

// ---- Plan pricing & duration ----
const PLANS={Monthly:{price:1000,months:1},Quarterly:{price:2500,months:3},Yearly:{price:8000,months:12}};

// ---- State ----
let members=[], attendance={}, workouts={}, payments=[];
let deleteId=null, planChart=null, joinChart=null;
let memberFilter='all', searchQ='';

// ================================================================
// 1. LOCAL STORAGE (JSON data store)
// ================================================================
function save(){
  localStorage.setItem('gf_members',JSON.stringify(members));
  localStorage.setItem('gf_attendance',JSON.stringify(attendance));
  localStorage.setItem('gf_workouts',JSON.stringify(workouts));
  localStorage.setItem('gf_payments',JSON.stringify(payments));
}
function load(){
  try{members=JSON.parse(localStorage.getItem('gf_members'))||[];}catch{members=[];}
  try{attendance=JSON.parse(localStorage.getItem('gf_attendance'))||{};}catch{attendance={};}
  try{workouts=JSON.parse(localStorage.getItem('gf_workouts'))||{};}catch{workouts={};}
  try{payments=JSON.parse(localStorage.getItem('gf_payments'))||[];}catch{payments=[];}
}

// ================================================================
// 2. TOAST NOTIFICATIONS
// ================================================================
function toast(msg,type='ok'){
  const el=document.createElement('div');
  el.className='toast '+type;
  el.innerHTML=`<i class="fas fa-${type==='ok'?'check-circle':'exclamation-circle'}"></i><span>${msg}</span>`;
  $('#toastWrap').appendChild(el);
  setTimeout(()=>{el.classList.add('out');el.onanimationend=()=>el.remove();},2800);
}

// ================================================================
// 3. THEME TOGGLE
// ================================================================
function loadTheme(){
  const t=localStorage.getItem('gf_theme')||'dark';
  document.documentElement.setAttribute('data-theme',t);
  updateIcons(t);
}
function toggleTheme(){
  const c=document.documentElement.getAttribute('data-theme');
  const n=c==='dark'?'light':'dark';
  document.documentElement.setAttribute('data-theme',n);
  localStorage.setItem('gf_theme',n);
  updateIcons(n);
  // Re-render charts for new theme colors
  renderPlanChart();
  renderJoinChart();
}
function updateIcons(t){
  const cls=t==='dark'?'fas fa-moon':'fas fa-sun';
  const i=$('#themeIcon');if(i)i.className=cls;
  const m=$('#themeIconMob');if(m)m.className=cls;
}

// ================================================================
// 4. AUTH (Demo mode — simple password check, no PHP)
// ================================================================
function checkAuth(){
  const loggedIn=sessionStorage.getItem('gf_logged_in');
  if(loggedIn==='true'){showApp();loadAll();}
  else showLogin();
}
function showLogin(){$('#loginScreen').classList.remove('hidden');$('#appShell').classList.add('hidden');}
function showApp(){$('#loginScreen').classList.add('hidden');$('#appShell').classList.remove('hidden');}

function doLogin(e){
  e.preventDefault();
  const u=$('#loginUser').value.trim(),p=$('#loginPass').value;
  if(!u||!p){$('#loginErr').textContent='Fill all fields';return;}
  // Demo credentials
  if(u==='admin'&&p==='admin123'){
    sessionStorage.setItem('gf_logged_in','true');
    showApp();loadAll();
  }else{
    $('#loginErr').textContent='Invalid credentials. Use admin / admin123';
  }
}
function doLogout(){
  sessionStorage.removeItem('gf_logged_in');
  showLogin();
}

// ================================================================
// 5. TABS / NAVIGATION
// ================================================================
function switchTab(name){
  $$('.nav-btn').forEach(b=>b.classList.toggle('active',b.dataset.tab===name));
  $$('.tab-panel').forEach(p=>p.classList.toggle('active',p.id==='tab-'+name));
  closeSidebar();
  if(name==='attendance') renderAttendance();
  if(name==='payments') renderPayments();
  if(name==='workouts') renderWorkoutSelects();
}
function openSidebar(){$('#sidebar').classList.add('open');$('#sidebarOverlay').classList.add('active');}
function closeSidebar(){$('#sidebar').classList.remove('open');$('#sidebarOverlay').classList.remove('active');}

// ================================================================
// 6. UTILITY HELPERS
// ================================================================
function esc(s){const d=document.createElement('div');d.textContent=s;return d.innerHTML;}
function todayStr(){return new Date().toISOString().slice(0,10);}
function fmtDate(iso){return new Date(iso+'T00:00:00').toLocaleDateString('en-IN',{day:'numeric',month:'short',year:'numeric'});}
function fmtCurrency(n){return '₹'+n.toLocaleString('en-IN');}
function calcExpiry(joinDate,plan){
  const d=new Date(joinDate);
  d.setMonth(d.getMonth()+PLANS[plan].months);
  return d.toISOString().slice(0,10);
}
function isExpired(m){return m.expiry_date<todayStr();}
function daysLeft(m){return Math.ceil((new Date(m.expiry_date)-new Date(todayStr()))/86400000);}
function genId(){return Date.now().toString(36)+Math.random().toString(36).slice(2,6);}

// Modal helpers
window.closeModal=id=>{$('#'+id).classList.remove('active');};
window.exportCSV=type=>{
  let csv='',rows=[];
  if(type==='members'){
    csv='ID,Name,Age,Phone,Plan,Join Date,Expiry Date,Status\n';
    rows=members.map(m=>`${m.id},${m.name},${m.age},${m.phone},${m.plan},${m.join_date},${m.expiry_date},${isExpired(m)?'Expired':'Active'}`);
  }else if(type==='payments'){
    csv='Member,Amount,Date,Note\n';
    rows=payments.map(p=>{const m=members.find(x=>x.id===p.member_id);return `${m?m.name:'Unknown'},${p.amount},${p.payment_date},${p.note||''}`;});
  }
  csv+=rows.join('\n');
  const blob=new Blob([csv],{type:'text/csv'});
  const a=document.createElement('a');a.href=URL.createObjectURL(blob);
  a.download=`gym_${type}_${todayStr()}.csv`;a.click();
  toast('CSV exported!');
};

// ================================================================
// 7. DASHBOARD
// ================================================================
function renderDashboard(){
  const total=members.length;
  const active=members.filter(m=>!isExpired(m)).length;
  const expired=total-active;
  const revenue=payments.reduce((s,p)=>s+p.amount,0);

  $('#statTotal').textContent=total;
  $('#statActive').textContent=active;
  $('#statExpired').textContent=expired;
  $('#statRevenue').textContent=fmtCurrency(revenue);

  // Smart insights
  const msgs=[];
  const soonList=members.filter(m=>{const d=daysLeft(m);return d>=0&&d<=7;});
  if(soonList.length) msgs.push(`⚠️ ${soonList.length} membership(s) expiring within 7 days!`);
  // Most popular plan
  const planCounts={};members.forEach(m=>{planCounts[m.plan]=(planCounts[m.plan]||0)+1;});
  const top=Object.entries(planCounts).sort((a,b)=>b[1]-a[1])[0];
  if(top) msgs.push(`🏆 Most popular plan: ${top[0]} (${top[1]} members)`);
  if(expired>active&&total>0) msgs.push('📉 More expired than active — time for re-engagement!');
  else if(total>0&&expired===0) msgs.push('🎉 All memberships active — great retention!');
  if(revenue>0) msgs.push(`💰 Total revenue: ${fmtCurrency(revenue)}`);
  $('#insightMsg').textContent=msgs[0]||'Welcome to GymForge! Add members to unlock insights. 💪';

  // Expiring soon list
  const el=$('#expiringList'),em=$('#expiringEmpty');
  if(soonList.length){
    em.classList.add('hidden');
    el.innerHTML=soonList.sort((a,b)=>daysLeft(a)-daysLeft(b)).map(m=>{
      const d=daysLeft(m);
      return `<div class="mini-item"><span class="name">${esc(m.name)}</span><span class="days">${d<=0?'Expires today!':d+' day'+(d>1?'s':'')+' left'}</span></div>`;
    }).join('');
  }else{em.classList.remove('hidden');el.innerHTML='';}

  // Notifications
  updateNotif(soonList);

  // Charts
  renderPlanChart();
  renderJoinChart();
}

function updateNotif(list){
  const expiredList=members.filter(m=>isExpired(m));
  const all=[...list,...expiredList];
  const badge=$('#notifBadge'),body=$('#notifBody');
  if(!all.length){badge.classList.add('hidden');body.innerHTML='<p class="empty-msg">No alerts 🎉</p>';return;}
  badge.classList.remove('hidden');badge.textContent=all.length;
  body.innerHTML=all.map(m=>{
    if(isExpired(m)) return `<div class="notif-item">❌ <strong>${esc(m.name)}</strong>'s membership has expired.</div>`;
    const d=daysLeft(m);
    return `<div class="notif-item">⏳ <strong>${esc(m.name)}</strong> expires ${d<=0?'today':'in '+d+' day(s)'}.</div>`;
  }).join('');
}

function chartColor(){return document.documentElement.getAttribute('data-theme')==='dark'?'#7c8598':'#6b7280';}

function renderPlanChart(){
  const counts={Monthly:0,Quarterly:0,Yearly:0};
  members.forEach(m=>{if(counts[m.plan]!==undefined) counts[m.plan]++;});
  const hasData=Object.values(counts).some(v=>v>0);
  const emEl=$('#planEmpty'),bx=emEl.previousElementSibling;
  if(!hasData){emEl.classList.remove('hidden');bx.classList.add('hidden');if(planChart){planChart.destroy();planChart=null;}return;}
  emEl.classList.add('hidden');bx.classList.remove('hidden');
  const tc=chartColor();
  const cfg={labels:Object.keys(counts),datasets:[{data:Object.values(counts),backgroundColor:['#60a5fa','#39ff14','#fbbf24'],borderColor:['#2563eb','#16a34a','#d97706'],borderWidth:2,hoverOffset:8}]};
  if(planChart){planChart.data=cfg;planChart.options.plugins.legend.labels.color=tc;planChart.update();}
  else planChart=new Chart($('#planChart').getContext('2d'),{type:'doughnut',data:cfg,options:{responsive:true,maintainAspectRatio:true,cutout:'62%',plugins:{legend:{position:'bottom',labels:{color:tc,padding:18,font:{family:"'Inter'",size:12},usePointStyle:true}}}}});
}

function renderJoinChart(){
  const now=new Date(),labels=[],vals=[];
  for(let i=5;i>=0;i--){
    const d=new Date(now.getFullYear(),now.getMonth()-i,1);
    const key=d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0');
    labels.push(d.toLocaleDateString('en-IN',{month:'short',year:'2-digit'}));
    vals.push(members.filter(m=>m.join_date.startsWith(key)).length);
  }
  const hasData=vals.some(v=>v>0);
  const emEl=$('#joinEmpty'),bx=emEl.previousElementSibling;
  if(!hasData){emEl.classList.remove('hidden');bx.classList.add('hidden');if(joinChart){joinChart.destroy();joinChart=null;}return;}
  emEl.classList.add('hidden');bx.classList.remove('hidden');
  const tc=chartColor();
  const cfg={labels,datasets:[{label:'Joins',data:vals,backgroundColor:'rgba(57,255,20,.25)',borderColor:'#39ff14',borderWidth:2,borderRadius:6,barPercentage:.55}]};
  if(joinChart){joinChart.data=cfg;joinChart.update();}
  else joinChart=new Chart($('#joinChart').getContext('2d'),{type:'bar',data:cfg,options:{responsive:true,maintainAspectRatio:true,plugins:{legend:{display:false}},scales:{x:{ticks:{color:tc,font:{family:"'Inter'",size:11}},grid:{color:tc+'12'}},y:{ticks:{color:tc,font:{family:"'Inter'",size:11},stepSize:1},grid:{color:tc+'12'},beginAtZero:true}}}});
}

// ================================================================
// 8. MEMBERS
// ================================================================
function getVisibleMembers(){
  let list=members;
  if(memberFilter==='active') list=list.filter(m=>!isExpired(m));
  if(memberFilter==='expired') list=list.filter(m=>isExpired(m));
  if(searchQ){const q=searchQ.toLowerCase();list=list.filter(m=>m.name.toLowerCase().includes(q)||m.phone.includes(q));}
  return list;
}

function renderMembers(){
  const list=getVisibleMembers();
  const body=$('#memberBody'),em=$('#memberEmpty');
  if(!list.length){body.innerHTML='';em.classList.remove('hidden');return;}
  em.classList.add('hidden');
  body.innerHTML=list.map(m=>{
    const exp=isExpired(m);
    return `<tr>
      <td><strong>${esc(m.name)}</strong></td><td>${m.age}</td><td>${m.phone}</td><td>${m.plan}</td>
      <td>${fmtDate(m.join_date)}</td><td>${fmtDate(m.expiry_date)}</td>
      <td><span class="badge ${exp?'expired':'active'}">${exp?'Expired':'Active'}</span></td>
      <td><button class="action-btn" data-del="${m.id}" title="Delete"><i class="fas fa-trash-alt"></i></button></td>
    </tr>`;
  }).join('');
}

function addMember(e){
  e.preventDefault();
  $$('#memberForm .invalid').forEach(e=>e.classList.remove('invalid'));
  $$('#memberForm .err').forEach(e=>e.textContent='');
  const n=$('#mName'),a=$('#mAge'),ph=$('#mPhone'),p=$('#mPlan'),d=$('#mDate');
  let ok=true;
  if(!n.value.trim()){n.classList.add('invalid');$('#mNameErr').textContent='Name required';ok=false;}
  if(!a.value||+a.value<10||+a.value>99){a.classList.add('invalid');$('#mAgeErr').textContent='Enter 10-99';ok=false;}
  if(!ph.value.match(/^[0-9]{10}$/)){ph.classList.add('invalid');$('#mPhoneErr').textContent='10 digits required';ok=false;}
  if(!p.value){p.classList.add('invalid');$('#mPlanErr').textContent='Select a plan';ok=false;}
  if(!d.value){d.classList.add('invalid');$('#mDateErr').textContent='Select date';ok=false;}
  if(!ok) return;

  const member={
    id:genId(),name:n.value.trim(),age:+a.value,phone:ph.value.trim(),
    plan:p.value,join_date:d.value,expiry_date:calcExpiry(d.value,p.value)
  };
  members.push(member);

  // Auto-create initial payment
  payments.push({id:genId(),member_id:member.id,amount:PLANS[p.value].price,payment_date:d.value,note:`Initial ${p.value} membership fee`});

  save();closeModal('memberModal');$('#memberForm').reset();$('#mDate').value=todayStr();
  toast('Member added successfully!');
  refreshAll();
}

function deleteMember(){
  if(!deleteId) return;
  members=members.filter(m=>m.id!==deleteId);
  payments=payments.filter(p=>p.member_id!==deleteId);
  delete attendance[deleteId];
  delete workouts[deleteId];
  deleteId=null;closeModal('deleteModal');save();
  toast('Member deleted','err');
  refreshAll();
}

// ================================================================
// 9. ATTENDANCE
// ================================================================
function renderAttendance(){
  const activeMembers=members.filter(m=>!isExpired(m));
  const cl=$('#attendCheckList'),em=$('#attendEmpty'),btn=$('#saveAttBtn');
  if(!activeMembers.length){cl.innerHTML='';em.classList.remove('hidden');btn.classList.add('hidden');return;}
  em.classList.add('hidden');btn.classList.remove('hidden');
  const t=todayStr();
  cl.innerHTML=activeMembers.map(m=>{
    const checked=(attendance[m.id]||[]).includes(t);
    return `<div class="check-item"><input type="checkbox" id="att_${m.id}" data-mid="${m.id}" ${checked?'checked':''}><label for="att_${m.id}">${esc(m.name)}</label></div>`;
  }).join('');

  // Populate history select
  const sel=$('#attendMemberSel');
  sel.innerHTML='<option value="">Select member</option>'+members.map(m=>`<option value="${m.id}">${esc(m.name)}</option>`).join('');
  $('#attendHistory').innerHTML='';$('#attendStat').classList.add('hidden');
}

function saveAttendance(){
  const t=todayStr();
  $$('#attendCheckList input[type=checkbox]').forEach(cb=>{
    const id=cb.dataset.mid;
    if(!attendance[id]) attendance[id]=[];
    if(cb.checked&&!attendance[id].includes(t)) attendance[id].push(t);
    if(!cb.checked) attendance[id]=attendance[id].filter(d=>d!==t);
  });
  save();toast('Attendance saved!');
}

function showAttendHistory(mid){
  const hist=$('#attendHistory'),stat=$('#attendStat');
  if(!mid){hist.innerHTML='';stat.classList.add('hidden');return;}
  const days=(attendance[mid]||[]).sort().reverse();
  const member=members.find(m=>m.id===mid);
  if(!member) return;
  const joinDate=new Date(member.join_date);
  const totalDays=Math.max(1,Math.ceil((new Date()-joinDate)/86400000));
  const pct=Math.min(100,Math.round((days.length/totalDays)*100));

  if(!days.length) hist.innerHTML='<p class="empty-msg">No attendance recorded</p>';
  else hist.innerHTML=days.slice(0,30).map(d=>`<div class="history-item"><span class="dot p"></span><span>${fmtDate(d)} — Present</span></div>`).join('');

  stat.classList.remove('hidden');
  stat.innerHTML=`<i class="fas fa-chart-line"></i> Attendance: ${pct}% (${days.length} of ${totalDays} days)`;
}

// ================================================================
// 10. PAYMENTS
// ================================================================
function renderPayments(){
  // Populate member select
  const sel=$('#payMember');
  sel.innerHTML='<option value="">Select member</option>'+members.map(m=>`<option value="${m.id}">${esc(m.name)}</option>`).join('');

  const el=$('#paymentList'),em=$('#paymentEmpty');
  if(!payments.length){el.innerHTML='';em.classList.remove('hidden');return;}
  em.classList.add('hidden');
  el.innerHTML=payments.sort((a,b)=>b.payment_date.localeCompare(a.payment_date)).map(p=>{
    const m=members.find(x=>x.id===p.member_id);
    return `<div class="pay-item"><span class="pay-name">${m?esc(m.name):'Deleted'}</span><span class="pay-amt">${fmtCurrency(p.amount)}</span><span class="pay-date">${fmtDate(p.payment_date)}${p.note?' · '+esc(p.note):''}</span></div>`;
  }).join('');
}

function addPayment(e){
  e.preventDefault();
  const mid=$('#payMember').value,amt=$('#payAmount').value,dt=$('#payDate').value,note=$('#payNote').value.trim();
  if(!mid||!amt||+amt<=0||!dt){toast('Fill all required fields','err');return;}
  payments.push({id:genId(),member_id:mid,amount:+amt,payment_date:dt,note});
  save();$('#paymentForm').reset();$('#payDate').value=todayStr();
  toast('Payment recorded!');
  renderPayments();renderDashboard();
}

// ================================================================
// 11. WORKOUTS
// ================================================================
function renderWorkoutSelects(){
  const opts='<option value="">Select member</option>'+members.map(m=>`<option value="${m.id}">${esc(m.name)}</option>`).join('');
  $('#wkMember').innerHTML=opts;
  $('#wkViewMember').innerHTML=opts;
  $('#weeklyGrid').innerHTML='';$('#weeklyEmpty').classList.remove('hidden');
}

function assignWorkout(){
  const mid=$('#wkMember').value,day=$('#wkDay').value,plan=$('#wkPlan').value.trim();
  if(!mid){toast('Select a member','err');return;}
  if(!plan){toast('Enter exercises','err');return;}
  if(!workouts[mid]) workouts[mid]={};
  workouts[mid][day]=plan;
  save();toast(`Workout assigned for ${day}!`);$('#wkPlan').value='';
  if($('#wkViewMember').value===mid) showWeekly(mid);
}

function showWeekly(mid){
  const grid=$('#weeklyGrid'),em=$('#weeklyEmpty');
  if(!mid){grid.innerHTML='';em.classList.remove('hidden');return;}
  em.classList.add('hidden');
  const plan=workouts[mid]||{};
  const days=['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
  grid.innerHTML=days.map(d=>{
    const ex=plan[d];
    if(d==='Sunday'&&!ex) return `<div class="day-card"><h4>${d}</h4><p class="rest">Rest Day 🧘</p></div>`;
    return `<div class="day-card"><h4>${d}</h4><p>${ex?esc(ex):'<span class="rest">Not assigned</span>'}</p></div>`;
  }).join('');
}

// ================================================================
// 12. MASTER REFRESH
// ================================================================
function refreshAll(){renderDashboard();renderMembers();renderAttendance();renderPayments();renderWorkoutSelects();}
function loadAll(){load();refreshAll();}

// ================================================================
// 13. EVENT LISTENERS
// ================================================================
// Nav
$$('.nav-btn').forEach(b=>b.addEventListener('click',()=>switchTab(b.dataset.tab)));
$('#menuBtn').addEventListener('click',openSidebar);
$('#sidebarOverlay').addEventListener('click',closeSidebar);

// Theme
$('#themeToggle').addEventListener('click',toggleTheme);
$('#themeToggleMob').addEventListener('click',toggleTheme);

// Auth
$('#loginForm').addEventListener('submit',doLogin);
$('#logoutBtn').addEventListener('click',doLogout);

// Members
$('#addMemberBtn').addEventListener('click',()=>{$('#memberModal').classList.add('active');$('#mDate').value=todayStr();});
$('#memberForm').addEventListener('submit',addMember);
$('#memberBody').addEventListener('click',e=>{const b=e.target.closest('[data-del]');if(b){deleteId=b.dataset.del;$('#deleteModal').classList.add('active');}});
$('#delConfirmBtn').addEventListener('click',deleteMember);
$('#searchInput').addEventListener('input',e=>{searchQ=e.target.value.trim();renderMembers();});
$$('[data-mf]').forEach(b=>b.addEventListener('click',()=>{memberFilter=b.dataset.mf;$$('[data-mf]').forEach(p=>p.classList.toggle('active',p===b));renderMembers();}));

// Attendance
$('#saveAttBtn').addEventListener('click',saveAttendance);
$('#attendMemberSel').addEventListener('change',e=>showAttendHistory(e.target.value));

// Payments
$('#paymentForm').addEventListener('submit',addPayment);
$('#payDate').value=todayStr();

// Workouts
$('#assignWkBtn').addEventListener('click',assignWorkout);
$('#wkViewMember').addEventListener('change',e=>showWeekly(e.target.value));

// Notifications
$('#notifBell').addEventListener('click',()=>$('#notifPopup').classList.toggle('active'));

// Modal overlays
$$('.modal-overlay').forEach(m=>m.addEventListener('click',e=>{if(e.target===m) m.classList.remove('active');}));

// Clear form errors
$$('#memberForm input,#memberForm select').forEach(el=>{
  el.addEventListener('input',()=>{el.classList.remove('invalid');const err=el.parentElement.querySelector('.err');if(err)err.textContent='';});
});

// ================================================================
// 14. INIT
// ================================================================
loadTheme();
checkAuth();

})();
