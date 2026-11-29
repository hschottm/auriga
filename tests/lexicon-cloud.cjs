// Run with Playwright available via NODE_PATH; uses installed Chrome.
const { chromium } = require('playwright');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const base = path.join(__dirname, '../src/Resources/public');
const terms = ['Rita Stefanidis','Paul E. Pop','Professor Antonio Stefanidis','Old Pirate’s Inn','Charlotteville','Asari Hosoni','Ferdinand von Königstein','Dieter Galle','Marco','Orbia','Judith','Ardu','New Bristol','Baron Berrien','Guanaja','Flostre','Kinsha','Nuts','Major Renault','Atsuko Hosoni'];
const fixture = () => `<div style="max-width:900px;margin:auto" class="auriga-lexicon"><h1>Auriga-Lexikon</h1><div class="auriga-lexicon-cloud" data-auriga-lexicon-cloud data-show="3D-Wolke anzeigen" data-list="Liste anzeigen" data-pause="Drehung pausieren" data-resume="Drehung starten"><div class="auriga-lexicon-cloud-controls" hidden><button data-cloud-toggle></button><button data-cloud-pause></button></div><div class="auriga-lexicon-cloud-stage" hidden></div><ul data-cloud-list>${terms.map((t,i)=>`<li><a href="https://example.test/lexikon/${i}">${t}</a></li>`).join('')}<li><a href="https://example.test/safe">&lt;img src=x onerror=alert(1)&gt;</a></li></ul></div></div>`;
(async()=>{
 const browser=await chromium.launch({channel:'chrome',headless:true});
 const page=await browser.newPage({viewport:{width:1100,height:850}});
 const errors=[];page.on('pageerror',e=>errors.push(e.message));
 const load=async(reduced='no-preference',library=true)=>{
  await page.emulateMedia({reducedMotion:reduced});await page.setContent(fixture());
  await page.addStyleTag({content:'body{font:16px system-ui;color:#24292f} h1{color:#0066cc}'});
  await page.addStyleTag({path:path.join(base,'css/lexicon-cloud.css')});
  if(library)await page.addScriptTag({path:path.join(base,'vendor/tagcloud/TagCloud.min.js')});
  await page.addScriptTag({path:path.join(base,'js/lexicon-cloud.js')});
 };
 await load();
 assert.equal(await page.locator('.auriga-tagcloud-item a').count(),terms.length+1);
 assert.equal(await page.locator('.auriga-tagcloud img').count(),0);
 assert.equal(await page.locator('[data-cloud-list]').isVisible(),false);
 await page.locator('[data-cloud-pause]').click();
 assert.equal(await page.locator('[data-cloud-pause]').getAttribute('aria-pressed'),'true');
 const before=await page.locator('.auriga-tagcloud-item').first().getAttribute('style');
 await page.waitForTimeout(100);
 assert.equal(await page.locator('.auriga-tagcloud-item').first().getAttribute('style'),before);
 assert.equal(await page.locator('.auriga-tagcloud-item a').first().getAttribute('href'),'https://example.test/lexikon/0');
 await page.locator('[data-cloud-toggle]').click();assert.equal(await page.locator('[data-cloud-list]').isVisible(),true);
 await page.locator('[data-cloud-toggle]').click();assert.equal(await page.locator('.auriga-tagcloud').count(),1);
 await page.locator('[data-cloud-pause]').click(); // resume, then verify keyboard focus stops rotation
 await page.locator('.auriga-tagcloud-item a').first().focus();
 const focusedStyle=await page.locator('.auriga-tagcloud-item').first().getAttribute('style');
 await page.waitForTimeout(100);
 assert.equal(await page.locator('.auriga-tagcloud-item').first().getAttribute('style'),focusedStyle);
 await page.screenshot({path:'/tmp/auriga-lexicon-cloud-desktop.png'});
 await page.setViewportSize({width:375,height:750});await page.waitForTimeout(100);
 assert(await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth));
 await page.screenshot({path:'/tmp/auriga-lexicon-cloud-mobile.png'});
 await load();assert.equal(await page.locator('[data-cloud-list]').isVisible(),true); // narrow initial viewport
 await load('reduce');assert.equal(await page.locator('[data-cloud-list]').isVisible(),true);
 await page.locator('[data-cloud-toggle]').click();assert.equal(await page.locator('[data-cloud-pause]').getAttribute('aria-pressed'),'true');
 // Independent fresh context without library: ordinary links remain available.
 const fallback=await browser.newPage();await fallback.setContent(fixture());await fallback.addScriptTag({path:path.join(base,'js/lexicon-cloud.js')});
 assert.equal(await fallback.locator('[data-cloud-list]').isVisible(),true);
 assert.equal(await fallback.locator('.auriga-lexicon-cloud-controls').isVisible(),false);
 assert.deepEqual(errors,[]);
 await browser.close();console.log('OK: real TagCloud rendering, safe text, links, pause, toggle, resize, reduced motion and missing-library fallback.');
})().catch(e=>{console.error(e);process.exit(1)});
