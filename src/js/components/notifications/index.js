// Notification component orchetration

import { createNotificationApi } from "./api";
import {
  createNotificationAlerts,
  requestBrowserNotificationPermission,
} from "./alerts";
import { createNotificationRenderer } from "./renderer";
import {
  addNotificationAudioUnlockListeners,
  unlockNotificationAudio,
} from "./sound";

export function initNotifications() {
  const root = document.querySelector('[data-notifications="true"]');

  if (!root) {
    return;
  }

  const trigger = root.querySelector('[data-bs-toggle="dropdown"]');
  const markAll = root.querySelector("[data-notification-mark-all]");
  const toastContainer = document.querySelector("[data-notification-toasts]");
  const api = createNotificationApi(root);
  const seenIds = new Set();

  const openNotificationUrl = (item) => {
    if (!item.url || item.url === '#') {
      return;
    }

    try {
      const parsed = new URL(item.url, window.location.origin);
      if (parsed.origin === window.location.origin
          && (parsed.protocol === 'http:' || parsed.protocol === 'https:')) {
        window.location.href = parsed.href;
      }
    } catch {
      // invalid URL, do not navigate
    }
  };

  const markRead = (id) => {
    if (!id) {
      return Promise.resolve(null);
    }

    return api
      .markRead(id)
      .then((payload) => {
        if (payload) {
          api.updateCsrf(payload);
          renderer.applyPayload(payload, false);
        }

        return payload;
      })
      .catch(() => {});
  };

  const markReadAndOpen = (item) => {
    const id = Number(item.id || 0);

    if (!id) {
      openNotificationUrl(item);
      return;
    }

    let opened = false;
    const openOnce = () => {
      if (opened) {
        return;
      }

      opened = true;
      openNotificationUrl(item);
    };

    window.setTimeout(openOnce, 350);
    markRead(id).finally(() => {
      openOnce();
    });
  };

  const renderer = createNotificationRenderer({
    root,
    onMarkRead: markRead,
    onOpen: markReadAndOpen,
  });

  const alerts = createNotificationAlerts({
    markReadAndOpen,
    toastContainer,
  });

  const load = (append = false) => {
    const beforeId = append ? renderer.getNextBeforeId() : null;

    if (append && beforeId) {
      renderer.setLoadMoreLoading(true);
    }

    return api
      .load(beforeId)
      .then((payload) => {
        if (payload) {
          api.updateCsrf(payload);
          renderer.applyPayload(payload, append);
          renderer.setLatestId(renderer.getLatestId());
        }

        return payload;
      })
      .catch(() => {
        renderer.setLoadMoreLoading(false);
        return null;
      });
  };

  const pollForNotifications = () => {
    api
      .poll(renderer.getLatestId())
      .then((payload) => {
        if (!payload) {
          return;
        }

        api.updateCsrf(payload);
        renderer.updateCount(Number(payload.unread || 0));

        const items = Array.isArray(payload.items) ? payload.items : [];
        items.forEach((item) => {
          const id = Number(item.id || 0);

          if (!id || seenIds.has(id)) {
            return;
          }

          seenIds.add(id);
          renderer.setLatestId(id);
          alerts.showRealtimeNotification(item);
        });

        renderer.setLatestId(Number(payload.latest_id || 0));

        if (items.length > 0) {
          load();
        }
      })
      .catch(() => {})
      .finally(() => {
        const interval = document.visibilityState === "visible" ? 30000 : 60000;
        window.setTimeout(pollForNotifications, interval);
      });
  };

  if (markAll) {
    markAll.addEventListener("click", () => {
      api
        .markAllRead()
        .then((payload) => {
          if (payload) {
            api.updateCsrf(payload);
            renderer.applyPayload(payload, false);
          }
        })
        .catch(() => {});
    });
  }

  if (renderer.loadMore) {
    renderer.loadMore.addEventListener("click", () => {
      load(true);
    });
  }

  if (trigger) {
    trigger.addEventListener("click", () => {
      unlockNotificationAudio();
      requestBrowserNotificationPermission();
    });
  }

  addNotificationAudioUnlockListeners();

  load().finally(() => {
    const startPolling = () => {
      window.setTimeout(pollForNotifications, 30000);
    };

    if (document.readyState === "complete") {
      startPolling();
      return;
    }

    window.addEventListener("load", startPolling, { once: true });
  });
}
