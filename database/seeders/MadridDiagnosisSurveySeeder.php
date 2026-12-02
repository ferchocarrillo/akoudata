<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\QuestionOption;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class MadridDiagnosisSurveySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $user = User::where('email', 'admin@admin.com')->first()
                ?? User::first()
                ?? User::create([
                    'name'     => 'Super Admin',
                    'email'    => 'admin@admin.com',
                    'password' => bcrypt('password'),
                ]);

            $title = 'Diagnóstico Territorial de Necesidades - Madrid';
            $slug  = Str::slug($title);

            // 1. Crear o recuperar la encuesta con slug único
            $survey = Survey::firstOrCreate(
                ['slug' => $slug],
                [
                    'user_id'     => $user->id,
                    'title'       => $title,
                    'description' => 'Mapeo detallado de problemáticas prioritarias, seguridad, servicios e infraestructura en sectores urbanos y veredas de Madrid (Cundinamarca).',
                    'status'      => 'published',
                ]
            );

            // 2. Limpiar preguntas y opciones previas de esta encuesta para actualizar limpiamente
            $survey->questions()->delete();

            $order = 1;

            // Pregunta 1: Filtro Residencia
            $q1 = SurveyQuestion::create([
                'survey_id'   => $survey->id,
                'title'       => '¿Reside usted actualmente en el municipio de Madrid?',
                'type'        => 'single_choice',
                'is_required' => true,
                'order'       => $order++,
            ]);
            $this->createOptions($q1->id, ['Sí', 'No']);

            // Pregunta 2: Sector / Barrio / Vereda (Madrid completa)
            $q2 = SurveyQuestion::create([
                'survey_id'   => $survey->id,
                'title'       => '¿En qué sector, barrio o vereda reside?',
                'type'        => 'single_choice',
                'is_required' => true,
                'order'       => $order++,
            ]);
            $this->createOptions($q2->id, [
                'Alcaparro',
                'Amparito',
                'Barranquillita',
                'Bolonia',
                'Casas Grises',
                'Cerezos I',
                'Cerezos II',
                'El Cortijo',
                'El Escallón',
                'El Molino',
                'El Rinconcito',
                'El Sosiego',
                'El Triunfo',
                'Gabriel Echavarría',
                'Hermandades del Trabajo',
                'Kennedy',
                'La Española',
                'La Esperanza',
                'La Huerta',
                'La Magnolia',
                'La Trinidad',
                'La Virgen',
                'Lorena',
                'Loreto I',
                'Loreto II',
                'Los Ángeles',
                'Lusitania',
                'Miguel Velásquez',
                'Porvenir',
                'Primero de Mayo',
                'Provic',
                'San Bernardo',
                'San Francisco',
                'San José',
                'San Luis',
                'San Pablo',
                'San Pedro',
                'Santa Matilde',
                'Serrezuela',
                'Centro',
                'Bebederos',
                'Boyero',
                'Carrasquilla',
                'Chauta',
                'El Corzo',
                'La Cuesta',
                'La Estancia',
                'La Punta',
                'Laguna Larga',
                'Las Mercedes',
                'Los Árboles',
                'Moyano',
                'Potrero Grande',
                'Puente de Piedra',
                'Santa Cruz',
                'Valle del Abra',
                'Ciudadela La Prosperidad',
                'Hacienda Casablanca',
                'Hacienda Madrid',
                'Hacienda Los Sauces',
                'Arrayanes',
                'Bosques de Madrid',
                'Bosques del Loreto',
                'Cedritos',
                'El Edén',
                'El Nogal',
                'El Tesoro',
                'Villa María',
                'Villas de Serrezuela',
                'Villas de Alcalá',
                'Prados de Madrid',
                'Orquídeas',
                'Puertas del Sol',
                'Puertas de Alcalá',
                'Quintas de Villa Ucrania',
                'La Libertad',
                'San Carlos',
                'San Diego',
                'Los Jazmines',
                'Villas de Barcelona',
                'Parques de Santa María',
                'Bello Horizonte',
                'Bulevar',
                'La Finca',
                'Punto Madrid',
                'Hacienda Los Alcaparros',
                'Alameda del Río',
                'Alcalá',
                'Altos de Madrid',
                'Bilbao',
                'Camino Real',
                'Sabana Pijao (antes Oasis de la Sabana)',
                'Zaragoza',
                'Toscana',
                'Tarento',
                'Villas de Madrid',
                'Reserva de Madrid',
                'Palermo',
                'Padua',
            ]);

            // Pregunta 3: Género
            $q3 = SurveyQuestion::create([
                'survey_id'   => $survey->id,
                'title'       => 'Género del encuestado',
                'type'        => 'single_choice',
                'is_required' => true,
                'order'       => $order++,
            ]);
            $this->createOptions($q3->id, ['Femenino', 'Masculino', 'Otro']);

            // Pregunta 4: Rango de Edad
            $q4 = SurveyQuestion::create([
                'survey_id'   => $survey->id,
                'title'       => 'Rango de edad',
                'type'        => 'single_choice',
                'is_required' => true,
                'order'       => $order++,
            ]);
            $this->createOptions($q4->id, [
                '18 a 25 años',
                '26 a 40 años',
                '41 a 60 años',
                'Más de 60 años',
            ]);

            // Pregunta 5: Problemática General Prioritaria
            $q5 = SurveyQuestion::create([
                'survey_id'   => $survey->id,
                'title'       => '¿Cuál considera que es la problemática más urgente en su sector?',
                'type'        => 'single_choice',
                'is_required' => true,
                'order'       => $order++,
            ]);
            $this->createOptions($q5->id, [
                'Seguridad y convivencia ciudadana',
                'Movilidad, vías y transporte',
                'Acceso a educación y oportunidades juveniles',
                'Servicios públicos y agua potable',
                'Desempleo y falta de apoyo al comercio local',
                'Salud y atención en centros médicos',
                'Problemáticas del sector rural y campesino',
                'Falta de apoyo a los emprendimientos y microempresas locales',
                'Falta de control y mantenimiento de espacios públicos y parques',
                'Falta de control para el manejo de ruido',
                'Control de basuras y residuos sólidos en la zona',
            ]);

            // Pregunta 6: Detalle en Seguridad
            $q6 = SurveyQuestion::create([
                'survey_id'   => $survey->id,
                'title'       => 'En materia de SEGURIDAD, ¿cuál es el hecho que más le afecta en su cotidianidad?',
                'type'        => 'single_choice',
                'is_required' => true,
                'order'       => $order++,
            ]);
            $this->createOptions($q6->id, [
                'Atraco a mano armada / hurto a personas',
                'Consumo y venta de sustancias psicoactivas en parques/calles',
                'Robo a residencias o locales comerciales',
                'Riñas callejeras y falta de presencia policial',
                'Falta de iluminación en calles y callejones',
                'Extorsión y amenazas a comerciantes y transportadores',
                'No percibo problemas graves de seguridad',
            ]);

            // Pregunta 7: Detalle en Movilidad
            $q7 = SurveyQuestion::create([
                'survey_id'   => $survey->id,
                'title'       => 'En MOVILIDAD Y VÍAS, ¿cuál es la mayor dificultad en su zona?',
                'type'        => 'single_choice',
                'is_required' => true,
                'order'       => $order++,
            ]);
            $this->createOptions($q7->id, [
                'Calles deterioradas y huecos sin pavimentar',
                'Falta de semáforos, reductores y señalización en cruces peligrosos',
                'Deficiencia y demoras en rutas de transporte intermunicipal / urbano',
                'Andenes destruidos o falta de ciclorrutas seguras',
                'Congestión en horas pico en salidas principales',
                'Recuperacion de vías terciarias y caminos rurales para sacar cosechas',
                'Control de tránsito y parqueo en zonas comerciales y residenciales',
            ]);

            // Pregunta 8: Detalle en Educación y Juventud
            $q8 = SurveyQuestion::create([
                'survey_id'   => $survey->id,
                'title'       => 'En EDUCACIÓN Y JUVENTUD, ¿cuál es la principal falencia?',
                'type'        => 'single_choice',
                'is_required' => true,
                'order'       => $order++,
            ]);
            $this->createOptions($q8->id, [
                'Falta de cupos escolares en colegios públicos cercanos',
                'Falta de acceso a educación técnica/universitaria en el municipio',
                'Pocas oportunidades laborales para el primer empleo joven',
                'Escasez de talleres culturales, deportivos y de oficio',
                'Deterioro en la infraestructura de las escuelas públicas',
            ]);

            // Pregunta 9: Problemática Rural
            $q9 = SurveyQuestion::create([
                'survey_id'   => $survey->id,
                'title'       => 'Para habitantes de ZONA RURAL, ¿cuál es la necesidad más desatendida?',
                'type'        => 'single_choice',
                'is_required' => false,
                'order'       => $order++,
            ]);
            $this->createOptions($q9->id, [
                'No aplica (Vivo en zona urbana)',
                'Deficiencia en acueducto veredal y calidad del agua potable',
                'Vías terciarias intransitables para sacar cosechas y movilizarse',
                'Falta de apoyo técnico, insumos y comercialización al campesino',
                'Puesto de salud rural cerrado o sin médico constante',
                'Rutas de transporte escolar insuficientes para los niños',
                'Falencia en la conectividad y acceso a internet en veredas y fincas',
                'Acompañamiento policivo y seguridad rural insuficiente para proteger a los campesinos',
            ]);

            // Pregunta 10: Cualidad de Liderazgo
            $q10 = SurveyQuestion::create([
                'survey_id'   => $survey->id,
                'title'       => '¿Qué cualidad considera indispensable en quien lidere las soluciones del municipio?',
                'type'        => 'single_choice',
                'is_required' => true,
                'order'       => $order++,
            ]);
            $this->createOptions($q10->id, [
                'Capacidad demostrada de gestión y ejecución',
                'Transparencia y honestidad en el uso de recursos',
                'Cercanía real y escucha permanente con la comunidad',
                'Afinidad con mi proyecto político y valores personales',
                'Mano firme y decisión para enfrentar la delincuencia',
            ]);

            // Pregunta 11: Campo abierto
            SurveyQuestion::create([
                'survey_id'   => $survey->id,
                'title'       => '¿Alguna otra problemática o propuesta específica que desee mencionar de su barrio?',
                'type'        => 'textarea',
                'is_required' => false,
                'order'       => $order++,
            ]);
        });
    }

    private function createOptions(int $questionId, array $options): void
    {
        $now = Carbon::now();
        $records = [];

        foreach ($options as $index => $optionText) {
            $records[] = [
                'survey_question_id' => $questionId,
                'label'              => $optionText,
                'value'              => Str::slug($optionText, '_'),
                'order'              => $index + 1,
                'created_at'         => $now,
                'updated_at'         => $now,
            ];
        }

        foreach (array_chunk($records, 50) as $chunk) {
            QuestionOption::insert($chunk);
        }
    }
}
