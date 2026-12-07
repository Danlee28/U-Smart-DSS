<?php

namespace Database\Seeders;

use App\Models\Program;
use Illuminate\Database\Seeder;

class QsuDiffunProgramSeeder extends Seeder
{
    public function run(): void
    {
        $programs = [
            ['Bachelor of Elementary Education', 'BEED'],
            ['Bachelor of Early Childhood Education', 'BECEd'],
            ['Bachelor of Science in Agricultural and Biosystems Engineering', 'BSABE'],
            ['Bachelor of Science in Agriculture', 'BSA'],
            ['Bachelor of Science in Agriculture - Major in Animal Science', 'BSA-AS'],
            ['Bachelor of Science in Agriculture - Major in Crop Science', 'BSA-CS'],
            ['Bachelor of Science in Criminology', 'BSCrim'],
            ['Bachelor of Science in Forestry', 'BSF'],
            ['Bachelor of Science in Hospitality Management', 'BSHM'],
            ['Bachelor of Science in Information Technology', 'BSIT'],
            ['Bachelor of Science in Nutrition and Dietetics', 'BSND'],
            ['Bachelor of Science in Office Administration', 'BSOA'],
            ['Bachelor of Science in Tourism Management', 'BSTM'],
            ['Bachelor of Secondary Education', 'BSED'],
            ['Bachelor of Secondary Education - Major in English', 'BSED-ENG'],
            ['Bachelor of Secondary Education - Major in Filipino', 'BSED-FIL'],
            ['Bachelor of Secondary Education - Major in Mathematics', 'BSED-MATH'],
            ['Bachelor of Secondary Education - Major in Sciences', 'BSED-SCI'],
            ['Bachelor in Technology and Livelihood Education', 'BTLED'],
            ['Bachelor in Technology and Livelihood Education - Major in Agri-Fishery Arts', 'BTLED-AFA'],
            ['Bachelor in Technology and Livelihood Education - Major in Home Economics', 'BTLED-HE'],
            ['Bachelor in Technology and Livelihood Education - Major in Information and Communication Technology', 'BTLED-ICT'],
        ];

        foreach ($programs as [$name, $code]) {
            Program::firstOrCreate(
                ['name' => $name],
                [
                    'code' => $code,
                    'description' => 'Undergraduate program offered at QSU Diffun Campus.',
                    'active' => true,
                ],
            );
        }
    }
}