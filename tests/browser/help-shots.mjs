// Takes the screenshots for the help section from the example data.
//
//   php artisan migrate:fresh --seed     (once, for fresh example data)
//   npm run shots                        (all pictures)
//   npm run shots -- dashbord okter      (only these)
//
// Pictures land in public/bilder/hjelp as WebP. Add a picture by adding a line to SHOTS.
import { execFileSync, spawn } from 'node:child_process';
import { mkdir, writeFile } from 'node:fs/promises';
import { chromium } from 'playwright-core';

const PORT = 8391;
const BASE = process.env.SHOTS_URL || `http://127.0.0.1:${PORT}`;
const OUT = new URL('../../public/bilder/hjelp/', import.meta.url);
const PASSWORD = 'passord-til-test';

/**
 * name: [who, path, what]
 * who: 'kari' (standalone business), 'byra' (web agency) or null (not signed in).
 * path: {site} is the first site of the one signed in.
 * what: a selector to cut out, 'top' for what fits in the window, or 'page' for the whole page.
 *       An object can add `before`, which runs on the page first, and `height` for the window.
 */
const SHOTS = {
    'dashbord': ['kari', '/n/{site}', 'top'],
    'dashbord-graf': ['kari', '/n/{site}', '[data-chart]'],
    'dashbord-besokende': ['kari', '/n/{site}', { cut: '[data-chart]', before: (page) => page.getByRole('tab', { name: /Besøkende/ }).first().click() }],
    'dashbord-paneler': ['kari', '/n/{site}', '.panels'],
    'dashbord-meta': ['kari', '/n/{site}', '.panels.fill'],
    'dashbord-hele-lista': ['kari', '/n/{site}', { cut: '#liste', before: openFullList }],
    'dashbord-sokeord': ['kari', '/n/{site}', '#sokeord'],
    'sokeord-hele-lista': ['kari', '/n/{site}', { cut: '#liste', before: openSearchTerms }],
    'innstillinger-google': ['kari', '/n/{site}/innstillinger', '#google'],
    'akkurat-na': ['kari', '/n/{site}', { cut: '#kart', before: openLiveMap }],
    'dashbord-periode': ['kari', '/n/{site}', { cut: 'top', height: 860, before: (page) => page.locator('.controls .end summary').first().click() }],
    'dashbord-sammenligning': ['kari', '/n/{site}?periode=30d', { cut: 'top', height: 620, before: (page) => page.locator('.controls .end summary').last().click() }],
    'dashbord-filter': ['kari', '/n/{site}?filter[kanal]=Søk', { cut: 'top', height: 620 }],
    'dashbord-morkt': ['kari', '/n/{site}', { cut: 'top', before: (page) => page.evaluate(() => (document.documentElement.dataset.theme = 'dark')) }],
    'kundevink': ['kari', '/n/{site}/kundevink', 'top'],
    'kundevink-detaljer': ['kari', '/n/{site}/kundevink', { cut: 'page', before: (page) => Promise.all([page.waitForURL(/kundevink\/\d/), page.locator('tr.open a').first().click()]) }],
    'okter': ['kari', '/n/{site}/okter', 'top'],
    'okt': ['kari', '/n/{site}/okter', { cut: 'page', before: (page) => Promise.all([page.waitForURL(/okter\/\d/), page.locator('tr', { has: page.locator('.tag') }).first().locator('th a').click()]) }],
    'mandagsmail': ['kari', '/n/{site}/mandagsmail', 'top'],
    'mandagsmail-eposten': ['kari', '/n/{site}/mandagsmail/visning', { cut: 'page', width: 680 }],
    'innstillinger-kode': ['kari', '/n/{site}/innstillinger', 'main > section.card:first-of-type'],
    'innstillinger-handlinger': ['kari', '/n/{site}/innstillinger', '#tell table'],
    'innstillinger-del': ['kari', '/n/{site}/innstillinger', '#del'],
    'innstillinger-offentlig': ['kari', '/n/{site}/innstillinger', '#offentlig'],
    'offentlig-side': ['kari', '/n/{site}/innstillinger', { cut: 'top', before: openPublicPage }],
    'brukermeny': ['kari', '/n/{site}', { cut: '.user-menu .drop', before: (page) => page.locator('.user-menu summary').click() }],
    'alle-nettsteder': ['kari', '/n/{site}', { cut: '.sites', before: (page) => borrowSites(page, true), after: (page) => borrowSites(page, false) }],
    'nytt-nettsted': ['kari', '/nettsteder/nytt', 'main'],
    'konto': ['kari', '/konto', 'main'],
    'byra-kontrollpanel': ['byra', '/oversikt', 'top'],
    'byra-konto': ['byra', '/konto', 'main > form.card:first-of-type'],
    'byra-kolleger': ['byra', '/konto', 'main > section.card'],
    'byra-nytt-nettsted': ['byra', '/nettsteder/nytt', 'main'],
    'byra-nettstedet': ['byra', '/n/{site}/innstillinger', 'form.card[action$="/innstillinger"]'],
    'byra-mottakere': ['byra', '/n/{site}/mandagsmail', 'top'],
    'byra-eposten': ['byra', '/n/{site}/mandagsmail/visning', { cut: 'page', width: 680 }],
    'byra-kunder': ['byra', '/n/{site}/innstillinger', '#del'],
    // What a link to the site shows when it is shared. A PNG, since not every service reads WebP.
    '../deling': [null, '/hjelp', { cut: 'top', width: 1200, height: 630, png: true, before: (page) => page.addStyleTag({ content: '.help-top kbd, .help-login { visibility: hidden }' }) }],
};

