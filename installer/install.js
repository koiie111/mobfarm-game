'use strict';
const form = document.getElementById('wizard');
if (form) {
    const button = document.getElementById('start');
    const message = document.getElementById('message');
    const progress = document.getElementById('progress');
    form.elements.url.value = new URL('.', location.href).href;
    button.disabled = false;
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (button.disabled) return;
        const data = new FormData(form);
        for (const field of form.elements) field.disabled = true;
        message.className = '';
        message.textContent = 'Проверяем настройки и создаём таблицы…';
        progress.hidden = false;
        progress.removeAttribute('value');
        try {
            let previous = 0;
            while (true) {
                const response = await fetch(location.href, {method:'POST', body:data, redirect:'error'});
                const result = await response.json();
                if (result.error) {
                    message.className = 'error';
                    message.textContent = result.error;
                    return;
                }
                if (!response.ok || !(result.done > previous && result.done <= result.total)) throw new Error();
                previous = result.done;
                progress.max = result.total;
                progress.value = previous;
                message.textContent = result.message || 'Применено обновлений: ' + result.done + ' из ' + result.total;
                if (result.done === result.total) break;
            }
            form.reset();
            form.hidden = true;
            document.getElementById('success').hidden = false;
            window.scrollTo(0, 0);
        } catch {
            message.className = 'error';
            message.textContent = 'Связь с сервером прервалась. Проверьте, открывается ли игра. Если установка не завершилась, повторите её в этой вкладке.';
        } finally {
            if (!form.hidden) {
                for (const field of form.elements) field.disabled = false;
                button.textContent = 'Повторить попытку';
                progress.hidden = true;
            }
        }
    });
}
