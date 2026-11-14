@extends('layouts.dashboard')
@section('title', "Application: {$application->job->title} — BUP ICT Alumni Association")
@section('page_title', 'Application Details')

@section('content')
  @if (session('status'))
    <div class="alert alert-success small mb-4">{{ session('status') }}</div>
  @endif

  @if (session('success'))
    <div class="alert alert-success small mb-4">{{ session('success') }}</div>
  @endif

  @if (session('error'))
    <div class="alert alert-danger small mb-4">{{ session('error') }}</div>
  @endif

  {{-- Top Navigation --}}
  <div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="{{ route('dashboard.internships.my-applications') }}" class="btn btn-sm btn-outline-ink d-inline-flex align-items-center gap-1">
      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
        <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8z"/>
      </svg>
      Back to My Applications
    </a>
    @if ($application->user_id === auth()->id() && in_array($application->status, ['submitted', 'under_review', 'shortlisted', 'interview']))
      <form method="POST" action="{{ route('dashboard.internships.applications.withdraw', $application->id) }}" onsubmit="return confirm('Are you sure you want to withdraw this application? This action cannot be undone.');">
        @csrf
        @method('PATCH')
        <button type="submit" class="btn btn-sm btn-outline-danger">
          Withdraw Application
        </button>
      </form>
    @endif
  </div>

  <div class="row g-4">
    {{-- Left column: Application details --}}
    <div class="col-lg-8">
      {{-- Status & Progression Banner --}}
      <div class="card-feature mb-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
          <div>
            <span class="small text-muted-slate fw-semibold d-block">Application Status</span>
            <div class="d-flex align-items-center gap-2 mt-1">
              <span class="badge bg-{{ $application->status_badge_class }} fs-6 px-3 py-2">
                {{ $application->status_label }}
              </span>
              <span class="small text-muted-slate">
                Submitted on {{ $application->created_at->format('M d, Y h:i A') }}
              </span>
            </div>
          </div>
          @if ($application->reviewed_at)
            <div class="text-end small text-muted-slate">
              Last reviewed: {{ $application->reviewed_at->format('M d, Y') }}
            </div>
          @endif
        </div>

        {{-- Reviewer notes if any --}}
        @if ($application->notes)
          <div class="p-3 bg-light rounded-3 border small mb-0">
            <strong class="text-ink-900 d-block mb-1">Feedback / Notes from Hiring Team:</strong>
            <p class="mb-0 text-muted-slate">{{ $application->notes }}</p>
          </div>
        @endif
      </div>

      {{-- Candidate Profile Details Submitted --}}
      <div class="card-feature mb-4">
        <h2 class="h6 text-ink-900 mb-3">Submitted Applicant Information</h2>
        <div class="row g-3 small">
          <div class="col-sm-6">
            <div class="text-muted-slate">Full Name</div>
            <div class="fw-semibold text-ink-900">{{ $application->full_name }}</div>
          </div>
          <div class="col-sm-6">
            <div class="text-muted-slate">Email Address</div>
            <div class="fw-semibold text-ink-900">{{ $application->email }}</div>
          </div>
          <div class="col-sm-6">
            <div class="text-muted-slate">Phone Number</div>
            <div class="fw-semibold text-ink-900">{{ $application->phone }}</div>
          </div>
          <div class="col-sm-6">
            <div class="text-muted-slate">BUP Student ID</div>
            <div class="fw-semibold text-ink-900">{{ $application->student?->student_id ?? 'N/A' }}</div>
          </div>
          <div class="col-sm-6">
            <div class="text-muted-slate">Department &amp; Session</div>
            <div class="fw-semibold text-ink-900">
              {{ $application->student?->department ?? 'Information and Communication Technology' }}
              @if ($application->student?->session)
                ({{ $application->student->session }})
              @endif
            </div>
          </div>
          <div class="col-sm-6">
            <div class="text-muted-slate">Attached CV / Resume</div>
            <div>
              <a href="{{ asset('storage/' . $application->resume_path) }}" target="_blank" class="btn btn-sm btn-outline-ink py-1 px-2 d-inline-flex align-items-center gap-1">
                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="currentColor" viewBox="0 0 16 16">
                  <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z"/>
                  <path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708l3 3z"/>
                </svg>
                Download Resume File
              </a>
            </div>
          </div>
        </div>

        @if ($application->cover_letter)
          <div class="mt-4 pt-3 border-top">
            <div class="text-muted-slate small mb-1 fw-semibold">Cover Letter / Note</div>
            <div class="p-3 bg-light rounded-3 small text-muted-slate" style="line-height: 1.6; white-space: pre-line;">
              {{ $application->cover_letter }}
            </div>
          </div>
        @endif

        @if ($application->portfolio_url || $application->linkedin_url)
          <div class="mt-4 pt-3 border-top small">
            <div class="text-muted-slate fw-semibold mb-2">Professional Profiles</div>
            <div class="d-flex flex-wrap gap-2">
              @if ($application->portfolio_url)
                <a href="{{ $application->portfolio_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary">
                  🌐 Portfolio / GitHub
                </a>
              @endif
              @if ($application->linkedin_url)
                <a href="{{ $application->linkedin_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary">
                  💼 LinkedIn Profile
                </a>
              @endif
            </div>
          </div>
        @endif
      </div>
    </div>

    {{-- Right column: Internship Job Summary --}}
    <div class="col-lg-4">
      <div class="card-feature">
        <h2 class="h6 text-ink-900 mb-3">Position Applied For</h2>
        <div class="d-flex align-items-center gap-3 mb-3">
          <div class="rounded-2 bg-light d-flex align-items-center justify-content-center text-secondary fw-bold flex-shrink-0" style="width: 44px; height: 44px; border: 1px solid rgba(0,0,0,0.08); font-size: 16px;">
            @if ($application->job->company_logo)
              <img src="{{ asset('storage/' . $application->job->company_logo) }}" alt="{{ $application->job->company }}" class="w-100 h-100 object-fit-cover rounded-2">
            @else
              {{ strtoupper(substr($application->job->company, 0, 2)) }}
            @endif
          </div>
          <div>
            <h3 class="h6 mb-0 text-ink-900">{{ $application->job->title }}</h3>
            <span class="small text-muted-slate">{{ $application->job->company }}</span>
          </div>
        </div>

        <div class="small mb-3">
          <div class="d-flex justify-content-between py-1 border-bottom">
            <span class="text-muted-slate">Category:</span>
            <span class="fw-semibold text-ink-900">{{ $application->job->category ?? 'Internship' }}</span>
          </div>
          <div class="d-flex justify-content-between py-1 border-bottom">
            <span class="text-muted-slate">Work Mode:</span>
            <span class="fw-semibold text-ink-900">{{ $application->job->work_mode_label }}</span>
          </div>
          <div class="d-flex justify-content-between py-1 border-bottom">
            <span class="text-muted-slate">Compensation:</span>
            <span class="fw-semibold text-ink-900">{{ $application->job->paid_label }}</span>
          </div>
          @if ($application->job->duration)
            <div class="d-flex justify-content-between py-1 border-bottom">
              <span class="text-muted-slate">Duration:</span>
              <span class="fw-semibold text-ink-900">{{ $application->job->duration }}</span>
            </div>
          @endif
          @if ($application->job->location)
            <div class="d-flex justify-content-between py-1 border-bottom">
              <span class="text-muted-slate">Location:</span>
              <span class="fw-semibold text-ink-900">{{ $application->job->location }}</span>
            </div>
          @endif
        </div>

        <div class="d-grid">
          <a href="{{ route('dashboard.internships.show', $application->job_listing_id) }}" class="btn btn-outline-ink btn-sm">
            View Job Posting
          </a>
        </div>
      </div>
    </div>
  </div>
@endsection

