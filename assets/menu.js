/* Fullscreen Menu — menu.js */

var femAnimating = {}; // keyed by wrapper ID — prevents rapid double-clicks

// ── Event listeners ────────────────────────────────────────────────────────

document.addEventListener('click', function (e) {
	var burger  = e.target.closest('.fem-burger');
	var wrapper = e.target.closest('.fem-wrapper');

	if (burger) {
		var wrap = burger.closest('.fem-wrapper');
		if (!femAnimating[wrap.id]) femToggle(wrap);
		return;
	}

	// Close any open menu when clicking completely outside it
	document.querySelectorAll('.fem-wrapper.active').forEach(function (wrap) {
		if (!wrapper && !femAnimating[wrap.id]) femClose(wrap);
	});
});

document.addEventListener('keydown', function (e) {
	if (e.key === 'Escape') {
		document.querySelectorAll('.fem-wrapper.active').forEach(function (wrap) {
			if (!femAnimating[wrap.id]) femClose(wrap);
		});
	}
});

// ── Dispatcher ─────────────────────────────────────────────────────────────

function femToggle(wrap) {
	if (wrap.classList.contains('active')) {
		femClose(wrap);
	} else {
		femOpen(wrap);
	}
}

function femOpen(wrap) {
	var overlayAnim = wrap.dataset.overlayAnimation || 'fade';
	var reduced     = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	if (overlayAnim === 'waves' && typeof gsap !== 'undefined' && !reduced) {
		femOpenWaves(wrap);
	} else {
		femOpenFade(wrap);
	}
}

function femClose(wrap) {
	var overlayAnim = wrap.dataset.overlayAnimation || 'fade';
	var reduced     = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	if (overlayAnim === 'waves' && typeof gsap !== 'undefined' && !reduced) {
		femCloseWaves(wrap);
	} else {
		femCloseFade(wrap);
	}
}

// ── Fade mode (default) ────────────────────────────────────────────────────

function femOpenFade(wrap) {
	var overlay = wrap.querySelector('.fem-overlay');
	var items   = overlay.querySelectorAll('li');
	var burger  = wrap.querySelector('.fem-burger');
	var mode    = wrap.dataset.animation;
	var dur     = parseFloat(wrap.dataset.duration) || 0.6;
	var stagger = parseFloat(wrap.dataset.stagger)  || 0.08;
	var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	wrap.classList.add('active');
	burger.setAttribute('aria-expanded', 'true');
	overlay.setAttribute('aria-hidden', 'false');
	document.body.classList.add('fem-open');
	femTrapFocus(wrap);

	if (reduced || mode === 'none') {
		items.forEach(function (li) { li.style.opacity = '1'; });
		femFocusFirst(overlay);
		return;
	}

	femAnimateItems(wrap, items, mode, dur, stagger, function () {
		femFocusFirst(overlay);
	});
}

function femCloseFade(wrap) {
	var overlay = wrap.querySelector('.fem-overlay');
	var burger  = wrap.querySelector('.fem-burger');
	var items   = wrap.querySelectorAll('.fem-overlay li');

	wrap.classList.remove('active');
	document.body.classList.remove('fem-open');
	if (burger)  burger.setAttribute('aria-expanded', 'false');
	if (overlay) overlay.setAttribute('aria-hidden', 'true');
	items.forEach(function (li) { li.style.opacity = ''; });
	if (burger) burger.focus();
}

// ── Waves mode ─────────────────────────────────────────────────────────────
//
// The .fem-wave div has:
//   position: fixed; top: 0; left: 0; right: 0; height: calc(100vh + 80px)
//
// The .fem-wave-crest SVG sits above the div via `bottom: 100%`, creating
// the wave-shaped leading edge as the div sweeps from bottom to top.
//
// GSAP yPercent values (relative to element's own height ≈ 100vh + 80px):
//   yPercent: 110  → fully below viewport (start)
//   yPercent: 0    → fills screen completely (crest just exits above)
//   yPercent: -110 → fully above viewport (end)

function femPickColor(wrap) {
	var raw    = wrap.dataset.accentColors || '';
	var colors = raw.split(',').map(function (c) { return c.trim(); }).filter(Boolean);
	if (!colors.length) colors = ['#de0d92', '#4d6dfa', '#99edcc'];
	return colors[Math.floor(Math.random() * colors.length)];
}

function femApplyWaveColor(wave, color) {
	wave.style.background = color;
	wave.style.color       = color; // drives `fill: currentColor` on the SVG path
}

