<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Troop extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'survey_id',
        'name',
        'description',
        'department',
        'city',
        'coordinator_id',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES LOCALES
    |--------------------------------------------------------------------------
    */

    /**
     * Scope para filtrar solo tropas activas.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope para filtrar por departamento.
     */
    public function scopeByDepartment(Builder $query, ?string $department): Builder
    {
        return $department ? $query->where('department', $department) : $query;
    }

    /**
     * Scope para filtrar por municipio.
     */
    public function scopeByCity(Builder $query, ?string $city): Builder
    {
        return $city ? $query->where('city', $city) : $query;
    }

    /*
    |--------------------------------------------------------------------------
    | RELACIONES ELOQUENT
    |--------------------------------------------------------------------------
    */

    /**
     * Campaña o encuesta a la que pertenece esta tropa.
     */
    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    /**
     * Coordinador líder a cargo de la tropa.
     */
    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }

    /**
     * Encuestadores asignados a esta tropa.
     */
    public function surveyors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'troop_surveyor', 'troop_id', 'surveyor_id')
            ->withTimestamps();
    }
}
