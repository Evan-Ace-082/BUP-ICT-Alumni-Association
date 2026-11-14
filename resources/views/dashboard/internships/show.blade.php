@extends('layouts.dashboard')
@section('title', "{$job->title} — {$job->company} — BUP ICT Internships")
@section('page_title', 'Internship Details')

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

  @if ($errors->any())
    <div class="alert alert-danger small mb-4">
      <ul class="mb-0 ps-3">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  {{-- Back button & Top bar --}}
  <div class="mb-3">
    <a href="{{ route('dashboard.internships.index') }}" class="btn btn-sm btn-outline-ink d-inline-flex align-items-center gap-1">
      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
        <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8z"/>
      </svg>
      Back to Internships
    </a>
  </div>

  <div class="row g-4">
    {{-- Left column: Internship Details --}}
    <div class="col-lg-7">
      <div class="card-feature mb-4">
        {{-- Job Header --}}
        <div class="d-flex align-items-start gap-3 mb-3">
          <div class="rounded-3 bg-light d-flex align-items-center justify-content-center text-secondary fw-bold flex-shrink-0" style="width: 56px; height: 56px; border: 1px solid rgba(0,0,0,0.08); font-size: 20px; overflow: hidden;">
            @if ($job->company_logo)
              <img src="{{ asset('storage/' . $job->company_logo) }}" alt="{{ $job->company }}" class="w-100 h-100 object-fit-cover">
            @else
              {{ strtoupper(substr($job->company, 0, 2)) }}
            @endif
          </div>
          <div>
            <span class="small text-muted-slate fw-semibold d-block">{{ $job->company }}</span>
            <h1 class="h5 mb-1 text-ink-900">{{ $job->title }}</h1>
            <div class="d-flex flex-wrap gap-2 align-items-center small text-muted-slate">
              @if ($job->location)
                <span>📍 {{ $job->location }}</span>
              @endif
              @if ($job->country)
                <span>🌐 {{ $job->country }}</span>
              @endif
              <span>📅 Posted {{ $job->created_at->format('M d, Y') }}</span>
            </div>
          </div>
        </div>

        {{-- Meta pills --}}
        <div class="d-flex flex-wrap gap-2 mb-4">
          @if ($job->category)
            <span class="badge bg-brass-subtle text-brass py-2 px-3">
              🏷 {{ $job->category }}
            </span>
          @endif

          <span class="badge bg-info-subtle text-info py-2 px-3">
            🏢 {{ $job->work_mode_label }}
          </span>

          <span class="badge {{ $job->is_paid ? 'bg-success-subtle text-success' : 'bg-light text-muted-slate border' }} py-2 px-3">
            💵 {{ $job->paid_label }}
          </span>

          @if ($job->duration)
            <span class="badge bg-light text-muted-slate border py-2 px-3">
              ⏱ Duration: {{ $job->duration }}
            </span>
          @endif

          @if ($job->salary)
            <span class="badge bg-light text-muted-slate border py-2 px-3">
              💰 Stipend: {{ $job->salary }}
            </span>
          @endif

          @if ($job->deadline)
            <span class="badge {{ $job->deadline->isPast() ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning-emphasis' }} py-2 px-3">
              ⏳ Deadline: {{ $job->deadline->format('M d, Y') }}
            </span>
          @endif
        </div>

        {{-- Skills Required --}}
        @if ($job->skills_required)
          <div class="mb-4">
            <h3 class="h6 text-ink-900 mb-2">Required Skills &amp; Technologies</h3>
            <div class="d-flex flex-wrap gap-1">
              @foreach ($job->skills_array as $skill)
                <span class="badge bg-light text-ink border px-2 py-1" style="font-size: 12px;">
                  {{ $skill }}
                </span>
              @endforeach
            </div>
          </div>
        @endif

        {{-- Description --}}
        <div class="mb-4">
          <h3 class="h6 text-ink-900 mb-2">Job Description &amp; Responsibilities</h3>
          <div class="small text-muted-slate" style="line-height: 1.7; white-space: pre-line;">
            {{ $job->description }}
          </div>
        </div>

        {{-- Posted By Information --}}
        @if ($job->poster)
          <div class="p-3 bg-light rounded-3 border small">
            <div class="fw-semibold text-ink-900 mb-1">Posted through BUP ICT Alumni Network</div>
            <div class="text-muted-slate">
              Posted by {{ $job->poster->name }}
              @if ($job->poster->alumni)
                ({{ $job->poster->alumni->batch?->name ?? 'Alumnus' }})
              @endif
            </div>
          </div>
        @endif
      </div>
    </div>

    {{-- Right column: Application Card / Form --}}
    <div class="col-lg-5" id="apply-section">
      <div class="card-feature position-sticky" style="top: 20px;">
        <h2 class="h6 text-ink-900 mb-3">Submit Internship Application</h2>

        @if ($hasApplied)
          {{-- Already Applied State --}}
          <div class="alert alert-success border small mb-3">
            <div class="d-flex align-items-center gap-2 mb-2">
              <span class="badge bg-success">✓ Application Submitted</span>
              <span class="text-muted-slate">{{ $application->created_at->format('M d, Y') }}</span>
            </div>
            <p class="mb-2">
              You have already applied for this position. Your current status is:
              <span class="badge bg-{{ $application->status_badge_class }}">{{ $application->status_label }}</span>
            </p>
            @if ($application->notes)
              <div class="p-2 bg-white rounded border small mb-2">
                <strong>Reviewer Note:</strong> {{ $application->notes }}
              </div>
            @endif
            <div class="d-flex gap-2 mt-3">
              <a href="{{ route('dashboard.internships.applications.show', $application->id) }}" class="btn btn-sm btn-outline-success">
                View Full Application
              </a>
              <a href="{{ route('dashboard.internships.my-applications') }}" class="btn btn-sm btn-outline-secondary">
                My Applications
              </a>
            </div>
          </div>

        @elseif ($job->deadline && $job->deadline->isPast())
          {{-- Deadline Passed --}}
          <div class="alert alert-warning border small mb-0">
            <strong>Application Closed:</strong> The deadline for this internship passed on {{ $job->deadline->format('M d, Y') }}. Applications are no longer being accepted.
          </div>

        @elseif ($user?->isStudent())
          {{-- Student Application Logic --}}
          @if (! $isVerifiedStudent)
            <div class="alert alert-warning border small mb-0">
              <h3 class="h6 mb-2">Student Verification Required</h3>
              <p class="mb-2">
                Only verified current BUP ICT students are eligible to apply directly for internships.
              </p>
              @if ($student?->verification_status === 'rejected')
                <p class="text-danger mb-0">
                  Your verification was rejected: {{ $student->rejection_reason ?? 'Please contact the department.' }}
                </p>
              @else
                <p class="mb-0 text-muted-slate">
                  Your student verification is currently pending. Please check back once an administrator verifies your student account.
                </p>
              @endif
            </div>
          @else
            {{-- Verified Student Can Apply --}}
            <form method="POST" action="{{ route('dashboard.internships.apply', $job) }}" enctype="multipart/form-data">
              @csrf

              <div class="mb-3">
                <label class="form-label small fw-semibold text-muted-slate mb-1">
                  Full Name <span class="text-danger">*</span>
                </label>
                <input type="text" name="full_name" class="form-control form-control-sm @error('full_name') is-invalid @enderror" value="{{ old('full_name', $student->full_name ?? $user->name) }}" required>
                @error('full_name')<div class="invalid-feedback small">{{ $message }}</div>@enderror
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold text-muted-slate mb-1">
                  Email Address <span class="text-danger">*</span>
                </label>
                <input type="email" name="email" class="form-control form-control-sm @error('email') is-invalid @enderror" value="{{ old('email', $student->email ?? $user->email) }}" required>
                @error('email')<div class="invalid-feedback small">{{ $message }}</div>@enderror
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold text-muted-slate mb-1">
                  Phone Number <span class="text-danger">*</span>
                </label>
                <input type="text" name="phone" class="form-control form-control-sm @error('phone') is-invalid @enderror" value="{{ old('phone', $student->phone ?? '') }}" placeholder="+8801XXXXXXXXX" required>
                @error('phone')<div class="invalid-feedback small">{{ $message }}</div>@enderror
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold text-muted-slate mb-1">
                  CV / Resume (PDF, DOC, DOCX up to 5MB) <span class="text-danger">*</span>
                </label>
                <input type="file" name="resume" class="form-control form-control-sm @error('resume') is-invalid @enderror" accept=".pdf,.doc,.docx" required>
                <div class="form-text small" style="font-size: 11px;">Upload your latest CV highlighting your academic projects and technical skills.</div>
                @error('resume')<div class="invalid-feedback small">{{ $message }}</div>@enderror
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold text-muted-slate mb-1">
                  Cover Letter / Note to Hiring Team
                </label>
                <textarea name="cover_letter" rows="4" class="form-control form-control-sm @error('cover_letter') is-invalid @enderror" placeholder="Briefly introduce yourself and why you are interested in this internship...">{{ old('cover_letter') }}</textarea>
                @error('cover_letter')<div class="invalid-feedback small">{{ $message }}</div>@enderror
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold text-muted-slate mb-1">
                  Portfolio / GitHub URL
                </label>
                <input type="url" name="portfolio_url" class="form-control form-control-sm @error('portfolio_url') is-invalid @enderror" value="{{ old('portfolio_url') }}" placeholder="https://github.com/username">
                @error('portfolio_url')<div class="invalid-feedback small">{{ $message }}</div>@enderror
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold text-muted-slate mb-1">
                  LinkedIn Profile URL
                </label>
                <input type="url" name="linkedin_url" class="form-control form-control-sm @error('linkedin_url') is-invalid @enderror" value="{{ old('linkedin_url') }}" placeholder="https://linkedin.com/in/username">
                @error('linkedin_url')<div class="invalid-feedback small">{{ $message }}</div>@enderror
              </div>

              <button type="submit" class="btn btn-brass w-100 btn-sm py-2 fw-semibold">
                Submit Application
              </button>
            </form>
          @endif

        @else
          {{-- Non-student view (Alumni or Admin) --}}
          <div class="p-3 bg-light rounded-3 border small">
            <p class="mb-2 text-muted-slate">
              You are currently viewing this internship posting as an <strong>{{ $user?->hasRole('admin') ? 'Administrator' : 'Alumnus' }}</strong>.
            </p>
            <p class="mb-0 text-muted-slate">
              Direct internship application submissions are exclusively open to verified current BUP ICT students.
            </p>
          </div>
        @endif
      </div>
    </div>
  </div>
@endsection

