<?php

namespace console\controllers;

use Throwable;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Checks that the server can send mail at all.
 */
class MailController extends Controller
{
    /**
     * Sends a short test message from the address used for account e-mails.
     *
     * @param string $to recipient
     */
    public function actionTest(string $to): int
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->stderr("Not an email address.\n");

            return ExitCode::USAGE;
        }

        $from = (string)Yii::$app->params['senderEmail'];
        $mailer = Yii::$app->mailer;
        if ($mailer->useFileTransport) {
            $this->stderr("useFileTransport is on: mails are only saved to files, nothing leaves the server.\n");

            return ExitCode::CONFIG;
        }

        try {
            $sent = $mailer->compose()
                ->setFrom([$from => (string)Yii::$app->params['senderName']])
                ->setTo($to)
                ->setSubject('BrickAtlas mail test')
                ->setTextBody('This is a test message sent from the BrickAtlas server at ' . date('Y-m-d H:i:s T') . '.')
                ->send();
        } catch (Throwable $e) {
            $this->stderr('Not sent: ' . $e->getMessage() . "\n");

            return ExitCode::UNSPECIFIED_ERROR;
        }

        $this->stdout($sent ? "Accepted by the mail server (from {$from}).\n" : "Refused by the mailer.\n");

        return $sent ? ExitCode::OK : ExitCode::UNSPECIFIED_ERROR;
    }
}