/**
 * The example data has nobody on the site right now. This moves a few of today's
 * visits to this minute, so that the map has something to show.
 */
async function openLiveMap(page) {
    execFileSync('php', ['artisan', 'tinker', '--execute', `
        $site = App\\Models\\Site::orderBy("id")->first();
        $day = $site->today()->toDateString();
        foreach (["Bergen" => 4, "Askøy" => 2, "Os" => 1, "Oslo" => 2, "Stavanger" => 1, "København" => 1] as $city => $count) {
            $ids = DB::table("visits")->where(["site_id" => $site->id, "day" => $day, "city" => $city])->orderByDesc("kundevink")->orderByDesc("id")->limit($count)->pluck("id");
            DB::table("visits")->where("day", $day)->whereIn("id", $ids)->update(["last_seen_at" => now()]);
            DB::table("events")->where("day", $day)->whereIn("visit_id", $ids)->update(["occurred_at" => now()]);
        }
    `], { stdio: 'ignore' });
    await page.reload({ waitUntil: 'networkidle' });
    await page.locator('[data-open-map]').click();
    await page.waitForTimeout(1500);
}

/** Kari has one site, so two are borrowed from the agency while the picture is taken. */
async function borrowSites(page, borrow) {
    execFileSync('php', ['artisan', 'tinker', '--execute', `
        $owner = App\\Models\\User::firstWhere("email", "${borrow ? 'kari' : 'byra'}@example.com")->account_id;
        App\\Models\\Site::whereIn("domain", ["fjordvik.example", "lia.example"])->update(["account_id" => $owner]);
    `], { stdio: 'ignore' });
    if (borrow) await page.goto(BASE + '/oversikt', { waitUntil: 'networkidle' });
}

async function openFullList(page) {
    await page.locator('#rute-kundevink [data-full-list]').click();
    await page.locator('#liste .toggle button').first().click();
    await page.locator('#liste .row-meta').waitFor();
}

async function openSearchTerms(page) {
    await page.locator('#sokeord [data-full-list]').click();
    await page.locator('#liste .toggle button').nth(1).click();
    await page.locator('#liste .row-more').waitFor();
}

/** Turns the public page on when it is off, then opens it. */
async function openPublicPage(page) {
    const box = page.locator('#offentlig input[name=is_public]');
    if (!(await box.isChecked())) {
        await box.check();
        await page.locator('#offentlig button.btn').click();
        await page.waitForLoadState('networkidle');
    }
    await page.goto(await page.locator('#offentlig a', { hasText: 'Åpne siden' }).getAttribute('href'));
}

