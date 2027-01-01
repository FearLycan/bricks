<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\LoginGuard;
use common\helpers\RateLimiter;
use common\models\LoginForm;
use common\models\User;
use Yii;
use yii\caching\ArrayCache;

class LoginGuardTest extends Unit
{
    protected function _before(): void
    {
        Yii::$app->set('cache', new ArrayCache());
    }

    private function form(bool $ok): LoginForm
    {
        $form = new class extends LoginForm {
            public bool $ok = false;

            public function findUser(): ?User
            {
                return null;
            }

            public function login()
            {
                return $this->ok;
            }
        };
        $form->username = 'someone';
        $form->password = 'x';
        $form->ok = $ok;

        return $form;
    }

    public function testAddressIsPausedAfterFiveFailures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse(LoginGuard::login($this->form(false), '10.0.0.1'));
        }
        $this->assertNull(LoginGuard::login($this->form(true), '10.0.0.1'));
        $this->assertTrue(LoginGuard::login($this->form(true), '10.0.0.2'));
    }

    public function testSuccessDoesNotClearEarlierFailures(): void
    {
        for ($i = 0; $i < 4; $i++) {
            LoginGuard::login($this->form(false), '10.0.0.1');
        }
        $this->assertTrue(LoginGuard::login($this->form(true), '10.0.0.1'));
        $this->assertFalse(LoginGuard::login($this->form(false), '10.0.0.1'));
        $this->assertNull(LoginGuard::login($this->form(false), '10.0.0.1'));
    }

    public function testAccountIsPausedAfterTenFailuresFromAnyAddress(): void
    {
        for ($i = 0; $i < 10; $i++) {
            LoginGuard::login($this->form(false), '10.0.1.' . $i);
        }
        $form = $this->form(true);
        $this->assertFalse(LoginGuard::login($form, '10.0.2.1'));
        $this->assertTrue($form->hasErrors('password'));
    }

    public function testReleaseTakesBackOneAttempt(): void
    {
        RateLimiter::hit('t', 2, 60);
        RateLimiter::hit('t', 2, 60);
        $this->assertFalse(RateLimiter::hit('t', 2, 60));
        RateLimiter::release('t', 60);
        $this->assertTrue(RateLimiter::hit('t', 2, 60));
    }
}
