<?php

namespace common\models;

use common\enums\image\KindEnum;
use common\enums\image\TypeEnum;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\BaseActiveRecord;

/**
 * This is the model class for table "{{%set_image}}".
 *
 * @property int         $id
 * @property string      $url
 * @property int         $set_id
 * @property string      $type
 * @property int|null    $status
 * @property string      $kind
 * @property string      $hash
 * @property string      $created_at
 * @property string|null $updated_at
 *
 * @property Set         $set
 */
class SetImage extends ActiveRecord
{
    /**
     * @return array
     */
    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class'      => TimestampBehavior::class,
                'attributes' => [
                    BaseActiveRecord::EVENT_BEFORE_INSERT => ['created_at'],
                    BaseActiveRecord::EVENT_BEFORE_UPDATE => ['updated_at'],
                ],
                'value'      => date("Y-m-d H:i:s"),
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return '{{%set_image}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['url', 'set_id', 'type'], 'required'],
            [['set_id', 'status'], 'integer'],
            [['created_at', 'updated_at'], 'safe'],
            [['url'], 'string', 'max' => 255],
            [['hash'], 'string', 'max' => 50],
            [['kind', 'type'], 'string', 'max' => 30],
            [['set_id'], 'exist', 'skipOnError' => true, 'targetClass' => Set::class, 'targetAttribute' => ['set_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'id'         => 'ID',
            'url'        => 'Url',
            'set_id'     => 'Set ID',
            'type'       => 'Type',
            'status'     => 'Status',
            'hash'       => 'Hash',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Gets query for [[Set]].
     *
     * @return ActiveQuery
     */
    public function getSet(): ActiveQuery
    {
        return $this->hasOne(Set::class, ['id' => 'set_id']);
    }

    public static function getOrCreate(Set $set, TypeEnum $type, KindEnum $kind, string $url): self
    {
        $image = self::findOne(['type' => $type->value, 'set_id' => $set->id, 'hash' => md5($url)]);
        if (!$image) {
            $image = new self();
            $image->type = $type->value;
            $image->kind = $kind->value;
            $image->set_id = $set->id;
            $image->hash = md5($url);
        }

        $image->url = $url;
        $image->save();

        return $image;
    }

    /**
     * Ready-made small version (about 240 px) on the Brickset image server. Its address
     * follows from the full one, so nothing is stored. Views must fall back to the full
     * photo when it does not load (see js/set-gallery.js).
     */
    public function getThumbUrl(): string
    {
        $url = (string)$this->url;
        if (!str_starts_with($url, 'https://images.brickset.com/sets/')) {
            return $url;
        }
        if (str_contains($url, '/sets/images/')) {
            return str_replace('/sets/images/', '/sets/small/', $url);
        }

        return (string)preg_replace('~(/sets/AdditionalImages/[^/]+/)([^/]+)\.(jpe?g|png)$~i', '$1tn_$2_$3.jpg', $url);
    }

    public function isMain(): bool
    {
        return KindEnum::tryFrom($this->kind) === KindEnum::MAIN;
    }
}
