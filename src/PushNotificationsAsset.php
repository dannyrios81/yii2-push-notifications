<?php

namespace iguazoft\push;

use yii\web\AssetBundle;

/**
 * Asset bundle para Web Push Notifications.
 *
 * Registra el script cliente (push-subscribe.js) que gestiona
 * el Service Worker y la suscripción del usuario.
 */
class PushNotificationsAsset extends AssetBundle
{
    public $sourcePath = '@iguazoft/push/assets';

    public $js = [
        'js/push-subscribe.js',
    ];

    public $jsOptions = [
        'defer' => true,
    ];

    public $depends = [];
}
