(() => {
    'use strict';

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let activeRequest = null;

    function showError(message) {
        const content = document.querySelector('.content');
        if (!content) return;
        content.querySelector('.notice[data-client-error]')?.remove();
        const notice = document.createElement('div');
        notice.className = 'notice';
        notice.dataset.clientError = 'true';
        notice.setAttribute('role', 'alert');
        notice.textContent = message;
        content.prepend(notice);
    }

    function render(html, url, pushHistory) {
        const nextDocument = new DOMParser().parseFromString(html, 'text/html');
        const nextShell = nextDocument.querySelector('.shell');
        const currentShell = document.querySelector('.shell');
        if (!nextShell || !currentShell) {
            throw new Error('服务器返回了无法识别的页面，请刷新后重试。');
        }

        const replace = () => {
            currentShell.replaceWith(nextShell);
            document.title = nextDocument.title;
        };

        if (!reduceMotion.matches && document.startViewTransition) {
            document.startViewTransition(replace);
        } else {
            replace();
        }

        if (pushHistory) history.pushState(null, '', url);
        const heading = document.querySelector('.heading h2, .success h2');
        if (heading) {
            heading.tabIndex = -1;
            heading.focus({ preventScroll: true });
        }
        window.scrollTo({ top: 0, behavior: reduceMotion.matches ? 'auto' : 'smooth' });
    }

    async function navigate(url, options = {}) {
        if (activeRequest) activeRequest.abort();
        const controller = new AbortController();
        activeRequest = controller;

        const card = document.querySelector('.card');
        const form = options.form;
        const submitter = options.submitter;
        const originalLabel = submitter?.textContent;
        card?.classList.add('is-loading');
        card?.setAttribute('aria-busy', 'true');
        form?.querySelectorAll('button').forEach(button => { button.disabled = true; });
        if (submitter) submitter.textContent = '正在处理，请稍候...';

        try {
            const response = await fetch(url, {
                method: options.method || 'GET',
                body: options.body,
                signal: controller.signal,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'KaiBlogInstaller' }
            });
            if (!response.ok) throw new Error(`请求失败（HTTP ${response.status}），请稍后重试。`);
            render(await response.text(), url, options.pushHistory !== false);
        } catch (error) {
            if (error.name !== 'AbortError') {
                showError(error.message || '网络连接失败，请检查服务后重试。');
            }
        } finally {
            if (activeRequest === controller) activeRequest = null;
            card?.classList.remove('is-loading');
            card?.removeAttribute('aria-busy');
            form?.querySelectorAll('button').forEach(button => { button.disabled = false; });
            if (submitter && originalLabel) submitter.textContent = originalLabel;
        }
    }

    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        event.preventDefault();
        navigate(form.getAttribute('action') || window.location.href, {
            method: (form.getAttribute('method') || 'POST').toUpperCase(),
            body: new FormData(form),
            form,
            submitter: event.submitter
        });
    });

    document.addEventListener('click', event => {
        const link = event.target.closest('a[href^="?step="]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        navigate(link.href);
    });

    window.addEventListener('popstate', () => {
        navigate(window.location.href, { pushHistory: false });
    });
})();
