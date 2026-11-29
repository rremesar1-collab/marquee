/* Photo frame: the phone puts the show's frame around a picture. Nothing is uploaded. */
(function () {
	'use strict';
	var box = document.querySelector('[data-rr-frame]');
	if (!box || !window.RRFrame) { return; }
	var C = window.RRFrame, W = 1080, H = 1350, blob = null, url = '';
	function $(s) { return box.querySelector(s); }
	function msg(t) { $('[data-rr-frame-msg]').textContent = t || ''; }
	function font(sel, fb) {
		var el = document.querySelector(sel);
		return el ? getComputedStyle(el).fontFamily : fb;
	}
	var HEAD = font('.rr-ribbon span, .rr-h, h2', 'Georgia, serif'), BODY = getComputedStyle(document.body).fontFamily || 'sans-serif';

	/* a C9 bulb, pointing away from the photo */
	function bulb(x, y, ang, col) {
		x0.save(); x0.translate(x, y); x0.rotate(ang); x0.scale(1.4, 1.4);
		var g = x0.createRadialGradient(0, 10, 2, 0, 10, 34);
		g.addColorStop(0, col + 'cc'); g.addColorStop(1, col + '00');
		x0.fillStyle = g; x0.beginPath(); x0.arc(0, 10, 34, 0, 7); x0.fill();
		x0.fillStyle = '#2b5a2e'; x0.fillRect(-6, -8, 12, 9);
		var b = x0.createRadialGradient(-3, 8, 1, 0, 12, 14);
		b.addColorStop(0, '#fff'); b.addColorStop(.35, col); b.addColorStop(1, col);
		x0.fillStyle = b; x0.beginPath();
		x0.moveTo(-8, 1); x0.bezierCurveTo(-12, 12, -6, 24, 0, 28); x0.bezierCurveTo(6, 24, 12, 12, 8, 1); x0.closePath(); x0.fill();
		x0.restore();
	}
	var cv = document.createElement('canvas'); cv.width = W; cv.height = H;
	var x0 = cv.getContext('2d');

	function lights() {
		var cols = ['#ff3b30', '#ffcc00', '#34c759', '#0a84ff', '#ff9500', '#ff2d55', '#af52de'], i = 0, m = 34;
		x0.strokeStyle = '#1d4a24'; x0.lineWidth = 6;
		// a sagging wire along each edge, bulbs hanging inward
		function edge(ax, ay, bx, by, n, nx, ny) {
			x0.beginPath();
			for (var k = 0; k <= n; k++) {
				var t = k / n, px = ax + (bx - ax) * t, py = ay + (by - ay) * t;
				if (k === 0) { x0.moveTo(px, py); }
				var t2 = (k + .5) / n, mx = ax + (bx - ax) * t2 + nx * 16, my = ay + (by - ay) * t2 + ny * 16;
				var t3 = (k + 1) / n;
				if (k < n) { x0.quadraticCurveTo(mx, my, ax + (bx - ax) * t3, ay + (by - ay) * t3); }
			}
			x0.stroke();
			for (var j = 0; j < n; j++) {
				var tt = (j + .5) / n;
				bulb(ax + (bx - ax) * tt + nx * 12, ay + (by - ay) * tt + ny * 12, Math.atan2(ny, nx) - Math.PI / 2, cols[i++ % cols.length]);
			}
		}
		edge(m + 30, m, W - m - 30, m, 9, 0, 1);
		edge(W - m, m + 40, W - m, H - 300, 9, -1, 0);
		edge(m, H - 300, m, m + 40, 9, 1, 0);
	}
	function fit(text, max, size, weight, fam) {
		do { x0.font = weight + ' ' + size + 'px ' + fam; size -= 2; } while (x0.measureText(text).width > max && size > 20);
		return size + 2;
	}
	function draw(img) {
		// the photo fills the frame (cropped to fit), a little room at the bottom for the banner
		var s = Math.max(W / img.width, H / img.height), w = img.width * s, h = img.height * s;
		x0.fillStyle = '#081230'; x0.fillRect(0, 0, W, H);
		x0.drawImage(img, (W - w) / 2, (H - h) / 2, w, h);
		// a soft dark edge, so the lights stand out on bright pictures
		var v = x0.createRadialGradient(W / 2, H / 2 - 120, H * 0.35, W / 2, H / 2 - 120, H * 0.75);
		v.addColorStop(0, 'rgba(5,10,30,0)'); v.addColorStop(1, 'rgba(5,10,30,.55)');
		x0.fillStyle = v; x0.fillRect(0, 0, W, H);
		var g = x0.createLinearGradient(0, H - 470, 0, H);
		g.addColorStop(0, 'rgba(5,10,30,0)'); g.addColorStop(.45, 'rgba(5,10,30,.82)'); g.addColorStop(1, 'rgba(5,10,30,.97)');
		x0.fillStyle = g; x0.fillRect(0, H - 470, W, 470);
		var tg = x0.createLinearGradient(0, 0, 0, 150); tg.addColorStop(0, 'rgba(5,10,30,.55)'); tg.addColorStop(1, 'rgba(5,10,30,0)');
		x0.fillStyle = tg; x0.fillRect(0, 0, W, 150);
		lights();
		x0.textAlign = 'center'; x0.textBaseline = 'alphabetic';
		var sz = fit(C.line, W - 120, 92, '700', HEAD);
		x0.font = '700 ' + sz + 'px ' + HEAD;
		x0.shadowColor = 'rgba(255,200,80,.55)'; x0.shadowBlur = 24;
		x0.fillStyle = '#ffd45c'; x0.fillText(C.line, W / 2, H - 170);
		x0.shadowBlur = 0;
		x0.font = '700 44px ' + BODY; x0.fillStyle = '#ffffff'; x0.fillText(C.year, W / 2, H - 105);
		x0.font = '600 34px ' + BODY; x0.fillStyle = 'rgba(255,255,255,.8)'; x0.fillText(C.site, W / 2, H - 55);
		cv.toBlob(function (b) {
			blob = b;
			if (url) { URL.revokeObjectURL(url); }
			url = URL.createObjectURL(b);
			$('[data-rr-frame-img]').src = url;
			var a = $('[data-rr-frame-save]'); a.href = url; a.download = C.file;
			var file = new File([b], C.file, { type: 'image/jpeg' });
			$('[data-rr-frame-share]').hidden = !(navigator.canShare && navigator.canShare({ files: [file] }));
			$('[data-rr-frame-start]').hidden = true; $('[data-rr-frame-done]').hidden = false; msg('');
		}, 'image/jpeg', 0.9);
	}
	$('[data-rr-frame-file]').addEventListener('change', function () {
		var f = this.files && this.files[0];
		if (!f) { return; }
		var img = new Image(), u = URL.createObjectURL(f);
		img.onload = function () { URL.revokeObjectURL(u); (document.fonts ? document.fonts.ready : Promise.resolve()).then(function () { draw(img); }); };
		img.onerror = function () { URL.revokeObjectURL(u); msg(C.t.bad); $('[data-rr-frame-done]').hidden = false; };
		img.src = u;
		this.value = '';
	});
	$('[data-rr-frame-share]').addEventListener('click', function () {
		if (!blob) { return; }
		var file = new File([blob], C.file, { type: 'image/jpeg' });
		navigator.share({ files: [file], text: C.share + ' ' + C.site }).catch(function () {});
	});
	$('[data-rr-frame-save]').addEventListener('click', function () {
		// iPhones open the picture instead of saving it: tell them how
		if (/iPhone|iPad/.test(navigator.userAgent)) { msg(C.t.hold); } else { msg(C.t.saved); }
	});
	$('[data-rr-frame-again]').addEventListener('click', function () { $('[data-rr-frame-file]').click(); });
})();
