<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CafePlan extends Model
{
    use HasFactory;

    /** Batas rencana yang tanggalnya belum lewat, per pengguna */
    public const MAX_ACTIVE = 3;

    protected $fillable = [
        'cafe_id',
        'planned_on',
        'note',
    ];

    // planned_on sengaja TIDAK di-cast ke date: disimpan & dibandingkan sebagai teks 'Y-m-d'
    // supaya sama persis di MySQL (docker) dan SQLite (test).

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cafe(): BelongsTo
    {
        return $this->belongsTo(Cafe::class);
    }

    /** Rencana aktif = tanggalnya hari ini atau setelahnya */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('planned_on', '>=', today()->toDateString());
    }
}
