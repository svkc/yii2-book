<?php

namespace app\models;

use Yii;
use yii\web\UploadedFile;

/**
 *
 * @property int $id
 * @property string $title
 * @property int $year
 * @property string|null $description
 * @property string $isbn
 * @property string|null $cover_image
 *
 * @property Author[] $authors
 * @property BookAuthor[] $bookAuthors
 */
class Book extends \yii\db\ActiveRecord
{
	public $authorIds = [];
    public $coverImageFile;

    public static function tableName()
    {
        return 'book';
    }

    public function rules()
    {
        return [
            [['title', 'year', 'isbn'], 'required'],
            [['year'], 'integer'],
			[['description'], 'string'],
            [['title', 'cover_image'], 'string', 'max' => 255],
			[['description', 'cover_image'], 'default', 'value' => null],
            [['isbn'], 'string', 'max' => 20],
            [['isbn'], 'unique'],
			[['authorIds'], 'safe'],
            [['coverImageFile'], 'file', 'skipOnEmpty' => true, 'extensions' => 'png, jpg, jpeg'],
        ];
    }

    public function attributeLabels()
    {
        return [
			'id' => 'ID',
            'title' => 'Название',
            'year' => 'Год издания',
            'description' => 'Описание',
            'isbn' => 'ISBN',
            'cover_image' => 'Обложка',
            'authorIds' => 'Авторы',
            'coverImageFile' => 'Фото обложки',
        ];
    }

    public function getAuthors()
    {
        return $this->hasMany(Author::class, ['id' => 'author_id'])->viaTable('book_author', ['book_id' => 'id']);
    }
		
	public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            $this->processCoverImage();
            return true;
        }
        return false;
    }

    public function afterSave($insert, $changedAttributes)
    {
        parent::afterSave($insert, $changedAttributes);
        
        $currentAuthors = $this->getAuthors()->select('id')->column();
        $newAuthors = $this->authorIds ?: [];
        $remove = array_diff($currentAuthors, $newAuthors);
        if (!empty($remove)) {
            BookAuthor::deleteAll(['book_id' => $this->id, 'author_id' => $remove]);
        }
        foreach (array_diff($newAuthors, $currentAuthors) as $aid) {
            (new BookAuthor([
                            'book_id' => $this->id,
                            'author_id' => $aid
            ]))->save();
        }
        
        if ($insert && !empty($this->authorIds)) {
            $subscriptions = Subscription::find()->where(['author_id' => $this->authorIds])->groupBy('phone')->all();
            foreach ($subscriptions as $subscription) {
          			$this->sendNotification($subscription, $this);
       		}
        }
    }

    public function afterDelete()
    {
        parent::afterDelete();
        $this->deleteCoverImage();
        BookAuthor::deleteAll(['book_id' => $this->id]);
    }

	protected function processCoverImage()
    {
        $path = Yii::getAlias('@webroot/uploads/');
        $this->coverImageFile = UploadedFile::getInstance($this, 'coverImageFile');
        if ($this->coverImageFile) {
            $this->deleteCoverImage();
            if (!file_exists($path)) {
                mkdir($path, 0777, true);
            }
            $filename = Yii::$app->security->generateRandomString() . '.' . $this->coverImageFile->extension;
            $filepath = $path . $filename;

            $this->cover_image = $this->coverImageFile->saveAs($filepath) ? '/uploads/' . $filename : null;
        }
    }

    protected function deleteCoverImage()
    {
        if ($this->cover_image && file_exists(Yii::getAlias('@webroot') . $this->cover_image)) {
            unlink(Yii::getAlias('@webroot') . $this->cover_image);
        }
    }

	protected function sendNotification($subscription, $book)
	{
	    $apiKey = getenv('smsApiKey');
	    if (empty($apiKey)) {
            Yii::error('Sms gateway not configured', 'sms-notification');
            return;
        }
		$message = "Новая книга автора: {$book->title} ({$book->year})";
		//send sms
        Yii::info("SMS sent to {$subscription->phone}: {operation result}", 'sms-notification');
	}
}
