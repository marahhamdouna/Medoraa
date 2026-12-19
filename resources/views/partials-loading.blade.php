<style>
    #page-loader {
        position:fixed; inset:0; z-index:2147483646; display:grid; place-content:center;
        justify-items:center; gap:20px; color:#131f40; background:#fff;
        visibility:hidden; opacity:0; pointer-events:none;
        transition:opacity .18s ease,visibility 0s .18s;
    }
    #page-loader[data-busy] {
        visibility:visible; opacity:1; pointer-events:auto;
        transition:opacity .14s ease;
    }
    #page-loader .loading-signature {
        display:flex; align-items:center; gap:.23em; letter-spacing:-.055em;
        font:700 clamp(34px,6vw,54px)/1 Europa,Arial,sans-serif;
    }
    #page-loader img {width:1.25em;height:1.25em}
    #page-loader svg {width:min(54vw,220px);overflow:visible;color:#3648db}
    #page-loader[data-busy] .pulse-light {animation:loader-pulse 1.65s cubic-bezier(.4,0,.45,1) infinite}
    @keyframes loader-pulse {
        from {stroke-dashoffset:.32}
        to {stroke-dashoffset:-1}
    }
    @media(prefers-reduced-motion:reduce) {
        #page-loader,#page-loader[data-busy] {transition:none}
        #page-loader[data-busy] .pulse-light {animation:none}
    }
    #page-loader[data-still] .pulse-light {animation:none}
</style>
<div id="page-loader" role="status" dir="ltr" aria-label="{{ request()->cookie('dw_language') === 'en' ? 'Loading' : 'جارٍ التحميل' }}">
    <div class="loading-signature"><img src="/favicon/mark.svg" alt="" width="66" height="66">Medora</div>
    <svg viewBox="0 0 220 40" fill="none" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <g stroke="#dce3ff"><path id="loader-trace" pathLength="1" stroke="inherit" d="M2 22H62Q69 22 73 17Q78 11 84 22H93L99 28L106 3L115 37L122 19L127 22H137Q143 22 147 16Q154 8 162 22H218"/></g>
        <use href="#loader-trace" class="pulse-light" stroke-dasharray=".31 1.1" stroke="currentColor"/>
    </svg>
</div>
<script>
    (() => {
        const loader = document.getElementById('page-loader')
        const finish = () => loader.removeAttribute('data-busy')
        loader.setAttribute('data-busy', '')
        const timeout = setTimeout(finish, 15000)
        window.addEventListener('pageshow', event => { if (event.persisted) finish() })
        document.addEventListener('{{ ($waitForApp ?? false) ? "app:mounted" : "DOMContentLoaded" }}', () => {
            clearTimeout(timeout)
            finish()
        }, {once:true})
        try { loader.toggleAttribute('data-still', localStorage.getItem('dw_motion') === 'off') } catch {}
    })()
</script>
