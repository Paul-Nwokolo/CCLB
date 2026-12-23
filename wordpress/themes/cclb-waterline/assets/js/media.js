/* =====================================================================
   CCLB Waterline: media behaviour. Load as a module AFTER main.js.
   Same clock as main.js (GSAP's ticker; Lenis already feeds ScrollTrigger).
   Contracts: MEDIA.md. Nothing here is needed for the page to read well:
   without it (or under reduced motion) every frame sits at rest.
   ===================================================================== */
const { gsap, ScrollTrigger } = window;
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const $$ = (s, r = document) => [...r.querySelectorAll(s)];

/* ---------------------------------------------------------------------
   Surfacing: each frame enters under water and the water drains to its
   foot as the frame rises to the reading line. Scrubbed, transform only.
   Idle: the wave on each visible frame keeps travelling, slowly.
   --------------------------------------------------------------------- */
const live = new Set();
let ticking = false;

function initFrame(frame, index) {
  if (frame.dataset.wlReady) return;
  frame.dataset.wlReady = '1';
  const tide = frame.querySelector('.wl-frame__tide');
  const photo = frame.querySelector('.wl-frame__photo');
  if (!tide || !photo || reduced) return;
  frame._wave = tide.querySelector('.wave');
  frame._phase = index * 7;
  // Distance from full cover to rest: the photo's height above its foot.
  const rest = () => {
    const foot = parseFloat(getComputedStyle(frame).getPropertyValue('--foot')) || 0.14;
    return photo.offsetHeight * (1 - foot);
  };
  frame._tween = gsap.fromTo(tide, { y: () => -rest() }, {
    y: 0, ease: 'none', immediateRender: true,
    scrollTrigger: { trigger: frame, start: 'top 96%', end: 'top 52%', scrub: 0.6, invalidateOnRefresh: true },
  });
  ScrollTrigger.create({
    trigger: frame, start: 'top bottom', end: 'bottom top',
    onToggle: (st) => (st.isActive ? live.add(frame) : live.delete(frame)),
  });
  if (!ticking) {
    ticking = true;
    gsap.ticker.add((t) => {
      for (const f of live) {
        if (f._wave) f._wave.style.transform = `translate3d(${(-((t * 1.6 + f._phase) % 50)).toFixed(3)}%,0,0)`;
      }
    });
  }
}

function initFrames(root = document) {
  $$('.wl-frame', root).forEach((f, i) => { if (!f.closest('[hidden]')) initFrame(f, i); });
}

/* ---------------------------------------------------------------------
   Video facade: thumbnail from i.ytimg.com, youtube-nocookie on click.
   Markup: <button data-yt="VIDEO_ID" data-yt-title="...">
   --------------------------------------------------------------------- */
function initVideo() {
  let warmed = false;
  const warm = () => {
    if (warmed) return;
    warmed = true;
    ['https://www.youtube-nocookie.com', 'https://i.ytimg.com'].forEach((href) => {
      const l = document.createElement('link');
      l.rel = 'preconnect'; l.href = href; l.crossOrigin = '';
      document.head.appendChild(l);
    });
  };
  document.addEventListener('pointerover', (e) => { if (e.target.closest?.('[data-yt]')) warm(); }, { passive: true });
  document.addEventListener('focusin', (e) => { if (e.target.closest?.('[data-yt]')) warm(); });
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-yt]');
    if (!b) return;
    const id = b.dataset.yt;
    if (!/^[\w-]{6,20}$/.test(id)) return;
    e.preventDefault();
    const f = document.createElement('iframe');
    f.className = 'wl-frame__embed';
    f.src = `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&rel=0&playsinline=1`;
    f.title = b.dataset.ytTitle || 'Parish video';
    f.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
    f.allowFullscreen = true;
    f.referrerPolicy = 'strict-origin-when-cross-origin'; // YouTube refuses to play without a referrer
    const frame = b.closest('.wl-frame');
    b.parentElement.querySelector(':scope > img')?.remove(); // the thumbnail
    if (frame) {
      frame.classList.add('is-playing');
      frame._tween?.scrollTrigger?.kill();
      const tide = frame.querySelector('.wl-frame__tide');
      if (tide && gsap) gsap.set(tide, { y: 0 });
    }
    b.replaceWith(f);
    f.focus();
  });
}

/* ---------------------------------------------------------------------
   Home gallery: which six. The page comes from a page cache, so the choice
   is made here, from the clock: the hour (or day) in Lagos is the seed, so
   everyone sees the same six. Hidden items are never downloaded.
   --------------------------------------------------------------------- */
const SHOWN = 6;

