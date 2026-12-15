(() => {
    const picker = document.querySelector('.customer-picker');
    const codeInput = picker.querySelector('input[name="customer_code"]');
    const optionList = picker.querySelector('.suggestions');
    const nameLabel = picker.querySelector('.customer-name');
    const searchUrl = picker.dataset.searchUrl;
    const SEARCH_DELAY_MS = 250;

    let suggestions = [];
    let highlightedIndex = -1;
    let searchTimer = null;
    let pendingRequest = null;

    function closeList() {
        optionList.hidden = true;
        codeInput.setAttribute('aria-expanded', 'false');
        highlightedIndex = -1;
    }

    function renderList() {
        optionList.innerHTML = '';

        if (suggestions.length === 0) {
            const emptyItem = document.createElement('li');
            emptyItem.className = 'empty';
            emptyItem.textContent = 'Pelanggan tidak ditemukan';
            optionList.appendChild(emptyItem);
        }

        suggestions.forEach((customer, index) => {
            const item = document.createElement('li');
            item.setAttribute('role', 'option');
            item.dataset.index = index;
            item.classList.toggle('active', index === highlightedIndex);

            const code = document.createElement('strong');
            code.textContent = customer.customer_code;
            const name = document.createElement('span');
            name.textContent = customer.name;
            const city = document.createElement('small');
            city.textContent = customer.city ?? '';

            item.append(code, name, city);
            optionList.appendChild(item);
        });

        optionList.hidden = false;
        codeInput.setAttribute('aria-expanded', 'true');
    }

    function selectCustomer(customer) {
        codeInput.value = customer.customer_code;
        nameLabel.textContent = customer.name + (customer.city ? ', ' + customer.city : '');
        closeList();
    }

    async function searchCustomers(keyword) {
        pendingRequest?.abort();
        pendingRequest = new AbortController();

        try {
            const response = await fetch(searchUrl + '?q=' + encodeURIComponent(keyword), {
                signal: pendingRequest.signal,
            });
            const result = await response.json();

            if (codeInput.value.trim() !== keyword) {
                return;
            }

            suggestions = result.customers ?? [];
            highlightedIndex = suggestions.length > 0 ? 0 : -1;
            renderList();
        } catch (error) {
            if (error.name !== 'AbortError') {
                closeList();
            }
        }
    }

    codeInput.addEventListener('input', () => {
        const keyword = codeInput.value.trim();
        nameLabel.textContent = '';
        clearTimeout(searchTimer);

        if (keyword.length < 2) {
            pendingRequest?.abort();
            closeList();
            return;
        }

        searchTimer = setTimeout(() => searchCustomers(keyword), SEARCH_DELAY_MS);
    });

    codeInput.addEventListener('keydown', (event) => {
        if (optionList.hidden || suggestions.length === 0) {
            if (event.key === 'Escape') {
                closeList();
            }
            return;
        }

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const step = event.key === 'ArrowDown' ? 1 : -1;
            highlightedIndex = (highlightedIndex + step + suggestions.length) % suggestions.length;
            renderList();
        } else if (event.key === 'Enter' || event.key === 'Tab') {
            if (highlightedIndex >= 0) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                }
                selectCustomer(suggestions[highlightedIndex]);
            }
        } else if (event.key === 'Escape') {
            closeList();
        }
    });

    optionList.addEventListener('mousedown', (event) => {
        event.preventDefault();
        const item = event.target.closest('li[role="option"]');

        if (item !== null) {
            selectCustomer(suggestions[Number(item.dataset.index)]);
        }
    });

    codeInput.addEventListener('blur', closeList);
})();
