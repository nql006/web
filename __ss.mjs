const { chromium } = require('playwright');
(async () => {
  const browser = await chromium.launch();
  const sizes = [
    { w: 1920, h: 1080, name: '1920' },
    { w: 1280, h: 800,  name: '1280' },
    { w: 390,  h: 844,  name: '390'  },
    { w: 360,  h: 780,  name: '360'  },
  ];
  for (const s of sizes) {
    const page = await browser.newPage();
    await page.setViewportSize({ width: s.w, height: s.h });
    await page.goto('http://localhost:8000/');
    await page.waitForLoadState('networkidle');
    await page.screenshot({ path: `C:/xampp/htdocs/ss_index_${s.name}.png`, fullPage: true });
    await page.close();
  }
  // product page
  const page2 = await browser.newPage();
  await page2.setViewportSize({ width: 1280, height: 800 });
  await page2.goto('http://localhost:8000/product.php?id=' + encodeURIComponent((await (await browser.newPage()).evaluate(async () => {
    const r = await fetch('/'); const t = await r.text();
    const m = t.match(/product\.php\?id=([^"]+)"/);
    return m ? m[1] : '';
  }))));
  await page2.waitForLoadState('networkidle');
  await page2.screenshot({ path: 'C:/xampp/htdocs/ss_product_1280.png', fullPage: true });
  await browser.close();
})();
