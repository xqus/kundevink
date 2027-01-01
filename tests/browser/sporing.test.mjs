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
        .end(`<title>Priser</title><script defer src="${address(collector)}/k.js" data-nettsted="abc"${attributes}></script>${body}`));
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
            return hits.filter((hit) => ['kundevink', 'hendelse'].includes(hit.k)).map((hit) => `${hit.k}:${hit.e}`);
        },
    };
}

test('a page view keeps campaign tags and drops everything else', async () => {
    const { context } = await open('', '/priser?utm_source=brev&epost=kari@example.com&gclid=hemmelig#del');
    assert.deepEqual(hits, [{ n: 'abc', k: 'visning', u: `${address(site)}/priser?utm_source=brev&annonse=1`, r: '', t: 'Priser' }]);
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
    assert.deepEqual(await actions(), ['kundevink:telefon', 'kundevink:epost']);
});

test('a click tells which part of the page it was in', async () => {
    const { page } = await open(`
        <header><a id="a" href="tel:1">1</a><nav><a id="b" href="mailto:a@b.example">2</a></nav></header>
        <main><article><button id="c" data-kundevink="Chat"><i>3</i></button></article><form id="f"><input name="navn"><button>Send</button></form></main>
        <div role="contentinfo"><div role="navigation"><a id="d" href="#" data-hendelse="Prisliste">4</a></div></div>
        <div class="hemmelig" id="e" data-kundevink="Utenfor">5</div>`);
    await page.evaluate(() => {
        addEventListener('click', (event) => event.target.closest('a') && event.preventDefault());
        addEventListener('submit', (event) => event.preventDefault());
    });
    for (const id of ['#a', '#b', '#c i', '#f button', '#d', '#e']) await page.click(id);
    await page.evaluate(() => window.kundevink('Fra kode'));
    await page.waitForTimeout(80);
    const places = hits.filter((hit) => hit.e).map((hit) => hit.m?.plassering);
    assert.deepEqual(places, ['header', 'header nav', 'main', 'main', 'footer nav', '', undefined]);
});

test('any element can be marked, and a mark replaces the automatic name', async () => {
    const { page, actions } = await open(`
        <button id="a" type="button" data-kundevink="Bestilte befaring"><i>Bestill</i></button>
        <div id="b" data-kundevink="Åpnet chat">Chat</div>
        <a id="c" href="tel:1" data-kundevink="Ringte vakttelefonen">Vakt</a>
        <a id="d" href="#" data-hendelse="Lastet ned prisliste">Prisliste</a>
        <p data-kundevink-ignorer><a id="f" href="tel:2">Internt</a></p>`);
    await page.evaluate(() => addEventListener('click', (event) => event.preventDefault()));
    for (const id of ['#a i', '#b', '#c', '#d', '#f']) await page.click(id);
    await page.evaluate(() => window.kundevink('Booket time'));
    await page.evaluate(() => window.kundevink.hendelse('Spilte film'));
    assert.deepEqual(await actions(), ['kundevink:Bestilte befaring', 'kundevink:Åpnet chat', 'kundevink:Ringte vakttelefonen', 'hendelse:Lastet ned prisliste', 'kundevink:Booket time', 'hendelse:Spilte film']);
});

test('forms count once when they are sent, and never when they are not enquiries', async () => {
    const { page, actions } = await open(`
        <form id="kontakt"><input name="navn" required><button>Send</button></form>
        <form id="tilbud" data-kundevink="Ba om pristilbud"><button>Send</button></form>
        <form id="knapp"><button data-kundevink="Meldte seg på">Send</button></form>
        <form id="sok" role="search"><input name="s"><button>Søk</button></form>
        <form id="inn"><input type="password"><button>Logg inn</button></form>
        <form id="internt" data-kundevink-ignorer><button>Send</button></form>`);
    await page.evaluate(() => addEventListener('submit', (event) => event.preventDefault()));
    await page.click('#kontakt button');
    assert.deepEqual(await actions(), [], 'an incomplete form is not sent');
    await page.fill('#kontakt input', 'Hemmelig Navn');
    for (const id of ['kontakt', 'tilbud', 'knapp', 'sok', 'inn', 'internt']) await page.click(`#${id} button`);
    assert.deepEqual(await actions(), ['kundevink:skjema', 'kundevink:Ba om pristilbud', 'kundevink:Meldte seg på']);
    assert.ok(!JSON.stringify(hits).includes('Hemmelig'), 'field contents are never sent');
});

test('a form tells the text on the button that sent it, and nothing from the fields', async () => {
    const { page } = await open(`
        <form id="a"><input name="navn" value="Hemmelig"><button name="x" value="Hemmelig">\n  Send <b>forespørsel</b> </button><button id="a2">Ring meg</button></form>
        <form id="b" data-kundevink="Tilbud"><input type="submit" value="Få tilbud"></form>
        <form id="c"><button aria-label="Send inn"><svg></svg></button></form>
        <form id="d"><textarea>Hemmelig</textarea><button type="button">Legg ved</button><button>Bestill</button></form>
        <form id="e"><input value="Hemmelig"></form>`);
    await page.evaluate(() => addEventListener('submit', (event) => event.preventDefault()));
    for (const id of ['#a button', '#a2', '#b input', '#c button']) await page.click(id);
    await page.evaluate(() => ['d', 'e'].forEach((id) => document.getElementById(id).requestSubmit()));
    await page.waitForTimeout(80);
    assert.deepEqual(hits.filter((hit) => hit.e).map((hit) => hit.m.knapp), ['Send forespørsel', 'Ring meg', 'Få tilbud', 'Send inn', 'Bestill', undefined]);
    assert.ok(!JSON.stringify(hits).includes('Hemmelig'));
});

