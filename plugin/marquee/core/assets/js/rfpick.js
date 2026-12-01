/* Pick the Next Song: Remote Falcon song picking right on the show's website.
   The visitor's browser talks to Remote Falcon's viewer service directly (the same one the
   Remote Falcon viewer page uses), so Remote Falcon's own rules still apply to each visitor:
   one vote / one request each, queue length, and the "be at the show" location check. */
(function () {
	'use strict';
	var tr = function (s) { var d = window.rrI18n; return (d && d[s]) || s; };
	var box = document.querySelector('[data-rr-rfpick]');
	var dlg = document.querySelector('[data-rr-rfdlg]');
	if (!box || !dlg) { return; }
	var API = box.getAttribute('data-api') || 'https://remotefalcon.com/remote-falcon-viewer/graphql';
	var SUB = box.getAttribute('data-sub') || '';
	var OFF = (box.getAttribute('data-off') || '').trim();   // the owner's own "picking is closed" message
	var HIDE = box.getAttribute('data-off-mode') !== 'message';   // Viewer Control off: hide the button
	if (!SUB) { return; }   // no show name: the button stays a plain link to the Remote Falcon page
	var list = dlg.querySelector('[data-rf-list]'), msg = dlg.querySelector('[data-rf-msg]'), head = dlg.querySelector('[data-rf-head]');
	var show = null, timer = null, busy = false, pos = null, hide = [], wasOff = false;
	try { hide = (JSON.parse(box.getAttribute('data-hide') || '[]') || []).map(function (t) { return String(t).toLowerCase(); }); } catch (e) {}
	var covers = null;   // the site's song covers (your own picture, Remote Falcon's, or one found for it), by title
	try { covers = box.hasAttribute('data-covers') ? JSON.parse(box.getAttribute('data-covers')) : null; } catch (e) {}
	function cover(t, rf) {
		if (!covers) { return rf || ''; }
		var k = String(t).toLowerCase();
		if (!Object.prototype.hasOwnProperty.call(covers, k)) { return rf || ''; }
		return covers[k] === false ? '' : covers[k];   // false: "No cover" picked in Marquee
	}
	function title(q) { return (q.displayName || String(q.name || '').replace(/\.(fseq|xsq|mp3)$/i, '').replace(/_/g, ' ')).trim(); }

	var SAY = {
		ALREADY_VOTED: tr('You already voted. Votes start over after the winning song plays.'),
		ALREADY_REQUESTED: tr('You already picked a song. You can pick another after yours plays.'),
		QUEUE_FULL: tr('The line is full right now. Try again in a few minutes.'),
		INVALID_LOCATION: tr('You need to be at the show to pick songs. If you are, let this website use your location (iPhone: Settings → Privacy & Security → Location Services → Safari Websites → While Using) and try again.'),
		SEQUENCE_REQUESTED: tr('That song is playing or already in line. Pick another one!'),
		NAUGHTY: tr('Song picking isn’t available from this device.')
	};
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
	function gql(query, vars) {
		/* never wait forever on Remote Falcon: give up after 15 seconds */
		var ctl = window.AbortController ? new AbortController() : null, t = ctl ? setTimeout(function () { ctl.abort(); }, 15000) : 0;
		return fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ query: query, variables: vars || {} }), signal: ctl ? ctl.signal : undefined })
			.then(function (r) { clearTimeout(t); return r.json(); }, function (e) { clearTimeout(t); throw e; });
	}
	var Q = 'query($s:String){getShow(showSubdomain:$s){playingNow playingNext preferences{viewerControlEnabled viewerControlMode locationCheckMethod} sequences{name displayName artist visible active order group imageUrl} requests{sequence{name displayName} position} votes{sequence{name} sequenceGroup{name} votes}}}';

	function say(t, kind) {
		msg.textContent = t || ''; msg.className = 'rr-rf__msg' + (kind ? ' is-' + kind : '');
		/* on a phone the list is long: make sure the message is on screen */
		if (t && msg.scrollIntoView) { try { msg.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); } catch (e) { msg.scrollIntoView(false); } }
	}
	function items() {
		var seen = {}, out = [];
		(show.sequences || []).filter(function (q) { return q.visible && q.active && hide.indexOf(title(q).toLowerCase()) < 0; })
			.sort(function (a, b) { return (a.order || 0) - (b.order || 0); })
			.forEach(function (q) {
				var key = q.group ? 'g:' + q.group : q.name;
				if (seen[key]) { return; }
				seen[key] = 1;
				out.push(q.group ? { name: q.group, title: q.group, artist: '', img: cover(q.group, q.imageUrl) } : { name: q.name, title: q.displayName || q.name, artist: q.artist, img: cover(title(q), q.imageUrl) });
			});
		return out;
	}
	function votesFor(name) {
		var n = 0;
		(show.votes || []).forEach(function (v) {
			if ((v.sequence && v.sequence.name === name) || (v.sequenceGroup && v.sequenceGroup.name === name)) { n += v.votes || 0; }
		});
		return n;
	}
	function draw() {
		var p = show.preferences || {}, voting = p.viewerControlMode === 'VOTING';
		var now = show.playingNow ? '<p>' + tr('<b>Now playing:</b> %s').replace('%s', function () { return esc(show.playingNow); }) + '</p>' : '';
		var q = (show.requests || []).slice().sort(function (a, b) { return a.position - b.position; })
			.map(function (r) { return r.sequence ? esc(r.sequence.displayName || r.sequence.name) : ''; }).filter(Boolean);
		var line = !voting && q.length ? '<p>' + tr('<b>In line:</b> %s').replace('%s', function () { return q.join(', '); }) + '</p>' : (show.playingNext ? '<p>' + tr('<b>Up next:</b> %s').replace('%s', function () { return esc(show.playingNext); }) + '</p>' : '');
		var off = !p.viewerControlEnabled;
		if (!off && wasOff) { say(''); }   // picking just opened again: drop the closed message
		wasOff = off;
		head.innerHTML = now + line + (off ? '' : '<p class="rr-rf__how">' + (voting ? tr('Vote for the song you want next. The one with the most votes plays after this song.') : tr('Pick a song and it gets in line to play.')) + '</p>');
		if (off) {
			/* picking closed in Remote Falcon: the owner's message, and the songs as a plain list */
			say(OFF || tr('Song picking is off right now. Check back during the show!'), 'warn');
			list.innerHTML = items().map(function (it) {
				return '<li><div class="rr-rf__song is-off">' +
					(it.img ? '<img src="' + esc(it.img) + '" alt="" loading="lazy">' : '<span class="rr-rf__note" aria-hidden="true">&#9835;</span>') +
					'<span class="rr-rf__t"><b>' + esc(it.title) + '</b>' + (it.artist ? '<small>' + esc(it.artist) + '</small>' : '') + '</span></div></li>';
			}).join('');
			return;
		}
		list.innerHTML = items().map(function (it) {
			var v = voting ? votesFor(it.name) : 0;
			return '<li><button type="button" class="rr-rf__song" data-rf-pick="' + esc(it.name) + '">' +
				(it.img ? '<img src="' + esc(it.img) + '" alt="" loading="lazy">' : '<span class="rr-rf__note" aria-hidden="true">&#9835;</span>') +
				'<span class="rr-rf__t"><b>' + esc(it.title) + '</b>' + (it.artist ? '<small>' + esc(it.artist) + '</small>' : '') + '</span>' +
				(voting ? '<span class="rr-rf__votes">' + (v === 1 ? tr('%s vote') : tr('%s votes')).replace('%s', v) + '</span>' : '') +
				'<span class="rr-rf__go">' + (voting ? tr('Vote') : tr('Pick')) + '</span></button></li>';
		}).join('') || '<li class="rr-rf__empty">' + tr('No songs to pick yet.') + '</li>';
	}
	function load(first) {
		return gql(Q, { s: SUB }).then(function (j) {
			if (!j || !j.data || !j.data.getShow) { throw new Error('no show'); }
			if (first) { say(''); }
			show = j.data.getShow; draw();
		}).catch(function () { if (first) { list.innerHTML = ''; say(tr('We couldn’t reach Remote Falcon. Try again in a minute.'), 'bad'); } });
	}
	function where() {
		var m = show && show.preferences && show.preferences.locationCheckMethod;
		if (m !== 'GEO') { return Promise.resolve(null); }
		if (pos) { return Promise.resolve(pos); }
		return new Promise(function (ok) {
			if (!navigator.geolocation) { ok(null); return; }
			say(tr('Checking that you’re at the show…'));
			/* iPhones can hold the location question back and never answer: stop waiting after 15 seconds */
			var done = false, give = setTimeout(function () { if (!done) { done = true; ok(null); } }, 15000);
			navigator.geolocation.getCurrentPosition(function (p) {
				if (done) { return; } done = true; clearTimeout(give);
				pos = { lat: p.coords.latitude, lon: p.coords.longitude }; ok(pos);
			}, function () { if (!done) { done = true; clearTimeout(give); ok(null); } }, { enableHighAccuracy: false, timeout: 12000, maximumAge: 300000 });
		});
	}
	list.addEventListener('click', function (e) {
		var b = e.target.closest('[data-rf-pick]');
		if (!b || busy) { return; }
		busy = true; b.classList.add('is-busy');
		var voting = show.preferences.viewerControlMode === 'VOTING', name = b.getAttribute('data-rf-pick');
		where().then(function (p) {
			if (show.preferences.locationCheckMethod === 'GEO' && !p) { throw { code: 'INVALID_LOCATION' }; }
			var m = voting ? 'voteForSequence' : 'addSequenceToQueue';
			return gql('mutation($s:String,$n:String,$la:Float,$lo:Float){' + m + '(showSubdomain:$s,name:$n,latitude:$la,longitude:$lo)}', { s: SUB, n: name, la: p ? p.lat : null, lo: p ? p.lon : null });
		}).then(function (j) {
			if (j && j.errors && j.errors.length) {
				var code = (j.errors[0].extensions && j.errors[0].extensions.message) || j.errors[0].message;
				throw { code: code };
			}
			say(voting ? tr('Thanks! Your vote is in.') : tr('Got it! Your song is in line.'), 'ok');
			return load(false);
		}).catch(function (err) {
			say((err && SAY[err.code]) || tr('Something went wrong. Try again.'), 'bad');
		}).then(function () { busy = false; b.classList.remove('is-busy'); });
	});
	function open() {
		say(tr('Loading the songs…'));
		if (dlg.showModal) { dlg.showModal(); } else { dlg.setAttribute('open', ''); }
		load(true);
		clearInterval(timer); timer = setInterval(function () { if (!document.hidden) { load(false); } }, 8000);
	}
	function close() { clearInterval(timer); if (dlg.open) { dlg.close(); } }
	box.querySelector('[data-rf-open]').addEventListener('click', function (e) { e.preventDefault(); open(); });

	/* the "Pick the Next Song" link in the top menu: opens the picker here, and shows only while the button does */
	var menus = document.querySelectorAll('[data-rr-rfmenu]');
	function syncMenu() {
		var off = box.hidden || box.hasAttribute('data-rf-closed');
		for (var i = 0; i < menus.length; i++) { menus[i].hidden = off; }
	}
	if (menus.length) {
		syncMenu();
		if (window.MutationObserver) { new MutationObserver(syncMenu).observe(box, { attributes: true, attributeFilter: ['hidden', 'data-rf-closed'] }); }
	}
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('[data-rr-rfmenu-link]');
		if (a) { e.preventDefault(); open(); }
	});
	if (location.hash === '#pick') {
		try { history.replaceState(null, '', location.pathname + location.search); } catch (e) {}
		setTimeout(open, 300);
	}

	/* "Hide" mode: the button shows only while Viewer Control is on in Remote Falcon (checked every 30 s),
	   for everyone, the owner too. If Remote Falcon can't be reached, it shows. */
	if (HIDE) {
		var gate = function (on) {
			if (on) { box.removeAttribute('data-rf-closed'); } else { box.setAttribute('data-rf-closed', ''); if (dlg.open) { close(); } }
		};
		var check = function () {
			gql('query($s:String){getShow(showSubdomain:$s){preferences{viewerControlEnabled}}}', { s: SUB })
				.then(function (j) { var p = j && j.data && j.data.getShow && j.data.getShow.preferences; gate(!p || p.viewerControlEnabled !== false); })
				.catch(function () { gate(true); });
		};
		check();
		setInterval(function () { if (!document.hidden) { check(); } }, 30000);
	}
	dlg.querySelectorAll('[data-rf-close]').forEach(function (b) { b.addEventListener('click', close); });
	dlg.addEventListener('click', function (e) { if (e.target === dlg) { close(); } });
	dlg.addEventListener('close', function () { clearInterval(timer); });
})();
