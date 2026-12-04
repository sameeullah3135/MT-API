<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Panel — MikroTik Control Panel</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
/* Standalone Admin Panel — same Aurora theme as MT-API:
   colourful gradients, 3D cards, compact, responsive. */
:root{
  --ink:#1e293b; --muted:#64748b; --line:#e6e9f2;
  --brand:#6366f1; --violet:#8b5cf6; --cyan:#06b6d4; --teal:#009688;
  --grad:linear-gradient(135deg,#6366f1 0%,#8b5cf6 48%,#06b6d4 100%);
  --grad-head:linear-gradient(90deg,#4f46e5,#7c3aed 55%,#0891b2);
  --shadow:0 1px 2px rgba(15,23,42,.06),0 10px 24px rgba(15,23,42,.10),inset 0 1px 0 #fff;
  --shadow-lg:0 2px 6px rgba(15,23,42,.08),0 18px 38px rgba(15,23,42,.16),inset 0 1px 0 #fff;
  --r:16px;
}
*{box-sizing:border-box}
html{-webkit-tap-highlight-color:transparent}
body{margin:0;font-family:Inter,system-ui,Arial,Helvetica,sans-serif;color:var(--ink);min-height:100vh;background:linear-gradient(135deg,#e0e7ff 0%,#fdf2f8 45%,#ecfeff 100%);background-attachment:fixed;font-size:14px}
button{font:inherit;cursor:pointer}
.hidden{display:none!important}
.muted{color:var(--muted);font-size:13px}
/* LOGIN — colourful animated gradient */
.login-col{min-height:100vh;display:flex;flex-direction:column;justify-content:center;align-items:center;padding:24px 14px;background:linear-gradient(120deg,#6366f1,#8b5cf6,#ec4899,#f59e0b);background-size:300% 300%;animation:bgShift 16s ease infinite}
@keyframes bgShift{0%,100%{background-position:0% 50%}50%{background-position:100% 50%}}
.login-col .brand{background:#fff;border-radius:14px;padding:10px 16px;margin-bottom:18px;box-shadow:0 14px 34px rgba(0,0,0,.25)}
.login-col .brand img{display:block;width:220px;max-width:70vw;height:auto}
#loginCard{max-width:395px;width:100%;background:rgba(255,255,255,.97);border:1px solid rgba(255,255,255,.7);border-radius:18px;padding:26px 22px 20px;box-shadow:0 20px 50px rgba(0,0,0,.28)}
#loginCard label{display:block;font-size:13px;font-weight:600;color:#1e293b;margin:0 0 6px}
#loginCard .field{margin-bottom:14px}
#loginCard .field input{width:100%;height:44px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;color:var(--ink);padding:0 12px;font:inherit;font-size:14px;outline:none;transition:border-color .15s,box-shadow .15s}
#loginCard .field input:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(99,102,241,.18)}
.btn-primary{width:100%;height:44px;border:0;border-radius:10px;background:linear-gradient(135deg,#ec4899,#8b5cf6 55%,#6366f1);color:#fff;font-weight:700;font-size:15px;box-shadow:0 8px 20px rgba(139,92,246,.4);transition:transform .15s,box-shadow .15s}
.btn-primary:hover{transform:translateY(-1px);box-shadow:0 12px 26px rgba(139,92,246,.5)}
#loginErr{color:#dc2626;font-size:13px;font-weight:600;margin:0 0 10px}
/* APP SHELL */
.sidebar{position:fixed;left:0;top:0;bottom:0;width:240px;background:linear-gradient(180deg,#1e1b4b 0%,#312e81 45%,#155e75 100%);color:#fff;z-index:40;padding:14px 10px;overflow:auto;box-shadow:6px 0 24px rgba(15,23,42,.18)}
.sidebar .sbrand{text-align:center;padding:8px 0 14px;border-bottom:1px solid rgba(255,255,255,.14)}
.sidebar .sbrand img{width:180px;max-width:90%;height:auto;background:#fff;border-radius:10px;padding:6px 10px}
.sidebar .sbrand small{display:block;font-size:10px;letter-spacing:.18em;color:#c7d2fe;margin-top:8px}
.menu{width:100%;display:flex;gap:10px;align-items:center;padding:10px 12px;border:0;background:transparent;color:#e0e7ff;font-size:14px;text-align:left;border-radius:10px;margin-bottom:2px;text-decoration:none;transition:background .15s,transform .15s}
.menu:hover{background:rgba(255,255,255,.12);color:#fff;transform:translateX(2px)}
.menu.active{background:linear-gradient(90deg,#6366f1,#06b6d4);color:#fff;font-weight:700;box-shadow:0 6px 16px rgba(99,102,241,.45)}
.main{margin-left:240px;padding:16px;min-height:100vh}
.crumb{font-size:12px;color:var(--muted);margin:2px 0 12px}
.panel{background:#fff;border:1px solid var(--line);border-radius:var(--r);margin-bottom:14px;overflow:hidden;box-shadow:var(--shadow)}
.panel-head{background:var(--grad-head);color:#fff;padding:9px 14px;font-weight:700;font-size:13px;display:flex;align-items:center;gap:10px}
.panel-head .spacer{flex:1}
.panel-body{padding:12px 14px}
.badge{display:inline-block;padding:3px 9px;border-radius:99px;font-size:12px;font-weight:700}
.badge.green{background:#dcfce7;color:#15803d}.badge.orange{background:#ffedd5;color:#c2410c}.badge.grey{background:#f1f5f9;color:#64748b}
.btn-teal{height:36px;padding:0 14px;border:0;border-radius:10px;background:linear-gradient(135deg,#0d9488,#06b6d4);color:#fff;font-weight:600;font-size:13px;box-shadow:0 4px 12px rgba(13,148,136,.35);transition:transform .15s,box-shadow .15s}
.btn-teal:hover{transform:translateY(-1px);box-shadow:0 8px 18px rgba(13,148,136,.45)}
.btn-white{height:36px;padding:0 14px;border:1px solid var(--line);border-radius:10px;background:#fff;color:var(--ink);font-weight:600;font-size:13px;box-shadow:0 2px 6px rgba(15,23,42,.06);transition:transform .15s,box-shadow .15s}
.btn-white:hover{transform:translateY(-1px);border-color:#a5b4fc}
.btn-blue{height:32px;padding:0 12px;border:0;border-radius:10px;background:linear-gradient(135deg,#6366f1,#2563eb);color:#fff;font-weight:600;font-size:13px;box-shadow:0 4px 12px rgba(99,102,241,.35);transition:transform .15s,box-shadow .15s}
.btn-blue:hover{transform:translateY(-1px)}
.btn-danger{height:32px;padding:0 12px;border:0;border-radius:10px;background:linear-gradient(135deg,#f43f5e,#dc2626);color:#fff;font-weight:600;font-size:13px;box-shadow:0 4px 12px rgba(220,38,38,.35);transition:transform .15s,box-shadow .15s}
.btn-danger:hover{transform:translateY(-1px)}
select,input{height:38px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;color:var(--ink);padding:0 10px;font:inherit;font-size:14px;outline:none;transition:border-color .15s,box-shadow .15s}
select:focus,input:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(99,102,241,.18)}
.row{display:flex;gap:8px;align-items:center;padding:8px 0;border-bottom:1px solid #eef2f7;flex-wrap:wrap}
.row b{flex:1;min-width:120px}
/* MikroTiks by User — one main card per user, small router cards inside. */
.user-card{border:1px solid var(--line);border-radius:12px;margin-bottom:12px;overflow:hidden;background:#fff}
.user-card-head{display:flex;gap:8px;align-items:center;padding:9px 12px;background:#f8fafc;border-bottom:1px solid var(--line);flex-wrap:wrap}
.user-card-head b{font-size:15px}
.mt-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:10px;padding:12px}
.mt-card{border:1px solid var(--line);border-radius:12px;padding:10px;background:#fff;box-shadow:0 1px 4px rgba(15,23,42,.06)}
.mt-card .ph{height:64px;display:grid;place-items:center;background:#fff;border-radius:8px;margin-bottom:8px}
.mt-card .ph img{max-width:100%;max-height:64px;object-fit:contain}
.mt-card .nm{font-weight:700;font-size:14px}
.mt-card .sub{font-size:12px;color:var(--muted);margin:2px 0 8px}
.mt-card .acts{display:flex;gap:6px;flex-wrap:wrap;align-items:center}
#msg{display:none;padding:12px 14px;border-radius:12px;font-weight:600;font-size:13px;margin-bottom:14px;background:#fff;border:1px solid var(--line);box-shadow:var(--shadow)}
#msg.ok{display:block;border-color:#22c55e;background:#f0fdf4}#msg.err{display:block;border-color:#ef4444;background:#fef2f2}
.modal{position:fixed;inset:0;background:rgba(15,23,42,.55);-webkit-backdrop-filter:blur(3px);backdrop-filter:blur(3px);display:none;align-items:center;justify-content:center;padding:16px;z-index:60}
.modal.open{display:flex}.modal .panel{width:100%;max-width:420px;box-shadow:var(--shadow-lg)}
.modal form{display:flex;flex-direction:column;gap:10px;padding:14px}
.modal form input,.modal form select{width:100%}
@media(max-width:900px){.sidebar{position:static;width:100%;box-shadow:none}.main{margin-left:0;padding:12px}}
@media(max-width:640px){
  .main{padding:10px}
  .panel{border-radius:14px;margin-bottom:12px}
  .panel-head{padding:8px 12px;font-size:13px}
  .panel-body{padding:12px}
  .row b{min-width:100px}
  .modal .panel{max-width:100%}
}
</style>
</head>
<body>

<!-- LOGIN -->
<div id="loginView" class="login-col hidden">
  <div class="brand"><img src="logo.png" alt="Future Networks Academy"></div>
  <div id="loginCard">
    <p id="loginErr" class="hidden"></p>
    <form id="loginForm">
      <label>Username</label>
      <div class="field"><input id="loginUser" autocomplete="username" required></div>
      <label>Password</label>
      <div class="field"><input id="loginPass" type="password" autocomplete="current-password" required></div>
      <button class="btn-primary" type="submit">Login</button>
    </form>
  </div>
</div>

<!-- ADMIN PANEL -->
<div id="appView" class="hidden">
  <aside class="sidebar">
    <div class="sbrand"><img src="logo.png" alt="Future Networks Academy"><small>MIKROTIK CONTROL PANEL</small></div>
    <a class="menu" href="index.php">🏠 Back to Panel</a>
    <button class="menu active">🛡 Admin Panel</button>
    <button class="menu" id="signOutBtn">🚪 Sign Out</button>
  </aside>
  <main class="main">
    <div class="crumb">Admin Panel / <span id="adminName"></span></div>
    <div id="msg"></div>

    <div class="panel"><div class="panel-head">⏳ Pending Approvals <span class="spacer"></span><span id="pendingCount"></span></div>
      <div class="panel-body" id="pendingList"><p class="muted">Loading…</p></div></div>

    <div class="panel"><div class="panel-head">👥 Users</div>
      <div class="panel-body">
        <form id="addUserForm" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">
          <input id="newUser" placeholder="New username" required autocapitalize="off" style="flex:1;min-width:140px">
          <input id="newEmail" type="email" placeholder="Email (for password reset)" autocapitalize="off" style="flex:1;min-width:160px">
          <input id="newTelegram" placeholder="Telegram @username (optional)" autocapitalize="off" style="flex:1;min-width:160px">
          <input id="newPass" type="password" placeholder="Password" required style="flex:1;min-width:140px">
          <button class="btn-teal">+ Add User</button>
        </form>
        <div id="userList"><p class="muted">Loading…</p></div>
      </div></div>

    <div class="panel"><div class="panel-head">👥 MikroTiks by User <span class="spacer"></span><span class="muted" style="color:#cbd5e1;font-weight:400">who has routers, who has none</span></div>
      <div class="panel-body" id="mtByUser"><p class="muted">Loading…</p></div></div>

    <div class="panel"><div class="panel-head">📡 All MikroTiks <span class="spacer"></span><span class="muted" style="color:#cbd5e1;font-weight:400">every user's routers</span></div>
      <div class="panel-body">
        <input id="mtSearch" placeholder="🔍 Search MikroTiks — name, host or owner…" style="width:100%;margin-bottom:10px">
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px">
          <label style="display:flex;gap:6px;align-items:center;font-size:14px"><input type="checkbox" id="mtSelectAll" style="height:18px;width:18px"> Select all</label>
          <select id="mtBulkUser"><option value="">Assign selected to…</option></select>
          <button class="btn-teal" id="mtBulkAssign">Assign selected</button>
          <span class="muted" id="mtBulkCount"></span>
        </div>
        <div id="mtList"><p class="muted">Loading…</p></div>
      <div class="panel"><div class="panel-head">➕ Add MikroTik for a User</div>
      <div class="panel-body">
        <form id="addMtForm" style="display:flex;flex-direction:column;gap:10px">
          <select id="addMtOwner" required><option value="">Owner — choose a user…</option></select>
          <input id="addMtName" placeholder="Name — e.g. AL-Quoz" required>
          <input id="addMtHost" placeholder="IP / DNS host" required autocapitalize="off">
          <input id="addMtPort" type="number" value="8728" required>
          <input id="addMtUser" placeholder="API user" value="api" required autocapitalize="off">
          <input id="addMtPass" type="password" placeholder="Password" required>
          <input id="addMtHotspot" placeholder="Hotspot name on vouchers — e.g. 5G-INTERNET" autocapitalize="off">
          <button type="button" class="btn-white" id="addMtLoadIf">↻ Load interface names from this MikroTik</button>
          <input id="addMtWan" list="addMtIfList" placeholder="WAN port — type the exact name, e.g. ether1" autocapitalize="off">
          <input id="addMtWan2" list="addMtIfList" placeholder="WAN 2 port — optional" autocapitalize="off">
          <input id="addMtLan" list="addMtIfList" placeholder="LAN port — type the exact name, e.g. bridge" autocapitalize="off">
          <datalist id="addMtIfList"></datalist>
          <button class="btn-teal" style="align-self:flex-start">+ Add MikroTik</button>
        </form>
      </div></div>

    </div></div>
  </main>
</div>

<!-- EDIT USER MODAL -->
<div class="modal" id="editUserModal"><div class="panel"><div class="panel-head">Edit User</div>
  <form id="editUserForm">
    <input id="euName" placeholder="Username" required autocapitalize="off">
    <input id="euEmail" type="email" placeholder="Email — for password reset" autocapitalize="off">
    <input id="euTelegram" placeholder="Telegram @username — changing it unlinks Telegram" autocapitalize="off">
    <input id="euPass" type="password" placeholder="New password — leave blank to keep">
    <label style="display:flex;gap:8px;align-items:center;font-size:14px"><input type="checkbox" id="euAdmin" style="height:18px;width:18px"> Admin</label>
    <div style="display:flex;gap:8px;justify-content:flex-end">
      <button type="button" class="btn-white" id="euCancel">Cancel</button>
      <button class="btn-teal">Save</button>
    </div>
  </form>
</div></div>

<!-- EDIT MIKROTIK MODAL -->
<div class="modal" id="editModal"><div class="panel"><div class="panel-head">Edit MikroTik</div>
  <form id="editForm">
    <input id="mtName" placeholder="Name — e.g. AL-Quoz" required>
    <input id="mtHotspot" placeholder="Hotspot name on vouchers — e.g. 5G-INTERNET" autocapitalize="off">
    <input id="mtHost" placeholder="IP / DNS host" required autocapitalize="off">
    <input id="mtPort" type="number" value="8728" required>
    <input id="mtUser" placeholder="API user" required autocapitalize="off">
    <input id="mtPass" type="password" placeholder="Password (leave blank to keep)">
    <button type="button" class="btn-white" id="mtLoadIf">↻ Load interface names from this MikroTik</button>
    <input id="mtWan" list="mtIfList" placeholder="WAN port — type the exact name, e.g. ether1" autocapitalize="off">
    <input id="mtWan2" list="mtIfList" placeholder="WAN 2 port — optional" autocapitalize="off">
    <input id="mtLan" list="mtIfList" placeholder="LAN port — type the exact name, e.g. bridge" autocapitalize="off">
    <datalist id="mtIfList"></datalist>
    <div style="display:flex;gap:8px;justify-content:flex-end">
      <button type="button" class="btn-white" id="mtCancel">Cancel</button>
      <button class="btn-teal">Save</button>
    </div>
  </form>
</div></div>

<script>
const $=id=>document.getElementById(id);
const token=()=>localStorage.getItem('mt-token')||'';
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function showMsg(t,ok){const m=$('msg');m.textContent=t;m.className=ok?'ok':'err';}
async function post(url,body){const r=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});return r.json();}

// --- Login (same account as MT-API, same token) ---
$('loginForm').onsubmit=async e=>{
  e.preventDefault();
  const d=await post('login.php',{username:$('loginUser').value.trim(),password:$('loginPass').value});
  if(!d.success){const er=$('loginErr');er.textContent=d.message||'Login failed.';er.classList.remove('hidden');return;}
  localStorage.setItem('mt-token',d.token);localStorage.setItem('mt-username',d.username);localStorage.setItem('mt-is-admin',d.is_admin?'1':'0');
  boot();
};
$('signOutBtn').onclick=()=>{localStorage.removeItem('mt-token');localStorage.removeItem('mt-username');localStorage.removeItem('mt-is-admin');location.reload();};

// Approved users, for the Assign dropdowns (pending users can't log in yet).
let adminUsers=[];
async function loadUsers(){
  const d=await post('admin_users.php',{token:token(),action:'list'});
  if(!d.success){showMsg(d.message||'Admin only.',false);return;}
  const users=d.users||[];
  adminUsers=users.filter(u=>u.approved!==false);
  const me=(localStorage.getItem('mt-username')||'').toLowerCase();
  const pend=users.filter(u=>u.approved===false);
  $('pendingCount').textContent=pend.length?pend.length+' pending':'';
  $('pendingList').innerHTML=pend.length?pend.map(u=>`<div class="row"><b>${esc(u.username)}</b><span class="badge orange">Pending</span>${u.telegram_username?`<span class="muted">Telegram: @${esc(u.telegram_username)}</span>`:''}${u.otp?`<span class="muted">OTP: <b>${esc(u.otp)}</b></span><button class="btn-white" onclick="copyText('${esc(u.telegram_link||'')}')">Copy Telegram link</button>`:''}<button class="btn-white" onclick="resendOtp('${esc(u.username)}')">New OTP</button><button class="btn-teal" onclick="approveUser('${esc(u.username)}')">Approve</button><button class="btn-danger" onclick="rejectUser('${esc(u.username)}')">Reject</button></div>`).join(''):'<p class="muted">No pending users.</p>';
  $('userList').innerHTML=users.map(u=>`<div class="row"><b>${esc(u.username)}</b><span class="muted">${esc(u.email||'')}</span><span class="badge ${u.is_admin?'green':u.approved===false?'orange':'grey'}">${u.is_admin?'Admin':u.approved===false?'Pending':'Approved'}</span><span class="badge ${u.telegram_linked?'green':'grey'}" title="${u.telegram_chat_id?('Chat ID: '+esc(u.telegram_chat_id)):'Not linked yet'}">${u.telegram_linked?'📲 Telegram ✅':'📲 Telegram ❌'}</span>${u.telegram_username?`<span class="muted">@${esc(u.telegram_username)}</span>`:''}<button class="btn-blue" onclick="editUser('${esc(u.username)}',${u.is_admin?1:0},'${esc(u.email||'')}','${esc(u.telegram_username||'')}')">Edit</button><button class="btn-white" onclick="setPass('${esc(u.username)}')">Change Password</button><button class="btn-danger" ${u.username.toLowerCase()===me?'disabled':''} onclick="delUser('${esc(u.username)}')">Delete</button></div>`).join('')||'<p class="muted">No users.</p>';
  loadMts();
}
// --- Model photos (same lookup as the main panel) ---
const normPhoto=s=>String(s||'').toLowerCase().replace(/[^a-z0-9]/g,'');
let photoMap={};
const photoMapPromise=fetch('photos.json').then(r=>r.ok?r.json():{}).then(j=>{photoMap=j;return j;}).catch(()=>{photoMap={};return {};});
function photoFor(board,map){
 const pm=map||photoMap;
 const n=normPhoto(board);if(!n)return '';
 if(pm[n])return pm[n];
 let best='',bestLen=0;
 for(const k of Object.keys(pm)){
   if(k.length<3)continue;
   if((n.includes(k)||k.includes(n))&&k.length>bestLen){best=k;bestLen=k.length;}
 }
 return best?pm[best]:'';
}

// All routers (for the search filter) + the ticked set, kept across filtering.
let allRouters=[];
let mtSelected=new Set(); // keys "owner:identity"
let mtSearchQ='';
const mtKey=r=>(r.owner||'')+':'+r.identity;

async function loadMts(){
  const d=await post('admin_mikrotiks.php',{token:token(),action:'list_all'});
  $('mtBulkUser').innerHTML='<option value="">Assign selected to…</option>'+adminUsers.map(u=>`<option value="${esc(u.username)}">${esc(u.username)}</option>`).join('');
  $('addMtOwner').innerHTML='<option value="">Owner — choose a user…</option>'+adminUsers.map(u=>`<option value="${esc(u.username)}">${esc(u.username)}${u.is_admin?' (admin)':''}</option>`).join('');
  if(!d.success){$('mtList').innerHTML='<p class="muted">Could not load MikroTiks.</p>';$('mtByUser').innerHTML='<p class="muted">Could not load MikroTiks.</p>';return;}
  allRouters=d.mikrotiks||[];
  renderMtList();
  renderMtByUser();
  updBulkCount();
}

// All MikroTiks — search filter + checkboxes. The ticked set lives in
// mtSelected, so filtering the list never loses a selection.
function renderMtList(){
  const q=mtSearchQ.toLowerCase();
  const rows=allRouters.filter(r=>!q||[r.name||'',r.host||'',r.owner||''].join(' ').toLowerCase().includes(q));
  $('mtList').innerHTML=rows.map(r=>{
    const key=mtKey(r);
    const others=adminUsers.filter(u=>u.username.toLowerCase()!==(r.owner||'').toLowerCase());
    return `<div class="row"><input type="checkbox" class="mt-check" data-key="${esc(key)}" data-owner="${esc(r.owner||'')}" data-identity="${esc(r.identity)}" ${mtSelected.has(key)?'checked':''} style="height:18px;width:18px;flex:none"><b>${esc(r.name)}</b><span class="muted">${esc(r.owner||'')}</span><span class="muted">${esc(r.host)}:${esc(r.port)}</span><select><option value="">Assign to…</option>${others.map(u=>`<option value="${esc(u.username)}">${esc(u.username)}</option>`).join('')}</select><button class="btn-teal" onclick="assignMt(this,'${esc(r.owner||'')}','${esc(r.identity)}','${esc(r.name)}')">Assign</button><button class="btn-blue" onclick="editMt('${esc(r.owner||'')}','${esc(r.identity)}')">Edit</button><button class="btn-danger" onclick="delMt('${esc(r.owner||'')}','${esc(r.identity)}','${esc(r.name)}')">Delete</button></div>`;
  }).join('')||'<p class="muted">No MikroTiks match.</p>';
  // "Select all" reflects the visible rows only.
  const vis=rows.map(mtKey);
  $('mtSelectAll').checked=vis.length>0&&vis.every(k=>mtSelected.has(k));
}

// MikroTiks by User — one main card per user, small cards inside with
// the router photo + live health. Unassigned routers get their own card
// at the end, with an Assign dropdown so the admin can give them a user.
function renderMtByUser(){
  const byUser={};
  allRouters.forEach(r=>{const k=(r.owner||'').toLowerCase();(byUser[k]=byUser[k]||[]).push(r);});
  const unassigned=byUser['unassigned']||[];
  const userCards=adminUsers.map(u=>{
    const rs=byUser[u.username.toLowerCase()]||[];
    const cards=rs.length?`<div class="mt-grid">`+rs.map(r=>mtSmallCard(r,false)).join('')+`</div>`:'<div style="padding:12px"><span class="muted">No MikroTiks yet.</span></div>';
    return `<div class="user-card"><div class="user-card-head"><b>${esc(u.username)}</b><span class="badge ${rs.length?'green':'orange'}">${rs.length?rs.length+' MikroTik'+(rs.length>1?'s':''):'No MikroTiks'}</span>${u.is_admin?'<span class="badge green">Admin</span>':''}</div>${cards}</div>`;
  }).join('');
  const unCard=unassigned.length?`<div class="user-card"><div class="user-card-head"><b>Unassigned</b><span class="badge orange">${unassigned.length+' MikroTik'+(unassigned.length>1?'s':'')}</span><span class="muted">no owner — assign to a user below</span></div><div class="mt-grid">`+unassigned.map(r=>mtSmallCard(r,true)).join('')+`</div></div>`:'';
  $('mtByUser').innerHTML=(userCards+unCard)||'<p class="muted">No users.</p>';
  fillMtHealth();
}

// One small router card: photo, name + health pill, host, version/uptime,
// Edit / Delete and (for owned routers) Un-assign — or (for unassigned
// ones) an Assign dropdown to give it a user.
function mtSmallCard(r,isUn){
  const key=mtKey(r);
  const owner=esc(r.owner||''), id=esc(r.identity), name=esc(r.name);
  const assign=isUn
    ?`<select data-unassign-sel style="height:32px;flex:1;min-width:120px"><option value="">Assign to…</option>${adminUsers.map(u=>`<option value="${esc(u.username)}">${esc(u.username)}</option>`).join('')}</select><button class="btn-teal" onclick="assignUnassigned(this,'${id}','${name}')">Assign</button>`
    :`<button class="btn-white" onclick="unassignMt('${owner}','${id}','${name}')">Un-assign</button>`;
  return `<div class="mt-card" data-mt="${esc(key)}">
    <div class="ph" data-ph><span style="font-size:40px">🖥</span></div>
    <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap"><span class="nm">${name}</span><span class="badge grey" data-pill>● Checking…</span></div>
    <div class="sub" data-sub>${esc(r.host)}:${esc(r.port)}</div>
    <div class="sub" data-ver style="margin-top:-4px">RouterOS — · Uptime —</div>
    <div class="acts"><button class="btn-blue" onclick="editMt('${owner}','${id}')">Edit</button><button class="btn-danger" onclick="delMt('${owner}','${id}','${name}')">Delete</button>${assign}</div>
  </div>`;
}

// Health + photo for every small card: one live status check per router
// (api.php, admin token, owner:identity) — same as the NAS page.
async function fillMtHealth(){
  const pm=await photoMapPromise;
  document.querySelectorAll('#mtByUser .mt-card').forEach(async card=>{
    const key=card.dataset.mt||'';
    const d=await post('api.php',{token:token(),identity:key,action:'status'});
    const pill=card.querySelector('[data-pill]');
    const on=d.success;
    if(pill){pill.textContent=on?'● Online':'● Offline';pill.className='badge '+(on?'green':'red');}
    const ver=card.querySelector('[data-ver]');
    if(ver)ver.textContent=on?('RouterOS '+(d.version||'—')+' · Uptime '+(d.uptime||'—')):(d.message?('⚠ '+String(d.message).replace(/^Cannot connect to router:\s*/i,'')):'Offline');
    if(d.board){
      const file=photoFor(d.board,pm);
      if(file){const ph=card.querySelector('[data-ph]');
        if(ph)ph.innerHTML=`<img src="photos/${file}" alt="${esc(d.board)}" onerror="this.remove()">`;}
    }
  });
}

// Multi-select: tick routers, pick a user, assign them all at once.
// The selection lives in mtSelected, so the search filter never loses it.
function mtChecked(){return [...mtSelected].map(k=>{const i=k.lastIndexOf(':');return {username:k.slice(0,i),identity:k.slice(i+1)};});}
function updBulkCount(){const n=mtSelected.size;const el=$('mtBulkCount');if(el)el.textContent=n?n+' selected':'';}
$('mtSelectAll').onchange=e=>{
  const q=mtSearchQ.toLowerCase();
  allRouters.filter(r=>!q||[r.name||'',r.host||'',r.owner||''].join(' ').toLowerCase().includes(q)).forEach(r=>{
    const k=mtKey(r);
    if(e.target.checked)mtSelected.add(k); else mtSelected.delete(k);
  });
  renderMtList();updBulkCount();
};
$('mtList').addEventListener('change',e=>{
  if(!e.target.classList.contains('mt-check'))return;
  const k=e.target.dataset.key;
  if(e.target.checked)mtSelected.add(k); else mtSelected.delete(k);
  updBulkCount();
  // Keep "Select all" in sync with the visible rows.
  const q=mtSearchQ.toLowerCase();
  const vis=allRouters.filter(r=>!q||[r.name||'',r.host||'',r.owner||''].join(' ').toLowerCase().includes(q)).map(mtKey);
  $('mtSelectAll').checked=vis.length>0&&vis.every(x=>mtSelected.has(x));
});
$('mtSearch').oninput=e=>{mtSearchQ=e.target.value.trim();renderMtList();};
$('mtBulkAssign').onclick=async()=>{
  const items=mtChecked();
  if(!items.length){showMsg('Tick the MikroTiks to assign first.',false);return;}
  const to=$('mtBulkUser').value;
  if(!to){showMsg('Choose a user to assign the selected MikroTiks to.',false);return;}
  if(!confirm('Assign '+items.length+' MikroTik(s) to '+to+'?'))return;
  const d=await post('admin_mikrotiks.php',{token:token(),action:'assign_multi',items,new_username:to});
  showMsg(d.message,!!d.success);if(d.success){mtSelected.clear();loadMts();}
};
// Un-assign: take a router off its user into the unassigned pool.
// It is NOT deleted — the admin can assign it to a user later.
async function unassignMt(owner,identity,name){
  if(!confirm('Un-assign camp "'+name+'" from '+owner+'? It will go to the Unassigned pool.'))return;
  const d=await post('admin_mikrotiks.php',{token:token(),action:'unassign',username:owner,identity});
  showMsg(d.message,!!d.success);if(d.success)loadMts();
}
// Assign an unassigned router to the user picked in its card dropdown.
async function assignUnassigned(btn,identity,name){
  const card=btn.closest('.mt-card');
  const sel=card?card.querySelector('[data-unassign-sel]'):null;
  const to=sel?sel.value:'';
  if(!to){showMsg('Choose a user to assign "'+name+'" to.',false);return;}
  if(!confirm('Assign camp "'+name+'" to '+to+'?'))return;
  const d=await post('admin_mikrotiks.php',{token:token(),action:'assign',username:'unassigned',identity,new_username:to});
  showMsg(d.message,!!d.success);if(d.success)loadMts();
};
// Assign: move a router from its current owner to another user.
// Remove is the Delete button next to it.
async function assignMt(btn,owner,identity,name){
  const sel=btn.closest('.row').querySelector('select');
  const to=sel?sel.value:'';
  if(!to){showMsg('Choose a user to assign "'+name+'" to.',false);return;}
  if(!confirm('Move camp "'+name+'" from '+owner+' to '+to+'?'))return;
  const d=await post('admin_mikrotiks.php',{token:token(),action:'assign',username:owner,identity,new_username:to});
  showMsg(d.message,!!d.success);if(d.success)loadMts();
}
async function approveUser(u){const d=await post('admin_users.php',{token:token(),action:'approve',username:u});showMsg(d.message,!!d.success);loadUsers();}
async function resendOtp(u){const d=await post('admin_users.php',{token:token(),action:'resend_otp',username:u});showMsg(d.success?d.message+' OTP: '+(d.otp||'')+' — link: '+(d.telegram_link||''):d.message,!!d.success);loadUsers();}
function copyText(t){if(!t)return;try{navigator.clipboard.writeText(t);showMsg('Telegram link copied — send it to the user.',true);}catch(e){prompt('Copy this Telegram link:',t);}}
async function rejectUser(u){if(!confirm('Reject (delete) user '+u+'?'))return;const d=await post('admin_users.php',{token:token(),action:'reject',username:u});showMsg(d.message,!!d.success);loadUsers();}
async function delUser(u){if(!confirm('Delete user '+u+'? Their camps will also be deleted.'))return;const d=await post('admin_users.php',{token:token(),action:'delete',username:u});showMsg(d.message,!!d.success);loadUsers();}
async function setPass(u){const p=prompt('New password for '+u+':');if(!p)return;const d=await post('admin_users.php',{token:token(),action:'set_password',username:u,password:p});showMsg(d.message,!!d.success);}
// Edit user: rename, change password (blank = keep), toggle admin.
let editUserTarget=null;
function editUser(u,isAdmin,email,telegram){
  editUserTarget=u;
  $('euName').value=u;$('euEmail').value=email||'';$('euPass').value='';$('euAdmin').checked=!!isAdmin;
  $('euTelegram').value=telegram||'';
  $('editUserModal').classList.add('open');
}
$('euCancel').onclick=()=>$('editUserModal').classList.remove('open');
$('editUserForm').onsubmit=async e=>{
  e.preventDefault();if(!editUserTarget)return;
  const d=await post('admin_users.php',{token:token(),action:'edit',username:editUserTarget,new_username:$('euName').value.trim(),new_email:$('euEmail').value.trim(),new_password:$('euPass').value,telegram_username:$('euTelegram').value.trim(),is_admin:$('euAdmin').checked});
  showMsg(d.message,!!d.success);
  if(d.success){
    // If the admin renamed himself, keep the header and session in sync.
    if(d.username&&d.username.toLowerCase()===(localStorage.getItem('mt-username')||'').toLowerCase()){
      localStorage.setItem('mt-username',d.username);$('adminName').textContent=d.username;
    }
    editUserTarget=null;$('editUserModal').classList.remove('open');loadUsers();
  }
};
async function delMt(owner,identity,name){if(!confirm('Delete camp "'+name+'" for '+owner+'?'))return;const d=await post('admin_mikrotiks.php',{token:token(),action:'delete',username:owner,identity});showMsg(d.message,!!d.success);loadMts();}
$('addUserForm').onsubmit=async e=>{
  e.preventDefault();
  const d=await post('admin_users.php',{token:token(),action:'add',username:$('newUser').value.trim(),email:$('newEmail').value.trim(),telegram_username:$('newTelegram').value.trim(),password:$('newPass').value});
  showMsg(d.success?d.message+(d.telegram_link?' Telegram link: '+d.telegram_link:''):d.message,!!d.success);if(d.success){$('newUser').value='';$('newEmail').value='';$('newTelegram').value='';$('newPass').value='';loadUsers();}
};

// Add MikroTik for a chosen user — saved straight into that user's list,
// so the admin doesn't have to add it under his own name and then assign it.
$('addMtForm').onsubmit=async e=>{
  e.preventDefault();
  const owner=$('addMtOwner').value;
  if(!owner){showMsg('Choose the owner (user) first.',false);return;}
  const d=await post('admin_mikrotiks.php',{token:token(),action:'add',username:owner,name:$('addMtName').value.trim(),host:$('addMtHost').value.trim(),port:parseInt($('addMtPort').value)||8728,user:$('addMtUser').value.trim(),pass:$('addMtPass').value,hotspot_name:$('addMtHotspot').value.trim(),wan_if:$('addMtWan').value.trim(),wan2_if:$('addMtWan2').value.trim(),lan_if:$('addMtLan').value.trim()});
  showMsg(d.message,!!d.success);
  if(d.success){$('addMtName').value='';$('addMtHost').value='';$('addMtPort').value='8728';$('addMtUser').value='api';$('addMtPass').value='';$('addMtHotspot').value='';$('addMtWan').value='';$('addMtWan2').value='';$('addMtLan').value='';loadMts();}
};
$('addMtLoadIf').onclick=async()=>{
  const host=$('addMtHost').value.trim(), pass=$('addMtPass').value;
  if(!host||!pass){showMsg('Type the host and password first, then load interfaces.',false);return;}
  const d=await post('fetch_interfaces.php',{token:token(),host,port:parseInt($('addMtPort').value)||8728,user:$('addMtUser').value.trim(),pass});
  if(!d.success){showMsg(d.message||'Could not load interfaces.',false);return;}
  $('addMtIfList').innerHTML=(d.interfaces||[]).map(n=>'<option value="'+esc(n.name)+'">'+esc(n.name)+(n.type?' — '+esc(n.type):'')+'</option>').join('');
  showMsg('Loaded '+(d.interfaces||[]).length+' interface(s) from the router.',true);
};

// --- Edit MikroTik ---
let editTarget=null;
async function editMt(owner,identity){
  const d=await post('admin_mikrotiks.php',{token:token(),action:'list'});
  const r=(d.mikrotiks||[]).find(x=>String(x.identity)===String(identity)&&(!owner||x.owner===owner))||(await post('get_mikrotik.php',{token:token(),identity:owner+':'+identity})).mikrotik;
  if(!r){showMsg('Could not load router.',false);return;}
  editTarget={owner:r.owner||owner,identity:r.identity||identity};
  $('mtWan').value=r.wan_if||'';$('mtWan2').value=r.wan2_if||'';$('mtLan').value=r.lan_if||'';
  $('mtName').value=r.name;$('mtHotspot').value=r.hotspot_name||r.name||'';$('mtHost').value=r.host;$('mtPort').value=r.port;$('mtUser').value=r.user;$('mtPass').value='';
  $('editModal').classList.add('open');
}
$('mtCancel').onclick=()=>$('editModal').classList.remove('open');
$('editForm').onsubmit=async e=>{
  e.preventDefault();if(!editTarget)return;
  const d=await post('admin_mikrotiks.php',{token:token(),action:'edit',username:editTarget.owner,identity:editTarget.identity,name:$('mtName').value.trim(),host:$('mtHost').value.trim(),port:parseInt($('mtPort').value)||8728,user:$('mtUser').value.trim(),pass:$('mtPass').value,hotspot_name:$('mtHotspot').value.trim(),wan_if:$('mtWan').value.trim(),wan2_if:$('mtWan2').value.trim(),lan_if:$('mtLan').value.trim()});
  showMsg(d.message,!!d.success);if(d.success){editTarget=null;$('editModal').classList.remove('open');loadMts();}
};
$('mtLoadIf').onclick=async()=>{
  const host=$('mtHost').value.trim(), pass=$('mtPass').value;
  if(!host||!pass){showMsg('Type the host and password first, then load interfaces.',false);return;}
  const d=await post('fetch_interfaces.php',{token:token(),host,port:parseInt($('mtPort').value)||8728,user:$('mtUser').value.trim(),pass});
  if(!d.success){showMsg(d.message||'Could not load interfaces.',false);return;}
  $('mtIfList').innerHTML=(d.interfaces||[]).map(n=>'<option value="'+esc(n.name)+'">'+esc(n.name)+(n.type?' — '+esc(n.type):'')+'</option>').join('');
  showMsg('Loaded '+(d.interfaces||[]).length+' interface(s) from the router.',true);
};

function boot(){
  if(!token()){$('loginView').classList.remove('hidden');return;}
  if(localStorage.getItem('mt-is-admin')!=='1'){$('loginView').classList.remove('hidden');$('loginErr').textContent='Admin only. Please login with an admin account.';$('loginErr').classList.remove('hidden');return;}
  $('loginView').classList.add('hidden');$('appView').classList.remove('hidden');
  $('adminName').textContent=localStorage.getItem('mt-username')||'';
  loadUsers(); // loads the MikroTiks too, once the users are in
}
boot();
</script>
</body>
</html>
