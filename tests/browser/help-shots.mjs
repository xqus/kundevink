// Takes the screenshots for the help section from the example data.
//
//   php artisan migrate:fresh --seed     (once, for fresh example data)
//   npm run shots                        (all pictures)
//   npm run shots -- dashboard sessions      (only these)
//
// Pictures land in public/images/help as WebP. Add a picture by adding a line to SHOTS.
import { execFileSync, spawn } from 'node:child_process';
import { mkdir, writeFile } from 'node:fs/promises';
import { chromium } from 'playwright-core';

const PORT = 8391;
const BASE = process.env.SHOTS_URL || `http://127.0.0.1:${PORT}`;
const OUT = new URL('../../public/images/help/', import.meta.url);
const PASSWORD = 'password-for-testing';

/**
 * name: [who, path, what]
 * who: 'kari' (one site), 'agency' (web agency with white label) or null (not signed in).
 * path: {site} is the first site of the one signed in.
 * what: a selector to cut out, 'top' for what fits in the window, or 'page' for the whole page.
 *       An object can add `before`, which runs on the page first, and `height` for the window.
 */
const SHOTS = {
    'dashboard': ['kari', '/sites/{site}', 'top'],
    'dashboard-chart': ['kari', '/sites/{site}', '[data-chart]'],
    'dashboard-visitors': ['kari', '/sites/{site}', { cut: '[data-chart]', before: (page) => page.getByRole('tab', { name: /Besøkende/ }).first().click() }],
    'dashboard-panels': ['kari', '/sites/{site}', '.panels'],
    'dashboard-meta': ['kari', '/sites/{site}', '.panels.fill'],
    'dashboard-full-list': ['kari', '/sites/{site}', { cut: '#full-list', before: openFullList }],
    'dashboard-country': ['kari', '/sites/{site}', { cut: '#full-list', before: openCountry }],
    'dashboard-search-terms': ['kari', '/sites/{site}', '#search-terms'],
    'search-terms-full-list': ['kari', '/sites/{site}', { cut: '#full-list', before: openSearchTerms }],
    'google-choice': ['kari', '/sites/{site}/settings/google', { cut: '#google-choice', before: openGoogleChoice }],
    'settings-google': ['kari', '/sites/{site}/settings/google', '#google'],
    'live-map': ['kari', '/sites/{site}', { cut: '#live-map', before: openLiveMap }],
    'dashboard-period': ['kari', '/sites/{site}', { cut: 'top', height: 860, before: (page) => page.locator('.controls .end summary').first().click() }],
    'dashboard-comparison': ['kari', '/sites/{site}?period=3m', { cut: 'top', height: 620, before: (page) => page.locator('.controls .end summary').last().click() }],
    'dashboard-filter': ['kari', '/sites/{site}?filter[channel]=search', { cut: 'top', height: 620 }],
    'filter-choices': ['kari', '/sites/{site}?filter[channel]=search&filter[page][contains]=/p', { cut: 'top', height: 620, before: (page) => page.locator('.filter summary').last().click() }],
    'filter-search': ['kari', '/sites/{site}', { cut: 'top', height: 620, before: searchFilters }],
    'filter-save': ['kari', '/sites/{site}?filter[channel]=search&filter[page][contains]=/p', { cut: 'top', height: 620, before: (page) => page.locator('[data-save-view] summary').click() }],
    'saved-views': ['kari', '/sites/{site}?filter[channel]=search&filter[device]=mobile', { cut: 'top', height: 620, before: (page) => borrowViews(page, true), after: (page) => borrowViews(page, false) }],
    'dashboard-dark': ['kari', '/sites/{site}', { cut: 'top', before: (page) => page.evaluate(() => (document.documentElement.dataset.theme = 'dark')) }],
    'leads': ['kari', '/sites/{site}/leads', 'top'],
    'lead-details': ['kari', '/sites/{site}/leads', { cut: 'page', before: (page) => Promise.all([page.waitForURL(/leads\/\d/), page.locator('.card > table tr.open a').first().click()]) }],
    'goals': ['kari', '/sites/{site}/goals', '#goals'],
    'goal': ['kari', '/sites/{site}/goals?goal=form', 'page'],
    'goal-new': ['kari', '/sites/{site}/goals/new', 'main'],
    'funnels': ['kari', '/sites/{site}/funnels', 'main'],
    'funnel': ['kari', '/sites/{site}/funnels', { cut: 'main', before: (page) => Promise.all([page.waitForURL(/funnels\/\d/), page.locator('tr.open a', { hasText: 'telefonen' }).click()]) }],
    'funnel-new': ['kari', '/sites/{site}/funnels/new', 'main'],
    'sessions': ['kari', '/sites/{site}/sessions', 'top'],
    'session': ['kari', '/sites/{site}/sessions?filter[lead]=phone', { cut: 'page', before: (page) => Promise.all([page.waitForURL(/sessions\/\d/), page.locator('tr', { has: page.locator('.tag') }).first().locator('th a').click()]) }],
    'weekly-report': ['kari', '/sites/{site}/weekly-report', { cut: 'top', before: widenFrame }],
    'weekly-report-email': ['kari', '/sites/{site}/weekly-report/preview', { cut: 'page', width: 680, before: (page) => openSentEmail(page) }],
    'settings-code': ['kari', '/sites/{site}/settings/tracking-code', 'main'],
    'settings-actions': ['kari', '/sites/{site}/settings/leads', '#automatic'],
    'settings-share': ['kari', '/sites/{site}/settings/sharing', '#share'],
    'settings-public': ['kari', '/sites/{site}/settings/public', '#public'],
    'public-page': ['kari', '/sites/{site}/settings/public', { cut: 'top', before: openPublicPage }],
    'user-menu': ['kari', '/sites/{site}', { cut: '.user-menu .drop', before: (page) => page.locator('.user-menu summary').click() }],
    'all-sites': ['kari', '/sites/{site}', { cut: '.sites', before: (page) => borrowSites(page, true), after: (page) => borrowSites(page, false) }],
    'invitation': ['kari', '/sites/{site}', { cut: 'main', before: (page) => shareWithKari(page, 'invited'), after: (page) => shareWithKari(page, 'none') }],
    'shared-site': ['kari', '/sites/{site}', { cut: '.sites', before: (page) => shareWithKari(page, 'accepted'), after: (page) => shareWithKari(page, 'none') }],
    'new-site': ['kari', '/sites/new', 'main'],
    'account': ['kari', '/account', 'main'],
    'company': ['kari', '/company', 'main'],
    'company-invoice-details': ['kari', '/company', '#invoice-details'],
    'company-white-label': ['kari', '/company', '#white-label'],
    'agency-panel': ['agency', '/sites', 'top'],
    'agency-company': ['agency', '/company', 'main > form.card:first-of-type'],
    'agency-colleagues': ['agency', '/company', '#colleagues'],
    'agency-new-site': ['agency', '/sites/new', 'main'],
    'agency-site': ['agency', '/sites/{site}/settings', '#site'],
    'agency-recipients': ['agency', '/sites/{site}/weekly-report', { cut: 'top', before: widenFrame }],
    'agency-email': ['agency', '/sites/{site}/weekly-report/preview', { cut: 'page', width: 680, before: (page) => openSentEmail(page) }],
    'agency-clients': ['agency', '/sites/{site}/settings/sharing', '#share'],
    '../share-home': [null, '/', { cut: 'top', width: 1200, height: 630, png: true, before: makeShareCard }],
    // What a link to the help shows when it is shared. A PNG, since not every service reads WebP.
    '../share': [null, '/help', { cut: 'top', width: 1200, height: 630, png: true, before: (page) => page.addStyleTag({ content: '.help-top kbd, .help-login { visibility: hidden }' }) }],
};

