// Opens a page with the tracking script in a real browser and checks what it sends.
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { createServer } from 'node:http';
import { after, before, test } from 'node:test';
import { chromium } from 'playwright-core';

const script = await readFile(new URL('../../public/k.js', import.meta.url), 'utf8');
let browser;
let site;
let collector;
let body = '';
let attributes = '';
let idAttribute = 'data-site';
let hits = [];

// Two real servers, because hits sent while leaving a page cannot be intercepted.
const listen = (handler) => new Promise((resolve) => {
    const server = createServer(handler).listen(0, '127.0.0.1', () => resolve(server));
});
const address = (server) => `http://127.0.0.1:${server.address().port}`;

before(async () => {
    collector = await listen((request, response) => {
        if (request.url === '/k.js') return response.writeHead(200, { 'Content-Type': 'text/javascript' }).end(script);
        let text = '';
        request.on('data', (part) => (text += part)).on('end', () => {
            if (request.url === '/h') hits.push(JSON.parse(text));
            response.writeHead(204).end();
        });
    });
    site = await listen((request, response) => response.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' })
        .end(`<title>Priser</title><script defer src="${address(collector)}/k.js" ${idAttribute}="abc"${attributes}></script>${body}`));
    const executablePath = process.env.CHROME_PATH;
    browser = await chromium.launch(executablePath ? { executablePath } : { channel: 'chrome' });
});
after(async () => {
    await browser.close();
    for (const server of [site, collector]) {
        server.closeAllConnections();
        server.close();
    }
});

async function open(html, path = '/priser') {
    body = html;
    hits = [];
    const context = await browser.newContext();
    await context.addInitScript(() => Object.defineProperty(navigator, 'webdriver', { get: () => false }));
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', (error) => errors.push(error.message));
    await page.goto(address(site) + path);
    await page.waitForTimeout(80);
    return {
        page,
        context,
        errors,
        async actions() {
            await page.waitForTimeout(80);
            return hits.filter((hit) => hit.type === 'event').map((hit) => `${hit.lead ? 'lead' : 'event'}:${hit.name}`);
        },
    };
}

test('a page view keeps campaign tags and drops everything else', async () => {
    const { context } = await open('', '/priser?utm_source=brev&epost=kari@example.com&gclid=hemmelig#del');
    assert.deepEqual(hits, [{ site: 'abc', type: 'view', url: `${address(site)}/priser?utm_source=brev&annonse=1`, referrer: '', title: 'Priser' }]);
    assert.deepEqual(await context.cookies(), []);
    assert.deepEqual((await context.storageState()).origins, []);
});

test('phone and email links count by themselves', async () => {
    const { page, actions } = await open('<a id="t" href="tel:+4755000000"><b>Ring</b></a> <a id="e" href="mailto:post@eksempel.example">Skriv</a> <a id="x" href="#x">Annet</a>');
    // Keep the browser from opening other programs.
    await page.evaluate(() => addEventListener('click', (event) => event.preventDefault()));
    await page.click('#t b');
    await page.click('#e');
    await page.click('#x');
    assert.deepEqual(await actions(), ['lead:phone', 'lead:email']);
});

test('a click tells which part of the page it was in', async () => {
    const { page } = await open(`
        <header><a id="a" href="tel:1">1</a><nav><a id="b" href="mailto:a@b.example">2</a></nav></header>
        <main><article><button id="c" data-site-event="Chat" data-site-lead><i>3</i></button></article><form id="f"><input name="navn"><button>Send</button></form></main>
        <div role="contentinfo"><div role="navigation"><a id="d" href="#" data-site-event="Prisliste">4</a></div></div>
        <div class="hemmelig" id="e" data-site-event="Utenfor" data-site-lead>5</div>`);
    await page.evaluate(() => {
        addEventListener('click', (event) => event.target.closest('a') && event.preventDefault());
        addEventListener('submit', (event) => event.preventDefault());
    });
    for (const id of ['#a', '#b', '#c i', '#f button', '#d', '#e']) await page.click(id);
    await page.evaluate(() => window.siteEvent('Fra kode', { lead: true }));
    await page.waitForTimeout(80);
    const places = hits.filter((hit) => hit.name).map((hit) => hit.meta?.placement);
    assert.deepEqual(places, ['header', 'header nav', 'main', 'main', 'footer nav', '', undefined]);
});

