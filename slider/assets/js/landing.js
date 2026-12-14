(() => {
  const summaries = document.querySelectorAll('.faq-item summary');
  summaries.forEach((summary) => {
    summary.setAttribute('aria-label', `${summary.textContent.trim()}؛ باز یا بسته کردن پاسخ`);
  });
})();
