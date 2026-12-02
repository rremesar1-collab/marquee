/* Photo frame: the phone puts the show's frame around a picture. Nothing is uploaded. */
(function () {
	'use strict';
	var box = document.querySelector('[data-rr-frame]');
	if (!box || !window.RRFrame) { return; }
	var C = window.RRFrame, W = 1080, H = 1350, blob = null, url = '', logo = null;
	var M = 54, PB = H - 360;            // photo window: M from the edges, down to PB; the banner below
	function $(s) { return box.querySelector(s); }
	function msg(t) { $('[data-rr-frame-msg]').textContent = t || ''; }
	function font(sel, fb) { var el = document.querySelector(sel); return el ? getComputedStyle(el).fontFamily : fb; }
	var HEAD = font('.rr-ribbon span, .rr-h, h2', 'Georgia, serif'), BODY = getComputedStyle(document.body).fontFamily || 'sans-serif';
	var cv = document.createElement('canvas'); cv.width = W; cv.height = H;
	var x = cv.getContext('2d');
	var R = 1; function rnd() { R = (R * 9301 + 49297) % 233280; return R / 233280; }

	// the show's logo (same site, so the picture can still be saved)
	if (C.logo) { var li = new Image(); li.onload = function () { logo = li; }; li.src = C.logo; }

	function rr(px, py, w, h, r) { x.beginPath(); x.moveTo(px + r, py); x.arcTo(px + w, py, px + w, py + h, r); x.arcTo(px + w, py + h, px, py + h, r); x.arcTo(px, py + h, px, py, r); x.arcTo(px, py, px + w, py, r); x.closePath(); }

	/* a C9 bulb hanging from (bx, by), pointing along ang */
	function bulb(bx, by, ang, col, s) {
		x.save(); x.translate(bx, by); x.rotate(ang); x.scale(s, s);
		var g = x.createRadialGradient(0, 14, 2, 0, 14, 40);
		g.addColorStop(0, col + 'aa'); g.addColorStop(1, col + '00');
		x.fillStyle = g; x.beginPath(); x.arc(0, 14, 40, 0, 7); x.fill();
		x.fillStyle = '#1e4d25'; rr(-6, -6, 12, 10, 2); x.fill();
		var b = x.createRadialGradient(-3, 10, 1, 0, 14, 15);
		b.addColorStop(0, '#ffffff'); b.addColorStop(.3, col); b.addColorStop(1, col);
		x.fillStyle = b; x.beginPath();
		x.moveTo(-8, 3); x.bezierCurveTo(-13, 14, -6, 26, 0, 30); x.bezierCurveTo(6, 26, 13, 14, 8, 3); x.closePath(); x.fill();
		x.restore();
	}
	var COLS = ['#ff3b30', '#ffd60a', '#30d158', '#0a84ff', '#ff9f0a', '#ff375f', '#bf5af2'], ci = 0;

	/* a string of lights from A to B, swagging toward (nx, ny), bulbs hanging that way */
	function string(ax, ay, bx, by, n, nx, ny, sag) {
		var pts = [];
		x.strokeStyle = '#173d1d'; x.lineWidth = 5; x.lineCap = 'round';
		x.beginPath(); x.moveTo(ax, ay);
		for (var k = 0; k < n; k++) {
			var t0 = k / n, t1 = (k + 1) / n, tm = (k + .5) / n;
			var mx = ax + (bx - ax) * tm + nx * sag * 2, my = ay + (by - ay) * tm + ny * sag * 2;
			x.quadraticCurveTo(mx, my, ax + (bx - ax) * t1, ay + (by - ay) * t1);
			pts.push([ax + (bx - ax) * tm + nx * sag, ay + (by - ay) * tm + ny * sag]);
		}
		x.stroke();
		pts.forEach(function (p) { bulb(p[0], p[1], Math.atan2(ny, nx) - Math.PI / 2, COLS[ci++ % COLS.length], 1.25); });
	}

	/* pine garland along a line: many short needles, dark to light green */
	function garland(ax, ay, bx, by, thick) {
		var len = Math.hypot(bx - ax, by - ay), ux = (bx - ax) / len, uy = (by - ay) / len, n = Math.round(len * 1.6);
		for (var i = 0; i < n; i++) {
			var t = rnd() * len, px = ax + ux * t, py = ay + uy * t, a = rnd() * Math.PI * 2, l = thick * (.4 + rnd() * .6);
			x.strokeStyle = ['#0f3d1a', '#16532a', '#1f6b35', '#2a7d40'][(rnd() * 4) | 0];
			x.lineWidth = 2.2;
			x.beginPath(); x.moveTo(px, py); x.lineTo(px + Math.cos(a) * l, py + Math.sin(a) * l); x.stroke();
		}
	}

	function fit(text, max, size, weight, fam) {
		do { x.font = weight + ' ' + size + 'px ' + fam; size -= 2; } while (x.measureText(text).width > max && size > 18);
		return size + 2;
	}

	function draw(img) {
		R = 7; ci = 0; cv.width = W; cv.height = H;
		// night background with stars
		var bg = x.createLinearGradient(0, 0, 0, H); bg.addColorStop(0, '#0c1a46'); bg.addColorStop(1, '#040817');
		x.fillStyle = bg; x.fillRect(0, 0, W, H);
		for (var s = 0; s < 140; s++) { x.globalAlpha = .25 + rnd() * .6; x.fillStyle = '#fff'; x.beginPath(); x.arc(rnd() * W, rnd() * H, rnd() * 1.8 + .4, 0, 7); x.fill(); }
		x.globalAlpha = 1;

		// the photo, cropped to its window, with rounded corners
		var pw = W - 2 * M, ph = PB - M, sc = Math.max(pw / img.width, ph / img.height), dw = img.width * sc, dh = img.height * sc;
		x.save(); rr(M, M, pw, ph, 22); x.clip();
		x.drawImage(img, M + (pw - dw) / 2, M + (ph - dh) / 2, dw, dh);
		var v = x.createRadialGradient(W / 2, M + ph / 2, ph * .35, W / 2, M + ph / 2, ph * .8);
		v.addColorStop(0, 'rgba(4,8,23,0)'); v.addColorStop(1, 'rgba(4,8,23,.45)');
		x.fillStyle = v; x.fillRect(M, M, pw, ph);
		x.restore();
		// gold edge
		x.strokeStyle = '#f2c14e'; x.lineWidth = 5; rr(M, M, pw, ph, 22); x.stroke();
		x.strokeStyle = 'rgba(255,230,160,.35)'; x.lineWidth = 2; rr(M + 8, M + 8, pw - 16, ph - 16, 16); x.stroke();

		// lights around the top and sides of the photo
		string(M + 10, M - 4, W - M - 10, M - 4, 9, 0, 1, 12);
		string(W - M + 4, M + 40, W - M + 4, PB - 30, 8, -1, 0, 10);
		string(M - 4, PB - 30, M - 4, M + 40, 8, 1, 0, 10);

		// garland across the bottom of the photo, with a few bulbs in it
		garland(M - 20, PB, W - M + 20, PB, 30);
		for (var b = 0; b < 8; b++) { bulb(M + 40 + b * ((W - 2 * M - 80) / 7), PB + 4, 0, COLS[(b + 3) % COLS.length], 1.1); }

		// the banner: the show's logo (or the words in a red ribbon), the year and the website
		x.textAlign = 'center'; x.textBaseline = 'alphabetic';
		var top = PB + 48, foot = H - 36;
		var sub = C.year + '   ★   ' + C.site;
		if (logo && !C.own) {
			var lh = foot - top - 50, lw = W - 160, ls = Math.min(lw / logo.width, lh / logo.height);
			var w2 = logo.width * ls, h2 = logo.height * ls;
			x.shadowColor = 'rgba(0,0,0,.6)'; x.shadowBlur = 18;
			x.drawImage(logo, (W - w2) / 2, top + (lh - h2) / 2, w2, h2);
			x.shadowBlur = 0;
		} else {
			// a red ribbon with gold trim
			var rw = W - 150, rh = 112, rx = (W - rw) / 2, ry = top + Math.max(0, (foot - top - 70 - rh) / 2);
			x.fillStyle = '#7a0f14';
			x.beginPath(); x.moveTo(rx - 34, ry + 22); x.lineTo(rx, ry + 22); x.lineTo(rx, ry + rh + 18); x.lineTo(rx - 34, ry + rh + 18); x.lineTo(rx - 16, ry + 70); x.closePath(); x.fill();
			x.beginPath(); x.moveTo(rx + rw + 34, ry + 22); x.lineTo(rx + rw, ry + 22); x.lineTo(rx + rw, ry + rh + 18); x.lineTo(rx + rw + 34, ry + rh + 18); x.lineTo(rx + rw + 16, ry + 70); x.closePath(); x.fill();
			var rg = x.createLinearGradient(0, ry, 0, ry + rh); rg.addColorStop(0, '#c8202a'); rg.addColorStop(1, '#8f1118');
			x.fillStyle = rg; rr(rx, ry, rw, rh, 14); x.fill();
			x.strokeStyle = '#f2c14e'; x.lineWidth = 4; rr(rx + 6, ry + 6, rw - 12, rh - 12, 10); x.stroke();
			var sz = fit(C.line, rw - 70, 64, '700', HEAD);
			x.font = '700 ' + sz + 'px ' + HEAD; x.fillStyle = '#fff3d6';
			x.shadowColor = 'rgba(0,0,0,.45)'; x.shadowBlur = 6;
			x.fillText(C.line, W / 2, ry + rh / 2 + sz * .35);
			x.shadowBlur = 0;
		}
		x.font = '700 38px ' + BODY; x.fillStyle = '#ffd45c';
		fit(sub, W - 120, 38, '700', BODY); x.fillText(sub, W / 2, foot);

		out();
	}

	/* the owner's own frames (PNG with a see-through window): the photo goes in the window, the frame on top */
	var frames = C.frames || [], cur = 0, last = null, fimg = {};
	function wide(img) { return !!img && img.width > img.height * 1.08; }
	function loadFrame(i) {
		var w = wide(last) && frames[i].ul, key = i + (w ? 'l' : '');
		return new Promise(function (ok) {
			if (fimg[key]) { ok(fimg[key]); return; }
			var im = new Image();
			im.onload = function () { fimg[key] = im; ok(im); };
			im.onerror = function () { ok(null); };
			im.src = w ? frames[i].ul : frames[i].u;
		});
	}
	/* the thumbnails show the frame shape that will be used (wide frames for a wide photo) */
	function thumbs() {
		var w = wide(last);
		box.querySelectorAll('[data-rr-frame-pick]').forEach(function (b) {
			var f = frames[+b.getAttribute('data-rr-frame-pick')], im = b.querySelector('img');
			if (f && f.sl && im) { im.src = w ? f.sl : f.s; b.classList.toggle('is-wide', w); }
		});
	}
	/* where the window is: the see-through area around the middle of the upper part */
	function hole(im) {
		if (im._hole) { return im._hole; }
		var s = 4, w = Math.round(im.width / s), h = Math.round(im.height / s), box = null;
		try {
			var c = document.createElement('canvas'); c.width = w; c.height = h;
			var g = c.getContext('2d'); g.drawImage(im, 0, 0, w, h);
			var d = g.getImageData(0, 0, w, h).data, seen = new Uint8Array(w * h), st = [((h / 3) | 0) * w + ((w / 2) | 0)];
			var x0 = w, y0 = h, x1 = 0, y1 = 0;
			while (st.length) {
				var p = st.pop();
				if (seen[p]) { continue; }
				seen[p] = 1;
				if (d[p * 4 + 3] >= 60) { continue; }
				var px = p % w, py = (p / w) | 0;
				if (px < x0) { x0 = px; } if (px > x1) { x1 = px; } if (py < y0) { y0 = py; } if (py > y1) { y1 = py; }
				if (px > 0) { st.push(p - 1); } if (px < w - 1) { st.push(p + 1); }
				if (py > 0) { st.push(p - w); } if (py < h - 1) { st.push(p + w); }
			}
			if (x1 - x0 > 10 && y1 - y0 > 10) { box = [x0 * s, y0 * s, (x1 - x0 + 1) * s, (y1 - y0 + 1) * s]; }
		} catch (e) {}
		im._hole = box || [im.width * .1, im.height * .08, im.width * .8, im.height * .6];
		return im._hole;
	}
	function drawOwn(img, fr) {
		var fw = fr.naturalWidth || fr.width, fh = fr.naturalHeight || fr.height;
		cv.width = fw; cv.height = fh;
		var b = hole(fr), pad = 12, bx = b[0] - pad, by = b[1] - pad, bw = b[2] + 2 * pad, bh = b[3] + 2 * pad;
		x.fillStyle = '#0c1a46'; x.fillRect(0, 0, fw, fh);
		var sc = Math.max(bw / img.width, bh / img.height), dw = img.width * sc, dh = img.height * sc;
		x.save(); x.beginPath(); x.rect(bx, by, bw, bh); x.clip();
		if (wide(img) !== (bw > bh * 1.08)) {
			/* a wide photo in a tall frame (or the other way): fit the whole photo so nobody is cut off,
			   with a soft, darker copy of it filling the rest */
			var t = document.createElement('canvas'), tw = 32, th = Math.max(1, Math.round(32 * img.height / img.width));
			t.width = tw; t.height = th; t.getContext('2d').drawImage(img, 0, 0, tw, th);
			x.imageSmoothingEnabled = true; x.drawImage(t, bx + (bw - dw) / 2, by + (bh - dh) / 2, dw, dh);
			x.fillStyle = 'rgba(0,0,0,.35)'; x.fillRect(bx, by, bw, bh);
			var fs = Math.min(bw / img.width, bh / img.height), fw2 = img.width * fs, fh2 = img.height * fs;
			x.drawImage(img, bx + (bw - fw2) / 2, by + (bh - fh2) / 2, fw2, fh2);
		} else {
			x.drawImage(img, bx + (bw - dw) / 2, by + (bh - dh) / 2, dw, dh);
		}
		x.restore();
		x.drawImage(fr, 0, 0, fw, fh);
		if (frames[cur] && frames[cur].sign) { sign(frames[cur].sign, b); }
		out();
	}

	/* the sign on the built-in frames: the show's logo, its name, and "Christmas 2026 ★ website" */
	var PAL = {
		red:    { fill: ['#b5141f', '#5c0710'], trim: ['#fff0b0', '#d9a838', '#8a6418'], big: '#fff3d6', sub: '#ffd45c' },
		green:  { fill: ['#178244', '#073a1d'], trim: ['#fff0b0', '#d9a838', '#8a6418'], big: '#fff3d6', sub: '#ffd45c' },
		purple: { fill: ['#7426b3', '#36105c'], trim: ['#ffffff', '#c9ccd6', '#7d8394'], big: '#ffffff', sub: '#e9ddff' },
		blue:   { fill: ['#2150c0', '#0b215e'], trim: ['#ffffff', '#c9ccd6', '#7d8394'], big: '#ffffff', sub: '#d6e6ff' }
	};
	var flogo = null;
	if (C.flogo) { var fl = new Image(); fl.onload = function () { flogo = fl; }; fl.src = C.flogo; }
	function rrect(X, Y, w, h, r) {
		x.beginPath(); x.moveTo(X + r, Y); x.arcTo(X + w, Y, X + w, Y + h, r); x.arcTo(X + w, Y + h, X, Y + h, r);
		x.arcTo(X, Y + h, X, Y, r); x.arcTo(X, Y, X + w, Y, r); x.closePath();
	}
	/* with a logo: the logo big at the bottom (like a frame with the show's name painted in), and a small plaque under it */
	function logoSign(P, Wd, Ht) {
		var wideF = Wd > Ht, sub = (C.sub || '').trim(), site = (C.site || '').trim();
		var plH = sub && site ? (wideF ? 78 : 96) : (sub || site ? (wideF ? 52 : 62) : 0);
		var plW = Math.round(Math.min(Wd * (wideF ? 0.4 : 0.62), 700)), plX = (Wd - plW) / 2, plY = Ht - (wideF ? 26 : 34) - plH;
		var mw = Wd * (wideF ? 0.36 : 0.8), mh = Ht * (wideF ? 0.27 : 0.3);
		var sc = Math.min(mw / flogo.width, mh / flogo.height), lw = flogo.width * sc, lh = flogo.height * sc;
		var ly = (plH ? plY + 18 : Ht - 30) - lh;
		x.save(); x.shadowColor = 'rgba(0,0,0,.6)'; x.shadowBlur = 24; x.shadowOffsetY = 6;
		x.drawImage(flogo, (Wd - lw) / 2, ly, lw, lh); x.restore();
		if (!plH) { return; }
		x.save(); x.shadowColor = 'rgba(0,0,0,.5)'; x.shadowBlur = 16; x.shadowOffsetY = 4;
		var g = x.createLinearGradient(0, plY, 0, plY + plH); g.addColorStop(0, P.fill[0]); g.addColorStop(1, P.fill[1]);
		rrect(plX, plY, plW, plH, plH / 2.4); x.fillStyle = g; x.fill(); x.restore();
		var t = x.createLinearGradient(0, plY, 0, plY + plH); t.addColorStop(0, P.trim[0]); t.addColorStop(.5, P.trim[1]); t.addColorStop(1, P.trim[2]);
		x.lineWidth = 5; x.strokeStyle = t; rrect(plX, plY, plW, plH, plH / 2.4); x.stroke();
		x.textAlign = 'center'; x.textBaseline = 'middle';
		x.shadowColor = 'rgba(0,0,0,.6)'; x.shadowBlur = 6; x.shadowOffsetY = 2;
		var f1 = wideF ? 30 : 38, f2 = wideF ? 20 : 25;
		if (sub && site) {
			fit(sub, plW - 50, f1, '700', HEAD); x.fillStyle = P.sub; x.fillText(sub, Wd / 2, plY + plH * 0.36);
			fit(site, plW - 50, f2, '700', BODY); x.fillStyle = P.big; x.fillText(site, Wd / 2, plY + plH * 0.74);
		} else {
			var one = sub || site; fit(one, plW - 50, f1, '700', sub ? HEAD : BODY); x.fillStyle = P.sub; x.fillText(one, Wd / 2, plY + plH / 2 + 1);
		}
		x.shadowColor = 'transparent'; x.shadowBlur = 0; x.shadowOffsetY = 0; x.textBaseline = 'alphabetic';
	}
	function sign(key, b) {
		var P = PAL[key] || PAL.red, Wd = cv.width, Ht = cv.height;
		if (flogo) { logoSign(P, Wd, Ht); return; }
		var big = (C.big || '').trim(), sub = [C.sub, C.site].filter(Boolean).join('  \u2605  ');
		var wideF = Wd > Ht, z = wideF ? 0.72 : 1;
		/* wide frames (group pictures): a smaller sign sitting low on the snow, so it doesn't cover faces */
		var bottom = wideF ? Ht - 22 : Math.min(b[1] + b[3] - 26, Ht * 0.92), pw = Math.round(Math.min(Wd * 0.66, 760)), px = (Wd - pw) / 2;
		var ph = big && sub ? 150 : (big || sub ? 96 : 0), py = bottom - ph;
		x.save(); x.translate(Wd / 2, bottom); x.scale(z, z); x.translate(-Wd / 2, -bottom);
		if (ph) {
			x.save();
			x.shadowColor = 'rgba(0,0,0,.55)'; x.shadowBlur = 22; x.shadowOffsetY = 6;
			var g = x.createLinearGradient(0, py, 0, py + ph); g.addColorStop(0, P.fill[0]); g.addColorStop(1, P.fill[1]);
			rrect(px, py, pw, ph, 24); x.fillStyle = g; x.fill();
			x.restore();
			var t = x.createLinearGradient(0, py, 0, py + ph); t.addColorStop(0, P.trim[0]); t.addColorStop(.5, P.trim[1]); t.addColorStop(1, P.trim[2]);
			x.lineWidth = 7; x.strokeStyle = t; rrect(px, py, pw, ph, 24); x.stroke();
			x.lineWidth = 1.5; x.strokeStyle = 'rgba(255,255,255,.35)'; rrect(px + 11, py + 11, pw - 22, ph - 22, 16); x.stroke();
			x.textAlign = 'center'; x.textBaseline = 'alphabetic';
			x.shadowColor = 'rgba(0,0,0,.6)'; x.shadowBlur = 8; x.shadowOffsetY = 2;
			if (big) {
				fit(big, pw - 70, 66, '700', HEAD); x.fillStyle = P.big;
				x.fillText(big, Wd / 2, sub ? py + 80 : py + ph / 2 + 22);
			}
			if (sub) {
				fit(sub, pw - 60, 28, '700', BODY); x.fillStyle = P.sub;
				x.fillText(sub, Wd / 2, big ? py + 124 : py + ph / 2 + 10);
			}
			x.shadowColor = 'transparent'; x.shadowBlur = 0; x.shadowOffsetY = 0;
		}
		x.restore();
		if (flogo) {
			var mw = Math.min(Wd * 0.44, 520), mh = Math.min(Ht * 0.17, 240), sc, lw, lh, lx, ly;
			/* same on every frame: centered on top of the sign (smaller on the wide frames, like the sign) */
			mw *= z; mh *= z;
			sc = Math.min(mw / flogo.width, mh / flogo.height); lw = flogo.width * sc; lh = flogo.height * sc;
			lx = (Wd - lw) / 2; ly = ph ? bottom - ph * z - lh + 26 * z : bottom - lh;
			x.save(); x.shadowColor = 'rgba(0,0,0,.55)'; x.shadowBlur = 18; x.shadowOffsetY = 4;
			x.drawImage(flogo, lx, ly, lw, lh); x.restore();
		}
	}
	function render() {
		if (!last) { return; }
		if (!frames.length) { draw(last); return; }
		loadFrame(cur).then(function (fr) { if (fr) { drawOwn(last, fr); } else { draw(last); } });
	}
	box.addEventListener('click', function (e) {
		var b = e.target.closest('[data-rr-frame-pick]');
		if (!b) { return; }
		cur = +b.getAttribute('data-rr-frame-pick') || 0;
		box.querySelectorAll('[data-rr-frame-pick]').forEach(function (n) { n.setAttribute('aria-pressed', n === b ? 'true' : 'false'); });
		render();
	});
	if (frames.length) { loadFrame(0); }

	function out() {
		cv.toBlob(function (bl) {
			blob = bl;
			if (url) { URL.revokeObjectURL(url); }
			url = URL.createObjectURL(bl);
			$('[data-rr-frame-img]').src = url;
			var a = $('[data-rr-frame-save]'); a.href = url; a.download = C.file;
			var file = new File([bl], C.file, { type: 'image/jpeg' });
			$('[data-rr-frame-share]').hidden = !(navigator.canShare && navigator.canShare({ files: [file] }));
			$('[data-rr-frame-start]').hidden = true; $('[data-rr-frame-done]').hidden = false; msg('');
		}, 'image/jpeg', 0.92);
	}
	$('[data-rr-frame-file]').addEventListener('change', function () {
		var f = this.files && this.files[0];
		if (!f) { return; }
		var img = new Image(), u = URL.createObjectURL(f);
		img.onload = function () {
			URL.revokeObjectURL(u);
			var ready = document.fonts ? document.fonts.ready : Promise.resolve();
			var need = C.frames && C.frames.length ? C.flogo : C.logo, have = function () { return C.frames && C.frames.length ? flogo : logo; };
			var waitLogo = new Promise(function (ok) { if (!need || have()) { ok(); return; } var t = setInterval(function () { if (have()) { clearInterval(t); ok(); } }, 100); setTimeout(function () { clearInterval(t); ok(); }, 3000); });
			last = img;
			thumbs();
			Promise.all([ready, waitLogo]).then(render);
		};
		img.onerror = function () { URL.revokeObjectURL(u); msg(C.t.bad); $('[data-rr-frame-done]').hidden = false; };
		img.src = u;
		this.value = '';
	});
	$('[data-rr-frame-share]').addEventListener('click', function () {
		if (!blob) { return; }
		var file = new File([blob], C.file, { type: 'image/jpeg' });
		navigator.share({ files: [file], text: C.share + ' ' + C.site }).catch(function () {});
	});
	$('[data-rr-frame-save]').addEventListener('click', function (e) {
		var ios = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
		if (!ios) { msg(C.t.saved); return; }
		// iPhone/iPad: a download opens a file preview ("Open in WhatsApp / More...") instead of saving to Photos.
		// The share sheet with just the picture has "Save Image", which puts it in Photos.
		e.preventDefault();
		var file = blob ? new File([blob], C.file, { type: 'image/jpeg' }) : null;
		if (file && navigator.canShare && navigator.canShare({ files: [file] })) {
			navigator.share({ files: [file] }).catch(function () {});
		} else {
			msg(C.t.hold);   // older iPhones: press and hold the picture, then Save to Photos
		}
	});
	$('[data-rr-frame-again]').addEventListener('click', function () { $('[data-rr-frame-file]').click(); });
})();