function femOpenWaves(wrap) {
	var wave    = wrap.querySelector('.fem-wave');
	var overlay = wrap.querySelector('.fem-overlay');
	var items   = overlay.querySelectorAll('li');
	var burger  = wrap.querySelector('.fem-burger');
	var mode    = wrap.dataset.animation;
	var dur     = parseFloat(wrap.dataset.duration) || 0.6;
	var stagger = parseFloat(wrap.dataset.stagger)  || 0.08;

	// Apply random accent colour before any animation starts (no flash)
	femApplyWaveColor(wave, femPickColor(wrap));

	femAnimating[wrap.id] = true;

	// Wave starts fully below the viewport
	gsap.set(wave, { yPercent: 110 });

	// Overlay hidden until the wave covers the viewport — prevents a background flash
	gsap.set(overlay, { opacity: 0, pointerEvents: 'none' });
	gsap.set(items,   { opacity: 0, y: 20 });

	wrap.classList.add('active');
	burger.setAttribute('aria-expanded', 'true');
	overlay.setAttribute('aria-hidden', 'false');
	document.body.classList.add('fem-open');

	var tl = gsap.timeline({
		onComplete: function () {
			overlay.style.pointerEvents = 'auto';
			femAnimating[wrap.id] = false;
			femTrapFocus(wrap);
			femFocusFirst(overlay);
		}
	});

	// Phase 1: Wave rises from the bottom and fully covers the viewport
	tl.to(wave, { yPercent: 0, duration: 0.55, ease: 'power2.in' });

	// Screen is now fully covered — safely reveal the overlay underneath the wave
	tl.set(overlay, { opacity: 1 });

	// Phase 2: Wave sweeps above the viewport, revealing the menu
	tl.to(wave, { yPercent: -110, duration: 0.55, ease: 'power2.out' });

	// Item entrance starts as the wave begins to reveal the menu content
	if (mode === 'letters') {
		femSplitLetters(items);
		tl.fromTo(
			wrap.querySelectorAll('.fem-char'),
			{ opacity: 0, y: 20 },
			{ opacity: 1, y: 0, stagger: 0.025, duration: dur, ease: 'power2.out' },
			'-=0.45'
		);
	} else if (mode === 'slide') {
		tl.fromTo(items, { y: 40, opacity: 0 }, { y: 0, opacity: 1, stagger: stagger, duration: dur, ease: 'power2.out' }, '-=0.45');
	} else if (mode === 'fade') {
		tl.fromTo(items, { opacity: 0 }, { opacity: 1, stagger: stagger, duration: dur }, '-=0.45');
	} else {
		tl.set(items, { opacity: 1 }, '-=0.45');
	}
}

function femCloseWaves(wrap) {
	var wave    = wrap.querySelector('.fem-wave');
	var overlay = wrap.querySelector('.fem-overlay');
	var items   = overlay.querySelectorAll('li');
	var burger  = wrap.querySelector('.fem-burger');

	// Fresh random colour for the close wave
	femApplyWaveColor(wave, femPickColor(wrap));

	femAnimating[wrap.id] = true;
	overlay.style.pointerEvents = 'none';

	// Reset wave to below viewport, ready to rise again
	gsap.set(wave, { yPercent: 110 });

	var tl = gsap.timeline({
		onComplete: function () {
			femAnimating[wrap.id] = false;
			burger.focus();
		}
	});

	tl
		// Items exit upward as wave begins rising
		.to(items, { opacity: 0, y: -15, duration: 0.25, ease: 'power1.in' }, 0)

		// Wave rises from bottom and covers the viewport (yPercent: 0 = screen fully covered)
		.to(wave, { yPercent: 0, duration: 0.65, ease: 'power2.in' }, 0.05)

		// Screen is now fully covered — safe to deactivate the menu
		.call(function () {
			wrap.classList.remove('active');
			burger.setAttribute('aria-expanded', 'false');
			overlay.setAttribute('aria-hidden', 'true');
			document.body.classList.remove('fem-open');
			gsap.set(overlay, { opacity: 0 });
			items.forEach(function (li) { li.style.opacity = ''; li.style.transform = ''; });
		})

		// Wave continues upward and exits from the top
		.to(wave, { yPercent: -110, duration: 0.65, ease: 'power2.out' });
}

// ── Helpers ────────────────────────────────────────────────────────────────

function femAnimateItems(wrap, items, mode, dur, stagger, onDone) {
	if (mode === 'letters') {
		femSplitLetters(items);
		gsap.fromTo(
			wrap.querySelectorAll('.fem-char'),
			{ opacity: 0, y: 20 },
			{ opacity: 1, y: 0, stagger: 0.025, duration: dur, ease: 'power2.out', onComplete: onDone }
		);
	} else if (mode === 'slide') {
		gsap.fromTo(items, { y: 40, opacity: 0 }, { y: 0, opacity: 1, stagger: stagger, duration: dur, ease: 'power2.out', onComplete: onDone });
	} else if (mode === 'fade') {
		gsap.fromTo(items, { opacity: 0 }, { opacity: 1, stagger: stagger, duration: dur, onComplete: onDone });
	} else {
		items.forEach(function (li) { li.style.opacity = '1'; });
		if (onDone) onDone();
	}
}

function femSplitLetters(items) {
	items.forEach(function (li) {
		var a = li.querySelector('a');
		if (!a || a.dataset.femSplit) return;
		a.innerHTML = a.textContent.split('').map(function (c) {
			return '<span class="fem-char">' + (c === ' ' ? '&nbsp;' : c) + '</span>';
		}).join('');
		a.dataset.femSplit = '1';
	});
}

function femFocusFirst(overlay) {
	var first = overlay.querySelector('a, button');
	if (first) setTimeout(function () { first.focus(); }, 50);
}

/**
 * Trap keyboard Tab focus inside the open overlay.
 */
function femTrapFocus(wrap) {
	var overlay = wrap.querySelector('.fem-overlay');

	if (overlay._femTrap) {
		overlay.removeEventListener('keydown', overlay._femTrap);
	}

	overlay._femTrap = function (e) {
		if (e.key !== 'Tab') return;

		var focusable = Array.prototype.slice.call(
			overlay.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])')
		);
		if (!focusable.length) return;

		var first = focusable[0];
		var last  = focusable[focusable.length - 1];

		if (e.shiftKey) {
			if (document.activeElement === first) { e.preventDefault(); last.focus(); }
		} else {
			if (document.activeElement === last)  { e.preventDefault(); first.focus(); }
		}
	};

	overlay.addEventListener('keydown', overlay._femTrap);
}
