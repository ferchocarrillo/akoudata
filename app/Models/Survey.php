<?php

namespace App\Models;

use App\Models\Troop;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;



class Survey extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'description',
        'status',
        'starts_at',
        'expires_at',
        'target_responses',
        'surveys_per_sheet',
        'min_duration_seconds',
        'min_interval_seconds',
        'requires_gps',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'target_responses' => 'integer',
        'surveys_per_sheet' => 'integer',
        'min_duration_seconds' => 'integer',
        'min_interval_seconds' => 'integer',
        'requires_gps' => 'boolean',
    ];

    /**
     * Creador original (Superadmin / Admin).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Coordinadores asignados a esta encuesta.
     */
    public function coordinators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'survey_coordinator')
            ->withTimestamps();
    }

    /**
     * Preguntas asociadas a la plantilla.
     */
    public function questions(): HasMany
    {
        return $this->hasMany(SurveyQuestion::class);
    }

    /**
     * Planillas físicas/digitales generadas bajo esta encuesta.
     */
    public function sheets(): HasMany
    {
        return $this->hasMany(SurveySheet::class);
    }

    /**
     * Respuestas directas consolidadas.
     */
    public function responses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class);
    }
    public function troops(): HasMany
    {
        return $this->hasMany(Troop::class);
    }
}
