/* VELTREX ESPORTS — animated background particles + visual effects */
(function () {
    'use strict';

    var canvas = document.getElementById('particle-canvas');
    if (!canvas) return;
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion) return;

    var ctx = canvas.getContext('2d');
    if (!ctx) return;

    var particles = [];
    var W = 0, H = 0, DPR = Math.min(window.devicePixelRatio || 1, 2);
    var colors = ['139,53,255', '180,92,255', '40,123,255'];

    function resize() {
        W = canvas.clientWidth = window.innerWidth;
        H = canvas.clientHeight = window.innerHeight;
        canvas.width = Math.floor(W * DPR);
        canvas.height = Math.floor(H * DPR);
        ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
        var count = Math.min(90, Math.floor((W * H) / 22000));
        particles = [];
        for (var i = 0; i < count; i++) {
            particles.push({
                x: Math.random() * W,
                y: Math.random() * H,
                r: Math.random() * 1.8 + 0.4,
                vx: (Math.random() - 0.5) * 0.25,
                vy: (Math.random() - 0.5) * 0.25 - 0.05,
                a: Math.random() * 0.5 + 0.15,
                c: colors[(Math.random() * colors.length) | 0]
            });
        }
    }

    var mouse = { x: -9999, y: -9999 };
    window.addEventListener('mousemove', function (e) { mouse.x = e.clientX; mouse.y = e.clientY; }, { passive: true });
    window.addEventListener('resize', resize);
    resize();

    function frame() {
        ctx.clearRect(0, 0, W, H);
        for (var i = 0; i < particles.length; i++) {
            var p = particles[i];
            p.x += p.vx; p.y += p.vy;
            // mouse repulsion
            var dx = p.x - mouse.x, dy = p.y - mouse.y;
            var dist = Math.sqrt(dx * dx + dy * dy);
            if (dist < 120 && dist > 0.01) {
                p.x += (dx / dist) * 0.6;
                p.y += (dy / dist) * 0.6;
            }
            if (p.x < -10) p.x = W + 10; if (p.x > W + 10) p.x = -10;
            if (p.y < -10) p.y = H + 10; if (p.y > H + 10) p.y = -10;

            ctx.beginPath();
            ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(' + p.c + ',' + p.a + ')';
            ctx.fill();

            // connect nearby particles
            for (var j = i + 1; j < particles.length; j++) {
                var q = particles[j];
                var ddx = p.x - q.x, ddy = p.y - q.y;
                var d = ddx * ddx + ddy * ddy;
                if (d < 130 * 130) {
                    ctx.beginPath();
                    ctx.moveTo(p.x, p.y); ctx.lineTo(q.x, q.y);
                    ctx.strokeStyle = 'rgba(139,53,255,' + (0.09 * (1 - d / (130 * 130))) + ')';
                    ctx.lineWidth = 0.6;
                    ctx.stroke();
                }
            }
        }
        requestAnimationFrame(frame);
    }
    requestAnimationFrame(frame);
})();
