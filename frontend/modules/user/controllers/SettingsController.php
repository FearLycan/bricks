<?php

namespace frontend\modules\user\controllers;

use common\components\AccessControl;
use common\components\Controller;
use common\models\User;
use frontend\components\SeoHelper;
use frontend\components\T;
use common\helpers\RateLimiter;
use frontend\modules\user\models\ChangePasswordForm;
use frontend\modules\user\models\SettingsForm;
use Yii;
use yii\filters\VerbFilter;
use yii\helpers\Url;
use yii\web\TooManyRequestsHttpException;

class SettingsController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow'   => true,
                        'actions' => ['index', 'password'],
                        'roles'   => ['@'],
                    ],
                ],
            ],
            'verbs'  => [
                'class'   => VerbFilter::class,
                'actions' => ['password' => ['post']],
            ],
        ];
    }

    public function actionIndex()
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;

        $form = new SettingsForm($user);

        if ($form->load(Yii::$app->request->post()) && $form->save()) {
            Yii::$app->session->setFlash('success', T::tr('Settings saved.'));

            $preferred = $form->preferred_language;
            if ($preferred !== null && $preferred !== Yii::$app->language) {
                Yii::$app->language = $preferred;
                return $this->redirect(SeoHelper::rewriteUrlLanguage(Url::current(), $preferred));
            }

            return $this->refresh();
        }

        return $this->render('index', [
            'model'        => $form,
            'passwordForm' => new ChangePasswordForm($user),
            'user'         => $user,
        ]);
    }

    public function actionPassword()
    {
        /** @var User $user */
        $user = Yii::$app->user->identity;

        $limitKey = 'password:user:' . $user->id;
        if (!RateLimiter::hit($limitKey, 5, 900)) {
            throw new TooManyRequestsHttpException(T::tr('Too many attempts. Please try again later.'));
        }

        $form = new ChangePasswordForm($user);
        $remembered = Yii::$app->request->cookies->has(Yii::$app->user->identityCookie['name']);

        if ($form->load(Yii::$app->request->post()) && $form->save()) {
            RateLimiter::reset($limitKey);
            // The auth key changed: sign this browser in again, the others stay out.
            Yii::$app->user->switchIdentity($user, $remembered ? 3600 * 24 * 30 : 0);
            Yii::$app->session->setFlash('success', T::tr('Password changed. You have been signed out on your other devices.'));

            return $this->redirect(['index']);
        }

        $form->current_password = $form->password = $form->password_repeat = '';

        return $this->render('index', [
            'model'        => new SettingsForm($user),
            'passwordForm' => $form,
            'user'         => $user,
        ]);
    }
}
