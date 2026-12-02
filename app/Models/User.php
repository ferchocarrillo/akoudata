<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'document_id',
        'phone',
        'department',
        'city',
        'expires_at',
        'is_active',
        'password',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'expires_at'        => 'date',
            'is_active'         => 'boolean',
        ];
    }

    /**
     * Scope para obtener solo usuarios activos y vigentes.
     */
    public function scopeActiveAndValid(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>=', now()->toDateString());
            });
    }

    /**
     * Determina si el contrato o pase operativo del usuario ha caducado.
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /*
    |--------------------------------------------------------------------------
    | RELACIONES ELOQUENT
    |--------------------------------------------------------------------------
    */

    /**
     * Encuestas asignadas al usuario como Coordinador.
     */
    public function coordinatedSurveys(): BelongsToMany
    {
        return $this->belongsToMany(Survey::class, 'survey_coordinator')
            ->withTimestamps();
    }

    /**
     * Planillas generadas y supervisadas por este usuario (Coordinador).
     */
    public function managedSheets(): HasMany
    {
        return $this->hasMany(SurveySheet::class, 'coordinator_id');
    }

    /**
     * Planillas asignadas a este usuario para levantar en terreno (Encuestador).
     */
    public function assignedSheets(): HasMany
    {
        return $this->hasMany(SurveySheet::class, 'surveyor_id');
    }

    /**
     * Respuestas directas levantadas por este usuario en campo.
     */
    public function surveyResponses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class, 'surveyor_id');
    }

    /**
     * Tropas lideradas por este usuario (si es Coordinador).
     */
    public function ledTroops(): HasMany
    {
        return $this->hasMany(Troop::class, 'coordinator_id');
    }

    /**
     * Tropas a las que pertenece este usuario (si es Encuestador).
     */
    public function troops(): BelongsToMany
    {
        return $this->belongsToMany(Troop::class, 'troop_surveyor', 'surveyor_id', 'troop_id')
            ->withTimestamps();
    }
}
