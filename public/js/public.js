/* Downtown LaunchPass – public site behaviour (vanilla JS, no build step). */
(function () {
    'use strict';

    // Loading state + double-submit protection for the registration form.
    var form = document.getElementById('registration-form');
    if (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.submitting === '1') { e.preventDefault(); return; }
            if (!form.checkValidity()) {
                e.preventDefault();
                form.classList.add('was-validated');
                var firstInvalid = form.querySelector(':invalid');
                if (firstInvalid) { firstInvalid.focus({ preventScroll: false }); }
                var slotGroup = document.getElementById('slot-group');
                if (slotGroup && !form.querySelector('input[name="visiting_time"]:checked')) {
                    slotGroup.classList.add('is-invalid-group');
                    document.getElementById('slot-error').classList.remove('d-none');
                }
                return;
            }
            form.dataset.submitting = '1';
            var btn = form.querySelector('[type="submit"]');
            btn.disabled = true;
            btn.querySelector('.label').textContent = 'Claiming your voucher…';
            btn.querySelector('.spinner-border').classList.remove('d-none');
        });

        form.querySelectorAll('input[name="visiting_time"]').forEach(function (r) {
            r.addEventListener('change', function () {
                document.getElementById('slot-group').classList.remove('is-invalid-group');
                document.getElementById('slot-error').classList.add('d-none');
            });
        });
    }

    // Countdown to opening day.
    var cd = document.getElementById('countdown');
    if (cd && cd.dataset.target) {
        var target = new Date(cd.dataset.target).getTime();
        var tick = function () {
            var diff = Math.max(0, target - Date.now());
            var d = Math.floor(diff / 86400000), h = Math.floor(diff / 3600000) % 24,
                m = Math.floor(diff / 60000) % 60, s = Math.floor(diff / 1000) % 60;
            cd.querySelector('[data-u="d"]').textContent = d;
            cd.querySelector('[data-u="h"]').textContent = String(h).padStart(2, '0');
            cd.querySelector('[data-u="m"]').textContent = String(m).padStart(2, '0');
            cd.querySelector('[data-u="s"]').textContent = String(s).padStart(2, '0');
            if (diff === 0) { cd.classList.add('d-none'); }
        };
        tick();
        setInterval(tick, 1000);
    }

    // Copy voucher code.
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var text = btn.getAttribute('data-copy');
            var done = function () {
                var original = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check2"></i> Copied!';
                setTimeout(function () { btn.innerHTML = original; }, 1800);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done);
            } else {
                var ta = document.createElement('textarea');
                ta.value = text; document.body.appendChild(ta); ta.select();
                try { document.execCommand('copy'); done(); } catch (e) { }
                document.body.removeChild(ta);
            }
        });
    });

    // Voucher PNG download – drawn in the browser on a <canvas>, no server-side image libraries needed.
    document.querySelectorAll('[data-voucher-png]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var data = JSON.parse(btn.getAttribute('data-voucher-png'));
            var ready = document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve();
            ready.then(function () { return loadImage(data.logo); }).then(function (logo) {
                var canvas = drawVoucher(data, logo);
                var link = document.createElement('a');
                link.download = 'Downtown-Voucher-' + data.code + '.png';
                link.href = canvas.toDataURL('image/png');
                document.body.appendChild(link); link.click(); document.body.removeChild(link);
            });
        });
    });

    function loadImage(src) {
        return new Promise(function (resolve) {
            if (!src) { resolve(null); return; }
            var img = new Image();
            img.onload = function () { resolve(img); };
            img.onerror = function () { resolve(null); };
            img.src = src;
        });
    }

    function roundRect(ctx, x, y, w, h, r) {
        ctx.beginPath();
        ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath();
    }

    function wrap(ctx, text, x, y, maxW, lineH, maxLines) {
        var words = (text || '').split(/\s+/), line = '', lines = 0;
        for (var i = 0; i < words.length; i++) {
            var test = line ? line + ' ' + words[i] : words[i];
            if (ctx.measureText(test).width > maxW && line) {
                ctx.fillText(line, x, y); y += lineH; line = words[i]; lines++;
                if (lines >= maxLines - 1) { line = words.slice(i).join(' '); break; }
            } else { line = test; }
        }
        if (line) {
            while (ctx.measureText(line).width > maxW && line.length > 3) { line = line.slice(0, -4) + '…'; }
            ctx.fillText(line, x, y);
        }
        return y + lineH;
    }

    function drawVoucher(d, logo) {
        var W = 1200, H = 600, S = 1;
        var c = document.createElement('canvas'); c.width = W * S; c.height = H * S;
        var ctx = c.getContext('2d'); ctx.scale(S, S);
        var display = "'Bebas Neue', 'Arial Narrow', sans-serif", body = "'Poppins', Arial, sans-serif";

        ctx.fillStyle = '#fff8f0'; ctx.fillRect(0, 0, W, H);
        roundRect(ctx, 30, 30, W - 60, H - 60, 36); ctx.save(); ctx.clip();
        ctx.fillStyle = '#ffffff'; ctx.fillRect(30, 30, W - 60, H - 60);

        // Red discount panel with stripes
        var split = 500;
        ctx.fillStyle = '#e30326'; ctx.fillRect(30, 30, split - 30, H - 60);
        ctx.strokeStyle = 'rgba(255,255,255,0.07)'; ctx.lineWidth = 14;
        for (var k = -H; k < split; k += 40) { ctx.beginPath(); ctx.moveTo(k, 30); ctx.lineTo(k + H, H); ctx.stroke(); }
        ctx.restore();

        // Perforation
        ctx.setLineDash([12, 10]); ctx.strokeStyle = 'rgba(227,3,38,0.6)'; ctx.lineWidth = 4;
        ctx.beginPath(); ctx.moveTo(split, 60); ctx.lineTo(split, H - 60); ctx.stroke(); ctx.setLineDash([]);
        ctx.fillStyle = '#fff8f0';
        ctx.beginPath(); ctx.arc(split, 30, 24, 0, Math.PI * 2); ctx.fill();
        ctx.beginPath(); ctx.arc(split, H - 30, 24, 0, Math.PI * 2); ctx.fill();

        // Left texts
        ctx.fillStyle = '#ffffff'; ctx.textBaseline = 'alphabetic';
        ctx.font = '34px ' + display; ctx.fillText((d.heading || '').toUpperCase(), 80, 150);
        var size = d.discount.length > 5 ? 130 : 170;
        ctx.font = size + 'px ' + display; ctx.fillText(d.discount, 74, 150 + size);
        ctx.fillStyle = '#f1bc1b'; ctx.font = '76px ' + display; ctx.fillText('OFF', 80, 150 + size + 74);
        ctx.fillStyle = '#ffffff'; ctx.font = '22px ' + body;
        wrap(ctx, d.description, 80, 150 + size + 124, split - 120, 30, 2);

        // Right side
        var x = split + 60, w = W - x - 80, y = 80;
        if (logo) {
            var lh = 80, lw = logo.width * (lh / logo.height);
            ctx.drawImage(logo, x, y, lw, lh); y += lh + 40;
        } else {
            ctx.fillStyle = '#e30326'; ctx.font = '64px ' + display; ctx.fillText(d.restaurant, x, y + 60); y += 110;
        }
        ctx.fillStyle = '#6b6b6b'; ctx.font = '600 18px ' + body; ctx.fillText('VOUCHER CODE', x, y); y += 16;
        roundRect(ctx, x, y, w, 90, 16); ctx.fillStyle = '#fff7f8'; ctx.fill();
        ctx.setLineDash([12, 8]); ctx.strokeStyle = '#e30326'; ctx.lineWidth = 4; ctx.stroke(); ctx.setLineDash([]);
        ctx.fillStyle = '#141414'; ctx.font = 'bold 46px "Courier New", monospace'; ctx.textAlign = 'center';
        ctx.fillText(d.code, x + w / 2, y + 62); ctx.textAlign = 'left'; y += 135;

        ctx.fillStyle = '#2b2b2b'; ctx.font = '20px ' + body;
        if (d.name) { ctx.fillText('Issued to: ' + d.name, x, y); y += 34; }
        if (d.expiry) { ctx.fillText('Valid until: ' + d.expiry, x, y); y += 34; }
        ctx.fillStyle = '#6b6b6b'; ctx.font = '17px ' + body;
        wrap(ctx, d.instructions, x, y + 6, w, 26, 3);
        return c;
    }
})();
