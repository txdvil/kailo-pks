/* Kailo PKS – admin helpers */
(function () {
	'use strict';
	document.addEventListener('click', function (e) {
		var copy = e.target.closest('.kpks-copy-btn');
		if (copy) {
			e.preventDefault();
			var text = copy.getAttribute('data-copy');
			(navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).then(function () {
				copy.textContent = 'Copied!';
				setTimeout(function () { copy.textContent = 'Copy'; }, 1500);
			}, function () { window.prompt('Copy this link:', text); });
			return;
		}
		var q = e.target.closest('.kpks-quick-end button');
		if (q) {
			e.preventDefault();
			var start = document.getElementById('kpks_start_date');
			var end = document.getElementById('kpks_end_date');
			if (!start || !start.value) { alert('Set the start date first.'); return; }
			var p = start.value.split('-').map(Number);
			var d = new Date(Date.UTC(p[0], p[1] - 1 + parseInt(q.dataset.months, 10), p[2]));
			d.setUTCDate(d.getUTCDate() - 1);
			end.value = d.toISOString().slice(0, 10);
		}
	});
	// Live hint: notice days → "3 (tiga) bulan"
	function noticeText() {
		var inp = document.getElementById('kpks_notice_days');
		var out = document.querySelector('.kpks-notice-text');
		if (!inp || !out) return;
		var d = parseInt(inp.value, 10) || 0;
		out.textContent = d >= 30 && d % 30 === 0 ? '= ' + (d / 30) + ' bulan in the PKS' : '= ' + d + ' hari in the PKS';
	}
	document.addEventListener('input', function (e) { if (e.target && e.target.id === 'kpks_notice_days') noticeText(); });
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', noticeText); else noticeText();
})();
