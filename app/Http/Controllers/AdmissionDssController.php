<?php

namespace App\Http\Controllers;

use App\Models\{AdmissionEvaluation, Applicant, ExternalDataRecord, Program};
use App\Services\AdmissionDssEvaluator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB};
use Illuminate\Support\Facades\Schema;

class AdmissionDssController extends Controller
{
    private function admission(): void { abort_unless(Auth::user()?->role === 'admission', 403); }

    public function index(Request $request)
    {
        $this->admission();
        $filter = $request->query('filter');
        $applicants = Applicant::with(['user', 'programPreferences.program', 'latestAdmissionEvaluation'])
            ->when($request->filled('q'), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', '%'.$request->q.'%')->orWhere('email', 'like', '%'.$request->q.'%')))
            ->when($filter === 'pending', fn ($q) => $q->whereDoesntHave('latestAdmissionEvaluation'))
            ->when($filter === 'incomplete', fn ($q) => $q->whereHas('latestAdmissionEvaluation', fn ($e) => $e->where('status', 'Incomplete Evaluation')))
            ->when($filter === 'eligible', fn ($q) => $q->whereHas('latestAdmissionEvaluation', fn ($e) => $e->where('status', 'Pending Admission Review')->whereNotNull('recommended_program')))
            ->when($filter === 'none', fn ($q) => $q->whereHas('latestAdmissionEvaluation', fn ($e) => $e->where('status', 'No Eligible Preferred Program')))
            ->when($filter === 'published', fn ($q) => $q->whereHas('latestAdmissionEvaluation', fn ($e) => $e->whereNotNull('published_at')))
            ->latest()->paginate(20)->withQueryString();
        $externalContext = Schema::hasTable('external_data_records')
            ? ExternalDataRecord::with('source')->latest('retrieved_at')->limit(8)->get()
            : collect();
        return view('admission.dss.dashboard', compact('applicants', 'filter', 'externalContext'));
    }

    public function programs()
    {
        $this->admission();
        $programs = Program::orderBy('name')->paginate(20);
        return view('admission.dss.standards-page', compact('programs'));
    }

    public function storeProgram(Request $request)
    {
        $this->admission();
        $data = $request->validate([
            'name' => 'required|string|max:190|unique:programs,name', 'code' => 'nullable|string|max:40|unique:programs,code',
            'description' => 'nullable|string|max:3000', 'active' => 'sometimes|boolean',
            'minimum_exam_score' => 'nullable|numeric|min:0|max:1000', 'grade_requirements' => 'nullable|array',
            'grade_requirements.*' => 'required|numeric|min:0|max:1000',
            'new_subject' => 'nullable|string|max:100|required_with:new_minimum', 'new_minimum' => 'nullable|numeric|min:0|max:1000|required_with:new_subject',
        ]);
        if (!empty($data['new_subject']) && isset($data['new_minimum'])) $data['grade_requirements'][$data['new_subject']] = $data['new_minimum'];
        unset($data['new_subject'], $data['new_minimum']);
        $data['active'] = $request->boolean('active'); $data['updated_by'] = Auth::id();
        Program::create($data);
        return back()->with('success', 'Program requirements saved.');
    }

    public function updateProgram(Request $request, Program $program)
    {
        $this->admission();
        $data = $request->validate([
            'name' => 'required|string|max:190|unique:programs,name,'.$program->id, 'code' => 'nullable|string|max:40|unique:programs,code,'.$program->id,
            'description' => 'nullable|string|max:3000', 'active' => 'sometimes|boolean',
            'minimum_exam_score' => 'nullable|numeric|min:0|max:1000', 'grade_requirements' => 'nullable|array',
            'grade_requirements.*' => 'required|numeric|min:0|max:1000',
            'new_subject' => 'nullable|string|max:100|required_with:new_minimum', 'new_minimum' => 'nullable|numeric|min:0|max:1000|required_with:new_subject',
        ]);
        if (!empty($data['new_subject']) && isset($data['new_minimum'])) $data['grade_requirements'][$data['new_subject']] = $data['new_minimum'];
        unset($data['new_subject'], $data['new_minimum']);
        $data['active'] = $request->boolean('active'); $data['updated_by'] = Auth::id();
        $program->update($data);
        return back()->with('success', 'Program requirements updated. Existing published evaluations remain as saved snapshots.');
    }

    public function show(Applicant $applicant)
    {
        $this->admission();
        $applicant->load(['user', 'examVerifiedBy', 'programPreferences.program', 'admissionEvaluations.evaluatedBy', 'admissionEvaluations.publishedBy']);
        return view('admission.dss.applicant-review', compact('applicant'));
    }

    public function recordResults(Request $request, Applicant $applicant)
    {
        $this->admission();
        $data = $request->validate([
            'exam_score' => 'required|numeric|min:0|max:1000',
            'academic_grades' => 'nullable|array',
            'academic_grades.*' => 'required|numeric|min:0|max:1000',
            'new_subject' => 'nullable|string|max:100|required_with:new_grade', 'new_grade' => 'nullable|numeric|min:0|max:1000|required_with:new_subject',
        ]);
        if (!empty($data['new_subject']) && isset($data['new_grade'])) $data['academic_grades'][$data['new_subject']] = $data['new_grade'];
        $applicant->update(['exam_score' => $data['exam_score'], 'exam_verified_at' => now(), 'exam_verified_by' => Auth::id(), 'academic_grades' => $data['academic_grades'] ?? [], 'academic_grades_verified_at' => now(), 'academic_grades_verified_by' => Auth::id()]);
        return back()->with('success', 'Verified examination score and academic grades saved.');
    }

    public function evaluate(Applicant $applicant, AdmissionDssEvaluator $evaluator)
    {
        $this->admission();
        $evaluation = $evaluator->evaluate($applicant);
        DB::transaction(function () use ($applicant, $evaluation) {
            $lockedApplicant = Applicant::query()->lockForUpdate()->findOrFail($applicant->id);
            $version = ((int) $lockedApplicant->admissionEvaluations()->max('version')) + 1;
            $lockedApplicant->admissionEvaluations()->create([
                'version' => $version, 'status' => $evaluation['status'], 'results' => $evaluation,
                'recommended_program' => $evaluation['recommended_program'], 'evaluated_by' => Auth::id(), 'evaluated_at' => now(),
            ]);
        });
        return back()->with('success', 'Evaluation saved as a draft for review.');
    }

    public function publish(Request $request, AdmissionEvaluation $evaluation)
    {
        $this->admission();
        $data = $request->validate(['admin_next_steps' => 'nullable|string|max:2000']);
        $evaluation->update(['published_by' => Auth::id(), 'published_at' => now(), 'admin_next_steps' => $data['admin_next_steps'] ?? null]);
        return back()->with('success', 'Evaluation published to the applicant.');
    }
}
