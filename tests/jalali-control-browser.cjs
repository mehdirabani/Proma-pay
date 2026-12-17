// Run with: electron tests/jalali-control-browser.cjs
const { app, BrowserWindow } = require('electron');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const root = path.resolve(__dirname, '..');
const css = ['assets/css/app.css', 'assets/css/components/forms.css',
  'assets/css/components/financial-reconciliation.css', 'assets/css/pages/portfolio-analytics.css']
  .map(file => fs.readFileSync(path.join(root, file), 'utf8')).join('\n');
const script = fs.readFileSync(path.join(root, 'assets/js/app.js'), 'utf8');

app.whenReady().then(async () => {
  const win = new BrowserWindow({ show: false });
  await win.loadURL('about:blank');
  await win.webContents.executeJavaScript(`document.documentElement.dir = 'rtl';
    const style = document.createElement('style'); style.textContent = ${JSON.stringify(css)}; document.head.append(style);
    document.body.innerHTML = '<form class="portfolio-filters"><label>تاریخ<input type="date" name="from" value="2026-12-17" max="2026-12-17" required></label></form>'
      + '<form class="proma-recon__filters"><label>تاریخ<input type="date" name="date_from"></label></form>'
      + '<div class="modal" id="calendar" data-jalali-modal data-system-date="2026-12-17"><div class="modal-content"><div class="modal-header"><h3 data-jalali-title></h3></div><div class="modal-body"><input data-jalali-year><select data-jalali-month></select><div data-jalali-grid></div></div></div></div>';
    ${script}
    document.dispatchEvent(new Event('DOMContentLoaded'));`);

  for (const width of [1440, 900, 390, 320]) {
    win.setContentSize(width, 800);
    const results = await win.webContents.executeJavaScript(`new Promise(resolve => requestAnimationFrame(() => resolve(
      Array.from(document.querySelectorAll('.proma-date-input-wrap')).map(wrapper => {
        const field = wrapper.querySelector('input').getBoundingClientRect();
        const trigger = wrapper.querySelector('button').getBoundingClientRect();
        return { separated: trigger.right <= field.left, width: field.width, visible: trigger.width >= 32 };
      })
    )))`);
    assert.equal(results.length, 2);
    for (const result of results) {
      assert.equal(result.separated, true, `Calendar overlaps date at ${width}px`);
      assert.equal(result.visible, true);
      assert.ok(result.width >= 74, `Date is too narrow at ${width}px`);
    }
  }
  const result = await win.webContents.executeJavaScript(`(async () => {
    const form = document.querySelector('form');
    const field = form.querySelector('.proma-date-input');
    const trigger = form.querySelector('button');
    const iso = () => new FormData(form).get('from');
    const initial = [field.value, iso()];
    field.value = '۱۴۰۵/۰۹/۲۷';
    field.dispatchEvent(new Event('input'));
    const rejectsFuture = !field.checkValidity() && iso() === '';
    form.reset();
    await new Promise(resolve => setTimeout(resolve, 0));
    const resetValue = iso();
    trigger.click();
    const modal = document.querySelector('[data-jalali-modal]');
    const opened = modal.classList.contains('open');
    const hasDisabledDates = Boolean(modal.querySelector('button.jalali-day:disabled'));
    modal.querySelector('button.jalali-day:not(:disabled)').click();
    const closedWithFocus = !modal.classList.contains('open') && document.activeElement === trigger;
    form.insertAdjacentHTML('beforeend', '<input type="date" name="schedule[0][due_date]">');
    await new Promise(resolve => setTimeout(resolve, 0));
    const dynamicField = form.querySelectorAll('.proma-date-input-wrap').length === 2;
    return { initial, rejectsFuture, resetValue, opened, hasDisabledDates, closedWithFocus, dynamicField };
  })()`);
  assert.deepEqual(result, {
    initial: ['۱۴۰۵/۰۹/۲۶', '2026-12-17'], rejectsFuture: true, resetValue: '2026-12-17',
    opened: true, hasDisabledDates: true, closedWithFocus: true, dynamicField: true
  });
  console.log('JALALI_CONTROL_BROWSER_OK');
  app.exit(0);
}).catch(error => {
  console.error(error);
  app.exit(1);
});
