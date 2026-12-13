/* InnerSpace Global — template bootstrap (replaces the demo's function.js).
   Skips smooth-scroll, magic cursor, parallax, video background and demo form posts. */
(function ($) {
	"use strict";

	var $window = $(window);

	/* Preloader */
	$window.on('load', function () {
		$(".preloader").fadeOut(600);
	});

	/* Mobile menu */
	if ($('#menu').length && $.fn.slicknav) {
		$('#menu').slicknav({ label: '', prependTo: '.responsive-menu' });
	}

	/* Scroll animations + split-text headings (public pages only; opt-in via classes) */
	if (window.gsap && window.ScrollTrigger && window.SplitText) {
		gsap.registerPlugin(ScrollTrigger);
		var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

		if (!reduce) {
			document.querySelectorAll('.text-anime-style-2').forEach(function (element) {
				var split = new SplitText(element, { type: "chars, words" });
				gsap.from(split.chars, {
					duration: 1, delay: 0.1, x: 20, autoAlpha: 0, stagger: 0.03, ease: "power2.out",
					scrollTrigger: { trigger: element, start: "top 85%" }
				});
			});

			document.querySelectorAll('.reveal').forEach(function (container) {
				var image = container.querySelector("img");
				var tl = gsap.timeline({ scrollTrigger: { trigger: container, toggleActions: "play none none none" } });
				tl.set(container, { autoAlpha: 1 });
				tl.from(container, 1, { xPercent: -100, ease: Power2.out });
				tl.from(image, 1, { xPercent: 100, scale: 1, delay: -1, ease: Power2.out });
			});
		} else {
			document.querySelectorAll('.reveal').forEach(function (el) { el.style.visibility = 'visible'; });
		}
	} else {
		$('.reveal').css('visibility', 'visible');
	}

	/* WOW reveal */
	if (window.WOW) {
		if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			$('.wow').css({ visibility: 'visible', animationName: 'none' });
		} else {
			new WOW().init();
		}
	}

	/* Hover "active" cards */
	['.service-list .service-item', '.feature-item-box .feature-item'].forEach(function (selector) {
		var $items = $(selector);
		$items.on('mouseenter', function () {
			if (!$(this).hasClass('active')) {
				$items.removeClass('active');
				$(this).addClass('active');
			}
		});
	});

	/* Show/hide password */
	$(document).on('click', '[data-toggle-password]', function () {
		var $input = $($(this).data('togglePassword'));
		var show = $input.attr('type') === 'password';
		$input.attr('type', show ? 'text' : 'password');
		$(this).find('i').toggleClass('fa-eye', !show).toggleClass('fa-eye-slash', show);
		$(this).attr('aria-label', show ? 'Hide password' : 'Show password');
	});
})(jQuery);
