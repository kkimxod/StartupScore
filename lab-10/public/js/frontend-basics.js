'use strict';

const searchForm = document.querySelector('#search-form');
const createForm = document.querySelector('#create-form');

const searchButton = searchForm.querySelector('button');
const createButton = createForm.querySelector('button');

const customerList = document.querySelector('#customer-list');
const listMessage = document.querySelector('#list-message');
const createMessage = document.querySelector('#create-message');

function showMessage(element, text, isError = false) {
    element.textContent = text;
    element.classList.toggle('message--error', isError);
}

async function readApiResponse(response) {
    if (response.redirected) {
        throw new Error('Сервер перенаправил запрос. Войдите и обновите страницу.');
    }

    if (response.status >= 500) {
        throw new Error(`Ошибка сервера: HTTP ${response.status}`);
    }

    if (response.status === 204) {
        return null;
    }

    const contentType = response.headers.get('Content-Type') ?? '';

    if (
        !contentType.includes('application/json') &&
        !contentType.includes('application/problem+json')
    ) {
        throw new Error(`Ожидался JSON. Получен ответ HTTP ${response.status}.`);
    }

    const data = await response.json();

    if (!response.ok) {
        const detail =
            data && typeof data.detail === 'string'
                ? data.detail
                : 'Запрос отклонен. Проверьте введенные данные.';

        throw new Error(`HTTP ${response.status}: ${detail}`);
    }

    return data;
}

searchForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (searchButton.disabled) {
        return;
    }

    searchButton.disabled = true;
    customerList.replaceChildren();
    showMessage(listMessage, 'Загрузка...');

    try {
        const fields = new FormData(searchForm);

        const query = new URLSearchParams({
            search: String(fields.get('search') ?? '').trim(),
            page: '1',
            limit: '10'
        });

        const response = await fetch(`${searchForm.action}?${query}`, {
            headers: {
                Accept: 'application/json'
            },
            credentials: 'same-origin'
        });

        const data = await readApiResponse(response);

        if (!data || !Array.isArray(data.data)) {
            throw new Error('API вернул неверный формат списка.');
        }

        for (const customer of data.data) {
            const item = document.createElement('li');
            item.textContent = `${customer.name} - ${customer.email}`;
            customerList.append(item);
        }

        showMessage(
            listMessage,
            data.data.length === 0
                ? 'Клиенты не найдены.'
                : `Показано клиентов: ${data.data.length}.`
        );
    } catch (error) {
        showMessage(
            listMessage,
            error instanceof Error ? error.message : 'Ошибка сети.',
            true
        );
    } finally {
        searchButton.disabled = false;
    }
});

createForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (createButton.disabled || !createForm.reportValidity()) {
        return;
    }

    createButton.disabled = true;
    showMessage(createMessage, 'Сохранение...');

    try {
        const fields = new FormData(createForm);

        const payload = {
            name: String(fields.get('name') ?? '').trim(),
            email: String(fields.get('email') ?? '').trim()
        };

        const response = await fetch(createForm.action, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-Token': createForm.dataset.csrfToken
            },
            body: JSON.stringify(payload)
        });

        await readApiResponse(response);

        createForm.reset();

        showMessage(
            createMessage,
            'Клиент создан. Нажмите «Загрузить клиентов», чтобы обновить список.'
        );
    } catch (error) {
        showMessage(
            createMessage,
            error instanceof Error ? error.message : 'Ошибка сети.',
            true
        );
    } finally {
        createButton.disabled = false;
    }
});

searchButton.disabled = false;
createButton.disabled = false;
