/*
 * Sporingskode. Setter ingen informasjonskapsler og lagrer ingenting i nettleseren.
 * Leser aldri innholdet i skjemafelter.
 *
 * <script defer src="https://…/k.js" data-site="ID"></script>
 *
 * Tell bare noen sider, for eksempel når resten krever innlogging:
 * data-pages="/ /priser /hjelp*"
 *
 * Eldre navn virker fortsatt: data-nettsted, data-bare, data-kundevink*, data-hendelse og kundevink().
 */
(function (w, d) {
    'use strict';

    var script = d.currentScript || d.querySelector('script[data-site][src*="/k.js"], script[data-nettsted]');
    if (!script || (w.siteEvent && w.siteEvent.ready) || navigator.webdriver) return;

    var url = new URL(script.src);
    var site = script.getAttribute('data-site') || script.getAttribute('data-nettsted') || url.searchParams.get('nettsted');
    var endpoint = url.origin + '/h';
    if (!site) return;

    var only = (script.getAttribute('data-pages') || script.getAttribute('data-bare') || '').split(/[\s,]+/).filter(Boolean);
    // Each with its older name.
    var MARKED = '[data-site-event]:not(form), [data-kundevink]:not(form), [data-hendelse]:not(form)';
    var SHOWN = '[data-site-event-view], [data-kundevink-visning]';
    var IGNORED = '[data-site-ignore], [data-kundevink-ignorer]';
    var lastPath = null;
    // The address of the last page that may be counted. Nothing is ever sent about the others.
    var current = location.origin + '/';
    var counting = false;
    var visibleSince = null;

    function mayCount(path) {
        return !only.length || only.some(function (rule) {
            return rule.slice(-1) === '*' ? path.indexOf(rule.slice(0, -1)) === 0 : path === rule;
        });
    }

    // Only campaign tags are kept from the address. Everything else in the query is dropped here.
    function page() {
        var from = new URLSearchParams(location.search);
        var keep = new URLSearchParams();
        ['utm_source', 'utm_medium', 'utm_campaign'].forEach(function (key) {
            if (from.get(key)) keep.set(key, from.get(key));
        });
        if (['gclid', 'gbraid', 'wbraid', 'msclkid'].some(function (key) { return from.has(key); })) keep.set('annonse', '1');
        var query = keep.toString();
        return location.origin + location.pathname + (query ? '?' + query : '');
    }

    // Origin and path are enough to name the source.
    function referrer(value) {
        try {
            return value ? new URL(value).origin : '';
        } catch (e) {
            return '';
        }
    }

    function send(type, extra) {
        var data = { site: site, type: type, url: current };
        for (var key in extra) data[key] = extra[key];
        if (data.meta && !Object.keys(data.meta).length) delete data.meta;
        var body = JSON.stringify(data);
        if (w.fetch && 'keepalive' in Request.prototype) {
            fetch(endpoint, { method: 'POST', body: body, keepalive: true, mode: 'no-cors', credentials: 'omit' }).catch(function () {});
        } else if (navigator.sendBeacon) {
            navigator.sendBeacon(endpoint, body);
        }
    }

    function flushTime() {
        if (visibleSince === null) return;
        var seconds = Math.round((Date.now() - visibleSince) / 1000);
        visibleSince = null;
        if (seconds > 0) send('time', { seconds: seconds });
    }

    function view(from, hiddenTitle) {
        flushTime();
        lastPath = location.pathname;
        counting = mayCount(lastPath);
        if (!counting) return;
        current = page();
        visibleSince = d.visibilityState === 'visible' ? Date.now() : null;
        send('view', { referrer: referrer(from), title: d.title === hiddenTitle ? '' : d.title, meta: metaFor(d.body) });
        var shown = d.querySelectorAll(SHOWN);
        for (var i = 0; i < shown.length; i++) {
            var name = shown[i].getAttribute('data-site-event-view');
            if (name === null) track(shown[i].getAttribute('data-kundevink-visning'), true, null, null, metaFor(shown[i]));
            else track(name, isLead(shown[i]), null, null, metaFor(shown[i]));
        }
    }

    // A lead is a kundevink. Other events are counted on their own.
    // The element, when there is one, tells which part of the page was used. The button is the one that sent a form.
    function track(name, lead, element, button, own) {
        // Code can run on a page that is not counted. Then nothing is read from that page.
        var meta = metaFor(element || (counting ? d.body : null));
        if (element) set(meta, 'placement', place(element));
        var text = button && label(button);
        if (text) set(meta, 'button', text);
        for (var key in own) {
            delete meta[key];
            set(meta, key, own[key]);
        }
        send('event', { name: cut(String(name || 'Annet').trim(), 100) || 'Annet', lead: !!lead, meta: meta });
    }

    // Never half an emoji or half a rare character, which could not be read by the server.
    function cut(text, length) {
        return text.slice(0, length).replace(/[\uD800-\uDBFF]$/, '');
    }

    // Keeps the first value for a key, so the closest element wins.
    function set(meta, key, value) {
        if (!meta[key] && /^(string|number|boolean)$/.test(typeof value)) meta[key] = cut(String(value).trim(), 100);
    }

    // data-site-meta-plan="Pro" on the element, anything around it, or the script itself.
    function metaFor(element) {
        var meta = {};
        for (var node = element; node; node = parent(node)) read(node, meta);
        read(script, meta);
        return meta;
    }
    function read(node, meta) {
        for (var i = 0; i < node.attributes.length; i++) {
            var found = /^data-(?:site|kundevink)-meta-(.+)$/.exec(node.attributes[i].name);
            if (found) set(meta, found[1], node.attributes[i].value);
        }
    }
    function parent(node) {
        return node.parentElement || (node.getRootNode && node.getRootNode().host);
    }

    function isSubmit(element) {
        return element.type === 'submit' || element.type === 'image';
    }

    // The text on a submit button, never anything typed in the form.
    function label(button) {
        if (!isSubmit(button)) return '';
        var text = button.localName === 'button' ? button.textContent : button.type === 'image' ? button.alt : button.value;
        return cut((text.trim() || button.getAttribute('aria-label') || '').replace(/\s+/g, ' ').trim(), 60);
    }

    // Some forms are sent by code that does not say which button was used. Then it is the first one.
    function submitButton(form) {
        return Array.prototype.filter.call(form.querySelectorAll('button, input'), isSubmit)[0];
    }

    // "footer nav" for a link in a menu in the footer. Only the names of these parts are sent.
    var roles = { banner: 'header', navigation: 'nav', main: 'main', complementary: 'aside', contentinfo: 'footer', dialog: 'dialog' };
    function place(element) {
        var parts = [];
        for (var node = element; node; node = parent(node)) {
            var part = roles[node.getAttribute('role')] || node.localName;
            if (/^(header|nav|main|aside|footer|dialog)$/.test(part) && parts.indexOf(part) < 0) parts.unshift(part);
        }
        return parts.join(' ');
    }

    // Returns true when the element carries the owner's own code.
    function marked(element, button) {
        var name = element.getAttribute('data-site-event');
        var lead = isLead(element);
        if (name === null) {
            lead = element.hasAttribute('data-kundevink');
            name = element.getAttribute(lead ? 'data-kundevink' : 'data-hendelse');
        }
        if (name === null) return false;
        track(name, lead, element, button);
        return true;
    }

    function isLead(element) {
        return element.hasAttribute('data-site-lead') && element.getAttribute('data-site-lead') !== 'false';
    }

    function target(event) {
        var node = event.composedPath ? event.composedPath()[0] : event.target;
        return node && node.closest ? node : node && node.parentElement;
    }

    function onClick(event) {
        var element = target(event);
        if (!counting || !element || (event.type === 'auxclick' && event.button !== 1)) return;
        if (element.closest(IGNORED)) return;

        // Submit buttons are counted when the form is actually sent.
        var button = element.closest('button, input');
        if (button && button.form && isSubmit(button)) return;

        var own = element.closest(MARKED);
        if (own) {
            marked(own);
            return;
        }

        var link = element.closest('a[href]');
        if (!link) return;
        var href = link.getAttribute('href').trim().toLowerCase();
        if (href.indexOf('tel:') === 0) track('phone', true, link);
        else if (href.indexOf('mailto:') === 0) track('email', true, link);
    }

    // Searches, logins, carts and blog comments are not enquiries.
    function isEnquiry(form) {
        return !form.matches('[role=search], .cart, .woocommerce-cart-form, #commentform')
            && !form.closest('[role=search]')
            && !form.querySelector('input[type=password], input[type=search], input[name=s], input[name=q]');
    }

    function onSubmit(event) {
        var form = event.target;
        if (!counting || !form || !form.closest || form.closest(IGNORED)) return;
        var button = event.submitter;
        if (button && button.matches(IGNORED)) return;
        // Contact Form 7 tells us when the message was sent, so wait for that.
        if (form.matches('.wpcf7-form') && event.type === 'submit') return;
        var used = button || submitButton(form);
        if ((button && marked(button, button)) || marked(form, used)) return;
        if (isEnquiry(form)) track('form', true, form, used);
    }

    d.addEventListener('click', onClick, true);
    d.addEventListener('auxclick', onClick, true);
    d.addEventListener('submit', onSubmit, true);
    d.addEventListener('wpcf7mailsent', function (event) {
        var form = event.target.matches('form') ? event.target : event.target.querySelector('form');
        if (!counting || !form || form.closest(IGNORED)) return;
        var used = submitButton(form);
        if (!marked(form, used)) track('form', true, form, used);
    });

    d.addEventListener('visibilitychange', function () {
        if (d.visibilityState === 'hidden') flushTime();
        else if (counting && visibleSince === null) visibleSince = Date.now();
    });
    w.addEventListener('pagehide', flushTime);
    w.addEventListener('pageshow', function (event) {
        if (event.persisted) view('');
    });

    // Single-page sites change the address without loading a new page.
    ['pushState', 'replaceState'].forEach(function (method) {
        var original = history[method];
        history[method] = function () {
            original.apply(history, arguments);
            changed();
        };
    });
    w.addEventListener('popstate', changed);
    function changed() {
        // The title of a page that is not counted may still be showing, and must not be sent.
        var hiddenTitle = counting ? null : d.title;
        // Wait a moment so that the page can set its new title.
        setTimeout(function () {
            if (location.pathname !== lastPath) view('', hiddenTitle);
        }, 50);
    }

    // siteEvent('Booked', { lead: true, meta: { plan: 'Pro' } })
    var waiting = (w.siteEvent && w.siteEvent.q) || [];
    w.siteEvent = function (name, options) {
        options = options || {};
        track(name, options.lead, null, null, options.meta);
    };
    w.siteEvent.ready = true;

    var older = (w.kundevink && w.kundevink.q) || [];
    w.kundevink = function (name, meta) { track(name, true, null, null, meta); };
    w.kundevink.hendelse = function (name, meta) { track(name, false, null, null, meta); };

    function start() {
        view(d.referrer);
        for (var i = 0; i < waiting.length; i++) w.siteEvent.apply(null, waiting[i]);
        for (i = 0; i < older.length; i++) w.kundevink.apply(null, older[i]);
    }
    if (d.prerendering) d.addEventListener('prerenderingchange', start, { once: true });
    else start();
})(window, document);
