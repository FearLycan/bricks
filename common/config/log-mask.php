<?php

/**
 * Request values that must never reach a log (maskVars of the log targets).
 * A new form with a password or token field = a new line here.
 */
return [
    '_SERVER.HTTP_AUTHORIZATION',
    '_SERVER.PHP_AUTH_USER',
    '_SERVER.PHP_AUTH_PW',
    '_SERVER.HTTP_COOKIE',
    '_GET.token',
    '_POST.password',
    '_POST.new_password',
    '_POST.LoginForm.password',
    '_POST.SignupForm.password',
    '_POST.SignupForm.password_repeat',
    '_POST.ResetPasswordForm.password',
    '_POST.ResetPasswordForm.password_repeat',
    '_POST.ChangePasswordForm.current_password',
    '_POST.ChangePasswordForm.password',
    '_POST.ChangePasswordForm.password_repeat',
];