test('meta comes from the closest element, the page, the script line and code', async () => {
    attributes = ' data-kundevink-meta-kilde="script" data-kundevink-meta-side="script"';
    const { page } = await open(`<body data-kundevink-meta-side="produkt">
        <section data-kundevink-meta-avdeling="Bergen"><a id="a" href="#" data-kundevink="A" data-kundevink-meta-avdeling="Oslo">A</a><a id="b" href="#" data-hendelse="B">B</a></section>
        <div data-kundevink-visning="Takk" data-kundevink-meta-ordre="stor"></div></body>`);
    attributes = '';
    await page.click('#a');
    await page.click('#b');
    await page.evaluate(() => window.kundevink('C', { side: 'kode', antall: 2, objekt: {}, tom: null }));
    await page.waitForTimeout(80);
    const common = { side: 'produkt', kilde: 'script' };
    assert.deepEqual(hits.map((hit) => [hit.e, hit.m]), [
        [undefined, common],
        ['Takk', { ...common, ordre: 'stor' }],
        ['A', { ...common, avdeling: 'Oslo', plassering: '' }],
        ['B', { ...common, avdeling: 'Bergen', plassering: '' }],
        ['C', { side: 'kode', kilde: 'script', antall: '2' }],
    ]);
});

test('Contact Form 7 counts when the message was sent', async () => {
    const { page, actions } = await open('<div class="wpcf7"><form class="wpcf7-form"><button>Send</button></form></div>');
    await page.evaluate(() => addEventListener('submit', (event) => event.preventDefault()));
    await page.click('button');
    assert.deepEqual(await actions(), []);
    await page.evaluate(() => document.querySelector('.wpcf7').dispatchEvent(new CustomEvent('wpcf7mailsent', { bubbles: true })));
    assert.deepEqual(await actions(), ['kundevink:skjema']);
});

test('a thank-you page counts when it is shown', async () => {
    const { actions } = await open('<div data-kundevink-visning="Fullførte bestilling"></div>');
    assert.deepEqual(await actions(), ['kundevink:Fullførte bestilling']);
});

test('single-page sites count each new address once', async () => {
    const { page, errors } = await open('');
    await page.evaluate(() => { history.pushState({}, '', '/kontakt'); document.title = 'Kontakt'; });
    await page.waitForTimeout(120);
    await page.evaluate(() => history.pushState({}, '', '/kontakt?fane=2'));
    await page.waitForTimeout(120);
    const views = hits.filter((hit) => hit.k === 'visning').map((hit) => [hit.u, hit.t]);
    assert.deepEqual(views, [[`${address(site)}/priser`, 'Priser'], [`${address(site)}/kontakt`, 'Kontakt']]);
    assert.deepEqual(errors, []);
});

test('only the chosen pages are counted, and nothing is sent about the others', async () => {
    attributes = ' data-bare="/ /hjelp*"';
    const { page, actions } = await open('<a id="e" href="mailto:kunde@eksempel.example">Skriv</a><form><button>Send</button></form>', '/hjelp/priser');
    await page.evaluate(() => ['click', 'submit'].forEach((type) => addEventListener(type, (event) => event.target.closest('a, form') && (type === 'submit' || event.target.closest('a')) && event.preventDefault())));
    await page.click('#e');
    await page.waitForTimeout(1000);
    await page.evaluate(() => { history.pushState({}, '', '/faktura/1042'); document.title = 'Faktura til Kari'; document.body.setAttribute('data-kundevink-meta-kunde', 'Kari'); });
    await page.waitForTimeout(120);
    await page.click('#e');
    await page.click('form button');
    // Code the owner has written still counts, tied to the last open page.
    await page.evaluate(() => window.kundevink('Opprettet konto'));
    assert.deepEqual(await actions(), ['kundevink:epost', 'kundevink:Opprettet konto']);
    await page.evaluate(() => { document.body.removeAttribute('data-kundevink-meta-kunde'); history.replaceState({}, '', '/'); });
    await page.waitForTimeout(120);
    attributes = '';
    assert.deepEqual(hits.filter((hit) => hit.k === 'visning').map((hit) => hit.u), [`${address(site)}/hjelp/priser`, `${address(site)}/`]);
    assert.equal(hits.filter((hit) => hit.k === 'tid').length, 1);
    assert.ok(!/faktura|Kari/i.test(JSON.stringify(hits)));
});

test('time on the page is sent when leaving', async () => {
    const { page } = await open('');
    await page.waitForTimeout(1100);
    await page.goto(`${address(site)}/neste`);
    await page.waitForTimeout(80);
    assert.equal(hits.filter((hit) => hit.k === 'tid').length, 1);
});
