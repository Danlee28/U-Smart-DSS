<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ProgramStudentAccountsSeeder::class);
        foreach ([
            ['Admission','Admission@gmail.com','admission'],
            ['Admin','admin@gmail.com','admin'],
        ] as [$name,$email,$role]) {
            User::updateOrCreate(['email'=>$email],['name'=>$name,'role'=>$role,'password'=>Hash::make('admin')]);
        }
    }
}