/** What a link to the front page shows when it is shared: the logo, the headline and the curve, large enough to read in a chat. */
async function makeShareCard(page) {
    await page.addStyleTag({ content: `
        body { overflow: hidden; }
        .share { box-sizing: border-box; width: 1200px; height: 630px; padding: 0 56px; display: grid; grid-template-columns: 590px 1fr; gap: 40px; align-items: center; }
        .share > div:first-child { display: flex; flex-direction: column; align-items: flex-start; gap: 44px; }
        .share .logo { font-size: 56px; }
        .share h1 { font-size: 78px; line-height: 1.04; margin: 0; }
        .share .sample { padding: 36px 32px; gap: 28px; }
        .share .sample .display { font-size: 42px; }
        .share .thirds { grid-template-columns: 1fr 1fr; gap: 14px; }
        .share .thirds > div { font-size: 22px; padding: 16px 20px; }
        .share .thirds b { font-size: 46px; }
    ` });
    await page.evaluate(() => {
        const [logo, heading, sample] = ['.landing .logo', '.hero h1', '.sample'].map((part) => document.querySelector(part));
        sample.querySelectorAll('.muted, .thirds > :nth-child(2)').forEach((part) => part.remove());
        const card = document.createElement('div');
        card.className = 'share landing';
        const text = document.createElement('div');
        text.append(logo, heading);
        card.append(text, sample);
        document.body.replaceChildren(card);
    });
}

