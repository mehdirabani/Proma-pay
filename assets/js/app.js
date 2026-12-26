(function () {
  const syncPasswordToggle = function (button, input) {
    const visible = input.type === 'text';
    button.setAttribute('aria-pressed', visible ? 'true' : 'false');
    button.setAttribute('aria-label', visible ? 'پنهان‌کردن رمز عبور' : 'نمایش رمز عبور');
    const label = button.querySelector('[aria-hidden="true"]');
    if (label) label.textContent = visible ? 'پنهان' : 'نمایش';
  };

  document.addEventListener('click', function (event) {
    const target = event.target;
    if (!(target instanceof Element)) return;
    const button = target.closest('[data-password-toggle]');
    if (!button) return;
    const inputId = button.getAttribute('aria-controls') || '';
    const input = inputId ? document.getElementById(inputId) : null;
    if (!(input instanceof HTMLInputElement) || !['password', 'text'].includes(input.type)) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    syncPasswordToggle(button, input);
  });

  document.addEventListener('submit', function (event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    form.querySelectorAll('[data-password-toggle]').forEach(function (button) {
      const inputId = button.getAttribute('aria-controls') || '';
      const input = inputId ? document.getElementById(inputId) : null;
      if (input instanceof HTMLInputElement && input.type === 'text') input.type = 'password';
      if (input instanceof HTMLInputElement) syncPasswordToggle(button, input);
    });
  }, true);

  document.addEventListener('submit', function (event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    const isInitiation = form.hasAttribute('data-legal-case-initiation');
    const isReferral = form.hasAttribute('data-legal-referral-confirm');
    if (!isInitiation && !isReferral) return;
    if (form.dataset.legalConfirmSubmitted === '1') {
      event.preventDefault();
      return;
    }
    const contractNumber = form.dataset.contractNumber || 'انتخاب‌شده';
    const message = isInitiation
      ? `پرونده داخلی برای قرارداد ${contractNumber} ایجاد شود؟ این اقدام ثبت رسمی قضایی یا ابلاغ رسمی نیست.`
      : `قرارداد ${contractNumber} به واحد حقوقی ارجاع شود؟ این ثبت ممکن است در محاسبات جریمه حقوقی اثر بگذارد.`;
    if (!window.confirm(message)) {
      event.preventDefault();
      return;
    }
    form.dataset.legalConfirmSubmitted = '1';
    if (event.submitter instanceof HTMLButtonElement) event.submitter.disabled = true;
  }, true);

  const authError = document.querySelector('[data-auth-error]');
  if (authError && typeof authError.focus === 'function') authError.focus();

  const toEnglishDigits = function (value) {
    return String(value ?? '').replace(/[۰-۹٠-٩]/g, function (digit) {
      return '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩'.indexOf(digit) % 10;
    });
  };

  const parseMoney = function (value) {
    return Number(toEnglishDigits(value).replace(/[^\d.]/g, '')) || 0;
  };

  const formatMoney = function (value) {
    return toPersianDigits(Math.ceil(Number(value) || 0).toLocaleString('en-US')) + ' تومان';
  };

  const toPersianDigits = function (value) {
    return toEnglishDigits(value).replace(/\d/g, function (digit) {
      return '۰۱۲۳۴۵۶۷۸۹'[Number(digit)];
    });
  };

  const initPersianDisplayDigits = function () {
    if (document.documentElement.lang !== 'fa') return;
    const excluded = 'script, style, template, code, pre, svg, textarea, option:not([value]), [contenteditable], [data-preserve-digits]';
    const localize = function (node) {
      if (node.nodeType === Node.TEXT_NODE) {
        if (!node.parentElement || node.parentElement.closest(excluded)) return;
        const localized = toPersianDigits(node.data);
        if (localized !== node.data) node.data = localized;
        return;
      }
      if (node.nodeType !== Node.ELEMENT_NODE || node.closest(excluded)) return;
      const walker = document.createTreeWalker(node, NodeFilter.SHOW_TEXT);
      while (walker.nextNode()) localize(walker.currentNode);
    };
    localize(document.body);
    new MutationObserver(function (mutations) {
      mutations.forEach(function (mutation) {
        if (mutation.type === 'characterData') localize(mutation.target);
        else mutation.addedNodes.forEach(localize);
      });
    }).observe(document.body, { childList: true, characterData: true, subtree: true });
  };

  const gregorianToJalali = function (gy, gm, gd) {
    const gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    const gy2 = gm > 2 ? gy + 1 : gy;
    let days = 355666 + (365 * gy) + Math.floor((gy2 + 3) / 4) - Math.floor((gy2 + 99) / 100) + Math.floor((gy2 + 399) / 400) + gd + gdm[gm - 1];
    let jy = -1595 + (33 * Math.floor(days / 12053));
    days %= 12053;
    jy += 4 * Math.floor(days / 1461);
    days %= 1461;
    if (days > 365) {
      jy += Math.floor((days - 1) / 365);
      days = (days - 1) % 365;
    }
    const jm = days < 186 ? 1 + Math.floor(days / 31) : 7 + Math.floor((days - 186) / 30);
    const jd = days < 186 ? 1 + (days % 31) : 1 + ((days - 186) % 30);
    return [jy, jm, jd];
  };

  const jalaliToGregorian = function (jy, jm, jd) {
    jy += 1595;
    let days = -355668 + (365 * jy) + (Math.floor(jy / 33) * 8) + Math.floor(((jy % 33) + 3) / 4) + jd;
    days += jm < 7 ? (jm - 1) * 31 : ((jm - 7) * 30) + 186;
    let gy = 400 * Math.floor(days / 146097);
    days %= 146097;
    if (days > 36524) {
      gy += 100 * Math.floor(--days / 36524);
      days %= 36524;
      if (days >= 365) days++;
    }
    gy += 4 * Math.floor(days / 1461);
    days %= 1461;
    if (days > 365) {
      gy += Math.floor((days - 1) / 365);
      days = (days - 1) % 365;
    }
    let gd = days + 1;
    const leap = (gy % 4 === 0 && gy % 100 !== 0) || (gy % 400 === 0);
    const months = [0, 31, leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    let gm = 0;
    while (gm < 13 && gd > months[gm]) {
      gd -= months[gm];
      gm++;
    }
    return [gy, gm, gd];
  };

  const todayJalali = function () {
    const modal = document.querySelector('[data-jalali-modal]');
    const systemDate = toEnglishDigits(modal ? modal.getAttribute('data-system-date') : '').trim();
    const systemDateParts = systemDate.match(/^(\d{4})-(\d{2})-(\d{2})$/);
    if (systemDateParts) {
      return gregorianToJalali(Number(systemDateParts[1]), Number(systemDateParts[2]), Number(systemDateParts[3]));
    }
    const now = new Date();
    return gregorianToJalali(now.getFullYear(), now.getMonth() + 1, now.getDate());
  };

  const jalaliMonthLength = function (year, month) {
    if (month <= 6) return 31;
    if (month <= 11) return 30;
    const g = jalaliToGregorian(year, 12, 30);
    const j = gregorianToJalali(g[0], g[1], g[2]);
    return j[1] === 12 && j[2] === 30 ? 30 : 29;
  };

  const normalizeJalaliDateInput = function (value) {
    const clean = toEnglishDigits(value).trim();
    const match = clean.match(/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/);
    if (!match) return null;
    const year = Number(match[1]);
    const month = Number(match[2]);
    const day = Number(match[3]);
    let jalali;
    let gregorian;

    if (year > 1600) {
      if (month < 1 || month > 12 || day < 1 || day > 31) return null;
      const date = new Date(year, month - 1, day);
      if (date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day) return null;
      gregorian = [year, month, day];
      jalali = gregorianToJalali(year, month, day);
    } else {
      if (year < 1 || month < 1 || month > 12 || day < 1 || day > jalaliMonthLength(year, month)) return null;
      jalali = [year, month, day];
      gregorian = jalaliToGregorian(year, month, day);
      const roundTrip = gregorianToJalali(gregorian[0], gregorian[1], gregorian[2]);
      if (roundTrip[0] !== year || roundTrip[1] !== month || roundTrip[2] !== day) return null;
    }

    return {
      jalali: jalali,
      iso: String(gregorian[0]).padStart(4, '0') + '-' + String(gregorian[1]).padStart(2, '0') + '-' + String(gregorian[2]).padStart(2, '0')
    };
  };

  const formatJalaliDate = function (year, month, day) {
    return toPersianDigits(String(year).padStart(4, '0') + '/' + String(month).padStart(2, '0') + '/' + String(day).padStart(2, '0'));
  };

  const parseJalaliParts = function (value) {
    const parsed = normalizeJalaliDateInput(value);
    return parsed ? parsed.jalali : todayJalali();
  };

  const showToast = function (message, type) {
    const toast = document.createElement('div');
    toast.className = 'proma-toast ' + (type || '');
    toast.textContent = message;
    document.body.appendChild(toast);
    window.setTimeout(function () { toast.classList.add('show'); }, 20);
    window.setTimeout(function () {
      toast.classList.remove('show');
      window.setTimeout(function () { toast.remove(); }, 220);
    }, 4200);
  };

  // A corrupted extension, a double-bound handler or an aggressive browser retry
  // must not turn one open tab into a burst of requests on a shared host.
  // This queue applies to application fetches only; static assets stay browser-cached.
  const clientRequestBudget = {
    minimumGapMs: 750,
    nextAvailableAt: 0,
    blockedUntil: 0
  };

  const reserveClientRequestSlot = function () {
    const now = Date.now();
    const startsAt = Math.max(now, clientRequestBudget.nextAvailableAt, clientRequestBudget.blockedUntil);
    clientRequestBudget.nextAvailableAt = startsAt + clientRequestBudget.minimumGapMs;
    return new Promise(function (resolve) {
      window.setTimeout(resolve, Math.max(0, startsAt - now));
    });
  };

  const rememberRateLimit = function (response) {
    if (!response || response.status !== 429) return;
    const retryAfter = Math.max(3, Number.parseInt(response.headers.get('Retry-After') || '0', 10) || 0);
    const resumeAt = Date.now() + (retryAfter * 1000);
    clientRequestBudget.blockedUntil = Math.max(clientRequestBudget.blockedUntil, resumeAt);
    clientRequestBudget.nextAvailableAt = Math.max(clientRequestBudget.nextAvailableAt, resumeAt);
  };

  const fetchWithDeadline = function (url, options, timeoutMs) {
    const requestOptions = Object.assign({}, options || {});
    return reserveClientRequestSlot().then(function () {
      if (!window.AbortController) {
        return window.fetch(url, requestOptions).then(function (response) {
          rememberRateLimit(response);
          return response;
        });
      }

      const controller = new AbortController();
      const upstreamSignal = requestOptions.signal;
      const abortFromUpstream = function () { controller.abort(); };
      if (upstreamSignal) {
        if (upstreamSignal.aborted) {
          controller.abort();
        } else {
          upstreamSignal.addEventListener('abort', abortFromUpstream, { once: true });
        }
      }
      requestOptions.signal = controller.signal;
      const timeout = window.setTimeout(function () {
        controller.abort();
      }, Math.max(1000, Number(timeoutMs) || 10000));

      return window.fetch(url, requestOptions).then(function (response) {
        rememberRateLimit(response);
        return response;
      }).finally(function () {
        window.clearTimeout(timeout);
        if (upstreamSignal) upstreamSignal.removeEventListener('abort', abortFromUpstream);
      });
    });
  };

  const createAdaptivePoller = function (task, options) {
    const config = Object.assign({ interval: 60000, maxInterval: 900000, hiddenInterval: 300000, timeout: 10000, leaseKey: '' }, options || {});
    let timer = null;
    let requestTimer = null;
    let controller = null;
    let inFlight = false;
    let stopped = false;
    let timedOut = false;
    let delay = config.interval;
    const leaseStorageKey = config.leaseKey ? 'proma-poller-lease:' + config.leaseKey : '';
    const leaseOwner = Date.now().toString(36) + Math.random().toString(36).slice(2);
    const leaseDuration = Math.max(Number(config.leaseMs) || 0, config.interval * 2, config.timeout + 5000);

    const acquireLease = function () {
      if (!leaseStorageKey || !window.localStorage) return true;
      try {
        const now = Date.now();
        const current = JSON.parse(localStorage.getItem(leaseStorageKey) || 'null');
        if (current && current.owner !== leaseOwner && Number(current.expiresAt || 0) > now) {
          return false;
        }
        localStorage.setItem(leaseStorageKey, JSON.stringify({ owner: leaseOwner, expiresAt: now + leaseDuration }));
        const saved = JSON.parse(localStorage.getItem(leaseStorageKey) || 'null');
        return !!saved && saved.owner === leaseOwner;
      } catch (error) {
        return true;
      }
    };

    const releaseLease = function () {
      if (!leaseStorageKey || !window.localStorage) return;
      try {
        const current = JSON.parse(localStorage.getItem(leaseStorageKey) || 'null');
        if (current && current.owner === leaseOwner) localStorage.removeItem(leaseStorageKey);
      } catch (error) {}
    };

    const schedule = function (nextDelay) {
      if (stopped) return;
      window.clearTimeout(timer);
      timer = window.setTimeout(run, Math.max(0, Number(nextDelay) || 0));
    };

    const run = function () {
      if (stopped || inFlight) return;
      if (document.hidden || navigator.onLine === false) {
        schedule(config.hiddenInterval);
        return;
      }
      if (!acquireLease()) {
        schedule(config.interval + Math.round(Math.random() * 2000));
        return;
      }
      inFlight = true;
      timedOut = false;
      controller = window.AbortController ? new AbortController() : null;
      if (controller) {
        requestTimer = window.setTimeout(function () {
          timedOut = true;
          controller.abort();
        }, Math.max(1000, Number(config.timeout) || 10000));
      }
      Promise.resolve(task(controller ? controller.signal : null)).then(function () {
        delay = config.interval;
      }).catch(function (error) {
        if (timedOut || !error || error.name !== 'AbortError') {
          delay = Math.min(config.maxInterval, Math.max(config.interval, delay * 2));
        }
      }).finally(function () {
        window.clearTimeout(requestTimer);
        inFlight = false;
        controller = null;
        schedule(delay);
      });
    };

    const wake = function () {
      if (!inFlight) schedule(0);
    };
    const stop = function () {
      stopped = true;
      window.clearTimeout(timer);
      window.clearTimeout(requestTimer);
      if (controller) controller.abort();
      releaseLease();
    };
    const onVisibilityChange = function () {
      if (!document.hidden) wake();
    };
    const onStorage = function (event) {
      if (event.key === leaseStorageKey && !event.newValue && !document.hidden) wake();
    };
    document.addEventListener('visibilitychange', onVisibilityChange);
    if (leaseStorageKey) window.addEventListener('storage', onStorage);
    window.addEventListener('pagehide', stop, { once: true });
    schedule(config.interval);
    return { wake: wake, stop: stop };
  };

  const jsonGetCache = new Map();
  const fetchJsonCached = function (url, options, ttl) {
    const requestOptions = Object.assign({}, options || {});
    const cacheTtl = Math.max(0, Number(ttl) || 0);
    const cacheKey = String(url);
    const now = Date.now();
    const cached = jsonGetCache.get(cacheKey);
    if (cached && cached.data !== undefined && cached.expiresAt > now) {
      return Promise.resolve(cached.data);
    }
    if (cached && cached.promise && !requestOptions.signal) return cached.promise;

    const request = fetchWithDeadline(cacheKey, requestOptions, 10000).then(function (response) {
      if (!response.ok) throw new Error('http_' + response.status);
      return response.json();
    }).then(function (json) {
      if (cacheTtl > 0) {
        jsonGetCache.set(cacheKey, { data: json, expiresAt: Date.now() + cacheTtl, promise: null });
        while (jsonGetCache.size > 120) {
          jsonGetCache.delete(jsonGetCache.keys().next().value);
        }
      } else {
        jsonGetCache.delete(cacheKey);
      }
      return json;
    }).catch(function (error) {
      const current = jsonGetCache.get(cacheKey);
      if (current && current.promise === request) jsonGetCache.delete(cacheKey);
      throw error;
    });

    if (!requestOptions.signal && cacheTtl > 0) {
      jsonGetCache.set(cacheKey, { data: undefined, expiresAt: 0, promise: request });
    }
    return request;
  };

  const decodeHtmlEntities = function (value) {
    if (!value || value.indexOf('&') === -1) return value || '';
    const box = document.createElement('textarea');
    let decoded = String(value);
    for (let i = 0; i < 2; i += 1) {
      box.innerHTML = decoded;
      if (box.value === decoded) break;
      decoded = box.value;
    }
    return decoded;
  };

  const initAuthTabs = function () {
    document.querySelectorAll('[data-open-auth]').forEach(function (button) {
      button.addEventListener('click', function () {
        const targetId = button.getAttribute('data-open-auth');
        document.querySelectorAll('[data-open-auth]').forEach(function (item) {
          item.classList.toggle('active', item.getAttribute('data-open-auth') === targetId);
        });
        document.querySelectorAll('.auth-form').forEach(function (form) {
          form.classList.toggle('active', form.id === targetId);
        });
      });
    });
  };

  const initMoneyInputs = function () {
    document.querySelectorAll('[data-money]').forEach(function (input) {
      if (input.dataset.moneyBound === '1') return;
      input.dataset.moneyBound = '1';
      const format = function () {
        const raw = toEnglishDigits(input.value).replace(/[^\d.]/g, '');
        if (raw === '') {
          input.value = '';
          return;
        }
        const parts = raw.split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        input.value = parts.join('.');
      };
      input.addEventListener('input', format);
      format();
    });
  };

  const initModals = function () {
    let lastOpener = null;
    const focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    // Mobile browsers can shift the visual viewport when the virtual
    // keyboard opens. Keep the shared modal inset in sync without inline CSS.
    const syncVisualViewport = function () {
      const viewport = window.visualViewport;
      if (!viewport) return;
      const offset = Math.max(0, Math.round(viewport.offsetTop || 0));
      document.documentElement.style.setProperty('--proma-visual-offset-top', offset + 'px');
      document.documentElement.style.setProperty('--proma-visual-height', Math.max(1, Math.round(viewport.height || window.innerHeight)) + 'px');
    };
    if (window.visualViewport && document.documentElement.dataset.visualViewportBound !== '1') {
      document.documentElement.dataset.visualViewportBound = '1';
      window.visualViewport.addEventListener('resize', syncVisualViewport, { passive: true });
      window.visualViewport.addEventListener('scroll', syncVisualViewport, { passive: true });
      syncVisualViewport();
    }
    Array.from(document.querySelectorAll('.modal')).forEach(function (modal) {
      if (modal.parentElement === document.body) return;
      if (modal.id) {
        Array.from(document.body.children).forEach(function (mounted) {
          if (mounted !== modal && mounted.classList && mounted.classList.contains('modal') && mounted.id === modal.id) {
            mounted.remove();
          }
        });
      }
      document.body.appendChild(modal);
    });
    const openModals = function () {
      return Array.from(document.querySelectorAll('.modal.open'));
    };
    const syncPageState = function () {
      const isOpen = openModals().length > 0;
      document.body.classList.toggle('proma-modal-open', isOpen);
      document.documentElement.classList.toggle('proma-modal-open', isOpen);
    };
    const focusInitial = function (modal) {
      window.requestAnimationFrame(function () {
        const explicit = modal.querySelector('[data-modal-autofocus]');
        const focusable = explicit || modal.querySelector(focusableSelector);
        if (focusable) focusable.focus({ preventScroll: true });
      });
    };
    const showModal = function (modal, opener) {
      if (!modal) return;
      lastOpener = opener || document.activeElement;
      modal.classList.add('open');
      modal.setAttribute('aria-hidden', 'false');
      const body = modal.querySelector('.modal-body');
      if (body) {
        body.scrollTop = 0;
        body.scrollLeft = 0;
      }
      syncPageState();
      modal.dispatchEvent(new CustomEvent('proma:modal-opened'));
      focusInitial(modal);
    };
    const hideModal = function (modal, restoreFocus) {
      if (!modal) return;
      modal.classList.remove('open');
      modal.setAttribute('aria-hidden', 'true');
      syncPageState();
      modal.dispatchEvent(new CustomEvent('proma:modal-closed'));
      if (restoreFocus !== false && !modal.matches('[data-jalali-modal]') && lastOpener && typeof lastOpener.focus === 'function' && document.contains(lastOpener)) {
        lastOpener.focus({ preventScroll: true });
      }
    };
    const closeTopmostModal = function () {
      const opened = openModals();
      const modal = opened[opened.length - 1];
      if (modal && modal.getAttribute('data-modal-static') !== 'true') hideModal(modal);
    };

    if (document.documentElement.dataset.modalDelegatedBound !== '1') {
      document.documentElement.dataset.modalDelegatedBound = '1';
      document.addEventListener('click', function (event) {
        const closeButton = event.target.closest('[data-close-modal]');
        if (closeButton) {
          const modal = closeButton.closest('.modal');
          if (modal) {
            event.preventDefault();
            event.stopPropagation();
            hideModal(modal);
          }
          return;
        }

        const openButton = event.target.closest('[data-open-modal]');
        if (!openButton) return;
        const modalId = openButton.getAttribute('data-open-modal');
        const modal = modalId ? document.getElementById(modalId) : null;
        if (!modal) return;
        event.preventDefault();
        event.stopPropagation();
        showModal(modal, openButton);
      });
    }

    document.querySelectorAll('.modal').forEach(function (modal) {
      if (!modal.hasAttribute('role')) modal.setAttribute('role', 'dialog');
      if (!modal.hasAttribute('tabindex')) modal.setAttribute('tabindex', '-1');
      modal.setAttribute('aria-modal', 'true');
      modal.setAttribute('aria-hidden', modal.classList.contains('open') ? 'false' : 'true');
      const heading = modal.querySelector('.modal-header h1, .modal-header h2, .modal-header h3, .modal-header h4, .modal-header h5, .modal-header h6');
      if (heading) {
        if (!heading.id) heading.id = 'modal-title-' + Math.random().toString(36).slice(2, 10);
        modal.setAttribute('aria-labelledby', heading.id);
      }
      modal.addEventListener('focusin', function (event) {
        if (window.innerWidth > 767 || !event.target.matches('input, select, textarea')) return;
        window.setTimeout(function () {
          event.target.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'smooth' });
        }, 180);
      });
    });
    const calendarModal = document.querySelector('[data-jalali-modal]');
    if (calendarModal && !calendarModal.dataset.modalLifecycleBound) {
      calendarModal.dataset.modalLifecycleBound = '1';
      calendarModal.addEventListener('proma:calendar-visibility', syncPageState);
    }

    document.querySelectorAll('[data-open-modal]').forEach(function (button) {
      if (button.dataset.modalOpenBound === '1') return;
      button.dataset.modalOpenBound = '1';
      button.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();
        const modal = document.getElementById(button.getAttribute('data-open-modal'));
        showModal(modal, button);
      });
    });

    document.querySelectorAll('[data-close-modal]').forEach(function (button) {
      if (button.dataset.modalCloseBound === '1') return;
      button.dataset.modalCloseBound = '1';
      button.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();
        const modal = button.closest('.modal');
        hideModal(modal);
      });
    });

    document.querySelectorAll('.modal').forEach(function (modal) {
      if (modal.dataset.modalBackdropBound === '1') return;
      modal.dataset.modalBackdropBound = '1';
      modal.addEventListener('click', function (event) {
        if (event.target === modal && modal.getAttribute('data-modal-static') !== 'true') hideModal(modal);
      });
    });

    if (document.documentElement.dataset.modalKeyboardBound !== '1') {
      document.documentElement.dataset.modalKeyboardBound = '1';
      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
          closeTopmostModal();
          return;
        }
        if (event.key !== 'Tab') return;
        const opened = openModals();
        const modal = opened[opened.length - 1];
        if (!modal) return;
        const focusable = Array.from(modal.querySelectorAll(focusableSelector)).filter(function (element) {
          return element.offsetParent !== null;
        });
        if (!focusable.length) {
          event.preventDefault();
          modal.focus();
          return;
        }
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
          event.preventDefault();
          first.focus();
        }
      });
    }

    if (document.documentElement.dataset.modalInitialRouteHandled !== '1') {
      document.documentElement.dataset.modalInitialRouteHandled = '1';
      const params = new URLSearchParams(window.location.search);
      const targetId = params.get('open') || (window.location.hash ? window.location.hash.slice(1) : '');
      if (targetId && /^[a-z0-9_-]+$/i.test(targetId)) {
        const targetModal = document.getElementById(targetId);
        if (targetModal && targetModal.classList.contains('modal')) showModal(targetModal, document.activeElement);
      }
    }
    syncPageState();
  };

  const initProfileMenu = function () {
    const trigger = document.querySelector('.proma-profile-trigger');
    if (!trigger || trigger.dataset.profileMenuBound === '1') return;
    const container = trigger.closest('.profile-nav');
    const menu = container ? container.querySelector('.profile-dropdown') : null;
    if (!menu) return;
    trigger.dataset.profileMenuBound = '1';

    const setOpen = function (open) {
      menu.classList.toggle('active', open);
      trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    trigger.addEventListener('click', function (event) {
      event.preventDefault();
      event.stopPropagation();
      setOpen(!menu.classList.contains('active'));
    });
    document.addEventListener('click', function (event) {
      if (!container.contains(event.target)) setOpen(false);
    });
    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Escape' || !menu.classList.contains('active')) return;
      setOpen(false);
      trigger.focus();
    });
  };

  const initFilters = function () {
    document.querySelectorAll('[data-select-filter]').forEach(function (input) {
      if (input.dataset.selectFilterBound === '1') return;
      input.dataset.selectFilterBound = '1';
      input.addEventListener('input', function () {
        const target = document.getElementById(input.getAttribute('data-select-filter'));
        if (!target) return;
        const needle = toEnglishDigits(input.value).toLowerCase();
        Array.from(target.options).forEach(function (option) {
          const haystack = toEnglishDigits(option.textContent).toLowerCase();
          option.hidden = needle && !haystack.includes(needle);
        });
      });
    });

    document.querySelectorAll('[data-exclusive]').forEach(function (group) {
      if (group.dataset.exclusiveBound === '1') return;
      group.dataset.exclusiveBound = '1';
      const boxes = Array.from(group.querySelectorAll('input[type="checkbox"]'));
      boxes.forEach(function (box) {
        box.addEventListener('change', function () {
          if (box.checked) {
            boxes.forEach(function (other) {
              if (other !== box) other.checked = false;
            });
          }
          if (!boxes.some(function (item) { return item.checked; }) && boxes[0]) {
            boxes[0].checked = true;
          }
        });
      });
    });
  };

  const initContactActions = function () {
    const contactModal = document.getElementById('contact-directory');
    const contactTitle = contactModal ? contactModal.querySelector('[data-contact-directory-title]') : null;
    const contactBody = contactModal ? contactModal.querySelector('[data-contact-directory-body]') : null;
    const copyPhone = function (value) {
      const copied = function () { showToast('شماره تماس کپی شد.', 'success'); };
      if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        navigator.clipboard.writeText(value).then(copied).catch(function () { fallbackCopy(value, copied); });
        return;
      }
      fallbackCopy(value, copied);
    };

    document.querySelectorAll('[data-contact-directory]').forEach(function (trigger) {
      if (trigger.dataset.contactDirectoryBound === '1') return;
      trigger.dataset.contactDirectoryBound = '1';
      trigger.addEventListener('click', function () {
        if (!contactModal || !contactBody) return;
        let contacts = [];
        try {
          const parsed = JSON.parse(trigger.getAttribute('data-contact-directory') || '[]');
          contacts = Array.isArray(parsed) ? parsed : [];
        } catch (error) {
          contacts = [];
        }
        contactBody.textContent = '';
        if (contactTitle) contactTitle.textContent = trigger.getAttribute('data-contact-title') || 'فهرست تماس قرارداد';
        if (!contacts.length) {
          const empty = document.createElement('p');
          empty.className = 'proma-contact-directory__empty';
          empty.textContent = 'برای این قرارداد شمارهٔ تماس ثبت نشده است.';
          contactBody.appendChild(empty);
          return;
        }
        contacts.forEach(function (contact) {
          const rawPhone = String(contact && contact.phone || '').trim();
          const dialPhone = toEnglishDigits(rawPhone).replace(/[^\d+]/g, '');
          if (!dialPhone) return;
          const row = document.createElement('article');
          row.className = 'proma-contact-row';
          const identity = document.createElement('div');
          identity.className = 'proma-contact-row__identity';
          const name = document.createElement('strong');
          name.textContent = String(contact.name || 'بدون نام');
          const details = document.createElement('small');
          const relationship = String(contact.relationship || 'تماس');
          details.textContent = relationship + ' · ' + toPersianDigits(rawPhone);
          identity.appendChild(name);
          identity.appendChild(details);
          const actions = document.createElement('div');
          actions.className = 'proma-contact-row__actions';
          const call = document.createElement('a');
          call.className = 'btn small success';
          call.href = 'tel:' + dialPhone;
          call.textContent = 'تماس';
          call.setAttribute('aria-label', 'تماس با ' + String(contact.name || 'مخاطب'));
          const copy = document.createElement('button');
          copy.type = 'button';
          copy.className = 'proma-icon-button secondary';
          copy.setAttribute('aria-label', 'کپی شماره ' + String(contact.name || 'مخاطب'));
          copy.title = 'کپی شماره';
          copy.textContent = '⧉';
          copy.addEventListener('click', function () { copyPhone(rawPhone); });
          actions.appendChild(call);
          actions.appendChild(copy);
          row.appendChild(identity);
          row.appendChild(actions);
          contactBody.appendChild(row);
        });
        if (!contactBody.childElementCount) {
          const empty = document.createElement('p');
          empty.className = 'proma-contact-directory__empty';
          empty.textContent = 'برای این قرارداد شمارهٔ قابل تماس ثبت نشده است.';
          contactBody.appendChild(empty);
        }
      });
    });

    document.querySelectorAll('[data-copy-phone]').forEach(function (button) {
      if (button.dataset.copyPhoneBound === '1') return;
      button.dataset.copyPhoneBound = '1';
      button.addEventListener('click', function () {
        const value = String(button.getAttribute('data-copy-phone') || '').trim();
        if (!value) {
          showToast('شماره قابل کپی نیست.', 'error');
          return;
        }
        copyPhone(value);
      });
    });
  };

  const initCustomer360 = function () {
    document.querySelectorAll('[data-customer-360]').forEach(function (root) {
      if (root.dataset.customer360Bound === '1') return;
      root.dataset.customer360Bound = '1';
      const panel = root.querySelector('[data-customer-tab-panel]');
      const buttons = Array.from(root.querySelectorAll('[data-customer-tab-btn]'));
      if (!panel || !buttons.length) return;
      const loaded = Object.create(null);
      loaded[panel.dataset.activeTab || 'overview'] = panel.innerHTML;
      let sequence = 0;

      const setActive = function (button) {
        buttons.forEach(function (item) {
          const active = item === button;
          item.classList.toggle('is-active', active);
          item.setAttribute('aria-selected', active ? 'true' : 'false');
          item.setAttribute('tabindex', active ? '0' : '-1');
        });
        panel.setAttribute('aria-labelledby', button.id);
      };

      const load = function (button, href, force) {
        const tab = button.dataset.customerTabBtn;
        const requestSequence = ++sequence;
        setActive(button);
        if (typeof loaded[tab] === 'string' && !force) {
          panel.innerHTML = loaded[tab];
          panel.dataset.activeTab = tab;
          return;
        }
        panel.innerHTML = '<div class="proma-customer-360__loading" role="status">در حال بارگذاری…</div>';
        fetch(href || button.dataset.tabUrl, {
          credentials: 'same-origin',
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
          if (response.redirected) {
            window.location.assign(response.url);
            throw new Error('نشست شما پایان یافته است.');
          }
          if (!response.ok) throw new Error('بارگذاری این بخش انجام نشد.');
          return response.text();
        }).then(function (html) {
          if (requestSequence !== sequence) return;
          panel.innerHTML = html;
          panel.dataset.activeTab = tab;
          loaded[tab] = html;
        }).catch(function (error) {
          if (requestSequence === sequence) {
            panel.innerHTML = '<div class="notice warning">' + (error.message || 'بارگذاری این بخش انجام نشد.') + '</div>';
          }
        });
      };

      buttons.forEach(function (button) {
        button.addEventListener('keydown', function (event) {
          const direction = getComputedStyle(root).direction === 'rtl' ? -1 : 1;
          const index = buttons.indexOf(button);
          let next = null;
          if (event.key === 'ArrowRight') next = (index + direction + buttons.length) % buttons.length;
          else if (event.key === 'ArrowLeft') next = (index - direction + buttons.length) % buttons.length;
          else if (event.key === 'Home') next = 0;
          else if (event.key === 'End') next = buttons.length - 1;
          if (next === null) return;
          event.preventDefault();
          buttons[next].focus();
          load(buttons[next]);
        });
      });

      root.addEventListener('click', function (event) {
        const tabButton = event.target.closest('[data-customer-tab-btn]');
        if (tabButton && root.contains(tabButton)) {
          event.preventDefault();
          load(tabButton);
          return;
        }
        const openTabButton = event.target.closest('[data-customer-open-tab]');
        if (openTabButton && root.contains(openTabButton)) {
          event.preventDefault();
          const menu = openTabButton.closest('details');
          if (menu) menu.open = false;
          const target = root.querySelector('[data-customer-tab-btn="' + openTabButton.dataset.customerOpenTab + '"]');
          if (target) {
            load(target);
            target.focus();
            target.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          }
          return;
        }
        const pageLink = event.target.closest('a[data-customer-tab-page]');
        if (!pageLink || !root.contains(pageLink)) return;
        event.preventDefault();
        const active = root.querySelector('[data-customer-tab-btn].is-active');
        if (active) load(active, pageLink.href, true);
      });

      document.addEventListener('click', function (event) {
        root.querySelectorAll('.proma-customer-360__actions details[open]').forEach(function (menu) {
          if (!menu.contains(event.target)) menu.open = false;
        });
      });
      document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        const opened = root.querySelector('.proma-customer-360__actions details[open]');
        if (!opened) return;
        opened.open = false;
        const trigger = opened.querySelector('summary');
        if (trigger) trigger.focus();
      });
    });
  };

  const fallbackCopy = function (value, onSuccess) {
    const input = document.createElement('textarea');
    input.value = value;
    input.setAttribute('readonly', 'readonly');
    input.style.position = 'fixed';
    input.style.opacity = '0';
    document.body.appendChild(input);
    input.select();
    try {
      if (document.execCommand('copy')) onSuccess();
      else showToast('کپی خودکار انجام نشد.', 'error');
    } catch (error) {
      showToast('کپی خودکار انجام نشد.', 'error');
    }
    input.remove();
  };

  const hydrateAjaxContent = function () {
    initMoneyInputs();
    initModals();
    initFilters();
    initCustomerLiveSearch();
    initGuarantorLiveSearch();
    initUserLiveSearch();
    initRepeaters();
    initContractForms();
    initContractNewCustomerPopup();
    initPaymentMethodShells();
    initPaymentPreviews();
    initJalaliDateInputs();
    initCalendarReminderFields();
    initLoadingForms();
    initUpdateUploadFeedback();
    initSubmitGuards();
    initRequiredLabels();
    initCharts();
    initCardLinks();
    initContactActions();
    initCustomer360();
    if (window.feather && typeof window.feather.replace === 'function') {
      window.feather.replace();
    }
  };

  const initXlsxExportLinks = function () {
    if (document.documentElement.dataset.xlsxExportBound === '1') return;
    document.documentElement.dataset.xlsxExportBound = '1';
    document.addEventListener('click', function (event) {
      const link = event.target && event.target.closest ? event.target.closest('a[data-xlsx-export]') : null;
      if (!link) return;
      const target = new URL(link.href, window.location.href);
      const current = new URL(window.location.href);
      current.searchParams.forEach(function (value, key) {
        if (key !== 'route' && key !== 'page' && key !== 'ajax') target.searchParams.set(key, value);
      });
      target.searchParams.delete('page');
      target.searchParams.delete('ajax');
      link.href = target.toString();
    });
  };

  const initAjaxFilters = function () {
    document.querySelectorAll('form[data-ajax-filter]').forEach(function (form) {
      if (form.dataset.ajaxFilterBound === '1') return;
      form.dataset.ajaxFilterBound = '1';
      const targetSelector = form.getAttribute('data-ajax-target');
      const status = form.querySelector('[data-ajax-status]');
      if (status) {
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');
        status.setAttribute('aria-atomic', 'true');
      }
      const delay = parseInt(form.getAttribute('data-ajax-delay') || '1200', 10);
      const liveFilter = form.getAttribute('data-live-filter') === '1';
      let timer = null;
      let controller = null;

      const setStatus = function (message, state) {
        if (!status) return;
        status.textContent = message || '';
        status.classList.toggle('loading', state === 'loading');
        status.classList.toggle('error', state === 'error');
      };

      const buildUrl = function () {
        const url = new URL(form.getAttribute('action') || window.location.href, window.location.href);
        const data = new FormData(form);
        Array.from(url.searchParams.keys()).forEach(function (key) {
          if (key !== 'route') url.searchParams.delete(key);
        });
        data.forEach(function (value, key) {
          if (value !== null && String(value).trim() !== '') {
            url.searchParams.set(key, value);
          } else if (key !== 'route') {
            url.searchParams.delete(key);
          }
        });
        url.searchParams.set('ajax', '1');
        return url;
      };

      const load = function (fallbackToNavigation) {
        const target = targetSelector ? document.querySelector(targetSelector) : null;
        if (!target) return;
        if (controller) controller.abort();
        controller = new AbortController();
        const requestUrl = buildUrl();
        setStatus('در حال جستجو...', 'loading');
        target.classList.add('proma-ajax-loading');
        fetchWithDeadline(requestUrl.toString(), {
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          signal: controller.signal,
          credentials: 'same-origin'
        }, 10000).then(function (response) {
          if (!response.ok) throw new Error('درخواست جستجو ناموفق بود.');
          return response.text();
        }).then(function (html) {
          const doc = new DOMParser().parseFromString(html, 'text/html');
          const next = doc.querySelector(targetSelector);
          if (!next) throw new Error('بخش نتیجه در پاسخ پیدا نشد.');
          target.innerHTML = next.innerHTML;
          initContactActions();
          target.classList.remove('proma-ajax-loading');
          setStatus('نتایج به‌روزرسانی شد.', '');
          const cleanUrl = new URL(requestUrl.toString());
          cleanUrl.searchParams.delete('ajax');
          if (window.history) {
            window.history.replaceState(null, '', cleanUrl.pathname + cleanUrl.search + cleanUrl.hash);
          }
          hydrateAjaxContent();
        }).catch(function (error) {
          if (error.name === 'AbortError') return;
          target.classList.remove('proma-ajax-loading');
          setStatus('خطا در دریافت نتیجه. اتصال یا فیلترها را بررسی کنید.', 'error');
          if (fallbackToNavigation) {
            const cleanUrl = new URL(requestUrl.toString());
            cleanUrl.searchParams.delete('ajax');
            window.location.assign(cleanUrl.pathname + cleanUrl.search + cleanUrl.hash);
            return;
          }
          showToast('جستجو انجام نشد. چند لحظه بعد دوباره تلاش کنید.', 'error');
        });
      };

      const schedule = function () {
        window.clearTimeout(timer);
        timer = window.setTimeout(load, Math.max(150, delay));
      };

      const resetFilterPage = function () {
        if (form.getAttribute('data-filter-reset-page') !== '1') return;
        let pageField = form.querySelector('[data-filter-page], input[name="page"]');
        if (!pageField) {
          pageField = document.createElement('input');
          pageField.type = 'hidden';
          pageField.name = 'page';
          pageField.setAttribute('data-filter-page', '');
          form.appendChild(pageField);
        }
        pageField.value = '1';
      };

      form.addEventListener('submit', function (event) {
        event.preventDefault();
        window.clearTimeout(timer);
        resetFilterPage();
        load(true);
      });
      if (liveFilter) {
        form.querySelectorAll('input, select').forEach(function (field) {
          if (field.type === 'hidden' || field.type === 'file') return;
          field.addEventListener(field.tagName === 'SELECT' ? 'change' : 'input', function () {
            resetFilterPage();
            schedule();
          });
        });
      }
    });
  };

  const initSettingsTabs = function () {
    const activeInput = document.querySelector('[data-settings-active-tab]');
    document.querySelectorAll('[data-settings-tab]').forEach(function (tab) {
      tab.addEventListener('click', function (event) {
        const key = tab.getAttribute('data-settings-tab');
        const panel = document.querySelector('[data-settings-panel="' + key + '"]');
        if (!panel) return;
        event.preventDefault();
        document.querySelectorAll('[data-settings-tab]').forEach(function (item) {
          item.classList.toggle('active', item === tab);
        });
        document.querySelectorAll('[data-settings-panel]').forEach(function (item) {
          item.classList.toggle('active', item === panel);
        });
        if (activeInput) activeInput.value = key;
        if (window.history && tab.href) {
          window.history.replaceState(null, '', tab.href);
        }
      });
    });
  };

  const initCustomerLiveSearch = function () {
    document.querySelectorAll('[data-customer-live-search]').forEach(function (box) {
      if (box.dataset.customerLiveBound === '1') return;
      box.dataset.customerLiveBound = '1';
      const endpoint = box.getAttribute('data-search-url');
      const input = box.querySelector('[data-customer-search-input]');
      const results = box.querySelector('[data-customer-search-results]');
      const form = box.closest('form');
      const select = box.querySelector('[data-customer-select]') || (form ? form.querySelector('[data-customer-select]') : null);
      if (!endpoint || !input || !results || !select) return;
      let timer = null;
      let request = null;
      let highlighted = -1;

      const close = function () {
        results.hidden = true;
        results.innerHTML = '';
        highlighted = -1;
      };

      const choose = function (item) {
        if (select.tagName === 'SELECT') {
          select.innerHTML = '';
          const option = document.createElement('option');
          option.value = String(item.id);
          option.textContent = item.full_name + ' - ' + (item.national_id || '') + ' - ' + (item.mobile || '');
          option.selected = true;
          select.appendChild(option);
        } else {
          select.value = String(item.id);
          select.dataset.customerLabel = item.full_name || '';
          select.dataset.customerName = item.full_name || '';
          select.dataset.customerMobile = item.mobile || '';
          select.dataset.customerNationalId = item.national_id || '';
        }
        select.value = String(item.id);
        select.dispatchEvent(new Event('change', { bubbles: true }));
        input.value = item.full_name || '';
        box.dispatchEvent(new CustomEvent('proma:customer-selected', { bubbles: true, detail: item }));
        close();
      };

      const render = function (items) {
        results.innerHTML = '';
        if (!items.length) {
          const empty = document.createElement('span');
          empty.className = 'proma-live-empty';
          empty.textContent = 'نتیجه‌ای پیدا نشد.';
          results.appendChild(empty);
          results.hidden = false;
          return;
        }
        items.forEach(function (item) {
          const button = document.createElement('button');
          const title = document.createElement('strong');
          const meta = document.createElement('small');
          const badge = document.createElement('em');
          button.type = 'button';
          title.textContent = item.full_name || 'بدون نام';
          meta.textContent = 'موبایل: ' + (item.mobile || '-') + ' | کد ملی: ' + (item.national_id || '-') + ' | شناسه: ' + (item.customer_number || item.id || '-');
          badge.textContent = item.status_label || item.status || '-';
          button.appendChild(title);
          button.appendChild(meta);
          button.appendChild(badge);
          button.addEventListener('click', function () { choose(item); });
          results.appendChild(button);
        });
        results.hidden = false;
        highlighted = -1;
      };

      const setHighlight = function (index) {
        const buttons = Array.from(results.querySelectorAll('button'));
        if (!buttons.length) return;
        highlighted = (index + buttons.length) % buttons.length;
        buttons.forEach(function (button, buttonIndex) {
          button.classList.toggle('is-highlighted', buttonIndex === highlighted);
        });
        buttons[highlighted].scrollIntoView({ block: 'nearest' });
      };

      input.addEventListener('input', function () {
        const query = input.value.trim();
        select.value = '';
        if (select.tagName === 'SELECT') {
          select.innerHTML = '<option value=""></option>';
        } else {
          delete select.dataset.customerLabel;
          delete select.dataset.customerName;
          delete select.dataset.customerMobile;
          delete select.dataset.customerNationalId;
        }
        select.dispatchEvent(new Event('change', { bubbles: true }));
        window.clearTimeout(timer);
        if (toEnglishDigits(query).length < 2) {
          close();
          return;
        }
        timer = window.setTimeout(function () {
          if (request && typeof request.abort === 'function') request.abort();
          request = typeof AbortController !== 'undefined' ? new AbortController() : null;
          const separator = endpoint.indexOf('?') >= 0 ? '&' : '?';
          fetchJsonCached(endpoint + separator + 'q=' + encodeURIComponent(query), request ? { signal: request.signal } : {}, 30000).then(function (json) {
            render(json.ok && Array.isArray(json.items) ? json.items : []);
          }).catch(function (error) {
            if (error && error.name === 'AbortError') return;
            close();
          });
        }, 500);
      });

      input.addEventListener('keydown', function (event) {
        if (results.hidden) return;
        if (event.key === 'ArrowDown') {
          event.preventDefault();
          setHighlight(highlighted + 1);
        } else if (event.key === 'ArrowUp') {
          event.preventDefault();
          setHighlight(highlighted - 1);
        } else if (event.key === 'Enter' && highlighted >= 0) {
          event.preventDefault();
          const button = results.querySelectorAll('button')[highlighted];
          if (button) button.click();
        } else if (event.key === 'Escape') {
          close();
        }
      });

      document.addEventListener('click', function (event) {
        if (!box.contains(event.target)) close();
      });
    });
  };

  const initGuarantorLiveSearch = function () {
    document.querySelectorAll('[data-guarantor-live-search]').forEach(function (box) {
      if (box.dataset.guarantorLiveBound === '1') return;
      box.dataset.guarantorLiveBound = '1';
      const endpoint = box.getAttribute('data-search-url');
      const input = box.querySelector('[data-guarantor-search-input]');
      const results = box.querySelector('[data-guarantor-search-results]');
      const chips = box.querySelector('[data-guarantor-chips]');
      const form = box.closest('form');
      const customerSelect = form ? form.querySelector('[data-customer-select]') : null;
      if (!endpoint || !input || !results || !chips) return;
      let timer = null;
      let request = null;

      const close = function () {
        results.hidden = true;
        results.innerHTML = '';
      };

      const selectedIds = function () {
        return Array.from(chips.querySelectorAll('[data-guarantor-chip]')).map(function (chip) {
          return chip.getAttribute('data-guarantor-id');
        });
      };

      const removeChip = function (chip) {
        if (chip) chip.remove();
      };

      const bindChip = function (chip) {
        const closeButton = chip.querySelector('button');
        if (!closeButton || closeButton.getAttribute('data-bound') === '1') return;
        closeButton.setAttribute('data-bound', '1');
        closeButton.addEventListener('click', function () {
          removeChip(chip);
          input.focus();
        });
      };

      const addChip = function (item) {
        const id = String(item.id || '');
        if (!id) return;
        if (customerSelect && customerSelect.value && String(customerSelect.value) === id) {
          showToast('مشتری اصلی نمی‌تواند ضامن خودش باشد.', 'error');
          return;
        }
        if (selectedIds().includes(id)) {
          showToast('این ضامن قبلاً انتخاب شده است.', 'error');
          return;
        }
        const chip = document.createElement('span');
        const hidden = document.createElement('input');
        const closeButton = document.createElement('button');
        chip.className = 'proma-chip';
        chip.setAttribute('data-guarantor-chip', '1');
        chip.setAttribute('data-guarantor-id', id);
        chip.appendChild(document.createTextNode((item.full_name || 'ضامن') + (item.mobile ? ' - ' + item.mobile : '')));
        hidden.type = 'hidden';
        hidden.name = 'guarantors[]';
        hidden.value = id;
        closeButton.type = 'button';
        closeButton.textContent = '×';
        closeButton.setAttribute('aria-label', 'حذف انتخاب');
        chip.appendChild(hidden);
        chip.appendChild(closeButton);
        chips.appendChild(chip);
        bindChip(chip);
        input.value = '';
        close();
      };

      const renderState = function (message, className) {
        results.innerHTML = '';
        const empty = document.createElement('span');
        empty.className = className || 'proma-live-empty';
        empty.textContent = message;
        results.appendChild(empty);
        results.hidden = false;
      };

      const render = function (items) {
        results.innerHTML = '';
        if (!items.length) {
          renderState('موردی یافت نشد.', 'proma-live-empty');
          return;
        }
        items.forEach(function (item) {
          const button = document.createElement('button');
          const title = document.createElement('strong');
          const meta = document.createElement('small');
          const badge = document.createElement('em');
          button.type = 'button';
          title.textContent = item.full_name || 'بدون نام';
          meta.textContent = 'موبایل: ' + (item.mobile || '-') + ' | کد ملی: ' + (item.national_id || '-') + ' | شماره مشتری: ' + (item.customer_number || item.id || '-');
          badge.textContent = 'ضامن';
          button.appendChild(title);
          button.appendChild(meta);
          button.appendChild(badge);
          button.addEventListener('click', function () { addChip(item); });
          results.appendChild(button);
        });
        results.hidden = false;
      };

      chips.querySelectorAll('[data-guarantor-chip]').forEach(bindChip);
      input.addEventListener('input', function () {
        const query = input.value.trim();
        window.clearTimeout(timer);
        if (toEnglishDigits(query).length < 2) {
          close();
          return;
        }
        renderState('در حال جستجو...', 'proma-live-empty');
        timer = window.setTimeout(function () {
          if (request && typeof request.abort === 'function') request.abort();
          request = typeof AbortController !== 'undefined' ? new AbortController() : null;
          fetchJsonCached(endpoint + '&q=' + encodeURIComponent(query), request ? { signal: request.signal } : {}, 30000).then(function (json) {
            render(json.ok && Array.isArray(json.items) ? json.items : []);
          }).catch(function (error) {
            if (error && error.name === 'AbortError') return;
            renderState('خطا در جستجو. دوباره تلاش کنید.', 'proma-live-empty');
          });
        }, 500);
      });

      document.addEventListener('click', function (event) {
        if (!box.contains(event.target)) close();
      });
    });
  };

  const initUserLiveSearch = function () {
    document.querySelectorAll('[data-user-live-search]').forEach(function (box) {
      if (box.dataset.userLiveBound === '1') return;
      box.dataset.userLiveBound = '1';
      const endpoint = box.getAttribute('data-search-url');
      const input = box.querySelector('[data-user-search-input]');
      const results = box.querySelector('[data-user-search-results]');
      const hidden = box.querySelector('[data-user-id-input]');
      const chipRow = box.querySelector('[data-user-chip]');
      if (!endpoint || !input || !results || !hidden) return;
      let timer = null;
      let request = null;

      const close = function () {
        results.hidden = true;
        results.innerHTML = '';
      };

      const syncChip = function (item) {
        if (!chipRow) return;
        chipRow.innerHTML = '';
        if (!item) return;
        const chip = document.createElement('span');
        const closeButton = document.createElement('button');
        chip.className = 'proma-chip';
        chip.appendChild(document.createTextNode(item.full_name + (item.role_label ? ' - ' + item.role_label : '')));
        closeButton.type = 'button';
        closeButton.textContent = '×';
        closeButton.setAttribute('aria-label', 'حذف انتخاب');
        closeButton.addEventListener('click', function () {
          hidden.value = '';
          input.value = '';
          chipRow.innerHTML = '';
          input.focus();
        });
        chip.appendChild(closeButton);
        chipRow.appendChild(chip);
      };

      const choose = function (item) {
        hidden.value = String(item.id);
        input.value = item.full_name || '';
        syncChip(item);
        close();
      };

      const render = function (items) {
        results.innerHTML = '';
        if (!items.length) {
          const empty = document.createElement('span');
          empty.className = 'proma-live-empty';
          empty.textContent = 'نتیجه‌ای پیدا نشد.';
          results.appendChild(empty);
          results.hidden = false;
          return;
        }
        items.forEach(function (item) {
          const button = document.createElement('button');
          const title = document.createElement('strong');
          const meta = document.createElement('small');
          const badge = document.createElement('em');
          button.type = 'button';
          title.textContent = item.full_name || 'بدون نام';
          meta.textContent = 'موبایل: ' + (item.mobile || '-') + ' | کد ملی: ' + (item.national_id || '-');
          badge.textContent = item.role_label || item.role || '-';
          button.appendChild(title);
          button.appendChild(meta);
          button.appendChild(badge);
          button.addEventListener('click', function () { choose(item); });
          results.appendChild(button);
        });
        results.hidden = false;
      };

      input.addEventListener('input', function () {
        hidden.value = '';
        if (chipRow) chipRow.innerHTML = '';
        const value = input.value.trim();
        window.clearTimeout(timer);
        if (value.length < 2) {
          close();
          return;
        }
        timer = window.setTimeout(function () {
          if (request && typeof request.abort === 'function') request.abort();
          request = typeof AbortController !== 'undefined' ? new AbortController() : null;
          fetchJsonCached(endpoint + '&q=' + encodeURIComponent(value), request ? { signal: request.signal } : {}, 30000).then(function (json) {
            render(json.items || []);
          }).catch(function (error) {
            if (error && error.name === 'AbortError') return;
            render([]);
          });
        }, 500);
      });

      document.addEventListener('click', function (event) {
        if (!box.contains(event.target)) close();
      });
    });
  };

  const initRepeaters = function () {
    document.querySelectorAll('[data-repeater]').forEach(function (repeater) {
      if (repeater.dataset.repeaterBound === '1') return;
      repeater.dataset.repeaterBound = '1';
      const list = repeater.querySelector('[data-repeater-list]');
      const template = repeater.querySelector('[data-repeater-template]');
      const add = repeater.querySelector('[data-repeater-add]');
      if (!list || !template || !add) return;

      const bindRemove = function (row) {
        const remove = row.querySelector('[data-repeater-remove]');
        if (!remove) return;
        remove.addEventListener('click', function () {
          row.remove();
        });
      };

      list.querySelectorAll('[data-repeater-row]').forEach(bindRemove);
      add.addEventListener('click', function () {
        const index = String(Date.now()) + String(Math.floor(Math.random() * 1000));
        const wrapper = document.createElement('div');
        wrapper.innerHTML = template.innerHTML.replace(/__INDEX__/g, index).trim();
        const row = wrapper.firstElementChild;
        if (!row) return;
        bindRemove(row);
        list.appendChild(row);
      });
    });

    document.querySelectorAll('[data-guarantee-type]').forEach(function (select) {
      if (select.dataset.guaranteeTypeBound === '1') return;
      select.dataset.guaranteeTypeBound = '1';
      const section = select.closest('.proma-form-section') || select.closest('form');
      const other = section ? section.querySelector('[data-guarantee-other]') : null;
      const toggle = function () {
        if (other) other.hidden = select.value !== 'سایر';
      };
      select.addEventListener('change', toggle);
      toggle();
    });
  };

  class ContractPreviewController {
    constructor(form, options) {
      this.form = form;
      this.options = options;
      this.timer = null;
      this.request = null;
      this.sequence = 0;
      this.inFlightKey = '';
      this.pendingKey = '';
      this.cache = new Map();
    }

    init() {
      if (this.form.dataset.contractPreviewInitialized === '1') return;
      this.form.dataset.contractPreviewInitialized = '1';
      const onFinanceChange = (event) => {
        const field = event.target;
        if (!field || !this.isFinanceField(field)) return;
        this.schedulePreview();
      };
      this.form.addEventListener('input', onFinanceChange);
      this.form.addEventListener('change', onFinanceChange);
      const modal = this.form.closest('.modal');
      if (modal) {
        modal.addEventListener('proma:modal-opened', () => this.syncLocal());
        modal.addEventListener('proma:modal-closed', () => this.cancel());
      }
      this.syncLocal();
    }

    isFinanceField(field) {
      return field === this.options.principal || field === this.options.downPayment || field === this.options.months || field === this.options.rate || field.name === 'interest_type';
    }

    isActive() {
      if (!this.form.isConnected || this.form.hasAttribute('disabled')) return false;
      const modal = this.form.closest('.modal');
      return modal ? modal.classList.contains('open') : this.form.getClientRects().length > 0;
    }

    payload() {
      const raw = (field) => toEnglishDigits(field ? field.value : '').replace(/[٬،,\s]/g, '').replace(/٫/g, '.');
      const principal = parseMoney(raw(this.options.principal));
      const downPayment = parseMoney(raw(this.options.downPayment));
      const months = Number(raw(this.options.months).replace(/[^\d]/g, '')) || 0;
      const rate = raw(this.options.rate);
      const interestType = this.options.interestType() === 'simple' ? 'simple' : 'compound';
      if (principal <= 0 || downPayment < 0 || downPayment > principal || months < 1 || months > 480 || !/^\d+(?:\.\d{1,4})?$/.test(rate || '0') || Number(rate || 0) > 100) return null;
      return { principal_amount: String(principal), down_payment_amount: String(downPayment), months: String(months), monthly_interest_rate: rate || '0', interest_type: interestType };
    }

    syncLocal() {
      const principal = parseMoney(this.options.principal ? this.options.principal.value : 0);
      const downPayment = parseMoney(this.options.downPayment ? this.options.downPayment.value : 0);
      const financed = Math.max(0, principal - downPayment);
      this.options.render({ principal_amount: formatMoney(principal), down_payment_amount: formatMoney(downPayment), financed_amount: formatMoney(financed), installment_amount: formatMoney(0), total_payable: formatMoney(0) });
      this.options.setError(downPayment > principal ? 'مبلغ پیش‌پرداخت نمی‌تواند بیشتر از مبلغ اصل قرارداد باشد.' : '');
    }

    schedulePreview() {
      const payload = this.payload();
      if (!payload || !this.isActive() || !this.options.endpoint) {
        this.cancel();
        this.syncLocal();
        return;
      }
      const key = JSON.stringify(payload);
      if (key === this.pendingKey || key === this.inFlightKey) return;
      this.cancel();
      this.syncLocal();
      const cached = this.cache.get(key);
      if (cached && cached.expiresAt > Date.now()) {
        this.options.render(cached.formatted);
        return;
      }
      this.pendingKey = key;
      this.timer = window.setTimeout(() => this.requestPreview(key, payload), 250);
    }

    requestPreview(key, payload) {
      this.pendingKey = '';
      if (!this.isActive() || key !== JSON.stringify(this.payload() || {})) return;
      this.cancelRequest();
      const sequence = ++this.sequence;
      this.inFlightKey = key;
      this.request = typeof AbortController !== 'undefined' ? new AbortController() : null;
      const url = new URL(this.options.endpoint, window.location.href);
      Object.keys(payload).forEach((name) => url.searchParams.set(name, payload[name]));
      fetchWithDeadline(url.toString(), this.request ? { signal: this.request.signal, headers: { Accept: 'application/json' } } : { headers: { Accept: 'application/json' } }, 10000)
        .then((response) => response.json())
        .then((json) => {
          if (sequence !== this.sequence || !this.isActive() || key !== JSON.stringify(this.payload())) return;
          if (!json || !json.ok || !json.preview || !json.preview.formatted) {
            this.options.setError(json && json.message ? json.message : 'پیش‌نمایش اقساط در دسترس نیست.');
            return;
          }
          if (this.cache.size >= 32) this.cache.delete(this.cache.keys().next().value);
          this.cache.set(key, { formatted: json.preview.formatted, expiresAt: Date.now() + 60000 });
          this.options.render(json.preview.formatted);
        })
        .catch((error) => {
          if (sequence === this.sequence && this.isActive() && (!error || error.name !== 'AbortError')) {
            this.options.setError('پیش‌نمایش اقساط در دسترس نیست.');
          }
        })
        .finally(() => {
          if (sequence === this.sequence) this.inFlightKey = '';
        });
    }

    cancelRequest() {
      if (this.request && typeof this.request.abort === 'function') this.request.abort();
      this.request = null;
      this.inFlightKey = '';
    }

    cancel() {
      window.clearTimeout(this.timer);
      this.timer = null;
      this.pendingKey = '';
      ++this.sequence;
      this.cancelRequest();
    }
  }

  const initContractForms = function () {
    document.querySelectorAll('[data-contract-form]').forEach(function (form) {
      if (form.dataset.contractFormBound === '1') return;
      form.dataset.contractFormBound = '1';
      const principal = form.querySelector('[name="principal_amount"]');
      const downPayment = form.querySelector('[name="down_payment_amount"]');
      const months = form.querySelector('[name="months"]');
      const rate = form.querySelector('[name="monthly_interest_rate"]');
      const financed = form.querySelector('[data-financed-balance]');
      const error = form.querySelector('[data-contract-error]');
      const customerSelect = form.querySelector('[data-customer-select]');
      const customerChip = form.querySelector('[data-customer-chip]');
      const guarantorSelect = form.querySelector('[data-guarantor-select]');
      const guarantorChips = form.querySelector('[data-guarantor-chips]');
      const newCustomerFields = form.querySelector('[data-new-customer-fields]');
      const newCustomerSummary = form.querySelector('[data-new-customer-summary]');
      const customerCreditSummary = form.querySelector('[data-customer-credit-summary]');
      const customerCreditSummaryText = customerCreditSummary ? customerCreditSummary.querySelector('[data-credit-summary-text]') : null;
      const createCustomerInContract = form.querySelector('[data-create-customer-in-contract]');
      const createCustomerError = form.querySelector('[data-new-customer-create-error]');
      const customerModeTabs = Array.from(form.querySelectorAll('[data-customer-mode-tab]'));
      const customerModePanels = Array.from(form.querySelectorAll('[data-customer-mode-panel]'));
      const identityStatus = form.querySelector('[data-customer-identity-status]');
      const identityEndpoint = form.getAttribute('data-identity-check-url');
      const previewUrl = form.getAttribute('data-preview-url');

      const checkedInterestType = function () {
        const checked = form.querySelector('[name="interest_type"]:checked');
        return checked ? checked.value : 'simple';
      };

      const setText = function (selector, text) {
        const target = form.querySelector(selector);
        if (target) target.textContent = text;
      };
      const setHtml = function (selector, html, fallbackText) {
        const target = form.querySelector(selector);
        if (!target) return;
        if (html) {
          target.innerHTML = html;
        } else {
          target.textContent = fallbackText || '';
        }
      };

      const showError = function (message) {
        if (!error) return;
        error.hidden = !message;
        error.textContent = message || '';
      };

      let creditSummarySequence = 0;
      const refreshCustomerCreditSummary = function () {
        if (!customerCreditSummary || !customerSelect) return;
        const customerId = String(customerSelect.value || '');
        const sequence = ++creditSummarySequence;
        if (!customerId) {
          customerCreditSummary.hidden = true;
          if (customerCreditSummaryText) customerCreditSummaryText.textContent = '';
          return;
        }
        customerCreditSummary.hidden = false;
        if (customerCreditSummaryText) customerCreditSummaryText.textContent = 'در حال دریافت رتبهٔ اعتباری مشتری…';
        const endpoint = (customerCreditSummary.getAttribute('data-summary-url') || '').replace('__ID__', encodeURIComponent(customerId));
        fetch(endpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
          .then(function (response) { return response.json().then(function (json) { return { ok: response.ok, json: json }; }); })
          .then(function (result) {
            if (sequence !== creditSummarySequence) return;
            if (!result.ok || !result.json || !result.json.ok || !result.json.summary) throw new Error((result.json && result.json.message) || 'رتبهٔ اعتباری فعلاً در دسترس نیست.');
            const summary = result.json.summary;
            const riskLabels = { low: 'کم‌ریسک', medium: 'ریسک متوسط', high: 'پرریسک' };
            const recommendation = summary.recommendation || {};
            const recommendationText = recommendation.down_payment_percent ? ' · پیش‌پرداخت پیشنهادی ' + recommendation.down_payment_percent + '٪' : '';
            if (customerCreditSummaryText) customerCreditSummaryText.textContent = 'رتبهٔ اعتباری: Proma Score ' + (summary.score || 0) + ' · ' + (riskLabels[summary.risk_level] || 'نامشخص') + recommendationText + ' (پیشنهادی)';
            customerCreditSummary.classList.remove('warning', 'danger');
            customerCreditSummary.classList.add(summary.risk_level === 'high' ? 'danger' : (summary.risk_level === 'medium' ? 'warning' : 'success'));
          })
          .catch(function (requestError) {
            if (sequence !== creditSummarySequence) return;
            customerCreditSummary.classList.remove('success', 'info');
            customerCreditSummary.classList.add('warning');
            if (customerCreditSummaryText) customerCreditSummaryText.textContent = requestError.message || 'رتبهٔ اعتباری فعلاً در دسترس نیست.';
          });
      };

      const syncCustomerChip = function () {
        if (!customerSelect || !customerChip) return;
        customerChip.innerHTML = '';
        const option = customerSelect.tagName === 'SELECT' ? customerSelect.selectedOptions[0] : null;
        const value = customerSelect.value;
        if (!value) return;
        const label = option ? option.textContent : (customerSelect.dataset.customerLabel || 'مشتری انتخاب‌شده');
        const chip = document.createElement('span');
        const close = document.createElement('button');
        chip.className = 'proma-chip';
        chip.appendChild(document.createTextNode(label));
        close.type = 'button';
        close.textContent = '×';
        close.addEventListener('click', function () {
          customerSelect.value = '';
          if (customerSelect.tagName === 'SELECT') customerSelect.innerHTML = '<option value=""></option>';
          delete customerSelect.dataset.customerLabel;
          delete customerSelect.dataset.customerName;
          delete customerSelect.dataset.customerMobile;
          delete customerSelect.dataset.customerNationalId;
          const liveInput = form.querySelector('[data-customer-search-input]');
          if (liveInput) liveInput.value = '';
          syncCustomerChip();
          syncGuarantorChips();
        });
        chip.appendChild(close);
        customerChip.appendChild(chip);
      };

      const setCustomerMode = function (mode, clearSelection) {
        mode = mode === 'new' ? 'new' : 'existing';
        form.dataset.customerMode = mode;
        customerModeTabs.forEach(function (tab) {
          const active = tab.getAttribute('data-customer-mode-tab') === mode;
          tab.classList.toggle('active', active);
          tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        customerModePanels.forEach(function (panel) {
          panel.hidden = panel.getAttribute('data-customer-mode-panel') !== mode;
        });
        if (newCustomerFields) {
          newCustomerFields.querySelectorAll('[data-new-customer-required]').forEach(function (field) {
            field.required = mode === 'new';
          });
        }
        if (customerSelect) {
          customerSelect.required = mode === 'existing';
          if (mode === 'new' && clearSelection) {
            customerSelect.value = '';
            delete customerSelect.dataset.customerLabel;
            delete customerSelect.dataset.customerName;
            delete customerSelect.dataset.customerMobile;
            delete customerSelect.dataset.customerNationalId;
            const liveInput = form.querySelector('[data-customer-search-input]');
            if (liveInput) liveInput.value = '';
            customerSelect.dispatchEvent(new Event('change', { bubbles: true }));
          }
        }
        if (mode === 'new' && customerCreditSummary && customerCreditSummaryText) {
          customerCreditSummary.hidden = false;
          customerCreditSummary.classList.remove('success', 'warning', 'danger');
          customerCreditSummary.classList.add('info');
          customerCreditSummaryText.textContent = 'مشتری تازه سابقهٔ اعتباری ندارد؛ رتبه پس از ثبت، بر اساس سوابق واقعی ساخته می‌شود.';
        } else if (!customerSelect || !customerSelect.value) {
          if (customerCreditSummary) customerCreditSummary.hidden = true;
        }
      };

      const selectCustomer = function (item) {
        if (!customerSelect || !item || !item.id) return;
        customerSelect.value = String(item.id);
        customerSelect.dataset.customerLabel = item.full_name || '';
        customerSelect.dataset.customerName = item.full_name || '';
        customerSelect.dataset.customerMobile = item.mobile || '';
        customerSelect.dataset.customerNationalId = item.national_id || '';
        const liveInput = form.querySelector('[data-customer-search-input]');
        if (liveInput) liveInput.value = item.full_name || '';
        setCustomerMode('existing', false);
        customerSelect.dispatchEvent(new Event('change', { bubbles: true }));
        syncCustomerChip();
        syncGuarantorChips();
        syncLiveGuarantorChips();
      };

      if (createCustomerInContract) {
        createCustomerInContract.addEventListener('click', function () {
          if (!newCustomerFields || !customerSelect) return;
          const getField = function (name) { return newCustomerFields.querySelector('[name="new_customer_' + name + '"]'); };
          const fullName = getField('full_name');
          const nationalId = getField('national_id');
          const mobile = getField('mobile');
          const message = !fullName || !fullName.value.trim()
            ? 'نام کامل مشتری را وارد کنید.'
            : (!nationalId || !nationalId.value.trim() ? 'کد ملی مشتری را وارد کنید.' : (!mobile || !mobile.value.trim() ? 'شمارهٔ موبایل مشتری را وارد کنید.' : ''));
          if (message) {
            if (createCustomerError) { createCustomerError.textContent = message; createCustomerError.hidden = false; }
            else showToast(message, 'error');
            return;
          }
          const csrf = form.querySelector('[name="_csrf"]');
          const data = new FormData();
          if (csrf) data.append('_csrf', csrf.value);
          ['full_name', 'father_name', 'issued_from', 'national_id', 'mobile', 'secondary_phone', 'address'].forEach(function (name) {
            const field = getField(name);
            data.append(name, field ? field.value.trim() : '');
          });
          data.append('status', 'active');
          const endpoint = createCustomerInContract.getAttribute('data-create-url');
          createCustomerInContract.disabled = true;
          const oldLabel = createCustomerInContract.textContent;
          createCustomerInContract.textContent = 'در حال ثبت مشتری…';
          if (createCustomerError) createCustomerError.hidden = true;
          fetch(endpoint, { method: 'POST', body: data, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (response) { return response.json().then(function (json) { return { ok: response.ok, json: json }; }); })
            .then(function (result) {
              const customer = result.json && result.json.customer;
              if (!result.ok || !result.json || !result.json.ok || !customer || !customer.id) throw new Error((result.json && result.json.message) || 'ثبت مشتری انجام نشد.');
              customerSelect.value = String(customer.id);
              customerSelect.dataset.customerLabel = customer.full_name || '';
              customerSelect.dataset.customerName = customer.full_name || '';
              customerSelect.dataset.customerMobile = customer.mobile || '';
              customerSelect.dataset.customerNationalId = customer.national_id || '';
              const searchInput = form.querySelector('[data-customer-search-input]');
              if (searchInput) searchInput.value = customer.full_name || '';
              setCustomerMode('existing', false);
              if (newCustomerFields) newCustomerFields.querySelectorAll('[name^="new_customer_"]').forEach(function (field) { field.value = ''; });
              customerSelect.dispatchEvent(new Event('change', { bubbles: true }));
              syncCustomerChip();
              syncGuarantorChips();
              syncLiveGuarantorChips();
              showToast('مشتری ثبت شد؛ فرم قرارداد باز است و می‌توانید ادامه دهید.', 'success');
            })
            .catch(function (requestError) {
              if (createCustomerError) { createCustomerError.textContent = requestError.message || 'ثبت مشتری انجام نشد.'; createCustomerError.hidden = false; }
              else showToast(requestError.message || 'ثبت مشتری انجام نشد.', 'error');
            })
            .finally(function () {
              createCustomerInContract.disabled = false;
              createCustomerInContract.textContent = oldLabel;
            });
        });
      }

      const syncGuarantorChips = function () {
        if (!guarantorSelect || !guarantorChips) return;
        guarantorChips.innerHTML = '';
        const customerId = customerSelect ? customerSelect.value : '';
        Array.from(guarantorSelect.selectedOptions).forEach(function (option) {
          if (customerId && option.value === customerId) {
            option.selected = false;
            return;
          }
          const chip = document.createElement('span');
          const close = document.createElement('button');
          chip.className = 'proma-chip';
          chip.appendChild(document.createTextNode(option.textContent));
          close.type = 'button';
          close.textContent = '×';
          close.addEventListener('click', function () {
            option.selected = false;
            syncGuarantorChips();
          });
          chip.appendChild(close);
          guarantorChips.appendChild(chip);
        });
      };

      const syncLiveGuarantorChips = function () {
        if (!guarantorChips || guarantorSelect) return;
        const customerId = customerSelect ? customerSelect.value : '';
        if (!customerId) return;
        guarantorChips.querySelectorAll('[data-guarantor-chip]').forEach(function (chip) {
          if (chip.getAttribute('data-guarantor-id') === String(customerId)) {
            chip.remove();
          }
        });
      };

      const clearNewCustomerDraft = function () {
        if (!newCustomerFields) return;
        newCustomerFields.querySelectorAll('[name^="new_customer_"]').forEach(function (input) {
          input.value = '';
        });
        if (newCustomerSummary) {
          newCustomerSummary.hidden = true;
          newCustomerSummary.innerHTML = '';
        }
      };

      const previewController = new ContractPreviewController(form, {
        endpoint: previewUrl,
        principal: principal,
        downPayment: downPayment,
        months: months,
        rate: rate,
        interestType: checkedInterestType,
        setError: showError,
        render: function (formatted) {
          setText('[data-preview-principal]', formatted.principal_amount);
          setText('[data-preview-down-payment]', formatted.down_payment_amount);
          setText('[data-preview-financed]', formatted.financed_amount);
          setText('[data-preview-installment]', formatted.installment_amount);
          setText('[data-preview-total]', formatted.total_payable);
          if (financed) financed.textContent = formatted.financed_amount;
        }
      });

      customerModeTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
          setCustomerMode(tab.getAttribute('data-customer-mode-tab'), true);
        });
      });

      form.addEventListener('proma:customer-selected', function (event) {
        selectCustomer(event.detail || {});
      });

      let identityTimer = null;
      let identityRequest = null;
      let identitySequence = 0;
      const identityFields = ['national_id', 'mobile', 'email'].map(function (name) {
        return newCustomerFields ? newCustomerFields.querySelector('[data-new-customer-field="' + name + '"]') : null;
      }).filter(Boolean);
      const clearIdentityStatus = function () {
        form.dataset.identityConflict = '0';
        if (!identityStatus) return;
        identityStatus.hidden = true;
        identityStatus.className = 'proma-customer-identity-status';
        identityStatus.innerHTML = '';
      };
      const renderIdentityStatus = function (json) {
        if (!identityStatus) return;
        identityStatus.hidden = false;
        identityStatus.className = 'proma-customer-identity-status ' + (json.conflict ? 'is-warning' : (json.items && json.items.length ? 'is-warning' : 'is-success'));
        identityStatus.innerHTML = '';
        const message = document.createElement('strong');
        message.textContent = json.message || '';
        identityStatus.appendChild(message);
        form.dataset.identityConflict = json.conflict ? '1' : '0';
        if (json.items && json.items.length === 1 && !json.conflict) {
          const item = json.items[0];
          const row = document.createElement('div');
          row.className = 'proma-identity-match';
          const details = document.createElement('span');
          details.textContent = item.full_name + ' · ' + (item.mobile || '-') + ' · ' + (item.national_id || '-');
          const button = document.createElement('button');
          button.type = 'button';
          button.className = 'btn small secondary';
          button.textContent = 'انتخاب همین مشتری';
          button.addEventListener('click', function () { selectCustomer(item); });
          row.appendChild(details);
          row.appendChild(button);
          identityStatus.appendChild(row);
        }
      };
      const checkIdentity = function () {
        if (!identityEndpoint || !newCustomerFields) return;
        const values = {};
        identityFields.forEach(function (field) {
          values[field.getAttribute('data-new-customer-field')] = field.value.trim();
        });
        const national = toEnglishDigits(values.national_id || '').replace(/\D/g, '');
        const mobile = toEnglishDigits(values.mobile || '').replace(/\D/g, '');
        const email = values.email || '';
        if (national.length < 10 && mobile.length < 7 && !email.includes('@')) {
          clearIdentityStatus();
          return;
        }
        const sequence = ++identitySequence;
        if (identityRequest && typeof identityRequest.abort === 'function') identityRequest.abort();
        identityRequest = typeof AbortController !== 'undefined' ? new AbortController() : null;
        const url = new URL(identityEndpoint, window.location.href);
        url.searchParams.set('national_id', national);
        url.searchParams.set('mobile', mobile);
        url.searchParams.set('email', email);
        fetchJsonCached(url.toString(), identityRequest ? { signal: identityRequest.signal } : {}, 10000).then(function (json) {
          if (sequence !== identitySequence) return;
          renderIdentityStatus(json.ok ? json : { conflict: false, items: [], message: 'امکان بررسی اطلاعات مشتری وجود ندارد.' });
        }).catch(function (error) {
          if (error && error.name === 'AbortError') return;
          if (sequence === identitySequence) clearIdentityStatus();
        });
      };
      identityFields.forEach(function (field) {
        field.addEventListener('input', function () {
          window.clearTimeout(identityTimer);
          identityTimer = window.setTimeout(checkIdentity, 650);
        });
      });
      setCustomerMode(form.querySelector('[data-customer-select]') && form.querySelector('[data-customer-select]').value ? 'existing' : 'existing', false);

      previewController.init();
      if (customerSelect) {
        customerSelect.addEventListener('change', function () {
          syncCustomerChip();
          syncGuarantorChips();
          syncLiveGuarantorChips();
          refreshCustomerCreditSummary();
        });
        if (customerSelect.value) refreshCustomerCreditSummary();
      }
      if (guarantorSelect) {
        guarantorSelect.addEventListener('change', syncGuarantorChips);
      }

      form.addEventListener('submit', function (event) {
        const principalValue = parseMoney(principal ? principal.value : 0);
        const downValue = parseMoney(downPayment ? downPayment.value : 0);
        const customerMode = form.dataset.customerMode === 'new' ? 'new' : 'existing';
        const hasCustomer = customerSelect && customerSelect.value;
        const newName = form.querySelector('[name="new_customer_full_name"]');
        if (principalValue <= 0) {
          event.preventDefault();
          showError('مبلغ اصل قرارداد را وارد کنید.');
          return;
        }
        if (downValue > principalValue) {
          event.preventDefault();
          showError('مبلغ پیش‌پرداخت نمی‌تواند بیشتر از مبلغ اصل قرارداد باشد.');
          return;
        }
        if (form.hasAttribute('data-contract-edit')) return;
        if (customerMode === 'new' && form.dataset.identityConflict === '1') {
          event.preventDefault();
          showError('اطلاعات مشتری جدید با سوابق موجود تعارض دارد. مشتری موجود را انتخاب کنید یا اطلاعات را اصلاح کنید.');
          return;
        }
        if (customerMode === 'existing' && !hasCustomer) {
          event.preventDefault();
          showError('یک مشتری موجود را از نتایج جست‌وجو انتخاب کنید.');
          return;
        }
        if (customerMode === 'new' && (!newName || !newName.value.trim())) {
          event.preventDefault();
          showError('مشتری موجود را انتخاب کنید یا اطلاعات مشتری تازه را وارد کنید.');
          return;
        }
        if (customerMode === 'new' && newCustomerFields) {
          const missingIdentity = ['new_customer_national_id', 'new_customer_mobile'].some(function (name) {
            const field = newCustomerFields.querySelector('[name="' + name + '"]');
            return !field || !field.value.trim();
          });
          if (missingIdentity) {
            event.preventDefault();
            showError('کد ملی و شمارهٔ موبایل مشتری جدید را وارد کنید.');
          }
        }
      });

      syncCustomerChip();
      syncGuarantorChips();
      syncLiveGuarantorChips();
    });
  };

  const initContractNewCustomerPopup = function () {
    document.querySelectorAll('[data-contract-customer-popup]').forEach(function (modal) {
      if (modal.dataset.newCustomerPopupBound === '1') return;
      modal.dataset.newCustomerPopupBound = '1';
      const apply = modal.querySelector('[data-apply-new-customer]');
      const draft = modal.querySelector('[data-new-customer-draft]');
      const form = document.getElementById('create-contract-form');
      if (!apply || !draft || !form) return;

      const fieldNames = ['full_name', 'father_name', 'issued_from', 'national_id', 'mobile', 'secondary_phone', 'address'];
      const getDraftValue = function (name) {
        const input = draft.querySelector('[data-new-customer-field="' + name + '"]');
        return input ? input.value.trim() : '';
      };

      apply.addEventListener('click', function () {
        const fullName = getDraftValue('full_name');
        if (!fullName) {
          showToast('نام مشتری تازه را وارد کنید.', 'error');
          return;
        }
        fieldNames.forEach(function (name) {
          const target = form.querySelector('[name="new_customer_' + name + '"]');
          if (target) target.value = getDraftValue(name);
        });
        const customerSelect = form.querySelector('[data-customer-select]');
        if (customerSelect) {
          customerSelect.value = '';
          customerSelect.dispatchEvent(new Event('change', { bubbles: true }));
        }
        const summary = form.querySelector('[data-new-customer-summary]');
        if (summary) {
          summary.hidden = false;
          const mobile = getDraftValue('mobile');
          summary.innerHTML = '';
          const chip = document.createElement('span');
          chip.className = 'proma-chip';
          chip.textContent = 'مشتری تازه: ' + fullName + (mobile ? ' - ' + mobile : '');
          summary.appendChild(chip);
        }
        modal.classList.remove('open');
        showToast('اطلاعات مشتری تازه به فرم قرارداد اضافه شد.', 'success');
      });
    });
  };

  const initPaymentPreviews = function () {
    document.querySelectorAll('[data-payment-preview]').forEach(function (form) {
      if (form.dataset.paymentPreviewBound === '1') return;
      form.dataset.paymentPreviewBound = '1';
      const endpoint = form.getAttribute('data-preview-url');
      const amount = form.querySelector('[name="amount"]');
      const date = form.querySelector('[name="payment_date"]');
      const installment = form.querySelector('[name="installment_id"]');
      const message = form.querySelector('[data-payment-message]');
      if (!endpoint || !amount || !installment) return;
      const setText = function (selector, text) {
        const target = form.querySelector(selector);
        if (target) target.textContent = text;
      };
      let timer = null;
      let request = null;
      let requestKey = '';
      const update = function () {
        window.clearTimeout(timer);
        timer = window.setTimeout(function () {
          const params = new URLSearchParams({
            installment_id: installment.value,
            payment_amount: amount.value,
            payment_date: date ? date.value : ''
          });
          const requestUrl = endpoint + '&' + params.toString();
          if (requestUrl === requestKey) return;
          requestKey = requestUrl;
          if (request && typeof request.abort === 'function') request.abort();
          request = typeof AbortController !== 'undefined' ? new AbortController() : null;
          fetchJsonCached(requestUrl, request ? { signal: request.signal } : {}, 3000).then(function (json) {
            if (!json.ok || !json.preview || !json.preview.formatted) return;
            setText('[data-payment-remaining-before]', json.preview.formatted.remaining_before_payment);
            setHtml('[data-payment-penalty]', json.preview.formatted.calculated_penalty_html, json.preview.formatted.calculated_penalty);
            setText('[data-payment-reward]', json.preview.formatted.calculated_reward);
            setText('[data-payment-payable]', json.preview.formatted.payable_on_payment_date);
            setText('[data-payment-remaining-after]', json.preview.formatted.remaining_after_payment);
            if (message) message.textContent = json.preview.message || '';
          }).catch(function (requestError) {
            if (!requestError || requestError.name !== 'AbortError') requestKey = '';
          });
        }, 600);
      };
      amount.addEventListener('input', update);
      amount.addEventListener('change', update);
      if (date) {
        date.addEventListener('input', update);
        date.addEventListener('change', update);
      }
      const modal = form.closest('.modal');
      if (modal) {
        modal.addEventListener('proma:modal-opened', update);
        if (modal.classList.contains('open')) update();
      } else {
        update();
      }
    });
  };

  const decodeBase64Utf8 = function (value) {
    if (!value) return '';
    try {
      const binary = window.atob(value);
      const bytes = new Uint8Array(binary.length);
      for (let i = 0; i < binary.length; i++) {
        bytes[i] = binary.charCodeAt(i);
      }
      if (window.TextDecoder) {
        return new TextDecoder('utf-8').decode(bytes);
      }
      let fallback = '';
      for (let j = 0; j < bytes.length; j++) {
        fallback += '%' + ('00' + bytes[j].toString(16)).slice(-2);
      }
      return decodeURIComponent(fallback);
    } catch (error) {
      return '';
    }
  };

  const hashString = function (value) {
    let hash = 2166136261;
    for (let i = 0; i < value.length; i++) {
      hash ^= value.charCodeAt(i);
      hash = Math.imul(hash, 16777619);
    }
    return hash >>> 0;
  };

  const createPseudoRandom = function (seed) {
    let state = seed || 1;
    return function () {
      state ^= state << 13;
      state ^= state >>> 17;
      state ^= state << 5;
      return (state >>> 0) / 4294967296;
    };
  };

  const buildPaymentQrMatrix = function (payload) {
    const size = 29;
    const seed = hashString(payload || 'proma-payment');
    const random = createPseudoRandom(seed || 1);
    const matrix = [];
    for (let y = 0; y < size; y++) {
      matrix[y] = [];
      for (let x = 0; x < size; x++) {
        const inFinder = (x < 7 && y < 7) || (x >= size - 7 && y < 7) || (x < 7 && y >= size - 7);
        let dark = false;
        if (inFinder) {
          dark = x === 0 || x === 6 || y === 0 || y === 6 || (x >= 2 && x <= 4 && y >= 2 && y <= 4);
        } else if (x === 6 || y === 6) {
          dark = ((x + y) % 2) === 0;
        } else {
          const charCode = payload ? payload.charCodeAt((x * 7 + y * 13) % payload.length) : 0;
          dark = ((((seed >>> ((x + y) % 24)) & 1) ^ (((charCode + x + y) % 3) === 0 ? 1 : 0) ^ (random() > 0.58 ? 1 : 0)) === 1);
        }
        matrix[y][x] = dark;
      }
    }
    return matrix;
  };

  const renderPaymentQrGrid = function (grid, payload) {
    if (!grid) return;
    const marker = String(hashString(payload || 'proma-payment'));
    if (grid.dataset.qrRendered === marker) return;
    const matrix = buildPaymentQrMatrix(payload || '');
    grid.innerHTML = '';
    matrix.forEach(function (row) {
      row.forEach(function (dark) {
        const cell = document.createElement('span');
        cell.className = dark ? 'is-dark' : 'is-light';
        grid.appendChild(cell);
      });
    });
    grid.dataset.qrRendered = marker;
  };

  const buildPaymentQrDownloadHtml = function (payload) {
    const matrix = buildPaymentQrMatrix(payload || '');
    const rows = matrix.map(function (row) {
      return '<div class="qr-row">' + row.map(function (dark) {
        return '<span class="' + (dark ? 'is-dark' : 'is-light') + '"></span>';
      }).join('') + '</div>';
    }).join('');
    const safePayload = String(payload || '').replace(/[&<>]/g, function (char) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[char] || char);
    });
    return '<!doctype html>' +
      '<html lang="fa" dir="rtl">' +
      '<head>' +
      '<meta charset="utf-8">' +
      '<meta name="viewport" content="width=device-width, initial-scale=1">' +
      '<title>QR پرداخت</title>' +
      '<style>' +
      'body{margin:0;font-family:tahoma,Arial,sans-serif;background:#f4f7fb;color:#0f172a;display:grid;place-items:center;min-height:100vh;padding:24px;box-sizing:border-box}' +
      '.sheet{width:min(100%,520px);background:#fff;border:1px solid rgba(15,23,42,.08);border-radius:24px;box-shadow:0 20px 50px rgba(15,23,42,.08);padding:24px;display:grid;gap:18px}' +
      '.sheet h1{margin:0;font-size:20px}' +
      '.sheet p{margin:0;line-height:1.8;color:#475569;word-break:break-word}' +
      '.qr{display:grid;grid-template-columns:repeat(29,minmax(0,1fr));gap:2px;padding:12px;border-radius:20px;background:#fff;box-shadow:inset 0 0 0 1px rgba(15,23,42,.06)}' +
      '.qr-row{display:contents}' +
      '.qr span{aspect-ratio:1;border-radius:2px;background:rgba(15,23,42,.08)}' +
      '.qr span.is-dark{background:rgba(15,23,42,.92)}' +
      '.meta{padding:14px 16px;border-radius:16px;background:#f8fafc;border:1px solid rgba(15,23,42,.06);font-size:14px;line-height:1.8;word-break:break-word}' +
      '</style>' +
      '</head>' +
      '<body><div class="sheet"><h1>QR پرداخت</h1><div class="qr">' + rows + '</div><p class="meta">' + safePayload + '</p></div></body></html>';
  };

  const hydratePaymentCard = function (card) {
    if (!card || card.dataset.paymentCardReady === '1') return;
    const payload = decodeBase64Utf8(card.getAttribute('data-payment-qr-payload-b64') || '');
    const grid = card.querySelector('[data-payment-qr-grid]');
    if (grid && payload) {
      renderPaymentQrGrid(grid, payload);
    }
    const download = card.querySelector('[data-payment-qr-download]');
    if (download) {
      download.addEventListener('click', function () {
        if (!payload) return;
        const name = card.getAttribute('data-payment-qr-download-name') || 'payment-qr.html';
        const blob = new Blob([buildPaymentQrDownloadHtml(payload)], { type: 'text/html;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = name;
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(function () {
          URL.revokeObjectURL(url);
        }, 0);
        showToast('QR پرداخت دانلود شد.', 'success');
      });
    }
    card.dataset.paymentCardReady = '1';
  };

  const initPaymentMethodShells = function () {
    document.querySelectorAll('[data-payment-method-shell]').forEach(function (shell) {
      if (shell.dataset.paymentMethodBound === '1') return;
      shell.dataset.paymentMethodBound = '1';
      const toggles = Array.from(shell.querySelectorAll('[data-payment-method-toggle]'));
      const panels = Array.from(shell.querySelectorAll('[data-payment-method-panel]'));
      if (!panels.length) return;

      const activate = function (key) {
        const target = shell.querySelector('[data-payment-method-panel="' + key + '"]');
        if (!target) return;
        toggles.forEach(function (button) {
          const active = button.getAttribute('data-payment-method-toggle') === key;
          button.classList.toggle('active', active);
          button.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach(function (panel) {
          const active = panel === target;
          panel.classList.toggle('active', active);
          panel.hidden = !active;
          if (active) {
            panel.querySelectorAll('[data-payment-card]').forEach(hydratePaymentCard);
          }
        });
      };

      toggles.forEach(function (button) {
        button.addEventListener('click', function () {
          activate(button.getAttribute('data-payment-method-toggle'));
        });
      });

      const activeButton = toggles.find(function (button) {
        return button.classList.contains('active');
      }) || toggles[0];
      if (activeButton) {
        activate(activeButton.getAttribute('data-payment-method-toggle'));
      } else {
        panels.forEach(function (panel) {
          panel.hidden = false;
          panel.classList.add('active');
        });
      }
    });
  };

  const initJalaliDateInputs = function () {
    const modal = document.querySelector('[data-jalali-modal]');
    if (!modal || modal.dataset.jalaliInitialized === '1') return;
    modal.dataset.jalaliInitialized = '1';
    const monthNames = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    const weekDays = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه'];
    const grid = modal.querySelector('[data-jalali-grid]');
    const title = modal.querySelector('[data-jalali-title]');
    const yearInput = modal.querySelector('[data-jalali-year]');
    const monthSelect = modal.querySelector('[data-jalali-month]');
    let activeInput = null;
    let activeTrigger = null;
    let ownerDialog = null;
    let view = todayJalali();

    const restoreModalToDocument = function () {
      if (modal.parentElement !== document.body) document.body.appendChild(modal);
      ownerDialog = null;
    };

    modal.addEventListener('proma:modal-closed', function () {
      restoreModalToDocument();
      if (activeTrigger && activeTrigger.isConnected) activeTrigger.focus();
      activeTrigger = null;
      activeInput = null;
    });

    if (monthSelect && !monthSelect.options.length) {
      monthNames.forEach(function (name, index) {
        const option = document.createElement('option');
        option.value = String(index + 1);
        option.textContent = name;
        monthSelect.appendChild(option);
      });
    }

    const render = function () {
      if (!grid || !yearInput || !monthSelect) return;
      const year = Number(view[0]);
      const month = Number(view[1]);
      const days = jalaliMonthLength(year, month);
      const firstGregorian = jalaliToGregorian(year, month, 1);
      const jsDay = new Date(firstGregorian[0], firstGregorian[1] - 1, firstGregorian[2]).getDay();
      const offset = (jsDay + 1) % 7;
      yearInput.value = toPersianDigits(year);
      monthSelect.value = String(month);
      if (title) title.textContent = monthNames[month - 1] + ' ' + toPersianDigits(year);
      grid.innerHTML = '';
      weekDays.forEach(function (dayName) {
        const head = document.createElement('span');
        head.className = 'jalali-weekday';
        head.textContent = dayName;
        grid.appendChild(head);
      });
      for (let i = 0; i < offset; i++) {
        const blank = document.createElement('span');
        blank.className = 'jalali-day muted';
        grid.appendChild(blank);
      }
      for (let day = 1; day <= days; day++) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'jalali-day';
        button.textContent = toPersianDigits(day);
        if (activeInput) {
          const gregorian = jalaliToGregorian(year, month, day);
          const candidateIso = String(gregorian[0]).padStart(4, '0') + '-' + String(gregorian[1]).padStart(2, '0') + '-' + String(gregorian[2]).padStart(2, '0');
          const minimum = activeInput.dataset.jalaliMin || '';
          const maximum = activeInput.dataset.jalaliMax || '';
          if ((minimum && candidateIso < minimum) || (maximum && candidateIso > maximum)) {
            button.disabled = true;
            button.setAttribute('aria-disabled', 'true');
          }
        }
        button.addEventListener('click', function () {
          if (activeInput) {
            activeInput.value = formatJalaliDate(year, month, day);
            activeInput.dispatchEvent(new Event('input', { bubbles: true }));
            activeInput.dispatchEvent(new Event('change', { bubbles: true }));
          }
          modal.classList.remove('open');
          modal.setAttribute('aria-hidden', 'true');
          modal.dispatchEvent(new Event('proma:calendar-visibility'));
          modal.dispatchEvent(new CustomEvent('proma:modal-closed'));
        });
        grid.appendChild(button);
      }
    };

    const openForInput = function (input, trigger) {
      if (input.disabled || input.readOnly) return;
      activeInput = input;
      activeTrigger = trigger;
      ownerDialog = input.closest('dialog[open]');
      if (ownerDialog) ownerDialog.appendChild(modal);
      else restoreModalToDocument();
      view = parseJalaliParts(input.value);
      render();
      modal.classList.add('open');
      modal.setAttribute('aria-hidden', 'false');
      modal.dispatchEvent(new Event('proma:calendar-visibility'));
      const firstDay = grid && grid.querySelector('button:not(:disabled)');
      if (firstDay) firstDay.focus();
    };

    const bindInput = function (input) {
      if (!input || input.dataset.jalaliBound === '1' || input.type === 'hidden') return;
      input.dataset.jalaliBound = '1';
      const nativeDateInput = input.type === 'date';
      let transportInput = null;
      if (nativeDateInput) {
        const originalName = input.getAttribute('name') || '';
        const originalValue = input.value;
        const minimum = input.getAttribute('min') || '';
        const maximum = input.getAttribute('max') || '';
        input.type = 'text';
        input.setAttribute('inputmode', 'numeric');
        input.setAttribute('dir', 'ltr');
        input.setAttribute('placeholder', input.getAttribute('placeholder') || 'سال/ماه/روز');
        input.dataset.jalaliNativeDate = '1';
        if (minimum) input.dataset.jalaliMin = minimum;
        if (maximum) input.dataset.jalaliMax = maximum;
        input.removeAttribute('min');
        input.removeAttribute('max');
        if (originalName && !input.disabled) {
          transportInput = document.createElement('input');
          transportInput.type = 'hidden';
          transportInput.name = originalName;
          transportInput.value = originalValue;
          transportInput.defaultValue = originalValue;
          input.removeAttribute('name');
        }
        const normalizedInitialValue = normalizeJalaliDateInput(originalValue);
        input.value = normalizedInitialValue ? formatJalaliDate(normalizedInitialValue.jalali[0], normalizedInitialValue.jalali[1], normalizedInitialValue.jalali[2]) : '';
        input.defaultValue = input.value;
      }
      input.setAttribute('autocomplete', 'off');
      input.classList.add('proma-date-input');
      const wrapper = document.createElement('span');
      wrapper.className = 'proma-date-input-wrap';
      input.insertAdjacentElement('beforebegin', wrapper);
      wrapper.appendChild(input);
      const syncNativeDate = function () {
        if (!nativeDateInput) return;
        const rawValue = input.value.trim();
        const normalized = normalizeJalaliDateInput(rawValue);
        let error = '';
        if (rawValue && !normalized) error = 'تاریخ را به‌صورت شمسی و معتبر وارد کنید.';
        if (normalized && input.dataset.jalaliMin && normalized.iso < input.dataset.jalaliMin) error = 'تاریخ انتخاب‌شده از حداقل مجاز قدیمی‌تر است.';
        if (normalized && input.dataset.jalaliMax && normalized.iso > input.dataset.jalaliMax) error = 'تاریخ انتخاب‌شده از حداکثر مجاز جدیدتر است.';
        input.setCustomValidity(error);
        if (transportInput) transportInput.value = normalized && !error ? normalized.iso : '';
      };
      if (nativeDateInput) {
        input.addEventListener('input', syncNativeDate);
        input.addEventListener('change', function () {
          const normalized = normalizeJalaliDateInput(input.value);
          if (normalized) input.value = formatJalaliDate(normalized.jalali[0], normalized.jalali[1], normalized.jalali[2]);
          syncNativeDate();
        });
        syncNativeDate();
        if (input.form) input.form.addEventListener('reset', function () {
          setTimeout(syncNativeDate, 0);
        });
      }
      if (!input.readOnly && !input.disabled) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'proma-date-trigger';
        button.setAttribute('title', 'انتخاب تاریخ شمسی');
        button.setAttribute('aria-label', 'انتخاب تاریخ شمسی');
        button.setAttribute('aria-haspopup', 'dialog');
        if (modal.id) button.setAttribute('aria-controls', modal.id);
        button.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></svg>';
        button.addEventListener('click', function () {
          openForInput(input, button);
        });
        wrapper.appendChild(button);
      }
      if (transportInput) wrapper.insertAdjacentElement('afterend', transportInput);
    };

    const dateInputSelector = [
      'input[name="start_date"]',
      'input[name="first_due_date"]',
      'input[name="due_date"]',
      'input[name="payment_date"]',
      'input[name="event_date"]',
      'input[name="custom_reminder_date"]',
      'input[name="next_followup_date"]',
      'input[name="promise_payment_date"]',
      'input[name="action_date"]',
      'input[name="notice_date"]',
      'input[name="court_date"]',
      'input[name="hearing_date"]',
      'input[name="date_from"]',
      'input[name="date_to"]',
      'input[type="date"]',
      'input[data-jalali-input]'
    ].join(',');
    document.querySelectorAll(dateInputSelector).forEach(bindInput);

    if (document.body && window.MutationObserver) {
      const dateInputObserver = new MutationObserver(function (records) {
        records.forEach(function (record) {
          record.addedNodes.forEach(function (node) {
            if (!(node instanceof Element)) return;
            if (node.matches(dateInputSelector)) bindInput(node);
            node.querySelectorAll(dateInputSelector).forEach(bindInput);
          });
        });
      });
      dateInputObserver.observe(document.body, { childList: true, subtree: true });
    }

    modal.querySelectorAll('[data-jalali-prev]').forEach(function (button) {
      button.addEventListener('click', function () {
        view[1] -= 1;
        if (view[1] < 1) {
          view[1] = 12;
          view[0] -= 1;
        }
        render();
      });
    });
    modal.querySelectorAll('[data-jalali-next]').forEach(function (button) {
      button.addEventListener('click', function () {
        view[1] += 1;
        if (view[1] > 12) {
          view[1] = 1;
          view[0] += 1;
        }
        render();
      });
    });
    modal.querySelectorAll('[data-jalali-today]').forEach(function (button) {
      button.addEventListener('click', function () {
        view = todayJalali();
        render();
      });
    });
    if (yearInput) {
      yearInput.addEventListener('change', function () {
        const year = Number(toEnglishDigits(yearInput.value).replace(/[^\d]/g, '')) || view[0];
        view[0] = year;
        render();
      });
    }
    if (monthSelect) {
      monthSelect.addEventListener('change', function () {
        view[1] = Number(monthSelect.value) || view[1];
        render();
      });
    }
  };

  const initCalendarReminderFields = function () {
    document.querySelectorAll('[data-calendar-reminder-type]').forEach(function (select) {
      const form = select.closest('form');
      const custom = form ? form.querySelector('[data-calendar-custom-reminder]') : null;
      const toggle = function () {
        if (custom) custom.hidden = select.value !== 'custom';
      };
      select.addEventListener('change', toggle);
      toggle();
    });
  };

  const initSidebarCollapse = function () {
    const wrapper = document.getElementById('pageWrapper');
    if (!wrapper) return;
    if (wrapper.classList.contains('proma-v2-shell')) return;
    const sidebar = document.querySelector('.sidebar-wrapper');
    const header = document.querySelector('.page-header');
    const syncState = function () {
      if (!sidebar || !header || window.innerWidth < 992) return;
      const collapsed = sidebar.classList.contains('close_icon');
      localStorage.setItem('proma-sidebar-icons', collapsed ? '1' : '0');
      document.querySelectorAll('.toggle-sidebar').forEach(function (button) {
        button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
      });
    };
    if (sidebar && header && window.innerWidth >= 992 && localStorage.getItem('proma-sidebar-icons') === '1') {
      sidebar.classList.add('close_icon');
      header.classList.add('close_icon');
    }
    document.querySelectorAll('.toggle-sidebar').forEach(function (button) {
      button.setAttribute('title', 'باز و بسته کردن منو');
      button.setAttribute('role', 'button');
      button.addEventListener('click', function () {
        if (window.innerWidth < 992) return;
        window.setTimeout(syncState, 20);
      });
    });
    syncState();
  };

  const initLoadingForms = function () {
    document.querySelectorAll('[data-loading-form]').forEach(function (form) {
      if (form.dataset.loadingFormBound === '1') return;
      form.dataset.loadingFormBound = '1';
      form.addEventListener('submit', function (event) {
        const submitter = event.submitter && event.submitter.form === form ? event.submitter : null;
        const associatedButton = Array.from(document.querySelectorAll('button[type="submit"]')).find(function (candidate) {
          return candidate.form === form;
        });
        const button = submitter || associatedButton || form.querySelector('button[type="submit"]');
        if (!button) return;
        button.dataset.originalText = button.textContent;
        button.textContent = button.getAttribute('data-loading-text') || 'در حال پردازش...';
        button.disabled = true;
      });
    });
  };

  const initUpdateUploadFeedback = function () {
    const input = document.querySelector('[data-update-upload-file]');
    const form = document.querySelector('[data-update-upload-form]');
    if (!input || !form || input.dataset.uploadFeedbackBound === '1') return;
    input.dataset.uploadFeedbackBound = '1';
    const feedback = document.querySelector('[data-update-upload-feedback]');
    const maxBytes = Number(input.getAttribute('data-max-bytes') || 0);
    const maxLabel = input.getAttribute('data-max-label') || '';
    const setMessage = function (message, invalid) {
      if (feedback) feedback.textContent = message;
      input.setCustomValidity(invalid ? ('حجم فایل از سقف موثر ' + maxLabel + ' بیشتر است.') : '');
    };
    const validateFile = function () {
      const file = input.files && input.files[0];
      if (!file) {
        setMessage('PHP: upload_max_filesize و post_max_size را بررسی کنید؛ سقف موثر این فرم ' + maxLabel + ' است.', false);
        return true;
      }
      if (file.size > maxBytes) {
        setMessage('حجم فایل انتخاب‌شده (' + (file.size / (1024 * 1024)).toLocaleString('fa-IR', { maximumFractionDigits: 1 }) + ' MB) از سقف موثر ' + maxLabel + ' بیشتر است.', true);
        return false;
      }
      setMessage('فایل «' + file.name + '» آماده ارسال است (' + (file.size / (1024 * 1024)).toLocaleString('fa-IR', { maximumFractionDigits: 1 }) + ' MB).', false);
      return true;
    };
    input.addEventListener('change', validateFile);
    form.addEventListener('submit', function (event) {
      if (!validateFile()) {
        event.preventDefault();
        input.reportValidity();
        return;
      }
      const file = input.files && input.files[0];
      if (file && feedback) {
        feedback.textContent = 'در حال ارسال «' + file.name + '» (' + (file.size / (1024 * 1024)).toLocaleString('fa-IR', { maximumFractionDigits: 1 }) + ' MB)؛ تا نمایش نتیجه صفحه را نبندید.';
      }
    });
  };

  const initRequiredLabels = function (scope) {
    const root = scope && typeof scope.querySelectorAll === 'function' ? scope : document;
    root.querySelectorAll('label').forEach(function (label) {
      const required = label.querySelector('input[required], select[required], textarea[required]');
      if (required) label.classList.add('required-field');
    });

    root.querySelectorAll(
      '.form-grid > label:not(.check):not(.proma-checkbox-field):not(.proma-radio-field):not(.proma-confirm-check):not(.proma-group-check), ' +
      '.proma-form-grid > label:not(.check):not(.proma-checkbox-field):not(.proma-radio-field):not(.proma-confirm-check):not(.proma-group-check), ' +
      '.modal-body.grid > label:not(.check):not(.proma-checkbox-field):not(.proma-radio-field):not(.proma-confirm-check):not(.proma-group-check), ' +
      '.modal-body > label:not(.check):not(.proma-checkbox-field):not(.proma-radio-field):not(.proma-confirm-check):not(.proma-group-check), ' +
      '.install-form > label:not(.check):not(.proma-checkbox-field):not(.proma-radio-field):not(.proma-confirm-check)'
    ).forEach(function (label) {
      if (label.dataset.fieldLabelNormalized === '1') return;

      const directElements = Array.from(label.children);
      const control = directElements.find(function (element) {
        return element.matches('input, select, textarea, .proma-input-group, .input-group, .proma-live-search, .proma-date-control');
      });
      if (!control) return;

      let caption = directElements.find(function (element) {
        return element !== control && element.classList.contains('proma-form-label');
      });
      if (!caption) {
        const leadingTextNodes = [];
        let node = label.firstChild;
        while (node && node !== control) {
          if (node.nodeType === Node.TEXT_NODE) leadingTextNodes.push(node);
          if (node.nodeType === Node.ELEMENT_NODE && String(node.textContent || '').trim() !== '') break;
          node = node.nextSibling;
        }
        const captionText = leadingTextNodes.map(function (textNode) {
          return String(textNode.textContent || '').replace(/\s+/g, ' ').trim();
        }).filter(Boolean).join(' ');
        if (captionText !== '') {
          caption = document.createElement('span');
          caption.className = 'proma-form-label';
          caption.textContent = captionText;
          leadingTextNodes.forEach(function (textNode) { textNode.remove(); });
          label.insertBefore(caption, control);
        }
      }
      label.dataset.fieldLabelNormalized = '1';
    });
  };

  const initSubmitGuards = function () {
    document.querySelectorAll('form[data-disable-on-submit]').forEach(function (form) {
      if (form.dataset.disableSubmitBound === '1') return;
      form.dataset.disableSubmitBound = '1';
      form.addEventListener('submit', function (event) {
        if (form.dataset.submitting === '1') {
          event.preventDefault();
          event.stopImmediatePropagation();
          return;
        }
        form.dataset.submitting = '1';
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (control) {
          const label = control.getAttribute('data-submit-label');
          if (label && control.tagName === 'BUTTON') {
            control.dataset.originalSubmitText = control.textContent;
            control.textContent = label;
          }
          if (!control.disabled) {
            control.dataset.disabledBySubmit = '1';
            control.disabled = true;
          }
          control.setAttribute('aria-busy', 'true');
        });
      });
    });
  };

  const initCheckAll = function () {
    document.querySelectorAll('[data-check-all]').forEach(function (master) {
      if (master.dataset.checkAllBound === '1') return;
      master.dataset.checkAllBound = '1';
      const name = master.getAttribute('data-check-all');
      master.addEventListener('change', function () {
        document.querySelectorAll('[data-check-item="' + name + '"]').forEach(function (item) {
          item.checked = master.checked;
        });
      });
    });
  };

  const initQuickPaymentModal = function () {
    const modal = document.querySelector('[data-quick-payment-modal]');
    if (!modal) return;
    const input = modal.querySelector('[data-quick-payment-search]');
    const status = modal.querySelector('[data-quick-payment-status]');
    const results = modal.querySelector('[data-quick-payment-results]');
    let timer = null;
    let sequence = 0;
    const render = function (contracts) {
      results.replaceChildren();
      if (!contracts.length) {
        status.textContent = 'قسط قابل پرداختی برای این جستجو پیدا نشد.';
        return;
      }
      status.textContent = toPersianDigits(String(contracts.length)) + ' قرارداد پیدا شد.';
      contracts.forEach(function (contract) {
        const section = document.createElement('section');
        section.className = 'proma-quick-payment-contract';
        const heading = document.createElement('h4');
        heading.textContent = (contract.contract_number || 'قرارداد') + ' · ' + (contract.customer_name || 'مشتری') + (contract.mobile ? ' · ' + contract.mobile : '');
        section.appendChild(heading);
        (contract.installments || []).forEach(function (installment) {
          const form = document.createElement('form');
          form.method = 'post';
          form.action = modal.dataset.paymentUrl + encodeURIComponent(String(installment.id));
          form.className = 'proma-quick-payment-row';
          const info = document.createElement('div');
          const label = document.createElement('strong');
          label.textContent = 'قسط ' + toPersianDigits(String(installment.number || '')) + ' · سررسید ' + (installment.due_date || '—');
          const payable = document.createElement('small');
          payable.textContent = 'مبلغ قابل پرداخت: ' + formatMoney(installment.payable || 0);
          info.append(label, payable);
          form.appendChild(info);
          const hidden = function (name, value) {
            const field = document.createElement('input');
            field.type = 'hidden'; field.name = name; field.value = value;
            form.appendChild(field);
          };
          hidden('_csrf', modal.dataset.csrf || '');
          hidden('redirect_to', 'contract');
          hidden('contract_id', String(contract.contract_id));
          hidden('description', 'پرداخت دستی از سربرگ');
          const paid = document.createElement('label');
          paid.className = 'proma-quick-payment-amount';
          paid.textContent = 'مبلغ دریافتی (تومان)';
          const amountInput = document.createElement('input');
          amountInput.type = 'text'; amountInput.name = 'amount'; amountInput.inputMode = 'numeric'; amountInput.required = true;
          amountInput.placeholder = 'مبلغ'; amountInput.setAttribute('data-money', '');
          paid.appendChild(amountInput);
          form.appendChild(paid);
          const uuid = document.createElement('input');
          uuid.type = 'hidden'; uuid.name = 'payment_request_uuid';
          uuid.value = (window.crypto && window.crypto.randomUUID) ? window.crypto.randomUUID() : (Date.now().toString(16) + Math.random().toString(16).slice(2)).padEnd(32, '0').slice(0, 32);
          form.appendChild(uuid);
          const submit = document.createElement('button');
          submit.className = 'btn small success'; submit.type = 'submit'; submit.textContent = 'ثبت پرداخت';
          form.appendChild(submit);
          section.appendChild(form);
        });
        results.appendChild(section);
      });
      initMoneyInputs();
      initSubmitGuards();
    };
    const search = function () {
      const query = input.value.trim();
      const requestId = ++sequence;
      if (query.length < 3) {
        results.replaceChildren();
        status.textContent = 'برای نمایش اقساط، حداقل سه نویسه وارد کنید.';
        return;
      }
      status.textContent = 'در حال جستجو…';
      const endpoint = new URL(modal.dataset.searchUrl, window.location.href);
      endpoint.searchParams.set('q', query);
      fetchWithDeadline(endpoint.toString(), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }, 10000)
        .then(function (response) { if (!response.ok) throw new Error('search'); return response.json(); })
        .then(function (payload) { if (requestId === sequence) render(payload.contracts || []); })
        .catch(function () { if (requestId === sequence) status.textContent = 'جستجو انجام نشد؛ دوباره تلاش کنید.'; });
    };
    input.addEventListener('input', function () { window.clearTimeout(timer); timer = window.setTimeout(search, 350); });
    input.addEventListener('keydown', function (event) { if (event.key === 'Enter') { event.preventDefault(); window.clearTimeout(timer); search(); } });
    modal.addEventListener('proma:modal-opened', function () { window.setTimeout(function () { input.focus(); }, 40); });
  };

  const initAiConnectionTest = function () {
    document.querySelectorAll('[data-ai-test-url]').forEach(function (button) {
      const form = button.closest('form');
      const result = document.querySelector('[data-ai-test-result]');
      button.addEventListener('click', function () {
        if (!form || !result) return;
        const token = form.querySelector('[name="_csrf"]');
        const provider = form.elements.namedItem('ai_provider')?.value || 'openrouter';
        const apiKey = form.elements.namedItem(provider + '_api_key');
        const model = form.elements.namedItem(provider + '_model');
        button.disabled = true;
        const original = button.textContent;
        button.textContent = 'در حال تست...';
        result.className = 'ai-test-result';
        result.textContent = 'در حال بررسی اتصال به سرویس انتخاب‌شده…';
        fetchWithDeadline(button.getAttribute('data-ai-test-url'), {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: new URLSearchParams({
            _csrf: token ? token.value : '',
            ai_provider: provider,
            [provider + '_api_key']: apiKey ? apiKey.value : '',
            [provider + '_model']: model ? model.value : ''
          })
        }, 15000).then(function (response) {
          return response.json();
        }).then(function (json) {
          result.classList.add(json.ok ? 'success' : 'error');
          result.textContent = json.message + (json.details ? ' - ' + json.details : '');
          showToast(json.message, json.ok ? 'success' : 'error');
        }).catch(function () {
          result.classList.add('error');
          result.textContent = 'خطا در ارتباط با OpenRouter';
          showToast('خطا در ارتباط با OpenRouter', 'error');
        }).finally(function () {
          button.disabled = false;
          button.textContent = original;
        });
      });
    });
  };

  const initCharts = function () {
    document.querySelectorAll('[data-chart]').forEach(function (canvas) {
      if (!window.Chart) return;
      const requestedType = canvas.getAttribute('data-chart') || 'line';
      const type = requestedType === 'mini-line' ? 'line' : requestedType;
      const isMini = requestedType === 'mini-line';
      const labels = JSON.parse(canvas.getAttribute('data-labels') || '[]');
      const data = JSON.parse(canvas.getAttribute('data-values') || '[]');
      const colors = JSON.parse(canvas.getAttribute('data-colors') || '[]');
      const title = canvas.getAttribute('data-title') || 'گزارش';
      const palette = colors.length ? colors : ['#7366ff', '#16c7f9', '#54ba4a', '#ffaa05', '#fc4438', '#8b8d98'];
      const isCircle = type === 'doughnut' || type === 'pie';
      new Chart(canvas, {
        type: type,
        data: {
          labels: labels,
          datasets: [{
            label: title,
            data: data,
            borderColor: isCircle ? '#fff' : '#7366ff',
            backgroundColor: isCircle || type === 'bar' ? palette : 'rgba(115, 102, 255, .12)',
            pointBackgroundColor: '#7366ff',
            pointBorderColor: '#fff',
            borderWidth: isMini ? 2 : (isCircle ? 2 : 3),
            borderRadius: type === 'bar' ? 8 : 0,
            fill: type === 'line',
            tension: .35,
            hoverOffset: isCircle ? 8 : 0,
            pointRadius: isMini ? 0 : 3,
            pointHoverRadius: isMini ? 3 : 5
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: isMini ? false : isCircle,
              position: 'bottom',
              labels: { usePointStyle: true, boxWidth: 8, font: { family: 'YekanBakh' } }
            },
            tooltip: {
              rtl: true,
              bodyFont: { family: 'YekanBakh' },
              titleFont: { family: 'YekanBakh' },
              callbacks: {
                label: function (context) {
                  const value = context.parsed && typeof context.parsed === 'object' ? context.parsed.y : context.parsed;
                  return ' ' + context.dataset.label + ': ' + Number(value || 0).toLocaleString('fa-IR');
                }
              }
            }
          },
          cutout: type === 'doughnut' ? '68%' : undefined,
          scales: isCircle ? {} : (isMini ? {
            x: { display: false },
            y: { display: false, beginAtZero: true }
          } : {
            x: { grid: { display: false }, ticks: { font: { family: 'YekanBakh' } } },
            y: {
              beginAtZero: true,
              grid: { color: 'rgba(82, 82, 108, .08)' },
              ticks: {
                font: { family: 'YekanBakh' },
                callback: function (value) { return Number(value).toLocaleString('fa-IR'); }
              }
            }
          })
        }
      });
    });
  };

  const initChat = function () {
    const chatForm = document.querySelector('[data-chat-form]');
    const readForm = document.querySelector('[data-chat-read-form]');
    const history = document.querySelector('[data-chat-history]');
    if (!history || (!chatForm && !readForm)) return;

    const readToken = readForm ? readForm.querySelector('[name="_csrf"]') : null;
    const markReadUrl = readForm ? readForm.getAttribute('action') : '';

    const markRead = function () {
      if (!markReadUrl || !readToken || !readToken.value || document.hidden) return;
      const last = history.querySelector('.message:last-child');
      if (!last) return;
      const data = new FormData(readForm);
      const channelId = readForm.querySelector('[name="channel_id"]');
      if (channelId) data.append('message_id', last.getAttribute('data-id') || '0');
      fetchWithDeadline(markReadUrl, {
        method: 'POST',
        body: data,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      }, 10000).catch(function () {});
    };

    if (history.querySelector('.message')) markRead();
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) markRead();
    });
    if (!chatForm) return;

    const receiver = chatForm.querySelector('[name="receiver_id"]');
    const channel = chatForm.querySelector('[name="channel_id"]');
    const input = chatForm.querySelector('[name="body"]');
    const token = chatForm.querySelector('[name="_csrf"]');
    const endpoint = chatForm.getAttribute('action');
    const fetchUrl = chatForm.getAttribute('data-fetch-url');
    const attachmentTemplate = chatForm.getAttribute('data-attachment-url-template') || '';
    const attachmentInput = chatForm.querySelector('[name="attachment"]');

    const createVerifiedBadge = function (title) {
      const badge = document.createElement('span');
      const icon = document.createElement('i');
      badge.className = 'proma-verified-badge';
      badge.title = title || 'حساب رسمی';
      icon.setAttribute('data-feather', 'check');
      badge.appendChild(icon);
      return badge;
    };

    const formatMessageTime = function (value) {
      const raw = String(value || '').trim();
      if (!raw) return '';
      const parts = raw.split(/\s+/);
      const dateParts = (parts[0] || '').split(/[-/]/).map(function (part) { return Number(part); });
      if (dateParts.length === 3 && dateParts[0] > 1600) {
        const jalali = gregorianToJalali(dateParts[0], dateParts[1], dateParts[2]);
        const timePart = parts[1] ? toPersianDigits(parts[1].slice(0, 5)) : '';
        return formatJalaliDate(jalali[0], jalali[1], jalali[2]) + (timePart ? ' ' + timePart : '');
      }
      return toPersianDigits(raw);
    };

    const addMessage = function (message) {
      const item = document.createElement('div');
      const isSystem = Number(message.is_system || 0) === 1;
      item.className = 'message' + (String(message.sender_id) === chatForm.getAttribute('data-user-id') && !isSystem ? ' mine' : '') + (isSystem ? ' system' : '');
      item.setAttribute('data-id', message.id);
      const body = document.createElement('div');
      const meta = document.createElement('small');
      const name = document.createElement('span');
      const unit = document.createElement('span');
      const time = document.createElement('span');
      body.textContent = message.body || '';
      meta.className = 'message-meta';
      name.className = 'message-meta-name';
      unit.className = 'message-meta-unit';
      time.className = 'message-meta-time';
      name.textContent = message.sender_name || '';
      unit.textContent = message.target_unit || '';
      time.textContent = formatMessageTime(message.created_at);
      meta.appendChild(name);
      if (isSystem) meta.appendChild(createVerifiedBadge('حساب رسمی'));
      if (message.target_unit && !isSystem && message.target_unit !== message.sender_name) meta.appendChild(unit);
      meta.appendChild(time);
      item.appendChild(body);
      item.appendChild(meta);
      if (message.attachment_id) {
        if (message.attachment_path) {
          const link = document.createElement('a');
          const image = document.createElement('img');
          link.className = 'chat-attachment';
          link.href = attachmentTemplate.replace('__ID__', message.attachment_id);
          link.target = '_blank';
          image.src = link.href;
          image.alt = 'پیوست تصویر';
          link.appendChild(image);
          item.insertBefore(link, item.querySelector('small'));
        } else {
          const badge = document.createElement('span');
          badge.className = 'badge muted';
          badge.textContent = 'فایل بررسی و حذف شد';
          item.insertBefore(badge, item.querySelector('small'));
        }
      }
      history.appendChild(item);
      history.querySelectorAll('.empty').forEach(function (empty) { empty.remove(); });
      history.scrollTop = history.scrollHeight;
      if (window.feather && window.feather.replace) window.feather.replace();
    };

    const poll = function (signal) {
      if ((!receiver || !receiver.value) && (!channel || !channel.value)) return Promise.resolve();
      const last = history.querySelector('.message:last-child');
      const after = last ? last.getAttribute('data-id') : 0;
      return fetchWithDeadline(fetchUrl + '&after=' + encodeURIComponent(after), {
        signal: signal || undefined,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      }, 10000).then(function (response) {
        if (!response.ok) throw new Error('chat_poll_http_' + response.status);
        return response.json();
      }).then(function (json) {
        if (json.ok) {
          json.messages.forEach(addMessage);
          if (json.messages.length) markRead();
        }
      });
    };
    const chatLeaseTarget = receiver && receiver.value
      ? 'receiver-' + receiver.value
      : 'channel-' + (channel && channel.value ? channel.value : 'none');
    const chatPoller = createAdaptivePoller(poll, {
      interval: 60000,
      maxInterval: 900000,
      hiddenInterval: 600000,
      timeout: 8000,
      leaseKey: 'chat:' + (document.body.getAttribute('data-user-id') || 'guest') + ':' + chatLeaseTarget,
      leaseMs: 90000
    });

    chatForm.addEventListener('submit', function (event) {
      event.preventDefault();
      const body = input.value.trim();
      const hasAttachment = attachmentInput && attachmentInput.files && attachmentInput.files.length > 0;
      if (!body && !hasAttachment) return;
      const formData = new FormData(chatForm);
      fetchWithDeadline(endpoint, {
        method: 'POST',
        body: formData
      }, 15000).then(function (response) {
        return response.json();
      }).then(function (json) {
        if (json.ok) {
          input.value = '';
          if (attachmentInput) attachmentInput.value = '';
          chatPoller.wake();
        } else if (json.message) {
          showToast(json.message, 'error');
        }
      }).catch(function () {});
    });

    history.scrollTop = history.scrollHeight;
  };

  const initNotificationCenter = function () {
    const center = document.querySelector('[data-notification-center]');
    if (!center || !window.fetch) return;
    const feedUrl = center.getAttribute('data-feed-url');
    const readUrl = center.getAttribute('data-read-url');
    const list = center.querySelector('[data-notification-list]');
    const badge = center.querySelector('[data-notification-badge]');
    const form = center.querySelector('form[action]');
    const userId = document.body.getAttribute('data-user-id') || 'guest';
    const storageKey = 'proma-notification-seen-' + userId;
    const soundEnabled = document.body.getAttribute('data-notification-sound') === '1';
    const volume = Math.max(0, Math.min(1, Number(document.body.getAttribute('data-notification-volume') || 0.45)));
    let latestId = Number(center.getAttribute('data-latest-id') || 0);
    if (!localStorage.getItem(storageKey)) {
      localStorage.setItem(storageKey, String(latestId));
    }

    const playNotificationSound = function () {
      if (!soundEnabled || !window.AudioContext && !window.webkitAudioContext) return;
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      try {
        const ctx = new AudioCtx();
        const gain = ctx.createGain();
        const oscillator = ctx.createOscillator();
        oscillator.type = 'sine';
        oscillator.frequency.value = 740;
        gain.gain.value = volume * 0.08;
        oscillator.connect(gain);
        gain.connect(ctx.destination);
        oscillator.start();
        oscillator.frequency.exponentialRampToValueAtTime(520, ctx.currentTime + 0.16);
        gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.18);
        window.setTimeout(function () {
          oscillator.stop();
          ctx.close();
        }, 220);
      } catch (error) {}
    };

    const itemHtml = function (item) {
      const li = document.createElement('li');
      const tones = {
        payment: 'success',
        payment_receipt: 'warning',
        legal: 'danger',
        chat: 'info',
        calendar: 'primary',
        identity: 'warning'
      };
      li.className = 'proma-dropdown-notification-item proma-dropdown-notification-item--' + (tones[item.type] || 'primary');
      li.setAttribute('data-notification-item', item.id || '');
      const link = document.createElement('a');
      link.href = (center.getAttribute('data-open-url') || '').replace('__ID__', item.id || '') || item.url || './index.php?route=dashboard';
      const time = document.createElement('span');
      time.className = 'proma-notification-time';
      time.textContent = item.relative_time || '';
      const strong = document.createElement('strong');
      strong.textContent = item.title || '';
      const small = document.createElement('small');
      small.textContent = item.body || '';
      link.appendChild(time);
      link.appendChild(strong);
      link.appendChild(small);
      li.appendChild(link);
      return li;
    };

    const render = function (feed) {
      if (!feed) return;
      const unread = Number(feed.unread_count || 0);
      if (badge) {
        badge.hidden = unread <= 0;
        badge.textContent = unread.toLocaleString('fa-IR');
      }
      if (list) {
        list.querySelectorAll('[data-notification-item], [data-notification-empty]').forEach(function (node) {
          node.remove();
        });
        const marker = list.querySelector('[data-notification-actions]') || list.querySelector('li:last-child');
        if (feed.items && feed.items.length) {
          feed.items.forEach(function (item) {
            list.insertBefore(itemHtml(item), marker || null);
          });
        } else {
          const empty = document.createElement('li');
          empty.className = 'proma-notification-empty';
          empty.setAttribute('data-notification-empty', '1');
          const p = document.createElement('p');
          p.textContent = 'اعلان تازه‌ای ندارید.';
          empty.appendChild(p);
          list.insertBefore(empty, marker || null);
        }
      }
      const incomingLatest = Number(feed.latest_id || 0);
      const seen = Number(localStorage.getItem(storageKey) || 0);
      if (incomingLatest > latestId && incomingLatest > seen) {
        playNotificationSound();
        localStorage.setItem(storageKey, String(incomingLatest));
      }
      latestId = Math.max(latestId, incomingLatest);
      center.setAttribute('data-latest-id', String(latestId));
    };

    const fetchFeed = function (signal) {
      if (!feedUrl) return Promise.resolve();
      return fetchWithDeadline(feedUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: signal || undefined }, 8000)
        .then(function (response) {
          if (!response.ok) throw new Error('notification_poll_http_' + response.status);
          return response.json();
        })
        .then(function (json) { if (json.ok) render(json.feed); })
    };

    center.addEventListener('mouseenter', function () {
      localStorage.setItem(storageKey, String(latestId));
    });
    center.addEventListener('click', function () {
      localStorage.setItem(storageKey, String(latestId));
    });
    if (form && readUrl) {
      form.addEventListener('submit', function (event) {
        event.preventDefault();
        const token = form.querySelector('[name="_csrf"]');
        fetchWithDeadline(readUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: new URLSearchParams({ _csrf: token ? token.value : '' })
        }, 10000).then(function (response) {
          return response.json();
        }).then(function (json) {
          if (json.ok) render(json.feed);
        }).catch(function () {
          form.submit();
        });
      });
    }
    createAdaptivePoller(fetchFeed, {
      interval: 180000,
      maxInterval: 1800000,
      hiddenInterval: 900000,
      timeout: 8000,
      leaseKey: 'notifications:' + userId,
      leaseMs: 210000
    });
  };

  const initCopyShortcodes = function () {
    document.querySelectorAll('[data-copy-shortcode]').forEach(function (button) {
      button.addEventListener('click', function () {
        const value = button.getAttribute('data-copy-shortcode') || button.textContent.trim();
        const message = button.getAttribute('data-copy-message') || 'کپی شد.';
        const done = function () {
          showToast(message, 'success');
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(value).then(done).catch(function () {});
        } else {
          const temp = document.createElement('textarea');
          temp.value = value;
          document.body.appendChild(temp);
          temp.select();
          document.execCommand('copy');
          temp.remove();
          done();
        }
      });
    });
  };

  const setQuillHtml = function (quill, html) {
    if (!quill) return;
    const value = String(html || '');
    if (typeof quill.pasteHTML === 'function') {
      quill.pasteHTML(value);
      return;
    }
    if (quill.clipboard && typeof quill.clipboard.convert === 'function' && typeof quill.setContents === 'function') {
      try {
        quill.setContents(quill.clipboard.convert({ html: value, text: '' }), 'silent');
        return;
      } catch (error) {
        quill.setContents(quill.clipboard.convert(value), 'silent');
        return;
      }
    }
    quill.root.innerHTML = value;
    if (typeof quill.update === 'function') quill.update('silent');
  };
  window.PromaQuillHtml = setQuillHtml;

  const initPromaRichEditors = function () {
    if (!window.Quill) return;
    document.querySelectorAll('textarea[data-rich-editor]:not([data-contract-template-editor])').forEach(function (textarea) {
      if (textarea.dataset.richEditorReady === '1') return;
      textarea.dataset.richEditorReady = '1';

      const height = Number(textarea.getAttribute('data-rich-editor-height') || 360);
      const shell = document.createElement('div');
      shell.className = 'proma-rich-editor-shell';
      shell.setAttribute('dir', 'rtl');

      const editor = document.createElement('div');
      editor.className = 'proma-rich-editor';
      editor.style.minHeight = Math.max(220, height) + 'px';
      shell.appendChild(editor);
      textarea.parentNode.insertBefore(shell, textarea);
      textarea.classList.add('proma-rich-source');

      const quill = new window.Quill(editor, {
        theme: 'snow',
        placeholder: textarea.getAttribute('placeholder') || 'متن را وارد کنید...',
        modules: {
          toolbar: [
            [{ header: [1, 2, 3, 4, false] }, { size: ['small', false, 'large'] }],
            ['bold', 'italic', 'underline', 'strike'],
            [{ script: 'sub' }, { script: 'super' }],
            [{ color: [] }, { background: [] }, { align: [] }, { direction: 'rtl' }],
            [{ list: 'ordered' }, { list: 'bullet' }],
            [{ indent: '-1' }, { indent: '+1' }],
            ['blockquote'],
            ['link', 'clean']
          ]
        }
      });
      textarea._promaQuill = quill;

      const initial = decodeHtmlEntities(textarea.value || '');
      if (initial.trim() !== '') {
        if (/<[a-z][\s\S]*>/i.test(initial)) {
          setQuillHtml(quill, initial);
        } else {
          setQuillHtml(quill, initial.replace(/[&<>"']/g, function (char) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[char];
          }).replace(/\r?\n/g, '<br>'));
        }
      }
      quill.root.setAttribute('dir', 'rtl');
      quill.root.classList.add('proma-quill-rtl');
      try {
        quill.format('direction', 'rtl');
        quill.format('align', 'right');
      } catch (error) {}

      const sync = function () {
        if (!textarea.classList.contains('proma-rich-source')) return;
        const html = quill.root.innerHTML.trim();
        textarea.value = html === '<p><br></p>' ? '' : html;
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
      };
      quill.on('text-change', sync);
      const form = textarea.closest('form');
      if (form) {
        form.addEventListener('submit', sync);
      }
    });
  };

  const initSettingResets = function () {
    document.querySelectorAll('[data-reset-setting]').forEach(function (button) {
      if (button.dataset.resetBound === '1') return;
      button.dataset.resetBound = '1';
      button.addEventListener('click', function () {
        const name = button.getAttribute('data-reset-setting') || '';
        const input = name ? document.querySelector('[name="' + name + '"]') : null;
        if (!input) return;
        input.value = button.getAttribute('data-reset-value') || '';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.focus();
      });
    });
  };

  const initCardLinks = function () {
    if (document.documentElement.dataset.cardNavigationBound === '1') return;
    document.documentElement.dataset.cardNavigationBound = '1';
    const interactiveSelector = 'a,button,input,select,textarea,label,[role="button"],[data-stop-card-navigation],[data-open-modal],[data-close-modal],.modal';
    const elementFromEvent = function (event) {
      if (event.target && event.target.nodeType === 1) return event.target;
      return event.target && event.target.parentElement ? event.target.parentElement : null;
    };
    const isInternalInteractive = function (target, card) {
      const control = target.closest(interactiveSelector);
      if (control && card.contains(control)) return true;
      const form = target.closest('form');
      return !!(form && card.contains(form));
    };
    document.addEventListener('click', function (event) {
      if (event.defaultPrevented) return;
      const target = elementFromEvent(event);
      if (!target || typeof target.closest !== 'function') return;
      const card = target.closest('[data-card-href]');
      if (!card || isInternalInteractive(target, card)) return;
      const href = card.getAttribute('data-card-href');
      if (href) window.location.assign(href);
    });
    document.addEventListener('keydown', function (event) {
      if (event.key !== 'Enter' && event.key !== ' ') return;
      const target = elementFromEvent(event);
      if (!target || target !== target.closest('[data-card-href]')) return;
      if (isInternalInteractive(target, target)) return;
      event.preventDefault();
      const href = target.getAttribute('data-card-href');
      if (href) window.location.assign(href);
    });
  };

  const initContractDetailWorkspace = function () {
    document.querySelectorAll('[data-contract-tabs]').forEach(function (workspace, workspaceIndex) {
    if (workspace.dataset.contractTabsBound === '1') return;
    workspace.dataset.contractTabsBound = '1';
    const root = workspace.closest('[data-contract-tabs-root]') || workspace.parentElement;
    const buttons = Array.from(workspace.querySelectorAll('[data-contract-tab-open]'));
    const panels = Array.from(root.querySelectorAll('[data-contract-tab-panel]'));
    const instanceId = workspace.getAttribute('data-tabs-id') || ('contract-main-tabs-' + workspaceIndex);
    workspace.setAttribute('data-tabs-id', instanceId);
    workspace.setAttribute('role', 'tablist');
    buttons.forEach(function (button, index) {
      const name = button.getAttribute('data-contract-tab-open');
      const matchingPanels = panels.filter(function (panel) { return panel.getAttribute('data-contract-tab-panel') === name; });
      button.id = instanceId + '-tab-' + name;
      button.setAttribute('role', 'tab');
      button.setAttribute('tabindex', index === 0 ? '0' : '-1');
      button.setAttribute('aria-controls', matchingPanels.map(function (panel, panelIndex) {
        return panel.id || (panel.id = instanceId + '-panel-' + name + '-' + panelIndex);
      }).join(' '));
    });
    panels.forEach(function (panel) {
      const name = panel.getAttribute('data-contract-tab-panel');
      if (!panel.id) panel.id = instanceId + '-panel-' + name;
      panel.setAttribute('role', 'tabpanel');
      const button = buttons.find(function (item) { return item.getAttribute('data-contract-tab-open') === name; });
      if (button) panel.setAttribute('aria-labelledby', button.id);
    });
    const activate = function (name) {
      const target = String(name || 'summary');
      if (!buttons.some(function (button) { return button.getAttribute('data-contract-tab-open') === target; })) return;
      buttons.forEach(function (button) {
        const active = button.getAttribute('data-contract-tab-open') === target;
        button.classList.toggle('active', active);
        button.setAttribute('aria-selected', active ? 'true' : 'false');
        button.setAttribute('tabindex', active ? '0' : '-1');
      });
      panels.forEach(function (panel) {
        panel.hidden = panel.getAttribute('data-contract-tab-panel') !== target;
      });
      try { window.history.replaceState(null, '', '#contract-' + encodeURIComponent(target)); } catch (error) {}
    };
    buttons.forEach(function (button) {
      button.addEventListener('click', function () { activate(button.getAttribute('data-contract-tab-open')); });
      button.addEventListener('keydown', function (event) {
        if (!['ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        const current = buttons.indexOf(button);
        const next = event.key === 'Home' ? 0 : (event.key === 'End' ? buttons.length - 1 : (current + (event.key === 'ArrowRight' ? 1 : -1) + buttons.length) % buttons.length);
        buttons[next].focus();
        activate(buttons[next].getAttribute('data-contract-tab-open'));
      });
    });
    document.querySelectorAll('[data-contract-tab-link]').forEach(function (link) {
      link.addEventListener('click', function (event) {
        const name = link.getAttribute('data-contract-tab-link');
        if (!buttons.some(function (button) { return button.getAttribute('data-contract-tab-open') === name; })) return;
        event.preventDefault();
        activate(name);
        const panel = panels.find(function (item) { return item.getAttribute('data-contract-tab-panel') === name; });
        if (panel) {
          if (link.hasAttribute('data-start-custom-installment')) {
            const form = panel.querySelector('[data-contract-amendment-form]');
            const details = form && form.closest('details');
            if (details) details.open = true;
            const add = form && form.querySelector('[data-add-amendment-row]');
            if (add) {
              const rows = form.querySelector('[data-amendment-schedule-rows]');
              const emptyDate = rows.querySelector('input[type="hidden"][value="0"]')?.closest('tr')?.querySelector('input[type="date"], .proma-date-input');
              if (!emptyDate) {
                add.click();
                const count = form.elements.namedItem('terms[months]');
                if (count && Number(count.value) < Number(count.max)) count.stepUp();
              }
              (emptyDate || rows.lastElementChild?.querySelector('input[type="date"], .proma-date-input'))?.focus({ preventScroll: true });
            }
          }
          panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    });
    const hash = (window.location.hash || '').replace(/^#contract-/, '');
    activate(buttons.some(function (button) { return button.getAttribute('data-contract-tab-open') === hash; }) ? hash : 'summary');
    window.addEventListener('hashchange', function () {
      const requested = (window.location.hash || '').replace(/^#contract-/, '');
      activate(requested);
    });
    });
  };

  const initContractSettlement = function () {
    document.querySelectorAll('[data-contract-settlement-form]').forEach(function (form) {
      if (form.dataset.settlementBound === '1') return;
      form.dataset.settlementBound = '1';
      const quoteInput = form.querySelector('[data-contract-settlement-quote]');
      const amountInput = form.querySelector('[data-contract-settlement-amount]');
      const submit = form.querySelector('[data-contract-settlement-submit]');
      form.addEventListener('submit', function (event) {
        if (form.dataset.quoteSubmitting === '1') return;
        event.preventDefault();
        const ids = Array.prototype.map.call(form.querySelectorAll('input[name="installment_ids[]"]'), function (input) { return input.value; });
        if (!ids.length) return;
        if (submit) { submit.disabled = true; submit.textContent = 'در حال محاسبه مبلغ قطعی...'; }
        const query = ids.map(function (id) { return 'installment_ids[]=' + encodeURIComponent(id); }).join('&');
        fetchWithDeadline(form.getAttribute('data-quote-url') + '&scope=contract&' + query, { credentials: 'same-origin' }, 10000)
          .then(function (response) { return response.json(); })
          .then(function (data) {
            if (!data.ok || !data.quote || !data.quote.quote_uuid) throw new Error(data.message || 'محاسبه مبلغ قطعی انجام نشد.');
            quoteInput.value = data.quote.quote_uuid;
            amountInput.value = String(data.quote.full_settlement_total || data.quote.final_payable || 0);
            form.dataset.quoteSubmitting = '1';
            form.submit();
          })
          .catch(function (error) {
            form.dataset.quoteSubmitting = '';
            if (submit) { submit.disabled = false; submit.textContent = error.message || 'تلاش دوباره برای تسویه کامل'; }
          });
      });
    });
  };

  const initContractAmendmentWorkspace = function () {
    document.querySelectorAll('[data-contract-amendment-form]').forEach(function (form) {
      if (form.dataset.amendmentBound === '1') return;
      form.dataset.amendmentBound = '1';
      const rows = form.querySelector('[data-amendment-schedule-rows]');
      const fingerprint = form.querySelector('[data-amendment-preview-fingerprint]');
      const previewButton = form.querySelector('[data-preview-amendment]');
      const submitButton = form.querySelector('[data-submit-amendment]');
      const output = form.querySelector('[data-amendment-preview-output]');
      const addButton = form.querySelector('[data-add-amendment-row]');
      if (!rows || !fingerprint || !previewButton || !submitButton || !output || !addButton) return;
      let nextRow = Number(form.dataset.nextRow || 0);
      const clearPreview = function () {
        fingerprint.value = '';
        submitButton.disabled = true;
        output.textContent = 'مقادیر تغییر کرده‌اند؛ پیش‌نمایش را دوباره اجرا کنید.';
        output.className = 'notice mt-3';
      };
      form.addEventListener('input', function (event) {
        if (!event.target.matches('[data-preview-amendment]')) clearPreview();
      });
      form.addEventListener('change', clearPreview);
      rows.addEventListener('click', function (event) {
        const remove = event.target.closest('[data-remove-amendment-row]');
        if (!remove) return;
        const row = remove.closest('[data-amendment-row]');
        if (row && row.dataset.protected !== '1') { row.remove(); clearPreview(); }
      });
      addButton.addEventListener('click', function () {
        const tr = document.createElement('tr');
        tr.dataset.amendmentRow = '';
        tr.dataset.protected = '0';
        tr.innerHTML = '<td>قسط جدید<input type="hidden" name="schedule[' + nextRow + '][installment_id]" value="0"></td>' +
          '<td><input type="date" name="schedule[' + nextRow + '][due_date]" required></td>' +
          '<td><input type="number" name="schedule[' + nextRow + '][base_amount]" min="1" step="1" required></td>' +
          '<td><label><input type="checkbox" name="schedule[' + nextRow + '][early_reward_enabled]" value="1"> پاداش تسویه زودهنگام</label></td><td><button class="btn small danger" type="button" data-remove-amendment-row>حذف</button></td>';
        nextRow += 1;
        rows.appendChild(tr);
        clearPreview();
      });
      previewButton.addEventListener('click', async function () {
        previewButton.disabled = true;
        submitButton.disabled = true;
        output.textContent = 'در حال محاسبه پیش‌نمایش فقط‌خواندنی…';
        try {
          const response = await fetchWithDeadline(form.dataset.previewUrl, {
            method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'Accept': 'application/json' }
          }, 12000);
          const result = await response.json();
          if (!response.ok || !result.ok) throw new Error(result.message || 'پیش‌نمایش انجام نشد.');
          const preview = result.preview;
          const impact = preview.impact;
          const number = new Intl.NumberFormat('fa-IR');
          fingerprint.value = preview.base_fingerprint;
          output.textContent = 'قبل: ' + number.format(impact.current_future_total) + ' تومان · بعد: ' + number.format(impact.proposed_future_total) + ' تومان · اختلاف: ' + number.format(impact.future_total_delta) + ' تومان · نسخه پایه: ' + (preview.base_version_number || 'Legacy Baseline') + ' · فرمول سود مجدداً محاسبه نشده است.';
          output.className = 'notice warning mt-3';
          submitButton.disabled = false;
        } catch (error) {
          fingerprint.value = '';
          output.textContent = error.message || 'پیش‌نمایش انجام نشد.';
          output.className = 'notice error mt-3';
        } finally {
          previewButton.disabled = false;
        }
      });
    });
  };

  document.addEventListener('error', function (event) {
    const image = event.target;
    if (!image || !image.matches || !image.matches('[data-avatar-image]')) return;
    image.parentElement.classList.add('avatar-image-fallback');
  }, true);

  const initTour = function () {
    const tour = document.querySelector('[data-tour]');
    if (!tour || !window.localStorage) return;
    const route = String(new URL(window.location.href).searchParams.get('route') || 'dashboard').replace(/^\/+|\/+$/g, '');
    // The onboarding dialog introduces the dashboard. Showing it above a
    // payment, filter or form page blocks the very task the user came to do.
    if (route !== 'dashboard') return;
    const userId = document.body.getAttribute('data-user-id') || 'guest';
    const key = 'proma-tour-seen-' + userId;
    if (localStorage.getItem(key) === '1') return;

    const steps = [
      { title: 'داشبورد', body: 'نمای سریع وضعیت قراردادها، سررسیدها و پرداخت‌ها را اینجا می‌بینید.' },
      { title: 'منوی سامانه', body: 'از منوی کناری بین قراردادها، اقساط، چت و گزارش‌ها جابه‌جا شوید.' },
      { title: 'جستجو و فیلتر', body: 'در صفحه‌های اصلی از فیلترها برای پیدا کردن مشتری، قرارداد یا پرداخت استفاده کنید.' },
      { title: 'گفت‌وگو', body: 'برای ارتباط با واحدهای داخلی یا کاربران مجاز از بخش گفت‌وگو استفاده کنید.' }
    ];
    let index = 0;
    const step = tour.querySelector('[data-tour-step]');
    const title = tour.querySelector('[data-tour-title]');
    const body = tour.querySelector('[data-tour-body]');
    const next = tour.querySelector('[data-tour-next]');
    const skip = tour.querySelector('[data-tour-skip]');

    const render = function () {
      step.textContent = (index + 1).toLocaleString('fa-IR') + ' از ' + steps.length.toLocaleString('fa-IR');
      title.textContent = steps[index].title;
      body.textContent = steps[index].body;
      next.textContent = index === steps.length - 1 ? 'پایان' : 'بعدی';
    };
    const close = function () {
      localStorage.setItem(key, '1');
      tour.hidden = true;
    };

    next.addEventListener('click', function () {
      if (index >= steps.length - 1) {
        close();
        return;
      }
      index += 1;
      render();
    });
    skip.addEventListener('click', close);
    render();
    tour.hidden = false;
  };

  const initLazyContractConfirmations = function () {
    const createSummaryItem = function (label, value) {
      const item = document.createElement('span');
      const small = document.createElement('small');
      const strong = document.createElement('strong');
      small.textContent = label;
      strong.textContent = value;
      item.appendChild(small);
      item.appendChild(strong);
      return item;
    };
    const money = function (value) {
      const number = Number(value || 0);
      return formatMoney(number);
    };
    const requestJson = function (url) {
      return fetchWithDeadline(url, {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      }, 10000).then(function (response) {
        return response.json().catch(function () { return {}; }).then(function (payload) {
          if (!response.ok || !payload.ok) throw new Error(payload.message || 'دریافت اطلاعات انجام نشد.');
          return payload;
        });
      });
    };

    document.querySelectorAll('[data-contract-cancel-summary]').forEach(function (modal) {
      if (modal.dataset.cancelSummaryBound === '1') return;
      modal.dataset.cancelSummaryBound = '1';
      modal.addEventListener('proma:modal-opened', function () {
        if (modal.dataset.cancelSummaryState === 'loaded' || modal.dataset.cancelSummaryState === 'loading') return;
        const url = modal.getAttribute('data-summary-url');
        const content = modal.querySelector('[data-cancel-summary-content]');
        if (!url || !content) return;
        modal.dataset.cancelSummaryState = 'loading';
        requestJson(url).then(function (payload) {
          const summary = payload.summary || {};
          const loading = content.querySelector('[data-cancel-summary-loading]');
          if (loading && loading.parentElement) loading.parentElement.remove();
          [
            ['اقساط فعال', toPersianDigits(summary.active_installments || 0)],
            ['اقساط معوق', toPersianDigits(summary.overdue_installments || 0)],
            ['مانده فعال', money(summary.outstanding_amount)],
            ['پرداخت ثبت‌شده', money(summary.confirmed_payment_amount)],
            ['تعداد پرداخت', toPersianDigits(summary.confirmed_payment_count || 0)],
            ['سند قرارداد', toPersianDigits(summary.document_count || 0)],
            ['پرونده حقوقی', toPersianDigits(summary.legal_case_count || 0)],
            ['وابستگی حسابداری', toPersianDigits(summary.accounting_relation_count || 0)]
          ].forEach(function (item) { content.appendChild(createSummaryItem(item[0], item[1])); });
          modal.dataset.cancelSummaryState = 'loaded';
        }).catch(function () {
          const loading = content.querySelector('[data-cancel-summary-loading]');
          if (loading) loading.textContent = 'جزئیات مالی اکنون در دسترس نیست؛ تأیید نهایی در سرور انجام می‌شود.';
          modal.dataset.cancelSummaryState = 'failed';
        });
      });
    });

    document.querySelectorAll('[data-contract-deletion-preview]').forEach(function (modal) {
      if (modal.dataset.deletionPreviewBound === '1') return;
      modal.dataset.deletionPreviewBound = '1';
      modal.addEventListener('proma:modal-opened', function () {
        if (modal.dataset.deletionPreviewState === 'loaded' || modal.dataset.deletionPreviewState === 'loading') return;
        const url = modal.getAttribute('data-preview-url');
        const notice = modal.querySelector('[data-delete-preview-notice]');
        const stats = modal.querySelector('[data-delete-preview-stats]');
        const labels = modal.querySelector('[data-delete-preview-labels]');
        const historyOption = modal.querySelector('[data-delete-history-option]');
        const gatewayOption = modal.querySelector('[data-delete-gateway-option]');
        if (!url || !notice || !stats || !labels) return;
        modal.dataset.deletionPreviewState = 'loading';
        requestJson(url).then(function (payload) {
          const preview = payload.preview || {};
          const dependencies = preview.dependencies || {};
          const hasDependencies = !preview.eligible_for_permanent_delete;
          notice.classList.remove('warning', 'danger', 'success');
          notice.classList.add(hasDependencies ? 'warning' : 'success');
          notice.textContent = hasDependencies
            ? 'این قرارداد سابقه وابسته دارد. حذف فقط پس از آرشیو کامل و تأییدهای زیر انجام می‌شود.'
            : 'این قرارداد وابستگی فعالی ندارد و پس از ثبت آرشیو ایمن قابل حذف است.';
          stats.textContent = '';
          [
            ['کل پرداخت‌ها', toPersianDigits(preview.payment_count || 0)],
            ['رسیدها', toPersianDigits(dependencies.payment_receipt_count || 0)],
            ['پرونده حقوقی', toPersianDigits(preview.legal_case_count || 0)],
            ['اسناد قرارداد', toPersianDigits((dependencies.generated_document_count || 0) + (dependencies.document_version_count || 0))]
          ].forEach(function (item) { stats.appendChild(createSummaryItem(item[0], item[1])); });
          stats.hidden = false;
          const dependencyLabels = Array.isArray(preview.blocking_dependency_labels) ? preview.blocking_dependency_labels : [];
          labels.textContent = dependencyLabels.length ? 'سوابق وابسته: ' + dependencyLabels.join('، ') : '';
          labels.hidden = !dependencyLabels.length;
          if (historyOption) {
            const input = historyOption.querySelector('input');
            historyOption.hidden = !hasDependencies;
            if (input) {
              input.required = hasDependencies;
            }
          }
          const hasGatewayPayment = Number(preview.gateway_payment_count || 0) > 0;
          if (gatewayOption) {
            const input = gatewayOption.querySelector('input');
            gatewayOption.hidden = !hasGatewayPayment;
            if (input) {
              input.required = hasGatewayPayment;
            }
          }
          modal.dataset.deletionPreviewState = 'loaded';
        }).catch(function () {
          notice.classList.remove('warning', 'success');
          notice.classList.add('danger');
          notice.textContent = 'پیش‌نمایش در دسترس نیست. برای حفظ ایمنی، سرور هنگام ثبت حذف همه وابستگی‌ها را دوباره بررسی می‌کند.';
          modal.dataset.deletionPreviewState = 'failed';
        });
      });
    });
  };

  const initServiceWorker = function () {
    const widget = document.querySelector('[data-web-push-widget][data-enabled="1"]');
    if (!widget || !('serviceWorker' in navigator)) return;
    const workerUrl = widget.dataset.workerUrl;
    if (!workerUrl) return;
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(workerUrl).catch(function () {
        const status = widget.querySelector('[data-web-push-status]');
        if (status) status.textContent = 'ثبت سرویس اعلان مرورگر انجام نشد؛ اتصال امن سامانه و پشتیبانی مرورگر را بررسی کنید.';
      });
    });
  };

  const initWebPush = function () {
    const widget = document.querySelector('[data-web-push-widget][data-enabled="1"]');
    if (!widget) return;
    const enableButton = widget.querySelector('[data-web-push-enable]');
    const disableButton = widget.querySelector('[data-web-push-disable]');
    const status = widget.querySelector('[data-web-push-status]');
    const post = function (url, values) {
      const form = new URLSearchParams();
      form.set('_csrf', widget.dataset.csrf || '');
      Object.keys(values).forEach(function (key) { form.set(key, values[key]); });
      return fetch(url, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: form.toString()
      }).then(function (response) {
        return response.json().catch(function () { return {}; }).then(function (payload) {
          if (!response.ok || !payload.ok) throw new Error(payload.message || 'ثبت اعلان انجام نشد.');
          return payload;
        });
      });
    };
    const setState = function (active, message) {
      widget.dataset.subscribed = active ? '1' : '0';
      if (enableButton) enableButton.hidden = active;
      if (disableButton) disableButton.hidden = !active;
      if (status && message) status.textContent = message;
    };
    const decodeKey = function (value) {
      const padded = (value || '').replace(/-/g, '+').replace(/_/g, '/') + '==='.slice((value || '').length % 4);
      const raw = atob(padded);
      const output = new Uint8Array(raw.length);
      for (let index = 0; index < raw.length; index += 1) output[index] = raw.charCodeAt(index);
      return output;
    };
    const subscriptionMatchesKey = function (subscription) {
      const current = subscription.options?.applicationServerKey;
      if (!current) return true;
      const expected = decodeKey(widget.dataset.publicKey);
      const actual = new Uint8Array(current);
      return actual.length === expected.length && actual.every((byte, index) => byte === expected[index]);
    };
    const checkRegistration = function () {
      if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) return;
      navigator.serviceWorker.getRegistration(widget.dataset.workerUrl).then(function (registration) {
        return registration ? registration.pushManager.getSubscription() : null;
      }).then(function (subscription) {
        if (subscription && subscriptionMatchesKey(subscription) && Notification.permission === 'granted') {
          const key = subscription.getKey('p256dh');
          const auth = subscription.getKey('auth');
          if (!key || !auth) return;
          const toBase64Url = function (buffer) {
            const bytes = new Uint8Array(buffer);
            let binary = '';
            bytes.forEach(function (byte) { binary += String.fromCharCode(byte); });
            return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
          };
          return post(widget.dataset.subscribeUrl, { endpoint: subscription.endpoint, p256dh: toBase64Url(key), auth: toBase64Url(auth) }).then(function () {
            setState(true, 'این دستگاه برای دریافت اعلان فعال است.');
          }).catch(function () {});
        }
        if (!subscription && widget.dataset.subscribed === '1') setState(false, 'اشتراک مرورگر این دستگاه غیرفعال شده است. برای اتصال دوباره دکمه را بزنید.');
      }).catch(function () {});
    };
    if (enableButton) enableButton.addEventListener('click', function () {
      if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        setState(false, 'این مرورگر اعلان وب را پشتیبانی نمی‌کند.');
        return;
      }
      enableButton.disabled = true;
      const previousText = enableButton.textContent;
      enableButton.textContent = 'در حال فعال‌سازی…';
      const permission = Notification.permission === 'granted' ? Promise.resolve('granted') : Notification.requestPermission();
      permission.then(function (result) {
        if (result !== 'granted') throw new Error(result === 'denied' ? 'اجازهٔ اعلان در تنظیمات مرورگر رد شده است؛ آن را از تنظیمات سایت فعال کنید.' : 'برای دریافت اعلان، اجازهٔ مرورگر لازم است.');
        return navigator.serviceWorker.register(widget.dataset.workerUrl).then(function () {
          return navigator.serviceWorker.ready;
        });
      }).then(function (registration) {
        return registration.pushManager.getSubscription().then(function (subscription) {
          const subscribe = () => registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: decodeKey(widget.dataset.publicKey) });
          if (!subscription) return subscribe();
          if (subscriptionMatchesKey(subscription)) return subscription;
          return post(widget.dataset.unsubscribeUrl, { endpoint: subscription.endpoint })
            .then(() => subscription.unsubscribe()).then(subscribe);
        });
      }).then(function (subscription) {
        const toBase64Url = function (buffer) {
          const bytes = new Uint8Array(buffer);
          let binary = '';
          bytes.forEach(function (byte) { binary += String.fromCharCode(byte); });
          return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
        };
        const key = subscription.getKey('p256dh');
        const auth = subscription.getKey('auth');
        if (!key || !auth) throw new Error('اطلاعات امنیتی اشتراک مرورگر قابل دریافت نیست.');
        return post(widget.dataset.subscribeUrl, { endpoint: subscription.endpoint, p256dh: toBase64Url(key), auth: toBase64Url(auth) });
      }).then(function (result) {
        setState(true, result.message || 'اعلان این دستگاه فعال شد.');
      }).catch(function (error) {
        setState(false, error.message || 'فعال‌سازی اعلان این دستگاه انجام نشد.');
      }).finally(function () {
        enableButton.disabled = false;
        enableButton.textContent = previousText;
      });
    });
    if (disableButton) disableButton.addEventListener('click', function () {
      disableButton.disabled = true;
      navigator.serviceWorker.getRegistration(widget.dataset.workerUrl).then(function (registration) {
        return registration ? registration.pushManager.getSubscription() : null;
      }).then(function (subscription) {
        if (!subscription) return null;
        return post(widget.dataset.unsubscribeUrl, { endpoint: subscription.endpoint }).then(function () { return subscription.unsubscribe(); });
      }).then(function () {
        setState(false, 'اعلان این دستگاه غیرفعال شد.');
      }).catch(function () {
        setState(false, 'غیرفعال‌سازی اعلان انجام نشد؛ دوباره تلاش کنید.');
      }).finally(function () { disableButton.disabled = false; });
    });
    checkRegistration();
  };

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-medal-color-field]').forEach(function (field) {
    var picker = field.querySelector('[data-medal-color-picker]');
    var textInput = field.querySelector('[data-medal-color-text]');
    var preview = field.querySelector('[data-medal-color-preview]');
    var reset = field.querySelector('[data-medal-color-reset]');
    var applyColor = function (value) {
      if (!/^#[0-9a-f]{6}$/i.test(value || '')) return;
      picker.value = value;
      textInput.value = value.toUpperCase();
      // The application CSP intentionally blocks inline style attributes.
      // Keep the field and its stored colour in sync without writing runtime
      // styles; medal cards use the shared brand treatment instead.
      if (preview) preview.setAttribute('data-color-value', value);
    };
    picker.addEventListener('input', function () { applyColor(picker.value); });
    textInput.addEventListener('input', function () { applyColor(textInput.value.trim()); });
    reset.addEventListener('click', function () { applyColor('#7366FF'); });
  });
  var calendarCreatePanel = document.querySelector('[data-open-calendar-create]') && document.getElementById('calendar-create-panel');
  document.querySelectorAll('[data-open-calendar-create]').forEach(function (button) {
    button.addEventListener('click', function () {
      if (!calendarCreatePanel) return;
      calendarCreatePanel.classList.add('open');
      document.body.classList.add('proma-modal-open');
      var firstInput = calendarCreatePanel.querySelector('input:not([type="hidden"])');
      if (firstInput) window.setTimeout(function () { firstInput.focus(); }, 50);
    });
  });
  document.querySelectorAll('[data-close-calendar-create]').forEach(function (button) {
    button.addEventListener('click', function () {
      if (!calendarCreatePanel) return;
      calendarCreatePanel.classList.remove('open');
      document.body.classList.remove('proma-modal-open');
    });
  });
    initAuthTabs();
    initProfileMenu();
    initMoneyInputs();
    initModals();
    initFilters();
    initXlsxExportLinks();
    initAjaxFilters();
    initSettingsTabs();
    initCustomerLiveSearch();
    initGuarantorLiveSearch();
    initUserLiveSearch();
    initRepeaters();
    initContractForms();
    initContractNewCustomerPopup();
    initPaymentMethodShells();
    initPaymentPreviews();
    initJalaliDateInputs();
    initCalendarReminderFields();
    initLoadingForms();
    initUpdateUploadFeedback();
    initSubmitGuards();
    initRequiredLabels();
    initCheckAll();
    initQuickPaymentModal();
    initAiConnectionTest();
    initSidebarCollapse();
    initNotificationCenter();
    initWebPush();
    initCharts();
    initChat();
    initCardLinks();
    initContractDetailWorkspace();
    initContractSettlement();
    initContractAmendmentWorkspace();
    initContactActions();
    initCustomer360();
    initCopyShortcodes();
    initSettingResets();
    initPromaRichEditors();
    initLazyContractConfirmations();
    initTour();
    initPersianDisplayDigits();
    initServiceWorker();
  });

  window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-disable-on-submit][data-submitting="1"]').forEach(function (form) {
      form.dataset.submitting = '0';
      form.querySelectorAll('[data-disabled-by-submit="1"]').forEach(function (control) {
        control.disabled = false;
        delete control.dataset.disabledBySubmit;
        control.removeAttribute('aria-busy');
        if (control.dataset.originalSubmitText) {
          control.textContent = control.dataset.originalSubmitText;
          delete control.dataset.originalSubmitText;
        }
      });
    });
  });
})();