test('any element can be marked, and a mark replaces the automatic name', async () => {
    const { page, actions } = await open(`
        <button id="a" type="button" data-site-event="Bestilte befaring" data-site-lead><i>Bestill</i></button>
        <div id="b" data-site-event="Åpnet chat" data-site-lead>Chat</div>
        <a id="c" href="tel:1" data-site-event="Ringte vakttelefonen" data-site-lead>Vakt</a>
        <a id="d" href="#" data-site-event="Lastet ned prisliste">Prisliste</a>
        <p data-site-ignore><a id="f" href="tel:2">Internt</a></p>`);
    await page.evaluate(() => addEventListener('click', (event) => event.preventDefault()));
    for (const id of ['#a i', '#b', '#c', '#d', '#f']) await page.click(id);
    await page.evaluate(() => window.siteEvent('Booket time', { lead: true }));
    await page.evaluate(() => window.siteEvent('Spilte film'));
    assert.deepEqual(await actions(), ['lead:Bestilte befaring', 'lead:Åpnet chat', 'lead:Ringte vakttelefonen', 'event:Lastet ned prisliste', 'lead:Booket time', 'event:Spilte film']);
});

test('forms count once when they are sent, and never when they are not enquiries', async () => {
    const { page, actions } = await open(`
        <form id="kontakt"><input name="navn" required><button>Send</button></form>
        <form id="tilbud" data-site-event="Ba om pristilbud" data-site-lead><button>Send</button></form>
        <form id="knapp"><button data-site-event="Meldte seg på" data-site-lead>Send</button></form>
        <form id="sok" role="search"><input name="s"><button>Søk</button></form>
        <form id="inn"><input type="password"><button>Logg inn</button></form>
        <form id="internt" data-site-ignore><button>Send</button></form>`);
    await page.evaluate(() => addEventListener('submit', (event) => event.preventDefault()));
    await page.click('#kontakt button');
    assert.deepEqual(await actions(), [], 'an incomplete form is not sent');
    await page.fill('#kontakt input', 'Hemmelig Navn');
    for (const id of ['kontakt', 'tilbud', 'knapp', 'sok', 'inn', 'internt']) await page.click(`#${id} button`);
    assert.deepEqual(await actions(), ['lead:form', 'lead:Ba om pristilbud', 'lead:Meldte seg på']);
    assert.ok(!JSON.stringify(hits).includes('Hemmelig'), 'field contents are never sent');
});

test('a form tells the text on the button that sent it, and nothing from the fields', async () => {
    const { page } = await open(`
        <form id="a"><input name="navn" value="Hemmelig"><button name="x" value="Hemmelig">\n  Send <b>forespørsel</b> </button><button id="a2">Ring meg</button></form>
        <form id="b" data-site-event="Tilbud" data-site-lead><input type="submit" value="Få tilbud"></form>
        <form id="c"><button aria-label="Send inn"><svg></svg></button></form>
        <form id="d"><textarea>Hemmelig</textarea><button type="button">Legg ved</button><button>Bestill</button></form>
        <form id="e"><input value="Hemmelig"></form>`);
    await page.evaluate(() => addEventListener('submit', (event) => event.preventDefault()));
    for (const id of ['#a button', '#a2', '#b input', '#c button']) await page.click(id);
    await page.evaluate(() => ['d', 'e'].forEach((id) => document.getElementById(id).requestSubmit()));
    await page.waitForTimeout(80);
    assert.deepEqual(hits.filter((hit) => hit.name).map((hit) => hit.meta.button), ['Send forespørsel', 'Ring meg', 'Få tilbud', 'Send inn', 'Bestill', undefined]);
    assert.ok(!JSON.stringify(hits).includes('Hemmelig'));
});

test('long texts are never cut in the middle of a character', async () => {
    const { page, actions } = await open(`<form onsubmit="return false"><button>${'a'.repeat(59)}😀</button></form>`);
    await page.click('button');
    await actions();
    assert.equal(hits.at(-1).meta.button, 'a'.repeat(59));
});

test('meta comes from the closest element, the page, the script line and code', async () => {
    attributes = ' data-site-meta-kilde="script" data-site-meta-side="script"';
    const { page } = await open(`<body data-site-meta-side="produkt">
        <section data-site-meta-avdeling="Bergen"><a id="a" href="#" data-site-event="A" data-site-lead data-site-meta-avdeling="Oslo">A</a><a id="b" href="#" data-site-event="B">B</a></section>
        <div data-site-event-view="Takk" data-site-lead data-site-meta-ordre="stor"></div></body>`);
    attributes = '';
    await page.click('#a');
    await page.click('#b');
    await page.evaluate(() => window.siteEvent('C', { lead: true, meta: { side: 'kode', antall: 2, objekt: {}, tom: null } }));
    await page.waitForTimeout(80);
    const common = { side: 'produkt', kilde: 'script' };
    assert.deepEqual(hits.map((hit) => [hit.name, hit.meta]), [
        [undefined, common],
        ['Takk', { ...common, ordre: 'stor' }],
        ['A', { ...common, avdeling: 'Oslo', placement: '' }],
        ['B', { ...common, avdeling: 'Bergen', placement: '' }],
        ['C', { side: 'kode', kilde: 'script', antall: '2' }],
    ]);
});

