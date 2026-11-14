@extends('layouts.dashboard')
@section('title', 'Internship Jobs — BUP ICT Alumni Association')
@section('page_title', 'Internship Jobs')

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

  @php
    $student = $user?->student;
    $isVerifiedStudent = (bool) ($student && $student->isVerified());
  @endphp

  {{-- Header with Quick Navigation --}}
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
      <h1 class="h5 mb-1 text-ink-900">Internship Job Board</h1>
      <p class="small text-muted-slate mb-0">
        Verified internship opportunities, industrial attachments, and research roles for current BUP ICT students.
      </p>
    </div>
    <div class="d-flex gap-2">
      <a href="{{ route('dashboard.internships.my-applications') }}" class="btn btn-brass btn-sm d-flex align-items-center gap-1">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
          <path d="M14 4.5V14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V2a2 2 0 0 1 2-2h5.5L14 4.5zm-3 0A1.5 1.5 0 0 1 9.5 3V1H4a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V4.5h-2z"/>
        </svg>
        My Applications
        @if ($user && $user->jobApplications()->count() > 0)
          <span class="badge bg-ink text-white ms-1">{{ $user->jobApplications()->count() }}</span>
        @endif
      </a>
    </div>
  </div>

  {{-- Verification Alert for Current Students --}}
  @if ($user?->isStudent() && ! $isVerifiedStudent)
    @if ($student?->verification_status === 'rejected')
      <div class="alert alert-danger border small mb-4 d-flex align-items-center gap-2">
        <span class="badge bg-danger">Verification Rejected</span>
        <span>Your student account verification was rejected. While you can view available internships, you cannot submit applications until your student status is verified. Please visit <a href="{{ route('dashboard.profile.edit') }}" class="alert-link">My Profile</a> for details.</span>
      </div>
    @else
      <div class="alert alert-warning border small mb-4 d-flex align-items-center gap-2">
        <span class="badge bg-warning text-dark">Verification Pending</span>
        <span>Your student account is awaiting administrative verification. You can browse all internship opportunities, and your application submission will become active upon approval.</span>
      </div>
    @endif
  @endif

  {{-- Search & Filters --}}
  <div class="card-feature mb-4">
    <form method="GET" action="{{ route('dashboard.internships.index') }}" class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label small fw-semibold text-muted-slate mb-1">Search Keywords</label>
        <input type="text" name="search" class="form-control form-control-sm" placeholder="Title, company, skill (e.g. React, Python)..." value="{{ request('search') }}">
      </div>
      <div class="col-md-3">
        <label class="form-label small fw-semibold text-muted-slate mb-1">Internship Category</label>
        <select name="category" class="form-select form-select-sm">
          <option value="all">All Categories</option>
          @foreach ($categories as $cat)
            <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold text-muted-slate mb-1">Work Mode</label>
        <select name="work_mode" class="form-select form-select-sm">
          <option value="all">All Modes</option>
          @foreach ($workModes as $key => $label)
            <option value="{{ $key }}" {{ request('work_mode') === $key ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold text-muted-slate mb-1">Compensation</label>
        <select name="is_paid" class="form-select form-select-sm">
          <option value="all" {{ request('is_paid') === 'all' || !request()->has('is_paid') ? 'selected' : '' }}>All Compensation</option>
          <option value="1" {{ request('is_paid') === '1' ? 'selected' : '' }}>Paid Internships</option>
          <option value="0" {{ request('is_paid') === '0' ? 'selected' : '' }}>Unpaid / Academic</option>
        </select>
      </div>
      <div class="col-md-1 d-flex gap-1">
        <button type="submit" class="btn btn-brass btn-sm w-100" title="Apply Filters">Filter</button>
        @if (request()->hasAny(['search', 'category', 'work_mode', 'is_paid']))
          <a href="{{ route('dashboard.internships.index') }}" class="btn btn-outline-secondary btn-sm" title="Clear Filters">✕</a>
        @endif
      </div>
    </form>
  </div>

  {{-- Internship Listings Grid --}}
  @if ($internships->isEmpty())
    <div class="card-feature text-center py-5">
      <div class="mb-3">
        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.5" class="text-muted-slate" viewBox="0 0 24 24">
          <rect x="2" y="7" width="20" height="14" rx="2" ry="2"/>
          <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
        </svg>
      </div>
      <h3 class="h6 text-ink-900 mb-1">No internships found</h3>
      <p class="small text-muted-slate mb-3">
        @if (request()->hasAny(['search', 'category', 'work_mode', 'is_paid']))
          Try adjusting your search criteria or clearing your filters.
        @else
          There are currently no open internship postings. Please check back soon as alumni and partner companies post new openings regularly.
        @endif
      </p>
      @if (request()->hasAny(['search', 'category', 'work_mode', 'is_paid']))
        <a href="{{ route('dashboard.internships.index') }}" class="btn btn-outline-ink btn-sm">Clear All Filters</a>
      @endif
    </div>
  @else
    <div class="row g-3">
      @foreach ($internships as $job)
        @php
          $alreadyApplied = in_array($job->id, $appliedJobIds);
        @endphp
        <div class="col-lg-6 col-12">
          <div class="card-feature h-100 d-flex flex-column justify-content-between p-3 position-relative" style="border: 1px solid rgba(0,0,0,0.08); transition: transform 0.15s ease, box-shadow 0.15s ease;">
            <div>
              {{-- Card Header: Company Logo & Basic Meta --}}
              <div class="d-flex align-items-start gap-3 mb-2">
                <div class="rounded-3 bg-light d-flex align-items-center justify-content-center text-secondary fw-bold flex-shrink-0" style="width: 48px; height: 48px; border: 1px solid rgba(0,0,0,0.08); font-size: 16px; overflow: hidden;">
                  @if ($job->company_logo)
                    <img src="{{ asset('storage/' . $job->company_logo) }}" alt="{{ $job->company }}" class="w-100 h-100 object-fit-cover">
                  @else
                    {{ strtoupper(substr($job->company, 0, 2)) }}
                  @endif
                </div>
                <div class="flex-grow-1 min-w-0">
                  <div class="d-flex justify-content-between align-items-start">
                    <span class="small text-muted-slate fw-semibold text-truncate d-block">{{ $job->company }}</span>
                    @if ($alreadyApplied)
                      <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 11px;">
                        ✓ Applied
                      </span>
                    @endif
                  </div>
                  <h2 class="h6 mb-0 text-truncate text-ink-900">
                    <a href="{{ route('dashboard.internships.show', $job) }}" class="text-reset text-decoration-none hover-brass">
                      {{ $job->title }}
                    </a>
                  </h2>
                </div>
              </div>

              {{-- Badges row: Category, Work Mode, Paid status, Duration --}}
              <div class="d-flex flex-wrap gap-1 mb-2">
                @if ($job->category)
                  <span class="badge bg-brass-subtle text-brass" style="font-size: 11px;">
                    {{ $job->category }}
                  </span>
                @endif

                @php
                  $modeClass = match($job->work_mode) {
                    'remote' => 'bg-info-subtle text-info',
                    'hybrid' => 'bg-primary-subtle text-primary',
                    default => 'bg-secondary-subtle text-secondary',
                  };
                @endphp
                <span class="badge {{ $modeClass }}" style="font-size: 11px;">
                  {{ $job->work_mode_label }}
                </span>

                <span class="badge {{ $job->is_paid ? 'bg-success-subtle text-success' : 'bg-light text-muted-slate border' }}" style="font-size: 11px;">
                  {{ $job->paid_label }}
                </span>

                @if ($job->duration)
                  <span class="badge bg-light text-muted-slate border" style="font-size: 11px;">
                    ⏱ {{ $job->duration }}
                  </span>
                @endif
              </div>

              {{-- Location & Salary --}}
              <div class="small text-muted-slate mb-2 d-flex flex-wrap gap-3" style="font-size: 12px;">
                @if ($job->location)
                  <span>📍 {{ $job->location }}</span>
                @endif
                @if ($job->salary)
                  <span>💰 {{ $job->salary }}</span>
                @endif
              </div>

              {{-- Required Skills --}}
              @if ($job->skills_required)
                <div class="mb-3">
                  <div class="d-flex flex-wrap gap-1">
                    @foreach (array_slice($job->skills_array, 0, 4) as $skill)
                      <span class="badge bg-light text-ink border" style="font-size: 10px; font-weight: 500;">
                        {{ $skill }}
                      </span>
                    @endforeach
                    @if (count($job->skills_array) > 4)
                      <span class="badge bg-light text-muted-slate border" style="font-size: 10px;">
                        +{{ count($job->skills_array) - 4 }} more
                      </span>
                    @endif
                  </div>
                </div>
              @endif

              {{-- Description excerpt --}}
              <p class="small text-muted-slate mb-3" style="font-size: 12px; line-height: 1.45;">
                {{ Str::limit(strip_tags($job->description), 120) }}
              </p>
            </div>

            {{-- Card Footer: Deadline & Action Buttons --}}
            <div class="pt-2 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
              <span class="small text-muted-slate" style="font-size: 11px;">
                @if ($job->deadline)
                  Deadline: <strong class="{{ $job->deadline->isPast() ? 'text-danger' : 'text-ink-900' }}">{{ $job->deadline->format('M d, Y') }}</strong>
                @else
                  Posted: {{ $job->created_at->diffForHumans() }}
                @endif
              </span>
              <div class="d-flex gap-2">
                <a href="{{ route('dashboard.internships.show', $job) }}" class="btn btn-outline-ink btn-sm">
                  View Details
                </a>
                @if ($alreadyApplied)
                  <a href="{{ route('dashboard.internships.my-applications') }}" class="btn btn-outline-success btn-sm">
                    Track Application
                  </a>
                @elseif ($user?->isStudent() && $isVerifiedStudent)
                  <a href="{{ route('dashboard.internships.show', $job) }}#apply-section" class="btn btn-brass btn-sm">
                    Apply Now
                  </a>
                @endif
              </div>
            </div>
          </div>
        </div>
      @endforeach
    </div>

    <div class="mt-4 d-flex justify-content-center">
      {{ $internships->links() }}
    </div>
  @endif
@endsection

