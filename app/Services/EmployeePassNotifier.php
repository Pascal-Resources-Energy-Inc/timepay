<?php

namespace App\Services;

use App\EmployeePass;
use App\Mail\EmployeePassMail;
use App\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EmployeePassNotifier {
    public static function notify($passId, $type) {
        $context = ['pass_id' => $passId, 'type' => $type];

        // The decision has already been saved. Mail failures must not make it look unsuccessful.
        try {
            $pass = EmployeePass::findOrFail($passId);
            $recipients = self::recipients($pass, $type)->get(['id', 'email'])
                ->unique(function ($user) {
                    return strtolower(trim((string) $user->email));
                });
        } catch (\Throwable $exception) {
            Log::error('Employee Pass email lookup failed.', $context + ['error' => $exception->getMessage()]);
            return;
        }

        if ($recipients->isEmpty()) {
            Log::warning('No eligible email recipient.', $context);
        }

        foreach ($recipients as $recipient) {
            $email = trim((string) $recipient->email);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                Log::warning('Invalid email address.', $context + ['user_id' => $recipient->id]);
                continue;
            }

            try {
                Mail::to($email)->send(new EmployeePassMail($pass, $type));
            } catch (\Throwable $exception) {
                Log::error('Employee Pass mail failed.', $context + [
                    'user_id' => $recipient->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }

    private static function recipients(EmployeePass $pass, $type) {
        switch ($type) {
            case 'submitted':
                return User::whereKey($pass->approved_by)->where('id', '<>', $pass->prepared_by);
            case 'for_hr':
                return User::notificationRecipients('epass', ['approver'])
                    ->where('id', '<>', $pass->prepared_by);
            case 'disapproved':
                return User::whereKey($pass->prepared_by);
            default:
                throw new \InvalidArgumentException('Unknown Employee Pass email type.');
        }
    }
}
