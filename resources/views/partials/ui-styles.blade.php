{{--
  版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
  商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
--}}
{{-- 统一风格引擎：默认明亮/暗黑 + 大咖设计风格（参考 VoltAgent/awesome-design-md） --}}
<script>
(function () {
    var darkPresets = { 'default-dark': 1, 'linear': 1, 'supabase': 1 };
    var s = localStorage.getItem('ui_style');
    if (!s) s = (localStorage.getItem('theme') === 'dark') ? 'default-dark' : 'default-light';
    document.documentElement.setAttribute('data-ui-style', s);
    document.documentElement.classList.toggle('dark', !!darkPresets[s]);
})();
</script>
<style>
/* ===== 风格变量 ===== */
html[data-ui-style="vercel"]   { --ui-accent:#171717; --ui-accent-hover:#000; --ui-accent-soft:#f2f2f2; --ui-bg:#fafafa; --ui-surface:#ffffff; --ui-text:#171717; --primary-400:115 115 115; --primary-500:64 64 64; --primary-600:23 23 23; --primary-700:0 0 0; }
html[data-ui-style="linear"]   { --ui-accent:#5e6ad2; --ui-accent-hover:#6872e5; --ui-accent-soft:rgba(94,106,210,.16); --ui-bg:#0f1011; --ui-surface:#17181a; --ui-text:#e6e6e6; --primary-400:130 140 230; --primary-500:94 106 210; --primary-600:84 96 200; --primary-700:74 86 190; }
html[data-ui-style="stripe"]   { --ui-accent:#635bff; --ui-accent-hover:#7a73ff; --ui-accent-soft:#efedff; --ui-bg:#f6f8fb; --ui-surface:#ffffff; --ui-text:#0a2540; --primary-400:122 115 255; --primary-500:99 91 255; --primary-600:89 81 245; --primary-700:79 71 235; }
html[data-ui-style="supabase"] { --ui-accent:#3ecf8e; --ui-accent-hover:#4ade9a; --ui-accent-soft:rgba(62,207,142,.15); --ui-bg:#1c1c1c; --ui-surface:#232323; --ui-text:#ededed; --primary-400:74 222 154; --primary-500:62 207 142; --primary-600:52 197 132; --primary-700:42 187 122; }
html[data-ui-style="claude"]   { --ui-accent:#d97757; --ui-accent-hover:#c96442; --ui-accent-soft:#f5e9e2; --ui-bg:#faf9f5; --ui-surface:#fffdf9; --ui-text:#3d3929; --primary-400:227 139 107; --primary-500:217 119 87; --primary-600:201 100 66; --primary-700:181 90 56; }

/* ===== 非默认风格：基础 surface 与强调色 ===== */
html[data-ui-style="vercel"] body, html[data-ui-style="stripe"] body, html[data-ui-style="claude"] body { background-color: var(--ui-bg) !important; color: var(--ui-text); }
html[data-ui-style="vercel"] .bg-white, html[data-ui-style="stripe"] .bg-white, html[data-ui-style="claude"] .bg-white { background-color: var(--ui-surface) !important; }
html[data-ui-style="vercel"] .bg-gray-50, html[data-ui-style="stripe"] .bg-gray-50, html[data-ui-style="claude"] .bg-gray-50 { background-color: var(--ui-bg) !important; }
html[data-ui-style="vercel"] .text-gray-900, html[data-ui-style="stripe"] .text-gray-900, html[data-ui-style="claude"] .text-gray-900 { color: var(--ui-text) !important; }

html[data-ui-style="linear"].dark body, html[data-ui-style="supabase"].dark body { background-color: var(--ui-bg) !important; color: var(--ui-text); }
html[data-ui-style="linear"].dark .bg-gray-900, html[data-ui-style="linear"].dark .bg-gray-950,
html[data-ui-style="supabase"].dark .bg-gray-900, html[data-ui-style="supabase"].dark .bg-gray-950 { background-color: var(--ui-bg) !important; }
html[data-ui-style="linear"].dark .bg-gray-800, html[data-ui-style="supabase"].dark .bg-gray-800,
html[data-ui-style="linear"].dark main .bg-white, html[data-ui-style="supabase"].dark main .bg-white { background-color: var(--ui-surface) !important; }
html[data-ui-style="linear"].dark main .bg-gray-50, html[data-ui-style="supabase"].dark main .bg-gray-50 { background-color: var(--ui-surface) !important; }

/* 强调色重映射（前台 indigo 系 + Filament primary 变量已在上方覆盖） */
html:not([data-ui-style^="default"])[data-ui-style] .text-indigo-600,
html:not([data-ui-style^="default"])[data-ui-style] .text-indigo-500,
html:not([data-ui-style^="default"])[data-ui-style] .dark .text-indigo-400 { color: var(--ui-accent) !important; }
html:not([data-ui-style^="default"])[data-ui-style] .bg-indigo-600,
html:not([data-ui-style^="default"])[data-ui-style] .bg-indigo-500 { background-color: var(--ui-accent) !important; }
html:not([data-ui-style^="default"])[data-ui-style] .hover\:bg-indigo-700:hover,
html:not([data-ui-style^="default"])[data-ui-style] .hover\:bg-indigo-600:hover { background-color: var(--ui-accent-hover) !important; }
html:not([data-ui-style^="default"])[data-ui-style] .hover\:text-indigo-600:hover { color: var(--ui-accent) !important; }
html:not([data-ui-style^="default"])[data-ui-style] .border-indigo-600,
html:not([data-ui-style^="default"])[data-ui-style] .border-indigo-500 { border-color: var(--ui-accent) !important; }
html:not([data-ui-style^="default"])[data-ui-style] .bg-indigo-50,
html:not([data-ui-style^="default"])[data-ui-style] .dark .bg-indigo-50 { background-color: var(--ui-accent-soft) !important; }
html:not([data-ui-style^="default"])[data-ui-style] .ring-indigo-500,
html:not([data-ui-style^="default"])[data-ui-style] .focus\:ring-indigo-500:focus { --tw-ring-color: var(--ui-accent) !important; }
html:not([data-ui-style^="default"])[data-ui-style] .focus\:border-indigo-500:focus { border-color: var(--ui-accent) !important; }

/* 各风格气质微调 */
html[data-ui-style="vercel"] .rounded-xl, html[data-ui-style="vercel"] .rounded-2xl { border-radius: 8px !important; }
html[data-ui-style="vercel"] h1, html[data-ui-style="vercel"] h2 { letter-spacing: -0.03em; }
html[data-ui-style="stripe"] h1, html[data-ui-style="stripe"] h2, html[data-ui-style="stripe"] h3 { font-weight: 300 !important; letter-spacing: -0.02em; }
html[data-ui-style="claude"] h1, html[data-ui-style="claude"] h2, html[data-ui-style="claude"] h3, html[data-ui-style="claude"] .fi-logo { font-family: Georgia, 'Times New Roman', 'Songti SC', serif !important; }
html[data-ui-style="linear"] body { letter-spacing: -0.01em; }

/* ===== 风格切换按钮与菜单 ===== */
.ui-style-btn { display: inline-flex; align-items: center; gap: .4rem; padding: .4rem .65rem; border-radius: 9999px; border: 1px solid rgba(128,128,128,.35); font-size: .8rem; line-height: 1; cursor: pointer; background: transparent; color: inherit; transition: background .15s; }
.ui-style-btn:hover { background: rgba(128,128,128,.12); }
.ui-style-btn svg { width: 1rem; height: 1rem; }
.ui-style-menu { position: absolute; right: 0; top: calc(100% + 6px); z-index: 9999; min-width: 10.5rem; padding: 6px; border-radius: 12px; background: #fff; color: #111827; border: 1px solid #e5e7eb; box-shadow: 0 12px 32px rgba(0,0,0,.18); }
html.dark .ui-style-menu { background: #1f2937; color: #f3f4f6; border-color: #374151; }
.ui-style-menu button { display: flex; align-items: center; gap: .5rem; width: 100%; padding: .45rem .6rem; border: 0; border-radius: 8px; background: transparent; color: inherit; font-size: .8rem; cursor: pointer; text-align: left; }
.ui-style-menu button:hover { background: rgba(128,128,128,.15); }
.ui-style-menu button.active { font-weight: 700; }
.ui-style-dot { width: .8rem; height: .8rem; border-radius: 9999px; flex-shrink: 0; border: 1px solid rgba(128,128,128,.4); }
.ui-style-slot-full .ui-style-btn { width: 100%; justify-content: flex-start; border-radius: 8px; padding: .5rem .75rem; }
.ui-style-slot-full .ui-style-menu { left: 0; right: auto; }

/* ===== 后台品牌版本号徽标（小号、紧贴标题、不带链接） ===== */
.fi-brand-version { font-size: .625rem; font-weight: 600; line-height: 1; padding: .15rem .35rem; margin-left: .3rem; border-radius: 9999px; border: 1px solid rgba(128,128,128,.35); color: #6b7280; vertical-align: middle; white-space: nowrap; flex-shrink: 0; }
html.dark .fi-brand-version { color: #9ca3af; }
.fi-sidebar-header .fi-logo { white-space: nowrap; }
</style>
<script>
window.UiStyles = (function () {
    var list = [
        { key: 'default-light', label: '默认 · 明亮', dot: '#4f46e5', dark: false },
        { key: 'default-dark',  label: '默认 · 暗黑', dot: '#111827', dark: true },
        { key: 'vercel',        label: '黑白极简',   dot: '#171717', dark: false },
        { key: 'linear',        label: '线性紫',     dot: '#5e6ad2', dark: true },
        { key: 'stripe',        label: '优雅紫',     dot: '#635bff', dark: false },
        { key: 'supabase',      label: '翠绿暗黑',   dot: '#3ecf8e', dark: true },
        { key: 'claude',        label: '暖陶纸感',   dot: '#d97757', dark: false }
    ];
    function current() { return document.documentElement.getAttribute('data-ui-style') || 'default-light'; }
    function meta(k) { for (var i = 0; i < list.length; i++) if (list[i].key === k) return list[i]; return list[0]; }
    function set(k) {
        var m = meta(k);
        document.documentElement.setAttribute('data-ui-style', k);
        document.documentElement.classList.toggle('dark', m.dark);
        localStorage.setItem('ui_style', k);
        localStorage.setItem('theme', m.dark ? 'dark' : 'light');
        document.querySelectorAll('[data-ui-style-slot]').forEach(render);
    }
    function render(slot) {
        var full = slot.getAttribute('data-ui-style-slot') === 'full';
        slot.classList.add('ui-style-slot');
        if (full) slot.classList.add('ui-style-slot-full');
        slot.style.position = 'relative';
        var m = meta(current());
        slot.innerHTML = '';
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ui-style-btn';
        btn.title = '界面风格';
        btn.innerHTML = '<svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.098 19.902a3.75 3.75 0 005.304 0l6.401-6.402M6.75 21A3.75 3.75 0 013 17.25V4.125C3 3.504 3.504 3 4.125 3h5.25c.621 0 1.125.504 1.125 1.125v4.072M6.75 21a3.75 3.75 0 003.75-3.75V8.197M6.75 21h13.125c.621 0 1.125-.504 1.125-1.125v-5.25c0-.621-.504-1.125-1.125-1.125h-4.072M10.5 8.197l2.88-2.88c.438-.439 1.15-.439 1.59 0l3.712 3.713c.44.44.44 1.152 0 1.59l-2.879 2.88M6.75 17.25h.008v.008H6.75v-.008z"/></svg><span>' + m.label + '</span>';
        var menu = document.createElement('div');
        menu.className = 'ui-style-menu';
        menu.style.display = 'none';
        list.forEach(function (it) {
            var b = document.createElement('button');
            b.type = 'button';
            if (it.key === current()) b.className = 'active';
            b.innerHTML = '<span class="ui-style-dot" style="background:' + it.dot + '"></span><span>' + it.label + '</span>';
            b.onclick = function (e) { e.stopPropagation(); set(it.key); };
            menu.appendChild(b);
        });
        btn.onclick = function (e) {
            e.stopPropagation();
            var show = menu.style.display === 'none';
            document.querySelectorAll('.ui-style-menu').forEach(function (x) { x.style.display = 'none'; });
            menu.style.display = show ? 'block' : 'none';
        };
        slot.appendChild(btn);
        slot.appendChild(menu);
    }
    document.addEventListener('click', function () {
        document.querySelectorAll('.ui-style-menu').forEach(function (x) { x.style.display = 'none'; });
    });
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-ui-style-slot]').forEach(render);
    });
    document.addEventListener('livewire:navigated', function () {
        document.querySelectorAll('[data-ui-style-slot]').forEach(render);
    });
    // 版本号徽标虽在品牌区内，但点击不触发链接跳转
    document.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('.fi-brand-version')) {
            e.preventDefault();
            e.stopPropagation();
        }
    }, true);
    return { set: set, current: current, list: list };
})();
</script>