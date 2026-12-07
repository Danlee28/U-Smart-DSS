<?php

namespace Tests\Unit;

use App\Models\{Applicant, ApplicantProgramPreference, Program, User};
use App\Services\AdmissionDssEvaluator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdmissionDssEvaluatorTest extends TestCase
{
    use RefreshDatabase;

    private function applicantWithPrograms(float $score, array $minimums): Applicant
    {
        $user = User::create(['name' => 'Test Applicant', 'email' => uniqid().'@example.test', 'password' => 'password', 'role' => 'student']);
        $applicant = Applicant::create(['user_id' => $user->id, 'exam_score' => $score, 'exam_verified_at' => now(), 'academic_grades' => []]);
        foreach ($minimums as $rank => $minimum) {
            $program = Program::create(['name' => 'Program '.$rank, 'active' => true, 'minimum_exam_score' => $minimum]);
            ApplicantProgramPreference::create(['applicant_id' => $applicant->id, 'program_id' => $program->id, 'rank' => $rank + 1]);
        }
        return $applicant;
    }

    public function test_first_choice_is_recommended_when_eligible(): void
    {
        $result = app(AdmissionDssEvaluator::class)->evaluate($this->applicantWithPrograms(85, [70, 80, 90]));
        $this->assertSame('Program 0', $result['recommended_program']);
        $this->assertSame('Pending Admission Review', $result['status']);
    }

    public function test_second_choice_is_recommended_when_first_fails(): void
    {
        $result = app(AdmissionDssEvaluator::class)->evaluate($this->applicantWithPrograms(85, [90, 80, 90]));
        $this->assertSame('Program 1', $result['recommended_program']);
        $this->assertSame('Not Eligible', $result['results'][0]['status']);
    }

    public function test_no_eligible_choice_is_reported(): void
    {
        $result = app(AdmissionDssEvaluator::class)->evaluate($this->applicantWithPrograms(50, [60, 70, 80]));
        $this->assertNull($result['recommended_program']);
        $this->assertSame('No Eligible Preferred Program', $result['status']);
    }

    public function test_unverified_exam_makes_evaluation_incomplete(): void
    {
        $applicant = $this->applicantWithPrograms(85, [70, 80, 90]);
        $applicant->update(['exam_verified_at' => null]);
        $result = app(AdmissionDssEvaluator::class)->evaluate($applicant->fresh());
        $this->assertSame('Incomplete Evaluation', $result['status']);
        $this->assertNull($result['recommended_program']);
    }

    public function test_required_grade_must_be_verified(): void
    {
        $applicant = $this->applicantWithPrograms(85, [70, 80, 90]);
        $first = $applicant->programPreferences()->with('program')->first()->program;
        $first->update(['grade_requirements' => ['Mathematics' => 75]]);
        $applicant->update(['academic_grades' => ['Mathematics' => 90]]);
        $result = app(AdmissionDssEvaluator::class)->evaluate($applicant->fresh());
        $this->assertSame('Incomplete Evaluation', $result['results'][0]['status']);
        $applicant->update(['academic_grades_verified_at' => now()]);
        $result = app(AdmissionDssEvaluator::class)->evaluate($applicant->fresh());
        $this->assertSame('Eligible', $result['results'][0]['status']);
    }
}
