import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.data('lampiranFieldBuilder', (initialFields = [], builderId = 'field-builder') => {
    let fieldId = 0;

    const makeField = (label = '', type = 'text') => ({
        id: `field-${Date.now()}-${fieldId++}`,
        key: '',
        label,
        type,
        required: false,
        options: [],
        children: [],
    });

    const normalizeFields = (fields, scope = 'root') => (Array.isArray(fields) ? fields : []).map((field, index) => ({
        id: `${scope}-${index}`,
        key: field.key || '',
        label: field.label || '',
        type: field.type || 'text',
        required: field.required === true,
        options: Object.entries(field.options || {}).map(([key, label], optionIndex) => ({
            id: `${scope}-${index}-option-${optionIndex}`,
            key,
            label: String(label),
        })),
        children: normalizeFields(field.fields, `${scope}-${index}`),
    }));

    const fieldKeyFromLabel = (label, fallback) => {
        let key = String(label || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '_')
            .replace(/^_+|_+$/g, '');
        if (!/^[a-z]/.test(key)) {
            key = `field_${key}`;
        }
        return key || fallback;
    };

    const uniqueKey = (key, usedKeys) => {
        let candidate = key;
        let suffix = 2;
        while (usedKeys.has(candidate)) {
            candidate = `${key}_${suffix++}`;
        }
        usedKeys.add(candidate);
        return candidate;
    };

    return {
        fields: normalizeFields(initialFields, builderId),
        addField() {
            this.fields.push(makeField());
        },
        removeField(index) {
            this.fields.splice(index, 1);
        },
        addChild(field) {
            field.children.push(makeField());
        },
        removeChild(field, index) {
            field.children.splice(index, 1);
        },
        addOption(field) {
            field.options.push({
                id: `option-${Date.now()}-${fieldId++}`,
                key: '',
                label: '',
            });
        },
        removeOption(field, index) {
            field.options.splice(index, 1);
        },
        fieldTypeChanged(field) {
            if (field.type === 'repeater' && field.children.length === 0) {
                this.addChild(field);
            }
        },
        serializeFields(fields) {
            const usedKeys = new Set();
            return fields.map((field, index) => {
                const key = uniqueKey(field.key || fieldKeyFromLabel(field.label, `field_${index + 1}`), usedKeys);
                const result = {
                    key,
                    label: field.label.trim(),
                    type: field.type,
                    required: Boolean(field.required),
                };

                if (field.type === 'select') {
                    const usedOptionKeys = new Set();
                    result.options = Object.fromEntries(
                        field.options
                            .filter((option) => option.label.trim() !== '')
                            .map((option, optionIndex) => [
                                uniqueKey(option.key || fieldKeyFromLabel(option.label, `option_${optionIndex + 1}`), usedOptionKeys),
                                option.label.trim(),
                            ]),
                    );
                }

                if (field.type === 'repeater') {
                    result.fields = this.serializeFields(field.children);
                }

                return result;
            });
        },
        serialize() {
            return JSON.stringify(this.serializeFields(this.fields));
        },
    };
});

window.bpmpCopyText = async function (text, callback) {
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(text);
        } else {
            const area = document.createElement('textarea');
            area.value = text;
            area.style.position = 'fixed';
            area.style.left = '-9999px';
            document.body.appendChild(area);
            area.select();
            document.execCommand('copy');
            document.body.removeChild(area);
        }
        if (typeof callback === 'function') {
            callback(true);
        }
    } catch {
        if (typeof callback === 'function') {
            callback(false);
        }
    }
};

window.bpmpRedirectToLoginIfExpired = function (response) {
    const loginUrl = document.querySelector('meta[name="login-url"]')?.content;
    if (!loginUrl) {
        return false;
    }

    if ([401, 419].includes(response.status)) {
        window.location.assign(loginUrl);
        return true;
    }

    if (response.redirected) {
        const login = new URL(loginUrl, window.location.href);
        const destination = new URL(response.url, window.location.href);
        if (destination.origin === login.origin && destination.pathname === login.pathname) {
            window.location.assign(response.url);
            return true;
        }
    }

    return false;
};

const loadPaginatedList = async (url, list, pushHistory = true) => {
    const requestId = String(Number(list.dataset.requestId || 0) + 1);
    list.dataset.requestId = requestId;
    list.setAttribute('aria-busy', 'true');
    const error = list.querySelector('[data-pagination-error]');
    if (error) {
        error.textContent = '';
        error.classList.add('hidden');
    }

    try {
        const response = await fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
        });
        if (window.bpmpRedirectToLoginIfExpired(response)) {
            return;
        }
        if (!response.ok) {
            throw new Error(`Request failed with status ${response.status}`);
        }

        const documentText = await response.text();
        const nextDocument = new DOMParser().parseFromString(documentText, 'text/html');
        const nextList = [...nextDocument.querySelectorAll('[data-ajax-list]')]
            .find((element) => element.dataset.ajaxList === list.dataset.ajaxList);
        if (!nextList) {
            throw new Error('Paginated list was not found in the response');
        }
        if (!list.isConnected || list.dataset.requestId !== requestId) {
            return;
        }

        list.replaceWith(nextList);
        if (pushHistory) {
            window.history.pushState({}, '', url);
        }
        syncFilterForms(url);
        syncFilterTabs(url);
    } catch (requestError) {
        if (!list.isConnected || list.dataset.requestId !== requestId) {
            return;
        }
        console.error('Unable to load paginated list.', requestError);
        const currentError = list.querySelector('[data-pagination-error]');
        if (currentError) {
            currentError.textContent = 'Daftar gagal dimuat. Periksa koneksi lalu coba lagi.';
            currentError.classList.remove('hidden');
        }
    } finally {
        if (list.isConnected && list.dataset.requestId === requestId) {
            list.removeAttribute('aria-busy');
        }
    }
};

