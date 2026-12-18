/* Kailo PKS – first-visit guide for clients */
(function () {
	'use strict';
	function init() {
		var g = document.querySelector('.kpks-guide');
		if (!g) return;
		var steps = g.querySelectorAll('.kpks-guide-step');
		var dots = g.querySelectorAll('.kpks-guide-dots span');
		var next = g.querySelector('.kpks-guide-next');
		var prev = g.querySelector('.kpks-guide-prev');
		var i = 0, key = g.getAttribute('data-key');

		function show(n) {
			i = n;
			steps.forEach(function (s, k) { s.hidden = k !== i; });
			dots.forEach(function (d, k) { d.className = k === i ? 'on' : ''; });
			prev.hidden = i === 0;
			next.textContent = i === steps.length - 1 ? 'Mulai' : 'Lanjut';
		}
		function open() { show(0); g.hidden = false; document.body.style.overflow = 'hidden'; next.focus(); }
		function close() {
			g.hidden = true;
			document.body.style.overflow = '';
			try { localStorage.setItem(key, '1'); } catch (e) {}
		}
		next.addEventListener('click', function () { if (i < steps.length - 1) show(i + 1); else close(); });
		prev.addEventListener('click', function () { if (i > 0) show(i - 1); });
		g.querySelector('.kpks-guide-x').addEventListener('click', close);
		g.addEventListener('click', function (e) { if (e.target === g) close(); });
		document.addEventListener('keydown', function (e) {
			if (g.hidden) return;
			if (e.key === 'Escape') close();
			if (e.key === 'ArrowRight') next.click();
			if (e.key === 'ArrowLeft') prev.click();
		});
		document.querySelectorAll('.kpks-guide-open').forEach(function (b) { b.addEventListener('click', open); });

		var seen = false;
		try { seen = localStorage.getItem(key) === '1'; } catch (e) {}
		// Don't pop up right after a form submit (message in URL).
		if (!seen && location.search.indexOf('kpks_m=') === -1) open();
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();
