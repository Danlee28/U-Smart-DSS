<?php

namespace App\Http\Controllers;

use App\Models\{ActivityLog, Applicant, EnrollmentRecord, ExamPermit, PortalNotice, Program, Requirement, User};
use App\Mail\StudentAccountCreated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, DB, Hash, Log, Mail, Storage};
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Support\Str;

class PortalController extends Controller
{
    private function programCatalog(): array {
        return [
            'Bachelor of Science in Agriculture','Bachelor of Science in Agricultural Biosystems Engineering','Bachelor of Science in Forestry','Bachelor of Science in Nutrition and Dietetics',
            'Bachelor in Elementary Education','Bachelor of Secondary Education','Bachelor in Technology and Livelihood Education','Bachelor of Science in Criminology',
            'Bachelor of Science in Information Technology','Bachelor of Science in Office Administration','Bachelor of Science in Hospitality Management','Bachelor of Science in Tourism Management',
        ];
    }
    private function programRecommendations(Applicant $app): array {
        if ($app->exam_english_score===null || $app->exam_math_score===null || $app->exam_science_score===null || $app->exam_filipino_score===null) return [];
        $scores=['English'=>$app->exam_english_score/50*100,'Math'=>$app->exam_math_score/50*100,'Science'=>$app->exam_science_score/50*100,'Filipino'=>$app->exam_filipino_score/100*100];
        $weights=[
            'Bachelor of Science in Agriculture'=>['Science'=>.55,'Math'=>.25,'English'=>.10,'Filipino'=>.10],
            'Bachelor of Science in Agricultural Biosystems Engineering'=>['Math'=>.45,'Science'=>.40,'English'=>.10,'Filipino'=>.05],
            'Bachelor of Science in Forestry'=>['Science'=>.60,'Math'=>.20,'English'=>.10,'Filipino'=>.10],
            'Bachelor of Science in Nutrition and Dietetics'=>['Science'=>.60,'English'=>.15,'Math'=>.15,'Filipino'=>.10],
            'Bachelor in Elementary Education'=>['Filipino'=>.40,'English'=>.35,'Math'=>.15,'Science'=>.10],
            'Bachelor of Secondary Education'=>['English'=>.35,'Filipino'=>.30,'Science'=>.20,'Math'=>.15],
            'Bachelor in Technology and Livelihood Education'=>['Math'=>.30,'Science'=>.30,'Filipino'=>.20,'English'=>.20],
            'Bachelor of Science in Criminology'=>['Filipino'=>.35,'English'=>.30,'Science'=>.20,'Math'=>.15],
            'Bachelor of Science in Information Technology'=>['Math'=>.45,'Science'=>.35,'English'=>.15,'Filipino'=>.05],
            'Bachelor of Science in Office Administration'=>['English'=>.35,'Filipino'=>.30,'Math'=>.25,'Science'=>.10],
            'Bachelor of Science in Hospitality Management'=>['English'=>.35,'Filipino'=>.30,'Science'=>.20,'Math'=>.15],
            'Bachelor of Science in Tourism Management'=>['English'=>.40,'Filipino'=>.35,'Science'=>.15,'Math'=>.10],
        ];
        $preferences=array_filter([$app->program,$app->program_second_choice,$app->program_third_choice]);
        $ranked=[];
        foreach ($this->programCatalog() as $program) {
            $fit=0; foreach ($weights[$program] as $subject=>$weight) $fit+=$scores[$subject]*$weight;
            $ranked[]=['program'=>$program,'fit'=>round($fit,1),'selected'=>in_array($program,$preferences,true)];
        }
        usort($ranked,fn($a,$b)=>$b['fit']<=>$a['fit']);
        return array_slice($ranked,0,3);
    }
    private function log(string $action, string $details = ''): void { ActivityLog::create(['user_id' => Auth::id(), 'action' => $action, 'details' => $details]); }
    private function notify(Applicant $app, string $title, string $message): void {
        PortalNotice::create([
            'user_id'=>$app->user_id,
            'applicant_id'=>$app->id,
            'title'=>$title,
            'message'=>$message,
            'status'=>strtoupper($app->status ?: 'Update'),
            'application_reference'=>'QSU-APP-'.$app->id,
        ]);
    }
    private function emailStudentDecision(User $student, string $subject, array $lines, string $context, int $recordId): void {
        try {
            Mail::raw(implode("\n", $lines), function ($mail) use ($student, $subject) {
                $mail->to($student->email)->subject($subject);
            });
        } catch (\Throwable $exception) {
            Log::warning('Student decision email could not be sent.', [
                'context' => $context,
                'record_id' => $recordId,
                'student_id' => $student->id,
                'exception' => get_class($exception),
                'error_code' => $exception->getCode(),
            ]);
        }
    }
    private function mailerCannotDeliverExternally(array $mailer): bool {
        $nonDeliveryTransports = ['log', 'array', 'null'];
        $transport = $mailer['transport'] ?? null;
        if ($transport === null || in_array($transport, $nonDeliveryTransports, true)) return true;
        if ($transport === 'failover') {
            foreach (($mailer['mailers'] ?? []) as $fallbackMailer) {
                $fallbackTransport = config('mail.mailers.'.$fallbackMailer.'.transport');
                if (in_array($fallbackTransport, $nonDeliveryTransports, true)) return true;
            }
        }
        return false;
    }
    private function applicantReviewRedirect(Applicant $applicant, int $step) { return redirect('/dashboard?view=applicants&applicant='.$applicant->id.'&review_step='.$step); }
    private function role(...$roles): void { abort_unless(in_array(Auth::user()->role, $roles, true), 403); }
    public function home() { if (Auth::check()) return redirect('/dashboard'); return view('welcome'); }
    public function login(Request $r) {
        $data = $r->validate(['email'=>'required|email','password'=>'required','role'=>'required|in:student,admission,program_chair,admin']);
        $role=$data['role']; unset($data['role']);
        if (!Auth::attempt($data)) return back()->withErrors(['email'=>'The email or password is incorrect.'])->onlyInput('email');
        if (Auth::user()->role !== $role) { Auth::logout(); return back()->withErrors(['role'=>'Choose the account type assigned to this account.'])->onlyInput('email'); }
        $r->session()->regenerate(); $this->log('Login');
        $user=Auth::user();
        $hasPermit=$user->role==='student' && $user->applicant?->permits()->exists();
        return redirect($hasPermit?'/dashboard?view=updates':'/dashboard');
    }
    public function register(Request $r) {
        $connectionName = DB::getDefaultConnection();
        try {
            $connection = DB::connection($connectionName);
            $runtimeTarget = $connection->getDriverName() === 'mysql'
                ? (array) $connection->selectOne('SELECT DATABASE() AS database_name, @@hostname AS server_hostname')
                : ['database_name' => $connection->getDatabaseName(), 'server_hostname' => null];
            Log::info('Registration request database target.', [
                'connection' => $connectionName,
                'driver' => $connection->getDriverName(),
                'database' => $runtimeTarget['database_name'] ?? null,
                'server' => $runtimeTarget['server_hostname'] ?? null,
            ]);

            $data=$r->validateWithBag('registration', ['name'=>'required|string|max:150','email'=>['required','email','max:190',Rule::unique($connectionName.'.users','email')],'password'=>'required|string|min:8|confirmed','privacy'=>'accepted']);
            [$user, $applicant] = $connection->transaction(function () use ($data, $connectionName) {
                $user = (new User())->setConnection($connectionName);
                $user->fill(['name'=>$data['name'],'email'=>$data['email'],'password'=>Hash::make($data['password']),'role'=>'student','privacy_accepted_at'=>now()]);
                $user->save();

                $applicant = (new Applicant())->setConnection($connectionName);
                $applicant->user()->associate($user);
                $applicant->save();

                return [$user, $applicant];
            });
            Log::info('Student registration records persisted.', [
                'connection' => $connectionName,
                'driver' => $connection->getDriverName(),
                'database' => $runtimeTarget['database_name'] ?? null,
                'server' => $runtimeTarget['server_hostname'] ?? null,
                'user_id' => $user->id,
                'applicant_id' => $applicant->id,
            ]);
        } catch (QueryException $exception) {
            Log::error('Student registration database operation failed.', [
                'connection' => $connectionName,
                'driver' => config('database.connections.'.$connectionName.'.driver'),
                'host' => config('database.connections.'.$connectionName.'.host'),
                'database' => config('database.connections.'.$connectionName.'.database'),
                'exception' => get_class($exception),
                'sql_state' => $exception->errorInfo[0] ?? null,
                'driver_code' => $exception->errorInfo[1] ?? null,
            ]);

            return back()->withErrors([
                'email' => 'We could not create your account right now. Please check your details and try again. If this continues, contact the university.',
            ], 'registration')->withInput($r->only('name', 'email'));
        }
        Auth::login($user); $r->session()->regenerate();
        try {
            $this->log('Student account created');
        } catch (\Throwable $exception) {
            // An audit-log failure must not turn a successfully created account
            // into an apparent registration failure.
            Log::warning('Unable to write student registration activity log.', [
                'student_id' => $user->id,
                'exception' => get_class($exception),
                'error_code' => $exception->getCode(),
            ]);
        }
        $mailerName = (string) config('mail.default');
        $mailer = (array) config('mail.mailers.'.$mailerName, []);
        if ($this->mailerCannotDeliverExternally($mailer)) {
            Log::warning('Registration notification was not sent because the configured mail transport does not deliver externally.', [
                'user_id' => $user->id,
                'mailer' => $mailerName,
                'transport' => $mailer['transport'] ?? null,
            ]);
            return redirect('/dashboard?step=1')->with('success', 'Your account was created, but the notification email could not be sent. Please contact the university.');
        }
        try {
            Mail::to($user->email)->send(new StudentAccountCreated($user->name));
            return redirect('/dashboard?step=1')->with('success', 'Your account was created and the notification email was sent to the configured mail provider.');
        } catch (\Throwable $exception) {
            Log::warning('Registration notification email could not be sent.', [
                'user_id' => $user->id,
                'exception' => get_class($exception),
                'error_code' => $exception->getCode(),
            ]);

            return redirect('/dashboard?step=1')->with('success', 'Your account was created, but the notification email could not be sent. Please contact the university.');
        }
    }
    public function logout(Request $r) { $this->log('Logout'); Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken(); return redirect()->route('home')->with('success','You have logged out.'); }
    public function dashboard() {
        $user=Auth::user();
        abort_unless(in_array($user->role,['student','admission','program_chair','admin'],true),403);
        if ($user->role==='student') { $app=$user->applicant()->with(['documents','permits','programPreferences'])->first(); abort_unless($app,403); $programRecommendations=$this->programRecommendations($app); $requiredDocumentTypes=['PSA']; $latestDocuments=$app->documents->sortByDesc('id')->unique('type')->keyBy('type'); $latestPermit=$app->permits->sortByDesc('requested_at')->first(); $notices=PortalNotice::where('user_id',$user->id)->latest()->take(20)->get(); $unreadNoticeCount=PortalNotice::where('user_id',$user->id)->whereNull('read_at')->count(); $studentUpdatesView=$app->permits->isNotEmpty() && !request()->filled('step'); $addressRegions=json_decode(file_get_contents(public_path('data/psgc/regions.json')),true) ?: []; $programOptions=Program::where('active',true)->orderBy('name')->pluck('name')->all() ?: $this->programCatalog(); return view('portal',compact('user','app','programRecommendations','requiredDocumentTypes','latestDocuments','latestPermit','notices','unreadNoticeCount','studentUpdatesView','addressRegions','programOptions')); }
        if ($user->role==='program_chair') {
            $programChairAssignments=[
                'agriculture@gmail.com'=>'Bachelor of Science in Agriculture',
                'agriculturalbiosystemsengineering@gmail.com'=>'Bachelor of Science in Agricultural Biosystems Engineering',
                'forestry@gmail.com'=>'Bachelor of Science in Forestry',
                'nutritionanddietetics@gmail.com'=>'Bachelor of Science in Nutrition and Dietetics',
                'elementaryeducation@gmail.com'=>'Bachelor in Elementary Education',
                'secondaryeducation@gmail.com'=>'Bachelor of Secondary Education',
                'technologyandlivelihoodeducation@gmail.com'=>'Bachelor in Technology and Livelihood Education',
                'criminology@gmail.com'=>'Bachelor of Science in Criminology',
                'informationtechnology@gmail.com'=>'Bachelor of Science in Information Technology',
                'officeadministration@gmail.com'=>'Bachelor of Science in Office Administration',
                'hospitalitymanagement@gmail.com'=>'Bachelor of Science in Hospitality Management',
                'tourismmanagement@gmail.com'=>'Bachelor of Science in Tourism Management',
            ];
            $selectedProgram=$programChairAssignments[strtolower($user->email)] ?? null;
            abort_unless($selectedProgram,403,'No program is assigned to this Program Chair account.');
            $assessmentNotices=PortalNotice::where('user_id',$user->id)->where('title','like','Stamped assessment form submitted%')->latest()->take(20)->get();
            $assessmentNoticeCount=PortalNotice::where('user_id',$user->id)->where('title','like','Stamped assessment form submitted%')->whereNull('read_at')->count();
            $chairApplicants=Applicant::with(['user','documents','permits'])
                ->where(function($choices) use($selectedProgram) {
                    $choices->where('program',$selectedProgram)
                        ->orWhere('program_second_choice',$selectedProgram)
                        ->orWhere('program_third_choice',$selectedProgram);
                })
                ->latest('updated_at')
                ->get()
                ->each(function($applicant) use($selectedProgram) {
                    $choiceRank=$applicant->program===$selectedProgram ? '1st choice'
                        : ($applicant->program_second_choice===$selectedProgram ? '2nd choice' : '3rd choice');
                    $latestPsa=$applicant->documents->where('type','PSA')->sortByDesc('id')->first();
                    $applicant->setAttribute('program_choice_rank',$choiceRank);
                    $applicant->setAttribute('program_psa_status',$latestPsa?->status ?? 'Not submitted');
                });
            $chairEnrolledStudents=Applicant::with('user')->where('enrollment_status','Enrolled')->where('program',$selectedProgram)->get()->map(fn($applicant)=>[
                'name'=>$applicant->user?->name ?? 'Unknown student','student_number'=>$applicant->student_number ?: '-',
                'email'=>$applicant->user?->email ?: '-','program'=>$applicant->program,
                'year_level'=>$applicant->year_level ?: '-','section'=>$applicant->block_section ?: '-','semester'=>'-',
                'enrolled_at'=>$applicant->enrolled_at,
                'assessment_photo_url'=>$applicant->enrollment_assessment_photo ? route('applicants.assessment-photo',$applicant->id) : null,
            ])->concat(EnrollmentRecord::where('status','Enrolled')->where('program',$selectedProgram)->get()->map(fn($record)=>[
                'name'=>$record->student_name,'student_number'=>$record->student_number,
                'email'=>$record->email ?: '-','program'=>$record->program,
                'year_level'=>$record->year_level ?: '-','section'=>$record->block_section ?: '-','semester'=>$record->semester ?: '-',
                'enrolled_at'=>$record->enrolled_at,
                'assessment_photo_url'=>$record->assessment_photo ? route('enrollment-records.assessment-photo',$record->id) : null,
            ]))->sortBy('name')->values();
            $chairApprovedPermits=$chairApplicants->flatMap(fn($applicant)=>$applicant->permits->where('status','Approved')->map(fn($permit)=>[
                'id'=>$applicant->id,'student'=>$applicant->user?->name ?? 'Unknown applicant','email'=>$applicant->user?->email ?? '-',
                'student_number'=>$applicant->student_number ?: '-','program'=>$selectedProgram,
                'permit_number'=>$permit->permit_number,'exam_date'=>$permit->exam_date,'exam_time'=>$permit->exam_time,
                'exam_room'=>$permit->room,'approved_at'=>$permit->updated_at,
            ]))->sortByDesc('approved_at')->values();
            return view('portal',compact('user','chairApplicants','selectedProgram','assessmentNotices','assessmentNoticeCount','chairEnrolledStudents','chairApprovedPermits'));
        }
        if ($user->role==='admin') {
            $year=now()->year;
            $thisYearApplicants=Applicant::with(['user','documents','permits'])->whereYear('created_at',$year)->latest()->get();
            $thisYearEnrolled=Applicant::with('user')->where('enrollment_status','Enrolled')->whereYear('enrolled_at',$year)->latest('enrolled_at')->get()->map(fn($app)=>[
                'name'=>$app->user?->name ?? 'Unknown applicant','email'=>$app->user?->email ?? '',
                'program'=>$app->program ?: 'Not selected','enrollment_status'=>$app->enrollment_status,
                'section'=>$app->block_section ?: '-','semester'=>null,'year_level'=>$app->year_level,'enrolled_at'=>$app->enrolled_at,
            ])->concat(EnrollmentRecord::where('status','Enrolled')->whereYear('enrolled_at',$year)->latest('enrolled_at')->get()->map(fn($record)=>[
                'name'=>$record->student_name,'email'=>$record->email ?? '',
                'program'=>$record->program,'enrollment_status'=>$record->status,
                'section'=>$record->block_section ?: '-','semester'=>$record->semester,'year_level'=>$record->year_level,'enrolled_at'=>$record->enrolled_at,
            ]))->sortByDesc('enrolled_at')->values();
            $encodedEnrolled=EnrollmentRecord::where('status','Enrolled')->whereYear('enrolled_at',$year)->get();
            $admissionStatusCounts=collect(['Application started','Qualified','Admitted','Not qualified','Rejected'])->mapWithKeys(fn($status)=>[$status=>$thisYearApplicants->where('status',$status)->count()]);
            $admissionMax=max(1,$admissionStatusCounts->max());
            $admissionBars=$admissionStatusCounts->map(fn($count,$label)=>['label'=>$label,'count'=>$count,'width'=>round($count*100/$admissionMax)])->values();
            $monthlyApplications=collect(range(1,12))->map(function($month) use ($thisYearApplicants) { $count=$thisYearApplicants->filter(fn($app)=>$app->created_at?->month===$month)->count(); return ['label'=>date('M',mktime(0,0,0,$month,1)),'count'=>$count]; });
            $monthMax=max(1,$monthlyApplications->max('count'));
            $monthlyApplications=$monthlyApplications->map(fn($item)=>$item+['width'=>round($item['count']*100/$monthMax)]);
            $programNames=$thisYearApplicants->pluck('program')->filter()->merge($thisYearEnrolled->pluck('program'))->unique();
            $programSummary=$programNames->map(fn($program)=>['program'=>$program,'applicants'=>$thisYearApplicants->where('program',$program)->count(),'enrolled'=>$thisYearEnrolled->where('program',$program)->count()])->sortByDesc('applicants')->take(10)->values();            $programCatalog=array_flip($this->programCatalog());
            $programChoiceSummary=[];
            foreach (['1st Choice'=>'program','2nd Choice'=>'program_second_choice','3rd Choice'=>'program_third_choice'] as $category=>$field) {
                $groups=$thisYearApplicants->filter(fn($app)=>filled($app->{$field}) && isset($programCatalog[$app->{$field}]))->groupBy(fn($app)=>$app->{$field});
                $highest=$groups->max(fn($group)=>$group->count()) ?? 0;
                $programChoiceSummary[$category]=$groups->map(function($group,$program) use ($year,$highest,$thisYearEnrolled) {
                    $enrolledFollowed=$group->filter(fn($app)=>$app->enrollment_status==='Enrolled' && $app->enrolled_at?->year===$year && $app->program===$program)->count();
                    return ['program'=>$program,'applicants'=>$group->count(),'enrolled_followed'=>$enrolledFollowed,'enrolled_students'=>$thisYearEnrolled->where('program',$program)->count(),'is_top'=>$highest>0 && $group->count()===$highest];
                })->sortByDesc('applicants')->values();
            }
                        $programChoiceInsights=[];
            foreach ($programChoiceSummary as $category=>$rows) {
                $top=$rows->firstWhere('is_top',true);
                $programChoiceInsights[]=$top
                    ? ['title'=>$category.' leader: '.$top['program'],'message'=>$top['applicants'].' current-year applicants selected this program as their '.$category.'. '.$top['enrolled_students'].' students are enrolled in this course this year across linked applicant and enrollment records; '.$top['enrolled_followed'].' applicants who selected it are enrolled in it.']
                    : ['title'=>$category.' demand','message'=>'No current-year applicants have selected a valid program for this choice.'];
            }
            $semesterCounts=collect(['First Semester','Second Semester','Summer','Semester not set'])->mapWithKeys(fn($semester)=>[$semester=>$encodedEnrolled->filter(fn($record)=>($record->semester ?: 'Semester not set')===$semester)->count()]);
        $enrollmentRecordsThisYear=EnrollmentRecord::whereYear('created_at',$year)->get();
        $enrollmentMonthly=collect(range(1,12))->map(function($month) use ($thisYearEnrolled,$enrollmentRecordsThisYear) {
            $count=$thisYearEnrolled->filter(fn($record)=>$record['enrolled_at']?->month===$month)->count();
            return ['label'=>date('M',mktime(0,0,0,$month,1)),'count'=>$count,
                'enrolled'=>$count,
                'dropped'=>$enrollmentRecordsThisYear->filter(fn($record)=>$record->status==='Dropped' && $record->created_at?->month===$month)->count()];
        });
        $admissionMonthlyStatus=collect(range(1,12))->map(function($month) use ($thisYearApplicants) {
            $row=['label'=>date('M',mktime(0,0,0,$month,1)),'total'=>0];
            foreach (['Application started','Qualified','Admitted','Not qualified','Rejected'] as $status) {
                $row[$status]=$thisYearApplicants->filter(fn($app)=>$app->status===$status && $app->created_at?->month===$month)->count();
                $row['total']+=$row[$status];
            }
            return $row;
        });
        $enrollmentByProgram=$thisYearEnrolled->groupBy(fn($record)=>$record['program'] ?: 'Program not selected')->map(fn($records,$program)=>['label'=>$program,'count'=>$records->count()])->sortByDesc('count')->take(10)->values();
        $enrolledDecisionSupport=[];
        $droppedCount=$enrollmentRecordsThisYear->where('status','Dropped')->count();
        $missingSemester=$encodedEnrolled->filter(fn($record)=>blank($record->semester))->count();
        if($droppedCount>0) $enrolledDecisionSupport[]=['level'=>'attention','title'=>'Dropped enrollment records','message'=>$droppedCount.' student record(s) were marked dropped this year. Review the reasons and confirm whether follow-up is needed.'];
        if($missingSemester>0) $enrolledDecisionSupport[]=['level'=>'info','title'=>'Semester details missing','message'=>$missingSemester.' enrolled record(s) do not have a semester recorded. Complete the semester field for accurate monitoring.'];
        if(!$enrolledDecisionSupport) $enrolledDecisionSupport[]=['level'=>'clear','title'=>'No enrollment issues detected','message'=>'No dropped records or missing semester details were found in this yearÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¦ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¦ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¾ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢s enrollment data.'];
        $startedCount=$thisYearApplicants->where('status','Application started')->count();
        $admissionDecisionSupport=[];
        if($startedCount>0) $admissionDecisionSupport[]=['level'=>'attention','title'=>'Applications need review','message'=>$startedCount.' application(s) are still marked Application started. Check for incomplete documents or pending review.'];
        $qualifiedCount=$thisYearApplicants->where('status','Qualified')->count();
        if($qualifiedCount>0) $admissionDecisionSupport[]=['level'=>'info','title'=>'Qualified applicants awaiting a decision','message'=>$qualifiedCount.' applicant(s) are qualified but not yet marked admitted. Review the pending decisions.'];
        if(!$admissionDecisionSupport) $admissionDecisionSupport[]=['level'=>'clear','title'=>'No admission issues detected','message'=>'There are no applications awaiting initial review or qualified applicants awaiting an admission decision this year.'];
            $presidentMetrics=[
                'Applications this year'=>$thisYearApplicants->count(),
                'Admitted this year'=>$thisYearApplicants->where('status','Admitted')->count(),
                'Qualified this year'=>$thisYearApplicants->where('status','Qualified')->count(),
                'Enrolled this year'=>$thisYearEnrolled->count(),
            ];
            $presidentReports=['summary'=>'/reports/summary','csv'=>'/reports/export'];
            // The shared portal view also contains admission workflow panels that
            // reference $apps. Keep those panels safe if the role markup changes.
            $apps=$thisYearApplicants;
            return view('portal',compact('user','year','apps','thisYearApplicants','thisYearEnrolled','admissionBars','monthlyApplications','programSummary','programChoiceSummary','programChoiceInsights','semesterCounts','presidentMetrics','presidentReports','enrollmentMonthly','admissionMonthlyStatus','enrollmentByProgram','enrolledDecisionSupport','admissionDecisionSupport'));
        }
        $apps=Applicant::with(['user','documents','permits'])->latest()->get();
        $applicantsByYear=$apps->groupBy(fn($app)=>$app->created_at?->format('Y') ?? 'Unknown')->map(fn($group)=>$group->count())->sortKeysDesc();
        $programFits=$apps->mapWithKeys(fn($app)=>[$app->id=>$this->programRecommendations($app)]);
        $requiredDocumentTypes=['PSA'];
        $total=max(1,$apps->count()); $allDocs=$apps->flatMap->documents->whereIn('type',$requiredDocumentTypes); $stats=['Applicants'=>$apps->count(),'Qualified'=>$apps->whereIn('status',['Qualified','Admitted'])->count(),'Requirements pending'=>$allDocs->where('status','Pending')->count(),'Ready for enrollment'=>$apps->where('enrollment_status','Ready')->count(),'Enrolled'=>$apps->where('enrollment_status','Enrolled')->count(),'Permits pending'=>$apps->flatMap->permits->where('status','Pending')->count()];
        $qualifiedApplicants=$apps->where('status','Qualified')->count();
        $pendingApplications=$apps->whereIn('status',['Application started','Qualified'])->count();
        $incompleteRequirementIds=$apps->filter(fn($app)=>collect($requiredDocumentTypes)->contains(fn($type)=>$app->documents->where('type',$type)->sortByDesc('id')->first()?->status !== 'Verified'))->pluck('id')->flip()->all();
        $incompleteRequirements=count($incompleteRequirementIds);        $delayedDocs=$allDocs->where('status','Pending')->filter(fn($d)=>$d->created_at->lt(now()->subDays(7)))->count();
        $delayedPermits=$apps->flatMap->permits->where('status','Pending')->filter(fn($p)=>$p->requested_at->lt(now()->subDays(3)))->count();
        $submittedDocumentTypes=$apps->sum(fn($app)=>$app->documents->whereIn('type',$requiredDocumentTypes)->pluck('type')->unique()->count());
        $qualifiedCount=$apps->whereIn('status',['Qualified','Admitted'])->count();
        $verifiedCount=$allDocs->where('status','Verified')->count();
        $analysis=['Qualification rate'=>round($qualifiedCount*100/$total,1).'%','Requirements submitted'=>round(min(100,$submittedDocumentTypes*100/($total*count($requiredDocumentTypes))),1).'%','Verification rate'=>$allDocs->count()?round($verifiedCount*100/$allDocs->count(),1).'%':'0%','Enrollment rate'=>round($stats['Enrolled']*100/$total,1).'%','Follow-up alerts'=>$apps->filter(fn($a)=>$a->status==='Application started'||$a->documents->whereIn('type',$requiredDocumentTypes)->where('status','Pending')->isNotEmpty()||$a->permits->where('status','Pending')->isNotEmpty())->count(),'Delayed document reviews (>7 days)'=>$delayedDocs,'Delayed permit reviews (>3 days)'=>$delayedPermits];
        $barRows = function (array $counts) { $max=max(1,max($counts ?: [0])); return collect($counts)->map(fn($count,$label)=>['label'=>$label,'count'=>$count,'width'=>round($count*100/$max)])->values(); };
        $applicationCounts=['Application started'=>$apps->where('status','Application started')->count(),'Qualified'=>$apps->where('status','Qualified')->count(),'Admitted'=>$apps->where('status','Admitted')->count(),'Not qualified'=>$apps->where('status','Not qualified')->count(),'Rejected'=>$apps->where('status','Rejected')->count()];        $applicationStatusColors=['Application started'=>'#f59e0b','Qualified'=>'#22c55e','Admitted'=>'#15803d','Not qualified'=>'#ef4444','Rejected'=>'#991b1b'];
        $applicationTotal=array_sum($applicationCounts);
        $applicationBars=$barRows($applicationCounts)->map(function($bar) use ($applicationStatusColors) { $bar['color']=$applicationStatusColors[$bar['label']]; return $bar; });
        $applicationPieGradient='conic-gradient(#e5e7eb 0% 100%)';
        if ($applicationTotal>0) { $cursor=0; $stops=[]; foreach ($applicationCounts as $status=>$count) { $next=$cursor+($count*100/$applicationTotal); $stops[]=$applicationStatusColors[$status].' '.round($cursor,2).'% '.round($next,2).'%'; $cursor=$next; } $applicationPieGradient='conic-gradient('.implode(', ',$stops).')'; }
        $documentCounts=['Pending'=>$allDocs->where('status','Pending')->count(),'Verified'=>$allDocs->where('status','Verified')->count(),'Rejected'=>$allDocs->where('status','Rejected')->count()];
        $allPermits=$apps->flatMap->permits; $scoredApps=$apps->whereNotNull('exam_score');
        $admissionAnalytics=['applicationBars'=>$applicationBars,'applicationPieGradient'=>$applicationPieGradient,'documentBars'=>$barRows($documentCounts),'approvedPermits'=>$allPermits->where('status','Approved')->count(),'completedExams'=>$apps->whereNotNull('exam_completed_at')->count(),'scoredApplicants'=>$scoredApps->count(),'averageScore'=>$scoredApps->count()?round($scoredApps->avg('exam_score'),1):null];
        $registrarRecords=EnrollmentRecord::all();
        $enrollmentCounts=['Draft'=>$apps->where('enrollment_status','Draft')->count(),'Not started'=>$apps->where('enrollment_status','Not started')->count(),'In progress'=>$apps->where('enrollment_status','In progress')->count(),'Ready'=>$apps->where('enrollment_status','Ready')->count(),'Enrolled'=>$apps->where('enrollment_status','Enrolled')->count()+$registrarRecords->where('status','Enrolled')->count(),'Dropped'=>$registrarRecords->where('status','Dropped')->count()];
        $programBreakdown=$apps->groupBy(fn($a)=>$a->program ?: 'Program not selected')->map(fn($group,$program)=>['program'=>$program,'applicants'=>$group->count(),'qualified'=>$group->whereIn('status',['Qualified','Admitted'])->count(),'enrolled'=>$group->where('enrollment_status','Enrolled')->count(),'width'=>round($group->count()*100/max(1,$apps->count()))])->sortByDesc('applicants')->take(8)->values();
        $blockBreakdown=$apps->whereNotNull('block_section')->groupBy('block_section')->map(fn($group,$section)=>['section'=>$section,'count'=>$group->count()])->sortByDesc('count')->take(8)->values();
        $encodedEnrolledRecords=$registrarRecords->where('status','Enrolled');
        $programNames=$apps->pluck('program')->filter()->merge($encodedEnrolledRecords->pluck('program')->filter())->unique();
        $programBreakdown=$programNames->map(function($program) use($apps,$encodedEnrolledRecords) {
            $applicantGroup=$apps->where('program',$program);
            $enrolled=$applicantGroup->where('enrollment_status','Enrolled')->count()+$encodedEnrolledRecords->where('program',$program)->count();
            return ['program'=>$program,'applicants'=>$applicantGroup->count(),'enrolled'=>$enrolled,'width'=>round($enrolled*100/max(1,$apps->where('enrollment_status','Enrolled')->count()+$encodedEnrolledRecords->count()))];
        })->sortByDesc('enrolled')->take(8)->values();
        $sectionTotals=$apps->where('enrollment_status','Enrolled')->whereNotNull('block_section')->countBy('block_section');
        $encodedSectionTotals=$encodedEnrolledRecords->whereNotNull('block_section')->countBy('block_section');
        $sections=$sectionTotals->keys()->merge($encodedSectionTotals->keys())->unique()->mapWithKeys(fn($section)=>[$section=>$sectionTotals->get($section,0)+$encodedSectionTotals->get($section,0)]);
        $blockBreakdown=$sections->map(fn($count,$section)=>['section'=>$section,'count'=>$count])->sortByDesc('count')->take(8)->values();
        $encodedEnrollmentTrend=$encodedEnrolledRecords->whereNotNull('enrolled_at')->filter(fn($record)=>$record->enrolled_at->gte(now()->startOfMonth()->subMonths(11)));
        $monthlyEnrollmentTrend=collect(range(11,0))->map(function($monthsAgo) use($apps,$encodedEnrollmentTrend) {
            $month=now()->startOfMonth()->subMonths($monthsAgo);
            $nextMonth=$month->copy()->addMonth();
            $applicantCount=$apps->filter(fn($app)=>$app->enrollment_status==='Enrolled' && $app->enrolled_at && $app->enrolled_at->gte($month) && $app->enrolled_at->lt($nextMonth))->count();
            $recordCount=$encodedEnrollmentTrend->filter(fn($record)=>$record->enrolled_at->gte($month) && $record->enrolled_at->lt($nextMonth))->count();
            return ['label'=>$month->format('M y'),'count'=>$applicantCount+$recordCount];
        });
        $trendMax=max(1,$monthlyEnrollmentTrend->max('count'));
        $monthlyEnrollmentTrend=$monthlyEnrollmentTrend->map(fn($item)=>$item+['height'=>max($item['count'] ? 8 : 2,round($item['count']*100/$trendMax))]);
        $lastTwoTrendMonths=$monthlyEnrollmentTrend->slice(-2)->values();
        $latestMonthCount=$lastTwoTrendMonths->last()['count'] ?? 0;
        $previousMonthCount=$lastTwoTrendMonths->first()['count'] ?? 0;
        $trendDifference=$latestMonthCount-$previousMonthCount;
        $trendDescription=$trendDifference===0?'the same number as the previous month':($trendDifference>0?'up by '.$trendDifference.' from the previous month':'down by '.abs($trendDifference).' from the previous month');
        $applicantProgramTotals=$apps->where('enrollment_status','Enrolled')->countBy(fn($app)=>$app->program ?: 'Program not selected');
        $encodedProgramTotals=$encodedEnrolledRecords->countBy(fn($record)=>$record->program ?: 'Program not selected');
        $programTotals=$applicantProgramTotals->keys()->merge($encodedProgramTotals->keys())->unique()->mapWithKeys(fn($program)=>[$program=>$applicantProgramTotals->get($program,0)+$encodedProgramTotals->get($program,0)]);
        $sortedProgramTotals=$programTotals->sortDesc();
        $topEnrollmentProgram=$sortedProgramTotals->isNotEmpty() ? $sortedProgramTotals->keys()->first() : null;

        $registrationTrend=collect(range(5,0))->map(function($monthsAgo) use ($apps) {
            $month=now()->startOfMonth()->subMonths($monthsAgo);
            $nextMonth=$month->copy()->addMonth();
            return ['label'=>$month->format('M'),'count'=>$apps->filter(fn($app)=>$app->created_at && $app->created_at->gte($month) && $app->created_at->lt($nextMonth))->count()];
        })->values();
        $trendMax=max(1,$registrationTrend->max('count'));
        $trendPoints=$registrationTrend->map(fn($item,$index)=>['x'=>10+($index*56),'y'=>90-round($item['count']*70/$trendMax),'label'=>$item['label'],'count'=>$item['count']]);
        $registrationTrendLine=$trendPoints->map(fn($point)=>$point['x'].','.$point['y'])->implode(' ');
        $presidentCharts=[
            'admissionStages'=>$barRows(['Application started'=>$apps->where('status','Application started')->count(),'Qualified / admitted'=>$qualifiedCount,'Not qualified / rejected'=>$apps->whereIn('status',['Not qualified','Rejected'])->count()]),
            'enrollmentStages'=>$barRows($enrollmentCounts),
            'progress'=>[
                ['label'=>'Qualification rate','value'=>round($qualifiedCount*100/$total,1)],
                ['label'=>'Requirements submitted','value'=>round(min(100,$submittedDocumentTypes*100/$total),1)],
                ['label'=>'Requirement verification','value'=>$allDocs->count()?round($verifiedCount*100/$allDocs->count(),1):0],
                ['label'=>'Enrollment rate','value'=>round($stats['Enrolled']*100/$total,1)],
            ],
            'registrationTrend'=>$trendPoints,
            'registrationTrendLine'=>$registrationTrendLine,
        ];
        $readyNotEnrolled=$apps->where('enrollment_status','Ready')->count();
        $inProgressEnrollment=$apps->where('enrollment_status','In progress')->count();
        $notStartedEnrollment=$apps->where('enrollment_status','Not started')->count();
        $enrolledWithoutSection=$apps->where('enrollment_status','Enrolled')->filter(fn($a)=>blank($a->block_section))->count();
        $dssNotifications=[];
        if ($user->role==='admission') {
            $dssTitle='Admission Decision Support';
            if ($delayedDocs) $dssNotifications[]=['level'=>'urgent','title'=>'Document reviews are overdue','href'=>'/dashboard?view=applicants&filter=documents#admission-applicants','message'=>$delayedDocs.' pending document(s) have waited more than 7 days. Review the oldest items first.'];
            elseif ($stats['Requirements pending']) $dssNotifications[]=['level'=>'attention','title'=>'Documents need review','href'=>'/dashboard?view=applicants&filter=documents#admission-applicants','message'=>$stats['Requirements pending'].' document(s) are waiting for verification or rejection.'];
            if ($delayedPermits) $dssNotifications[]=['level'=>'urgent','title'=>'Permit requests are overdue','href'=>'/dashboard?view=permits#admission-permits','message'=>$delayedPermits.' pending permit request(s) have waited more than 3 days. Review and schedule or record a reason.'];
            elseif ($stats['Permits pending']) $dssNotifications[]=['level'=>'attention','title'=>'Permit requests need review','href'=>'/dashboard?view=permits#admission-permits','message'=>$stats['Permits pending'].' permit request(s) are awaiting a decision.'];
            $startedApplications=$apps->where('status','Application started')->count();
            if ($startedApplications) $dssNotifications[]=['level'=>'attention','title'=>'Applications are incomplete','href'=>'/dashboard?view=applicants&filter=started#admission-applicants','message'=>$startedApplications.' application(s) remain at Application started. Check whether applicants need follow-up.'];
            $dssInsights=[
                ['title'=>'Document review queue','message'=>$stats['Requirements pending'].' document(s) are pending review. '.$delayedDocs.' have been waiting over 7 days. '.($stats['Requirements pending']?'Review the oldest pending documents and record a decision.':'No pending documents; continue monitoring new submissions.')],
                ['title'=>'Entrance permit queue','message'=>$stats['Permits pending'].' permit request(s) are pending. '.$delayedPermits.' have been waiting over 3 days. '.($stats['Permits pending']?'Review pending requests and assign exam details or record the reason for rejection.':'No pending permits; continue monitoring new requests.')],
                ['title'=>'Application progress','message'=>$analysis['Follow-up alerts'].' application(s) may need follow-up. Check incomplete applications and outstanding document or permit reviews.'],
            ];
        } else {
            $dssTitle='University Decision Support';
            if ($delayedDocs || $delayedPermits) $dssNotifications[]=['level'=>'urgent','title'=>'Admission reviews are overdue','message'=>$delayedDocs.' document review(s) and '.$delayedPermits.' permit review(s) have passed their review thresholds.'];
            if ($readyNotEnrolled || $enrolledWithoutSection) $dssNotifications[]=['level'=>'attention','title'=>'Enrollment follow-up is needed','message'=>$readyNotEnrolled.' applicant(s) are ready but not enrolled; '.$enrolledWithoutSection.' enrolled student(s) have no section recorded.'];
            if (!$dssNotifications && ($stats['Requirements pending'] || $stats['Permits pending'] || $inProgressEnrollment)) $dssNotifications[]=['level'=>'info','title'=>'Work is moving through the system','message'=>$stats['Requirements pending'].' document(s) and '.$stats['Permits pending'].' permit(s) are pending; '.$inProgressEnrollment.' enrollment(s) are in progress.'];
            $dssInsights=[
                ['title'=>'Admissions requiring attention','message'=>$analysis['Follow-up alerts'].' application(s) may need follow-up; '.$delayedDocs.' document review(s) and '.$delayedPermits.' permit review(s) are beyond their review thresholds.'],
                ['title'=>'Enrollment requiring attention','message'=>$readyNotEnrolled.' applicant(s) are ready but not enrolled, '.$inProgressEnrollment.' are in progress, and '.$enrolledWithoutSection.' enrolled student(s) have no section recorded.'],
                ['title'=>'Current overview','message'=>$stats['Applicants'].' applicant record(s), '.$stats['Qualified'].' qualified or admitted, and '.$stats['Enrolled'].' enrolled. Use the admission and enrollment breakdowns below to review the underlying details.'],
            ];
        }
        if (!$dssNotifications) $dssNotifications[]=['level'=>'clear','title'=>'No immediate follow-up alerts','message'=>'No records currently meet the DSS alert conditions. New alerts will appear as records change.'];
        $dssNotificationCount=count(array_filter($dssNotifications,fn($notification)=>in_array($notification['level'],['urgent','attention'],true)));
        $logs=ActivityLog::with('user')->latest()->take(12)->get();
        $enrollmentPrograms=$this->programCatalog();
        $allEnrolledStudents=Applicant::with('user')->where('enrollment_status','Enrolled')->get()->map(fn($app)=>[
            'name'=>$app->user?->name ?? 'Unknown student','student_number'=>$app->student_number ?: '-',
            'email'=>$app->user?->email ?: '-','program'=>$app->program ?: 'Not selected',
            'academic_year'=>$app->academic_year ?: '-','year_level'=>$app->year_level ?: '-',
            'semester'=>'-','section'=>$app->block_section ?: '-','enrolled_at'=>$app->enrolled_at,
            'assessment_photo_url'=>$app->enrollment_assessment_photo ? route('applicants.assessment-photo',$app->id) : null,
        ])->concat(EnrollmentRecord::where('status','Enrolled')->get()->map(fn($record)=>[
            'name'=>$record->student_name,'student_number'=>$record->student_number,
            'email'=>$record->email ?: '-','program'=>$record->program,
            'academic_year'=>$record->academic_year ?: '-','year_level'=>$record->year_level ?: '-',
            'semester'=>$record->semester ?: '-','section'=>$record->block_section ?: '-',
            'enrolled_at'=>$record->enrolled_at,
            'assessment_photo_url'=>$record->assessment_photo ? route('enrollment-records.assessment-photo',$record->id) : null,
        ]))->sortByDesc('enrolled_at')->values();
        return view('portal',compact('user','apps','programFits','stats','analysis','pendingApplications','qualifiedApplicants','incompleteRequirements','incompleteRequirementIds','admissionAnalytics','presidentCharts','dssTitle','dssInsights','dssNotifications','dssNotificationCount','applicantsByYear','logs','enrollmentPrograms','allEnrolledStudents'));
    }
    public function storeEnrollmentRecord(Request $request) {
        $this->role('admission','admin');
        $data=$request->validate([
            'student_name'=>'required|string|max:150',
            'student_number'=>'required|string|max:100|unique:enrollment_records,student_number',
            'email'=>'required|email|max:190',
            'program'=>'required|string|in:'.implode(',', $this->programCatalog()),
            'academic_year'=>['required','regex:/^\d{4}-\d{4}$/','max:20'],
            'year_level'=>'required|in:1st Year,2nd Year,3rd Year,4th Year,5th Year',
            'semester'=>'required|in:First Semester,Second Semester,Summer',
            'block_section'=>'required|string|max:100',
            'enrolled_at'=>'required|date',
            'assessment_photo'=>'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        $data['status']='Enrolled';
        $assessmentPath=$request->file('assessment_photo')->store('private/enrollment-assessment-photos','local');
        if (!$assessmentPath) return back()->withErrors(['assessment_photo'=>'The assessment form photo could not be stored. Please try again.'])->withInput();
        $data['assessment_photo']=$assessmentPath;
        EnrollmentRecord::create($data);
        $this->log('Enrolled student recorded',$data['student_name'].' — '.$data['program']);
        return redirect('/dashboard?view=enrolled-students')->with('success','Enrolled student saved. The record is now available in the enrolled students list and Admin dashboard.');
    }
    public function enrollmentRecordAssessmentPhoto(EnrollmentRecord $record): BinaryFileResponse {
        $this->role('admission','admin','program_chair');
        if (Auth::user()->role==='program_chair') {
            $assignments=[
                'agriculture@gmail.com'=>'Bachelor of Science in Agriculture',
                'agriculturalbiosystemsengineering@gmail.com'=>'Bachelor of Science in Agricultural Biosystems Engineering',
                'forestry@gmail.com'=>'Bachelor of Science in Forestry',
                'nutritionanddietetics@gmail.com'=>'Bachelor of Science in Nutrition and Dietetics',
                'elementaryeducation@gmail.com'=>'Bachelor in Elementary Education',
                'secondaryeducation@gmail.com'=>'Bachelor of Secondary Education',
                'technologyandlivelihoodeducation@gmail.com'=>'Bachelor in Technology and Livelihood Education',
                'criminology@gmail.com'=>'Bachelor of Science in Criminology',
                'informationtechnology@gmail.com'=>'Bachelor of Science in Information Technology',
                'officeadministration@gmail.com'=>'Bachelor of Science in Office Administration',
                'hospitalitymanagement@gmail.com'=>'Bachelor of Science in Hospitality Management',
                'tourismmanagement@gmail.com'=>'Bachelor of Science in Tourism Management',
            ];
            abort_unless(($assignments[strtolower(Auth::user()->email)] ?? null)===$record->program,403);
        }
        abort_unless($record->assessment_photo && Storage::disk('local')->exists($record->assessment_photo),404);
        $path=Storage::disk('local')->path($record->assessment_photo);
        return response()->file($path,['Content-Type'=>mime_content_type($path),'X-Content-Type-Options'=>'nosniff']);
    }
    public function adminActivity(Request $request) {
        abort_unless(Auth::user()->role==='admin',403);
        $year=now()->year;
        $yearChoices=$request->validate(['comparison_year'=>'nullable|integer|min:2000|max:'.$year,'latest_year'=>'nullable|integer|min:2000|max:'.$year]);
        $comparisonYear=(int)($yearChoices['comparison_year']??($year-1));
        $latestYear=(int)($yearChoices['latest_year']??$year);
        if($comparisonYear >= $latestYear) abort(422,'Choose an earlier comparison year and a later latest year.');
        $applicants=Applicant::with(['user','documents','permits'])->whereYear('created_at',$year)->latest()->get();
        $enrolledApplicants=Applicant::with('user')->where('enrollment_status','Enrolled')->whereYear('enrolled_at',$year)->latest('enrolled_at')->get();
        $encodedEnrolled=EnrollmentRecord::where('status','Enrolled')->whereYear('enrolled_at',$year)->latest('enrolled_at')->get();
        $admissionCounts=collect(['Application started','Qualified','Admitted','Not qualified','Rejected'])->mapWithKeys(fn($status)=>[$status=>$applicants->where('status',$status)->count()]);
        $admissionMax=max(1,$admissionCounts->max());
        $admissionBars=$admissionCounts->map(fn($count,$label)=>['label'=>$label,'count'=>$count,'width'=>round($count*100/$admissionMax)])->values();
        $monthlyApplications=collect(range(1,12))->map(function($month) use ($applicants) { $count=$applicants->filter(fn($app)=>$app->created_at?->month===$month)->count(); return ['label'=>date('M',mktime(0,0,0,$month,1)),'count'=>$count]; });
        $monthMax=max(1,$monthlyApplications->max('count'));
        $monthlyApplications=$monthlyApplications->map(fn($item)=>$item+['width'=>round($item['count']*100/$monthMax)])->values();
        $enrolledByProgram=$enrolledApplicants->groupBy(fn($app)=>$app->program ?: 'Program not selected')->map->count();
        $encodedByProgram=$encodedEnrolled->countBy(fn($record)=>$record->program ?: 'Program not selected');
        $programNames=$applicants->pluck('program')->filter()->merge($enrolledByProgram->keys())->merge($encodedByProgram->keys())->unique();
        $programSummary=$programNames->map(fn($program)=>['program'=>$program,'applicants'=>$applicants->where('program',$program)->count(),'enrolled'=>$enrolledByProgram->get($program,0)+$encodedByProgram->get($program,0)])->sortByDesc('applicants')->take(10)->values();
        $semesterCounts=collect(['First Semester','Second Semester','Summer','Semester not set'])->mapWithKeys(fn($semester)=>[$semester=>$encodedEnrolled->filter(fn($record)=>($record->semester ?: 'Semester not set')===$semester)->count()]);
        $enrollmentRecordsThisYear=EnrollmentRecord::whereYear('created_at',$year)->get();
        $droppedEnrollmentRecords=EnrollmentRecord::where('status','Dropped')->whereYear('created_at',$year)->latest()->get();
        $trendApplicants=Applicant::where('enrollment_status','Enrolled')->whereYear('enrolled_at',$latestYear)->get(['enrolled_at']);
        $trendRegistrarEnrolled=EnrollmentRecord::where('status','Enrolled')->whereYear('enrolled_at',$latestYear)->get(['enrolled_at']);
        $enrollmentMonthly=collect(range(1,12))->map(function($month) use ($trendApplicants,$trendRegistrarEnrolled) {
            $enrolled=$trendApplicants->filter(fn($app)=>$app->enrolled_at?->month===$month)->count()+$trendRegistrarEnrolled->filter(fn($record)=>$record->enrolled_at?->month===$month)->count();
            return ['label'=>date('M',mktime(0,0,0,$month,1)),'count'=>$enrolled,'enrolled'=>$enrolled];
        })->values();
        $admissionMonthlyStatus=collect(range(1,12))->map(function($month) use ($applicants) {
            $row=['label'=>date('M',mktime(0,0,0,$month,1)),'total'=>0];
            foreach (['Application started','Qualified','Admitted','Not qualified','Rejected'] as $status) {
                $row[$status]=$applicants->filter(fn($app)=>$app->status===$status && $app->created_at?->month===$month)->count();
                $row['total']+=$row[$status];
            }
            return $row;
        })->values();
        $enrolledProgramCounts=$enrolledApplicants->groupBy(fn($app)=>$app->program ?: 'Program not selected')->map->count();
        $encodedProgramCounts=$encodedEnrolled->countBy(fn($record)=>$record->program ?: 'Program not selected');
        $enrollmentByProgram=$enrolledProgramCounts->keys()->merge($encodedProgramCounts->keys())->unique()->map(fn($program)=>['label'=>$program,'count'=>$enrolledProgramCounts->get($program,0)+$encodedProgramCounts->get($program,0)])->sortByDesc('count')->take(10)->values();
        $comparisonAsOf=now()->format('M d');
        $comparisonPeriodText=$latestYear===$year?'through '.$comparisonAsOf:'during the full year';
        $comparisonCutoff=($latestYear===$year?now()->copy():now()->copy()->endOfYear())->year($comparisonYear)->toDateString();
        $latestCutoff=($latestYear===$year?now()->copy():now()->copy()->endOfYear())->year($latestYear)->toDateString();
        $pastApplicants=Applicant::where('enrollment_status','Enrolled')->whereYear('enrolled_at',$comparisonYear)->whereDate('enrolled_at','<=',$comparisonCutoff)->get(['program']);
        $pastRegistrarRecords=EnrollmentRecord::where('status','Enrolled')->whereYear('enrolled_at',$comparisonYear)->whereDate('enrolled_at','<=',$comparisonCutoff)->get(['program']);
        $latestApplicants=Applicant::where('enrollment_status','Enrolled')->whereYear('enrolled_at',$latestYear)->whereDate('enrolled_at','<=',$latestCutoff)->get(['program']);
        $latestRegistrarRecords=EnrollmentRecord::where('status','Enrolled')->whereYear('enrolled_at',$latestYear)->whereDate('enrolled_at','<=',$latestCutoff)->get(['program']);
        $pastApplicantCounts=$pastApplicants->groupBy(fn($app)=>$app->program ?: 'Program not selected')->map->count();
        $pastRegistrarCounts=$pastRegistrarRecords->countBy(fn($record)=>$record->program ?: 'Program not selected');
        $latestApplicantCounts=$latestApplicants->groupBy(fn($app)=>$app->program ?: 'Program not selected')->map->count();
        $latestRegistrarCounts=$latestRegistrarRecords->countBy(fn($record)=>$record->program ?: 'Program not selected');
        $pastProgramCounts=$pastApplicantCounts->keys()->merge($pastRegistrarCounts->keys())->unique()->mapWithKeys(fn($program)=>[$program=>$pastApplicantCounts->get($program,0)+$pastRegistrarCounts->get($program,0)]);
        $latestProgramCounts=$latestApplicantCounts->keys()->merge($latestRegistrarCounts->keys())->unique()->mapWithKeys(fn($program)=>[$program=>$latestApplicantCounts->get($program,0)+$latestRegistrarCounts->get($program,0)]);
        $enrollmentYearComparison=$pastProgramCounts->keys()->merge($latestProgramCounts->keys())->unique()->map(function($program) use ($pastProgramCounts,$latestProgramCounts,$comparisonYear,$latestYear) {
            $past=$pastProgramCounts->get($program,0); $latest=$latestProgramCounts->get($program,0); $change=$latest-$past;
            return ['program'=>$program,'past_year'=>$comparisonYear,'past_count'=>$past,'latest_year'=>$latestYear,'latest_count'=>$latest,'change'=>$change,'change_percent'=>$past?round($change*100/$past):null];
        })->sortByDesc('latest_count')->values();
        $enrollmentByProgram=$enrollmentYearComparison->map(fn($item)=>['label'=>$item['program'],'count'=>$item['latest_count']])->values();
        $enrolledDecisionSupport=[];
        $droppedCount=$enrollmentRecordsThisYear->where('status','Dropped')->count();
        $missingSemester=$encodedEnrolled->filter(fn($record)=>blank($record->semester))->count();
        if($droppedCount>0) $enrolledDecisionSupport[]=['level'=>'attention','title'=>'Dropped enrollment records','message'=>$droppedCount.' student record(s) were marked dropped this year. Review the reasons and confirm whether follow-up is needed.'];
        if($missingSemester>0) $enrolledDecisionSupport[]=['level'=>'info','title'=>'Semester details missing','message'=>$missingSemester.' enrolled record(s) do not have a semester recorded. Complete the semester field for accurate monitoring.'];
        $growthPrograms=$enrollmentYearComparison->filter(fn($item)=>$item['past_count']>0 && $item['change_percent']>=20);
        $decliningPrograms=$enrollmentYearComparison->filter(fn($item)=>$item['past_count']>=2 && $item['change_percent']<=-20);
        $newPrograms=$enrollmentYearComparison->filter(fn($item)=>$item['past_count']===0 && $item['latest_count']>0);
        foreach($growthPrograms->take(3) as $program) $enrolledDecisionSupport[]=['level'=>'info','title'=>'Enrollment growth: '.$program['program'],'message'=>$program['latest_count'].' enrolled '.$comparisonPeriodText.' '.$latestYear.' compared with '.$program['past_count'].' '.$comparisonPeriodText.' '.$comparisonYear.' (up '.$program['change_percent'].'%). Review classroom, faculty, and advising capacity for this program.'];
        foreach($decliningPrograms->take(3) as $program) $enrolledDecisionSupport[]=['level'=>'attention','title'=>'Enrollment decline: '.$program['program'],'message'=>$program['latest_count'].' enrolled '.$comparisonPeriodText.' '.$latestYear.' compared with '.$program['past_count'].' '.$comparisonPeriodText.' '.$comparisonYear.' (down '.abs($program['change_percent']).'%). Review applicant interest, retention, and barriers with the program team.'];
        foreach($newPrograms->take(3) as $program) $enrolledDecisionSupport[]=['level'=>'info','title'=>'New enrollment activity: '.$program['program'],'message'=>$program['latest_count'].' student(s) enrolled in '.$latestYear.'; no enrolled records were found in '.$comparisonYear.'. Review whether staffing and course capacity are ready for this intake.'];
        if($pastApplicants->isEmpty() && $pastRegistrarRecords->isEmpty()) $enrolledDecisionSupport[]=['level'=>'info','title'=>'Comparison year has no enrolled records','message'=>'No enrolled records were found for '.$comparisonYear.'. Choose another comparison year to review program trends.'];
        if(!$enrolledDecisionSupport) $enrolledDecisionSupport[]=['level'=>'clear','title'=>'No enrollment issues detected','message'=>'No dropped records or missing semester details were found in this yearÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¾ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¦ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€šÃ‚Â ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¾Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¦ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¾ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã‚Â¦ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã¢â‚¬Â ÃƒÂ¢Ã¢â€šÂ¬Ã¢â€žÂ¢ÃƒÆ’Ã†â€™Ãƒâ€šÃ‚Â¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â¬ÃƒÆ’Ã¢â‚¬Â¦Ãƒâ€šÃ‚Â¡ÃƒÆ’Ã†â€™Ãƒâ€ Ã¢â‚¬â„¢ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬Ãƒâ€¦Ã‚Â¡ÃƒÆ’Ã†â€™ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡ÃƒÆ’Ã¢â‚¬Å¡Ãƒâ€šÃ‚Â¢s enrollment data.'];
        $admissionDecisionSupport=[];
        $startedCount=$applicants->where('status','Application started')->count();
        $qualifiedCount=$applicants->where('status','Qualified')->count();
        if($startedCount>0) $admissionDecisionSupport[]=['level'=>'attention','title'=>'Applications need review','message'=>$startedCount.' application(s) are still marked Application started. Check for incomplete documents or pending review.'];
        if($qualifiedCount>0) $admissionDecisionSupport[]=['level'=>'info','title'=>'Qualified applicants awaiting a decision','message'=>$qualifiedCount.' applicant(s) are qualified but not yet marked admitted. Review the pending decisions.'];
        $delayedDocuments=$applicants->flatMap->documents->where('status','Pending')->filter(fn($document)=>$document->created_at?->lt(now()->subDays(7)))->count();
        $delayedPermits=$applicants->flatMap->permits->where('status','Pending')->filter(fn($permit)=>$permit->requested_at?->lt(now()->subDays(3)))->count();
        if($delayedDocuments>0) $admissionDecisionSupport[]=['level'=>'urgent','title'=>'Document reviews are delayed','message'=>$delayedDocuments.' pending document review(s) are older than seven days. Prioritize reviewing these submissions.'];
        if($delayedPermits>0) $admissionDecisionSupport[]=['level'=>'attention','title'=>'Exam permit requests are pending','message'=>$delayedPermits.' exam permit request(s) have been pending for more than three days. Review scheduling or approval status.'];
        if(!$admissionDecisionSupport) $admissionDecisionSupport[]=['level'=>'clear','title'=>'No admission issues detected','message'=>'There are no applications awaiting initial review or qualified applicants awaiting an admission decision this year.'];
        $toRecord=fn($app)=>[
            'name'=>$app->user?->name ?? 'Unknown applicant',
            'email'=>$app->user?->email ?? '',
            'program'=>$app->program ?: 'Not selected',
            'admission_status'=>$app->status,
            'enrollment_status'=>$app->enrollment_status,
            'section'=>$app->block_section ?: '-',
            'semester'=>null,
            'created_at'=>$app->created_at?->format('M d, Y h:i A'),
            'enrolled_at'=>$app->enrolled_at?->format('M d, Y h:i A'),
        ];
        return response()->json([
            'year'=>$year,
            'comparison_year'=>$comparisonYear,
            'latest_year'=>$latestYear,
            'comparison_period'=>$latestYear===$year?'YTD through '.$comparisonAsOf:'Full calendar year',
            'applicants'=>$applicants->map($toRecord)->values(),
            'enrolled'=>$enrolledApplicants->map($toRecord)->concat($encodedEnrolled->map(fn($record)=>[
                'name'=>$record->student_name,
                'email'=>$record->email ?? '',
                'program'=>$record->program,
                'enrollment_status'=>$record->status,
                'section'=>$record->block_section ?: '-',
                'semester'=>$record->semester ?: 'Semester not set',
                'enrolled_at'=>$record->enrolled_at?->format('M d, Y h:i A'),
            ]))->concat($droppedEnrollmentRecords->map(fn($record)=>[
                'name'=>$record->student_name,
                'email'=>$record->email ?? '',
                'program'=>$record->program,
                'enrollment_status'=>'Dropped',
                'section'=>$record->block_section ?: '-',
                'semester'=>$record->semester ?: 'Semester not set',
                'enrolled_at'=>'-',
            ]))->values(),
            'analytics'=>[
                'metrics'=>['applications'=>$applicants->count(),'admitted'=>$applicants->where('status','Admitted')->count(),'qualified'=>$applicants->where('status','Qualified')->count(),'enrolled'=>$enrolledApplicants->count()+$encodedEnrolled->count()],
                'admissionBars'=>$admissionBars,
                'monthlyApplications'=>$monthlyApplications,
                'programSummary'=>$programSummary,
                'semesterCounts'=>$semesterCounts,
                'admissionMonthlyStatus'=>$admissionMonthlyStatus,
                'enrollmentMonthly'=>$enrollmentMonthly,
                'enrollmentByProgram'=>$enrollmentByProgram,
                'enrollmentYearComparison'=>$enrollmentYearComparison,
                'enrolledDecisionSupport'=>$enrolledDecisionSupport,
                'admissionDecisionSupport'=>$admissionDecisionSupport,
            ],
            'updated_at'=>now()->format('M d, Y h:i:s A'),
        ]);
    }
    public function saveForm(Request $r) {
        $this->role('student');
        $app=Auth::user()->applicant;
        abort_unless($app,403);

        // Accept the normalized program IDs used by API clients as well as the
        // name-based fields rendered by the current student form.
        $choiceKeys=['program_choice_1','program_choice_2','program_choice_3'];
        if ($r->hasAny($choiceKeys)) {
            $choices=$r->validate([
                'program_choice_1'=>'required|integer|exists:programs,id',
                'program_choice_2'=>'nullable|integer|distinct|exists:programs,id',
                'program_choice_3'=>'nullable|integer|distinct|exists:programs,id',
            ]);
            $ids=array_values(array_filter(array_map(fn($key)=>$choices[$key]??null,$choiceKeys)));
            $programs=Program::where('active',true)->whereIn('id',$ids)->get()->keyBy('id');
            if ($programs->count()!==count($ids)) return back()->withErrors(['program_choice_1'=>'Choose active programs from the available list.'])->withInput();
            $names=array_map(fn($id)=>$programs[$id]->name,$ids);
            DB::transaction(function() use ($app,$ids,$names) {
                $app->update(['program'=>$names[0]??null,'program_second_choice'=>$names[1]??null,'program_third_choice'=>$names[2]??null]);
                $app->programPreferences()->delete();
                foreach($ids as $rank=>$programId) $app->programPreferences()->create(['program_id'=>$programId,'rank'=>$rank+1]);
            });
            return redirect('/dashboard?step=2')->with('success','Program preferences saved.');
        }

        $programChoices=Program::where('active',true)->pluck('name')->all();
        $catalog=array_values(array_unique(array_merge($this->programCatalog(),$programChoices)));
        // A profile photo is optional; when supplied it must still pass the
        // same image type, size, and square-dimension checks below.
        $photoRule='nullable|image|mimes:jpg,jpeg,png,webp|max:2048';
        $data=$r->validate([
            'wizard_next'=>'sometimes|integer|in:3,4',
            'phone'=>'nullable|string|max:30','address'=>'nullable|string|max:2000',
            'address_region'=>'required|string|max:100','address_province'=>'nullable|string|max:150',
            'address_city_municipality'=>'required|string|max:150','address_barangay'=>'required|string|max:150',
            'address_purok'=>'nullable|string|max:150','address_purok_other'=>'nullable|string|max:150',
            'address_postal_code'=>'nullable|string|max:20','address_country'=>'required|string|max:100',
            'birth_date'=>'required|date|before_or_equal:today','gender'=>'required|in:Female,Male,Prefer not to say,Other',
            'program'=>['nullable','string',Rule::in($catalog)],
            'program_second_choice'=>['nullable','string',Rule::in($catalog)],
            'program_third_choice'=>['nullable','string',Rule::in($catalog)],
            'family_background'=>'required|string|max:5000','education_history'=>'required|string|max:5000',
            'education_history_detail'=>'nullable|string|max:5000','f2_data'=>'nullable|array',
            'f2_data.*'=>'nullable|string|max:2000','profile_photo'=>$photoRule,
        ]);
        if (filled($data['phone'] ?? null)) {
            $phoneDigits = preg_replace('/\D+/', '', $data['phone']);
            if (str_starts_with($phoneDigits, '63')) $phoneDigits = substr($phoneDigits, 2);
            if (str_starts_with($phoneDigits, '0')) $phoneDigits = substr($phoneDigits, 1);
            if (strlen($phoneDigits) < 7 || strlen($phoneDigits) > 10) return back()->withErrors(['phone'=>'Enter a valid Philippine phone number.'])->withInput();
            $data['phone'] = '+63' . $phoneDigits;
        } else {
            $data['phone'] = null;
        }
        if (($data['address_purok']??null)==='Other') { if (empty($data['address_purok_other'])) return back()->withErrors(['address_purok'=>'Enter your purok name.'])->withInput(); $data['address_purok']=$data['address_purok_other']; }
        unset($data['address_purok_other']);
        $choices=array_values(array_filter([$data['program']??$app->program,$data['program_second_choice']??$app->program_second_choice,$data['program_third_choice']??$app->program_third_choice]));
        if(count($choices)!==count(array_unique($choices))) return back()->withErrors(['program_second_choice'=>'Each program preference must be different.'])->withInput();
        if ((int) $r->input('wizard_next', 1) === 4 && blank($data['f2_data']['emergency'] ?? null)) return back()->withErrors(['f2_data.emergency'=>'Enter an emergency contact number.'])->withInput();
        if (isset($data['f2_data'])) {
            if (blank($data['f2_data']['emergency'] ?? null)) return back()->withErrors(['f2_data.emergency'=>'Enter an emergency contact number.'])->withInput();
            unset($data['f2_data']['other']);
            $data['f2_data']['father_name'] = $data['f2_data']['father_name'] ?? ($data['f2_data']['father'] ?? null);
            $data['f2_data']['mother_name'] = $data['f2_data']['mother_name'] ?? ($data['f2_data']['mother'] ?? null);
            unset($data['f2_data']['father'], $data['f2_data']['mother']);
            if (($data['family_background'] ?? $app->family_background) === 'Independent') unset($data['f2_data']['father_name'], $data['f2_data']['mother_name'], $data['f2_data']['father_occupation'], $data['f2_data']['mother_occupation']);
            if (($data['family_background'] ?? $app->family_background)==='Single parent') {
                $parentEntries=array_filter(['father'=>$data['f2_data']['father_name']??null,'mother'=>$data['f2_data']['mother_name']??null],fn($value)=>filled(trim((string)$value)));
                if(count($parentEntries)!==1) return back()->withErrors(['f2_data.father_name'=>'For a single-parent household, enter the full name of either the father or the mother.'])->withInput();
            }
        }
        if ($r->hasFile('profile_photo')) {
            $image=@getimagesize($r->file('profile_photo')->getRealPath());
            if (!$image || $image[0]!==$image[1]) return back()->withErrors(['profile_photo'=>'Upload a square 2x2 photo.'])->withInput();
        }
        $previousPhoto=$app->profile_photo;
        if ($r->hasFile('profile_photo')) {
            $storedPhoto=$r->file('profile_photo')->store('private/profile-photos','local');
            if (!$storedPhoto) return back()->withErrors(['profile_photo'=>'The photo could not be stored. Please try again.'])->withInput();
            $data['profile_photo']=$storedPhoto;
        }
        if ($r->has('f2_data')) $data['f2_submitted_at']=now();
        $preferences=array_values(array_filter([$data['program']??$app->program,$data['program_second_choice']??$app->program_second_choice,$data['program_third_choice']??$app->program_third_choice]));
        if(count($preferences)!==count(array_unique($preferences))) return back()->withErrors(['program_second_choice'=>'Each program preference must be different.'])->withInput();
        DB::transaction(function() use ($app,$data,$preferences) {
            $matchingPrograms=Program::where('active',true)->whereIn('name',$preferences)->get()->keyBy('name');
            if ($preferences && $matchingPrograms->count()!==count($preferences)) {
                throw ValidationException::withMessages([
                    'program' => 'One or more selected programs are not configured as active programs. Please choose from the current program list or contact Admission staff.',
                ]);
            }

            $app->update($data);
            $app->programPreferences()->delete();
            foreach($preferences as $rank=>$name) $app->programPreferences()->create(['program_id'=>$matchingPrograms[$name]->id,'rank'=>$rank+1]);
        });
        if ($previousPhoto && isset($data['profile_photo'])) Storage::disk('local')->delete($previousPhoto);
        $this->log($r->has('f2_data')?'F2 Personal Data Form submitted':'Admission form updated', 'Applicant #'.$app->id);
        $next=(int)$r->input('wizard_next',1); if(!in_array($next,[1,2,3,4,5],true)) $next=1;
        return redirect('/dashboard?step='.$next)->with('success','Form saved.');
    }
    public function upload(Request $r) {
        $this->role('student'); $data=$r->validate(['type'=>'required|in:PSA','document'=>'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120']);
        $app=Auth::user()->applicant; abort_unless($app,403);
        $existing=$app->documents()->where('type',$data['type'])->orderByDesc('created_at')->orderByDesc('id')->first();
        if($existing && $existing->status!=='Rejected') return back()->withErrors(['document'=>$existing->status==='Verified'?'This requirement has already been verified.':'This requirement is waiting for Admission to review it.'])->withInput();
        $file=$data['document']; $oldPath=$existing?->path; $path=$file->store('private/requirements','local');
        if (!$path) return back()->withErrors(['document'=>'The document could not be stored. Please try again.'])->withInput();
        if($existing) $existing->update(['path'=>$path,'original_name'=>$file->getClientOriginalName(),'size'=>$file->getSize(),'status'=>'Pending','review_reason'=>null,'reviewed_by'=>null,'reviewed_at'=>null]);
        else Requirement::create(['applicant_id'=>$app->id,'type'=>$data['type'],'path'=>$path,'original_name'=>$file->getClientOriginalName(),'size'=>$file->getSize()]);
        if($oldPath) Storage::disk('local')->delete($oldPath);
        $this->log($existing?'Requirement replacement uploaded':'Requirement uploaded',$data['type']); return back()->with('success',$existing?'Corrected document uploaded and queued for review.':'Document uploaded and queued for review.');
    }
    public function reviewDocument(Request $r, Requirement $requirement) {
        $this->role('admission'); $data=$r->validate(['status'=>'required|in:Verified,Rejected','reason'=>'nullable|string|max:1000']);
        $changed=$requirement->status!==$data['status'];
        $requirement->update(['status'=>$data['status'],'review_reason'=>$data['reason']??null,'reviewed_by'=>Auth::id(),'reviewed_at'=>now()]);
        if ($changed) {
            $applicant=$requirement->applicant;
            $student=$applicant->user;
            $verified=$data['status']==='Verified';
            $title=$verified?'Requirement approved: '.$requirement->type:'Requirement rejected: '.$requirement->type;
            $message=$verified
                ? 'Your '.$requirement->type.' requirement was verified by the QSU Diffun Campus Admission Office.'
                : 'Your '.$requirement->type.' requirement was marked incomplete. '.($data['reason']?'Reason: '.$data['reason'].' ':'').'Review Step 4 and upload a corrected copy.';
            $this->notify($applicant,$title,$message);
            $this->emailStudentDecision($student,
                $verified?'U-Smart DSS - Admission Requirement Verified':'U-Smart DSS - Admission Requirement Needs Correction',
                [
                    'Student: '.$student->name,
                    'Requirement: '.$requirement->type,
                    'Status: '.($verified?'APPROVED':'REJECTED'),
                    'Date of decision: '.$requirement->reviewed_at->setTimezone('Asia/Manila')->format('F j, Y g:i A'),
                    ...(!$verified && filled($data['reason']??null)?['Reason: '.$data['reason']]:[]),
                    $verified?'Your submitted requirement has been verified. Please check your student portal for the next admission steps.':'Please sign in to your student portal, review Step 4, and upload a corrected copy for Admission to review.',
                ],
                'admission requirement',
                $requirement->id
            );
        }
        $this->log('Requirement '.$data['status'],'Requirement #'.$requirement->id);
        if ($data['status']==='Verified') return $this->applicantReviewRedirect($requirement->applicant,2)->with('success','Document accepted. Continue with the permit review.');
        return $this->applicantReviewRedirect($requirement->applicant,1)->with('success','Requirement marked incomplete. The applicant can review the instructions in Step 4.');
    }
    public function downloadDocument(Requirement $requirement): BinaryFileResponse {
        abort_unless(Auth::user()->role==='admission' || Auth::user()->role==='admin' || (Auth::user()->role==='student' && Auth::user()->applicant?->id===$requirement->applicant_id),403);
        abort_unless(Storage::disk('local')->exists($requirement->path),404);
        return response()->download(Storage::disk('local')->path($requirement->path),$requirement->original_name);
    }
    public function previewRequirement(Requirement $requirement): BinaryFileResponse {
        abort_unless(Auth::user()->role==='admission' || Auth::user()->role==='admin' || (Auth::user()->role==='student' && Auth::user()->applicant?->id===$requirement->applicant_id),403);
        abort_unless(Storage::disk('local')->exists($requirement->path),404);
        $path=Storage::disk('local')->path($requirement->path);
        $mime=mime_content_type($path);
        abort_unless(in_array($mime,['image/jpeg','image/png','application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document'],true),415);
        return response()->file($path,['Content-Type'=>$mime,'X-Content-Type-Options'=>'nosniff'])->setContentDisposition('inline',basename($path));
    }    public function profilePhoto(Applicant $applicant): BinaryFileResponse {
        abort_unless(Auth::user()->role==='admission' || Auth::user()->role==='admin' || (Auth::user()->role==='student' && Auth::user()->applicant?->id===$applicant->id),403);
        abort_unless($applicant->profile_photo && Storage::disk('local')->exists($applicant->profile_photo),404);
        return response()->file(Storage::disk('local')->path($applicant->profile_photo));
    }
    public function uploadAssessmentPhoto(Request $r) {
        $this->role('student');
        $app=Auth::user()->applicant;
        abort_unless($app && $app->enrollment_status==='Enrolled',403,'Only enrolled students can upload an assessment form.');
        $r->validate(['assessment_photo'=>'required|image|mimes:jpg,jpeg,png,webp|max:5120']);
        $path=$r->file('assessment_photo')->store('private/enrollment-assessment-photos','local');
        if (!$path) return back()->withErrors(['assessment_photo'=>'The assessment form photo could not be stored. Please try again.'])->withInput();
        if($app->enrollment_assessment_photo) Storage::disk('local')->delete($app->enrollment_assessment_photo);
        $app->update(['enrollment_assessment_photo'=>$path]);
        $this->log('Enrollment assessment photo uploaded','Applicant #'.$app->id);
        $this->notifyProgramChairAssessment($app);
        return redirect('/dashboard')->with('success','Assessment form photo uploaded successfully.');
    }
    public function uploadAssessmentPhotoForApplicant(Request $r, Applicant $applicant) {
        $this->role('admission','admin');
        abort_unless(in_array($applicant->status,['Qualified','Admitted'],true),403,'Only students approved for admission can have an assessment form uploaded.');
        $r->validate(['assessment_photo'=>'required|image|mimes:jpg,jpeg,png,webp|max:5120']);
        $path=$r->file('assessment_photo')->store('private/enrollment-assessment-photos','local');
        if (!$path) return back()->withErrors(['assessment_photo'=>'The assessment form photo could not be stored. Please try again.'])->withInput();
        if($applicant->enrollment_assessment_photo) Storage::disk('local')->delete($applicant->enrollment_assessment_photo);
        $applicant->update(['enrollment_assessment_photo'=>$path]);
        $this->log('Assessment form photo uploaded by Admission','Applicant #'.$applicant->id);
        $this->notifyProgramChairAssessment($applicant);
        return redirect('/dashboard?view=assessment-photos')->with('success','Assessment form photo uploaded and the assigned Program Chair has been notified.');
    }
    private function notifyProgramChairAssessment(Applicant $applicant): void {
        $chairs=[
            'Bachelor of Science in Agriculture'=>'agriculture@gmail.com',
            'Bachelor of Science in Agricultural Biosystems Engineering'=>'agriculturalbiosystemsengineering@gmail.com',
            'Bachelor of Science in Forestry'=>'forestry@gmail.com',
            'Bachelor of Science in Nutrition and Dietetics'=>'nutritionanddietetics@gmail.com',
            'Bachelor in Elementary Education'=>'elementaryeducation@gmail.com',
            'Bachelor of Secondary Education'=>'secondaryeducation@gmail.com',
            'Bachelor in Technology and Livelihood Education'=>'technologyandlivelihoodeducation@gmail.com',
            'Bachelor of Science in Criminology'=>'criminology@gmail.com',
            'Bachelor of Science in Information Technology'=>'informationtechnology@gmail.com',
            'Bachelor of Science in Office Administration'=>'officeadministration@gmail.com',
            'Bachelor of Science in Hospitality Management'=>'hospitalitymanagement@gmail.com',
            'Bachelor of Science in Tourism Management'=>'tourismmanagement@gmail.com',
        ];
        $programs=array_filter([$applicant->program,$applicant->program_second_choice,$applicant->program_third_choice]);
        $student=$applicant->user?->name ?? 'A student';
        foreach(array_unique(array_intersect_key($chairs,array_flip($programs))) as $email) {
            $chair=User::where('role','program_chair')->whereRaw('LOWER(email) = ?',[$email])->first();
            if(!$chair) continue;
            PortalNotice::create(['user_id'=>$chair->id,'applicant_id'=>$applicant->id,'title'=>'Stamped assessment form submitted','message'=>$student.' submitted an assessment form. Open the student record in your program masterlist to view it.','status'=>'SUBMITTED','application_reference'=>'QSU-APP-'.$applicant->id]);
        }
    }
    public function assessmentPhoto(Applicant $applicant): BinaryFileResponse {
        $user=Auth::user();
        $allowed=$user->role==='admission' || $user->role==='admin' || ($user->role==='student' && $user->applicant?->id===$applicant->id);
        if($user->role==='program_chair') {
            $assignments=[
                'agriculture@gmail.com'=>'Bachelor of Science in Agriculture',
                'agriculturalbiosystemsengineering@gmail.com'=>'Bachelor of Science in Agricultural Biosystems Engineering',
                'forestry@gmail.com'=>'Bachelor of Science in Forestry',
                'nutritionanddietetics@gmail.com'=>'Bachelor of Science in Nutrition and Dietetics',
                'elementaryeducation@gmail.com'=>'Bachelor in Elementary Education',
                'secondaryeducation@gmail.com'=>'Bachelor of Secondary Education',
                'technologyandlivelihoodeducation@gmail.com'=>'Bachelor in Technology and Livelihood Education',
                'criminology@gmail.com'=>'Bachelor of Science in Criminology',
                'informationtechnology@gmail.com'=>'Bachelor of Science in Information Technology',
                'officeadministration@gmail.com'=>'Bachelor of Science in Office Administration',
                'hospitalitymanagement@gmail.com'=>'Bachelor of Science in Hospitality Management',
                'tourismmanagement@gmail.com'=>'Bachelor of Science in Tourism Management',
            ];
            $program=$assignments[strtolower($user->email)] ?? null;
            $allowed=$program && in_array($program,[$applicant->program,$applicant->program_second_choice,$applicant->program_third_choice],true);
        }
        abort_unless($allowed,403);
        abort_unless($applicant->enrollment_assessment_photo && Storage::disk('local')->exists($applicant->enrollment_assessment_photo),404);
        $path=Storage::disk('local')->path($applicant->enrollment_assessment_photo);
        return response()->file($path,['Content-Type'=>mime_content_type($path),'X-Content-Type-Options'=>'nosniff']);
    }    public function requestPermit() {
        $this->role('student'); $app=Auth::user()->applicant;
        if($app->permits()->whereIn('status',['Pending','Approved'])->exists()) return back()->with('success','An active permit request already exists.');
        $permit=$app->permits()->create(['permit_number'=>'QSU-CAT-'.now()->format('Y').'-'.Str::upper(Str::random(7)),'requested_at'=>now()]); $this->log('Exam permit requested',$permit->permit_number); return redirect('/dashboard?view=updates')->with('success','Permit request submitted.');
    }
    public function reviewPermit(Request $r, ExamPermit $permit) {
        $this->role('admission'); $data=$r->validate(['status'=>'required|in:Approved,Rejected','exam_date'=>'nullable|date','exam_time'=>'nullable|string|max:40','room'=>'nullable|string|max:100','reason'=>'nullable|string|max:1000']);
        if($data['status']==='Approved') $r->validate(['exam_date'=>'required|date','exam_time'=>'required','room'=>'required']);
        if($data['status']==='Rejected') $r->validate(['reason'=>'required|string|max:1000']);
        $changed=$permit->status!==$data['status'];
        $permit->update(['status'=>$data['status'],'exam_date'=>$data['exam_date']??null,'exam_time'=>$data['exam_time']??null,'room'=>$data['room']??null,'decision_note'=>$data['reason']??null,'reviewed_by'=>Auth::id()]);
        if ($changed) {
            $applicant=$permit->applicant;
            $student=$applicant->user;
            $approved=$permit->status==='Approved';
            $message=$approved
                ? 'Your permit '.$permit->permit_number.' is approved for '.$permit->exam_date?->format('M d, Y').' at '.$permit->exam_time.' in '.$permit->room.'.'
                : 'Your permit request was rejected: '.($permit->decision_note??'');
            $this->notify($applicant,'Entrance exam permit '.$permit->status,$message);
            $this->emailStudentDecision($student,
                $approved?'U-Smart DSS - Entrance Exam Permit Approved':'U-Smart DSS - Entrance Exam Permit Update',
                [
                    'Student: '.$student->name,
                    'Permit number: '.$permit->permit_number,
                    'Status: '.strtoupper($permit->status),
                    'Date of decision: '.now()->setTimezone('Asia/Manila')->format('F j, Y g:i A'),
                    ...($approved?['Exam date: '.$permit->exam_date?->format('F j, Y'),'Exam time: '.$permit->exam_time,'Room: '.$permit->room]:['Reason for rejection: '.$permit->decision_note]),
                    'Please sign in to your U-Smart DSS student portal for permit details and next steps.',
                ],
                'exam permit',
                $permit->id
            );
        }
        $this->log('Exam permit '.$data['status'],$permit->permit_number.($changed?'':' (unchanged; no duplicate notification)'));
        return $this->applicantReviewRedirect($permit->applicant,3)->with('success','Permit decision saved. Continue to exam review.');
    }
    public function completed(Request $r, Applicant $applicant) { $this->role('admission'); $validated=$r->validate(['action'=>['nullable','in:incomplete']]); if(($validated['action'] ?? null)==='incomplete'){ $applicant->update(['exam_completed_at'=>null]); $this->log('Entrance exam marked incomplete','Applicant #'.$applicant->id); return $this->applicantReviewRedirect($applicant,3)->with('success','Exam completion status updated to incomplete.'); } $isEdit=$applicant->exam_completed_at!==null; $applicant->update(['exam_completed_at'=>now()]); $this->log($isEdit?'Entrance exam completion updated':'Entrance exam marked completed','Applicant #'.$applicant->id); return $this->applicantReviewRedirect($applicant,3)->with('success',$isEdit?'Exam completion updated.':'Exam completion recorded.'); }
    public function result(Request $r, Applicant $applicant) {
        $this->role('admission'); $d=$r->validate(['exam_english_score'=>'required|integer|min:0|max:50','exam_math_score'=>'required|integer|min:0|max:50','exam_science_score'=>'required|integer|min:0|max:50','exam_filipino_score'=>'required|integer|min:0|max:100','exam_rating'=>'nullable|string|max:50','recommendation'=>'nullable|string|max:2000']);
        $score=$d['exam_english_score']+$d['exam_math_score']+$d['exam_science_score']+$d['exam_filipino_score'];
        $d['exam_score']=$score; $d['exam_rating']=$d['exam_rating'] ?: ($score>=200?'Excellent':($score>=150?'Competitive':'Needs review'));
        $applicant->fill($d);
        $fits=$this->programRecommendations($applicant); $fitText=$fits?'DSS program fit: '.implode('; ',array_map(fn($fit)=>$fit['program'].' ('.$fit['fit'].'%)',$fits)):'';
        $d['recommendation']=trim(($d['recommendation']??'') ?: 'Exam score recorded out of 250.'.($fitText?' '.$fitText:''));
        $applicant->update($d);
        Applicant::whereNotNull('exam_score')->orderByDesc('exam_score')->orderBy('id')->get()->each(function($a,$index){$a->update(['rank'=>$index+1]);});
        $this->log('Exam result recorded','Applicant #'.$applicant->id.' score '.$d['exam_score']); return $this->applicantReviewRedirect($applicant,4)->with('success','Exam results saved. Continue to admission decision.');
    }
    public function decision(Request $r, Applicant $applicant) {
        $this->role('admission');
        $d=$r->validate([
            'status'=>'required|in:Qualified,Not qualified,Admitted,Rejected',
            'decision_note'=>['nullable','string','max:2000',...($r->input('status')==='Rejected'?['required']:[])],
        ]);        $previousStatus=$applicant->status;
        $changed=$previousStatus!==$d['status'];
        $d['decision_at']=$changed?now():$applicant->decision_at;
        $d['decision_by']=$changed?Auth::id():$applicant->decision_by;
        $applicant->update($d);

        if ($changed) {
            $student=$applicant->user;
            $approved=$d['status']==='Admitted';
            $terminal=$approved || $d['status']==='Rejected';
            $reference='QSU-APP-'.$applicant->id;
            $title=$approved?'Application Approved!':($d['status']==='Rejected'?'Application Rejected':'Admission decision: '.$d['status']);
            $message=$approved
                ? 'Congratulations! Your admission application has been approved by the QSU Diffun Campus Admission Office. You can now start your enrollment through the student portal. Please review the enrollment instructions and submit any remaining requirements.'
                : ($d['status']==='Rejected'
                    ? 'Your admission application has been rejected by the QSU Diffun Campus Admission Office. Please review the reason provided by the Admission Officer.'
                    : ($d['decision_note']?:'Your application status has been updated.'));
            if ($terminal && filled($d['decision_note'])) {
                $message .= $approved ? ' Next instructions: '.$d['decision_note'] : ' Reason: '.$d['decision_note'];
            }
            PortalNotice::create([
                'user_id'=>$student->id,
                'applicant_id'=>$applicant->id,
                'title'=>$title,
                'message'=>$message,
                'status'=>$approved?'APPROVED':($d['status']==='Rejected'?'REJECTED':strtoupper($d['status'])),
                'application_reference'=>$reference,
            ]);

            if ($terminal) {
                try {
                    $lines=[
                        $approved?'Congratulations! Your admission application has been approved. You can now start your enrollment through the student portal.':'Your admission application decision has been recorded.',
                        'Student: '.$student->name,
                        'Application reference: '.$reference,
                        'Preferred program/course: '.($applicant->program?:'Not provided'),
                        'Status: '.($approved?'APPROVED':'REJECTED'),
                        'Date of decision: '.$applicant->decision_at->setTimezone('Asia/Manila')->format('F j, Y g:i A'),
                    ];
                    if ($approved && filled($d['decision_note'])) $lines[]='Next instructions: '.$d['decision_note'];
                    if (!$approved) $lines[]='Reason for rejection: '.$d['decision_note'];
                    $lines[]='Please sign in to your U-Smart DSS student portal for application details and next steps.';
                    Mail::raw(implode("\n",$lines),function($mail) use($student,$approved){
                        $mail->to($student->email)->subject($approved?'U-Smart DSS - Admission Application Approved':'U-Smart DSS - Admission Application Update');
                    });
                } catch (\Throwable $exception) {
                    Log::warning('Admission decision email could not be sent.',[
                        'applicant_id'=>$applicant->id,
                        'student_id'=>$student->id,
                        'exception'=>get_class($exception),
                        'error_code'=>$exception->getCode(),
                    ]);
                }
            }
        }
        $this->log('Admission decision: '.$d['status'],'Applicant #'.$applicant->id.($changed?'':' (unchanged; no duplicate notification)'));
        return redirect('/dashboard?view=applicants#admission-applicants')->with('success',$changed?'Admission status updated.':'Application status was unchanged; no duplicate notification was sent.');
    }
    public function markNoticeRead(PortalNotice $portalNotice) {
        abort_unless(in_array(Auth::user()->role,['student','program_chair'],true) && $portalNotice->user_id===Auth::id(),403);
        $portalNotice->update(['read_at'=>$portalNotice->read_at?:now()]);
        return redirect('/dashboard');
    }
    public function summaryReport() {
        $this->role('admission','admin');
        $apps=Applicant::with('documents')->get();
        $encodedRecords=EnrollmentRecord::all();
        $total=$apps->count();
        $requiredDocumentTypes=['PSA'];
        $documents=$apps->flatMap->documents->whereIn('type',$requiredDocumentTypes);
        $admissionStatuses=['Application started','Qualified','Admitted','Not qualified','Rejected'];
        $enrollmentStatuses=['Draft','Not started','In progress','Ready','Enrolled','Dropped'];
        $admissionRows=collect($admissionStatuses)->map(fn($status)=>['label'=>$status,'count'=>$apps->where('status',$status)->count()]);
        $enrollmentRows=collect($enrollmentStatuses)->map(fn($status)=>['label'=>$status,'count'=>$apps->where('enrollment_status',$status)->count()+$encodedRecords->where('status',$status)->count()]);
        $programNames=$apps->pluck('program')->filter()->merge($encodedRecords->pluck('program'))->unique();
        $programRows=$programNames->map(function($program) use($apps,$encodedRecords) { $group=$apps->where('program',$program); return ['program'=>$program,'applicants'=>$group->count(),'qualified'=>$group->whereIn('status',['Qualified','Admitted'])->count(),'enrolled'=>$group->where('enrollment_status','Enrolled')->count()+$encodedRecords->where('program',$program)->where('status','Enrolled')->count()]; })->sortByDesc('applicants')->values();
        $submittedTypes=$apps->sum(fn($app)=>$app->documents->whereIn('type',$requiredDocumentTypes)->pluck('type')->unique()->count());
        $summary=[
            'Applicants'=>$total,
            'Qualified or admitted'=>$apps->whereIn('status',['Qualified','Admitted'])->count(),
            'Documents pending review'=>$documents->where('status','Pending')->count(),
            'Ready for enrollment'=>$apps->where('enrollment_status','Ready')->count(),
            'Enrolled'=>$apps->where('enrollment_status','Enrolled')->count()+$encodedRecords->where('status','Enrolled')->count(),
            'Dropped students'=>$encodedRecords->where('status','Dropped')->count(),
            'Requirements submitted'=>$total ? round(min(100,$submittedTypes*100/($total*count($requiredDocumentTypes))),1).'%' : '0%',
            'Enrollment rate'=>($total+$encodedRecords->count()) ? round(($apps->where('enrollment_status','Enrolled')->count()+$encodedRecords->where('status','Enrolled')->count())*100/($total+$encodedRecords->count()),1).'%' : '0%',
        ];
        $barRows=fn($rows)=>$rows->map(function($row) use($rows) { $max=max(1,$rows->max('count')); return $row+['width'=>round($row['count']*100/$max)]; });
        $leadingAdmission=$admissionRows->sortByDesc('count')->first();
        $leadingEnrollment=$enrollmentRows->sortByDesc('count')->first();
        $leadingProgram=$programRows->sortByDesc('enrolled')->first();
        $analysisFindings=[];
        if ($leadingAdmission && $leadingAdmission['count']>0) $analysisFindings[]='Most common current admission status: '.$leadingAdmission['label'].' ('.$leadingAdmission['count'].' applicants).';
        if ($leadingEnrollment && $leadingEnrollment['count']>0) $analysisFindings[]='Largest current enrollment group: '.$leadingEnrollment['label'].' ('.$leadingEnrollment['count'].' records across applicant and enrollment entries).';
        if ($leadingProgram && $leadingProgram['enrolled']>0) $analysisFindings[]='Program with the most recorded enrollments: '.$leadingProgram['program'].' ('.$leadingProgram['enrolled'].' students).';
        if (!$analysisFindings) $analysisFindings[]='There is not enough admission or enrollment data yet to identify a leading category.';
        return view('reports.summary',[
            'summary'=>$summary,
            'admissionRows'=>$barRows($admissionRows),
            'enrollmentRows'=>$barRows($enrollmentRows),
            'programRows'=>$programRows,
            'analysisFindings'=>$analysisFindings,
            'generatedAt'=>now(),
        ]);
    }
    public function export() { $this->role('admission','admin'); $apps=Applicant::with('user')->get(); $encodedRecords=EnrollmentRecord::all(); return response()->streamDownload(function() use($apps,$encodedRecords){$out=fopen('php://output','w'); fputcsv($out,['Name','Student number','Email','Program','Academic year','Year level','Semester','Admission status','Enrollment status','Block/section','Enrollment date']); foreach($apps as $a) fputcsv($out,[$a->user->name,$a->student_number,$a->user->email,$a->program,$a->academic_year,$a->year_level,'',$a->status,$a->enrollment_status,$a->block_section,$a->enrolled_at?->format('Y-m-d H:i:s')]); foreach($encodedRecords as $record) fputcsv($out,[$record->student_name,$record->student_number,$record->email,$record->program,$record->academic_year,$record->year_level,$record->semester,'',$record->status,$record->block_section,$record->enrolled_at?->format('Y-m-d H:i:s')]); fclose($out);},'admission-records.csv',['Content-Type'=>'text/csv']); }
}
