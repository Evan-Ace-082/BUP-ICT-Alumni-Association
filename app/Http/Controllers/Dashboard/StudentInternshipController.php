<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Alumni;
use App\Models\JobApplication;
use App\Models\JobListing;
use App\Notifications\InternshipApplicationSubmitted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentInternshipController extends Controller
{
    /**
     * Display student-focused internship job listings.
     */
    public function index(Request $request)
    {
        $query = JobListing::published()->internships()->with('poster');

        // Keyword search
        if ($search = trim((string) $request->input('search'))) {
            $like = Alumni::likeOperator($query->getConnection()->getName());
            $query->where(function ($q) use ($search, $like) {
                $q->where('title', $like, "%{$search}%")
                    ->orWhere('company', $like, "%{$search}%")
                    ->orWhere('location', $like, "%{$search}%")
                    ->orWhere('skills_required', $like, "%{$search}%")
                    ->orWhere('category', $like, "%{$search}%")
                    ->orWhere('description', $like, "%{$search}%");
            });
        }

        // Category filter
        if ($category = $request->input('category')) {
            if ($category !== 'all') {
                $query->where('category', $category);
            }
        }

        // Work mode filter (remote, on-site, hybrid)
        if ($workMode = $request->input('work_mode')) {
            if ($workMode !== 'all') {
                $query->where('work_mode', $workMode);
            }
        }

        // Compensation filter (paid / unpaid)
        if ($request->has('is_paid') && $request->input('is_paid') !== '' && $request->input('is_paid') !== 'all') {
            $isPaid = filter_var($request->input('is_paid'), FILTER_VALIDATE_BOOLEAN);
            $query->where('is_paid', $isPaid);
        }

        $internships = $query->latest()->paginate(12)->withQueryString();

        $user = Auth::user();
        $appliedJobIds = $user ? $user->jobApplications()->pluck('job_listing_id')->toArray() : [];

        $categories = JobListing::INTERNSHIP_CATEGORIES;
        $workModes = JobListing::WORK_MODES;

        return view('dashboard.internships.index', compact('internships', 'appliedJobIds', 'categories', 'workModes', 'user'));
    }

    /**
     * Show detailed view of a specific internship job.
     */
    public function show(JobListing $job)
    {
        if (! $job->isPublished() || ! $job->isInternship()) {
            abort(404, 'Internship not found or no longer active.');
        }

        $user = Auth::user();
        $student = $user?->student;
        $isVerifiedStudent = (bool) ($student && $student->isVerified());
        $hasApplied = $user ? $job->hasUserApplied($user->id) : false;
        $application = $hasApplied ? $job->applications()->where('user_id', $user->id)->first() : null;

        return view('dashboard.internships.show', compact('job', 'user', 'student', 'isVerifiedStudent', 'hasApplied', 'application'));
    }

    /**
     * Submit an internship application with CV/resume upload.
     */
    public function apply(Request $request, JobListing $job)
    {
        if (! $job->isPublished() || ! $job->isInternship()) {
            abort(404, 'Internship listing is unavailable.');
        }

        if ($job->deadline && $job->deadline->isPast()) {
            return back()->with('error', 'The application deadline for this internship has passed.');
        }

        $user = Auth::user();
        $student = $user->student;

        if (! $student || ! $student->isVerified()) {
            return back()->with('error', 'Only verified current BUP ICT students are eligible to apply for internship positions.');
        }

        if ($job->hasUserApplied($user->id)) {
            return back()->with('error', 'You have already submitted an application for this internship.');
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'resume' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'], // Max 5MB
            'cover_letter' => ['nullable', 'string', 'max:5000'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
        ]);

        $resumePath = $request->file('resume')->store('internship_resumes', 'public');

        $application = JobApplication::create([
            'job_listing_id' => $job->id,
            'user_id' => $user->id,
            'student_id' => $student->id,
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'resume_path' => $resumePath,
            'cover_letter' => $validated['cover_letter'] ?? null,
            'portfolio_url' => $validated['portfolio_url'] ?? null,
            'linkedin_url' => $validated['linkedin_url'] ?? null,
            'status' => JobApplication::STATUS_SUBMITTED,
        ]);

        $user->notify(new InternshipApplicationSubmitted($application));

        return redirect()->route('dashboard.internships.applications.show', $application->id)
            ->with('success', 'Your internship application has been successfully submitted!');
    }

    /**
     * List all internship applications submitted by the current student.
     */
    public function myApplications(Request $request)
    {
        $user = Auth::user();

        $query = $user->jobApplications()->with(['job', 'student'])->latest();

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $applications = $query->paginate(10)->withQueryString();

        return view('dashboard.internships.my-applications', compact('applications', 'user'));
    }

    /**
     * View a specific submitted application.
     */
    public function showApplication(JobApplication $application)
    {
        $user = Auth::user();

        if ($application->user_id !== $user->id && ! $user->hasRole('admin') && ! $user->hasRole('super-admin')) {
            abort(403, 'Unauthorized access to this application.');
        }

        $application->load(['job.poster', 'student']);

        return view('dashboard.internships.application-show', compact('application', 'user'));
    }

    /**
     * Withdraw an active application.
     */
    public function withdraw(JobApplication $application)
    {
        $user = Auth::user();

        if ($application->user_id !== $user->id) {
            abort(403, 'Unauthorized action.');
        }

        if (in_array($application->status, [
            JobApplication::STATUS_ACCEPTED,
            JobApplication::STATUS_REJECTED,
            JobApplication::STATUS_WITHDRAWN,
        ])) {
            return back()->with('error', 'This application cannot be withdrawn as it has already reached a finalized status.');
        }

        $application->update(['status' => JobApplication::STATUS_WITHDRAWN]);

        return redirect()->route('dashboard.internships.my-applications')
            ->with('success', 'Your application has been withdrawn.');
    }
}
