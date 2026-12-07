/* NB Video Embed: кнопки «Просканировать» и «Скачать/обновить обложки» на странице настроек. */
(function () {
	var C = window.nbveAdmin;
	if (!C) { return; }
	var scanBtn = document.getElementById('nbve-scan');
	var fetchBtn = document.getElementById('nbve-fetch');
	var force = document.getElementById('nbve-force');
	var bar = document.getElementById('nbve-bar');
	var log = document.getElementById('nbve-log');
	if (!scanBtn || !fetchBtn) { return; }

	function fmt(s) {
		var a = Array.prototype.slice.call(arguments, 1), i = 0;
		return s.replace(/%(\d\$)?s/g, function () { var v = a[i]; i += 1; return v; });
	}
	function say(t) { log.textContent = t; }
	function lock(on) { scanBtn.disabled = on; fetchBtn.disabled = on; }

	function post(data) {
		var b = new URLSearchParams();
		b.append('nonce', C.nonce);
		Object.keys(data).forEach(function (k) { b.append(k, data[k]); });
		return fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: b }).then(function (r) { return r.json(); });
	}
	function fail() { say(C.i18n.error); lock(false); bar.hidden = true; }

	scanBtn.addEventListener('click', function () {
		var found = 0, queued = 0, scanned = 0;
		lock(true);
		bar.hidden = true;
		(function step(offset) {
			post({ action: 'nbve_scan', offset: offset }).then(function (r) {
				if (!r || !r.success) { fail(); return; }
				found += r.data.found; queued += r.data.queued; scanned += r.data.scanned;
				if (r.data.done) {
					say(fmt(C.i18n.scanned, found, queued));
					lock(false);
				} else {
					say(fmt(C.i18n.scanning, scanned));
					step(r.data.offset);
				}
			}).catch(fail);
		}(0));
	});

	fetchBtn.addEventListener('click', function () {
		var done = 0, bad = 0, total = 0, first = true;
		lock(true);
		bar.hidden = false;
		bar.value = 0;
		(function step() {
			post({ action: 'nbve_fetch', init: first ? 1 : 0, force: (first && force && force.checked) ? 1 : 0 }).then(function (r) {
				if (!r || !r.success) { fail(); return; }
				var d = r.data;
				done += d.done; bad += d.failed;
				if (first) { total = done + bad + d.left; first = false; }
				bar.value = total ? Math.round(((done + bad) / total) * 100) : 100;
				if (d.left > 0 && (d.done + d.failed) > 0) {
					say(fmt(C.i18n.fetching, d.left));
					step();
				} else {
					say(fmt(C.i18n.fetched, done, bad, d.left));
					bar.value = 100;
					lock(false);
				}
			}).catch(fail);
		}());
	});
}());