/**
 * The example data has nobody on the site right now. This moves a few of today's
 * visits to this minute, so that the map has something to show.
 */
async function openLiveMap(page) {
    execFileSync('php', ['artisan', 'tinker', '--execute', `
        $site = App\\Models\\Site::orderBy("id")->first();
        $day = $site->today()->toDateString();
        foreach (["Bergen" => 4, "Askøy" => 2, "Os" => 1, "Oslo" => 2, "Stavanger" => 1, "København" => 1] as $city => $count) {
            $ids = DB::table("visits")->where(["site_id" => $site->id, "day" => $day, "city" => $city])->orderByDesc("leads")->orderByDesc("id")->limit($count)->pluck("id");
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
        $owner = App\\Models\\User::firstWhere("email", "${borrow ? 'kari' : 'agency'}@example.com")->account_id;
        App\\Models\\Site::whereIn("domain", ["fjordvik.example", "lia.example"])->update(["account_id" => $owner]);
    `], { stdio: 'ignore' });
    if (borrow) await page.goto(BASE + '/sites', { waitUntil: 'networkidle' });
}

/** The agency shares one site with Kari while the picture is taken. */
async function shareWithKari(page, state) {
    execFileSync('php', ['artisan', 'tinker', '--execute', `
        $kari = App\\Models\\User::firstWhere("email", "kari@example.com");
        $site = App\\Models\\Site::firstWhere("domain", "fjordvik.example");
        $site->invitations()->where("email", $kari->email)->delete();
        $site->clients()->detach($kari);
        $kari->forceFill(["email_confirmed_at" => now()])->save();
        if ("${state}" === "invited") $site->invitations()->forceCreate(["name" => $kari->name, "email" => $kari->email, "token" => "example", "sent_at" => now()]);
        if ("${state}" === "accepted") $site->clients()->attach($kari);
    `], { stdio: 'ignore' });
    if (state !== 'none') await page.goto(BASE + '/sites', { waitUntil: 'networkidle' });
}

/** The example data has no saved views, so that the menu explains itself. Three are there while the picture is taken. */
async function borrowViews(page, borrow) {
    execFileSync('php', ['artisan', 'tinker', '--execute', `
        $views = App\\Models\\Site::orderBy("id")->first()->savedViews();
        ${borrow} ? $views->createMany([
            ["name" => "Fra Google på mobil", "query" => ["filter" => ["channel" => "search", "device" => "mobile"]]],
            ["name" => "Så på prisene", "query" => ["period" => "3m", "filter" => ["page" => "/priser"]]],
            ["name" => "Uten Facebook", "query" => ["period" => "12m", "compare" => "last-year", "filter" => ["referrer" => ["excludes" => "facebook"]]]],
        ]) : $views->whereIn("name", ["Fra Google på mobil", "Så på prisene", "Uten Facebook"])->delete();
    `], { stdio: 'ignore' });
    if (!borrow) return;
    await page.reload({ waitUntil: 'networkidle' });
    await page.locator('.saved-views summary').click();
}