test('names from older code still work', async () => {
    idAttribute = 'data-nettsted';
    attributes = ' data-bare="/priser"';
    const { page, actions } = await open(`<script>window.kundevink = { q: [['Fra kø']] };</script>
        <button id="a" type="button" data-kundevink="A" data-kundevink-meta-plan="Pro">A</button>
        <button id="b" type="button" data-hendelse="B">B</button>
        <button id="c" type="button" data-kundevink="C" data-kundevink-ignorer>C</button>
        <form id="d" data-kundevink="D"><button>Send</button></form>
        <div data-kundevink-visning="Takk"></div>`);
    idAttribute = 'data-site';
    attributes = '';
    await page.evaluate(() => addEventListener('submit', (event) => event.preventDefault()));
    for (const id of ['#a', '#b', '#c', '#d button']) await page.click(id);
    await page.evaluate(() => { window.kundevink('E', { plan: 'Pro' }); window.kundevink.hendelse('F'); });
    assert.deepEqual(await actions(), ['lead:Takk', 'lead:Fra kø', 'lead:A', 'event:B', 'lead:D', 'lead:E', 'event:F']);
    assert.ok(hits.every((hit) => hit.site === 'abc'));
    assert.deepEqual(hits.filter((hit) => hit.meta?.plan).map((hit) => hit.name), ['A', 'E']);
});

test('Contact Form 7 counts when the message was sent', async () => {
    const { page, actions } = await open('<div class="wpcf7"><form class="wpcf7-form"><button>Send</button></form></div>');
    await page.evaluate(() => addEventListener('submit', (event) => event.preventDefault()));
    await page.click('button');
    assert.deepEqual(await actions(), []);
    await page.evaluate(() => document.querySelector('.wpcf7').dispatchEvent(new CustomEvent('wpcf7mailsent', { bubbles: true })));
    assert.deepEqual(await actions(), ['lead:form']);
});

test('a thank-you page counts when it is shown', async () => {
    const { actions } = await open('<div data-site-event-view="Fullførte bestilling" data-site-lead></div>');
    assert.deepEqual(await actions(), ['lead:Fullførte bestilling']);
});

test('single-page sites count each new address once', async () => {
    const { page, errors } = await open('');
    await page.evaluate(() => { history.pushState({}, '', '/kontakt'); document.title = 'Kontakt'; });
    await page.waitForTimeout(120);
    await page.evaluate(() => history.pushState({}, '', '/kontakt?fane=2'));
    await page.waitForTimeout(120);
    const views = hits.filter((hit) => hit.type === 'view').map((hit) => [hit.url, hit.title]);
    assert.deepEqual(views, [[`${address(site)}/priser`, 'Priser'], [`${address(site)}/kontakt`, 'Kontakt']]);
    assert.deepEqual(errors, []);
});

test('only the chosen pages are counted, and nothing is sent about the others', async () => {
    attributes = ' data-pages="/ /hjelp*"';
    const { page, actions } = await open('<a id="e" href="mailto:kunde@eksempel.example">Skriv</a><form><button>Send</button></form>', '/hjelp/priser');
    await page.evaluate(() => ['click', 'submit'].forEach((type) => addEventListener(type, (event) => event.target.closest('a, form') && (type === 'submit' || event.target.closest('a')) && event.preventDefault())));
    await page.click('#e');
    await page.waitForTimeout(1000);
    await page.evaluate(() => { history.pushState({}, '', '/faktura/1042'); document.title = 'Faktura til Kari'; document.body.setAttribute('data-site-meta-kunde', 'Kari'); });
    await page.waitForTimeout(120);
    await page.click('#e');
    await page.click('form button');
    // Code the owner has written still counts, tied to the last open page.
    await page.evaluate(() => window.siteEvent('Opprettet konto', { lead: true }));
    assert.deepEqual(await actions(), ['lead:email', 'lead:Opprettet konto']);
    await page.evaluate(() => { document.body.removeAttribute('data-site-meta-kunde'); history.replaceState({}, '', '/'); });
    await page.waitForTimeout(120);
    attributes = '';
    assert.deepEqual(hits.filter((hit) => hit.type === 'view').map((hit) => hit.url), [`${address(site)}/hjelp/priser`, `${address(site)}/`]);
    assert.equal(hits.filter((hit) => hit.type === 'time').length, 1);
    assert.ok(!/faktura|Kari/i.test(JSON.stringify(hits)));
});

test('time on the page is sent when leaving', async () => {
    const { page } = await open('');
    await page.waitForTimeout(1100);
    await page.goto(`${address(site)}/neste`);
    await page.waitForTimeout(80);
    assert.equal(hits.filter((hit) => hit.type === 'time').length, 1);
});
