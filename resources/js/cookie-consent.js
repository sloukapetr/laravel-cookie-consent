(function () {
    var state = null;

    function readConfig() {
        var node = document.getElementById('cookie-consent-config');

        if (!node) {
            return null;
        }

        try {
            return JSON.parse(node.textContent || '{}');
        } catch (error) {
            return null;
        }
    }

    function banner() {
        return document.querySelector('.cookie-consent');
    }

    function settings() {
        return document.getElementById('cookie-consent-settings');
    }

    function toggleSettings(open, moveFocus) {
        var bar = banner();
        var panel = settings();
        var button = bar ? bar.querySelector('.cookie-consent__open') : null;

        if (!bar || !panel) {
            return;
        }

        panel.hidden = !open;

        if (open) {
            bar.setAttribute('data-cookie-consent-open', '');
        } else {
            bar.removeAttribute('data-cookie-consent-open');
        }

        if (button) {
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        if (moveFocus === false) {
            return;
        }

        var target = null;

        if (open) {
            target = panel.querySelector('input[type="checkbox"]:not(:disabled)') || panel.querySelector('.cookie-consent__save');
        } else {
            target = button;
        }

        if (target && typeof target.focus === 'function') {
            target.focus();
        }
    }

    function setOpen() {
        var bar = banner();

        if (!bar) {
            var config = readConfig();

            if (config && config.settings) {
                window.location.assign(config.settings);
            }

            return;
        }

        bar.hidden = false;
        toggleSettings(true);
    }

    function closeBanner() {
        var bar = banner();

        if (bar) {
            toggleSettings(false, false);
            bar.hidden = true;
        }
    }

    function showError() {
        var bar = banner();
        var error = bar ? bar.querySelector('.cookie-consent__error') : null;

        if (error) {
            error.hidden = false;
        }
    }

    function parentDomain() {
        var parts = window.location.hostname.split('.');

        if (parts.length < 2) {
            return '';
        }

        return '.' + parts.slice(-2).join('.');
    }

    function cookieNames(name, prefix) {
        var names = [];

        if (!prefix) {
            return [name];
        }

        document.cookie.split(';').forEach(function (part) {
            var found = part.split('=')[0].replace(/^\s+/, '');

            if (found.indexOf(name) === 0) {
                names.push(found);
            }
        });

        return names;
    }

    function deleteCookies(cookies) {
        var domains = ['', window.location.hostname, parentDomain()];

        (cookies || []).forEach(function (cookie) {
            cookieNames(cookie.name, cookie.prefix).forEach(function (name) {
                domains.forEach(function (domain) {
                    document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + (domain ? '; domain=' + domain : '');
                });
            });
        });
    }

    function removeScripts(keys) {
        document.querySelectorAll('script[data-cookie-consent]').forEach(function (node) {
            if (keys.indexOf(node.getAttribute('data-cookie-consent')) !== -1 && node.parentNode) {
                node.parentNode.removeChild(node);
            }
        });
    }

    function insertHtml(html) {
        var template = document.createElement('template');
        template.innerHTML = html;
        Array.prototype.forEach.call(template.content.querySelectorAll('script'), function (oldScript) {
            var script = document.createElement('script');

            Array.prototype.forEach.call(oldScript.attributes, function (attribute) {
                script.setAttribute(attribute.name, attribute.value);
            });

            script.text = oldScript.text;
            document.head.appendChild(script);
        });
    }

    function runJs(items) {
        (items || []).forEach(function (item) {
            if (!item.js) {
                return;
            }

            var script = document.createElement('script');
            script.text = item.js;
            document.head.appendChild(script);
            document.head.removeChild(script);
        });
    }

    function remember(next) {
        state = {
            decision: next.decision || null,
            categories: next.categories || {},
            signals: next.signals || {}
        };
    }

    function publish(next) {
        var config = readConfig() || {};

        window.dataLayer = window.dataLayer || [];

        if (typeof window.gtag === 'function') {
            window.gtag('consent', 'update', next.signals || {});
        }

        var payload = {event: config.event || 'cookie_consent_update'};
        var signals = next.signals || {};
        var categories = next.categories || {};

        Object.keys(signals).forEach(function (key) {
            payload[key] = signals[key];
        });

        payload.categories = categories;
        payload.decision = next.decision || null;
        window.dataLayer.push(payload);
        window.dispatchEvent(new CustomEvent('cookie-consent:updated', {detail: state}));
    }

    function apply(next) {
        if (!next) {
            return;
        }

        deleteCookies(next.cookies);
        removeScripts(next.remove || []);
        runJs(next.revoke);
        (next.scripts || []).forEach(function (script) {
            if (script.html) {
                insertHtml(script.html);
            }
        });
        runJs(next.grant);
        remember(next);
        publish(next);
        closeBanner();
    }

    function selectedCategories(form) {
        var categories = {};

        Array.prototype.forEach.call(form.querySelectorAll('input[type="checkbox"][name^="categories["]'), function (input) {
            var match = input.name.match(/^categories\[(.+)\]$/);

            if (match) {
                categories[match[1]] = input.checked;
            }
        });

        return categories;
    }

    function submit(form, action) {
        var config = readConfig() || {};
        var token = form.querySelector('input[name="_token"]');
        var error = form.querySelector('.cookie-consent__error');

        if (error) {
            error.hidden = true;
        }

        fetch(form.getAttribute('action'), {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token ? token.value : ''
            },
            body: JSON.stringify({
                action: action,
                categories: selectedCategories(form)
            })
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('request failed');
            }

            return response.json();
        }).then(apply).catch(function () {
            showError();
        });
    }

    function track(name, data, category) {
        var current = window.CookieConsent.get();
        var config = readConfig() || {};

        category = category || 'statistics';
        data = data || {};

        if (!current || !current.categories || !current.categories[category]) {
            return;
        }

        window.dataLayer = window.dataLayer || [];
        var payload = {event: name};

        Object.keys(data).forEach(function (key) {
            payload[key] = data[key];
        });

        window.dataLayer.push(payload);

        (config.services || []).forEach(function (service) {
            if (service.category && service.category !== category) {
                return;
            }

            if (service.key === 'google_ads' && service.conversions && service.conversions[name] && service.id && typeof window.gtag === 'function') {
                window.gtag('event', 'conversion', {send_to: service.id + '/' + service.conversions[name]});
            }

            if (service.key === 'meta_pixel' && service.events && service.events[name] && typeof window.fbq === 'function') {
                window.fbq('track', service.events[name], data);
            }

            if (service.key === 'sklik' && service.events && service.events[name] && typeof window.SEM === 'function') {
                var userKeys = ['em', 'ph', 'fn', 'ln', 'ge', 'db', 'ct', 'zp', 'sr', 'country'];
                var user = {};
                var trackData = {};

                Object.keys(data).forEach(function (key) {
                    if (userKeys.indexOf(key) !== -1) {
                        user[key] = data[key];
                    } else {
                        trackData[key] = data[key];
                    }
                });

                if (Object.keys(user).length) {
                    window.SEM('updateUserData', user);
                }

                window.SEM('track', service.events[name], trackData);
            }
        });
    }

    function boot() {
        var config = readConfig();

        if (config && config.decision) {
            remember(config);
        }

        var bar = banner();

        if (!bar || bar.hasAttribute('data-cookie-consent-booted')) {
            return;
        }

        bar.setAttribute('data-cookie-consent-booted', '');

        var form = bar.querySelector('form');
        var button = bar.querySelector('.cookie-consent__open');

        if (button) {
            button.addEventListener('click', function () {
                toggleSettings(true);
            });
        }

        Array.prototype.forEach.call(bar.querySelectorAll('[data-cookie-consent-close]'), function (closeButton) {
            closeButton.addEventListener('click', function () {
                toggleSettings(false);
            });
        });

        if (form && !form.hasAttribute('wire:submit.prevent') && !form.hasAttribute('data-cookie-consent-booted')) {
            form.setAttribute('data-cookie-consent-booted', '');
            form.addEventListener('submit', function (event) {
                var submitter = event.submitter;
                var action = submitter ? submitter.value : 'save';

                if (!action) {
                    return;
                }

                event.preventDefault();
                submit(form, action);
            });
        }
    }

    window.CookieConsent = {
        open: function () {
            setOpen();
        },
        get: function () {
            if (state) {
                return state;
            }

            var config = readConfig();

            if (!config || !config.decision) {
                return null;
            }

            remember(config);

            return state;
        },
        track: track
    };

    function openFromEvent(event) {
        if (event.__cookieConsentOpened) {
            return;
        }

        event.__cookieConsentOpened = true;
        window.CookieConsent.open();
    }

    window.addEventListener('cookie-consent:open-settings', openFromEvent);
    document.addEventListener('cookie-consent:open-settings', openFromEvent);

    document.addEventListener('click', function (event) {
        var link = event.target && event.target.closest ? event.target.closest('[data-cookie-consent-open]:not(.cookie-consent)') : null;

        if (!link) {
            return;
        }

        if (!banner()) {
            return;
        }

        event.preventDefault();
        window.dispatchEvent(new CustomEvent('cookie-consent:open-settings'));
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') {
            return;
        }

        var panel = settings();

        if (!panel || panel.hidden) {
            return;
        }

        toggleSettings(false);
    });

    document.addEventListener('livewire:init', function () {
        if (!window.Livewire || !window.Livewire.on) {
            return;
        }

        window.Livewire.on('cookie-consent-stored', function (payload) {
            var next = payload && payload.state ? payload.state : payload;
            apply(next && next[0] ? next[0] : next);
        });
    });

    document.addEventListener('livewire:navigated', boot);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
}());
