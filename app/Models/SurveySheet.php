<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SurveySheet extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_id',
        'coordinator_id',
        'surveyor_id',
        'code',
        'status',
        'blank_photo_path',
        'opened_at',
        'opened_latitude',
        'opened_longitude',
        'signed_photo_path',
        'closed_at',
        'closed_latitude',
        'closed_longitude',
        'reported_surveys_count',
        'digital_surveys_count',
        'notes',
    ];

    protected $casts = [
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'opened_latitude' => 'float',
        'opened_longitude' => 'float',
        'closed_latitude' => 'float',
        'closed_longitude' => 'float',
        'reported_surveys_count' => 'integer',
        'digital_surveys_count' => 'integer',
    ];

    /**
     * Encuesta a la que pertenece la planilla.
     */
    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    /**
     * Coordinador que generó y asignó la planilla.
     */
    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }

    /**
     * Encuestador titular y custodio de la planilla.
     */
    public function surveyor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'surveyor_id');
    }

    /**
     * Todas las encuestas individuales vinculadas a esta planilla.
     */
    public function responses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class);
    }
}