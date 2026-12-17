(() => {
  const toggle = document.querySelector('.menu-toggle');
  const menu = document.getElementById('mobile-menu');
  if (toggle && menu) {
    toggle.addEventListener('click', () => {
      const isOpen = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!isOpen));
      menu.classList.toggle('hidden', isOpen);
    });
    menu.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => {
        toggle.setAttribute('aria-expanded', 'false');
        menu.classList.add('hidden');
      });
    });
  }

  // Keep the FAQ compact: only one answer remains open at a time.
  const faqItems = Array.from(document.querySelectorAll('.faq-item'));
  faqItems.forEach((item) => {
    item.addEventListener('toggle', () => {
      if (!item.open) return;
      faqItems.forEach((other) => {
        if (other !== item) other.open = false;
      });
    });
  });

  // Direct download remains unavailable until a verified URL is configured.
  const downloadConfig = {
    bazaar: 'https://cafebazaar.ir/app/com.designcore.proma_pay',
    myket: 'https://myket.ir/app/com.designcore.proma_pay',
    direct: ''
  };
  document.querySelectorAll('[data-download="direct"]').forEach((button) => {
    if (downloadConfig.direct) {
      button.disabled = false;
      button.removeAttribute('aria-disabled');
      button.addEventListener('click', () => window.open(downloadConfig.direct, '_blank', 'noopener,noreferrer'));
    }
  });
})();