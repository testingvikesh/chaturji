<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaidEnrollment extends Model
{
    protected $fillable = [
        'order_id',
        'name',
        'email',
        'mobile',
        'medium',
        'standard',
        'city',
        'amount',
        'status',
        'login_password',
        'tracking_id',
        'bank_ref_no',
        'payment_mode',
        'gateway_message',
        'user_id',
        'paid_at',
        'mail_sent_at',
    ];

    protected $hidden = [
        'login_password',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'login_password' => 'encrypted',
        'paid_at' => 'datetime',
        'mail_sent_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'order_id';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function visiblePassword(): string
    {
        try {
            $password = $this->login_password;
        } catch (\Throwable) {
            return '';
        }

        return is_string($password) && $password !== '' ? $password : '';
    }

    public function standardName(): string
    {
        $name = Standard::query()->where('slug', $this->standard)->value('name');

        return $name ?: str_replace(['_', '-'], ' ', (string) $this->standard);
    }
}
