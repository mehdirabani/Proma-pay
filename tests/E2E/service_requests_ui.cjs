async page => {
  const local = new URL(page.url());
  if (!['127.0.0.1', 'localhost'].includes(local.hostname)) {
    throw new Error('Run this test only against an isolated localhost instance with a signed-in synthetic customer.');
  }

  const widths = [320, 360, 375, 390, 430, 575, 600, 768, 1024, 1280, 1440, 1920];
  const base = new URL('/index.php', local);
  const routeUrl = (route, query = {}) => {
    const target = new URL(base);
    target.search = new URLSearchParams({ route, ...query });
    return target;
  };

  const assert = (condition, detail) => {
    if (!condition) throw new Error(detail);
  };

  async function checkLayout(route, selector, query) {
    for (const width of widths) {
      await page.setViewportSize({ width, height: 900 });
      await page.goto(routeUrl(route, query).href);
      const content = page.locator(selector).first();
      await content.waitFor();
      assert(await page.locator('h1').count() === 1, route + ' should have one page title');
      assert(await page.locator('.loader-wrapper').count() === 0, route + ' should render without a blocking overlay');
      assert(await page.locator('main h1').count() === 1, route + ' title must be in the main landmark');
      const unobscured = await page.locator('.service-workspace__back').evaluate(back => {
        const header = document.querySelector('.page-header');
        return back.getBoundingClientRect().top >= header.getBoundingClientRect().bottom - 1;
      });
      assert(unobscured, route + ' navigation is obscured by the fixed header at ' + width + 'px');
      const fits = await content.evaluate(element => {
        const bounds = element.getBoundingClientRect();
        return document.documentElement.scrollWidth <= innerWidth + 1
          && bounds.left >= -1 && bounds.right <= innerWidth + 1;
      });
      assert(fits, route + ' extends beyond viewport at ' + width + 'px');
    }
  }

  await checkLayout('service-requests', '.service-workspace__services');
  assert(await page.locator('.service-shortcuts__item').count() === 4, 'Expected four service destinations');
  const columns = await page.locator('.service-shortcuts').evaluate(el => getComputedStyle(el).gridTemplateColumns.split(' ').length);
  assert(columns === 4, 'Desktop service destinations should use the available width');

  await checkLayout('service-requests/create', '#request-message');
  await page.setViewportSize({ width: 390, height: 900 });
  await page.reload();
  await page.locator('#request-subject').focus();
  await page.keyboard.press('Tab');
  assert(await page.locator('#request-message').evaluate(el => el === document.activeElement), 'Unexpected form tab order');

  const contrast = await page.evaluate(async () => {
    const light = document.body.classList.contains('light');
    const dark = document.body.classList.contains('dark-only');
    const parse = color => color.match(/[\d.]+/g).slice(0, 3).map(Number);
    const luminance = color => parse(color).map(x => x / 255)
      .map(x => x <= .04045 ? x / 12.92 : ((x + .055) / 1.055) ** 2.4)
      .reduce((sum, channel, index) => sum + channel * [.2126, .7152, .0722][index], 0);
    const ratios = [];
    const panel = document.querySelector('.service-fields');
    const help = document.querySelector('#request-message-help');
    for (const scheme of ['light', 'dark-only']) {
      document.body.classList.toggle('light', scheme === 'light');
      document.body.classList.toggle('dark-only', scheme === 'dark-only');
      await new Promise(resolve => setTimeout(resolve, 600));
      const background = luminance(getComputedStyle(panel).backgroundColor);
      const text = luminance(getComputedStyle(help).color);
      ratios.push((Math.max(background, text) + .05) / (Math.min(background, text) + .05));
    }
    document.body.classList.toggle('light', light);
    document.body.classList.toggle('dark-only', dark);
    return ratios;
  });
  assert(contrast.every(ratio => ratio >= 4.5), 'Form guidance failed contrast: ' + contrast);

  const subject = 'درخواست ساختگی برای آزمون نمایش متن بلند ' + 'پیگیری وضعیت درخواست '.repeat(5);
  await page.locator('#request-subject').fill(subject);
  await page.locator('#request-message').fill('شرح ساختگی برای کنترل ثبت و نمایش در تاریخچه.');
  await page.getByRole('button', { name: 'ثبت درخواست', exact: true }).click();
  await page.locator('.service-summary').waitFor();
  const detail = new URL(page.url()).searchParams.get('route');
  const reference = detail.split('/').pop();
  await checkLayout(detail, '.service-summary');
  await page.getByText('شرح ساختگی برای کنترل ثبت و نمایش در تاریخچه.').waitFor();
  await checkLayout('service-requests/mine', '.service-results__item', { reference });
  assert(await page.locator('.service-results__item').count() === 1, 'Expected one request for the tracking filter');
  await page.goto(routeUrl('service-requests/mine', { reference: '000000000000000000000000' }).href);
  await page.getByText('درخواستی مطابق این فیلترها پیدا نشد.').waitFor();
  await page.goto(routeUrl(detail).href);
  await page.getByText('حذف از فهرست', { exact: true }).click();
  await page.getByRole('button', { name: 'تأیید حذف از فهرست' }).click();
  await page.getByRole('status').filter({ hasText: 'درخواست از فهرست حذف و بایگانی شد.' }).waitFor();
  await page.goto(routeUrl('service-requests/mine', { reference }).href);
  await page.getByText('درخواستی مطابق این فیلترها پیدا نشد.').waitFor();
  const archived = await page.goto(routeUrl(detail).href);
  assert(archived.status() === 404, 'Archived request should no longer be accessible to its customer.');
  return { result: 'SERVICE_REQUESTS_UI_OK', widths, checkedRoutes: 4, contrast };
}
