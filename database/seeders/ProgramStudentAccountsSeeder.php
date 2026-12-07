<?php

namespace Database\Seeders;

use App\Models\Applicant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ProgramStudentAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['Program Chair Agriculture', 'agriculture@gmail.com'],
            ['Program Chair Agricultural Biosystems Engineering', 'agriculturalbiosystemsengineering@gmail.com'],
            ['Program Chair Forestry', 'forestry@gmail.com'],
            ['Program Chair Nutrition and Dietetics', 'nutritionanddietetics@gmail.com'],
            ['Program Chair Elementary Education', 'elementaryeducation@gmail.com'],
            ['Program Chair Secondary Education', 'secondaryeducation@gmail.com'],
            ['Program Chair Technology and Livelihood Education', 'technologyandlivelihoodeducation@gmail.com'],
            ['Program Chair Criminology', 'criminology@gmail.com'],
            ['Program Chair Information Technology', 'informationtechnology@gmail.com'],
            ['Program Chair Office Administration', 'officeadministration@gmail.com'],
            ['Program Chair Hospitality Management', 'hospitalitymanagement@gmail.com'],
            ['Program Chair Tourism Management', 'tourismmanagement@gmail.com'],
        ];

        foreach ($accounts as [$name, $email]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'role' => 'program_chair', 'password' => Hash::make('admin')]
            );

            Applicant::where('user_id', $user->id)->delete();
        }    }
}
