if (!document.documentElement.hasAttribute('data-rc-admin-ready')) {
    document.documentElement.setAttribute('data-rc-admin-ready', '');
    document.addEventListener('click', function (event) {
        const button = event.target.closest('button[data-rc-dialog], button[data-rc-close]');
        if (!button || !button.closest('.rca')) return;
        if (button.hasAttribute('data-rc-close')) {
            button.closest('dialog')?.close();
            return;
        }
        const dialog = document.getElementById(button.dataset.rcDialog);
        if (dialog instanceof HTMLDialogElement && !dialog.open) dialog.showModal();
    });
}

if (!document.documentElement.hasAttribute('data-rc-forms')) {
    document.documentElement.setAttribute('data-rc-forms', '');
    document.addEventListener('click', event => {
        const tile = event.target.closest('.rca-picker [data-art]');
        if (!tile) return;
        const picker = tile.closest('.rca-picker');
        picker.querySelector('[name=image]').value = '';
        picker.querySelector('[name=cover]').value = tile.dataset.art;
        picker.querySelectorAll('[data-art]').forEach(el => el.setAttribute('aria-pressed', String(el === tile)));
    });
    document.addEventListener('input', event => {
        const field = event.target;
        const picker = field.closest('.rca-picker');
        if (!picker) return;
        if (field.name === 'cover') picker.querySelector('[name=image]').value = '';
        const file = picker.querySelector('[name=image]').files[0];
        picker.querySelector('[name=image]').setCustomValidity(file?.size > 3145728 ? 'Максимум 3 МБ' : '');
        picker.querySelectorAll('[data-art]').forEach(el => el.setAttribute('aria-pressed',String(!file && el.dataset.art === field.value)));
    });
    document.addEventListener('submit', async event => {
        const form = event.target;
        const pane = form.closest('#renacases-admin-pane');
        if (!pane || form.method !== 'post' || new URL(form.action).origin !== location.origin) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        if (pane.hasAttribute('aria-busy')) return;
        pane.setAttribute('aria-busy', 'true');
        const message = form.querySelector('[role=alert]') || document.createElement('p');
        message.setAttribute('role', 'alert');
        message.textContent = '';
        (form.querySelector('footer') || form).prepend(message);
        try {
            const data = new FormData(form);
            const button = event.submitter;
            if (button?.name) data.set(button.name, button.value);
            const response = await fetch(form.action, {method:'POST', body:data, mode:'same-origin'});
            if (response.status === 403) {
                const fresh = await fetch('/admin/renacases', {cache:'no-store', mode:'same-origin'});
                const doc = new DOMParser().parseFromString(await fresh.text(), 'text/html');
                const token = doc.querySelector('#renacases-admin-pane input[name="_csrf_token"]')?.value;
                if (fresh.ok && token) {
                    pane.querySelectorAll('input[name="_csrf_token"]').forEach(field => field.value = token);
                    message.textContent = 'Запит відхилено. Токен оновлено. Спробуйте зберегти ще раз.';
                } else message.textContent = 'Перевірте права доступу або увійдіть у новій вкладці.';
                return;
            }
            const url = new URL(response.url);
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = doc.getElementById('renacases-admin-pane');
            if (!response.ok || !next) throw new Error();
            if (url.searchParams.has('invalid') || url.searchParams.has('unavailable')) {
                message.textContent = 'Перевірте поля, унікальність адреси та дати показу.';
                return;
            }
            if (!pane.isConnected) return;
            pane.replaceWith(next);
            window.htmx?.process(next);
            history.replaceState(history.state, '', url);
        } catch {
            message.textContent = 'Збереження не підтверджено. Перевірте дані в новій вкладці.';
        } finally {
            pane.removeAttribute('aria-busy');
        }
    }, true);
}
