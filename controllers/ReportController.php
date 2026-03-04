<?php

namespace app\controllers;

use app\models\Author;
use app\models\Book;

class ReportController extends \yii\web\Controller
{
    public function actionTopAuthors($year = null)
    {
		$authors = Author::find()
			->select(['author.*', 'COUNT(book.id) as books_count'])
			->joinWith('books')
			->andWhere(['book.year' => intval($year ?? date('Y'))])
			->groupBy('author.id')
			->orderBy(['books_count' => SORT_DESC])
			->limit(10)
			->asArray()
			->all();

		return $this->render('top-authors', ['authors' => $authors, 'year' => $year]);
    }
}
