<?php

namespace App\Support;

use App\Models\PaidEnrollment;
use App\Models\User;

class PaidStudentAccount
{
    public static function open(PaidEnrollment $row): ?User
    {
        $password = $row->visiblePassword();
        if ($password === '') {
            return null;
        }

        $mobileOwner = User::query()->where('mobile', $row->mobile)->first();
        $emailOwner = $row->email
            ? User::query()->where('email', $row->email)->first()
            : null;

        if (($mobileOwner && $mobileOwner->role !== 'student') || ($emailOwner && $emailOwner->role !== 'student')) {
            return null;
        }

        if ($mobileOwner && $emailOwner && $mobileOwner->id !== $emailOwner->id) {
            return null;
        }

        $user = $mobileOwner ?? $emailOwner;
        $attributes = [
            'name' => $row->name,
            'email' => $row->email,
            'mobile' => $row->mobile,
            'medium' => $row->medium,
            'standard' => $row->standard,
            'city' => $row->city,
            'role' => 'student',
            'is_approved' => true,
            'password' => $password,
        ];

        if ($user) {
            $user->fill($attributes);
            $user->save();
        } else {
            $user = User::query()->create($attributes);
        }

        if ((int) $row->user_id !== (int) $user->id) {
            $row->forceFill(['user_id' => $user->id])->save();
        }

        return $user;
    }
}
