export function createNotificationApi(root) {
    const csrfBody = () => {
        const body = new URLSearchParams();
        body.set(root.dataset.csrfName || '', root.dataset.csrfHash || '');

        return body;
    };

    const updateCsrf = payload => {
        if (! payload || ! payload.csrf) {
            return;
        }

        root.dataset.csrfName = payload.csrf.name;
        root.dataset.csrfHash = payload.csrf.hash;
    };

    const getJson = url => fetch(url.toString(), {
        headers: { Accept: 'application/json' },
    }).then(response => response.ok ? response.json() : null);

    const post = url => fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: csrfBody(),
    }).then(response => response.ok ? response.json() : null);

    const load = beforeId => {
        const url = new URL(root.dataset.listUrl || '/notifications', window.location.origin);

        if (beforeId) {
            url.searchParams.set('before_id', String(beforeId));
        }

        return getJson(url);
    };

    const poll = latestId => {
        if (! root.dataset.pollUrl) {
            return Promise.resolve(null);
        }

        const url = new URL(root.dataset.pollUrl, window.location.origin);
        url.searchParams.set('after_id', String(latestId));

        return getJson(url);
    };

    const markRead = id => {
        if (! id) {
            return Promise.resolve(null);
        }

        const template = root.dataset.markReadUrlTemplate || '/notifications/mark-read/__ID__';

        return post(template.replace('__ID__', String(id)));
    };

    const markAllRead = () => post(root.dataset.markAllUrl || '/notifications/mark-all-read');

    return {
        load,
        markAllRead,
        markRead,
        poll,
        updateCsrf,
    };
}