const getAjaxList = (name) => [...document.querySelectorAll('[data-ajax-list]')]
    .find((element) => element.dataset.ajaxList === name);

const syncFilterForms = (url) => {
    const targetUrl = new URL(url, window.location.href);

    document.querySelectorAll('form[data-ajax-filter]').forEach((form) => {
        if (new URL(form.action, window.location.href).pathname !== targetUrl.pathname) {
            return;
        }

        form.reset();
        [...form.elements].forEach((element) => {
            if (!element.name) {
                return;
            }

            if (!targetUrl.searchParams.has(element.name)) {
                if (element.type === 'checkbox' || element.type === 'radio') {
                    element.checked = false;
                } else if (element.type === 'search' || element.type === 'text' || element.type === 'hidden') {
                    element.value = '';
                } else if (element.tagName === 'SELECT') {
                    element.selectedIndex = 0;
                }
                return;
            }

            const value = targetUrl.searchParams.get(element.name);
            if (element.type === 'checkbox' || element.type === 'radio') {
                element.checked = element.value === value;
            } else {
                element.value = value;
            }
        });
    });
};

const syncFilterTabs = (url) => {
    const targetUrl = new URL(url, window.location.href);
    document.querySelectorAll('[data-filter-tab-group]').forEach((tab) => {
        const group = tab.dataset.filterTabGroup;
        const tabs = [...document.querySelectorAll(`[data-filter-tab-group="${group}"]`)];
        const queryKey = tab.dataset.filterTabQuery;
        const defaultValue = tab.dataset.filterTabDefault;
        const activeValue = targetUrl.searchParams.get(queryKey) || defaultValue;

        tabs.forEach((item) => {
            const active = item.dataset.filterTabValue === activeValue;
            item.classList.toggle('border-[#1B4F72]', active);
            item.classList.toggle('text-[#1B4F72]', active);
            item.classList.toggle('border-transparent', !active);
            item.classList.toggle('text-[#475569]', !active);
            item.classList.toggle('hover:text-[#0F172A]', !active);
        });
    });
};

document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-ajax-filter]');
    if (!form) {
        return;
    }

    event.preventDefault();
    const list = getAjaxList(form.dataset.ajaxFilter);
    if (!list) {
        return;
    }

    const url = new URL(form.action, window.location.href);
    for (const [key, value] of new FormData(form).entries()) {
        if (typeof value === 'string' && value !== '') {
            url.searchParams.set(key, value);
        }
    }

    const pagination = list.querySelector('[data-pagination-controls]');
    const pageName = pagination?.dataset.pageName;
    if (pageName) {
        url.searchParams.delete(pageName);
    }
    const perPage = pagination?.dataset.perPage;
    if (perPage) {
        url.searchParams.set('per_page', perPage);
    }

    loadPaginatedList(url.toString(), list);
});

document.addEventListener('change', (event) => {
    const form = event.target.closest('form[data-ajax-filter]');
    if (form && event.target.tagName === 'SELECT') {
        form.requestSubmit();
    }
});

document.addEventListener('input', (event) => {
    const form = event.target.closest('form[data-ajax-filter]');
    if (!form || !['search', 'text'].includes(event.target.type)) {
        return;
    }

    window.clearTimeout(Number(form.dataset.filterTimeout));
    form.dataset.filterTimeout = window.setTimeout(() => form.requestSubmit(), 300);
});

document.addEventListener('click', (event) => {
    const filterLink = event.target.closest('[data-filter-reset], [data-ajax-filter-link]');
    if (!filterLink) {
        return;
    }

    const listName = filterLink.dataset.filterReset || filterLink.dataset.ajaxFilterLink;
    const list = getAjaxList(listName);
    if (!list) {
        return;
    }

    event.preventDefault();
    const url = new URL(filterLink.href, window.location.href);
    if (filterLink.dataset.ajaxFilterLink) {
        const pagination = list.querySelector('[data-pagination-controls]');
        if (pagination?.dataset.pageName) {
            url.searchParams.delete(pagination.dataset.pageName);
        }
        if (pagination?.dataset.perPage) {
            url.searchParams.set('per_page', pagination.dataset.perPage);
        }
    }

    loadPaginatedList(url.toString(), list);
    if (filterLink.dataset.filterTabGroup) {
        syncFilterTabs(url);
    }
});

document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-pagination-links] a');
    const list = link?.closest('[data-ajax-list]');
    if (!link || !list || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    event.preventDefault();
    loadPaginatedList(link.href, list);
});

document.addEventListener('change', (event) => {
    const selector = event.target.closest('[data-pagination-size]');
    const list = selector?.closest('[data-ajax-list]');
    if (!selector || !list) {
        return;
    }

    const url = new URL(window.location.href);
    url.searchParams.set('per_page', selector.value);
    const pagination = list.querySelector('[data-pagination-controls]');
    if (pagination?.dataset.pageName) {
        url.searchParams.delete(pagination.dataset.pageName);
    }
    document.querySelectorAll('form[data-ajax-filter]').forEach((form) => {
        if (form.dataset.ajaxFilter !== list.dataset.ajaxList) {
            return;
        }

        let input = form.querySelector('input[name="per_page"]');
        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'per_page';
            form.appendChild(input);
        }
        input.value = selector.value;
    });
    loadPaginatedList(url.toString(), list);
});

window.addEventListener('popstate', () => {
    const list = document.querySelector('[data-ajax-list]');
    if (list) {
        loadPaginatedList(window.location.href, list, false);
    }
});

Alpine.start();
