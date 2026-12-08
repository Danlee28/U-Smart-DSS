<?php

namespace Tests\Feature;

use App\Models\{Applicant, Program, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicantProgramPreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_login_redirects_to_the_sign_in_page(): void
    {
        $this->get('/login')->assertRedirect('/');
    }

    public function test_admission_dss_pages_render(): void
    {
        $admission = User::create(['name' => 'Admission Admin', 'email' => 'admission-ui@example.test', 'password' => 'password', 'role' => 'admission']);
        $this->actingAs($admission)->get('/admission/dss')->assertOk()->assertSee('Applicant evaluations')->assertSee('>Back</a>', false);
        $this->actingAs($admission)->get('/admission/dss/programs')->assertOk()->assertSee('Program qualification standards')->assertSee('>Back</a>', false);
        $this->actingAs($admission)->get('/dashboard')->assertOk()->assertSee('Admission Management')->assertSee('Applications by status')->assertSee('admission-sidebar')->assertSee('/admission/dss')->assertSee('href="#applicant-records"', false)->assertSee('/dashboard?status=Application%20started#applicant-records');
        $applicantUser = User::create(['name' => 'Applicant UI', 'email' => 'applicant-ui@example.test', 'password' => 'password', 'role' => 'student']);
        $applicant = Applicant::create(['user_id' => $applicantUser->id]);
        $this->actingAs($admission)->get('/admission/dss/applicants/'.$applicant->id)->assertOk()->assertSee('Verify examination and academic results')->assertSee('>Back</a>', false);
    }

    private function studentWithPrograms(): array
    {
        $user = User::create(['name' => 'Applicant', 'email' => 'applicant@example.test', 'password' => 'password', 'role' => 'student']);
        $applicant = Applicant::create(['user_id' => $user->id]);
        $programs = collect(['A', 'B', 'C'])->map(fn ($name) => Program::create(['name' => $name, 'active' => true]));
        return [$user, $applicant, $programs];
    }

    public function test_applicant_can_save_three_distinct_active_programs(): void
    {
        [$user, $applicant, $programs] = $this->studentWithPrograms();
        $response = $this->actingAs($user)->post('/admission-form', [
            'program_choice_1' => $programs[0]->id, 'program_choice_2' => $programs[1]->id, 'program_choice_3' => $programs[2]->id,
        ]);
        $response->assertRedirect('/dashboard?step=1');
        $this->assertSame(3, $applicant->programPreferences()->count());
        $this->assertSame('A', $applicant->fresh()->program);
    }

    public function test_duplicate_program_choices_are_rejected(): void
    {
        [$user, $applicant, $programs] = $this->studentWithPrograms();
        $response = $this->actingAs($user)->from('/dashboard')->post('/admission-form', [
            'program_choice_1' => $programs[0]->id, 'program_choice_2' => $programs[0]->id, 'program_choice_3' => $programs[2]->id,
        ]);
        $response->assertSessionHasErrors('program_choice_2');
        $this->assertSame(0, $applicant->programPreferences()->count());
    }

    public function test_name_based_choice_without_an_active_program_record_is_not_silently_reported_as_saved(): void
    {
        $user = User::create(['name' => 'Applicant', 'email' => 'legacy-choice@example.test', 'password' => 'password', 'role' => 'student']);
        $applicant = Applicant::create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->from('/dashboard')->post('/admission-form', [
            'address_region' => 'Region II',
            'address_city_municipality' => 'Tuguegarao City',
            'address_barangay' => 'Centro',
            'address_country' => 'Philippines',
            'birth_date' => '2005-01-01',
            'gender' => 'Prefer not to say',
            'program' => 'Bachelor of Science in Agriculture',
            'family_background' => 'Independent',
            'education_history' => 'Secondary education',
        ]);

        $response->assertRedirect('/dashboard');
        $response->assertSessionHasErrors('program');
        $this->assertNull($applicant->fresh()->program);
        $this->assertSame(0, $applicant->programPreferences()->count());
    }
}
