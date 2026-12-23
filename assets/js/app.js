function showMessage(message, kind) {
    const host = document.querySelector('.content, .login-card');
    if (!host) return;

    let notice = host.querySelector('.flash');
    if (!notice) {
        notice = document.createElement('div');
        host.prepend(notice);
    }

    notice.className = `flash ${kind || 'error'}`;
    notice.textContent = message;
}

function updatePageFromHtml(html, url, restoreSearchFocus = false, replaceHistory = false) {
    const active = document.activeElement;
    const activeName = restoreSearchFocus && active instanceof HTMLInputElement ? active.name : '';
    const cursor = activeName ? active.selectionStart : null;
    const nextPage = new DOMParser().parseFromString(html, 'text/html');
    const currentContent = document.querySelector('.content');
    const nextContent = nextPage.querySelector('.content');

    if (!currentContent || !nextContent) {
        window.location.assign(url);
        return;
    }

    currentContent.innerHTML = nextContent.innerHTML;
    const currentHeading = document.querySelector('.topbar h1');
    const nextHeading = nextPage.querySelector('.topbar h1');
    if (currentHeading && nextHeading) currentHeading.textContent = nextHeading.textContent;

    document.title = nextPage.title;
    if (replaceHistory) {
        window.history.replaceState({}, '', url);
    } else {
        window.history.pushState({}, '', url);
    }

    if (activeName) {
        const replacement = Array.from(currentContent.querySelectorAll('[name]'))
            .find(element => element.name === activeName && element.closest('[data-ajax-search]'));
        if (replacement) {
            replacement.focus({ preventScroll: true });
            if (typeof cursor === 'number' && replacement instanceof HTMLInputElement) {
                replacement.setSelectionRange(cursor, cursor);
            }
        }
    }
}

const searchTimers = new WeakMap();
let pageRequestSequence = 0;

document.addEventListener('input', event => {
    const form = event.target.closest('form[data-ajax-search]');
    if (!form || event.target.tagName !== 'INPUT') return;

    clearTimeout(searchTimers.get(form));
    searchTimers.set(form, setTimeout(() => form.requestSubmit(), 250));
});

document.addEventListener('change', event => {
    const form = event.target.closest('form[data-ajax-search]');
    if (form && event.target.tagName === 'SELECT') form.requestSubmit();
});

document.addEventListener('submit', async event => {
    const form = event.target;
    if (event.defaultPrevented) return;
    if (!(form instanceof HTMLFormElement) || form.dataset.ajax === 'false') return;

    event.preventDefault();
    const method = (form.method || 'get').toUpperCase();
    const button = form.querySelector('button[type="submit"], button:not([type])');
    if (button) button.disabled = true;

    try {
        const headers = { 'X-Requested-With': 'XMLHttpRequest' };
        const targetUrl = form.getAttribute('action') || window.location.href;

        if (method === 'GET') {
            const url = new URL(targetUrl, window.location.href);
            Array.from(url.searchParams.keys())
                .filter(key => /^p(?:_|$)/.test(key))
                .forEach(key => url.searchParams.delete(key));
            new FormData(form).forEach((value, key) => url.searchParams.set(key, String(value)));
            const requestId = ++pageRequestSequence;
            const response = await fetch(url, { headers, credentials: 'same-origin' });
            if (requestId !== pageRequestSequence) return;
            if (!response.ok) throw new Error('The request failed. Please try again.');
            const isLiveSearch = form.matches('[data-ajax-search]');
            updatePageFromHtml(await response.text(), url, isLiveSearch, isLiveSearch);
            return;
        }

        const response = await fetch(targetUrl, {
            method,
            body: new FormData(form),
            headers: { ...headers, Accept: 'application/json' },
            credentials: 'same-origin'
        });
        const responseText = await response.text();
        let result;
        try {
            result = JSON.parse(responseText);
        } catch {
            const message = response.status >= 500
                ? 'The server hit a PHP error. Details were written to php-error.log; refresh the page and try again.'
                : 'The server returned an unexpected response. Refresh the page and try again.';
            throw new Error(message);
        }

        if (!response.ok || !result.ok) {
            showMessage(result.message || 'The operation could not be completed.', 'error');
            return;
        }

        if (result.redirect) {
            window.location.assign(result.redirect);
        } else {
            showMessage(result.message || 'Done.', 'success');
        }
    } catch (error) {
        showMessage(error.message || 'The request failed. Please try again.', 'error');
    } finally {
        if (button && document.contains(button)) button.disabled = false;
    }
});

document.addEventListener('click', event => {
    const bookToggle = event.target.closest('[data-toggle-book-form]');
    if (bookToggle) {
        const panel = document.getElementById('book-form');
        if (!panel) return;
        panel.hidden = !panel.hidden;
        bookToggle.setAttribute('aria-expanded', String(!panel.hidden));
        bookToggle.textContent = panel.hidden ? '+ Add new book' : 'Close book form';
        if (!panel.hidden) {
            panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            panel.querySelector('[name="title"]')?.focus({ preventScroll: true });
        }
        return;
    }

    const pageLink = event.target.closest('.pager a');
    if (pageLink && pageLink.origin === window.location.origin) {
        event.preventDefault();
        const requestId = ++pageRequestSequence;
        fetch(pageLink.href, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(async response => {
            if (requestId !== pageRequestSequence) return;
            if (!response.ok) throw new Error('Could not load that page. Please try again.');
            updatePageFromHtml(await response.text(), new URL(pageLink.href));
        }).catch(error => showMessage(error.message, 'error'));
        return;
    }

    const button = event.target.closest('[data-password-toggle]');
    if (!button) return;

    const input = document.getElementById(button.dataset.passwordToggle);
    if (!input) return;

    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    button.textContent = visible ? 'Hide' : 'Show';
    button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
});

window.addEventListener('popstate', () => window.location.reload());
