<?php

namespace iguazoft\push;

/**
 * Módulo Push para Yii2.
 *
 * Expone el PushController en la ruta /push/...
 */
class Module extends \yii\base\Module
{
    public $controllerNamespace = 'iguazoft\push\controllers';

    public function init(): void
    {
        parent::init();
    }
}
