<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\ExamPublishedNotification;
use App\Notifications\HomeworkAssignedNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notification;

class StudentNotificationService
{
    public static function notifyStandard(string $standard, Notification $notification, ?string $medium = null): void
    {
        $medium = \App\Models\Material::normalizeMedium($medium);

        User::query()
            ->students()
            ->approved()
            ->where('standard', $standard)
            ->when($medium, function ($query) use ($medium) {
                $needle = $medium === 'gujarati' ? 'gujar' : 'eng';
                $query->whereRaw('LOWER(medium) like ?', ['%'.$needle.'%']);
            })
            ->each(fn (User $student) => $student->notify($notification));
    }

    public static function examPublished(Model $exam, string $action = 'created'): void
    {
        self::notifyStandard($exam->standard, new ExamPublishedNotification($exam, $action), $exam->medium ?? null);
    }

    public static function homeworkAssigned(Model $homework, string $action = 'created'): void
    {
        self::notifyStandard($homework->standard, new HomeworkAssignedNotification($homework, $action));
    }
}