async function serverIsUp() {
    try {
        return (await fetch(BASE + '/logg-inn')).ok;
    } catch {
        return false;
    }
}

async function startServer() {
    if (await serverIsUp()) return null;
    const server = spawn('php', ['artisan', 'serve', `--port=${PORT}`, '--no-reload'], { stdio: 'ignore', env: { ...process.env, PHP_CLI_SERVER_WORKERS: '4' } });
    for (let tries = 0; tries < 60; tries++) {
        if (await serverIsUp()) return server;
        await new Promise((done) => setTimeout(done, 250));
    }
    server.kill();
    throw new Error('Fikk ikke startet php artisan serve.');
}

async function signIn(browser, who) {
    const context = await browser.newContext({ viewport: { width: 1280, height: 860 }, deviceScaleFactor: 2, locale: 'nb-NO', reducedMotion: 'reduce' });
    const page = await context.newPage();
    let site = '';
    if (who) {
        await page.goto(BASE + '/logg-inn');
        await page.fill('input[name=email]', who === 'kari' ? 'kari@example.com' : 'byra@example.com');
        await page.fill('input[name=password]', PASSWORD);
        await Promise.all([page.waitForURL((url) => !url.pathname.startsWith('/logg-inn')), page.locator('form button.btn').click()]);
        if (!page.url().includes('/n/')) await page.goto(BASE + (await page.locator('a[href*="/n/"]').first().getAttribute('href')).replace(/^https?:\/\/[^/]+/, ''));
        site = new URL(page.url()).pathname.split('/')[2];
    }
    return { context, page, site };
}

/** Chrome itself turns the PNG into WebP, so no extra packages are needed. A PNG comes out at half size, one pixel per point. */
async function convert(page, png, asPng = false) {
    const data = await page.evaluate(async ([source, asPng]) => {
        const image = new Image();
        image.src = source;
        await image.decode();
        const canvas = document.createElement('canvas');
        canvas.width = image.naturalWidth / (asPng ? 2 : 1);
        canvas.height = image.naturalHeight / (asPng ? 2 : 1);
        canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
        return asPng ? canvas.toDataURL('image/png') : canvas.toDataURL('image/webp', 0.86);
    }, ['data:image/png;base64,' + png.toString('base64'), asPng]);
    return Buffer.from(data.split(',')[1], 'base64');
}

const wanted = process.argv.slice(2);
const unknown = wanted.filter((name) => !SHOTS[name]);
if (unknown.length) throw new Error(`Ukjent bilde: ${unknown.join(', ')}. Velg blant: ${Object.keys(SHOTS).join(', ')}`);

await mkdir(OUT, { recursive: true });
const server = await startServer();
const executablePath = process.env.CHROME_PATH;
const browser = await chromium.launch(executablePath ? { executablePath } : { channel: 'chrome' });
const converter = await (await browser.newContext()).newPage();
const sessions = {};
let failed = 0;

try {
    for (const [name, [who, path, what]] of Object.entries(SHOTS)) {
        if (wanted.length && !wanted.includes(name)) continue;
        try {
            const session = (sessions[who] ??= await signIn(browser, who));
            const { page } = session;
            const options = typeof what === 'string' ? { cut: what } : what;
            await page.setViewportSize({ width: options.width || 1280, height: options.height || 860 });
            await page.goto(BASE + path.replace('{site}', session.site), { waitUntil: 'networkidle' });
            if (options.before) await options.before(page);
            await page.evaluate(() => document.fonts.ready);
            await page.waitForTimeout(150);
            const png = options.cut === 'top' || options.cut === 'page'
                ? await page.screenshot({ fullPage: options.cut === 'page' })
                : await page.locator(options.cut).first().screenshot();
            await writeFile(new URL(options.png ? `${name}.png` : `${name}.webp`, OUT), await convert(converter, png, options.png));
            console.log(`✓ ${name}`);
        } catch (error) {
            failed++;
            console.error(`✗ ${name}: ${error.message.split('\n')[0]}`);
        } finally {
            if (sessions[who]) await what.after?.(sessions[who].page);
        }
    }
} finally {
    await browser.close();
    server?.kill();
}
process.exitCode = failed ? 1 : 0;
