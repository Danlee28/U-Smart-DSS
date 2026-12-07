<?php

namespace App\Services;

use App\Models\Applicant;

class AdmissionDssEvaluator
{
    public function evaluate(Applicant $applicant): array
    {
        $preferences = $applicant->programPreferences()->with('program')->orderBy('rank')->get();
        $missing = [];
        if (!$preferences->count()) $missing[] = 'Three preferred programs have not been configured.';
        if ($preferences->count() !== 3) $missing[] = 'All three preferred programs are required.';
        if ($applicant->exam_score === null || !$applicant->exam_verified_at) $missing[] = 'A verified entrance examination score is required.';
        $results = [];
        $primary = null;

        foreach ($preferences as $preference) {
            $program = $preference->program;
            $failed = [];
            $programMissing = [];
            if (!$program || !$program->active) $programMissing[] = 'Program is unavailable or inactive.';
            elseif ($program->minimum_exam_score === null && empty($program->grade_requirements)) $programMissing[] = 'No approved qualification standards are configured for this program.';
            if ($applicant->exam_score === null || !$applicant->exam_verified_at) {
                $programMissing[] = 'Verified entrance examination score is missing.';
            } elseif ($program?->minimum_exam_score !== null && $applicant->exam_score < $program->minimum_exam_score) {
                $failed[] = 'Entrance examination score is below the configured minimum of '.$program->minimum_exam_score.'.';
            }
            foreach (($program?->grade_requirements ?? []) as $subject => $minimum) {
                $grade = $applicant->academic_grades[$subject] ?? null;
                if ($grade === null || !$applicant->academic_grades_verified_at) $programMissing[] = 'Verified grade for '.$subject.' is missing.';
                elseif ((float) $grade < (float) $minimum) $failed[] = $subject.' grade is below the configured minimum of '.$minimum.'.';
            }
            $status = $programMissing ? 'Incomplete Evaluation' : ($failed ? 'Not Eligible' : 'Eligible');
            if ($status === 'Eligible' && $primary === null) $primary = $program?->name;
            $results[] = [
                'program_id' => $program?->id,
                'program_name' => $program?->name ?? 'Unavailable program',
                'preference_rank' => $preference->rank,
                'exam_score' => $applicant->exam_score,
                'minimum_exam_score' => $program?->minimum_exam_score,
                'grades' => $applicant->academic_grades ?? [],
                'grade_requirements' => $program?->grade_requirements ?? [],
                'status' => $status,
                'explanation' => $status === 'Eligible' ? 'All configured requirements are met, subject to official admission review.' : implode(' ', array_merge($programMissing, $failed)),
                'missing_criteria' => $programMissing,
                'failed_criteria' => $failed,
            ];
        }
        $hasIncomplete = count($missing) > 0 || collect($results)->contains(fn ($row) => $row['status'] === 'Incomplete Evaluation');
        $overall = $hasIncomplete ? 'Incomplete Evaluation' : ($primary ? 'Pending Admission Review' : 'No Eligible Preferred Program');
        return ['status' => $overall, 'results' => $results, 'recommended_program' => $primary, 'missing_information' => $missing];
    }
}
