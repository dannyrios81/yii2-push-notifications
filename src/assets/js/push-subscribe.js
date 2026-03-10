/**
 * push-subscribe.js — drios/yii2-push-notifications
 *
 * Gestiona el registro del Service Worker, solicitud de permisos,
 * suscripción/desuscripción al Push API y sincronización del botón.
 */

(function () {
    'use strict';

    // ─── Utilidades ──────────────────────────────────────────────────────────

    /**
     * Convierte una clave pública VAPID (Base64 URL-safe) a Uint8Array.
     * Requerido por pushManager.subscribe().
     */
    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64  = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const raw     = window.atob(base64);
        return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
    }

    /**
     * Envía una petición JSON al servidor.
     */
    async function postJson(url, payload) {
        const response = await fetch(url, {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify(payload),
        });
        return response.json();
    }

    // ─── Lógica principal ─────────────────────────────────────────────────────

    /**
     * Inicializa todos los botones con [data-push-subscribe] de la página.
     */
    async function initPushButtons() {
        if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
            // Navegador no soporta push — ocultar botones
            document.querySelectorAll('[data-push-subscribe]').forEach((btn) => {
                btn.style.display = 'none';
            });
            return;
        }

        const buttons = document.querySelectorAll('[data-push-subscribe]');
        if (!buttons.length) return;

        for (const btn of buttons) {
            await initButton(btn);
        }
    }

    async function initButton(btn) {
        const swUrl          = btn.dataset.swUrl;
        const subscribeUrl   = btn.dataset.subscribeUrl;
        const unsubscribeUrl = btn.dataset.unsubscribeUrl;
        const vapidKeyUrl    = btn.dataset.vapidKeyUrl;
        const labelDefault   = btn.dataset.labelDefault   || 'Activar notificaciones';
        const labelSubscribed= btn.dataset.labelSubscribed|| 'Desactivar notificaciones';
        const labelLoading   = btn.dataset.labelLoading   || 'Procesando...';

        // Registrar el Service Worker
        let registration;
        try {
            registration = await navigator.serviceWorker.register(swUrl, { scope: '/' });
            await navigator.serviceWorker.ready;
        } catch (err) {
            console.error('[Push] Error al registrar Service Worker:', err);
            return;
        }

        // Verificar si ya existe una suscripción activa
        const existing = await registration.pushManager.getSubscription();
        updateButton(btn, !!existing, labelDefault, labelSubscribed);

        // Manejador del click
        btn.addEventListener('click', async () => {
            btn.disabled = true;
            btn.textContent = labelLoading;

            const current = await registration.pushManager.getSubscription();

            if (current) {
                // Desuscribir
                await handleUnsubscribe(current, unsubscribeUrl);
                updateButton(btn, false, labelDefault, labelSubscribed);
            } else {
                // Suscribir
                const success = await handleSubscribe(registration, subscribeUrl, vapidKeyUrl, btn);
                updateButton(btn, success, labelDefault, labelSubscribed);
            }

            btn.disabled = false;
        });
    }

    async function handleSubscribe(registration, subscribeUrl, vapidKeyUrl, btn) {
        // Solicitar permiso al usuario
        const permission = await Notification.requestPermission();
        if (permission !== 'granted') {
            console.warn('[Push] Permiso denegado por el usuario.');
            return false;
        }

        // Obtener la clave pública VAPID
        let vapidPublicKey = window.__pushVapidKey || null;
        if (!vapidPublicKey) {
            try {
                const res  = await fetch(vapidKeyUrl);
                const data = await res.json();
                vapidPublicKey = data.publicKey;
            } catch (err) {
                console.error('[Push] No se pudo obtener la clave VAPID:', err);
                return false;
            }
        }

        // Suscribir al Push Manager del navegador
        let subscription;
        try {
            subscription = await registration.pushManager.subscribe({
                userVisibleOnly:      true,
                applicationServerKey: urlBase64ToUint8Array(vapidPublicKey),
            });
        } catch (err) {
            console.error('[Push] Error al suscribir:', err);
            return false;
        }

        // Enviar la suscripción al servidor
        const subJson = subscription.toJSON();
        try {
            const result = await postJson(subscribeUrl, {
                endpoint: subJson.endpoint,
                keys:     subJson.keys,
            });
            if (!result.success) {
                console.error('[Push] El servidor rechazó la suscripción:', result);
                return false;
            }
        } catch (err) {
            console.error('[Push] Error al guardar la suscripción en el servidor:', err);
            return false;
        }

        return true;
    }

    async function handleUnsubscribe(subscription, unsubscribeUrl) {
        // Cancelar en el navegador
        try {
            await subscription.unsubscribe();
        } catch (err) {
            console.error('[Push] Error al cancelar suscripción en navegador:', err);
        }

        // Notificar al servidor
        try {
            await postJson(unsubscribeUrl, { endpoint: subscription.endpoint });
        } catch (err) {
            console.error('[Push] Error al notificar desuscripción al servidor:', err);
        }
    }

    function updateButton(btn, isSubscribed, labelDefault, labelSubscribed) {
        btn.textContent = isSubscribed ? labelSubscribed : labelDefault;
        btn.setAttribute('aria-pressed', isSubscribed ? 'true' : 'false');
        btn.dataset.pushActive = isSubscribed ? '1' : '0';
    }

    // ─── Arranque ─────────────────────────────────────────────────────────────

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPushButtons);
    } else {
        initPushButtons();
    }

})();
