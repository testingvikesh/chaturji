<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Standard extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'medium',
        'sort_order',
        'is_active',
    ];

    public const MEDIUMS = [
        'english' => 'English',
        'gujarati' => 'Gujarati',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function mediumLabel(): string
    {
        return self::MEDIUMS[$this->medium] ?? ucfirst((string) $this->medium);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class)->orderBy('sort_order');
    }

    public function activeSubjects(): HasMany
    {
        return $this->subjects()->where('is_active', true);
    }

    public function scopeOrderedByNumber($query)
    {
        return $query->orderByRaw(self::classNumberOrderSql("CONCAT(name, ' ', slug)"))
            ->orderBy('medium')
            ->orderBy('name');
    }

    /** Class number 1 then 2 … 12, so Standard 10 stays after Standard 9. */
    public static function classNumberOrderSql(string $column): string
    {
        $whens = [];
        for ($number = 12; $number >= 1; $number--) {
            $whens[] = "WHEN {$column} REGEXP '(^|[^0-9]){$number}([^0-9]|\$)' THEN {$number}";
        }

        return 'CASE '.implode(' ', $whens).' ELSE 999 END';
    }

    public function principals(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'principal_standards', 'standard_id', 'principal_id')
            ->withTimestamps();
    }
}
