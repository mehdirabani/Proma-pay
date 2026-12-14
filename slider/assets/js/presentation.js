(() => {
  const slides = Array.from(document.querySelectorAll('[data-slide]'));
  const stage = document.getElementById('deck-stage');
  const count = document.getElementById('slide-count');
  const progress = document.getElementById('progress-track');
  const fill = document.getElementById('progress-fill');
  const previous = document.getElementById('prev-slide');
  const next = document.getElementById('next-slide');
  const fullscreen = document.getElementById('fullscreen-toggle');
  const presentation = document.getElementById('presentation');
  let activeIndex = Math.max(0, slides.findIndex((slide) => slide.classList.contains('is-active')));
  let touchStart = null;
  let fallbackFullscreen = false;

  const persianNumber = (value) => String(value).replace(/\d/g, (digit) => '۰۱۲۳۴۵۶۷۸۹'[digit]);

  function showSlide(index) {
    activeIndex = Math.max(0, Math.min(slides.length - 1, index));
    slides.forEach((slide, position) => {
      const isActive = position === activeIndex;
      slide.hidden = !isActive;
      slide.classList.toggle('is-active', isActive);
      slide.setAttribute('aria-hidden', String(!isActive));
    });

    const current = activeIndex + 1;
    count.textContent = `${persianNumber(current)} از ${persianNumber(slides.length)}`;
    progress.setAttribute('aria-valuenow', String(current));
    fill.style.width = `${(current / slides.length) * 100}%`;
    previous.disabled = activeIndex === 0;
    next.disabled = activeIndex === slides.length - 1;
  }

  previous.addEventListener('click', () => showSlide(activeIndex - 1));
  next.addEventListener('click', () => showSlide(activeIndex + 1));

  document.addEventListener('keydown', (event) => {
    if (event.altKey || event.ctrlKey || event.metaKey) return;
    const target = event.target;
    if (target instanceof HTMLElement && (target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName))) return;

    if (event.key === 'ArrowRight') {
      event.preventDefault();
      showSlide(activeIndex + 1);
    } else if (event.key === 'ArrowLeft') {
      event.preventDefault();
      showSlide(activeIndex - 1);
    } else if (event.code === 'Space') {
      event.preventDefault();
      showSlide(activeIndex + 1);
    } else if (event.key === 'Escape' && document.fullscreenElement) {
      document.exitFullscreen?.();
    }
  });

  stage.addEventListener('pointerdown', (event) => {
    if (event.pointerType === 'mouse') return;
    touchStart = { x: event.clientX, y: event.clientY };
  });

  stage.addEventListener('pointerup', (event) => {
    if (!touchStart) return;
    const dx = event.clientX - touchStart.x;
    const dy = event.clientY - touchStart.y;
    touchStart = null;
    if (Math.abs(dx) < 48 || Math.abs(dx) < Math.abs(dy) * 1.2) return;
    showSlide(activeIndex + (dx < 0 ? 1 : -1));
  });

  stage.addEventListener('pointercancel', () => { touchStart = null; });

  function syncFullscreenControl() {
    const isFullscreen = Boolean(document.fullscreenElement) || fallbackFullscreen;
    fullscreen.textContent = isFullscreen ? 'خروج از تمام‌صفحه' : 'تمام‌صفحه';
    fullscreen.setAttribute('aria-label', isFullscreen ? 'خروج از حالت تمام‌صفحه' : 'ورود به حالت تمام‌صفحه');
  }

  fullscreen.addEventListener('click', async () => {
    if (document.fullscreenElement || fallbackFullscreen) {
      if (document.fullscreenElement) await document.exitFullscreen?.();
      fallbackFullscreen = false;
      presentation.classList.remove('is-fullscreen');
      syncFullscreenControl();
      return;
    }

    try {
      await presentation.requestFullscreen();
      if (!document.fullscreenElement) throw new Error('Fullscreen was not granted');
    } catch {
      fallbackFullscreen = true;
      presentation.classList.add('is-fullscreen');
    }
    syncFullscreenControl();
  });

  document.addEventListener('fullscreenchange', syncFullscreenControl);

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || (!document.fullscreenElement && !fallbackFullscreen)) return;
    if (document.fullscreenElement) document.exitFullscreen?.();
    fallbackFullscreen = false;
    presentation.classList.remove('is-fullscreen');
    syncFullscreenControl();
  });

  showSlide(activeIndex);
})();
