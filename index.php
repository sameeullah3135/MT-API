<?php
// Human check for signup: a simple maths question. The answer is kept in
// the PHP session (not in the page), so bots cannot read it from the source.
if (session_status() === PHP_SESSION_NONE) session_start();
$captchaA = random_int(2, 9);
$captchaB = random_int(2, 9);
$_SESSION['mt_captcha'] = $captchaA + $captchaB;
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MikroTik Control Panel</title>
<script>try{document.documentElement.setAttribute('data-mt-theme',localStorage.getItem('mt-theme')||'aurora');}catch(e){document.documentElement.setAttribute('data-mt-theme','aurora');}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
/* MT-API Aurora theme — beautiful, colourful, 3D, compact, responsive.
   Same class names / IDs as before, so all JS keeps working. */
:root{
  --ink:#1e293b; --muted:#64748b; --line:#e6e9f2;
  --brand:#6366f1; --violet:#8b5cf6; --cyan:#06b6d4; --teal:#009688;
  --pink:#ec4899; --amber:#f59e0b; --green:#22c55e; --red:#ef4444; --blue:#2563eb;
  --grad:linear-gradient(135deg,#6366f1 0%,#8b5cf6 48%,#06b6d4 100%);
  --grad-head:linear-gradient(90deg,#4f46e5,#7c3aed 55%,#0891b2);
  --page-bg:linear-gradient(135deg,#e0e7ff 0%,#fdf2f8 45%,#ecfeff 100%);
  --side-bg:linear-gradient(180deg,#1e1b4b 0%,#312e81 45%,#155e75 100%);
  --login-bg:linear-gradient(120deg,#6366f1,#8b5cf6,#ec4899,#f59e0b);
  --splash-bg:linear-gradient(135deg,#1e1b4b,#312e81 50%,#155e75);
  --shadow:0 1px 2px rgba(15,23,42,.06),0 10px 24px rgba(15,23,42,.10),inset 0 1px 0 #fff;
  --shadow-lg:0 2px 6px rgba(15,23,42,.08),0 18px 38px rgba(15,23,42,.16),inset 0 1px 0 #fff;
  --r:16px;
}
/* Theme colors — picked from the 🎨 button in the top-right corner.
   The choice is saved in localStorage and applied on load. */
html[data-mt-theme="ocean"]{--brand:#0284c7;--grad:linear-gradient(135deg,#0ea5e9,#0284c7 48%,#06b6d4);--grad-head:linear-gradient(90deg,#0369a1,#0284c7 55%,#0891b2);--page-bg:linear-gradient(135deg,#e0f2fe,#f0f9ff 45%,#ecfeff);--side-bg:linear-gradient(180deg,#082f49,#075985 45%,#0e7490);--login-bg:linear-gradient(120deg,#0ea5e9,#0284c7,#06b6d4,#22d3ee);--splash-bg:linear-gradient(135deg,#082f49,#075985 50%,#0e7490)}
html[data-mt-theme="sunset"]{--brand:#ea580c;--grad:linear-gradient(135deg,#f59e0b,#f97316 48%,#f43f5e);--grad-head:linear-gradient(90deg,#c2410c,#ea580c 55%,#e11d48);--page-bg:linear-gradient(135deg,#ffedd5,#fff7ed 45%,#fff1f2);--side-bg:linear-gradient(180deg,#431407,#7c2d12 45%,#881337);--login-bg:linear-gradient(120deg,#f59e0b,#f97316,#f43f5e,#ec4899);--splash-bg:linear-gradient(135deg,#431407,#7c2d12 50%,#881337)}
html[data-mt-theme="forest"]{--brand:#059669;--grad:linear-gradient(135deg,#10b981,#22c55e 48%,#0d9488);--grad-head:linear-gradient(90deg,#047857,#059669 55%,#0f766e);--page-bg:linear-gradient(135deg,#d1fae5,#f0fdf4 45%,#ecfdf5);--side-bg:linear-gradient(180deg,#022c22,#065f46 45%,#134e4a);--login-bg:linear-gradient(120deg,#10b981,#22c55e,#0d9488,#14b8a6);--splash-bg:linear-gradient(135deg,#022c22,#065f46 50%,#134e4a)}
html[data-mt-theme="rose"]{--brand:#db2777;--grad:linear-gradient(135deg,#ec4899,#d946ef 48%,#8b5cf6);--grad-head:linear-gradient(90deg,#be185d,#db2777 55%,#7c3aed);--page-bg:linear-gradient(135deg,#fce7f3,#fdf2f8 45%,#f5f3ff);--side-bg:linear-gradient(180deg,#500724,#9d174d 45%,#6b21a8);--login-bg:linear-gradient(120deg,#ec4899,#d946ef,#8b5cf6,#f472b6);--splash-bg:linear-gradient(135deg,#500724,#9d174d 50%,#6b21a8)}
html[data-mt-theme="midnight"]{--brand:#475569;--grad:linear-gradient(135deg,#475569,#1e293b 48%,#0891b2);--grad-head:linear-gradient(90deg,#1e293b,#334155 55%,#0e7490);--page-bg:linear-gradient(135deg,#e2e8f0,#f1f5f9 45%,#ecfeff);--side-bg:linear-gradient(180deg,#020617,#1e293b 45%,#155e75);--login-bg:linear-gradient(120deg,#334155,#1e293b,#0891b2,#0ea5e9);--splash-bg:linear-gradient(135deg,#020617,#1e293b 50%,#155e75)}
*{box-sizing:border-box}
html{-webkit-tap-highlight-color:transparent}
body{margin:0;font-family:Inter,system-ui,Arial,Helvetica,sans-serif;color:var(--ink);min-height:100vh;background:var(--page-bg);background-attachment:fixed;font-size:14px}
img{max-width:100%}
a{color:#4f46e5;text-decoration:none}
button{font:inherit;cursor:pointer}
.hidden{display:none!important}
.muted{color:var(--muted);font-size:13px}
.view{animation:fadeUp .3s ease}
@keyframes fadeUp{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
/* Splash */
#splash{position:fixed;inset:0;z-index:99;background:var(--splash-bg);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;color:#fff;transition:opacity .4s}
#splash.hide{opacity:0;pointer-events:none}
#splash .spin{width:24px;height:24px;border:3px solid rgba(255,255,255,.3);border-top-color:#22d3ee;border-radius:50%;animation:spin .7s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}
/* LOGIN — colourful animated gradient */
.login-col{max-width:none;margin:0;min-height:100vh;display:flex;flex-direction:column;justify-content:center;align-items:center;padding:24px 14px;background:var(--login-bg);background-size:300% 300%;animation:bgShift 16s ease infinite}
@keyframes bgShift{0%,100%{background-position:0% 50%}50%{background-position:100% 50%}}
.login-col .theme-pill,.login-col .brand-sub,.login-col .foot{display:none}
.login-col .brand{background:#fff;border-radius:14px;padding:10px 16px;margin-bottom:18px;box-shadow:0 14px 34px rgba(0,0,0,.25)}
.login-col .brand img{display:block;width:220px;max-width:70vw;height:auto}
#loginCard{max-width:395px;width:100%;background:linear-gradient(145deg,#ffffff,color-mix(in srgb,var(--brand) 9%,#ffffff));border:1px solid rgba(255,255,255,.7);border-radius:18px;padding:22px 20px 18px;box-shadow:0 20px 50px rgba(0,0,0,.28)}
#loginCard .auth-tabs,#loginCard #authSub{display:none}
/* Sudoku puzzle shown while waiting for approval */
#sudokuGrid button{height:48px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;font:inherit;font-size:18px;font-weight:700;color:#1e293b;cursor:pointer;padding:0}
#sudokuGrid button.given{background:#eef2ff;color:#4f46e5;cursor:default}
#sudokuGrid button.sel{outline:3px solid rgba(99,102,241,.35);border-color:#6366f1}
#sudokuGrid button.wrong{background:#fef2f2;color:#dc2626;border-color:#fca5a5}
#sudokuGrid button.ok{background:#f0fdf4;color:#15803d;border-color:#86efac}
#sudokuGrid button.br{border-right:2px solid #64748b}
#sudokuGrid button.bb{border-bottom:2px solid #64748b}
.sud-num{width:44px;height:40px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;font:inherit;font-weight:700;font-size:16px;color:#1e293b;cursor:pointer}
#loginCard label{display:block;font-size:13px;font-weight:600;color:#1e293b;margin:0 0 6px}
#loginCard .field{position:relative;margin-bottom:12px}
#loginCard .field input{width:100%;height:44px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;color:var(--ink);padding:0 12px;font:inherit;font-size:14px;outline:none;transition:border-color .15s,box-shadow .15s}
#loginCard .field input:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(99,102,241,.18)}
#loginCard .field .ico,#loginCard .field .eye{display:none}
.btn-primary{width:100%;height:44px;border:0;border-radius:10px;background:var(--grad);color:#fff;font-weight:700;font-size:15px;box-shadow:0 8px 20px rgba(139,92,246,.4);transition:transform .15s,box-shadow .15s}
.btn-primary:hover{transform:translateY(-1px);box-shadow:0 12px 26px rgba(139,92,246,.5)}
#loginCard .link-row{display:flex;justify-content:center;margin:2px 0 14px}
#loginCard .link-row button{border:0;background:none;color:#7c3aed;font-size:12px;font-weight:600;padding:0}

#loginCard .check{display:flex;gap:8px;font-size:12px;color:#475569;margin-bottom:14px}
/* APP SHELL */
.topbar{position:sticky;top:0;z-index:30;background:rgba(255,255,255,.86);-webkit-backdrop-filter:blur(12px);backdrop-filter:blur(12px);border-bottom:1px solid rgba(226,232,240,.9);display:flex;align-items:center;gap:8px;padding:7px 12px}
.topbar .logo{margin:0 auto;text-align:center;line-height:1}
.topbar .logo b{font-size:20px;background:var(--grad);-webkit-background-clip:text;background-clip:text;color:transparent}.topbar .logo b span{color:#ec4899;-webkit-text-fill-color:#ec4899}
.topbar .logo small{display:block;font-size:11px;letter-spacing:.18em;color:var(--muted)}
.icon-btn{height:34px;min-width:34px;padding:0 9px;border:1px solid var(--line);border-radius:10px;background:#fff;color:var(--ink);font-size:13px;font-weight:600;box-shadow:0 2px 6px rgba(15,23,42,.06);transition:transform .15s,box-shadow .15s}
.icon-btn:hover{transform:translateY(-1px);box-shadow:0 6px 14px rgba(15,23,42,.12)}
.avatar{width:34px;height:34px;border-radius:11px;background:var(--grad);color:#fff;display:grid;place-items:center;font-weight:800;box-shadow:0 4px 10px rgba(99,102,241,.35)}
.sidebar{position:fixed;left:0;top:0;bottom:0;width:232px;background:var(--side-bg);color:#fff;z-index:40;padding:10px 8px;overflow:auto;transform:translateX(0);transition:transform .25s;box-shadow:6px 0 24px rgba(15,23,42,.18);display:flex;flex-direction:column;border-right:1px solid rgba(255,255,255,.12)}
.sidebar.closed{transform:translateX(-100%)}
.sidebar .sbrand{text-align:center;padding:6px 0 10px;border-bottom:1px solid rgba(255,255,255,.14)}
.sidebar .sbrand b{font-size:20px}.sidebar .sbrand b span{color:#f472b6}
.sidebar .sbrand small{display:block;font-size:10px;letter-spacing:.18em;color:#c7d2fe}
.menu{width:100%;display:flex;gap:10px;align-items:center;padding:8px 10px;border:0;background:transparent;color:#e0e7ff;font-size:14px;text-align:left;border-radius:10px;margin-bottom:2px;transition:background .15s,transform .15s}
.menu:hover{background:linear-gradient(90deg,rgba(255,255,255,.16),rgba(255,255,255,.04));color:#fff;transform:translateX(2px)}
.menu.active{background:var(--grad);color:#fff;font-weight:700;box-shadow:0 6px 16px rgba(99,102,241,.45)}
.menu.locked{opacity:.45}
.menu .chev{margin-left:auto}
.submenu{padding-left:14px;margin-left:20px;border-left:1px solid rgba(255,255,255,.18)}
.submenu button{width:100%;display:block;padding:6px 10px;border:0;background:transparent;color:#c7d2fe;font-size:13px;text-align:left;border-radius:8px}
.submenu button:hover{background:rgba(255,255,255,.08);color:#fff}
.submenu button.active{color:#fff;font-weight:700;background:rgba(255,255,255,.12)}
.main{margin-left:232px;padding:12px;min-height:100vh}
.main.wide{margin-left:0}
.crumb{font-size:12px;color:var(--muted);margin:2px 0 8px}
.panel{background:linear-gradient(180deg,#ffffff,color-mix(in srgb,var(--brand) 6%,#ffffff));border:1px solid var(--line);border-radius:var(--r);margin-bottom:10px;overflow:hidden;box-shadow:var(--shadow)}
.panel-head{background:var(--grad-head);color:#fff;padding:7px 12px;font-weight:700;font-size:14px;letter-spacing:.02em;display:flex;align-items:center;gap:10px}
.panel-head .spacer{flex:1}
.panel-body{padding:10px 12px}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.kv{display:grid;grid-template-columns:1fr 1fr;gap:5px 10px;font-size:13px}
.kv b{text-align:right}
.badge{display:inline-block;padding:2px 8px;border-radius:99px;font-size:12px;font-weight:700}
.badge.green{background:#dcfce7;color:#15803d}.badge.orange{background:#ffedd5;color:#c2410c}.badge.yellow{background:#fef9c3;color:#a16207}.badge.red{background:#fee2e2;color:#b91c1c}.badge.grey{background:#f1f5f9;color:#64748b}.badge.blue{background:#dbeafe;color:#1d4ed8}
.btn-teal{height:32px;padding:0 13px;border:0;border-radius:10px;background:linear-gradient(135deg,#0d9488,#06b6d4);color:#fff;font-weight:600;font-size:13px;box-shadow:0 4px 12px rgba(13,148,136,.35);transition:transform .15s,box-shadow .15s}
.btn-teal:hover{transform:translateY(-1px);box-shadow:0 8px 18px rgba(13,148,136,.45)}
.btn-white{height:32px;padding:0 13px;border:1px solid var(--line);border-radius:10px;background:#fff;color:var(--ink);font-weight:600;font-size:13px;box-shadow:0 2px 6px rgba(15,23,42,.06);transition:transform .15s,box-shadow .15s}
.btn-white:hover{transform:translateY(-1px);border-color:#a5b4fc;box-shadow:0 6px 14px rgba(15,23,42,.12)}
.btn-blue{height:30px;padding:0 11px;border:0;border-radius:10px;background:linear-gradient(135deg,#6366f1,#2563eb);color:#fff;font-weight:600;font-size:13px;box-shadow:0 4px 12px rgba(99,102,241,.35);transition:transform .15s,box-shadow .15s}
.btn-blue:hover{transform:translateY(-1px)}
.btn-danger{height:30px;padding:0 11px;border:0;border-radius:10px;background:linear-gradient(135deg,#f43f5e,#dc2626);color:#fff;font-weight:600;font-size:13px;box-shadow:0 4px 12px rgba(220,38,38,.35);transition:transform .15s,box-shadow .15s}
.btn-danger:hover{transform:translateY(-1px)}
select,input{height:34px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;color:var(--ink);padding:0 10px;font:inherit;font-size:14px;outline:none;transition:border-color .15s,box-shadow .15s}
select:focus,input:focus{border-color:var(--brand);box-shadow:0 0 0 3px rgba(99,102,241,.18)}
table{width:100%;border-collapse:collapse;font-size:13px}
th,td{text-align:left;padding:6px 8px;border-bottom:1px solid #eef2f7;vertical-align:middle;word-break:break-word}
th{color:#475569;font-size:11px;text-transform:uppercase;letter-spacing:.05em;background:linear-gradient(180deg,#f8fafc,#eef2ff)}
tbody tr:nth-child(even){background:#f8fafc}
tbody tr:hover{background:#eef2ff}
.tbl{overflow-x:auto;border-radius:0 0 12px 12px}
.pager{display:flex;gap:8px;align-items:center;justify-content:space-between;flex-wrap:wrap;padding:8px 12px;font-size:13px;color:var(--muted)}
.gauge{height:10px;border-radius:99px;background:#e2e8f0;overflow:hidden;margin:4px 0 8px}
.gauge i{display:block;height:100%;border-radius:99px;background:var(--grad)}
#msg{display:none;padding:10px 12px;border-radius:12px;font-weight:600;font-size:13px;margin-bottom:10px;background:#fff;border:1px solid var(--line);box-shadow:var(--shadow)}
#msg.ok{display:block;border-color:#22c55e;background:#f0fdf4}#msg.err{display:block;border-color:#ef4444;background:#fef2f2}
.modal{position:fixed;inset:0;background:rgba(15,23,42,.55);-webkit-backdrop-filter:blur(3px);backdrop-filter:blur(3px);display:none;align-items:center;justify-content:center;padding:16px;z-index:60}
.modal.open{display:flex}.modal .panel{width:100%;max-width:420px;box-shadow:var(--shadow-lg)}
.modal form{display:flex;flex-direction:column;gap:8px;padding:12px}
.modal form input,.modal form select{width:100%}
.drawer{position:fixed;inset:0;z-index:60;display:none}
.drawer.open{display:block}.drawer .scrim{position:absolute;inset:0;background:rgba(15,23,42,.55);-webkit-backdrop-filter:blur(3px);backdrop-filter:blur(3px)}
.drawer .box{position:absolute;right:0;top:0;bottom:0;width:min(420px,92vw);background:#fff;padding:16px;overflow:auto;border-radius:16px 0 0 16px;box-shadow:-12px 0 30px rgba(15,23,42,.2)}
.uptime-box{background:linear-gradient(135deg,#312e81,#7c3aed);color:#fff;border-radius:12px;padding:12px;font-size:19px;font-weight:800;text-align:center;margin:8px 0;box-shadow:0 8px 20px rgba(124,58,237,.35)}
.note{background:linear-gradient(180deg,#f8fafc,#eef2ff);border:1px solid var(--line);border-radius:12px;padding:10px;font-size:13px;color:var(--muted)}
.note code{background:rgba(99,102,241,.12);border-radius:6px;padding:2px 6px;font-size:12px}
/* Beautiful diagram cards — every page */
.stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:9px;margin-bottom:10px}
/* Dashboard: Online Now, Cookies, Total Users, Generate in one row. */
#dashStats{grid-template-columns:repeat(4,1fr)}
/* NAS page: 3 cards in a row on top — Routers, Online, NAS Type. */
#nasStats{grid-template-columns:repeat(3,1fr)}
/* NAS router cards: one per row, full width. */
.router-grid{display:grid;grid-template-columns:1fr;gap:10px;margin-bottom:10px}
/* Gradient theme colours: each card is tinted by its own --c — gradient
   background, gradient stripe, gradient icon chip, gradient number, a
   soft colour glow and a big faint icon watermark at the top-right. */
.stat-card{background:linear-gradient(145deg,#ffffff,color-mix(in srgb,var(--c,#009688) 10%,#ffffff) 55%,color-mix(in srgb,var(--c,#009688) 18%,#ffffff));border:1px solid color-mix(in srgb,var(--c,#009688) 30%,#e6e9f2);border-radius:16px;padding:11px 13px 10px;position:relative;overflow:hidden;cursor:pointer;box-shadow:0 2px 4px rgba(15,23,42,.08),0 12px 26px rgba(15,23,42,.12),inset 0 1px 0 #fff;transition:transform .18s ease,box-shadow .18s ease}
.stat-card:hover{transform:translateY(-4px) scale(1.02);box-shadow:0 6px 10px rgba(15,23,42,.10),0 22px 38px color-mix(in srgb,var(--c,#009688) 32%,rgba(15,23,42,.16)),inset 0 1px 0 #fff}
.stat-card:active{transform:translateY(-1px) scale(1.01)}
.stat-card:before{content:'';position:absolute;left:0;top:0;bottom:0;width:5px;background:linear-gradient(180deg,var(--c,#009688),color-mix(in srgb,var(--c,#009688) 55%,#ffffff))}
.stat-card:after{content:'';position:absolute;right:-28px;top:-28px;width:100px;height:100px;border-radius:50%;background:radial-gradient(circle,color-mix(in srgb,var(--c,#009688) 28%,transparent),transparent 70%);pointer-events:none}
.stat-card .bg-ic{position:absolute;right:10px;top:8px;font-size:46px;line-height:1;opacity:.12;pointer-events:none}
.stat-card .ic{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;font-size:19px;background:linear-gradient(135deg,color-mix(in srgb,var(--c,#009688) 32%,#ffffff),color-mix(in srgb,var(--c,#009688) 14%,#ffffff));margin-bottom:8px;box-shadow:0 6px 14px color-mix(in srgb,var(--c,#009688) 38%,transparent),inset 0 1px 0 rgba(255,255,255,.7);position:relative;z-index:1}
.stat-card .num{font-size:24px;font-weight:800;line-height:1.1;background:linear-gradient(135deg,var(--c,#009688),color-mix(in srgb,var(--c,#009688) 55%,#1e293b));-webkit-background-clip:text;background-clip:text;color:transparent;position:relative;z-index:1}
.stat-card .lbl{font-size:12px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;position:relative;z-index:1}
.stat-card .sub{font-size:12px;color:#94a3b8;margin-top:4px;position:relative;z-index:1}
.diag-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:10px;margin-bottom:10px}
.if-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
/* Every card like the stat cards in the photo — strong gradient backgrounds
   in the card's own colour (--c, falling back to the theme brand): gradient
   background tint, gradient stripe on the left, soft colour glow and a big
   faint icon watermark at the top-right, and a gradient heading with a
   gradient icon chip. Applies to diagram cards, interface cards, the device
   header card and the Total Sale card (they are all .diag-card). */
.diag-card{background:linear-gradient(145deg,#ffffff,color-mix(in srgb,var(--c,var(--brand)) 10%,#ffffff) 55%,color-mix(in srgb,var(--c,var(--brand)) 18%,#ffffff));border:1px solid color-mix(in srgb,var(--c,var(--brand)) 30%,#e6e9f2);border-radius:var(--r);padding:11px;box-shadow:0 2px 4px rgba(15,23,42,.08),0 12px 26px rgba(15,23,42,.12),inset 0 1px 0 #fff;position:relative;overflow:hidden}
.diag-card:before{content:'';position:absolute;left:0;top:0;bottom:0;width:5px;background:linear-gradient(180deg,var(--c,var(--brand)),color-mix(in srgb,var(--c,var(--brand)) 55%,#ffffff))}
.diag-card:after{content:'';position:absolute;right:-28px;top:-28px;width:100px;height:100px;border-radius:50%;background:radial-gradient(circle,color-mix(in srgb,var(--c,var(--brand)) 26%,transparent),transparent 70%);pointer-events:none}
.diag-card .bg-ic{position:absolute;right:10px;top:8px;font-size:46px;line-height:1;opacity:.12;pointer-events:none}
.diag-card h3{margin:0 0 9px;font-size:15px;font-weight:800;display:flex;align-items:center;gap:8px;background:linear-gradient(90deg,var(--c,var(--brand)),color-mix(in srgb,var(--c,var(--brand)) 55%,#1e293b));-webkit-background-clip:text;background-clip:text;color:transparent;position:relative;z-index:1}
.diag-card h3 .h-ic{display:inline-grid;place-items:center;width:26px;height:26px;flex:none;border-radius:8px;background:linear-gradient(135deg,color-mix(in srgb,var(--c,var(--brand)) 85%,#ffffff),var(--c,var(--brand)));font-size:14px;box-shadow:0 4px 10px color-mix(in srgb,var(--c,var(--brand)) 40%,transparent)}
.bar-row{display:flex;align-items:center;gap:10px;margin:6px 0;font-size:13px}
.bar-row .bl{width:110px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.bar-row .bt{flex:1;height:14px;background:#eef2ff;border-radius:99px;overflow:hidden}
.bar-row .bt i{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#22d3ee,#6366f1)}
.bar-row .bv{width:70px;text-align:right;font-weight:700}
.donut-wrap{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
.donut-legend{font-size:13px;line-height:1.7}
.donut-legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:6px}
.rings{display:flex;gap:14px;flex-wrap:wrap;justify-content:space-around;margin-top:9px}
.ring{text-align:center}
.ring .rl{font-size:12px;color:var(--muted);margin-top:4px;text-transform:uppercase;letter-spacing:.05em}
/* ---- Responsive: every screen ---- */
@media(max-width:1200px){.if-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:1024px){.diag-grid{grid-template-columns:repeat(auto-fit,minmax(240px,1fr))}}
@media(max-width:900px){
  .grid2{grid-template-columns:1fr}
  .sidebar{transform:translateX(-100%)}
  .sidebar.open{transform:translateX(0)}
  .main{margin-left:0;padding:10px}
  #dashStats{grid-template-columns:repeat(2,1fr)}
  .topbar{padding:6px 10px}
}
@media(max-width:640px){
  body{font-size:14px}
  .main{padding:8px}
  .panel{border-radius:14px;margin-bottom:10px}
  .panel-head{padding:7px 10px;font-size:13px}
  .panel-body{padding:10px}
  .stat-grid{gap:8px;margin-bottom:10px}
  .stat-card{padding:9px;border-radius:14px}
  .stat-card .bg-ic{font-size:34px;right:8px;top:6px}
  .stat-card .num{font-size:22px}
  .stat-card .ic{width:32px;height:32px;font-size:16px;border-radius:10px}
  .stat-card .num{font-size:20px}
  .stat-card .lbl{font-size:11px}
  .diag-card{padding:10px}
  .if-grid{grid-template-columns:1fr}
  .bar-row .bl{width:84px}
  .bar-row .bv{width:56px}
  table{font-size:12px}
  th,td{padding:6px}
  .icon-btn{height:32px;min-width:32px}
  .avatar{width:34px;height:34px;border-radius:10px}
  #dashDevice img,#ifDevice img{width:120px!important}
  .topbar .logo b{font-size:17px}
  .kv{font-size:12px}
  .modal .panel{max-width:100%}
}
@media(max-width:420px){
  #dashStats{grid-template-columns:repeat(2,1fr)}
  .stat-card .num{font-size:20px}
  .stat-card .lbl{font-size:10px}
  .btn-teal,.btn-white{min-height:40px}
}
@media print{body{background:#fff}.sidebar,.topbar,.stat-grid,.diag-grid,#formPanel,.pager,.note{display:none!important}.main{margin:0;padding:0}.panel{border:0;box-shadow:none}.panel-head{background:#26343d!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}}
</style>
</head>
<body>
<div id="splash"><div style="font-size:28px">⌒</div><div style="font-weight:800">MikroTik Control Panel</div><div style="color:#94a3b8;font-size:13px">Loading your control panel...</div><div class="spin"></div></div>

<!-- LOGIN -->
<div class="login-col" id="loginCol">
  <div class="brand"><img src="logo.png" alt="Future Networks Academy"></div>
  <div class="panel" id="loginCard" style="margin:0">
    <div class="auth-tabs" style="display:none"><button type="button" id="tabSignin">Sign In</button><button type="button" id="tabRegister">Register</button></div>
    <h2 id="authTitle">Welcome Back</h2><p class="sub" id="authSub"></p>
    <form id="authForm" autocomplete="off">
      <div id="fullNameWrap" class="hidden"><label for="fullName">Full Name</label><div class="field"><input id="fullName" autocapitalize="off"></div></div>
      <label for="username">Username</label><div class="field"><span class="ico"></span><input type="text" id="username" required autocapitalize="off" spellcheck="false"></div>
      <label for="password">Password</label><div class="field"><span class="ico"></span><input type="password" id="password" required><button type="button" class="eye" id="eyeBtn">👁</button></div>
      <div id="confirmWrap" class="hidden"><label for="confirmPassword">Confirm Password</label><div class="field"><input type="password" id="confirmPassword"></div></div>
      <div id="emailWrap" class="hidden"><label for="email">Email</label><div class="field"><input id="email" type="email" autocapitalize="off" spellcheck="false" placeholder="you@example.com"></div></div>
      <div id="telegramWrap" class="hidden"><label for="telegram">Telegram Username (required for OTP)</label><div class="field"><input id="telegram" autocapitalize="off" spellcheck="false" placeholder="@sajad_khan"></div></div>
      <div id="captchaWrap" class="hidden"><label for="captcha">Human check: What is <?php echo $captchaA; ?> + <?php echo $captchaB; ?>?</label><div class="field"><input id="captcha" inputmode="numeric" autocomplete="off" placeholder="Your answer"></div></div>
      <div id="termsWrap" class="check hidden"><input type="checkbox" id="terms"><span>I agree to the Terms of Service and Privacy Policy</span></div>
      <div class="link-row"><button type="button" id="forgotBtn">Forgot Password?</button><button type="button" id="authToggle">Create Account</button></div>
      <button class="btn-primary" id="authBtn">Login</button>
    </form>
    <p class="sub" id="authHint" style="text-align:center;margin:12px 0 0;color:#dc2626;font-size:13px"></p>
    <!-- Puzzle while waiting for approval — shown after a successful signup. -->
    <div id="pendingGame" class="hidden" style="margin-top:14px;border-top:1px solid #e6e9f2;padding-top:12px">
      <p style="font-weight:700;margin:0 0 4px;text-align:center">Till then, you can solve the problem. 🧩</p>
      <p class="sub" style="margin:0 0 10px;text-align:center">A quick 4×4 Sudoku — every row, column and 2×2 box must have 1, 2, 3 and 4.</p>
      <div id="sudokuGrid" style="display:grid;grid-template-columns:repeat(4,1fr);gap:4px;max-width:220px;margin:0 auto"></div>
      <div style="display:flex;gap:6px;justify-content:center;margin-top:10px;flex-wrap:wrap">
        <button type="button" class="sud-num" data-n="1">1</button>
        <button type="button" class="sud-num" data-n="2">2</button>
        <button type="button" class="sud-num" data-n="3">3</button>
        <button type="button" class="sud-num" data-n="4">4</button>
        <button type="button" class="sud-num" id="sudErase">⌫</button>
      </div>
      <div style="display:flex;gap:8px;justify-content:center;margin-top:10px">
        <button type="button" class="btn-teal" id="sudCheck" style="height:34px">Check</button>
        <button type="button" class="btn-white" id="sudNew" style="height:34px">New Puzzle</button>
      </div>
      <p class="sub" id="sudMsg" style="text-align:center;margin:10px 0 0;min-height:18px"></p>
    </div>
  </div>
</div>

<!-- APP -->
<div class="hidden" id="panel">
  <div class="sidebar" id="sidebar">
    <div class="sbrand"><img src="logo.png" alt="Future Networks Academy" style="width:100%;max-width:200px;height:auto;background:#fff;border-radius:8px;padding:6px"><small style="margin-top:6px">MIKROTIK CONTROL PANEL</small></div>
    <div style="height:10px"></div>
    <button class="menu active" data-view="dashboard">▦ Dashboard</button>
    <button class="menu" data-view="nas">🖥 NAS <span class="chev">›</span></button>
    <div class="submenu"><button data-view="nas">Routers List</button></div>
    <button class="menu" data-view="users">👥 Users <span class="chev">›</span></button>
    <div class="submenu"><button data-view="users">Users List</button><button data-view="online">Online Users</button><button data-view="cookies">Cookies</button><button data-view="hosts">Hosts</button><button data-view="bindings">IP Bindings</button></div>
    <button class="menu" data-view="cards">🎟 Cards System</button>
    <button class="menu" data-view="profiles">📋 Profiles</button>
    <button class="menu" data-view="vpn-secrets">🔐 VPN <span class="chev">›</span></button>
    <div class="submenu"><button data-view="vpn-secrets">PPP Secrets</button><button data-view="vpn-active">PPP Active</button><button data-view="vpn-wireguard">WireGuard</button><button data-view="vpn-ipsec">IPsec Peers</button><button data-view="vpn-ipsec-policies">IPsec Policies</button></div>
    <button class="menu" data-view="sales">📊 Report</button>
    <button class="menu" data-view="log">📋 Log <span class="chev">›</span></button>
    <div class="submenu"><button data-view="log">System Log</button></div>
    <button class="menu" data-view="tools">🛠 Tools</button>
    <button class="menu" data-view="settings">⚙️ Settings</button>
    <button class="menu hidden" id="adminMenu" onclick="window.open('admin.php','_blank')">🛡 Admin Panel ↗</button>
    <button class="menu" data-view="about">ℹ️ About</button>
    <div style="margin-top:auto;padding-top:16px">
      <div style="display:flex;gap:10px;align-items:center;background:linear-gradient(135deg,rgba(255,255,255,.16),rgba(255,255,255,.05));border:1px solid rgba(255,255,255,.12);border-radius:12px;padding:10px"><div class="avatar" id="avatarInit" style="background:#009688">SA</div><div style="flex:1;min-width:0"><div style="font-weight:700" id="sideUser">sami</div><div style="font-size:11px;color:#94a3b8" id="sideLogin">Last Login: —</div></div><button id="sideLogout" style="border:0;background:none;color:#60a5fa;font-size:12px">Sign Out</button></div>
    </div>
  </div>

  <div class="main" id="main">
    <div class="topbar">
      <button class="icon-btn" id="menuBtn">☰</button>
      <div style="flex:1"></div>
      <button class="icon-btn" id="globalSearchBtn">🔍 Search</button>
      <button class="icon-btn" id="bellBtn">🔔</button>
      <span style="position:relative">
        <button class="icon-btn" id="themeBtn" title="Theme colors">🎨</button>
        <span id="themeMenu" class="hidden" style="position:absolute;right:0;top:44px;z-index:60;background:#fff;border:1px solid var(--line);border-radius:12px;box-shadow:var(--shadow-lg);padding:10px;min-width:210px">
          <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.05em;padding:4px 6px 8px">Theme colors</div>
          <div id="themeList" style="display:grid;grid-template-columns:1fr 1fr;gap:8px"></div>
        </span>
      </span>
    </div>

    <div class="panel" style="margin-top:12px"><div class="panel-body" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      <b>Select a MikroTik:</b>
      <select id="router" style="flex:1;min-width:200px"></select>
      <button class="btn-teal" id="refreshBtn">↻ Refresh</button>
      <button class="btn-teal" id="addBtn">+ Add Router</button>
      <button class="btn-white hidden" id="adminBtn">Admin</button>
      <button class="btn-danger hidden" id="rebootBtn">Reboot</button>
      <span id="statusDot"><span class="badge grey" id="statusText">Not connected</span></span>
    </div></div>

    <div id="msg"></div>
    <div class="crumb" id="crumb">dashboard</div>

    <!-- DASHBOARD -->
    <div class="view" id="view-dashboard">
      <div id="dashDevice"></div>
      <div class="stat-grid" id="dashStats"></div>
      <div class="panel"><div class="panel-head">Reset Voucher — <span id="resetDashName">select a MikroTik</span><span class="spacer"></span><button class="btn-white" style="height:28px" id="dashResetAppBtn">Reset App ↗</button></div><div class="panel-body">
        <form id="dashResetForm" style="display:flex;gap:10px;flex-wrap:wrap"><input id="dashVoucher" placeholder="Voucher number" required autocapitalize="off" style="flex:1;min-width:180px"><button class="btn-teal">Reset Voucher</button></form>
        <p class="muted" id="dashResetResult"></p>
      </div></div>
      <div class="grid2">
        <div class="panel"><div class="panel-head">WAN — <span id="wanName">—</span><span id="wan2NameWrap"> / <span id="wan2Name">—</span></span></div><div class="panel-body" id="wanBody"><div class="muted">Select a MikroTik first.</div></div></div>
        <div class="panel"><div class="panel-head">LAN — <span id="lanName">—</span></div><div class="panel-body" id="lanBody"><div class="muted">Select a MikroTik first.</div></div></div>
      </div>
      <div class="grid2">
        <div class="panel"><div class="panel-head">Users by Profile</div><div class="panel-body" id="dashProfileBody"><div class="muted">Select a MikroTik first.</div></div></div>
        <div class="panel"><div class="panel-head">Sale by Profile</div><div class="panel-body" id="saleProfileBody"><div class="muted">Select a MikroTik first.</div></div></div>
      </div>
      <div class="grid2">
        <div class="panel"><div class="panel-head">Finance &amp; Sales</div><div class="panel-body" id="financeBody"><div class="kv"><div>Profit</div><b>0.00 $</b><div>Sales</div><b>0.00 $</b><div>Expenses</div><b>0.00 $</b><div>Debts</div><b>0.00 $</b></div></div></div>
        <div class="panel"><div class="panel-head">System Health</div><div class="panel-body" id="healthBody"><div class="muted">Select a MikroTik first.</div></div></div>
      </div>
    </div>

    <!-- NAS — router cards only, one per row (no NAS List table, no Reset Voucher panel). -->
    <div class="view hidden" id="view-nas">
      <div class="stat-grid" id="nasStats"></div>
      <div id="nasDiagrams"></div>
    </div>

    <!-- USERS / ONLINE / CARDS / REPORTS / LOG / TOOLS : one table panel, reused -->
    <div class="view hidden" id="view-table">
      <div class="stat-grid" id="tableStats"></div>
      <div id="ifDevice"></div>
      <div class="diag-grid" id="tableDiagrams"></div>
      <div class="panel hidden" id="formPanel"><div class="panel-head" id="formTitle">Add</div><div class="panel-body" id="formBody"></div></div>
      <div class="panel" id="tablePanel"><div class="panel-head"><span id="tableTitle">Users Table</span><span class="spacer"></span><span>🔍</span></div>
      <div class="panel-body" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        <span id="statusLegend" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center"></span>
        <span style="position:relative;display:inline-block">
          <button class="btn-teal" id="tableActions">Actions ▾</button>
          <span id="actionsMenu" class="hidden" style="position:absolute;left:0;top:40px;z-index:50;background:#fff;border:1px solid #e2e8f0;border-radius:8px;box-shadow:0 10px 30px rgba(15,23,42,.18);min-width:220px;padding:6px"></span>
        </span>
        <span id="bulkBar" class="hidden" style="display:flex;gap:6px;align-items:center">
          <b id="bulkCount" style="font-size:13px"></b>
          <button class="btn-teal" id="bulkEnable" style="height:32px">Enable</button>
          <button class="btn-danger" id="bulkDisable" style="height:32px">Disable</button>
          <button class="btn-danger" id="bulkDelete" style="height:32px">Delete</button>
          <button class="btn-white" id="bulkPrint" style="height:32px">🖨 Print</button>
          <button class="btn-white" id="bulkPrintQr" style="height:32px">QR</button>
          <button class="btn-white" id="bulkPrintSmall" style="height:32px">Small</button>
        </span>
        <select id="userProfileFilter" class="hidden" style="min-width:130px"><option value="">All profiles</option></select>
        <select id="vpnServiceFilter" class="hidden" style="min-width:130px"><option value="">All services</option><option value="pptp">PPTP</option><option value="l2tp">L2TP</option><option value="sstp">SSTP</option><option value="pppoe">PPPoE</option><option value="ovpn">OVPN</option><option value="any">any</option></select>
        <select id="wgIfaceFilter" class="hidden" style="min-width:130px"><option value="">All interfaces</option></select>
        <input id="search" placeholder="Search…" style="flex:1;min-width:180px">
        <span class="muted" id="count"></span>
      </div>
      <div class="tbl"><table><thead id="thead"></thead><tbody id="tbody"></tbody></table></div>
      <div class="pager"><span id="tablePager"></span><span style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><button class="btn-white" style="height:30px" id="pagePrev">‹ Prev</button><span id="pageInfo"></span><button class="btn-white" style="height:30px" id="pageNext">Next ›</button><label>Show <select id="perPageSel" style="height:30px"><option value="10">10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option><option value="all">All</option></select> entries</label></span></div></div>
      <div class="panel" id="voucherPanel"><div class="panel-head">Quick Voucher Reset</div><div class="panel-body"><form id="resetForm" style="display:flex;gap:10px;flex-wrap:wrap"><input id="voucher" placeholder="Voucher number" required autocapitalize="off" style="flex:1;min-width:180px"><button class="btn-teal">Reset Voucher</button></form></div></div>
    </div>

    <!-- SETTINGS / ABOUT -->
    <div class="view hidden" id="view-settings">
      <div class="panel"><div class="panel-head">Settings</div><div class="panel-body"><p>Account: <b id="settingsUser"></b> <span class="badge green" id="settingsAdmin">User</span></p><p><button class="btn-teal" onclick="location.href='admin.php'">Open Admin Panel</button></p><p class="muted">Admin can add users, approve users, change passwords and manage any user's routers in admin.php.</p></div></div>
    </div>
    <div class="view hidden" id="view-about">
      <div class="panel"><div class="panel-head">About</div><div class="panel-body"><p><b>MT-API v1.0</b> — MikroTik Control Panel, PHP + RouterOS API.</p><p class="muted">Router passwords stay on the server. Menus unlock after you select a MikroTik.</p></div></div>
    </div>

    <!-- ADMIN PANEL (admin only) -->
    <div class="view hidden" id="view-admin">
      <div class="panel"><div class="panel-head">Admin Panel — Users &amp; MikroTiks</div><div class="panel-body">
        <div id="adminPending"></div>
        <h3 style="margin:4px 0 8px">Add User</h3>
        <form id="adminAddUserForm" style="display:flex;gap:8px;flex-wrap:wrap"><input id="auName" placeholder="Username" required style="flex:1;min-width:120px"><input id="auPass" type="password" placeholder="Password (min 4 chars)" required style="flex:1;min-width:120px"><input id="auTelegram" placeholder="Telegram @username (optional)" autocapitalize="off" style="flex:1;min-width:140px"><button class="btn-teal">+ Add User</button></form>
        <h3 style="margin:16px 0 8px">Users</h3>
        <div id="adminUserList"></div>
        <h3 style="margin:16px 0 8px">All MikroTiks <span class="muted" style="font-weight:400">(every user — only the admin and the owner can see a router)</span></h3>
        <div id="adminMtList"></div>
      </div></div>
    </div>

    <p class="muted" style="text-align:center">MT-API v1.0 © 2026 Future Networks Academy</p>
  </div>
</div>

<!-- ADD ROUTER -->
<div class="modal" id="addModal"><div class="panel"><div class="panel-head">Add MikroTik</div>
  <form id="addForm" autocomplete="off">
    <input id="aName" placeholder="Name — e.g. camp1" required>
    <input id="aHotspot" placeholder="Hotspot name on vouchers — e.g. 5G-INTERNET" autocapitalize="off">
    <input id="aHost" placeholder="IP / DNS — e.g. sasd123.sn.mynetname.net" required autocapitalize="off">
    <input id="aPort" type="number" value="8728" required>
    <input id="aUser" value="api" required autocapitalize="off">
    <input id="aPass" type="password" placeholder="Router API password" required>
    <button type="button" class="btn-white" id="loadIfBtn" style="width:100%">↻ Load interface names from this MikroTik</button>
    <input id="aWan" list="ifList" placeholder="WAN port — type the exact name, e.g. ether1" autocapitalize="off">
    <input id="aWan2" list="ifList" placeholder="WAN 2 port — optional" autocapitalize="off">
    <input id="aLan" list="ifList" placeholder="LAN port — type the exact name, e.g. bridge" autocapitalize="off">
    <datalist id="ifList"></datalist>
    <button class="btn-teal" style="width:100%">Submit</button>
    <button type="button" class="btn-white" id="addCancel" style="width:100%">Cancel</button>
  </form>
</div></div>

<!-- HEALTH DRAWER -->
<div class="drawer" id="healthDrawer"><div class="scrim" id="healthScrim"></div><div class="box">
  <div style="display:flex;align-items:center"><div><h2 style="margin:0">Router Health</h2><div class="muted" id="healthSub"></div></div><button class="icon-btn" id="healthClose" style="margin-left:auto">×</button></div>
  <div class="rings" id="healthRings"></div>
  <p><b>Uptime</b></p><div class="uptime-box" id="hUptime">—</div>
  <p><b>Active Users</b> <span style="float:right" id="hActive">—</span></p>
  <div class="note">CPU and Memory are reported as a percentage of capacity. A low value means the router is healthy.</div>
</div></div>

<script>
setTimeout(()=>document.getElementById('splash').classList.add('hide'),600);
const $=id=>document.getElementById(id);
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const token=()=>localStorage.getItem('mt-token')||'';
const isAdmin=()=>localStorage.getItem('mt-is-admin')==='1';
let selected=null, fleetList=[], cache=[], view='dashboard', page=1, perPage=10, totalRows=0, pageCount=1, statusFilter='', profileFilter='', serviceFilter='', vpnStatusFilter='', wgIfaceFilter='', wgStatusFilter='', filteredRows=[], vpnActiveRows=[], wgRows=[];
// The router selector value is "owner:identity" for the admin (identities
// restart at 1 per user, so a plain "1" would match the wrong router —
// e.g. selecting P-Food (someone's #1) would find AL-Quoz (admin's #1)).
// Resolve it properly here; every name/host lookup must use this.
function findSelectedRouter(){
  if(!selected)return null;
  if(String(selected).includes(':')){
    const [o,id]=String(selected).split(':');
    return fleetList.find(c=>String(c.identity)===id&&(!c.owner||c.owner===o))||null;
  }
  return fleetList.find(c=>String(c.identity)===String(selected))||null;
}
function routerSlug(name){return String(name||'').toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'').slice(0,32);}
function showMsg(t,ok){const m=$('msg');m.textContent=t;m.className=ok?'ok':'err';}
function fmtBits(b){b=+b||0;return b>=1e9?(b/1e9).toFixed(2)+' Gbps':b>=1e6?(b/1e6).toFixed(2)+' Mbps':b>=1e3?(b/1e3).toFixed(1)+' Kbps':b+' bps';}
function fmtBytes(b){b=+b||0;return b>=1073741824?(b/1073741824).toFixed(2)+' GB':b>=1048576?(b/1048576).toFixed(1)+' MB':b>=1024?(b/1024).toFixed(1)+' KB':b+' B';}
// Report date format: 01/DEC/2026 (DD/MON/YYYY, month in capitals).
function fmtReportDate(d){const m=['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];const p=String(d||'').split('-');if(p.length===3&&m[+p[1]-1])return p[2]+'/'+m[+p[1]-1]+'/'+p[0];return d;}
// Parse a picked date back to YYYY-MM-DD — accepts 01/DEC/2026,
// 01-Dec-2026, 01/12/2026 and 2026-12-01.
function parsePickedDate(s){
 s=String(s||'').trim();
 const mon={JAN:'01',FEB:'02',MAR:'03',APR:'04',MAY:'05',JUN:'06',JUL:'07',AUG:'08',SEP:'09',OCT:'10',NOV:'11',DEC:'12'};
 let m=s.match(/^(\d{1,2})[\/\- ]([A-Za-z]{3,9})[\/\- ](\d{4})$/);
 if(m){const mm=mon[m[2].slice(0,3).toUpperCase()];if(mm)return m[3]+'-'+mm+'-'+String(m[1]).padStart(2,'0');}
 m=s.match(/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/);
 if(m)return m[3]+'-'+String(m[2]).padStart(2,'0')+'-'+String(m[1]).padStart(2,'0');
 m=s.match(/^(\d{4})-(\d{2})-(\d{2})$/);
 if(m)return s;
 return '';
}
function fmtNum(n){return (+n||0).toLocaleString();}

// --- Beautiful diagram cards ---
const PALETTE=['#009688','#1DA1DB','#2563eb','#e2574c','#f59e0b','#7c3aed','#16a34a','#ec4899'];
function statCard(ic,label,num,sub,color,view){return `<div class="stat-card" style="--c:${color}" ${view?`onclick="showView('${view}')" title="Open ${esc(label)}"`:''}><div class="bg-ic">${ic}</div><div class="ic">${ic}</div><div class="num">${num}</div><div class="lbl">${esc(label)}</div><div class="sub">${esc(sub||'')}</div></div>`;}
// The 4 dashboard cards (2nd row): Online Now, Cookies, Total Users,
// Generate — reused on the Dashboard, Users list, Online Users and
// Cards System pages so every page shows the same cards.
function dashCardsHTML(totalUsers,onlineCount,cookieCount){
 return statCard('🟢','Online Now',onlineCount,'','#16a34a','online')+statCard('🍪','Cookies',cookieCount,'','#8b5cf6','cookies')+statCard('👥','Total Users',totalUsers,'','#009688','users')+statCard('🎟','Generate',totalUsers,'','#e2574c','cards');
}
async function loadDashCards(el){
 const [u,a,c]=await Promise.all([api('hotspot_users'),api('hotspot_active'),api('cookies')]);
 const totalUsers=u.success?(u.total||(u.data||[]).length):0;
 const onlineCount=a.success?(a.data||[]).length:0;
 const cookieCount=c.success?(c.data||[]).length:0;
 if(el)el.innerHTML=dashCardsHTML(totalUsers,onlineCount,cookieCount);
 return {totalUsers,onlineCount,cookieCount};
}
// RouterOS uptime like "2d5h30m10s" → seconds.
function uptimeSecs(s){let t=0;String(s||'').replace(/(\d+)([wdhms])/g,(m,n,u)=>{t+=+n*({w:604800,d:86400,h:3600,m:60,s:1}[u]||0);return '';});return t;}
// RouterOS API returns booleans as "true"/"false" strings, not "yes"/"no".
// (The DISABLED column shows the raw "true" — that is the proof.) Every
// disabled check must use this helper, or disabled rows are never recognised.
function isDis(v){return v==='yes'||v==='true'||v===true;}
// Diagram cards get their own colour + icon, like the stat cards in the
// photo: green Online, purple Cookies, teal Users, red Generate…
const DIAG_STYLE={'Users by Profile':['#009688','👥'],'Sale by Profile':['#8b5cf6','💰'],'Sessions by Profile':['#16a34a','🟢'],'Cookies by User':['#8b5cf6','🍪'],'Traffic Share':['#2563eb','📊'],'Logs by Topic':['#64748b','📋'],'Total Sale':['#16a34a','💰'],'Router Fleet':['#6366f1','🖥'],'Hosts by Server':['#2563eb','📡'],'Bindings by Type':['#7c3aed','🔗']};
function diagStyle(title){return DIAG_STYLE[title]||['#6366f1','📊'];}
function donutCard(title,parts){
 const total=parts.reduce((s,p)=>s+p.v,0)||1;let off=25;
 const segs=parts.map((p,i)=>{const len=p.v/total*100;const s=`<circle r="15.9" cx="21" cy="21" fill="transparent" stroke="${PALETTE[i%PALETTE.length]}" stroke-width="6" stroke-dasharray="${len} ${100-len}" stroke-dashoffset="${off}"/>`;off-=len;return s;}).join('');
 const [c,ic]=diagStyle(title);
 return `<div class="diag-card" style="--c:${c}"><div class="bg-ic">${ic}</div>${title?`<h3><span class="h-ic">${ic}</span>${esc(title)}</h3>`:''}<div class="donut-wrap"><svg viewBox="0 0 42 42" width="120" height="120">${segs}<text x="21" y="23" text-anchor="middle" font-size="8" font-weight="800" fill="#26343d">${total}</text></svg><div class="donut-legend">${parts.map((p,i)=>`<div><i style="background:${PALETTE[i%PALETTE.length]}"></i>${esc(p.k)} — <b>${p.v}</b></div>`).join('')}</div></div></div>`;
}
function barCard(title,items,fmt){
 const max=Math.max(...items.map(i=>i.v),1);
 const [c,ic]=diagStyle(title);
 return `<div class="diag-card" style="--c:${c}"><div class="bg-ic">${ic}</div><h3><span class="h-ic">${ic}</span>${esc(title)}</h3>${items.map(i=>`<div class="bar-row"><span class="bl">${esc(i.k)}</span><span class="bt"><i style="width:${Math.round(i.v/max*100)}%"></i></span><span class="bv">${fmt?fmt(i.v):i.v}</span></div>`).join('')||'<p class="muted">No data available</p>'}</div>`;
}
function countBy(rows,key){const m={};rows.forEach(r=>{const k=r[key]||'—';m[k]=(m[k]||0)+1;});return Object.entries(m).map(([k,v])=>({k,v})).sort((a,b)=>b.v-a.v);}
// System Health rings — SAS style: CPU green, Memory yellow, Disk orange.
// Total Users is always from /ip/hotspot/user (hotspot_users), not from active sessions.
function ring(pct,label,color){
 const p=Math.max(0,Math.min(100,+pct||0));const c=2*Math.PI*15.9;
 return `<div class="ring"><svg viewBox="0 0 42 42" width="96" height="96"><circle r="15.9" cx="21" cy="21" fill="transparent" stroke="#e2e8f0" stroke-width="5"/><circle r="15.9" cx="21" cy="21" fill="transparent" stroke="${color}" stroke-width="5" stroke-linecap="round" stroke-dasharray="${p/100*c} ${c}" transform="rotate(-90 21 21)"/><text x="21" y="23" text-anchor="middle" font-size="8" font-weight="800" fill="#26343d">${p}%</text></svg><div class="rl">${esc(label)}</div></div>`;
}
// VPN summary cards — Total / Active / Disabled. Total + Disabled come
// from /ppp/secret, Active from /ppp/active (the live connections).
// Pass the rows already loaded for this view (or null to fetch them).
async function vpnCardsHTML(secrets,active){
 if(!secrets){const d=await api('ppp_secrets');secrets=d.success?(d.data||[]):[];}
 if(!active){const d=await api('ppp_active');active=d.success?(d.data||[]):[];}
 const dis=secrets.filter(r=>isDis(r.disabled)).length;
 return statCard('🔐','Total',secrets.length,'PPP secrets','#7c3aed','vpn-secrets')+statCard('🟢','Active',active.length,'VPN users connected now','#16a34a','vpn-active')+statCard('⛔','Disabled',dis,'secrets turned off','#e2574c','vpn-secrets');
}
async function renderDiagrams(view,data){
 const stats=$('tableStats'),diags=$('tableDiagrams');if(!stats)return;
 if(view==='users'){
  // Cards are the dashboard's 2nd row; the Users by Profile diagram is gone.
  await loadDashCards(stats);
  diags.innerHTML='';
 } else if(view==='cookies'){
  stats.innerHTML=statCard('🍪','Cookies',data.length,'logged-in vouchers','#8b5cf6');
  diags.innerHTML=donutCard('Cookies by User',countBy(data,'user').slice(0,8));
 } else if(view==='online'||view==='reports-sessions'){
  // Same dashboard cards; Sessions by Profile counts ALL profiles on the
  // MikroTik (0 sessions for profiles nobody is on right now).
  await loadDashCards(stats);
  const pr=await api('profiles');
  const counts=countBy(data,'_profile');
  let all=pr.success?(pr.data||[]).map(p=>({k:p.name,v:(counts.find(c=>c.k===p.name)||{v:0}).v})):[];
  counts.forEach(c=>{if(!all.some(a=>a.k===c.k))all.push(c);});
  diags.innerHTML=barCard('Sessions by Profile',all);
 } else if(view==='reports-traffic'){
  const items=data.map(r=>({k:r.name,v:+r.rx+ +r.tx}));const total=items.reduce((s,i)=>s+i.v,0);
  stats.innerHTML=statCard('📊','Total Traffic',fmtBits(total),'RX + TX bits/sec','#009688')+statCard('🔌','Interfaces',data.length,'monitored','#2563eb');
  diags.innerHTML=donutCard('Traffic Share',items.slice(0,6));
 } else if(view==='sales'){
  // Total Sale and Sale by Profile in the same row — 2 cards.
  stats.innerHTML='';
  const totAed=data.reduce((s,r)=>s+(+r.price||0),0);
  diags.innerHTML=`<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px"><div class="diag-card" style="--c:#16a34a"><div class="bg-ic">💰</div><h3><span class="h-ic">💰</span>Total Sale</h3><div style="font-size:30px;font-weight:800;background:linear-gradient(135deg,#16a34a,#059669);-webkit-background-clip:text;background-clip:text;color:transparent">${totalRows||data.length}</div><div class="muted">vouchers sold</div><div style="font-size:20px;font-weight:800;color:#009688;margin-top:8px">${totAed.toFixed(2)} AED</div></div>${donutCard('Sale by Profile',countBy(data,'profile'))}</div>`;
 } else if(view==='log'){
  const byT=countBy(data,'topics');stats.innerHTML=statCard('📋','Log Entries',data.length,'last 200','#26343d');
  diags.innerHTML=donutCard('Logs by Topic',byT.slice(0,8));
 } else if(view==='hosts'){
  stats.innerHTML=statCard('📡','Hosts',data.length,'devices seen on the hotspot','#2563eb');
  diags.innerHTML=donutCard('Hosts by Server',countBy(data,'server').slice(0,8));
 } else if(view==='bindings'){
  const dis=data.filter(r=>isDis(r.disabled)).length;
  stats.innerHTML=statCard('🔗','IP Bindings',data.length,'MAC / IP pairs','#7c3aed')+statCard('⛔','Disabled',dis,'bindings turned off','#e2574c');
  diags.innerHTML=donutCard('Bindings by Type',countBy(data,'type').slice(0,8));
 } else if(view==='vpn-secrets'){
  // Total / Active / Disabled — Total + Disabled from /ppp/secret,
  // Active from /ppp/active (the live connections). Search "pptp"
  // filters the table by service. No diagram — the Secrets by Service
  // donut was removed at Sami's request.
  stats.innerHTML=await vpnCardsHTML(data,null);
  diags.innerHTML='';
 } else if(view==='vpn-active'){
  // Same 3 cards as PPP Secrets. No donut — the live connection cards
  // (loadVpnActiveCards) fill the diagrams area instead.
  stats.innerHTML=await vpnCardsHTML(null,data);
  diags.innerHTML='';
 } else if(view==='vpn-wireguard'){
  // Same 3 cards as the PPP pages (Total / Active / Disabled). No donut
  // — the peer cards (loadWgCards) fill the diagrams area instead.
  stats.innerHTML=wgCardsHTML(data);
  diags.innerHTML='';
 } else if(view==='vpn-ipsec'){
  const dis=data.filter(r=>isDis(r.disabled)).length;
  stats.innerHTML=statCard('🔒','IPsec Peers',data.length,'configured peers','#6366f1')+statCard('⛔','Disabled',dis,'peers turned off','#e2574c');
  diags.innerHTML=donutCard('Peers by Profile',countBy(data,'profile').slice(0,8));
 } else if(view==='vpn-ipsec-policies'){
  const dis=data.filter(r=>isDis(r.disabled)).length;
  stats.innerHTML=statCard('📜','IPsec Policies',data.length,'configured policies','#0ea5e9')+statCard('⛔','Disabled',dis,'policies turned off','#e2574c');
  diags.innerHTML=donutCard('Policies by Action',countBy(data,'action').slice(0,8));
 } else if(view==='profiles'){
  // Profiles page: no stat card, no diagram — just the table, then the form.
  stats.innerHTML='';diags.innerHTML='';
 } else if(view==='tools'){
  // Interfaces page: no top cards — one live card per interface instead
  // (loaded by loadInterfaceCards() below).
  stats.innerHTML='';diags.innerHTML='';
 } else if(view==='tools-health'||view==='tools-resources'){
  stats.innerHTML=statCard('🖥','Interfaces / Resources',data.length,'rows','#009688');diags.innerHTML='';
 } else {stats.innerHTML=statCard('📄','Rows',data.length,'in this view','#009688');diags.innerHTML='';}
}
// --- Auth ---
let reg=false;
function setAuthMode(r){reg=r;$('authTitle').textContent=r?'Create Account':'Welcome Back';$('authBtn').textContent=r?'Create Account':'Login';$('authToggle').textContent=r?'Back to Sign In':'Create Account';$('fullNameWrap').classList.toggle('hidden',!r);$('confirmWrap').classList.toggle('hidden',!r);$('termsWrap').classList.toggle('hidden',!r);$('emailWrap').classList.toggle('hidden',!r);$('telegramWrap').classList.toggle('hidden',!r);$('captchaWrap').classList.toggle('hidden',!r);const pg=$('pendingGame');if(pg)pg.classList.add('hidden');}
$('tabSignin').onclick=()=>setAuthMode(false);$('tabRegister').onclick=()=>setAuthMode(true);$('authToggle').onclick=()=>setAuthMode(!reg);
function authMsg(t,c){const h=$('authHint');h.style.color=c||'#dc2626';h.textContent=t;}
// Forgot password: ask for the username, email a reset link to the
// address given at signup (forgot.php). No account? No email on file?
// The message stays generic so usernames cannot be probed.
$('forgotBtn').onclick=async()=>{
  const u=prompt('Enter your username to reset your password:');
  if(!u)return;
  authMsg('Sending reset link…','#64748b');
  try{
    const r=await fetch('forgot.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({username:u.trim()})});
    const d=await r.json();
    authMsg(d.message||'Reset link sent.',d.success?'#16a34a':'#dc2626');
  }catch(err){authMsg('Could not reach the server. Please try again.');}
};
$('eyeBtn').onclick=()=>{const p=$('password');p.type=p.type==='password'?'text':'password';};
$('authForm').onsubmit=async e=>{e.preventDefault();
 if(reg){
   if($('password').value!==$('confirmPassword').value){authMsg('Passwords do not match.');return;}
   if(!$('terms').checked){authMsg('Please agree to the Terms to continue.');return;}
   const em=$('email').value.trim();
   if(!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em)){authMsg('Please enter a valid email address.');return;}
   const tg=$('telegram').value.trim().replace(/^@/,'');
   if(!/^[a-z0-9_]{5,32}$/i.test(tg)){authMsg('Please enter your Telegram username (e.g. @sajad_khan) — you will verify with an OTP on Telegram.');return;}
   if($('captcha').value.trim()===''){authMsg('Please answer the human check.');return;}
 }
 // Always give feedback: the old code showed nothing at all when the
 // request failed (no message on signup, not even on login).
 authMsg(reg?'Creating your account…':'Signing in…','#64748b');
 let d=null;
 try{
   const body={username:$('username').value.trim(),password:$('password').value};
   if(reg){body.email=$('email').value.trim();body.telegram_username=$('telegram').value.trim();body.captcha=$('captcha').value.trim();}
   const r=await fetch(reg?'register.php':'login.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(body)});
   d=await r.json();
 }catch(err){authMsg('Could not reach the server. Please try again.');return;}
 if(d.success&&!reg){localStorage.setItem('mt-token',d.token);localStorage.setItem('mt-username',d.username);localStorage.setItem('mt-is-admin',d.is_admin?'1':'0');showPanel();}
 else if(d.success&&reg&&d.needs_otp){
   // Telegram OTP flow: save the verify secret for the verify page,
   // then go there — it polls until the bot links + approves you.
   try{sessionStorage.setItem('mt-verify-secret',d.verify_secret||'');}catch(e){}
   location.href=d.redirect||('verify_otp.php?user='+encodeURIComponent(d.username||$('username').value.trim()));
 }
 else if(d.success&&reg){setAuthMode(false);$('password').value='';$('confirmPassword').value='';$('email').value='';$('telegram').value='';$('captcha').value='';$('terms').checked=false;authMsg(d.message||'Account created. Now sign in.','#16a34a');showPendingGame();}
 else{authMsg(d.message||(reg?'Account could not be created.':'Sign in failed.'));if(d.message&&d.message.indexOf('waiting for admin approval')!==-1)showPendingGame();}
};
// --- 4x4 Sudoku to play while waiting for approval ---
let sudSol=[],sudSel=null;
function sudShuffle(a){for(let i=a.length-1;i>0;i--){const j=Math.floor(Math.random()*(i+1));[a[i],a[j]]=[a[j],a[i]];}return a;}
function sudNew(){
  const base=[[1,2,3,4],[3,4,1,2],[2,1,4,3],[4,3,2,1]];
  const digits=sudShuffle([1,2,3,4]);
  let g=base.map(r=>r.map(v=>digits[v-1]));
  if(Math.random()<.5)[g[0],g[1]]=[g[1],g[0]];
  if(Math.random()<.5)[g[2],g[3]]=[g[3],g[2]];
  if(Math.random()<.5){const t=g.slice(0,2);g=g.slice(2).concat(t);}
  // One column order for ALL rows (a different order per row would break the grid).
  let perm=[0,1,2,3];
  if(Math.random()<.5){const t=perm[0];perm[0]=perm[1];perm[1]=t;}
  if(Math.random()<.5){const t=perm[2];perm[2]=perm[3];perm[3]=t;}
  if(Math.random()<.5)perm=perm.slice(2).concat(perm.slice(0,2));
  g=g.map(r=>perm.map(i=>r[i]));
  sudSol=g;
  // Remove 6 cells (10 givens) — quick to solve, near-unique.
  const cells=sudShuffle([...Array(16).keys()]).slice(0,6);
  const grid=$('sudokuGrid');
  grid.innerHTML='';
  sudSel=null;
  $('sudMsg').textContent='';
  g.forEach((row,i)=>row.forEach((v,j)=>{
    const b=document.createElement('button');
    b.type='button';
    const idx=i*4+j;
    if(cells.includes(idx)){b.textContent='';b.dataset.r=i;b.dataset.c=j;}
    else{b.textContent=v;b.classList.add('given');}
    if(j%2===1)b.classList.add('br');
    if(i%2===1)b.classList.add('bb');
    b.onclick=()=>{if(b.classList.contains('given'))return;document.querySelectorAll('#sudokuGrid button').forEach(x=>x.classList.remove('sel'));b.classList.add('sel');sudSel=b;};
    grid.appendChild(b);
  }));
}
document.querySelectorAll('.sud-num').forEach(b=>b.onclick=()=>{if(b.id==='sudErase'){if(sudSel){sudSel.textContent='';sudSel.classList.remove('wrong','ok');}return;}if(sudSel){sudSel.textContent=b.dataset.n;sudSel.classList.remove('wrong','ok');}});
$('sudCheck').onclick=()=>{
  let allOk=true,filled=true;
  document.querySelectorAll('#sudokuGrid button').forEach(b=>{
    if(b.classList.contains('given'))return;
    const r=+b.dataset.r,c=+b.dataset.c;
    if(!b.textContent){filled=false;allOk=false;return;}
    const ok=+b.textContent===sudSol[r][c];
    b.classList.toggle('wrong',!ok);b.classList.toggle('ok',ok);
    if(!ok)allOk=false;
  });
  const m=$('sudMsg');
  if(allOk&&filled){m.style.color='#16a34a';m.textContent='🎉 Solved! Well done.';}
  else if(!filled){m.style.color='#dc2626';m.textContent='Fill every empty cell first.';}
  else{m.style.color='#dc2626';m.textContent='Not quite — the red cells are wrong. Try again.';}
};
$('sudNew').onclick=sudNew;
function showPendingGame(){sudNew();$('pendingGame').classList.remove('hidden');}
function doLogout(){localStorage.removeItem('mt-token');localStorage.removeItem('mt-username');localStorage.removeItem('mt-is-admin');location.reload();}
$('sideLogout').onclick=doLogout;
function showPanel(){$('loginCol').classList.add('hidden');$('panel').classList.remove('hidden');if(isAdmin()){$('adminBtn').classList.remove('hidden');$('rebootBtn').classList.remove('hidden');$('adminMenu').classList.remove('hidden');}
 const u=localStorage.getItem('mt-username')||'sami';$('sideUser').textContent=u;$('settingsUser').textContent=u;$('settingsAdmin').textContent=isAdmin()?'Admin':'User';$('avatarInit').textContent=u.slice(0,2).toUpperCase();$('sideLogin').textContent='Last Login: '+new Date().toLocaleString();lockMenus();loadRouters();}
$('adminBtn').onclick=()=>window.open('admin.php','_blank');
$('dashResetForm').onsubmit=async e=>{e.preventDefault();if(!needRouter())return;const d=await api('voucher_reset',{voucher:$('dashVoucher').value.trim()});showMsg(d.message,!!d.success);$('dashResetResult').textContent=d.message||'';if(d.success)$('dashVoucher').value='';};
$('menuBtn').onclick=()=>$('sidebar').classList.toggle('open');
$('bellBtn').onclick=()=>showMsg('No new notifications.',true);
// Theme colors — 🎨 button in the top-right corner. Saved in localStorage,
// so the choice sticks on the next visit (login page included).
const THEMES=[
 {id:'aurora',label:'Aurora',sw:'linear-gradient(135deg,#6366f1,#8b5cf6,#06b6d4)'},
 {id:'ocean',label:'Ocean',sw:'linear-gradient(135deg,#0ea5e9,#0284c7,#06b6d4)'},
 {id:'sunset',label:'Sunset',sw:'linear-gradient(135deg,#f59e0b,#f97316,#f43f5e)'},
 {id:'forest',label:'Forest',sw:'linear-gradient(135deg,#10b981,#22c55e,#0d9488)'},
 {id:'rose',label:'Rose',sw:'linear-gradient(135deg,#ec4899,#d946ef,#8b5cf6)'},
 {id:'midnight',label:'Midnight',sw:'linear-gradient(135deg,#475569,#1e293b,#0891b2)'},
];
function applyTheme(id){document.documentElement.setAttribute('data-mt-theme',id);try{localStorage.setItem('mt-theme',id);}catch(e){}document.querySelectorAll('#themeList [data-theme-id]').forEach(b=>{b.style.outline=b.dataset.themeId===id?'2px solid #26343d':'2px solid transparent';});}
$('themeList').innerHTML=THEMES.map(t=>`<button class="btn-white" data-theme-id="${t.id}" style="display:flex;align-items:center;gap:8px;height:36px;justify-content:flex-start"><span style="width:20px;height:20px;border-radius:50%;background:${t.sw};flex:none"></span>${t.label}</button>`).join('');
$('themeList').addEventListener('click',e=>{const b=e.target.closest('button[data-theme-id]');if(!b)return;applyTheme(b.dataset.themeId);});
$('themeBtn').onclick=e=>{e.stopPropagation();$('themeMenu').classList.toggle('hidden');};
document.addEventListener('click',e=>{if(!e.target.closest('#themeMenu')&&!e.target.closest('#themeBtn'))$('themeMenu').classList.add('hidden');});
applyTheme(document.documentElement.getAttribute('data-mt-theme')||'aurora');
$('globalSearchBtn').onclick=()=>{const s=$('search');if(s){s.focus();s.scrollIntoView({behavior:'smooth',block:'center'});}};

// --- Menus: locked until a MikroTik is selected ---
function lockMenus(){document.querySelectorAll('.menu,.submenu button').forEach(b=>b.classList.add('locked'));}
function unlockMenus(){document.querySelectorAll('.menu,.submenu button').forEach(b=>b.classList.remove('locked'));}
function needRouter(){if(selected)return true;showMsg('Select a MikroTik first.',false);$('router').focus();return false;}
document.querySelectorAll('[data-view]').forEach(b=>b.addEventListener('click',()=>{
  const v=b.dataset.view;
  if(v!=='dashboard'&&v!=='nas'&&v!=='settings'&&v!=='about'&&v!=='admin'&&!needRouter())return;
  document.querySelectorAll('[data-view]').forEach(x=>x.classList.remove('active'));b.classList.add('active');
  $('sidebar').classList.remove('open');showView(v);
}));
function showView(v){
  if(ifTimer)clearInterval(ifTimer);
  view=v;$('crumb').textContent=v.replace(/-/g,' / ');
  ['dashboard','nas','table','settings','about','admin'].forEach(id=>$('view-'+id).classList.add('hidden'));
  if(v==='dashboard')$('view-dashboard').classList.remove('hidden');
  else if(v==='nas'){$('view-nas').classList.remove('hidden');renderNas();}
  else if(v==='settings')$('view-settings').classList.remove('hidden');
  else if(v==='about')$('view-about').classList.remove('hidden');
  else if(v==='admin'){if(!isAdmin()){showMsg('Admin only.',false);return;}$('view-admin').classList.remove('hidden');loadAdmin();}
  else{$('view-table').classList.remove('hidden');loadTableView(v);}
  if(v==='dashboard')loadDashboard();
}
// --- Admin Panel (in-app): approve users, manage all users & MikroTiks ---
async function adminUsersCall(body){
 const r=await fetch('admin_users.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(Object.assign({token:token()},body))});
 return r.json();
}
async function adminMtCall(body){
 const r=await fetch('admin_mikrotiks.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(Object.assign({token:token()},body))});
 return r.json();
}
async function loadAdmin(){
 const d=await adminUsersCall({action:'list'});
 if(!d.success){showMsg(d.message||'Admin only.',false);return;}
 const users=d.users||[];
 const pending=users.filter(u=>u.approved===false);
 $('adminPending').innerHTML=pending.length?`<div style="background:#fef3c7;border:1px solid #f59e0b;border-radius:8px;padding:10px 12px;margin-bottom:12px"><b>⏳ ${pending.length} user(s) waiting for approval</b>${pending.map(u=>`<div style="display:flex;gap:8px;align-items:center;margin-top:8px"><b style="flex:1">${esc(u.username)}</b><button class="btn-teal" style="height:30px" onclick="adminApprove('${esc(u.username)}',true)">Approve</button><button class="btn-danger" style="height:30px" onclick="adminApprove('${esc(u.username)}',false)">Reject</button></div>`).join('')}</div>`:'';
 const me=(localStorage.getItem('mt-username')||'').toLowerCase();
 $('adminUserList').innerHTML=users.map(u=>`<div style="display:flex;gap:8px;align-items:center;padding:8px 0;border-bottom:1px solid #e2e8f0"><b style="flex:1">${esc(u.username)}</b><span class="badge ${u.is_admin?'green':u.approved===false?'orange':'grey'}">${u.is_admin?'Admin':u.approved===false?'Pending':'Approved'}</span><button class="btn-white" style="height:30px" onclick="adminSetPass('${esc(u.username)}')">Change Password</button><button class="btn-danger" style="height:30px" ${u.username.toLowerCase()===me?'disabled':''} onclick="adminDelUser('${esc(u.username)}')">Delete</button></div>`).join('')||'<p class="muted">No users.</p>';
 const m=await adminMtCall({action:'list_all'});
 $('adminMtList').innerHTML=m.success?(m.mikrotiks||[]).map(r=>`<div style="display:flex;gap:8px;align-items:center;padding:8px 0;border-bottom:1px solid #e2e8f0"><b style="flex:1">${esc(r.name)}</b><span class="muted">${esc(r.owner||'')}</span><span class="muted">${esc(r.host)}:${esc(r.port)}</span><button class="btn-blue" style="height:30px" onclick="adminEditMt('${esc(r.owner||'')}','${esc(r.identity)}')">Edit</button><button class="btn-danger" style="height:30px" onclick="adminDelMt('${esc(r.owner||'')}','${esc(r.identity)}','${esc(r.name)}')">Delete</button></div>`).join('')||'<p class="muted">No MikroTiks yet.</p>':'<p class="muted">Could not load MikroTiks.</p>';
}
async function adminApprove(username,ok){
 const d=await adminUsersCall(ok?{action:'approve',username}:{action:'reject',username});
 showMsg(d.message||'',!!d.success); if(d.success)loadAdmin();
}
async function adminSetPass(username){
 const np=prompt('New password for '+username+' (at least 4 characters):'); if(!np)return;
 const d=await adminUsersCall({action:'set_password',username,new_password:np});
 showMsg(d.message||'',!!d.success);
}
async function adminDelUser(username){
 if(!confirm('Delete user '+username+'? Their camps will also be deleted.'))return;
 const d=await adminUsersCall({action:'delete',username});
 showMsg(d.message||'',!!d.success); if(d.success)loadAdmin();
}
async function adminDelMt(owner,identity,name){
 if(!confirm('Delete camp "'+name+'" for '+owner+'?'))return;
 const d=await adminMtCall({action:'delete',username:owner,identity});
 showMsg(d.message||'',!!d.success); if(d.success)loadAdmin();
}
let adminEditTarget=null;
async function adminEditMt(owner,identity){
 const m=await adminMtCall({action:'list',username:owner});
 const r=(m.mikrotiks||[]).find(x=>String(x.identity)===String(identity));
 if(!r){showMsg('MikroTik not found.',false);return;}
 adminEditTarget={owner,identity};
 editingIdentity=null;
 ensureIfOption('aWan',r.wan_if);ensureIfOption('aWan2',r.wan2_if);ensureIfOption('aLan',r.lan_if);
 $('aName').value=r.name;$('aHotspot').value=r.hotspot_name||r.name||'';$('aHost').value=r.host;$('aPort').value=r.port;$('aUser').value=r.user;$('aPass').value='';$('aWan').value=r.wan_if||'';$('aWan2').value=r.wan2_if||'';$('aLan').value=r.lan_if||'';
 $('addModal').classList.add('open');
}
$('adminAddUserForm').onsubmit=async e=>{e.preventDefault();
 const d=await adminUsersCall({action:'add',username:$('auName').value.trim(),password:$('auPass').value,telegram_username:$('auTelegram').value.trim()});
 showMsg((d.message||'')+(d.telegram_link?' Telegram link: '+d.telegram_link:''),!!d.success); if(d.success){$('auName').value='';$('auPass').value='';$('auTelegram').value='';loadAdmin();}};

// --- API ---
async function apiFor(identity,action,extra={}){
 // A failed fetch or a non-JSON reply used to throw here, and the button
 // handlers have no try/catch — the click then died silently (no message,
 // no refresh), which also reads as "the button doesn't work". Return a
 // proper failure object instead, so every action always shows a message.
 try{const r=await fetch('api.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({token:token(),identity,action,...extra})});return await r.json();}
 catch(e){return {success:false,message:'Could not reach the server. Check your connection and try again.'};}
}
async function api(action,extra={}){return apiFor(selected,action,extra);}

// --- Routers ---
async function loadRouters(){
 const r=await fetch('get_mikrotiks.php?token='+encodeURIComponent(token())+'&detail=1');const list=await r.json();
 fleetList=Array.isArray(list)?list:[];
 const sel=$('router');sel.innerHTML='<option value="">— Select a MikroTik —</option>';
 fleetList.forEach(c=>{const o=document.createElement('option');o.value=(c.owner&&isAdmin())?c.owner+':'+c.identity:c.identity;o.textContent=c.owner&&isAdmin()?c.name+' ('+c.owner+')':c.name;sel.appendChild(o);});
 if(selected)sel.value=selected;
 renderNas(); if(selected)loadDashboard();
}
$('router').onchange=()=>{selected=$('router').value||null;if(!selected){lockMenus();$('statusText').textContent='Not connected';$('statusText').className='badge grey';return;}unlockMenus();$('statusText').textContent='Connected';$('statusText').className='badge green';loadDashboard();if(view!=='dashboard')showView(view);};
$('refreshBtn').onclick=()=>{loadRouters();if(selected)loadDashboard();};
function ensureIfOption(selId,val){if(!val)return;const sel=$(selId);if(!sel||!sel.options)return;if(![...sel.options].some(o=>o.value===val)){const o=document.createElement('option');o.value=val;o.textContent=val;sel.appendChild(o);}}
// Interface names are searchable: the WAN / WAN 2 / LAN boxes are text
// inputs with a datalist — type the exact name, or pick from the router's
// real interfaces loaded by the button above. WAN 2 stays optional.
function fillIfSelects(names,keep){
 const dl=$('ifList');if(!dl)return;
 dl.innerHTML=(names||[]).map(n=>`<option value="${esc(n.name)}">${esc(n.name)}${n.type?' — '+esc(n.type):''}${n.running==='true'?'':' (down)'}</option>`).join('');
}
// Load the real interface names from the MikroTik typed in the form
// (host / user / password), so WAN and LAN are picked, not typed.
$('loadIfBtn').onclick=async()=>{
 const host=$('aHost').value.trim(), pass=$('aPass').value;
 if(!host||!pass){showMsg('Type the host, user and password first, then load interfaces.',false);return;}
 $('loadIfBtn').textContent='Loading…';
 const r=await fetch('fetch_interfaces.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({token:token(),host,port:parseInt($('aPort').value)||8728,user:$('aUser').value.trim(),pass})});
 const d=await r.json();$('loadIfBtn').textContent='↻ Load interface names from this MikroTik';
 if(!d.success){showMsg(d.message||'Could not load interfaces.',false);return;}
 fillIfSelects(d.interfaces||[],true);
 showMsg('Loaded '+(d.interfaces||[]).length+' interface(s) from the router.',true);
};
$('addBtn').onclick=()=>{editingIdentity=null;adminEditTarget=null;$('aName').value='';$('aHost').value='';$('aPort').value='8728';$('aUser').value='api';$('aPass').value='';$('aPass').required=true;$('aPass').placeholder='Router API password';$('aWan').value='';$('aWan2').value='';$('aLan').value='';const dl=$('ifList');if(dl)dl.innerHTML='';$('addModal').classList.add('open');};
$('addCancel').onclick=()=>$('addModal').classList.remove('open');
let editingIdentity=null;
$('addForm').onsubmit=async e=>{e.preventDefault();const isEdit=editingIdentity!==null;
 if(adminEditTarget){
   const r=await fetch('admin_mikrotiks.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({token:token(),action:'edit',username:adminEditTarget.owner,identity:adminEditTarget.identity,name:$('aName').value.trim(),host:$('aHost').value.trim(),port:parseInt($('aPort').value)||8728,user:$('aUser').value.trim(),pass:$('aPass').value,hotspot_name:$('aHotspot').value.trim(),wan_if:$('aWan').value.trim(),wan2_if:$('aWan2').value.trim(),lan_if:$('aLan').value.trim()})});
   const d=await r.json();showMsg(d.message,!!d.success);if(d.success){adminEditTarget=null;$('addModal').classList.remove('open');loadAdmin();loadRouters();}
   return;
 }
 const r=await fetch(isEdit?'edit_mikrotik.php':'add_mikrotik.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(Object.assign({token:token()},isEdit?{identity:editingIdentity}:{}, {name:$('aName').value.trim(),host:$('aHost').value.trim(),port:parseInt($('aPort').value)||8728,user:$('aUser').value.trim(),pass:$('aPass').value,hotspot_name:$('aHotspot').value.trim(),wan_if:$('aWan').value.trim(),wan2_if:$('aWan2').value.trim(),lan_if:$('aLan').value.trim()}))});
 const d=await r.json();showMsg(d.message,!!d.success);if(d.success){editingIdentity=null;$('addModal').classList.remove('open');loadRouters();}};
$('rebootBtn').onclick=async()=>{if(!needRouter())return;if(!confirm('Reboot this router now?'))return;const d=await api('reboot',{confirm:'yes'});showMsg(d.message,!!d.success);};

async function loadDashboard(){
 if(!selected)return;
 const selRouter=findSelectedRouter();
 // Top card: the same UniFi-style device card as Interfaces' 1st card —
 // model photo, name, status, version, uptime, CPU, memory.
 renderDeviceHeader('dashDevice');
 if($('resetDashName'))$('resetDashName').textContent=selRouter?selRouter.name:'select a MikroTik';
 // The reset-app button follows the SELECTED router (its auto-created
 // /<slug>/reset/ terminal) — it must never stay hardcoded to AL-Quoz.
 const rb=$('dashResetAppBtn');
 if(rb){const slug=selRouter?routerSlug(selRouter.name):'';rb.textContent=selRouter?selRouter.name+' Reset ↗':'Reset App ↗';rb.style.display=slug?'':'none';rb.onclick=slug?()=>window.open('https://'+location.host+'/'+slug+'/reset/','_blank'):null;}
 const s=await api('status');const users=await api('hotspot_users');const active=await api('hotspot_active');const res=await api('resources');
 const u=Array.isArray(users.data)?users.data:[];const a=Array.isArray(active.data)?active.data:[];
 const totalUsers=users.total||u.length; // full /ip/hotspot/user count, e.g. 1009
 const r=res.data&&res.data[0]?res.data[0]:{};
 const cpu=+r.cpu_load||0, mem=r.total_memory?Math.round(100-(+r.free_memory/+r.total_memory*100)):0, disk=r.total_hdd?Math.round(100-(+r.free_hdd/+r.total_hdd*100)):0;
 $('healthBody').innerHTML=`<div class="kv"><div>Version</div><b>${esc(s.version||'')}</b><div>Last Reboot</div><b>—</b><div>Uptime</div><b>${esc(s.uptime||'')}</b><div>OS / Board</div><b>${esc(s.board||'')}</b></div>
 <div class="rings">${ring(cpu,'CPU','#22c55e')}${ring(mem,'Memory','#eab308')}${ring(disk,'Disk','#f59e0b')}</div>`;
 const pc=await api('profile_counts');const byP=pc.success&&Array.isArray(pc.data)?pc.data.map(x=>({k:x.profile,v:x.count})):countBy(u,'profile');
 const sales=await api('sales_by_profile');
 $('saleProfileBody').innerHTML=sales.success&&sales.data&&sales.data.length?donutCard('',sales.data.map(x=>({k:x.profile,v:x.count}))):'<p class="muted">No sales yet.</p>';
 // Finance & Sales counts from the Sale Report: 1st of this month to today.
 const fmtD=d=>d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');
 const sr=await api('sales_report',{start:fmtD(new Date(new Date().getFullYear(),new Date().getMonth(),1)),end:fmtD(new Date())});
 const tot=sr.success?+sr.total_price||0:0, cnt=sr.success?+sr.total||0:0;
 // Profit is calculated from the Sales row above it — this month's
 // vouchers × 1 AED/day (103 × 30 = 3,090 AED). G. Total below is the
 // all-time figure: every month's daily sales together.
 const all=await api('sales_report',{start:'all',end:'all'});
 const allTot=all.success?+all.total_price||0:0, allCnt=all.success?+all.total||0:0;
 $('financeBody').innerHTML=`<div class="kv"><div>Profit</div><b>${tot.toFixed(2)} AED</b><div>Sales</div><b>${cnt} voucher${cnt===1?'':'s'}</b><div>G. Total</div><b>${allCnt} vouchers — ${allTot.toFixed(2)} AED</b><div>Expenses</div><b>0.00 AED</b><div>Debts</div><b>0.00 AED</b></div>`;
 const ck=await api('cookies');const cookieCount=ck.success&&Array.isArray(ck.data)?ck.data.length:0;
 $('dashStats').innerHTML=dashCardsHTML(totalUsers,a.length,cookieCount);
 $('dashProfileBody').innerHTML=donutCard('',byP);
 renderNas();
 loadPortTraffic();
}
// Live WAN / LAN traffic cards — 2 ports, live meters, auto-refresh 3s.
// RX/TX in the rings are live Mbps; Download/Upload below are total
// TX & RX bytes since boot, always in GiB.
let portTimer=null;
function mbps(bps){return (bps/1000000).toFixed(2);}
// Winbox-style double ring: green OUTER ring = TX, blue INNER ring = RX.
// Real-time speed, rings out of 1 Gbps (almost every port is 1 Gbps).
function portRing(p){
 const rx=+p.rx_bps||0, tx=+p.tx_bps||0;
 const rxPct=Math.min(100,rx/1000000000*100), txPct=Math.min(100,tx/1000000000*100);
 const co=2*Math.PI*15.9, ci=2*Math.PI*11;
 return `<div class="ring"><svg viewBox="0 0 42 42" width="120" height="120">
 <circle r="15.9" cx="21" cy="21" fill="transparent" stroke="#e2e8f0" stroke-width="3.5"/>
 <circle r="11" cx="21" cy="21" fill="transparent" stroke="#dbeafe" stroke-width="3.5"/>
 <circle r="15.9" cx="21" cy="21" fill="transparent" stroke="#22c55e" stroke-width="3.5" stroke-linecap="round" stroke-dasharray="${txPct/100*co} ${co}" transform="rotate(-90 21 21)"/>
 <circle r="11" cx="21" cy="21" fill="transparent" stroke="#3b82f6" stroke-width="3.5" stroke-linecap="round" stroke-dasharray="${rxPct/100*ci} ${ci}" transform="rotate(-90 21 21)"/>
 <text x="21" y="19" text-anchor="middle" font-size="5.5" font-weight="800" fill="#22c55e">TX ${mbps(tx)}</text>
 <text x="21" y="25" text-anchor="middle" font-size="5.5" font-weight="800" fill="#3b82f6">RX ${mbps(rx)}</text>
 </svg><div class="rl"><span style="color:#22c55e">● TX</span> &nbsp; <span style="color:#3b82f6">● RX</span> &nbsp; Mbps</div></div>`;
}
function portCard(p,title){
 return `<p style="margin:0 0 4px"><b>${esc(title)}</b> <span class="muted">(${esc(p.running||'—')})</span></p>
 <div class="kv"><div>Download</div><b>${((+p.rx_mb||0)/1024).toFixed(2)} GiB</b><div>Upload</div><b>${((+p.tx_mb||0)/1024).toFixed(2)} GiB</b></div>
 <div class="rings">${portRing(p)}</div>`;
}
async function loadPortTraffic(){
 if(portTimer)clearInterval(portTimer);
 if(!selected)return;
 const tick=async()=>{
   const d=await api('port_traffic'); if(!d.success||!d.data)return;
   const w=d.data.wan, l=d.data.lan, w2=d.data.wan2;
   if(w){$('wanName').textContent=w.name;
     $('wanBody').innerHTML=`<div style="display:flex;gap:16px;flex-wrap:wrap"><div style="flex:1;min-width:180px">${portCard(w,'WAN 1')}</div>${w2?`<div style="flex:1;min-width:180px">${portCard(w2,'WAN 2')}</div>`:''}</div>`;
     const w2w=$('wan2NameWrap'); if(w2w){w2w.style.display=w2?'':'none'; if(w2)$('wan2Name').textContent=w2.name;}}
   if(l){$('lanName').textContent=l.name;
     $('lanBody').innerHTML=portCard(l,'LAN');}
 };
 tick(); portTimer=setInterval(tick,3000);
}

// --- Tools → Interfaces: one live card per interface ---
// Live TX/RX (Mbps), totals since boot, auto-refresh every 3s.
// Enable / Disable / Edit on every card (and on every table row too).
let ifTimer=null;
// Live TX/RX bar — green TX, blue RX, out of 1 Gbps.
function ifBar(label,bps,color){
 const pct=Math.min(100,(+bps||0)/1000000000*100);
 return `<div class="bar-row"><span class="bl" style="width:30px;color:${color};font-weight:700">${label}</span><span class="bt"><i style="width:${pct}%;background:${color}"></i></span><span class="bv" style="width:85px">${mbps(bps)} Mbps</span></div>`;
}
// Interface card — compact, for a 4-across grid: TX & RX bars on top,
// then Download / Upload totals in GiB, then the buttons in a row.
function ifCard(f){
 const running=f.running==='true', dis=isDis(f.disabled);
 // UniFi-style port status: Connected / Disabled / No Link, with link speed.
 const link=dis?'<span class="badge red">● Disabled</span>':running?'<span class="badge green">● Connected</span>':'<span class="badge" style="background:#f1f5f9;color:#64748b">● No Link</span>';
 const speed=running?(f.type==='ether'||f.type==='sfp'?' · 1 Gbps':f.type==='sfpplus'?' · 10 Gbps':''):'';
 // Interface cards take their colour from the port state, like the stat
 // cards: green Connected, red Disabled, grey No Link.
 const col=dis?'#e2574c':running?'#16a34a':'#64748b';
 return `<div class="diag-card" style="--c:${col}"><div class="bg-ic">🔌</div><div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap"><b style="font-size:15px">${esc(f.name)}</b>${link}</div>
 <div class="muted">${esc(f.type||'')}${speed} · MTU ${esc(f.mtu||'—')}</div>
 ${ifBar('TX',+f.tx||0,'#22c55e')}
 ${ifBar('RX',+f.rx||0,'#3b82f6')}
 <div class="kv"><div>Download</div><b>${(((+f.rx_bytes||0))/1073741824).toFixed(2)} GiB</b><div>Upload</div><b>${(((+f.tx_bytes||0))/1073741824).toFixed(2)} GiB</b></div>
 <div style="display:flex;gap:6px;margin-top:10px;flex-wrap:wrap"><button class="btn-white" data-act="if-toggle" data-id="${esc(f['.id']||'')}" data-was="${dis}">${dis?'Enable':'Disable'}</button><button class="btn-blue" data-act="if-edit" data-id="${esc(f['.id']||'')}">Edit</button>${String(f.name||'').startsWith('<')?`<button class="btn-danger" data-act="if-kick" data-name="${esc(f.name||'')}">Kick</button>`:''}</div></div>`;
}
// MikroTik model photos — downloaded from mikrotik.com and stored
// locally in photos/ (photos.json maps the board name to its file).
// The board name comes live from /system/routerboard/print, so the
// photo always matches the real model of the selected router — no
// manual mapping needed when a new router is added.
const normPhoto=s=>String(s||'').toLowerCase().replace(/[^a-z0-9]/g,'');
// Photo lookup with a substring fallback. Exact match first; otherwise
// use the LONGEST photos.json key that appears inside the normalised
// board name (e.g. board 'rb3011uiasrm' contains key 'rb3011'), or a key
// the board name appears inside. Short / variant board names (RB3011,
// 3011, CHR, x86_64) still find a photo this way. Returns the file name
// (e.g. 'chr.webp') or '' when nothing matches.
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
let photoMap={};
const photoMapPromise=fetch('photos.json').then(r=>r.ok?r.json():{}).then(j=>{photoMap=j;return j;}).catch(()=>{photoMap={};return {};});
// UniFi-style device header: model photo, name, model, IP, status,
// RouterOS version, uptime, CPU, memory — plus Restart / Health.
async function renderDeviceHeader(elId){
 const el=$(elId);if(!el||!selected){if(el)el.innerHTML='';return;}
 const selRouter=findSelectedRouter();
 const r=await api('resources');
 const res=r.success&&Array.isArray(r.data)&&r.data[0]?r.data[0]:{};
 const board=res.board||'';
 const pm=await photoMapPromise;
 const pf=photoFor(board,pm);
 const photo=pf?'photos/'+pf:'';
 // Compact: one short row — small photo, name + status, model/host,
 // version/uptime/CPU/memory in one line, buttons at the right end.
 el.innerHTML=`<div class="diag-card" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-bottom:10px;padding:10px 14px">
  ${photo?`<img src="${photo}" alt="${esc(board)}" style="width:160px;height:72px;object-fit:contain;max-width:100%;border-radius:8px;background:#fff" onerror="this.style.display='none'">`:''}
  <div style="flex:1;min-width:200px">
   <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><b style="font-size:16px">${esc(selRouter?selRouter.name:(res.identity||'Router'))}</b><span class="badge green">● Online</span></div>
   <div class="muted" style="font-size:12px">${esc(board||'MikroTik')} · ${esc(selRouter?selRouter.host:'')}</div>
   <div style="display:flex;gap:16px;flex-wrap:wrap;font-size:13px;margin-top:6px"><span>RouterOS <b>${esc(res.version||'—')}</b></span><span>Uptime <b>${esc(res.uptime||'—')}</b></span><span>CPU <b>${esc(res.cpu||'—')}${res.cpu_load===''||res.cpu_load==null?'':' · '+res.cpu_load+'%'}</b></span><span>Memory <b>${fmtBytes(+res.free_memory||0)} free / ${fmtBytes(+res.total_memory||0)}</b></span></div>
  </div>
  <div style="display:flex;gap:8px;flex:none"><button class="btn-blue" id="${elId}HealthBtn" style="height:32px">Health</button>${isAdmin()?`<button class="btn-danger" id="${elId}RebootBtn" style="height:32px">Restart</button>`:''}</div></div>`;
 const hb=$(elId+'HealthBtn');if(hb)hb.onclick=()=>openHealth(selected,selRouter?selRouter.name:'',selRouter?selRouter.host:'');
 const rb=$(elId+'RebootBtn');if(rb)rb.onclick=async()=>{if(!confirm('Reboot this router now?'))return;const d=await api('reboot',{confirm:'yes'});showMsg(d.message,!!d.success);};
}
async function loadInterfaceCards(){
 if(ifTimer)clearInterval(ifTimer);
 if(!selected)return;
 renderDeviceHeader('ifDevice');
 const tick=async()=>{
   const d=await api('interface_traffic');
   if(!d.success||!Array.isArray(d.data))return;
   // 4 cards in a row (2 on narrower screens, 1 on phones).
   $('tableDiagrams').innerHTML=`<div class="if-grid">`+d.data.map(ifCard).join('')+`</div>`;
 };
 tick(); ifTimer=setInterval(tick,3000);
}
// PPP Active as cards, like the Interfaces page — one card per live VPN
// connection, auto-refreshing every 3s while the page is open.
function vpnActiveCard(r){
 const svc=String(r.service||'').toLowerCase();
 const col={'pptp':'#16a34a','l2tp':'#2563eb','sstp':'#7c3aed','pppoe':'#009688','ovpn':'#ea580c'}[svc]||'#16a34a';
 const label=(r.service||'VPN').toUpperCase();
 // TX/RX bars are the live rates (api.php attaches them from the PPP
 // interface, like the Interfaces cards) and Download/Upload are the
 // session totals from the same interface's rx-byte/tx-byte.
 return `<div class="diag-card" style="--c:${col}"><div class="bg-ic">🔐</div><div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap"><b style="font-size:15px">${esc(r.name||r.user||'')}</b><span class="badge" style="background:${col};color:#fff">● ${esc(label)}</span></div>
 <div class="muted">${esc(r['caller-id']||'')} · ${esc(r.encoding||'')}</div>
 ${ifBar('TX',+r.tx||0,'#22c55e')}
 ${ifBar('RX',+r.rx||0,'#3b82f6')}
 <div class="kv"><div>Address</div><b>${esc(r.address||'—')}</b><div>Uptime</div><b>${esc(r.uptime||'—')}</b><div>Caller ID</div><b>${esc(r['caller-id']||'—')}</b><div>Encoding</div><b>${esc(r.encoding||'—')}</b><div>Download</div><b>${fmtBytes(+r.rx_bytes||0)}</b><div>Upload</div><b>${fmtBytes(+r.tx_bytes||0)}</b></div>
 <div style="display:flex;gap:6px;margin-top:10px;flex-wrap:wrap"><button class="btn-danger" data-act="ppp-disconnect" data-id="${esc(r['.id']||'')}">Disconnect</button></div></div>`;
}
async function loadVpnActiveCards(){
 if(ifTimer)clearInterval(ifTimer);
 if(!selected)return;
 const tick=async()=>{
   const d=await api('ppp_active');
   if(!d.success||!Array.isArray(d.data))return;
   vpnActiveRows=d.data;renderVpnActiveCards();
 };
 tick(); ifTimer=setInterval(tick,3000);
}
// The search box filters the Active cards too (username / service /
// caller-id / address) — the table is hidden on this view, so the
// table-only search in renderTable() never reached the cards.
function renderVpnActiveCards(){
 const q=$('search').value.toLowerCase();
 // Every row here is a live session, so all are Online. Offline /
 // Disabled are 0 — the chips still show for consistency with the
 // other VPN pages.
 vpnActiveRows.forEach(r=>{r._status='Online';});
 const svc=serviceFilter?`<button class="badge grey" data-svc-clear style="cursor:pointer">Service: ${esc(serviceFilter.toUpperCase())} ✕</button>`:'';
 $('statusLegend').innerHTML=vpnChips(vpnActiveRows,vpnStatusFilter)+svc;
 const rows=vpnActiveRows.filter(r=>{
   if(serviceFilter&&(r.service||'').toLowerCase()!==serviceFilter)return false;
   if(vpnStatusFilter&&(r._status||'Online')!==vpnStatusFilter)return false;
   return !q||[(r.name||r.user||''),(r.service||''),(r['caller-id']||''),(r.address||'')].join(' ').toLowerCase().includes(q);
 });
 // 4 cards in a row (2 on narrower screens, 1 on phones) — same grid as interfaces.
 $('tableDiagrams').innerHTML=rows.length?`<div class="if-grid">`+rows.map(vpnActiveCard).join('')+`</div>`:'<p class="muted">No active VPN connections.</p>';
}
// --- WireGuard as cards (like PPP Active / Interfaces) ---
// WireGuard last-handshake is a duration ("1m23s") or a clock
// ("00:01:23"). Returns seconds since the last handshake, or null if it
// never happened or the format is unknown.
function hsSecs(s){
 s=String(s||'').trim();if(!s)return null;
 const m=s.match(/^(\d+):(\d{2}):(\d{2})$/);
 if(m)return (+m[1])*3600+(+m[2])*60+(+m[3]);
 if(!/^\d+[wdhms]/.test(s))return null;
 return uptimeSecs(s);
}
// WireGuard "Active" — same rule as the summary cards: if any peer
// reports a handshake, Active = handshook in the last 3 minutes
// (WireGuard re-handshakes every 2 minutes while connected); if no peer
// reports one at all, Active = the enabled peers.
function wgIsActive(r,hasHs){
 if(hasHs){const s=hsSecs(r['last-handshake']);return s!==null&&s<=180;}
 return !isDis(r.disabled);
}
// WireGuard status — Online / Offline / Disabled, same words as the
// PPP Secrets chips.
function wgStatus(r,hasHs){
 if(isDis(r.disabled))return 'Disabled';
 return wgIsActive(r,hasHs)?'Online':'Offline';
}
// Status chips — Total / Online / Offline / Disabled, like the Users
// table (Used / Not-Used / Disabled / All). Rows must carry _status.
// Clicking a chip filters (data-vpn-status).
function vpnChips(rows,cur){
  const n=s=>rows.filter(r=>(r._status||'')===s).length;
  const chip=(label,count,filter,cls)=>`<button class="badge ${cls}" data-vpn-status="${filter}" style="cursor:pointer;border:2px solid transparent;padding:4px 10px;font-size:12px;${cur===filter?'border-color:#26343d':''}">● ${label} ${count}</button>`;
  return chip('Total',rows.length,'','grey')+chip('Online',n('Online'),'Online','green')+chip('Offline',n('Offline'),'Offline','orange')+chip('Disabled',n('Disabled'),'Disabled','red');
}
// WireGuard summary cards — Total / Active / Disabled, like the PPP pages.
// Active = peers that handshook in the last 3 minutes (WireGuard
// re-handshakes every 2 minutes while connected). If no peer reports a
// handshake at all, Active falls back to the enabled peers.
function wgCardsHTML(peers){
 const dis=peers.filter(r=>isDis(r.disabled)).length;
 const hasHs=peers.some(r=>r['last-handshake']);
 const act=hasHs
  ?peers.filter(r=>{const s=hsSecs(r['last-handshake']);return s!==null&&s<=180;}).length
  :peers.filter(r=>!isDis(r.disabled)).length;
 return statCard('🛡','Total',peers.length,'WireGuard peers','#2563eb','vpn-wireguard')
  +statCard('🟢','Active',act,'peers connected now','#16a34a','vpn-wireguard')
  +statCard('⛔','Disabled',dis,'peers turned off','#e2574c','vpn-wireguard');
}
// WireGuard peers report cumulative TX/RX bytes, not a live rate, so the
// bar is relative to the busiest peer on the page (unlike ifBar, which is
// a live Mbps rate scaled to 1 Gbps).
function wgBar(label,bytes,max,color){
 const pct=max>0?Math.min(100,(+bytes||0)/max*100):0;
 return `<div class="bar-row"><span class="bl" style="width:30px;color:${color};font-weight:700">${label}</span><span class="bt"><i style="width:${pct}%;background:${color}"></i></span><span class="bv" style="width:85px">${fmtBytes(bytes)}</span></div>`;
}
function wgCard(r,maxTx,maxRx){
 const dis=isDis(r.disabled);
 const key=String(r['public-key']||'');
 const keyShort=key.length>16?key.slice(0,16)+'…':(key||'—');
 const hs=String(r['last-handshake']||'');
 const col=dis?'#e2574c':'#16a34a';
 return `<div class="diag-card" style="--c:${col}"><div class="bg-ic">🛡</div><div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap"><b style="font-size:15px">${esc(keyShort)}</b>${dis?'<span class="badge red">● Disabled</span>':'<span class="badge green">● Enabled</span>'}</div>
 <div class="muted">${esc(r.interface||'WireGuard')}${hs?' · last handshake '+esc(hs)+' ago':' · never connected'}</div>
 ${wgBar('TX',+r.tx||0,maxTx,'#22c55e')}
 ${wgBar('RX',+r.rx||0,maxRx,'#3b82f6')}
 <div class="kv"><div>Allowed Address</div><b>${esc(r['allowed-address']||'—')}</b><div>Endpoint</div><b>${esc(r['endpoint-address']||'—')}${r['endpoint-port']?(':'+esc(r['endpoint-port'])):''}</b><div>Last Handshake</div><b>${esc(hs||'—')}</b><div>Comment</div><b>${esc(r.comment||'—')}</b></div>
 <div style="display:flex;gap:6px;margin-top:10px;flex-wrap:wrap"><button class="btn-white" data-act="wg-toggle" data-id="${esc(r['.id']||'')}" data-was="${dis}">${dis?'Enable':'Disable'}</button><button class="btn-blue" data-act="wg-edit" data-id="${esc(r['.id']||'')}">Edit</button><button class="btn-danger" data-act="wg-delete" data-id="${esc(r['.id']||'')}">Delete</button></div></div>`;
}
function renderWgCards(){
 const q=$('search').value.toLowerCase();
 const hasHs=wgRows.some(r=>r['last-handshake']);
 wgRows.forEach(r=>{r._status=wgStatus(r,hasHs);});
 $('statusLegend').innerHTML=vpnChips(wgRows,wgStatusFilter);
 const rows=wgRows.filter(r=>{
   if(wgIfaceFilter&&(r.interface||'')!==wgIfaceFilter)return false;
   if(wgStatusFilter&&(r._status||'')!==wgStatusFilter)return false;
   return !q||JSON.stringify(r).toLowerCase().includes(q);
 });
 const maxTx=Math.max(...rows.map(r=>+r.tx||0),0);
 const maxRx=Math.max(...rows.map(r=>+r.rx||0),0);
 $('tableDiagrams').innerHTML=rows.length?`<div class="if-grid">`+rows.map(r=>wgCard(r,maxTx,maxRx)).join('')+`</div>`:'<p class="muted">No WireGuard peers.</p>';
}
async function loadWgCards(){
 if(ifTimer)clearInterval(ifTimer);
 if(!selected)return;
 const tick=async()=>{
   const d=await api('wg_peers');
   if(!d.success||!Array.isArray(d.data))return;
   wgRows=d.data;fillWgIfaceOptions();renderWgCards();
 };
 tick(); ifTimer=setInterval(tick,3000);
}
// WireGuard interface filter options — rebuilt only when the set of
// interfaces changes, so the user's pick isn't wiped on every refresh.
let wgIfaceKey='';
function fillWgIfaceOptions(){
 const sel=$('wgIfaceFilter');if(!sel)return;
 const names=[...new Set(wgRows.map(r=>r.interface).filter(Boolean))].sort();
 const key=names.join('|');
 if(key===wgIfaceKey)return;
 wgIfaceKey=key;
 const keep=sel.value;
 sel.innerHTML='<option value="">All interfaces</option>'+names.map(n=>`<option value="${esc(n)}">${esc(n)}</option>`).join('');
 if(names.includes(keep))sel.value=keep; else {sel.value='';wgIfaceFilter='';}
}
async function toggleInterface(id,wasDisabled){
 const d=await api(wasDisabled?'interface_enable':'interface_disable',{id});
 showMsg(d.message,!!d.success);
 if(d.success)loadTableView('tools');
}
function editInterfacePrompt(id){
 const r=cache.find(x=>x['.id']===id);if(!r)return;
 const fp=$('formPanel'),fb=$('formBody');
 $('formTitle').textContent='Edit Interface — '+r.name;
 fb.innerHTML=`<form id="editIfForm" style="display:flex;gap:8px;flex-wrap:wrap"><input id="ifName" value="${esc(r.name||'')}" placeholder="Name" required style="flex:1;min-width:120px"><input id="ifComment" value="${esc(r.comment||'')}" placeholder="Comment" style="flex:1;min-width:120px"><input id="ifMtu" value="${esc(r.mtu||'')}" placeholder="MTU" type="number" style="width:100px"><button class="btn-teal">Save</button><button type="button" class="btn-white" id="ifCancel">Cancel</button></form>`;
 fp.classList.remove('hidden');
 $('ifCancel').onclick=()=>fp.classList.add('hidden');
 $('editIfForm').onsubmit=async e=>{e.preventDefault();const d=await api('interface_edit',{id,name:$('ifName').value.trim(),comment:$('ifComment').value.trim(),mtu:$('ifMtu').value.trim()});showMsg(d.message,!!d.success);if(d.success){fp.classList.add('hidden');loadTableView('tools');}};
 fp.scrollIntoView({behavior:'smooth',block:'center'});
}

function renderNas(){
 const rows=fleetList;
 // 3 cards in a row on top: Routers, Online, NAS Type. The Online count
 // fills in as each router's live check answers.
 $('nasStats').innerHTML=statCard('🖥','Routers',fleetList.length,'in your list','#009688')+statCard('🟢','Online','<span id="nasOnlineCount">0</span>','routers online','#16a34a')+statCard('🌐','NAS Type','MikroTik','RouterOS API','#2563eb');
 // Router cards only, one per row — photo, name, status, model, version,
 // uptime, online users, buttons at the right end. Same gradient
 // backgrounds as the stat cards (green when online, red when offline).
 $('nasDiagrams').innerHTML=rows.length?`<div class="router-grid">`+rows.map(c=>{
   const id=(c.owner&&isAdmin())?c.owner+':'+c.identity:c.identity;
   return `<div class="diag-card" style="--c:#64748b" data-router-card="${esc(id)}">
    <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;position:relative;z-index:1">
     <div data-photo-wrap style="width:120px;height:72px;flex:none;display:grid;place-items:center"><span style="font-size:44px">🖥</span></div>
     <div style="flex:1;min-width:200px">
      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><b style="font-size:16px">${esc(c.name)}</b>${c.owner&&isAdmin()?` <span class="muted">(${esc(c.owner)})</span>`:''}<span class="badge grey" data-pill>● Checking…</span></div>
      <div class="muted" style="font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" data-model>${esc(c.host)}</div>
      <div data-why style="font-size:12px;color:#dc2626;display:none"></div>
      <div style="display:flex;gap:16px;flex-wrap:wrap;font-size:13px;margin-top:6px"><span>RouterOS <b data-ver>—</b></span><span>Uptime <b data-up>—</b></span><span><b data-online>—</b> online users</span></div>
     </div>
     <div style="display:flex;gap:8px;flex:none;flex-wrap:wrap">
      <button class="btn-blue" data-act="select" data-id="${esc(id)}">Select</button>
      <button class="btn-blue" data-act="health" data-id="${esc(id)}" data-name="${esc(c.name)}" data-host="${esc(c.host)}">Health</button>
      <button class="btn-blue" data-act="edit" data-id="${esc(id)}">✏️ Edit</button>
      <button class="btn-danger" data-act="delete" data-id="${esc(id)}" data-name="${esc(c.name)}">Delete</button>
     </div>
    </div>
   </div>`;
 }).join('')+`</div>`:'<p class="muted">No data available</p>';
 let onlineCount=0;
 rows.forEach(async c=>{
   const id=(c.owner&&isAdmin())?c.owner+':'+c.identity:c.identity;
   const s=await apiFor(id,'status');const on=s.success;
   if(on){onlineCount++;const oc=$('nasOnlineCount');if(oc)oc.textContent=onlineCount;}
   const a=await apiFor(id,'hotspot_active');
   const onlineUsers=a.success?String((a.data||[]).length):'0';
   // Fill the router card: status + colour, model photo, version, uptime.
   const card=document.querySelector(`[data-router-card="${id}"]`);
   if(!card)return;
   const pill=card.querySelector('[data-pill]');
   if(pill){pill.textContent=on?'● Online':'● Offline';pill.className='badge '+(on?'green':'red');}
   // Offline reason: the status check already returns the real error
   // (e.g. "Connection timed out", "Connection refused", "Invalid
   // username or password", "Could not resolve host") — show it on the
   // card instead of just "Offline", so the user can see WHY.
   const why=card.querySelector('[data-why]');
   if(why){if(on){why.style.display='none';why.textContent='';}else{const msg=String(s.message||'').replace(/^(Cannot connect to router:|Error: Router:|Error:)\s*/i,'')||'Could not reach this router.';why.textContent='⚠ '+msg;why.style.display='';}}
   card.style.setProperty('--c',on?'#16a34a':'#e2574c');
   const mdl=card.querySelector('[data-model]');if(mdl)mdl.textContent=(s.board||'MikroTik')+' · '+c.host;
   const vr=card.querySelector('[data-ver]');if(vr)vr.textContent=s.version||'—';
   const up=card.querySelector('[data-up]');if(up)up.textContent=s.uptime||'—';
   const ol=card.querySelector('[data-online]');if(ol)ol.textContent=onlineUsers;
   if(s.board){
     const pm=await photoMapPromise;
     const file=photoFor(s.board,pm);
     if(file){const wrap=card.querySelector('[data-photo-wrap]');
       if(wrap){wrap.style.position='relative';wrap.style.height='72px';
         wrap.innerHTML=`<span style="position:absolute;inset:0;display:grid;place-items:center;font-size:40px">🖥</span><img src="photos/${file}" alt="${esc(s.board)}" style="position:absolute;inset:0;width:100%;height:100%;object-fit:contain;border-radius:8px;background:#fff" onerror="this.remove()">`;}}
   }
 });
}
// Router card buttons on the NAS page — Select / Health / Edit / Delete.
$('nasDiagrams').addEventListener('click',e=>{
 const b=e.target.closest('button[data-act]');if(!b)return;
 const act=b.dataset.act,id=b.dataset.id;
 if(act==='select'){$('router').value=id;$('router').dispatchEvent(new Event('change'));}
 if(act==='health')openHealth(id,b.dataset.name||'',b.dataset.host||'');
 if(act==='edit')editRouter(id);
 if(act==='delete')deleteRouter(id,b.dataset.name||'');
});
async function deleteRouter(id,name){
 if(!confirm('Delete MikroTik "'+name+'"?'))return;
 let r;
 if(id.includes(':')){const [owner,identity]=id.split(':');
   r=await fetch('admin_mikrotiks.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({token:token(),action:'delete',username:owner,identity})});
 } else {
   r=await fetch('delete_mikrotik.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({token:token(),identity:id})});
 }
 const d=await r.json();showMsg(d.message,!!d.success);
 if(d.success){if(selected===id)selected=null;loadRouters();}
}
async function editRouter(id){const r=await fetch('get_mikrotik.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({token:token(),identity:id})});const d=await r.json();if(!d.success||!d.mikrotik){showMsg(d.message||'Could not load router.',false);return;}const m=d.mikrotik;const me=(localStorage.getItem('mt-username')||'').toLowerCase();
 if(m.owner&&m.owner.toLowerCase()!==me){adminEditTarget={owner:m.owner,identity:m.identity};editingIdentity=null;}
 else{adminEditTarget=null;editingIdentity=m.identity;}
 ensureIfOption('aWan',m.wan_if);ensureIfOption('aWan2',m.wan2_if);ensureIfOption('aLan',m.lan_if);
 $('aName').value=m.name;$('aHotspot').value=m.hotspot_name||m.name||'';$('aHost').value=m.host;$('aPort').value=m.port;$('aUser').value=m.user;$('aPass').value='';$('aPass').required=false;$('aPass').placeholder='Leave blank to keep old password';$('aWan').value=m.wan_if||'';$('aWan2').value=m.wan2_if||'';$('aLan').value=m.lan_if||'';$('addModal').classList.add('open');}
async function openHealth(id,name,host){
 $('healthSub').textContent=name+' · '+host;$('healthDrawer').classList.add('open');
 const s=await apiFor(id,'status');$('healthRings').innerHTML=ring(+s.cpu||0,'CPU','#22c55e')+ring(+s.memory||0,'Memory','#eab308');$('hUptime').textContent=s.success?s.uptime:'—';
 const a=await apiFor(id,'hotspot_active');$('hActive').textContent=a.success?String((a.data||[]).length):'—';
}
$('healthClose').onclick=()=>$('healthDrawer').classList.remove('open');$('healthScrim').onclick=()=>$('healthDrawer').classList.remove('open');

// --- Table views ---
const VIEWS={
 users:{title:'Users Table',action:'hotspot_users',cols:['STATUS','USERNAME','PROFILE','MAC-ADDRESS','UPTIME','BYTES-IN','BYTES-OUT'],legend:'<span class="badge green">● Active</span> <span class="badge orange">● Expired</span> <span class="badge yellow">● Depleted</span> <span class="badge red">● Disabled</span>'},
 online:{title:'Online Users',action:'hotspot_active',cols:['STATUS','USERNAME','PROFILE','MAC-ADDRESS','UPTIME','BYTES-IN','BYTES-OUT']},
 cookies:{title:'Cookies',action:'cookies',cols:['USER','MAC-ADDRESS','DOMAIN','EXPIRES-IN']},
 hosts:{title:'Hosts',action:'hosts',cols:['MAC-ADDRESS','ADDRESS','TO-ADDRESS','SERVER','AUTHORIZED','BYPASSED','IDLE-TIMEOUT']},
 bindings:{title:'IP Bindings',action:'bindings',cols:['MAC-ADDRESS','ADDRESS','TO-ADDRESS','SERVER','TYPE','DISABLED','COMMENT']},
 cards:{title:'Cards Systems',action:'hotspot_users',cols:['USERNAME','PROFILE','MAC-ADDRESS','DISABLED','UPTIME']},
 'reports-traffic':{title:'Traffic',action:'interface_traffic',cols:['NAME','TYPE','RUNNING','RX','TX','RX_PACKETS','TX_PACKETS']},
 'reports-sessions':{title:'Users Sessions',action:'hotspot_active',cols:['STATUS','USERNAME','PROFILE','MAC-ADDRESS','UPTIME','BYTES-IN','BYTES-OUT']},
 sales:{title:'Sale Report',action:'sales_report',cols:['DATE','TIME','USERNAME','PROFILE','COMMENT','PRICE']},
 log:{title:'System Log',action:'logs',cols:['TIME','TOPICS','MESSAGE']},
 tools:{title:'Interfaces',action:'interfaces',cols:['NAME','TYPE','RUNNING','MTU']},
 'tools-health':{title:'System Health',action:'system_health',cols:['NAME','VALUE','TYPE']},
 'tools-resources':{title:'Resources',action:'resources',cols:['IDENTITY','VERSION','BOARD','ARCHITECTURE','CPU','CPU_COUNT','CPU_LOAD','UPTIME','FREE_MEMORY','TOTAL_MEMORY','FREE_HDD','TOTAL_HDD']},
 'tools-dhcp':{title:'DHCP Leases',action:'dhcp_leases',cols:['ADDRESS','MAC-ADDRESS','HOST-NAME','STATUS']},
 profiles:{title:'User Profiles',action:'profiles',cols:['NAME','SHARED-USERS','RATE-LIMIT','SESSION-TIMEOUT','IDLE-TIMEOUT']},
 'ip-pool':{title:'IP Pools',action:'ip_pool',cols:['NAME','RANGES','NEXT-POOL']},
 'vpn-secrets':{title:'PPP Secrets',action:'ppp_secrets',cols:['NAME','SERVICE','PROFILE','LOCAL-ADDRESS','REMOTE-ADDRESS','DISABLED','LAST-LOGGED-OUT']},
 'vpn-active':{title:'PPP Active',action:'ppp_active',cols:['NAME','SERVICE','ADDRESS','UPTIME','CALLER-ID']},
 'vpn-wireguard':{title:'WireGuard Peers',action:'wg_peers',cols:['INTERFACE','PUBLIC-KEY','ALLOWED-ADDRESS','ENDPOINT-ADDRESS','LAST-HANDSHAKE','TX','RX','DISABLED']},
 'vpn-ipsec':{title:'IPsec Peers',action:'ipsec_peers',cols:['NAME','ADDRESS','EXCHANGE-MODE','PROFILE','DISABLED']},
 'vpn-ipsec-policies':{title:'IPsec Policies',action:'ipsec_policies',cols:['SRC-ADDRESS','DST-ADDRESS','SA-SRC-ADDRESS','SA-DST-ADDRESS','ACTION','DISABLED']},
 firewall:{title:'Firewall Filter',action:'firewall',cols:['CHAIN','ACTION','SRC-ADDRESS','DST-ADDRESS','PROTOCOL','DST-PORT','COMMENT']},
};
async function loadSalesReport(all=false){
 const s=all?'all':parsePickedDate($('sStart').value), e=all?'all':parsePickedDate($('sEnd').value);
 if(!all&&(!s||!e)){showMsg('Dates must be like 01/DEC/2026.',false);return;}
 const d=await api('sales_report',all?{start:'all',end:'all',profile:$('sProfile')?$('sProfile').value:''}:{start:s,end:e,profile:$('sProfile')?$('sProfile').value:''});
 if(!d.success){showMsg(d.message,false);return;}
 cache=d.data||[];totalRows=d.total||cache.length;page=1;renderTable('sales');await renderDiagrams('sales',cache);
 $('tableTitle').textContent=all?`Sale Report — All — Total AED ${d.total_price||0}`:`Sale Report ${fmtReportDate(d.start)} to ${fmtReportDate(d.end)} — Total AED ${d.total_price||0}`;
 showMsg(`Sale Report: ${totalRows} sale(s), Total AED ${d.total_price||0}.`,true);
}
function downloadSalesCSV(){
 const head=['DATE','TIME','USERNAME','PROFILE','COMMENT','PRICE'];
 const lines=[head.join(',')].concat(cache.map(r=>[r.date||'',r.time||'',r.username||'',r.profile||'',r.comment||'',r.price??0].map(v=>'"'+String(v).replace(/"/g,'""')+'"').join(',')));
 const blob=new Blob([lines.join('\n')],{type:'text/csv'});const a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=`report-mikhmon-${$('sStart').value||'all'}-${$('sEnd').value||'all'}.csv`;a.click();URL.revokeObjectURL(a.href);
}
async function loadTableView(v){
 if(ifTimer)clearInterval(ifTimer);
 $('ifDevice').innerHTML='';
 page=1;statusFilter='';profileFilter='';serviceFilter='';vpnStatusFilter='';wgIfaceFilter='';wgStatusFilter='';const pf=$('userProfileFilter');if(pf)pf.value='';const vsf=$('vpnServiceFilter');if(vsf)vsf.value='';const wif=$('wgIfaceFilter');if(wif)wif.value='';
 $('tablePanel').classList.remove('hidden');$('voucherPanel').classList.remove('hidden');
 // Form panel sits above the table again (Profiles moves it below the table).
 $('view-table').insertBefore($('formPanel'),$('tablePanel'));
 // PPP Active / WireGuard: the search bar (toolbar) sits UNDER the 1st
 // row of summary cards and ABOVE the session/peer cards, so the whole
 // table panel moves up before the diagrams. Every other view keeps
 // the panel with its table, below the diagrams.
 if(v==='vpn-active'||v==='vpn-wireguard')$('view-table').insertBefore($('tablePanel'),$('tableDiagrams'));
 else $('view-table').insertBefore($('tablePanel'),$('voucherPanel'));
 const def=VIEWS[v]||VIEWS.users;
 $('tableTitle').textContent=def.title;$('statusLegend').innerHTML=def.legend||'';
 $('voucherPanel').style.display=v==='cards'?'':'none';
 // Mikhmon forms
 const fp=$('formPanel'),fb=$('formBody');
 // Users list: no Add Hotspot User form and no Users by Profile diagram —
 // just the dashboard cards and the table.
 if(v==='users'){fp.classList.add('hidden');}
 else if(v==='profiles'){fp.classList.remove('hidden');$('formTitle').textContent='Add User Profile';
  // User Profiles table first, then the form below it.
  $('tablePanel').after(fp);
  const lbl='style="display:flex;align-items:center;gap:10px"';
  const sp='style="width:130px;flex:none"';
  fb.innerHTML=`<form id="addProfileForm" style="display:flex;flex-direction:column;gap:10px;max-width:420px"><label ${lbl}><span ${sp}>Profile Name:</span><input id="pName" placeholder="Profile name" required style="flex:1"></label><label ${lbl}><span ${sp}>Rate Limit:</span><input id="pRate" placeholder="e.g. 5M/5M" style="flex:1"></label><label ${lbl}><span ${sp}>Shared Users:</span><input id="pShared" placeholder="e.g. 1" type="number" style="flex:1"></label><label ${lbl}><span ${sp}>Session Timeout:</span><input id="pSession" placeholder="e.g. 1d" style="flex:1"></label><label ${lbl}><span ${sp}>Validity:</span><input id="pValidity" placeholder="e.g. 30d" value="30d" style="flex:1"></label><label ${lbl}><span ${sp}>Expired Mode:</span><select id="pExp" style="flex:1"><option value="remc">Remove &amp; Record</option><option value="rem">Remove</option><option value="ntfc">Notice &amp; Record</option><option value="ntf">Notice</option><option value="0">None</option></select></label><label ${lbl}><span ${sp}>Price AED:</span><input id="pPrice" placeholder="Price AED" type="number" style="flex:1"></label><label ${lbl}><span ${sp}>Lock:</span><select id="pLock" style="flex:1"><option value="Disable">Lock: Disable</option><option value="Enable">Lock: Enable</option></select></label><div style="display:flex;gap:8px"><button class="btn-teal" id="pSubmit" style="flex:1">+ Add Profile</button><button type="button" class="btn-white hidden" id="pCancel">Cancel</button></div></form><p class="muted">Like Mikhmon: creating or editing a profile also writes its on-login script on the router — first login sets the expiry, and Remove/Notice &amp; Record also records the sale for the Sale Report. Works on RouterOS 6 and 7.</p>`;
  let editingProfileId=null;
  window.editProfile=(id)=>{const r=cache.find(x=>x['.id']===id);if(!r)return;editingProfileId=id;$('pName').value=r.name||'';$('pRate').value=r['rate-limit']||'';$('pShared').value=r['shared-users']||'';$('pSession').value=r['session-timeout']||'';$('pSubmit').textContent='Save Profile';$('pCancel').classList.remove('hidden');$('formTitle').textContent='Edit User Profile — '+r.name;$('pName').scrollIntoView({behavior:'smooth',block:'center'});};
  $('pCancel').onclick=()=>{editingProfileId=null;$('addProfileForm').reset();$('pSubmit').textContent='+ Add Profile';$('pCancel').classList.add('hidden');$('formTitle').textContent='Add User Profile';};
  $('addProfileForm').onsubmit=async e=>{e.preventDefault();const body={name:$('pName').value.trim(),rate_limit:$('pRate').value.trim(),shared_users:$('pShared').value.trim(),session_timeout:$('pSession').value.trim(),validity:$('pValidity').value.trim(),expmode:$('pExp').value,price:$('pPrice').value.trim(),lock:$('pLock').value};const d=editingProfileId?await api('profile_edit',{id:editingProfileId,...body}):await api('profile_add',body);showMsg(d.message,!!d.success);if(d.success)loadTableView(v);};}

 else if(v==='bindings'){fp.classList.remove('hidden');$('formTitle').textContent='Add IP Binding';
  // IP Bindings table first, then the form below it (same as Profiles).
  $('tablePanel').after(fp);
  const lbl='style="display:flex;align-items:center;gap:10px"';
  const sp='style="width:130px;flex:none"';
  fb.innerHTML=`<form id="addBindingForm" style="display:flex;flex-direction:column;gap:10px;max-width:420px"><label ${lbl}><span ${sp}>MAC Address:</span><input id="bMac" placeholder="AA:BB:CC:DD:EE:FF" required style="flex:1" autocapitalize="characters"></label><label ${lbl}><span ${sp}>IP Address:</span><input id="bAddr" placeholder="e.g. 192.168.88.50" required style="flex:1"></label><label ${lbl}><span ${sp}>To Address:</span><input id="bToAddr" placeholder="optional — NAT target" style="flex:1"></label><label ${lbl}><span ${sp}>Server:</span><input id="bServer" placeholder="e.g. hotspot1 (blank = all)" style="flex:1"></label><label ${lbl}><span ${sp}>Type:</span><select id="bType" style="flex:1"><option value="regular">regular — login required</option><option value="bypassed">bypassed — no login needed</option><option value="blocked">blocked — no access</option></select></label><label ${lbl}><span ${sp}>Comment:</span><input id="bComment" placeholder="optional" style="flex:1"></label><div style="display:flex;gap:8px"><button class="btn-teal" style="flex:1">+ Add Binding</button></div></form><p class="muted">Like Mikhmon: bypassed = the device skips the login page (printers, cameras), blocked = no internet at all, regular = must log in with a voucher.</p>`;
  $('addBindingForm').onsubmit=async e=>{e.preventDefault();const d=await api('binding_add',{mac_address:$('bMac').value.trim(),address:$('bAddr').value.trim(),to_address:$('bToAddr').value.trim(),server:$('bServer').value.trim(),type:$('bType').value,comment:$('bComment').value.trim()});showMsg(d.message,!!d.success);if(d.success)loadTableView(v);};}

 else if(v==='cards'){
  // Cards System = Generate only, like Mikhmon: the same 4 dashboard
  // cards on top, then the Generate form. No users table, no diagrams.
  fp.classList.remove('hidden');$('formTitle').textContent='Generate Cards (Mikhmon)';
  $('tablePanel').classList.add('hidden');$('voucherPanel').classList.add('hidden');$('tableDiagrams').innerHTML='';
  const [u,a,c]=await Promise.all([api('hotspot_users'),api('hotspot_active'),api('cookies')]);
  const totalUsers=u.success?(u.total||(u.data||[]).length):0;
  $('tableStats').innerHTML=dashCardsHTML(totalUsers,a.success?(a.data||[]).length:0,c.success?(c.data||[]).length:0);
  fb.innerHTML=`<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;align-items:start"><form id="genForm" style="display:flex;flex-direction:column;gap:10px"><label style="display:flex;align-items:center;gap:10px"><span style="width:110px;flex:none">Qty:</span><input id="gQty" type="number" value="1" min="1" max="500" style="flex:1"></label><label style="display:flex;align-items:center;gap:10px"><span style="width:110px;flex:none">Server:</span><select id="gServer" style="flex:1"><option value="all">all</option></select></label><label style="display:flex;align-items:center;gap:10px"><span style="width:110px;flex:none">User Mode:</span><select id="gMode" style="flex:1"><option value="vc">Username = Password</option><option value="up">Username &amp; Password</option></select></label><label style="display:flex;align-items:center;gap:10px"><span style="width:110px;flex:none">Name Length:</span><select id="gLen" style="flex:1"><option>1</option><option>2</option><option>3</option><option selected>4</option><option>5</option><option>6</option><option>7</option><option>8</option></select></label><label style="display:flex;align-items:center;gap:10px"><span style="width:110px;flex:none">Prefix:</span><input id="gPrefix" maxlength="6" placeholder="e.g. T" style="flex:1"></label><label style="display:flex;align-items:center;gap:10px"><span style="width:110px;flex:none">Character:</span><select id="gChar" style="flex:1"><option value="lower">Random abcd</option><option value="upper">Random ABCD</option><option value="upplow">Random aBcD</option><option value="num">Random 1234</option><option value="mix">Random abcd1234</option><option value="mix1">Random ABCD1234</option><option value="mix2">Random aBcD1234</option></select></label><label style="display:flex;align-items:center;gap:10px"><span style="width:110px;flex:none">Profile:</span><select id="gProfile" style="flex:1"><option value="default">default</option></select></label><label style="display:flex;align-items:center;gap:10px"><span style="width:110px;flex:none">Time Limit:</span><input id="gTimeLimit" placeholder="e.g. 2h, 30m" style="flex:1"></label><label style="display:flex;align-items:center;gap:10px"><span style="width:110px;flex:none">Data Limit:</span><span style="display:flex;gap:6px;flex:1"><input id="gDataLimit" type="number" min="0" max="9999" style="flex:1"><select id="gMbGb" style="width:72px;flex:none"><option value="1048576">MB</option><option value="1073741824">GB</option></select></span></label><label style="display:flex;align-items:center;gap:10px"><span style="width:110px;flex:none">Comment:</span><input id="gComment" placeholder="e.g. DEC, STAFF — optional" style="flex:1" autocapitalize="characters"></label><p id="genValidPrice" class="sub" style="margin:0;min-height:18px"></p><div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn-teal" id="genBtn" style="flex:1">Generate</button><button type="button" class="btn-white" id="printDefaultBtn">🖨 Print</button><button type="button" class="btn-white" id="printQrBtn">QR</button><button type="button" class="btn-white" id="printSmallBtn">Small</button></div></form><div id="lastGen"></div></div><div id="genList" style="margin-top:12px"></div>`;
  await loadProfileOptions('gProfile');
  const srv=await api('hotspot_servers');
  if(srv.success){const sel=$('gServer');(srv.data||[]).forEach(s=>{if(s.name){const o=document.createElement('option');o.value=s.name;o.textContent=s.name;sel.appendChild(o);}});}
  // Validity / Price / Lock for the chosen profile (Mikhmon GetVP).
  const showGenVP=async()=>{const d=await api('profile_valid',{profile:$('gProfile').value.trim()});const el=$('genValidPrice');if(!el)return;el.textContent=d.success?('Validity: '+(d.validity||'-')+' | Price: '+(d.price?('AED '+d.price):'-')+' | Lock User: '+(d.lock||'Disable')):'';};
  $('gProfile').onchange=showGenVP;showGenVP();
  // Last Generate panel (Mikhmon, right column) + print buttons.
  const renderLastGen=lg=>{const el=$('lastGen');if(!el)return;if(!lg){el.innerHTML=`<div class="panel"><div class="panel-head">Last Generate</div><div class="panel-body"><p class="muted">No vouchers generated yet.</p></div></div>`;return;}const row=(k,v)=>`<tr><td>${k}</td><td>${esc(String(v??'-'))}</td></tr>`;el.innerHTML=`<div class="panel"><div class="panel-head">Last Generate</div><div class="panel-body"><table class="tbl"><tbody>${row('Code',lg.code)}${row('Date',lg.date)}${row('Profile',lg.profile)}${row('Validity',lg.validity)}${row('Time Limit',lg.timelimit)}${row('Data Limit',lg.datalimit)}${row('Price',lg.price?('AED '+lg.price):'-')}${row('Selling Price',lg.sprice?('AED '+lg.sprice):'-')}${row('Lock User',lg.lock||'Disable')}</tbody></table></div></div>`;};
  let savedLg=null;try{savedLg=JSON.parse(localStorage.getItem('mt-lastgen')||'null');}catch(e){}renderLastGen(savedLg&&savedLg.comment?savedLg:null);
  const printBatch=variant=>{let lg=null;try{lg=JSON.parse(localStorage.getItem('mt-lastgen')||'null');}catch(e){}if(!lg||!lg.comment){showMsg('Generate vouchers first.',false);return;}window.open('voucher_print.php?token='+encodeURIComponent(localStorage.getItem('mt-token')||'')+'&identity='+encodeURIComponent(selected)+'&comment='+encodeURIComponent(lg.comment)+'&variant='+variant,'_blank');};
  $('printDefaultBtn').onclick=()=>printBatch('default');
  $('printQrBtn').onclick=()=>printBatch('qr');
  $('printSmallBtn').onclick=()=>printBatch('small');
  $('genForm').onsubmit=async e=>{e.preventDefault();const btn=$('genBtn');btn.disabled=true;btn.textContent='Generating…';try{const d=await api('voucher_generate',{qty:+$('gQty').value,server:$('gServer').value,mode:$('gMode').value,length:+$('gLen').value,prefix:$('gPrefix').value.trim(),char:$('gChar').value,profile:$('gProfile').value.trim(),timelimit:$('gTimeLimit').value.trim(),datalimit:+$('gDataLimit').value||0,mbgb:+$('gMbGb').value,comment:$('gComment').value.trim()});showMsg(d.message,!!d.success);if(d.success){const lg={comment:d.batch,code:d.code,date:d.date,profile:d.profile,validity:d.validity,price:d.price,sprice:d.sprice,timelimit:d.timelimit,datalimit:d.datalimit,lock:d.lock};try{localStorage.setItem('mt-lastgen',JSON.stringify(lg));}catch(e){}renderLastGen(lg);$('genList').innerHTML=`<p><b>Batch: ${esc(d.batch||'')}</b> — comment on every voucher starts with vc-&lt;batch&gt;</p><div class="tbl"><table><thead><tr><th>Username</th><th>Password</th><th>Profile</th><th>Comment</th></tr></thead><tbody>`+(d.data||[]).map(x=>`<tr><td><b>${esc(x.name)}</b></td><td>${esc(x.password)}</td><td>${esc(x.profile)}</td><td>${esc(x.comment||'')}</td></tr>`).join('')+'</tbody></table></div>';}}finally{btn.disabled=false;btn.textContent='Generate';}};
  return;}
 else if(v==='sales'){fp.classList.remove('hidden');$('formTitle').textContent='Sale Report';
  // Default: 1st of the CURRENT month to today (local dates, not UTC).
  // e.g. today 12/2/2026 → Start 12/1/2026, End 12/2/2026.
  const now=new Date(), first=new Date(now.getFullYear(),now.getMonth(),1), last=now, fmt=d=>d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');
  fb.innerHTML=`<form id="salesForm" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center"><label>Start <span style="display:inline-flex;gap:4px;align-items:center"><input id="sStart" value="${fmtReportDate(fmt(first))}" placeholder="01/DEC/2026" style="width:130px"><button type="button" class="btn-white" id="sStartCal" style="height:36px;padding:0 10px" title="Pick a date">📅</button><input type="date" id="sStartDate" style="position:absolute;opacity:0;width:1px;height:1px;pointer-events:none"></span></label><label>End <span style="display:inline-flex;gap:4px;align-items:center"><input id="sEnd" value="${fmtReportDate(fmt(last))}" placeholder="02/DEC/2026" style="width:130px"><button type="button" class="btn-white" id="sEndCal" style="height:36px;padding:0 10px" title="Pick a date">📅</button><input type="date" id="sEndDate" style="position:absolute;opacity:0;width:1px;height:1px;pointer-events:none"></span></label><label>Profile <select id="sProfile"><option value="">All profiles</option></select></label><button class="btn-teal">Filter</button><button type="button" class="btn-white" id="salesAllBtn">All</button><button type="button" class="btn-white" id="salesCsvBtn">CSV</button><button type="button" class="btn-white" id="printPdfBtn">🖨 Print / PDF</button></form>`;
  loadProfileOptions('sProfile');
  // 📅 opens the calendar; the picked date is written back as 01/DEC/2026.
  // Typing a date and leaving the box normalises it to the same format.
  const wireCal=(textId,dateId,btnId)=>{
    const t=$(textId), d=$(dateId), b=$(btnId);
    b.onclick=()=>{const p=parsePickedDate(t.value);if(p)d.value=p;if(d.showPicker)d.showPicker();else d.click();};
    d.onchange=()=>{if(d.value)t.value=fmtReportDate(d.value);};
    t.onblur=()=>{const p=parsePickedDate(t.value);if(p)t.value=fmtReportDate(p);};
  };
  wireCal('sStart','sStartDate','sStartCal');
  wireCal('sEnd','sEndDate','sEndCal');
  $('salesForm').onsubmit=e=>{e.preventDefault();loadSalesReport();};
  $('salesAllBtn').onclick=()=>loadSalesReport(true);
  $('salesCsvBtn').onclick=downloadSalesCSV;
  $('printPdfBtn').onclick=()=>{const s=parsePickedDate($('sStart').value),e=parsePickedDate($('sEnd').value);if(!s||!e){showMsg('Dates must be like 01/DEC/2026.',false);return;}const u=`sales_print.php?token=${encodeURIComponent(token())}&identity=${encodeURIComponent(selected)}&start=${encodeURIComponent(s)}&end=${encodeURIComponent(e)}&profile=${encodeURIComponent($('sProfile').value)}`;window.open(u,'_blank');};
  $('tbody').innerHTML='<tr><td class="muted">Loading…</td></tr>';
  await loadSalesReport();return;}
 else if(v==='vpn-secrets'){fp.classList.remove('hidden');$('formTitle').textContent='Add VPN User (PPP Secret)';
  // PPP Secrets table first, then the form below it (same as Profiles).
  $('tablePanel').after(fp);
  const lbl='style="display:flex;align-items:center;gap:10px"';
  const sp='style="width:130px;flex:none"';
  fb.innerHTML=`<form id="addPppForm" style="display:flex;flex-direction:column;gap:10px;max-width:420px"><label ${lbl}><span ${sp}>Username:</span><input id="ppName" placeholder="vpn user" required style="flex:1"></label><label ${lbl}><span ${sp}>Password:</span><input id="ppPass" placeholder="password" required style="flex:1"></label><label ${lbl}><span ${sp}>Service:</span><select id="ppService" style="flex:1"><option value="pptp">PPTP</option><option value="l2tp">L2TP</option><option value="sstp">SSTP</option><option value="pppoe">PPPoE</option><option value="ovpn">OVPN</option><option value="any">any — all services</option></select></label><label ${lbl}><span ${sp}>Profile:</span><input id="ppProfile" placeholder="default" value="default" style="flex:1"></label><label ${lbl}><span ${sp}>Local Address:</span><input id="ppLocal" placeholder="optional" style="flex:1"></label><label ${lbl}><span ${sp}>Remote Address:</span><input id="ppRemote" placeholder="optional" style="flex:1"></label><label ${lbl}><span ${sp}>Comment:</span><input id="ppComment" placeholder="optional" style="flex:1"></label><div style="display:flex;gap:8px"><button class="btn-teal" style="flex:1">+ Add VPN User</button></div></form><p class="muted">PPTP, L2TP and SSTP are all PPP, so one secret is tied to the service you pick here — or "any" to let the same user connect over any of them. Use the Service dropdown above the table to filter by service.</p>`;
  $('addPppForm').onsubmit=async e=>{e.preventDefault();const d=await api('ppp_secret_add',{name:$('ppName').value.trim(),password:$('ppPass').value.trim(),service:$('ppService').value,profile:$('ppProfile').value.trim(),local_address:$('ppLocal').value.trim(),remote_address:$('ppRemote').value.trim(),comment:$('ppComment').value.trim()});showMsg(d.message,!!d.success);if(d.success)loadTableView(v);};}
 else if(v==='vpn-wireguard'){fp.classList.remove('hidden');$('formTitle').textContent='Add WireGuard Peer';
  // Add form below the peer cards (the toolbar is above the cards now).
  $('tableDiagrams').after(fp);
  const lbl='style="display:flex;align-items:center;gap:10px"';
  const sp='style="width:130px;flex:none"';
  fb.innerHTML=`<form id="addWgForm" style="display:flex;flex-direction:column;gap:10px;max-width:420px"><label ${lbl}><span ${sp}>Interface:</span><select id="wgIface" style="flex:1"></select></label><label ${lbl}><span ${sp}>Public Key:</span><input id="wgKey" placeholder="peer's public key" required style="flex:1"></label><label ${lbl}><span ${sp}>Allowed Address:</span><input id="wgAllowed" placeholder="e.g. 10.0.0.2/32" required style="flex:1"></label><label ${lbl}><span ${sp}>Endpoint:</span><input id="wgEndpoint" placeholder="optional — peer IP" style="flex:1"></label><label ${lbl}><span ${sp}>Endpoint Port:</span><input id="wgEpPort" placeholder="optional" type="number" min="1" max="65535" style="flex:1"></label><label ${lbl}><span ${sp}>Comment:</span><input id="wgComment" placeholder="optional" style="flex:1"></label><div style="display:flex;gap:8px"><button class="btn-teal" style="flex:1">+ Add Peer</button></div></form><p class="muted">Allowed Address is the peer's tunnel IP with its prefix, e.g. 10.0.0.2/32. The public key comes from the peer device itself. Endpoint is only needed if this router must start the connection to the peer.</p>`;
  const wi=await api('wg_interfaces');
  const sel=$('wgIface');
  if(wi.success){(wi.data||[]).forEach(w=>{if(w.name){const o=document.createElement('option');o.value=w.name;o.textContent=w.name;sel.appendChild(o);}});}
  if(!sel.options.length)sel.innerHTML='<option value="">No WireGuard interface — create one on the router first</option>';
  $('addWgForm').onsubmit=async e=>{e.preventDefault();const d=await api('wg_peer_add',{interface:$('wgIface').value,public_key:$('wgKey').value.trim(),allowed_address:$('wgAllowed').value.trim(),endpoint_address:$('wgEndpoint').value.trim(),endpoint_port:+$('wgEpPort').value||0,comment:$('wgComment').value.trim()});showMsg(d.message,!!d.success);if(d.success)loadTableView(v);};}
 else fp.classList.add('hidden');
 $('tbody').innerHTML='<tr><td class="muted">Loading…</td></tr>';
 const d=await api(def.action);if(!d.success){$('tbody').innerHTML='<tr><td>'+esc(d.message||'Failed.')+'</td></tr>';return;}
 cache=d.data||[];totalRows=d.total||cache.length;
 // Users list: Used / Not-Used is checked by uptime and bytes — a voucher
 // counts as Used when it has any uptime, any bytes in/out, or is online
 // right now. Not-Used = zero uptime and zero bytes (never logged in).
 if(v==='users'||v==='cards'){
   const online=new Set();
   const ac=await api('hotspot_active');if(ac.success)(ac.data||[]).forEach(c=>{if(c.user)online.add(c.user);});
   cache.forEach(r=>{const nm=r.name||r.username||'';const used=uptimeSecs(r.uptime)>0||(+r['bytes-in']||0)>0||(+r['bytes-out']||0)>0||online.has(nm);r._status=isDis(r.disabled)?'Disabled':(used?'Used':'Not-Used');});
   const pf=$('userProfileFilter');pf.classList.remove('hidden');loadProfileOptions('userProfileFilter');
 } else $('userProfileFilter').classList.add('hidden');
 // VPN filters, visible like the Users page profile dropdown:
 // Service on PPP Secrets + PPP Active, Interface + Status on WireGuard.
 const vsf2=$('vpnServiceFilter');if(vsf2)vsf2.classList.toggle('hidden',!(v==='vpn-secrets'||v==='vpn-active'));
 const wif2=$('wgIfaceFilter');if(wif2)wif2.classList.toggle('hidden',v!=='vpn-wireguard');
 // Online Users shows the SAME table as the Users list, only online users:
 // join each active session with its hotspot user (profile, MAC, bytes,
 // disabled) so the users-list columns render for it.
 if(v==='online'||v==='reports-sessions'){
   const u=await api('hotspot_users');
   if(u.success){const m={};(u.data||[]).forEach(x=>{m[x.name||x.username||'']=x;});cache.forEach(r=>{const hu=m[r.user]||{};r._profile=hu.profile||'—';r.name=r.user;r.profile=hu.profile||'—';r['mac-address']=r['mac-address']||hu['mac-address']||'';r['bytes-in']=hu['bytes-in']||0;r['bytes-out']=hu['bytes-out']||0;r.disabled=hu.disabled||'no';r._status='Used';});}
 }
 page=1;renderTable(v);updateBulkBar();await renderDiagrams(v,cache);
 // Interfaces page: cards only — the table below is not needed.
 if(v==='tools'){$('tablePanel').classList.add('hidden');loadInterfaceCards();}
 // PPP Active / WireGuard are cards too, but the toolbar (search,
 // Actions, filters) must stay visible — only the table + pager hide.
 // Hiding the whole panel also hid the search box, so there was no way
 // to search or filter the cards at all.
 const tbl=$('tablePanel').querySelector('.tbl'), pgr=$('tablePanel').querySelector('.pager');
 if(v==='vpn-active'||v==='vpn-wireguard'){$('tablePanel').classList.remove('hidden');if(tbl)tbl.classList.add('hidden');if(pgr)pgr.classList.add('hidden');}
 else{if(tbl)tbl.classList.remove('hidden');if(pgr)pgr.classList.remove('hidden');}
 if(v==='vpn-active')loadVpnActiveCards();
 if(v==='vpn-wireguard')loadWgCards();
 if(d.message)showMsg(d.message,true);
}
function renderTable(v){
 const def=VIEWS[v]||VIEWS.users;
 const q=$('search').value.toLowerCase();
 // Users list search: any text matches username, profile or comment.
 // "!!comment" (Mikhmon-style) searches the COMMENT column only.
 // Other views keep the old match-everything search.
 const userViews=['users','online','cards','cookies','reports-sessions'];
 const hay=r=>userViews.includes(v)
   ?[(r.name||r.username||r.user||''),(r.profile||r._profile||''),(r.comment||'')].join(' ').toLowerCase()
   :JSON.stringify(r).toLowerCase();
 let rows=cache.filter(r=>!q||(q.startsWith('!!')?(r.comment||'').toLowerCase().includes(q.slice(2)):hay(r).includes(q)));
 // Users list filters: status (Used / Not-Used / Disabled) + profile.
 if(v==='users'||v==='cards'){
   if(statusFilter)rows=rows.filter(r=>(r._status||'')===statusFilter);
   if(profileFilter)rows=rows.filter(r=>(r.profile||'')===profileFilter);
   const n=s=>cache.filter(r=>(r._status||'')===s).length;
   // Chips keep the same colours as the STATUS badges:
   // Used = green, Not Used = orange, Disabled = red, All = grey.
   const chip=(label,count,filter,cls)=>`<button class="badge ${cls}" data-status="${filter}" style="cursor:pointer;border:2px solid transparent;padding:4px 10px;font-size:12px;${statusFilter===filter?'border-color:#26343d':''}">● ${label} ${count}</button>`;
   $('statusLegend').innerHTML=chip('Used',n('Used'),'Used','green')+chip('Not Used',n('Not-Used'),'Not-Used','orange')+chip('Disabled',n('Disabled'),'Disabled','red')+chip('All',cache.length,'','grey');
 } else if(def.legend) $('statusLegend').innerHTML=def.legend;
 // PPP Secrets: service (dropdown) + status chips (Total / Online /
 // Offline / Disabled). The status comes from the API (_status).
 if(v==='vpn-secrets'){
   if(serviceFilter)rows=rows.filter(r=>(r.service||'').toLowerCase()===serviceFilter);
   if(vpnStatusFilter)rows=rows.filter(r=>(r._status||'')===vpnStatusFilter);
   const svc=serviceFilter?`<button class="badge grey" data-svc-clear style="cursor:pointer">Service: ${esc(serviceFilter.toUpperCase())} ✕</button>`:'';
   $('statusLegend').innerHTML=vpnChips(cache,vpnStatusFilter)+svc;
 }
 // PPP Active: same filters, for the bulk "Disconnect shown" target.
 // The chips themselves are rendered by renderVpnActiveCards() (live,
 // every 3s), so the table doesn't touch statusLegend here.
 if(v==='vpn-active'){
   if(serviceFilter)rows=rows.filter(r=>(r.service||'').toLowerCase()===serviceFilter);
   if(vpnStatusFilter)rows=rows.filter(r=>(r._status||'Online')===vpnStatusFilter);
 }
 // WireGuard filter: interface (dropdown) + status chips (Total /
 // Online / Offline / Disabled). The same filters are applied to the
 // cards in renderWgCards(), so the table rows and the cards always
 // agree (the bulk actions use these filtered rows).
 if(v==='vpn-wireguard'){
   const hasHs=cache.some(r=>r['last-handshake']);
   cache.forEach(r=>{r._status=wgStatus(r,hasHs);});
   if(wgIfaceFilter)rows=rows.filter(r=>(r.interface||'')===wgIfaceFilter);
   if(wgStatusFilter)rows=rows.filter(r=>(r._status||'')===wgStatusFilter);
   $('statusLegend').innerHTML=vpnChips(cache,wgStatusFilter);
 }
 filteredRows=rows;
 const effPerPage=perPage==='all'?Math.max(rows.length,1):perPage;
 const pages=Math.max(1,Math.ceil(rows.length/effPerPage));page=Math.min(page,pages);pageCount=pages;
 const slice=rows.slice((page-1)*effPerPage,page*effPerPage);
 $('count').textContent=(totalRows||rows.length)+' rows';
 $('tablePager').textContent=`Showing ${rows.length?(page-1)*effPerPage+1:0} to ${Math.min(rows.length,page*effPerPage)} of ${totalRows||rows.length} entries`;
 const pi=$('pageInfo');if(pi)pi.textContent=`Page ${page} of ${pages}`;
 const pv=$('pagePrev'),nx=$('pageNext');if(pv)pv.disabled=page<=1;if(nx)nx.disabled=page>=pages;
 // Sale Report: no checkbox column on the left — a serial number (№)
 // instead. The DATE format is left exactly as it comes from the router.
 const showCheck=v!=='sales';
 $('thead').innerHTML='<tr>'+(showCheck?'<th><input type="checkbox" id="checkAll"></th>':'<th>№</th>')+def.cols.map(c=>'<th>'+esc(c)+'</th>').join('')+(v==='sales'?'':'<th>Actions</th>')+'</tr>';
 const ca=$('checkAll');if(ca)ca.onclick=e=>{document.querySelectorAll('#tbody input.row-check').forEach(c=>c.checked=e.target.checked);updateBulkBar();};
 $('tbody').innerHTML=slice.map((r,i)=>{
  let act='';
  const nm=esc(r.name||r.username||r.user||''), id=esc(r['.id']||'');
  if(v==='users'||v==='cards')act=`<button class="btn-blue" data-act="reset" data-name="${nm}">Reset</button> <button class="btn-white" data-act="edit" data-id="${id}">Edit</button> <button class="btn-white" data-act="toggle" data-id="${id}" data-was="${isDis(r.disabled)}">${isDis(r.disabled)?'Enable':'Disable'}</button> <button class="btn-danger" data-act="delete" data-id="${id}">Delete</button>`;
  if(v==='profiles')act=`<button class="btn-blue" data-act="edit-profile" data-id="${id}">Edit</button> <button class="btn-danger" data-act="delete-profile" data-id="${id}">Delete</button>`;
  if(v==='online'||v==='reports-sessions')act=`<button class="btn-blue" data-act="reset" data-name="${nm}">Reset</button> <button class="btn-danger" data-act="kick" data-id="${id}">Kick</button>`;
  if(v==='cookies')act=`<button class="btn-danger" data-act="delete-cookie" data-id="${id}">Remove</button>`;
  if(v==='hosts')act=`<button class="btn-danger" data-act="delete-host" data-id="${id}">Remove</button>`;
  if(v==='bindings')act=`<button class="btn-white" data-act="binding-toggle" data-id="${id}" data-was="${isDis(r.disabled)}">${isDis(r.disabled)?'Enable':'Disable'}</button> <button class="btn-blue" data-act="binding-edit" data-id="${id}">Edit</button> <button class="btn-danger" data-act="binding-delete" data-id="${id}">Delete</button>`;
  if(v==='tools')act=`<button class="btn-white" data-act="if-toggle" data-id="${id}" data-was="${isDis(r.disabled)}">${isDis(r.disabled)?'Enable':'Disable'}</button> <button class="btn-blue" data-act="if-edit" data-id="${id}">Edit</button>`;
  if(v==='vpn-secrets')act=`<button class="btn-white" data-act="ppp-toggle" data-id="${id}" data-was="${isDis(r.disabled)}">${isDis(r.disabled)?'Enable':'Disable'}</button> <button class="btn-blue" data-act="ppp-edit" data-id="${id}">Edit</button> <button class="btn-danger" data-act="ppp-delete" data-id="${id}">Delete</button>`;
  if(v==='vpn-active')act=`<button class="btn-danger" data-act="ppp-disconnect" data-id="${id}">Disconnect</button>`;
  if(v==='vpn-wireguard')act=`<button class="btn-white" data-act="wg-toggle" data-id="${id}" data-was="${isDis(r.disabled)}">${isDis(r.disabled)?'Enable':'Disable'}</button> <button class="btn-blue" data-act="wg-edit" data-id="${id}">Edit</button> <button class="btn-danger" data-act="wg-delete" data-id="${id}">Delete</button>`;
  if(v==='vpn-ipsec')act=`<button class="btn-white" data-act="ipsec-toggle" data-id="${id}" data-was="${isDis(r.disabled)}">${isDis(r.disabled)?'Enable':'Disable'}</button> <button class="btn-danger" data-act="ipsec-delete" data-id="${id}">Delete</button>`;
  if(v==='vpn-ipsec-policies')act=`<button class="btn-white" data-act="ipsec-policy-toggle" data-id="${id}" data-was="${isDis(r.disabled)}">${isDis(r.disabled)?'Enable':'Disable'}</button> <button class="btn-danger" data-act="ipsec-policy-delete" data-id="${id}">Delete</button>`;
  // No Reset button in the Sale Report — reset lives only in the Users list.
  const cells=def.cols.map(c=>{
    let key=c.toLowerCase();let val=r[key]??r[c]??'';
    if(c==='USERNAME')val=r.name||r.username||r.user||'';
    if(c==='USER')val=r.user||r.name||'';
    if(c==='DISABLED')val=isDis(r[key]??r[c]??'')?'<span class="badge red">● Disabled</span>':'<span class="badge green">● Enabled</span>';
    if(c==='STATUS'){const st=r._status||(isDis(r.disabled)?'Disabled':'Used');val=st==='Used'?'<span class="badge green">● Used</span>':st==='Not-Used'?'<span class="badge orange">● Not-Used</span>':'<span class="badge red">● Disabled</span>';}
    if((v==='reports-traffic')&&(c==='RX'||c==='TX'))val=fmtBits(val);
    if(v==='tools-resources'&&['FREE_MEMORY','TOTAL_MEMORY','FREE_HDD','TOTAL_HDD'].includes(c))val=fmtBytes(val);
    if(v==='tools-resources'&&c==='CPU_LOAD')val=val===''?'—':val+'%';
    if(c==='BYTES-IN'||c==='BYTES-OUT')val=fmtBytes(val);
    if(c==='PUBLIC-KEY')val=String(val||'').length>16?String(val).slice(0,16)+'…':val;
    if(v==='vpn-wireguard'&&(c==='TX'||c==='RX'))val=fmtBytes(val);
    if(v==='sales'&&c==='DATE')val=fmtReportDate(val);
    return '<td>'+((c==='STATUS'||c==='DISABLED')?val:esc(val))+'</td>';
  }).join('');
  return '<tr>'+(showCheck?'<td><input type="checkbox" class="row-check" data-id="'+esc(r['.id']||'')+'" data-name="'+esc(r.name||r.username||r.user||'')+'"></td>':'<td>'+((page-1)*effPerPage+i+1)+'</td>')+cells+(v==='sales'?'':'<td style="white-space:nowrap">'+act+'</td>')+'</tr>';
 }).join('')||'<tr><td colspan="12" class="muted">No data available</td></tr>';
 updateBulkBar();
}
$('search').oninput=()=>{page=1;renderTable(view);if(view==='vpn-active')renderVpnActiveCards();if(view==='vpn-wireguard')renderWgCards();};
// Click a status chip (Used 100 / Not Used 300 / Disabled / All) to filter.
$('statusLegend').addEventListener('click',e=>{
 const b=e.target.closest('button[data-status]');if(b){statusFilter=b.dataset.status;page=1;renderTable(view);return;}
 const vs=e.target.closest('button[data-vpn-status]');if(vs){const f=vs.dataset.vpnStatus||'';if(view==='vpn-wireguard'){wgStatusFilter=f;page=1;renderTable(view);renderWgCards();}else{vpnStatusFilter=f;page=1;renderTable(view);if(view==='vpn-active')renderVpnActiveCards();}return;}
 const c=e.target.closest('button[data-svc-clear]');if(c){serviceFilter='';const vsf=$('vpnServiceFilter');if(vsf)vsf.value='';page=1;renderTable(view);if(view==='vpn-active')renderVpnActiveCards();}
});
$('userProfileFilter').onchange=e=>{profileFilter=e.target.value;page=1;renderTable(view);};
$('vpnServiceFilter').onchange=e=>{serviceFilter=e.target.value;page=1;renderTable(view);if(view==='vpn-active')renderVpnActiveCards();};
$('wgIfaceFilter').onchange=e=>{wgIfaceFilter=e.target.value;page=1;renderTable(view);if(view==='vpn-wireguard')renderWgCards();};
$('pagePrev').onclick=()=>{if(page>1){page--;renderTable(view);}};
$('pageNext').onclick=()=>{if(page<pageCount){page++;renderTable(view);}};
$('perPageSel').onchange=e=>{perPage=e.target.value==='all'?'all':parseInt(e.target.value)||10;page=1;renderTable(view);};
// Row action buttons — one delegated handler, no inline onclick.
$('tbody').addEventListener('click',async e=>{
 const b=e.target.closest('button[data-act]');if(!b)return;
 const act=b.dataset.act, id=b.dataset.id, name=b.dataset.name;
 if(act==='reset')return resetUser(name);
 if(act==='edit')return editUserPrompt(id);
 if(act==='toggle')return toggleUser(id,b.dataset.was==='true');
 if(act==='delete')return removeUser(id);
 if(act==='edit-profile')return editProfile(id);
 if(act==='delete-profile')return removeProfile(id);
 if(act==='kick')return kickActive(id);
 if(act==='delete-cookie'){if(!confirm('Remove this cookie?'))return;const d=await api('cookie_remove',{id});showMsg(d.message,!!d.success);loadTableView(view);}
 if(act==='delete-host'){if(!confirm('Remove this host?'))return;const d=await api('host_remove',{id});showMsg(d.message,!!d.success);loadTableView(view);}
 if(act==='binding-toggle')return toggleBinding(id,b.dataset.was==='true');
 if(act==='binding-edit')return editBindingPrompt(id);
 if(act==='binding-delete'){if(!confirm('Delete this IP Binding?'))return;const d=await api('binding_remove',{id});showMsg(d.message,!!d.success);loadTableView(view);}
 if(act==='if-toggle')return toggleInterface(id,b.dataset.was==='true');
 if(act==='if-edit')return editInterfacePrompt(id);
 if(act==='ppp-toggle')return togglePppSecret(id,b.dataset.was==='true');
 if(act==='ppp-edit')return editPppSecretPrompt(id);
 if(act==='ppp-delete'){if(!confirm('Delete this VPN user?'))return;const d=await api('ppp_secret_remove',{id});showMsg(d.message,!!d.success);loadTableView(view);}
 if(act==='ppp-disconnect'){if(!confirm('Disconnect this VPN session?'))return;const d=await api('ppp_active_remove',{id});showMsg(d.message,!!d.success);loadTableView(view);}
 if(act==='wg-toggle')return toggleWgPeer(id,b.dataset.was==='true');
 if(act==='wg-edit')return editWgPeerPrompt(id);
 if(act==='wg-delete'){if(!confirm('Delete this WireGuard peer?'))return;const d=await api('wg_peer_remove',{id});showMsg(d.message,!!d.success);loadTableView(view);}
 if(act==='ipsec-toggle')return toggleIpsecPeer(id,b.dataset.was==='true');
 if(act==='ipsec-delete'){if(!confirm('Delete this IPsec peer?'))return;const d=await api('ipsec_peer_remove',{id});showMsg(d.message,!!d.success);loadTableView(view);}
 if(act==='ipsec-policy-toggle')return toggleIpsecPolicy(id,b.dataset.was==='true');
 if(act==='ipsec-policy-delete'){if(!confirm('Delete this IPsec policy?'))return;const d=await api('ipsec_policy_remove',{id});showMsg(d.message,!!d.success);loadTableView(view);}
});
// Interface card buttons (Tools → Interfaces) — same actions as the rows.
$('tableDiagrams').addEventListener('click',async e=>{
 const b=e.target.closest('button[data-act]');if(!b)return;
 const act=b.dataset.act;
 if(act==='if-toggle')return toggleInterface(b.dataset.id,b.dataset.was==='true');
 if(act==='if-edit')return editInterfacePrompt(b.dataset.id);
 if(act==='if-kick'){if(!confirm('Kick '+b.dataset.name+'? The client will be disconnected and can connect again.'))return;const d=await api('interface_kick',{name:b.dataset.name});showMsg(d.message,!!d.success);if(d.success)loadTableView('tools');}
 if(act==='ppp-disconnect'){if(!confirm('Disconnect this VPN session?'))return;const d=await api('ppp_active_remove',{id:b.dataset.id});showMsg(d.message,!!d.success);loadTableView(view);}
 // WireGuard peer card buttons (VPN → WireGuard) — same actions as the rows.
 if(act==='wg-toggle')return toggleWgPeer(b.dataset.id,b.dataset.was==='true');
 if(act==='wg-edit')return editWgPeerPrompt(b.dataset.id);
 if(act==='wg-delete'){if(!confirm('Delete this WireGuard peer?'))return;const d=await api('wg_peer_remove',{id:b.dataset.id});showMsg(d.message,!!d.success);loadTableView(view);}
});
// Bulk actions on the ticked rows (checkboxes in the first column).
function checkedRows(){return [...document.querySelectorAll('#tbody input.row-check:checked')].map(c=>({id:c.dataset.id,name:c.dataset.name}));}
// Reset target: the ticked rows — or, when nothing is ticked, the rows
// the user searched / filtered to (the list currently shown).
function targetRows(){
 const sel=checkedRows();
 if(sel.length)return {rows:sel,searched:false};
 return {rows:filteredRows.map(r=>({id:r['.id']||'',name:r.name||r.username||r.user||''})),searched:true};
}
// Bulk bar: appears when rows are ticked in the Users list, with direct
// Enable / Disable / Delete / Print buttons (no menu, no typing).
function updateBulkBar(){
  const bar=$('bulkBar');if(!bar)return;
  const n=(view==='users'||view==='vpn-secrets')?checkedRows().length:0;
  bar.classList.toggle('hidden',!n);
  const c=$('bulkCount');if(c)c.textContent=n+' selected';
  // Print / QR / Small are voucher printing — only on the Users list.
  ['bulkPrint','bulkPrintQr','bulkPrintSmall'].forEach(id=>{const b=$(id);if(b)b.classList.toggle('hidden',view!=='users');});
}
async function bulkSet(action){
  const sel=checkedRows();
  if(!sel.length){showMsg('Tick a row first.',false);return;}
  const isVpn=view==='vpn-secrets';
  const what=isVpn?'VPN user(s)':'user(s)';
  if(action==='delete'&&!confirm('Delete '+sel.length+' '+what+'?'))return;
  for(const r of sel){
    if(isVpn){
      if(action==='enable')await api('ppp_secret_enable',{id:r.id});
      else if(action==='disable')await api('ppp_secret_disable',{id:r.id});
      else if(action==='delete')await api('ppp_secret_remove',{id:r.id});
    }else{
      if(action==='enable')await api('user_enable',{id:r.id});
      else if(action==='disable')await api('user_disable',{id:r.id});
      else if(action==='delete')await api('user_remove',{id:r.id});
    }
  }
  showMsg('Done — '+sel.length+' '+what+' '+action+'d.',true);loadTableView(view);
}
function bulkPrint(variant){
  const sel=checkedRows();
  if(!sel.length){showMsg('Tick a row first.',false);return;}
  const names=sel.map(r=>r.name).filter(Boolean);
  if(!names.length){showMsg('Tick a row first.',false);return;}
  if(!['default','qr','small'].includes(variant))variant='default';
  window.open('voucher_print.php?token='+encodeURIComponent(localStorage.getItem('mt-token')||'')+'&identity='+encodeURIComponent(selected)+'&users='+encodeURIComponent(names.join(','))+'&variant='+variant,'_blank');
}
$('bulkEnable').onclick=()=>bulkSet('enable');
$('bulkDisable').onclick=()=>bulkSet('disable');
$('bulkDelete').onclick=()=>bulkSet('delete');
$('bulkPrint').onclick=()=>bulkPrint('default');
$('bulkPrintQr').onclick=()=>bulkPrint('qr');
$('bulkPrintSmall').onclick=()=>bulkPrint('small');
$('tbody').addEventListener('change',e=>{if(e.target.classList.contains('row-check'))updateBulkBar();});
// Actions ▾ menu: filter by status / profile, plus bulk actions on ticked rows.
$('tableActions').onclick=()=>{
 const m=$('actionsMenu');
 if(!m.classList.contains('hidden')){m.classList.add('hidden');return;}
 const item=(label,fn,color)=>`<button class="btn-white" style="display:block;width:100%;text-align:left;margin:2px 0;${color?`color:${color};font-weight:700`:''}" data-fn="${fn}">${label}</button>`;
 const head=t=>`<div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.05em;padding:8px 10px 2px">${t}</div>`;
 // Interfaces page: the Actions menu has only Enable / Disable / Edit —
 // no Reset, no Delete, no user filters.
 if(view==='tools'){
  m.innerHTML=head('Actions — ticked interfaces')
   +item('Enable ticked','bulk:enable','#16a34a')
   +item('Disable ticked','bulk:disable','#dc2626')
   +item('Edit ticked','bulk:edit','#2563eb');
  m.classList.remove('hidden');return;
 }
 // Online Users: bulk Kick / Reset only (no user Enable/Disable/Delete —
 // these rows are active sessions, not hotspot users).
 if(view==='online'||view==='reports-sessions'){
  m.innerHTML=head('Bulk — ticked sessions')
   +item('Reset ticked','bulk:reset')
   +item('Kick ticked','bulk:kick','#dc2626');
  m.classList.remove('hidden');return;
 }
 // PPP Secrets: bulk Enable / Disable / Delete on the ticked (or
 // searched) rows — same pattern as the Users list. The service filter
 // is now the visible dropdown above the table, not a menu item.
 if(view==='vpn-secrets'){
  m.innerHTML=head('Bulk — ticked secrets')
   +item('Enable ticked','bulk:enable','#16a34a')+item('Disable ticked','bulk:disable','#dc2626')+item('Delete ticked','bulk:delete','#dc2626');
  m.classList.remove('hidden');return;
 }
 // PPP Active (cards): reload, or disconnect the sessions shown
 // (the search-filtered ones when a search is typed).
 if(view==='vpn-active'){
  m.innerHTML=head('Actions')
   +item('↻ Reload','reload','#2563eb')
   +item('Disconnect shown sessions','bulk:disconnect','#dc2626');
  m.classList.remove('hidden');return;
 }
 // WireGuard (cards): the table is hidden, so there are no checkboxes to
 // tick — bulk Enable / Disable / Delete act on the peers the search box
 // shows (all peers when the search is empty).
 if(view==='vpn-wireguard'){
  m.innerHTML=head('Bulk — searched peers')
   +item('Enable searched','bulk:enable','#16a34a')+item('Disable searched','bulk:disable','#dc2626')+item('Delete searched','bulk:delete','#dc2626')
   +head('Actions')
   +item('↻ Reload table','reload','#2563eb');
  m.classList.remove('hidden');return;
 }
 // Hosts / IP Bindings: no user filters — just reload the table.
 if(view==='hosts'||view==='bindings'||view.startsWith('vpn-')){
  m.innerHTML=head('Actions')
   +item('↻ Reload table','reload','#2563eb');
  m.classList.remove('hidden');return;
 }
 const profiles=[...new Set(cache.map(r=>r.profile).filter(Boolean))];
 m.innerHTML=head('Filter by status')
  +item('All users','all','#64748b')+item('● Used','Used','#16a34a')+item('● Not Used','Not-Used','#ea580c')+item('● Disabled','Disabled','#dc2626')
  +head('Filter by profile')
  +item('All profiles','prof:')+profiles.map(p=>item(esc(p),'prof:'+p)).join('')
  +head('Bulk — ticked rows')
  +item('Reset ticked','bulk:reset')+item('Enable ticked','bulk:enable')+item('Disable ticked','bulk:disable')+item('Delete ticked','bulk:delete');
 m.classList.remove('hidden');
};
$('actionsMenu').addEventListener('click',async e=>{
 const b=e.target.closest('button[data-fn]');if(!b)return;
 $('actionsMenu').classList.add('hidden');
 const fn=b.dataset.fn;
 if(fn==='reload'){loadTableView(view);return;}
 if(fn==='all'){statusFilter='';profileFilter='';$('userProfileFilter').value='';page=1;renderTable(view);return;}
 if(fn==='Used'||fn==='Not-Used'||fn==='Disabled'){statusFilter=fn;page=1;renderTable(view);return;}
 if(fn.startsWith('prof:')){profileFilter=fn.slice(5);$('userProfileFilter').value=profileFilter;page=1;renderTable(view);return;}
 if(fn.startsWith('svc:')){serviceFilter=fn.slice(4);page=1;renderTable(view);return;}
 if(fn.startsWith('bulk:')){
   const t=targetRows(), sel=t.rows;
   if(!sel.length){showMsg('Tick a row or search for the '+(view==='tools'?'interfaces':view.startsWith('vpn-')?'VPN rows':'users')+' first.',false);return;}
   const a=fn.slice(5);
   if(view==='tools'){
     if(a==='edit'){
       if(sel.length!==1){showMsg('Tick exactly one interface to edit.',false);return;}
       editInterfacePrompt(sel[0].id);return;
     }
     if(t.searched&&!confirm((a==='enable'?'Enable':'Disable')+' '+sel.length+' searched interface(s)?'))return;
     for(const r of sel)await api(a==='enable'?'interface_enable':'interface_disable',{id:r.id});
     showMsg('Done — '+sel.length+' interface(s) '+a+'d.',true);loadTableView(view);return;
   }
   // PPP Secrets bulk — ticked (or searched) rows, same pattern as Users.
   if(view==='vpn-secrets'){
     if(t.searched&&!confirm((a==='enable'?'Enable':a==='disable'?'Disable':'Delete')+' '+sel.length+' searched VPN user(s)?'))return;
     if(a==='delete'&&!confirm('Delete '+sel.length+' VPN user(s)?'))return;
     for(const r of sel){
       if(a==='enable')await api('ppp_secret_enable',{id:r.id});
       else if(a==='disable')await api('ppp_secret_disable',{id:r.id});
       else if(a==='delete')await api('ppp_secret_remove',{id:r.id});
     }
     showMsg('Done — '+sel.length+' VPN user(s) '+a+'d.',true);loadTableView(view);return;
   }
   // PPP Active bulk — disconnect the sessions shown (search-filtered).
   if(view==='vpn-active'){
     if(a!=='disconnect')return;
     if(!confirm('Disconnect '+sel.length+' VPN session(s)?'))return;
     for(const r of sel)await api('ppp_active_remove',{id:r.id});
     showMsg('Done — '+sel.length+' session(s) disconnected.',true);loadTableView(view);return;
   }
   // WireGuard bulk — the peers the search box shows (no checkboxes on
   // the cards view, so the searched set is the target).
   if(view==='vpn-wireguard'){
     if(t.searched&&!confirm((a==='enable'?'Enable':a==='disable'?'Disable':'Delete')+' '+sel.length+' searched WireGuard peer(s)?'))return;
     if(a==='delete'&&!confirm('Delete '+sel.length+' WireGuard peer(s)?'))return;
     for(const r of sel){
       if(a==='enable')await api('wg_peer_enable',{id:r.id});
       else if(a==='disable')await api('wg_peer_disable',{id:r.id});
       else if(a==='delete')await api('wg_peer_remove',{id:r.id});
     }
     showMsg('Done — '+sel.length+' WireGuard peer(s) '+a+'d.',true);loadTableView(view);return;
   }
   if(t.searched&&!confirm(a.charAt(0).toUpperCase()+a.slice(1)+' '+sel.length+' searched user(s)?'))return;
   if(a==='delete'&&!confirm('Delete '+sel.length+' user(s)?'))return;
   for(const r of sel){
     if(a==='reset')await api('voucher_reset',{voucher:r.name});
     else if(a==='kick')await api('active_remove',{id:r.id});
     else if(a==='enable')await api('user_enable',{id:r.id});
     else if(a==='disable')await api('user_disable',{id:r.id});
     else if(a==='delete')await api('user_remove',{id:r.id});
   }
   showMsg('Done — '+sel.length+' row(s) '+a+'.',true);loadTableView(view);
 }
});
document.addEventListener('click',e=>{if(!e.target.closest('#tableActions')&&!e.target.closest('#actionsMenu'))$('actionsMenu').classList.add('hidden');});
async function resetUser(v){const d=await api('voucher_reset',{voucher:v});showMsg(d.message,!!d.success);if(d.success)loadTableView(view);}
async function toggleUser(id,was){const d=await api(was?'user_enable':'user_disable',{id});showMsg(d.message,!!d.success);loadTableView(view);}
async function removeUser(id){if(!confirm('Delete this hotspot user?'))return;const d=await api('user_remove',{id});showMsg(d.message,!!d.success);loadTableView(view);}
// Profiles are fetched live from the selected MikroTik (like Mikhmon),
// never hardcoded — e.g. default, 30Days, 15Days on Mehfooz.
async function loadProfileOptions(selectId){
 const sel=$(selectId);if(!sel)return;
 const d=await api('profiles');if(!d.success||!Array.isArray(d.data))return;
 const names=d.data.map(p=>p.name).filter(Boolean);
 if(!names.length)return;
 const keep=sel.querySelector('option[value=""]')?'<option value="">All profiles</option>':'';
 sel.innerHTML=keep+names.map(n=>`<option value="${esc(n)}">${esc(n)}</option>`).join('');
}
async function kickActive(id){const d=await api('active_remove',{id});showMsg(d.message,!!d.success);loadTableView(view);}
async function toggleBinding(id,was){const d=await api(was?'binding_enable':'binding_disable',{id});showMsg(d.message,!!d.success);loadTableView(view);}
async function editBindingPrompt(id){
 const type=prompt('Type — regular, bypassed or blocked (leave blank to keep):');
 if(type===null)return;
 const t=type.trim().toLowerCase();
 if(t!==''&&!['regular','bypassed','blocked'].includes(t)){showMsg('Type must be regular, bypassed or blocked.',false);return;}
 const comment=prompt('Comment (leave blank to keep):');
 if(comment===null)return;
 const body={id};
 if(t!=='')body.type=t;
 if(comment.trim()!=='')body.comment=comment.trim();
 const d=await api('binding_edit',body);
 showMsg(d.message,!!d.success);loadTableView(view);
}
async function togglePppSecret(id,was){const d=await api(was?'ppp_secret_enable':'ppp_secret_disable',{id});showMsg(d.message,!!d.success);loadTableView(view);}
async function editPppSecretPrompt(id){
 const r=cache.find(x=>x['.id']===id);if(!r)return;
 const svc=prompt('Service — pptp, l2tp, sstp, pppoe, ovpn or any (current: '+(r.service||'any')+'):');
 if(svc===null)return;
 const t=svc.trim().toLowerCase();
 if(t!==''&&!['pptp','l2tp','sstp','pppoe','ovpn','any'].includes(t)){showMsg('Service must be pptp, l2tp, sstp, pppoe, ovpn or any.',false);return;}
 const pass=prompt('New password (leave blank to keep):');
 if(pass===null)return;
 const prof=prompt('Profile (leave blank to keep):');
 if(prof===null)return;
 const body={id};
 if(t!=='')body.service=t;
 if(pass.trim()!=='')body.password=pass.trim();
 if(prof.trim()!=='')body.profile=prof.trim();
 const d=await api('ppp_secret_edit',body);
 showMsg(d.message,!!d.success);loadTableView(view);
}
async function toggleWgPeer(id,was){const d=await api(was?'wg_peer_enable':'wg_peer_disable',{id});showMsg(d.message,!!d.success);loadTableView(view);}
async function editWgPeerPrompt(id){
 const allowed=prompt('Allowed Address (e.g. 10.0.0.2/32, leave blank to keep):');
 if(allowed===null)return;
 const ep=prompt('Endpoint Address (leave blank to keep):');
 if(ep===null)return;
 const body={id};
 if(allowed.trim()!=='')body.allowed_address=allowed.trim();
 if(ep.trim()!=='')body.endpoint_address=ep.trim();
 const d=await api('wg_peer_edit',body);
 showMsg(d.message,!!d.success);loadTableView(view);
}
async function toggleIpsecPeer(id,was){const d=await api(was?'ipsec_peer_enable':'ipsec_peer_disable',{id});showMsg(d.message,!!d.success);loadTableView(view);}
async function toggleIpsecPolicy(id,was){const d=await api(was?'ipsec_policy_enable':'ipsec_policy_disable',{id});showMsg(d.message,!!d.success);loadTableView(view);}
async function removeProfile(id){if(!confirm('Delete this profile?'))return;const d=await api('profile_remove',{id});showMsg(d.message,!!d.success);loadTableView(view);}
async function editUserPrompt(id){const profile=prompt('New profile (leave blank to keep):');if(profile===null)return;const pass=prompt('New password (leave blank to keep):');if(pass===null)return;const d=await api('user_edit',{id,profile:profile.trim(),password:pass.trim()});showMsg(d.message,!!d.success);loadTableView(view);}
$('resetForm').onsubmit=async e=>{e.preventDefault();if(!needRouter())return;const d=await api('voucher_reset',{voucher:$('voucher').value.trim()});showMsg(d.message,!!d.success);if(d.success){$('voucher').value='';loadTableView(view);}};
if(token())showPanel();
</script>
</body></html>
