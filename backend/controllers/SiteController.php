<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Link;
use app\models\LinkCreateForm;
use yii\web\Controller;
use yii\web\ErrorAction;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class SiteController extends Controller
{

    /**
     * {@inheritdoc}
     */
    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
            ],
        ];
    }

    public function actionIndex(): string
    {
        $form = new LinkCreateForm();
        $link = null;

        if ($this->request->isPost && $form->load($this->request->post())) {
            $link = $form->createLink();
        }

        return $this->render('index', [
            'form' => $form,
            'link' => $link,
        ]);
    }


    /**
     * Разворачивает короткую ссылку в исходный адрес.
     *
     * Редирект намеренно 302, а не 301: постоянный браузер кэширует намертво,
     * и повторные переходы до сервера уже не доходят — считать клики стало бы
     * нечем. По той же причине явно запрещаем кэширование на прокси и CDN.
     *
     * @throws NotFoundHttpException если токена нет в базе
     */
    public function actionRouteLink(string $token): Response
    {
        $link = Link::findByToken($token);

        if ($link === null) {
            throw new NotFoundHttpException('Такой короткой ссылки не существует.');
        }

        $this->response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate');

        return $this->redirect($link->original_url);
    }
}
