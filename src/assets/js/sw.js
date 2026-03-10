/**
 * Service Worker para Web Push Notifications — drios/yii2-push-notifications
 *
 * Este archivo debe ser servido desde el controlador PushController::actionSw()
 * con la cabecera: Service-Worker-Allowed: /
 *
 * Eso le permite tener scope global (/) aunque se registre desde /push/push/sw.
 */

'use strict';

// ─── Instalación ─────────────────────────────────────────────────────────────

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(clients.claim());
});

// ─── Recepción de Push ────────────────────────────────────────────────────────

self.addEventListener('push', (event) => {
    if (!event.data) return;

    let data;
    try {
        data = event.data.json();
    } catch (e) {
        data = { title: 'Notificación', body: event.data.text() };
    }

    const title   = data.title  || 'Notificación';
    const options = {
        body:    data.body   || '',
        icon:    data.icon   || null,
        badge:   data.badge  || null,
        image:   data.image  || null,
        tag:     data.tag    || 'push-notification',
        // vibrate reproduce vibración en dispositivos compatibles
        vibrate: [200, 100, 200],
        // El navegador reproducirá el sonido del sistema automáticamente
        silent:  false,
        data: {
            url: data.url || '/',
        },
    };

    // Limpiar campos nulos para no pasar undefined a la API
    Object.keys(options).forEach((k) => {
        if (options[k] === null || options[k] === undefined) {
            delete options[k];
        }
    });

    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

// ─── Click en la notificación ─────────────────────────────────────────────────

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const targetUrl = event.notification.data && event.notification.data.url
        ? event.notification.data.url
        : '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            // Si ya hay una pestaña abierta con esa URL, enfocarla
            for (const client of windowClients) {
                if (client.url === targetUrl && 'focus' in client) {
                    return client.focus();
                }
            }
            // Si no, abrir una nueva pestaña
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});

// ─── Cierre de notificación ───────────────────────────────────────────────────

self.addEventListener('notificationclose', (event) => {
    // Puede usarse para analytics si se desea
});
