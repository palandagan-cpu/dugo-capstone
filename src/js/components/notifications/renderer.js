export function createNotificationRenderer({ root, onMarkRead, onOpen }) {
    const list = root.querySelector('[data-notification-list]');
    const countBadge = root.querySelector('[data-notification-count]');
    const summary = root.querySelector('[data-notification-summary]');
    const empty = root.querySelector('[data-notification-empty]');
    const loadMore = root.querySelector('[data-notification-load-more]');
    const renderedIds = new Set();
    let nextBeforeId = null;
    let latestId = 0;

    const isSameOriginUrl = url => {
        if (!url || url === '#') {
            return false;
        }

        try {
            const parsed = new URL(url, window.location.origin);
            return parsed.origin === window.location.origin
                && (parsed.protocol === 'http:' || parsed.protocol === 'https:');
        } catch {
            return false;
        }
    };

    const updateCount = unread => {
        if (! countBadge || ! summary) {
            return;
        }

        countBadge.textContent = String(unread);
        countBadge.classList.toggle('d-none', unread === 0);
        summary.textContent = unread === 0 ? 'No unread alerts' : `${unread} unread alert${unread === 1 ? '' : 's'}`;
    };

    const updateLoadMore = payload => {
        if (! loadMore) {
            return;
        }

        nextBeforeId = payload && payload.next_before_id ? Number(payload.next_before_id) : null;
        loadMore.classList.toggle('d-none', ! Boolean(payload && payload.has_more && nextBeforeId));
        loadMore.disabled = false;
        loadMore.textContent = 'Load more';
    };

    const updateEmpty = () => {
        if (empty && list) {
            empty.classList.toggle('d-none', list.querySelectorAll('[data-notification-item]').length > 0);
        }
    };

    const notificationElement = item => {
        const wrapper = document.createElement('div');
        wrapper.className = `notification-item ${item.is_read ? '' : 'unread'}`;
        wrapper.dataset.notificationItem = String(item.id);

        const link = document.createElement('a');

        link.href = item.url || '#';
        link.className = 'notification-link';
        link.addEventListener('click', event => {
            const safeUrl = isSameOriginUrl(item.url);

            if (! safeUrl) {
                event.preventDefault();
                onMarkRead(Number(item.id || 0));
                return;
            }

            event.preventDefault();
            onOpen(item);
        });

        const title = document.createElement('span');
        title.className = 'notification-title';
        title.textContent = item.title || 'Notification';

        const message = document.createElement('span');
        message.className = 'notification-message';
        message.textContent = item.message || '';

        link.append(title, message);

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-link btn-sm notification-mark-read';
        button.textContent = 'Read';
        button.disabled = Boolean(item.is_read);
        button.addEventListener('click', event => {
            event.preventDefault();
            onMarkRead(Number(item.id || 0));
        });

        wrapper.append(link, button);

        return wrapper;
    };

    const renderItems = (items, append = false) => {
        if (! list) {
            return;
        }

        if (! append) {
            list.querySelectorAll('[data-notification-item]').forEach(item => item.remove());
            renderedIds.clear();
        }

        items.forEach(item => {
            const id = Number(item.id || 0);

            if (renderedIds.has(id)) {
                return;
            }

            latestId = Math.max(latestId, id);
            renderedIds.add(id);
            list.appendChild(notificationElement(item));
        });

        updateEmpty();
    };

    const applyPayload = (payload, append = false) => {
        updateCount(Number(payload.unread || 0));
        renderItems(Array.isArray(payload.items) ? payload.items : [], append);
        updateLoadMore(payload);
    };

    const setLoadMoreLoading = isLoading => {
        if (! loadMore) {
            return;
        }

        loadMore.disabled = isLoading;
        loadMore.textContent = isLoading ? 'Loading...' : 'Load more';
    };

    return {
        applyPayload,
        getLatestId: () => latestId,
        getNextBeforeId: () => nextBeforeId,
        loadMore,
        setLatestId: id => {
            latestId = Math.max(latestId, Number(id || 0));
        },
        setLoadMoreLoading,
        updateCount,
    };
}