/** Six of n places for a seed. Two seeds in a row never give the same six, and each item gets an equal turn. */
function pick(n, seed) {
  // A fixed shuffle, so neighbours in time (one Mass, one feast) do not always appear together.
  const order = Array.from({ length: n }, (_, i) => i);
  let r = 2026 + n;
  for (let i = n - 1; i > 0; i--) {
    r = (r * 48271) % 2147483647;
    const j = r % (i + 1);
    [order[i], order[j]] = [order[j], order[i]];
  }
  // Slide a window of six along it. A stride sharing no factor with n visits every start.
  const gcd = (a, b) => (b ? gcd(b, a % b) : a);
  const stride = [5, 7, 11, 13].find((s) => gcd(s, n) === 1);
  const start = (seed * stride) % n;
  return new Set(Array.from({ length: SHOWN }, (_, i) => order[(start + i) % n]));
}

function initRotate() {
  $$('[data-rotate]').forEach((list) => {
    const items = [...list.children];
    if (items.length <= SHOWN) return;
    const lagos = Date.now() + 3600e3; // UTC+1 all year
    const seed = Math.floor(lagos / (list.dataset.rotate === 'day' ? 864e5 : 36e5));
    const chosen = pick(items.length, seed);
    const sizes = JSON.parse(list.dataset.sizes || '[]');
    const on = items.filter((_, i) => chosen.has(i));
    const off = items.filter((_, i) => !chosen.has(i));
    off.forEach((li) => { li.hidden = true; });
    on.forEach((li, i) => { if (sizes[i]) li.querySelector('img')?.setAttribute('sizes', sizes[i]); });
    list.append(...on, ...off); // the layout goes by position
    on.forEach((li) => { li.hidden = false; });
  });
}

/* ---------------------------------------------------------------------
   Photos page: "Show more" fetches the next page and adds its 24 items.
   An album cut by the page break is joined up again. If anything fails,
   the link does what a link does.
   --------------------------------------------------------------------- */
function initDeferred() {
  const io = new IntersectionObserver((entries) => entries.forEach(({ isIntersecting, target: img }) => {
    if (!isIntersecting) return;
    io.unobserve(img);
    img.loading = 'eager'; // it is near enough now
    if (img.dataset.srcset) img.srcset = img.dataset.srcset;
    img.src = img.dataset.src;
    img.removeAttribute('data-src');
  }), { rootMargin: '600px 0px' });
  $$('img[data-src]').forEach((img) => io.observe(img));
}

function initPhotos() {
  if (!document.querySelector('[data-photos-more]')) return;
  let loading = null;

  const load = async () => {
    const more = document.querySelector('[data-photos-more]');
    if (!more) return null;
    const res = await fetch(more.querySelector('a').href);
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const next = new DOMParser().parseFromString(await res.text(), 'text/html');
    const sections = $$('[data-album]', next);
    if (!sections.length) throw new Error('no photos in the next page');
    const nextMore = next.querySelector('[data-photos-more]');
    next.querySelectorAll('.reach__more, .wl-reach noscript').forEach((el) => el.remove());
    more.remove();
    let last = $$('[data-album]').pop();
    let first = null;
    sections.forEach((s) => {
      if (s.dataset.album === last.dataset.album) {
        const items = [...s.querySelector('.wl-reach').children].map((li) => document.importNode(li, true));
        last.querySelector('.wl-reach').append(...items);
        first ??= items[0];
      } else {
        const add = document.importNode(s, true);
        last.after(add);
        last = add;
        first ??= add.querySelector('li');
      }
    });
    if (nextMore) last.append(document.importNode(nextMore, true));
    initDeferred();
    if (gsap && ScrollTrigger) { initFrames(); ScrollTrigger.refresh(); }
    return first;
  };
  // One request at a time, whether from the button or from the lightbox (main.js).
  window.__morePhotos = () => (loading ??= load().finally(() => { loading = null; }));

  document.addEventListener('click', (e) => {
    const a = e.target.closest('[data-photos-more] a');
    if (!a || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    e.stopPropagation(); // not a page transition
    a.setAttribute('aria-busy', 'true');
    window.__morePhotos()
      .then((li) => li?.querySelector('button')?.focus())
      .catch(() => { location.href = a.href; });
  }, true);
}

function boot() {
  initVideo();
  initRotate();
  initDeferred();
  initPhotos();
  if (!gsap || !ScrollTrigger) return;
  initFrames();
  // main.js measures and refreshes after fonts; refresh once more when photos have their size.
  addEventListener('load', () => ScrollTrigger.refresh(), { once: true });
}

boot();
