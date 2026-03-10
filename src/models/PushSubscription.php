<?php

namespace iguazoft\push\models;

use yii\db\ActiveRecord;

/**
 * Modelo ActiveRecord para suscripciones push.
 *
 * @property int         $id
 * @property int|null    $user_id
 * @property string      $endpoint
 * @property string      $auth
 * @property string      $p256dh
 * @property int         $created_at
 */
class PushSubscription extends ActiveRecord
{
    public static function tableName(): string
    {
        return 'push_subscriptions';
    }

    public function rules(): array
    {
        return [
            [['endpoint', 'auth', 'p256dh'], 'required'],
            [['user_id'], 'integer'],
            [['endpoint'], 'string'],
            [['auth', 'p256dh'], 'string', 'max' => 512],
            [['created_at'], 'integer'],
            [['endpoint', 'user_id'], 'unique', 'targetAttribute' => ['endpoint', 'user_id']],
        ];
    }

    public function beforeSave($insert): bool
    {
        if ($insert) {
            $this->created_at = time();
        }
        return parent::beforeSave($insert);
    }
}
