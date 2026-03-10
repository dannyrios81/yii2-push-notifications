<?php

namespace iguazoft\push\widgets;

use iguazoft\push\PushNotificationsAsset;
use yii\base\Widget;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\web\View;

/**
 * PushSubscribe — Widget para activar/desactivar notificaciones push.
 *
 * Renderiza un botón que registra el Service Worker, solicita permisos
 * al navegador y subscribe/desuscribe al usuario.
 *
 * Uso básico:
 * ```php
 * echo \iguazoft\push\widgets\PushSubscribe::widget();
 * ```
 *
 * Con opciones:
 * ```php
 * echo \iguazoft\push\widgets\PushSubscribe::widget([
 *     'buttonLabel'     => 'Activar notificaciones',
 *     'subscribedLabel' => 'Notificaciones activadas',
 *     'buttonOptions'   => ['class' => 'btn btn-primary'],
 * ]);
 * ```
 */
class PushSubscribe extends Widget
{
    /** @var string Texto del botón cuando NO está suscrito */
    public string $buttonLabel = 'Activar notificaciones';

    /** @var string Texto del botón cuando SÍ está suscrito */
    public string $subscribedLabel = 'Desactivar notificaciones';

    /** @var string Texto mostrado mientras se procesa */
    public string $loadingLabel = 'Procesando...';

    /** @var array Opciones HTML del botón */
    public array $buttonOptions = [];

    /** @var string URL del Service Worker (controlador de la extensión) */
    public string $swUrl = '/push/push/sw';

    /** @var string URL para guardar la suscripción */
    public string $subscribeUrl = '/push/push/subscribe';

    /** @var string URL para eliminar la suscripción */
    public string $unsubscribeUrl = '/push/push/unsubscribe';

    /** @var string URL para obtener la clave pública VAPID */
    public string $vapidKeyUrl = '/push/push/vapid-key';

    /**
     * Clave pública VAPID (se lee automáticamente del componente `push` si no se especifica).
     * @var string
     */
    public string $vapidPublicKey = '';

    /** @var array Opciones del contenedor externo */
    public array $containerOptions = [];

    public function init(): void
    {
        parent::init();

        if (!isset($this->buttonOptions['id'])) {
            $this->buttonOptions['id'] = $this->getId() . '-btn';
        }

        Html::addCssClass($this->buttonOptions, 'push-subscribe-btn');

        // Leer clave pública del componente si no se pasó explícitamente
        if ($this->vapidPublicKey === '' && \Yii::$app->has('push')) {
            $this->vapidPublicKey = \Yii::$app->get('push')->vapidPublicKey;
        }
    }

    public function run(): string
    {
        PushNotificationsAsset::register($this->view);

        $this->registerClientScript();

        $buttonId = $this->buttonOptions['id'];

        Html::addCssClass($this->containerOptions, 'push-subscribe-container');

        return Html::tag(
            'div',
            Html::button(
                Html::encode($this->buttonLabel),
                array_merge($this->buttonOptions, [
                    'data-push-subscribe'      => '1',
                    'data-subscribe-url'       => \yii\helpers\Url::to($this->subscribeUrl),
                    'data-unsubscribe-url'     => \yii\helpers\Url::to($this->unsubscribeUrl),
                    'data-sw-url'              => $this->swUrl,
                    'data-vapid-key-url'       => \yii\helpers\Url::to($this->vapidKeyUrl),
                    'data-label-default'       => $this->buttonLabel,
                    'data-label-subscribed'    => $this->subscribedLabel,
                    'data-label-loading'       => $this->loadingLabel,
                ])
            ),
            $this->containerOptions
        );
    }

    private function registerClientScript(): void
    {
        // Exponer la clave pública VAPID si está disponible directamente (evita llamada extra)
        if ($this->vapidPublicKey !== '') {
            $key = Json::encode($this->vapidPublicKey);
            $this->view->registerJs(
                "window.__pushVapidKey = {$key};",
                View::POS_HEAD
            );
        }
    }
}
