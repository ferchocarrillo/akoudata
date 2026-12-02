<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\Troop;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class SurveyWebController extends Controller
{
    /**
     * 1. Listado de encuestas y campañas filtrado por rol.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Survey::withCount(['questions', 'sheets', 'responses']);

        if (!$user->hasRole('Super Administrador')) {
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('coordinators', fn($sq) => $sq->where('users.id', $user->id))
                    ->orWhereHas('troops', fn($tq) => $tq->where('coordinator_id', $user->id));
            });
        }

        $surveys = $query->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Surveys/Index', [
            'surveys' => $surveys,
        ]);
    }

    /**
     * 2. Vista de creación de campaña (Solo Super Administrador).
     */
    public function create(Request $request)
    {
        abort_unless($request->user()->hasRole('Super Administrador'), 403, 'Solo el Super Administrador puede crear campañas.');

        return Inertia::render('Admin/Surveys/Create');
    }

    /**
     * 3. Guardar nueva encuesta (Solo Super Administrador).
     */
    public function store(Request $request)
    {
        abort_unless($request->user()->hasRole('Super Administrador'), 403, 'Solo el Super Administrador puede crear campañas.');

        $validated = $request->validate([
            'title'                     => 'required|string|max:255',
            'description'               => 'nullable|string',
            'target_responses'          => 'nullable|integer|min:1',
            'surveys_per_sheet'         => 'nullable|integer|min:1|max:100',
            'min_duration_seconds'      => 'nullable|integer|min:0',
            'min_interval_seconds'      => 'nullable|integer|min:0',
            'requires_gps'              => 'nullable|boolean',
            'is_active'                 => 'nullable|boolean',
            'geo_layer_question_id'     => 'nullable|integer',
            'geo_grouping_question_id'  => 'nullable|integer',
            'analytics_settings'        => 'nullable|array',
        ]);

        $survey = Survey::create([
            'user_id'                  => Auth::id(),
            'title'                    => $validated['title'],
            'slug'                     => Str::slug($validated['title']) . '-' . Str::lower(Str::random(5)),
            'description'              => $validated['description'] ?? null,
            'status'                   => ($request->boolean('is_active', true)) ? 'published' : 'draft',
            'target_responses'         => $validated['target_responses'] ?? 100,
            'surveys_per_sheet'        => $validated['surveys_per_sheet'] ?? 10,
            'min_duration_seconds'     => $validated['min_duration_seconds'] ?? 60,
            'min_interval_seconds'     => $validated['min_interval_seconds'] ?? 30,
            'requires_gps'             => $request->boolean('requires_gps', true),
            'geo_layer_question_id'    => $validated['geo_layer_question_id'] ?? null,
            'geo_grouping_question_id' => $validated['geo_grouping_question_id'] ?? null,
            'analytics_settings'       => $validated['analytics_settings'] ?? [],
        ]);

        return redirect()->route('admin.surveys.show', $survey->id)
            ->with('success', 'Campaña creada. Ahora asigne coordinador, preguntas y tropas.');
    }

    /**
     * 4. Centro de mando: aislado estrictamente a la campaña y alcance del usuario.
     */
    public function show(Request $request, Survey $survey)
    {
        $user = $request->user();
        $isSuperAdmin = $user->hasRole('Super Administrador');
        $isCampaignManager = $user->hasAnyRole(['GERENTE DE CAMPAÑA', 'Gerente de Campaña']);
        $hasFullCampaignView = $isSuperAdmin || $isCampaignManager;

        $this->authorizeSurveyAccess($user, $survey);

        $personnelColumns = [
            'id',
            'name',
            'email',
            'document_id',
            'phone',
            'department',
            'city',
            'expires_at',
            'is_active',
        ];

        $survey->load([
            'questions.options',
            'coordinators' => function ($q) use ($personnelColumns) {
                $q->select(array_map(fn($c) => "users.{$c}", $personnelColumns))
                    ->with('roles:id,name');
            },
            'sheets' => function ($q) use ($user, $hasFullCampaignView) {
                if (!$hasFullCampaignView) {
                    $q->where('coordinator_id', $user->id);
                }
                $q->with('surveyor:id,name,email,document_id')
                    ->latest('id');
            },
            'troops' => function ($q) use ($user, $hasFullCampaignView, $personnelColumns) {
                if (!$hasFullCampaignView) {
                    $q->where('coordinator_id', $user->id);
                }
                $q->with([
                    'coordinator:' . implode(',', $personnelColumns),
                    'surveyors:' . implode(',', $personnelColumns),
                ]);
            },
        ]);

        $troopsQuery = Troop::where('survey_id', $survey->id)
            ->with([
                'coordinator:' . implode(',', $personnelColumns),
                'surveyors:' . implode(',', $personnelColumns),
            ]);

        if (!$hasFullCampaignView) {
            $troopsQuery->where('coordinator_id', $user->id);
        }

        $troops = $troopsQuery->latest()->get();

        if ($isSuperAdmin) {
            // Incluye tanto Coordinadores como Gerentes de Campaña para que el Super Admin los asigne
            $availableCoordinators = User::role(['Coordinador', 'GERENTE DE CAMPAÑA', 'Gerente de Campaña'])
                ->with('roles:id,name')
                ->get($personnelColumns)
                ->map(function ($u) {
                    $roleName = $u->roles->pluck('name')->first();
                    $u->name = $roleName ? "{$u->name} ({$roleName})" : $u->name;
                    return $u;
                });

            $availableSurveyors = User::role('Encuestador')->get($personnelColumns);
        } elseif ($isCampaignManager) {
            // El Gerente de Campaña ve los coordinadores asignados a su campaña y sus encuestadores
            $availableCoordinators = $survey->coordinators;
            $availableSurveyors = User::role('Encuestador')->get($personnelColumns);
        } else {
            // El coordinador solo ve su propio perfil y los encuestadores ya vinculados a sus tropas
            $availableCoordinators = User::where('id', $user->id)->get($personnelColumns);

            $coordinatorTroopSurveyorIds = Troop::where('coordinator_id', $user->id)
                ->with('surveyors:id')
                ->get()
                ->flatMap(fn($t) => $t->surveyors->pluck('id'))
                ->unique()
                ->values();

            $availableSurveyors = User::role('Encuestador')
                ->whereIn('id', $coordinatorTroopSurveyorIds)
                ->get($personnelColumns);
        }

        return Inertia::render('Admin/Surveys/Show', [
            'survey'       => $survey,
            'coordinators' => $availableCoordinators,
            'surveyors'    => $availableSurveyors,
            'troops'       => $troops,
        ]);
    }

    /**
     * 5. Redirección o alias de edición hacia el centro de mando (Show).
     */
    public function edit(Request $request, Survey $survey)
    {
        $this->authorizeSurveyAccess($request->user(), $survey);

        return redirect()->route('admin.surveys.show', $survey->id);
    }

    /**
     * 6. Actualizar datos generales, parámetros antifraude y configuración de analítica/mapa.
     */
    public function update(Request $request, Survey $survey)
    {
        $this->authorizeSurveyAccess($request->user(), $survey);

        $validated = $request->validate([
            'title'                     => 'required|string|max:255',
            'description'               => 'nullable|string',
            'target_responses'          => 'nullable|integer|min:1',
            'surveys_per_sheet'         => 'nullable|integer|min:1|max:100',
            'min_duration_seconds'      => 'nullable|integer|min:0',
            'min_interval_seconds'      => 'nullable|integer|min:0',
            'requires_gps'              => 'nullable|boolean',
            'status'                    => 'nullable|in:draft,published,archived',
            'geo_layer_question_id'     => 'nullable|integer',
            'geo_grouping_question_id'  => 'nullable|integer',
            'analytics_settings'        => 'nullable|array',
        ]);

        $survey->update([
            'title'                    => $validated['title'],
            'description'              => $validated['description'] ?? $survey->description,
            'target_responses'         => $validated['target_responses'] ?? $survey->target_responses,
            'surveys_per_sheet'        => $validated['surveys_per_sheet'] ?? $survey->surveys_per_sheet,
            'min_duration_seconds'     => $validated['min_duration_seconds'] ?? $survey->min_duration_seconds,
            'min_interval_seconds'     => $validated['min_interval_seconds'] ?? $survey->min_interval_seconds,
            'requires_gps'             => $request->boolean('requires_gps', $survey->requires_gps),
            'status'                   => $validated['status'] ?? $survey->status,
            'geo_layer_question_id'    => $validated['geo_layer_question_id'] ?? $survey->geo_layer_question_id,
            'geo_grouping_question_id' => $validated['geo_grouping_question_id'] ?? $survey->geo_grouping_question_id,
            'analytics_settings'       => $validated['analytics_settings'] ?? $survey->analytics_settings,
        ]);

        return redirect()->back()->with('success', 'Configuración de campaña y analítica actualizada.');
    }

    /**
     * 7. Eliminar encuesta completa (Solo Super Administrador).
     */
    public function destroy(Request $request, Survey $survey)
    {
        abort_unless($request->user()->hasRole('Super Administrador'), 403, 'Solo el Super Administrador puede eliminar campañas.');

        $survey->delete();

        return redirect()->route('admin.surveys.index')
            ->with('success', 'Encuesta eliminada.');
    }

    /**
     * 8. Guardar pregunta con subtítulo/sección, opciones y soporte de imágenes.
     */
    public function storeQuestion(Request $request, $surveyId)
    {
        $survey = Survey::findOrFail($surveyId);
        $this->authorizeSurveyAccess($request->user(), $survey);

        $request->validate([
            'section'     => 'nullable|string|max:255',
            'title'       => 'required|string|max:255',
            'type'        => 'required|string|in:single_choice,multiple_choice,text,textarea,number',
            'is_required' => 'nullable|boolean',
            'order'       => 'nullable|integer',
            'options'     => 'nullable|array',
            'images.*'    => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                $path = $file->store('surveys/questions', 'public');
                $imagePaths[] = Storage::url($path);
            }
        }

        $section = $request->filled('section') ? trim($request->section) : null;

        $question = SurveyQuestion::create([
            'survey_id'   => $survey->id,
            'section'     => $section,
            'title'       => $request->title,
            'type'        => $request->type,
            'images'      => !empty($imagePaths) ? $imagePaths : null,
            'is_required' => $request->boolean('is_required', true),
            'order'       => $request->integer('order', 0),
        ]);

        if ($request->filled('options') && is_array($request->options)) {
            foreach ($request->options as $idx => $opt) {
                $label = is_array($opt) ? ($opt['label'] ?? '') : $opt;
                $value = is_array($opt) ? ($opt['value'] ?? Str::slug($label, '_')) : Str::slug($opt, '_');

                if (!empty($label)) {
                    $question->options()->create([
                        'label' => $label,
                        'value' => $value,
                        'order' => $idx + 1,
                    ]);
                }
            }
        }

        return redirect()->back()->with('success', 'Pregunta guardada exitosamente.');
    }

    /**
     * 9. Actualizar pregunta existente.
     */
    public function updateQuestion(Request $request, SurveyQuestion $question)
    {
        $this->authorizeSurveyAccess($request->user(), $question->survey);

        $validated = $request->validate([
            'section'     => 'nullable|string|max:255',
            'title'       => 'required|string|max:500',
            'type'        => 'required|in:single_choice,multiple_choice,text,textarea,number',
            'is_required' => 'boolean',
            'options'     => 'nullable|array',
            'order'       => 'nullable|integer',
        ]);

        $section = array_key_exists('section', $validated) && filled($validated['section'])
            ? trim($validated['section'])
            : null;

        $question->update([
            'section'     => $section,
            'title'       => $validated['title'],
            'type'        => $validated['type'],
            'is_required' => $validated['is_required'] ?? false,
            'order'       => $validated['order'] ?? $question->order,
        ]);

        if (isset($validated['options'])) {
            $question->options()->delete();
            foreach ($validated['options'] as $idx => $optText) {
                $label = is_array($optText) ? ($optText['label'] ?? '') : $optText;
                $value = is_array($optText) ? ($optText['value'] ?? Str::slug($label, '_')) : Str::slug($optText, '_');

                if (!empty($label)) {
                    $question->options()->create([
                        'label' => $label,
                        'value' => $value,
                        'order' => $idx + 1,
                    ]);
                }
            }
        }

        return redirect()->back()->with('success', 'Pregunta actualizada.');
    }

    /**
     * 10. Eliminar pregunta.
     */
    public function destroyQuestion(Request $request, SurveyQuestion $question)
    {
        $this->authorizeSurveyAccess($request->user(), $question->survey);

        $question->delete();

        return redirect()->back()->with('success', 'Pregunta eliminada.');
    }

    /**
     * Vista interactiva de Analítica Dinámica y Mapa de Calor.
     */
    public function analytics(Request $request, Survey $survey)
    {
        $this->authorizeSurveyAccess($request->user(), $survey);

        return Inertia::render('Admin/Surveys/Analytics', [
            'survey' => [
                'id'                       => $survey->id,
                'title'                    => $survey->title,
                'requires_gps'             => (bool) $survey->requires_gps,
                'geo_layer_question_id'    => $survey->geo_layer_question_id,
                'geo_grouping_question_id' => $survey->geo_grouping_question_id,
                'target_responses'         => $survey->target_responses,
            ],
        ]);
    }

    private function authorizeSurveyAccess(User $user, Survey $survey): void
    {
        if ($user->hasRole('Super Administrador')) {
            return;
        }

        $hasAccess = (int) $survey->user_id === (int) $user->id
            || $survey->coordinators()->where('users.id', $user->id)->exists()
            || $survey->troops()->where('coordinator_id', $user->id)->exists();

        abort_unless($hasAccess, 403, 'No tienes permisos para acceder a esta campaña.');
    }
}
