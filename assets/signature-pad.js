/* Kailo PKS – tiny signature pad (no dependencies). */
(function () {
	'use strict';

	function initPad(canvas) {
		if (canvas.dataset.kpksReady) return;
		canvas.dataset.kpksReady = '1';
		var wrap = canvas.closest('.kpks-sigpad-wrap');
		var input = wrap ? wrap.querySelector('input[type=hidden]') : null;
		var ctx = canvas.getContext('2d');
		var drawing = false, last = null, dirty = false;

		function reset() {
			ctx.setTransform(1, 0, 0, 1, 0, 0);
			ctx.clearRect(0, 0, canvas.width, canvas.height);
			ctx.lineCap = 'round';
			ctx.lineJoin = 'round';
			ctx.strokeStyle = '#0a1f44';
			dirty = false;
			if (input) input.value = '';
		}
		function pos(e) {
			var r = canvas.getBoundingClientRect();
			return {
				x: (e.clientX - r.left) * (canvas.width / r.width),
				y: (e.clientY - r.top) * (canvas.height / r.height),
				p: e.pressure && e.pressure !== 0.5 ? e.pressure : 0.6
			};
		}
		function down(e) {
			e.preventDefault();
			drawing = true;
			last = pos(e);
			canvas.setPointerCapture && canvas.setPointerCapture(e.pointerId);
			ctx.beginPath();
			ctx.arc(last.x, last.y, 1.2, 0, Math.PI * 2);
			ctx.fillStyle = '#0a1f44';
			ctx.fill();
		}
		function move(e) {
			if (!drawing) return;
			e.preventDefault();
			var p = pos(e);
			var w = Math.max(1.6, Math.min(4.2, (canvas.width / 260) * (1.2 + p.p * 1.6)));
			ctx.lineWidth = w;
			ctx.beginPath();
			ctx.moveTo(last.x, last.y);
			ctx.quadraticCurveTo(last.x, last.y, (last.x + p.x) / 2, (last.y + p.y) / 2);
			ctx.lineTo(p.x, p.y);
			ctx.stroke();
			last = p;
			dirty = true;
		}
		function up() {
			if (!drawing) return;
			drawing = false;
			if (dirty && input) input.value = canvas.toDataURL('image/png');
		}

		canvas.style.touchAction = 'none';
		canvas.addEventListener('pointerdown', down);
		canvas.addEventListener('pointermove', move);
		canvas.addEventListener('pointerup', up);
		canvas.addEventListener('pointerleave', up);
		canvas.addEventListener('pointercancel', up);

		var clear = wrap ? wrap.querySelector('.kpks-sig-clear') : null;
		if (clear) clear.addEventListener('click', function (e) { e.preventDefault(); reset(); });

		var form = canvas.closest('form');
		if (form && form.classList.contains('kpks-signform')) {
			form.addEventListener('submit', function (e) {
				if (!input || !input.value) {
					e.preventDefault();
					alert('Silakan buat tanda tangan di kotak terlebih dahulu.');
					canvas.scrollIntoView({ behavior: 'smooth', block: 'center' });
				}
			});
		}
		reset();
	}

	function initAll() {
		document.querySelectorAll('canvas.kpks-sigpad').forEach(initPad);
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initAll);
	else initAll();
	window.kpksInitPads = initAll;
})();
