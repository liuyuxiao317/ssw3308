<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Registration extends Model
{
    /** @use HasFactory<\Database\Factories\RegistrationFactory> */
    use HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'email',
        'attendance_mode',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