/** The preview has the unfinished week. The help shows the email as it arrives, with a whole week. */
async function openSentEmail(page) {
    const id = new URL(page.url()).pathname.split('/')[2];
    await page.setContent(execFileSync('php', ['artisan', 'tinker', '--execute', `
        $site = App\\Models\\Site::firstWhere("public_id", "${id}");
        echo (new App\\Mail\\MondayReport(App\\Reports\\Report::latest($site)))->render();
    `]).toString());
}

/** Headless Chrome draws a sandboxed frame at 300 pixels, whatever its real width. */
async function widenFrame(page) {
    await page.evaluate(() => {
        const frame = document.querySelector('iframe.frame');
        frame.removeAttribute('sandbox');
        frame.src = frame.src;
    });
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(500);
}

async function searchFilters(page) {
    await page.locator('[data-open-filter]').click();
    await page.keyboard.type('pris');
    await page.locator('#filter-options .count').first().waitFor();
}

async function openFullList(page) {
    await page.locator('#pane-lead [data-full-list]').click();
    await page.locator('#full-list .toggle button').first().click();
    await page.locator('#full-list .row-meta').waitFor();
}

async function openCountry(page) {
    await page.locator('#pane-country [data-full-list]').click();
    await page.locator('#full-list .toggle button').first().click();
    await page.locator('#full-list .cities').waitFor();
}

async function openSearchTerms(page) {
    await page.locator('#search-terms [data-full-list]').click();
    await page.locator('#full-list .toggle button').nth(1).click();
    await page.locator('#full-list .row-more').waitFor();
}

/** The real dialog opens after a visit to Google, which the example data has never made. */
async function openGoogleChoice(page) {
    const html = execFileSync('php', ['artisan', 'tinker', '--execute', `
        $site = App\\Models\\Site::orderBy("id")->first();
        $own = "sc-domain:".$site->domain;
        echo view("partials.google-choice", ["site" => $site, "google" => $site->searchConnection->fill(["property" => null]), "choice" => ["connected" => true, "properties" => [$own, "https://www.hytte-eksempel.example/"], "selected" => $own]])->render();
    `]).toString();
    await page.evaluate((html) => {
        document.querySelector('#google').insertAdjacentHTML('beforeend', html);
        const dialog = document.querySelector('#google-choice');
        dialog.close();
        dialog.showModal();
    }, html);
}

/** Turns the public page on when it is off, then opens it. */
async function openPublicPage(page) {
    const box = page.locator('#public input[name=is_public]');
    if (!(await box.isChecked())) {
        await box.check();
        await page.locator('#public button.btn').click();
        await page.waitForLoadState('networkidle');
    }
    await page.goto(await page.locator('#public a', { hasText: 'Åpne siden' }).getAttribute('href'));
}

async function serverIsUp() {
    try {
        return (await fetch(BASE + '/login')).ok;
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
    throw new Error('Could not start php artisan serve.');
}

async function signIn(browser, who) {
    const context = await browser.newContext({ viewport: { width: 1280, height: 860 }, deviceScaleFactor: 2, locale: 'nb-NO', timezoneId: 'Europe/Oslo', reducedMotion: 'reduce' });
    // No scrollbar in the pictures, so no empty room for one either.
    await context.addInitScript(() => document.addEventListener('DOMContentLoaded', () => (document.documentElement.style.scrollbarGutter = 'auto')));
    const page = await context.newPage();
    // What one picture clicks on must not show up in the next ones.
    await page.route('**/account/view', (route) => route.abort());
    let site = '';
    if (who) {
        await page.goto(BASE + '/login');
        await page.fill('input[name=email]', who === 'kari' ? 'kari@example.com' : 'agency@example.com');
        await page.fill('input[name=password]', PASSWORD);
        await Promise.all([page.waitForURL((url) => !url.pathname.startsWith('/login')), page.locator('form button.btn').click()]);
        if (!page.url().includes('/sites/')) await page.goto(BASE + (await page.locator('a[href*="/sites/"]:not([href$="/new"])').first().getAttribute('href')).replace(/^https?:\/\/[^/]+/, ''));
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
if (unknown.length) throw new Error(`Unknown picture: ${unknown.join(', ')}. Choose from: ${Object.keys(SHOTS).join(', ')}`);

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
