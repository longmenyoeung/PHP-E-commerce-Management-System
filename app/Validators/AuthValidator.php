<?php

namespace App\Validators;

/**
 * AuthValidator
 *
 * Validates login and registration form inputs.
 */
class AuthValidator
{
    public static function validateLogin(array $data): array
    {
        $errors = [];

        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = __('msg.val_email');
        }

        if (empty($data['password'])) {
            $errors['password'] = __('msg.val_password_required');
        }

        return $errors;
    }

    public static function validateRegister(array $data): array
    {
        $errors = [];

        if (empty($data['name']) || strlen($data['name']) < 2) {
            $errors['name'] = __('msg.val_name_min');
        }

        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = __('msg.val_email');
        }

        if (empty($data['password']) || strlen($data['password']) < 6) {
            $errors['password'] = __('msg.val_password_min');
        }

        if (($data['password'] ?? '') !== ($data['password_confirmation'] ?? '')) {
            $errors['password_confirmation'] = __('msg.val_password_match');
        }

        return $errors;
    }
}
