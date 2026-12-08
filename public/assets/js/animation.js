(() => {
  'use strict';

  const preference = window.matchMedia('(prefers-reduced-motion: reduce)');
  const { gsap, ScrollTrigger } = window;
  if (gsap && ScrollTrigger) gsap.registerPlugin(ScrollTrigger);

  let lenis;
  let rafId;
  let scrollLocks = 0;
  const tick = time => lenis?.raf(time * 1000);
  const nativeTick = time => {
    lenis?.raf(time);
    rafId = window.requestAnimationFrame(nativeTick);
  };

  function updateLenis() {
    if (preference.matches) {
      if (!lenis) return;
      gsap?.ticker.remove(tick);
      window.cancelAnimationFrame(rafId);
      lenis.destroy();
      lenis = null;
      return;
    }

    if (lenis || typeof window.Lenis !== 'function') return;
    lenis = new window.Lenis({ lerp: 0.1, smoothWheel: true });
    if (ScrollTrigger) lenis.on('scroll', ScrollTrigger.update);
    if (scrollLocks) lenis.stop();
    if (gsap) {
      gsap.ticker.add(tick);
      gsap.ticker.lagSmoothing(0);
    } else {
      rafId = window.requestAnimationFrame(nativeTick);
    }
  }

  const motion = {
    scrollTo(target) {
      if (!(target instanceof Element)) return;
      if (!lenis) {
        target.scrollIntoView({ behavior: preference.matches ? 'instant' : 'smooth', block: 'start' });
        return;
      }

      const rootStyle = getComputedStyle(document.documentElement);
      const targetStyle = getComputedStyle(target);
      const inset = parseFloat(rootStyle.scrollPaddingTop) || 0;
      const margin = parseFloat(targetStyle.scrollMarginTop) || 0;
      const y = Math.max(0, window.scrollY + target.getBoundingClientRect().top - inset - margin);
      lenis.scrollTo(y);
    },
    pauseScroll() {
      scrollLocks += 1;
      lenis?.stop();
    },
    resumeScroll() {
      scrollLocks = Math.max(0, scrollLocks - 1);
      if (!scrollLocks) lenis?.start();
    },
    animateGrid(nodes) {
      if (!gsap || preference.matches || !nodes?.length) return;
      gsap.fromTo(nodes,
        { y: 10, opacity: 0.78 },
        { y: 0, opacity: 1, duration: 0.36, stagger: 0.04, ease: 'power3.out', clearProps: 'transform,opacity', overwrite: true }
      );
    }
  };

  window.LapakBaeMotion = motion;
  updateLenis();
  preference.addEventListener('change', updateLenis);

  const isUnmodifiedClick = event => !event.defaultPrevented && event.button === 0
    && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;

  document.addEventListener('click', event => {
    const link = event.target.closest('a[href*="#"]');
    if (!link || !isUnmodifiedClick(event) || link.target || link.hasAttribute('download')) return;

    const url = new URL(link.href);
    if (url.origin !== location.origin || url.pathname !== location.pathname || url.search !== location.search || !url.hash) return;
    const target = document.getElementById(url.hash.slice(1));
    if (!target) return;

    event.preventDefault();
    if (url.hash !== location.hash) history.pushState(null, '', url.hash);
    if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
    target.focus({ preventScroll: true });
    motion.scrollTo(target);
  });

  const pageProgress = document.querySelector('[data-scroll-progress]');
  const home = document.querySelector('[data-home-landing]');
  const homeHeader = document.querySelector('[data-home-header]');
  const sectionLinks = [...document.querySelectorAll('[data-home-nav] a')];
  const sections = sectionLinks.map(link => document.getElementById(link.hash.slice(1))).filter(Boolean);
  let framePending = false;

  function updatePosition() {
    framePending = false;
    if (homeHeader) {
      homeHeader.dataset.scrolled = window.scrollY > 24 ? 'true' : 'false';
    }
    if (pageProgress) {
      const available = document.documentElement.scrollHeight - window.innerHeight;
      pageProgress.style.transform = `scaleX(${available > 0 ? Math.min(1, Math.max(0, window.scrollY / available)) : 0})`;
    }
    if (!sections.length) return;

    const threshold = window.innerHeight * 0.36;
    const lastVisible = sections.findLastIndex(section => section.getBoundingClientRect().top <= threshold);
    const activeHash = `#${sections[Math.max(0, lastVisible)].id}`;
    sectionLinks.forEach(link => {
      if (link.hash === activeHash) link.setAttribute('aria-current', 'location');
      else link.removeAttribute('aria-current');
    });
  }

  if (pageProgress || homeHeader || sections.length) {
    const schedulePosition = () => {
      if (framePending) return;
      framePending = true;
      window.requestAnimationFrame(updatePosition);
    };
    window.addEventListener('scroll', schedulePosition, { passive: true });
    window.addEventListener('resize', schedulePosition, { passive: true });
    updatePosition();
  }

  if (!home) return;

  const hero = home.querySelector('.home-hero');
  const splash = document.querySelector('[data-home-splash]');
  const motionQueries = gsap?.matchMedia();
  let heroPlayed = false;

  function animateHero() {
    if (heroPlayed || !gsap || preference.matches || window.scrollY > 8 || window.location.hash) return;
    heroPlayed = true;
    const lines = hero.querySelectorAll('[data-hero-line]');
    const lockup = hero.querySelector('[data-hero-lockup]');
    const action = hero.querySelector('[data-hero-action]');
    const cards = hero.querySelectorAll('.home-hero-service');
    const sequence = gsap.timeline({ defaults: { ease: 'power3.out', clearProps: 'transform,opacity' } });
    sequence
      .from(lockup, { y: -8, opacity: 0.55, duration: 0.46 })
      .from(lines, { yPercent: 36, opacity: 0.55, duration: 0.72, stagger: 0.085 }, 0.03)
      .from(action, { y: 14, opacity: 0.65, duration: 0.55 }, 0.28)
      .from(cards, { y: 18, opacity: 0.45, duration: 0.58, stagger: 0.11 }, 0.32);
  }

  if (splash?.open) {
    motion.pauseScroll();
    splash.addEventListener('close', () => {
      motion.resumeScroll();
      animateHero();
    }, { once: true });
  } else {
    animateHero();
  }

  const benefits = home.querySelector('[data-home-benefits]');
  const categories = home.querySelector('[data-home-categories]');
  const categoryItems = [...categories.querySelectorAll('[data-home-category]')];
  const categoryArt = categories.querySelectorAll('[data-category-art]');
  const reviews = home.querySelector('[data-home-reviews]');
  const track = reviews.querySelector('[data-review-track]');
  const partnership = home.querySelector('[data-home-partnership]');

  const firstCategory = categoryItems[0].dataset.homeCategory;
  let scrollCategory = firstCategory;
  let activeCategory = firstCategory;
  let pointedCategory;
  let focusedCategory;

  function updateCategoryArt() {
    const next = focusedCategory ?? pointedCategory ?? scrollCategory;
    if (next === activeCategory) return;
    activeCategory = next;
    categoryItems.forEach(item => item.classList.toggle('is-active', item.dataset.homeCategory === next));
    categoryArt.forEach(figure => figure.classList.toggle('is-active', figure.dataset.categoryArt === next));
  }

  categoryItems.forEach(item => {
    const link = item.querySelector('a');
    const slug = item.dataset.homeCategory;
    link.addEventListener('pointerenter', event => {
      if (event.pointerType !== 'mouse') return;
      pointedCategory = slug;
      updateCategoryArt();
    });
    link.addEventListener('pointerleave', () => {
      if (pointedCategory !== slug) return;
      pointedCategory = undefined;
      updateCategoryArt();
    });
    link.addEventListener('focus', () => {
      if (!link.matches(':focus-visible')) return;
      focusedCategory = slug;
      updateCategoryArt();
    });
    link.addEventListener('blur', () => {
      if (focusedCategory !== slug) return;
      focusedCategory = undefined;
      updateCategoryArt();
    });
  });

  if (ScrollTrigger) {
    motionQueries?.add('(prefers-reduced-motion: no-preference)', () => {
      gsap.from(benefits.children, {
        y: index => [26, 39, 18][index],
        opacity: 0.76,
        duration: 0.7,
        stagger: 0.11,
        ease: 'power3.out',
        clearProps: 'transform,opacity',
        scrollTrigger: { trigger: benefits, start: 'top 86%', once: true }
      });

      if (track) {
        gsap.from(track, {
          x: 14,
          opacity: 0.76,
          duration: 0.62,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          scrollTrigger: { trigger: track, start: 'top 92%', once: true }
        });
      }

      gsap.from(partnership, {
        y: 19,
        opacity: 0.73,
        duration: 0.72,
        ease: 'power3.out',
        clearProps: 'transform,opacity',
        scrollTrigger: { trigger: partnership, start: 'top 90%', once: true }
      });

    });

    motionQueries?.add('(max-width: 900px) and (prefers-reduced-motion: no-preference)', () => {
      categoryItems.forEach(item => {
        gsap.from(item, {
          y: 12,
          opacity: 0.78,
          duration: 0.42,
          ease: 'power3.out',
          clearProps: 'transform,opacity',
          scrollTrigger: { trigger: item, start: 'top 91%', once: true }
        });
      });
    });

    motionQueries?.add('(min-width: 901px) and (prefers-reduced-motion: no-preference)', () => {
      ScrollTrigger.create({
        trigger: categories,
        start: 'top top+=20',
        endTrigger: categories.querySelector('.home-category-layout'),
        end: 'bottom 40%',
        onUpdate: ({ progress }) => {
          const index = Math.round(progress * (categoryItems.length - 1));
          scrollCategory = categoryItems[index].dataset.homeCategory;
          updateCategoryArt();
        }
      });

      return () => {
        scrollCategory = firstCategory;
        updateCategoryArt();
      };
    });

    document.fonts?.ready.then(() => ScrollTrigger.refresh());
  }

  if (track) {
    const navigation = reviews.querySelector('[data-review-navigation]');
    const previous = navigation.querySelector('[data-review-prev]');
    const next = navigation.querySelector('[data-review-next]');

    const scrollReviews = direction => {
      const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
      const cardWidth = track.firstElementChild.getBoundingClientRect().width;
      track.scrollBy({ left: direction * (cardWidth + gap), behavior: preference.matches ? 'instant' : 'smooth' });
    };

    const updateReviews = () => {
      const maximum = track.scrollWidth - track.clientWidth;
      navigation.hidden = maximum <= 3;
      previous.setAttribute('aria-disabled', String(track.scrollLeft <= 3));
      next.setAttribute('aria-disabled', String(track.scrollLeft >= maximum - 3));
    };

    previous.addEventListener('click', () => {
      if (previous.getAttribute('aria-disabled') !== 'true') scrollReviews(-1);
    });
    next.addEventListener('click', () => {
      if (next.getAttribute('aria-disabled') !== 'true') scrollReviews(1);
    });
    track.addEventListener('scroll', updateReviews, { passive: true });
    window.addEventListener('resize', updateReviews, { passive: true });
    document.fonts?.ready.then(updateReviews);
    updateReviews();
  }

  const joinLink = home.querySelector('[data-home-join]');
  const joinDialog = document.getElementById('home-join-dialog');
  if (joinLink && typeof joinDialog?.showModal === 'function') {
    joinLink.addEventListener('click', event => {
      if (!isUnmodifiedClick(event) || joinDialog.open) return;
      try {
        joinDialog.showModal();
      } catch {
        return;
      }
      event.preventDefault();
      motion.pauseScroll();
    });
    joinDialog.addEventListener('close', motion.resumeScroll);
    joinDialog.addEventListener('click', event => {
      if (event.target !== joinDialog) return;
      const bounds = joinDialog.getBoundingClientRect();
      if (event.clientX < bounds.left || event.clientX > bounds.right
        || event.clientY < bounds.top || event.clientY > bounds.bottom) joinDialog.close();
    });
  }
})();
