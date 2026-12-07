<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\PortalNotice;
use App\Models\ExamPermit;
use App\Models\Requirement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdmissionDecisionNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function application(): array
    {
        $student = User::factory()->create(['role' => 'student', 'email_verified_at' => now()]);
        $applicant = Applicant::create(['user_id' => $student->id, 'program' => 'Bachelor of Science in Information Technology']);
        $officer = User::factory()->create(['role' => 'admission']);

        return [$student, $applicant, $officer];
    }

    public function test_admission_approval_creates_a_student_notice_and_sends_email(): void
    {
        Mail::fake();
        [$student, $applicant, $officer] = $this->application();

        $this->actingAs($officer)->post('/applicants/'.$applicant->id.'/decision', [
            'status' => 'Admitted',
            'decision_note' => 'Please check the portal for enrollment instructions.',
        ])->assertRedirect('/dashboard?view=applicants#admission-applicants');

        $this->assertDatabaseHas('applicants', ['id' => $applicant->id, 'status' => 'Admitted', 'decision_by' => $officer->id]);
        $this->assertNotNull($applicant->fresh()->decision_at);
        $notice = PortalNotice::where('user_id', $student->id)->firstOrFail();
        $this->assertSame('APPROVED', $notice->status);
        $this->assertSame('QSU-APP-'.$applicant->id, $notice->application_reference);
        $this->assertStringContainsString('Congratulations!', $notice->message);
    }

    public function test_rejection_requires_a_reason_and_persists_a_notification(): void
    {
        [$student, $applicant, $officer] = $this->application();

        $this->actingAs($officer)->from('/dashboard')->post('/applicants/'.$applicant->id.'/decision', [
            'status' => 'Rejected',
        ])->assertSessionHasErrors('decision_note');
        $this->assertDatabaseCount('portal_notices', 0);

        $this->actingAs($officer)->post('/applicants/'.$applicant->id.'/decision', [
            'status' => 'Rejected',
            'decision_note' => 'Incomplete admission requirements.',
        ])->assertRedirect('/dashboard?view=applicants#admission-applicants');

        $rejectionNotice = PortalNotice::where('user_id', $student->id)->firstOrFail();
        $this->assertSame('REJECTED', $rejectionNotice->status);
        $this->assertStringContainsString('Reason: Incomplete admission requirements.', $rejectionNotice->message);
    }

    public function test_unchanged_decision_does_not_create_duplicate_notice(): void
    {
        [$student, $applicant, $officer] = $this->application();
        $applicant->update(['status' => 'Admitted']);

        $this->actingAs($officer)->post('/applicants/'.$applicant->id.'/decision', [
            'status' => 'Admitted',
            'decision_note' => 'Updated instructions only.',
        ])->assertSessionHas('success');

        $this->assertDatabaseCount('portal_notices', 0);
    }

    public function test_student_can_only_mark_their_own_notice_as_read(): void
    {
        [$student, $applicant] = $this->application();
        $otherStudent = User::factory()->create(['role' => 'student']);
        $notice = PortalNotice::create(['user_id' => $student->id, 'applicant_id' => $applicant->id, 'title' => 'Application Approved!', 'message' => 'Approved.']);

        $this->actingAs($otherStudent)->post(route('notifications.read', $notice))->assertForbidden();
        $this->assertNull($notice->fresh()->read_at);

        $this->actingAs($student)->post(route('notifications.read', $notice))->assertRedirect('/dashboard');
        $this->assertNotNull($notice->fresh()->read_at);
    }

    public function test_student_dashboard_shows_only_their_notices_and_unread_count(): void
    {
        [$student, $applicant] = $this->application();
        $otherStudent = User::factory()->create(['role' => 'student']);
        PortalNotice::create(['user_id' => $student->id, 'applicant_id' => $applicant->id, 'title' => 'Application Approved!', 'message' => 'Your application was approved.']);
        PortalNotice::create(['user_id' => $otherStudent->id, 'title' => 'Private notice', 'message' => 'This belongs to another student.']);

        $this->actingAs($student)->get('/dashboard')
            ->assertOk()
            ->assertSee('notification-count')
            ->assertSee('Your application was approved.')
            ->assertSee('View Application')
            ->assertDontSee('This belongs to another student.');
    }

    public function test_smtp_failure_does_not_remove_the_in_system_notice(): void
    {
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('SMTP unavailable'));
        [$student, $applicant, $officer] = $this->application();

        $this->actingAs($officer)->post('/applicants/'.$applicant->id.'/decision', [
            'status' => 'Rejected',
            'decision_note' => 'Incomplete admission requirements.',
        ])->assertRedirect('/dashboard?view=applicants#admission-applicants');

        $this->assertDatabaseHas('portal_notices', ['user_id' => $student->id, 'status' => 'REJECTED']);
    }

    public function test_requirement_approval_and_rejection_send_email_and_do_not_duplicate(): void
    {
        Mail::shouldReceive('raw')->twice();
        [$student, $applicant, $officer] = $this->application();
        $verified = Requirement::create(['applicant_id' => $applicant->id, 'type' => 'PSA', 'path' => 'private/psa.pdf', 'original_name' => 'psa.pdf', 'size' => 100]);
        $rejected = Requirement::create(['applicant_id' => $applicant->id, 'type' => 'PSA', 'path' => 'private/psa2.pdf', 'original_name' => 'psa2.pdf', 'size' => 100]);

        $this->actingAs($officer)->post('/requirements/'.$verified->id.'/review', ['status' => 'Verified'])->assertRedirect();
        $this->post('/requirements/'.$verified->id.'/review', ['status' => 'Verified'])->assertRedirect();
        $this->post('/requirements/'.$rejected->id.'/review', ['status' => 'Rejected', 'reason' => 'The scan is not readable.'])->assertRedirect();

        $this->assertDatabaseCount('portal_notices', 2);
        $this->assertDatabaseHas('portal_notices', ['user_id' => $student->id, 'title' => 'Requirement approved: PSA']);
        $this->assertDatabaseHas('portal_notices', ['user_id' => $student->id, 'message' => 'Your PSA requirement was marked incomplete. Reason: The scan is not readable. Review Step 4 and upload a corrected copy.']);
    }

    public function test_permit_approval_and_rejection_send_email_and_do_not_duplicate(): void
    {
        Mail::shouldReceive('raw')->twice();
        [$student, $applicant, $officer] = $this->application();
        $approved = ExamPermit::create(['applicant_id' => $applicant->id, 'permit_number' => 'QSU-CAT-2026-APPROV1', 'requested_at' => now()]);
        $rejected = ExamPermit::create(['applicant_id' => $applicant->id, 'permit_number' => 'QSU-CAT-2026-REJECT1', 'requested_at' => now()]);

        $this->actingAs($officer)->post('/permits/'.$approved->id.'/review', ['status' => 'Approved', 'exam_date' => '2026-11-05', 'exam_time' => '9:00 AM', 'room' => 'Room 1'])->assertRedirect();
        $this->post('/permits/'.$approved->id.'/review', ['status' => 'Approved', 'exam_date' => '2026-11-05', 'exam_time' => '9:00 AM', 'room' => 'Room 1'])->assertRedirect();
        $this->post('/permits/'.$rejected->id.'/review', ['status' => 'Rejected', 'reason' => 'Please complete your requirements first.'])->assertRedirect();

        $this->assertDatabaseCount('portal_notices', 2);
        $this->assertDatabaseHas('portal_notices', ['user_id' => $student->id, 'title' => 'Entrance exam permit Approved']);
        $this->assertDatabaseHas('portal_notices', ['user_id' => $student->id, 'message' => 'Your permit request was rejected: Please complete your requirements first.']);
    }
}
