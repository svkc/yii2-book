<?php

namespace app\models;


/**
 *
 * @property int $id
 * @property int $author_id
 * @property string $phone
 *
 */
class Subscription extends \yii\db\ActiveRecord
{
    public static function tableName()
    {
        return 'subscription';
    }

    public function rules()
    {
		return [
			[['author_id', 'phone'], 'required'],
			[['author_id', 'created_at'], 'integer'],
			[['phone'], 'string', 'max' => 20],
			[['phone'], 'match',
				'pattern' => '/^\+7-\d{3}-\d{3}-\d{2}-\d{2}$/',
				'message' => 'Номер телефона должен быть в формате +7-XXX-XXX-XX-XX'
			],
			[['phone'],
				'unique',
				'targetAttribute' => ['author_id', 'phone'],
				'message' => 'Вы уже подписаны на этого автора',
				'when' => function($model) {
					$model->phone = self::normalizePhone($model->phone);
					return true;
				}
			],
		];
    }

	public function beforeSave($insert)
	{
		if (parent::beforeSave($insert)) {
			$this->phone = self::normalizePhone($this->phone);
			
			$exists = Subscription::find()->where(['author_id' => $this->author_id, 'phone' => $this->phone])->exists();
				
			if ($exists) {
				$this->addError('phone', 'Вы уже подписаны на этого автора с данным номером телефона');
				return false;
			}
			
			return true;
		}
		return false;
	}
	
	public static function normalizePhone($phone)
	{
		return preg_replace('/[^\d+]/', '', $phone);
	}		

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'author_id' => 'Автор',
            'phone' => 'Телефон',
        ];
    }
}
