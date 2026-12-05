<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * One place for telling a user something: an in-app notification (bell menu)
 * plus a plain-text email. A mail problem never breaks the action that caused
 * the notification; it is only logged.
 */
class Notifier
{
    public static function send(int $userId, string $type, string $title, ?string $body = null, ?string $link = null): void
    {
        DB::table('notifications')->insert([
            'user_id'    => $userId,
            'type'       => $type,
            'title'      => $title,
            'body'       => $body,
            'link'       => $link,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $user = DB::table('users')->where('id', $userId)->first(['name', 'email']);

            if (! $user) {
                return;
            }

            $lines = ['Hi '.$user->name.',', '', $title];

            if ($body) {
                $lines[] = $body;
            }

            if ($link) {
                $lines[] = '';
                $lines[] = url($link);
            }

            $lines[] = '';
            $lines[] = config('app.name');

            Mail::raw(implode("\n", $lines), function ($message) use ($user, $title) {
                $message->to($user->email, $user->name)->subject($title);
            });
        } catch (Throwable $e) {
            Log::warning('Notification email could not be sent', ['user' => $userId, 'type' => $type, 'error' => $e->getMessage()]);
        }
    }
}
