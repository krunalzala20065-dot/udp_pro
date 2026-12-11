<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sign In') · {{ $businessProfile->business_name ?? 'BizPilot' }}</title>
    <link rel="stylesheet" href="{{ asset('css/bizpilot.css') }}?v={{ @filemtime(public_path('css/bizpilot.css')) }}">
    <script>try{if(localStorage.getItem('bp_theme')==='dark'){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}</script>
</head>
<body>
<div class="bp-auth-split">
    <aside class="bp-auth-hero @yield('hero_class', '')">
        <canvas id="bpAuthCanvas" class="bp-auth-canvas" aria-hidden="true"></canvas>
        <div class="bp-auth-orbs" aria-hidden="true">
            <span class="bp-orb bp-orb-1"></span>
            <span class="bp-orb bp-orb-2"></span>
            <span class="bp-orb bp-orb-3"></span>
        </div>
        <div class="bp-auth-grid-overlay" aria-hidden="true"></div>
        <div class="bp-auth-hero-inner">
            <div style="display:flex;align-items:center;gap:12px;">
                <div class="bp-brand-logo">BP</div>
                <div>
                    <div style="font-size:18px;font-weight:800;letter-spacing:0.02em;">{{ $businessProfile->business_name ?? 'BizPilot' }}</div>
                    <div style="font-size:12px;opacity:0.75;">@yield('hero_badge', 'Operations & Customer Commerce Platform')</div>
                </div>
            </div>

            <div style="margin-top:48px;max-width:440px;">
                <h2 style="margin:0 0 12px;font-size:32px;font-weight:800;line-height:1.2;letter-spacing:-0.03em;">
                    @yield('hero_title', 'Smart Operations, Billing & Customer Self-Service')
                </h2>
                <p style="margin:0;font-size:15px;opacity:0.85;line-height:1.6;">
                    @yield('hero_subtitle', 'Unified platform with dedicated portals for Customers and Admin/Operations teams.')
                </p>

                <div class="bp-auth-feature-list">
                    @yield('hero_features')
                </div>
            </div>
        </div>

        <div class="bp-auth-hero-inner" style="font-size:12px;opacity:0.78;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <span>© {{ date('Y') }} {{ $businessProfile->business_name ?? 'BizPilot' }}</span>
            <a href="{{ route('portal.index') }}" style="color:#fff;font-weight:600;text-decoration:underline;">Browse Public Storefront →</a>
        </div>
    </aside>

    <main class="bp-auth-panel">
        <canvas class="bp-live-canvas" aria-hidden="true"></canvas>
        <div class="bp-live-grid" aria-hidden="true"></div>
        <div class="bp-auth-panel-bg" aria-hidden="true"></div>
        <div class="bp-auth-panel-bg2" aria-hidden="true"></div>
        <div class="bp-auth-card">
            <div class="bp-mobile-auth-brand">
                <div style="display:flex;align-items:center;gap:10px;">
                    <div class="bp-brand-logo" style="width:34px;height:34px;font-size:13px;">BP</div>
                    <div>
                        <div class="bp-wordmark" style="font-size:15px;">{{ $businessProfile->business_name ?? 'BizPilot' }}</div>
                        <div style="font-size:11px;color:var(--bp-primary);font-weight:700;">@yield('hero_badge', 'Operations & Customer Portal')</div>
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:6px;">
                    <button type="button" class="bp-btn bp-btn-sm bp-btn-outline bp-theme-toggle-btn">🌙 Dark</button>
                    <a href="{{ route('portal.index') }}" class="bp-btn bp-btn-sm bp-btn-soft">Shop</a>
                </div>
            </div>
            @yield('content')
        </div>
    </main>
</div>
<script src="{{ asset('js/bizpilot.js') }}?v={{ @filemtime(public_path('js/bizpilot.js')) }}"></script>
<script>
(function(){
    var c=document.getElementById('bpAuthCanvas');
    if(!c||window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
    var ctx=c.getContext('2d'),w=0,h=0,pts=[],mouse={x:-999,y:-999};
    function resize(){
        var r=c.parentElement.getBoundingClientRect();
        w=c.width=r.width; h=c.height=r.height;
        var count=Math.min(46,Math.max(22,Math.floor((w*h)/18000)));
        pts=[];
        for(var i=0;i<count;i++){
            pts.push({x:Math.random()*w,y:Math.random()*h,vx:(Math.random()-0.5)*0.55,vy:(Math.random()-0.5)*0.55,r:Math.random()*2.1+1});
        }
    }
    window.addEventListener('resize',resize);
    c.parentElement.addEventListener('mousemove',function(e){var r=c.getBoundingClientRect();mouse.x=e.clientX-r.left;mouse.y=e.clientY-r.top;});
    c.parentElement.addEventListener('mouseleave',function(){mouse.x=-999;mouse.y=-999;});
    resize();
    function tick(){
        ctx.clearRect(0,0,w,h);
        var time=Date.now()*0.0012;
        for(var k=0;k<2;k++){
            ctx.beginPath();
            ctx.moveTo(0,h);
            for(var wx=0;wx<=w;wx+=24){
                var wy=h*(0.72+k*0.09)+Math.sin(wx*0.006+(k===0?time:-time*0.8))*26;
                ctx.lineTo(wx,wy);
            }
            ctx.lineTo(w,h);ctx.closePath();
            ctx.fillStyle=k===0?'rgba(59,130,246,0.08)':'rgba(14,165,233,0.06)';
            ctx.fill();
        }
        if(mouse.x>0&&mouse.y>0){
            var g=ctx.createRadialGradient(mouse.x,mouse.y,3,mouse.x,mouse.y,64);
            g.addColorStop(0,'rgba(96,165,250,0.12)');
            g.addColorStop(1,'transparent');
            ctx.fillStyle=g;
            ctx.fillRect(mouse.x-64,mouse.y-64,128,128);
        }
        for(var i=0;i<pts.length;i++){
            var p=pts[i];
            p.x+=p.vx; p.y+=p.vy;
            if(p.x<0||p.x>w)p.vx*=-1;
            if(p.y<0||p.y>h)p.vy*=-1;
            ctx.beginPath();
            ctx.arc(p.x,p.y,p.r,0,Math.PI*2);
            ctx.fillStyle='rgba(147,197,253,0.45)';
            ctx.fill();
            for(var j=i+1;j<pts.length;j++){
                var q=pts[j],dx=p.x-q.x,dy=p.y-q.y,d=Math.hypot(dx,dy);
                if(d<125){
                    ctx.beginPath();
                    ctx.moveTo(p.x,p.y);ctx.lineTo(q.x,q.y);
                    ctx.strokeStyle='rgba(96,165,250,'+(0.16*(1-d/125)).toFixed(3)+')';
                    ctx.lineWidth=1;
                    ctx.stroke();
                }
            }
            var md=Math.hypot(p.x-mouse.x,p.y-mouse.y);
            if(md<95){
                ctx.beginPath();
                ctx.moveTo(p.x,p.y);ctx.lineTo(mouse.x,mouse.y);
                ctx.strokeStyle='rgba(147,197,253,'+(0.25*(1-md/140)).toFixed(3)+')';
                ctx.lineWidth=1.1;
                ctx.stroke();
            }
        }
        requestAnimationFrame(tick);
    }
    tick();
})();
</script>
</body>
</html>
