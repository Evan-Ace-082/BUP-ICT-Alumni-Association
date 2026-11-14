@extends('layouts.dashboard')
@section('title', 'My Internship Applications — BUP ICT Alumni Association')
@section('page_title', 'My Applications')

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

  {{-- Header --}}
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
      <h1 class="h5 mb-1 text-ink-900">My Internship Applications</h1>
      <p class="small text-muted-slate mb-0">
        Track the live status of your submitted internship applications and interview invitations.
      </p>
    </div>
    <div>
      <a href="{{ route('dashboard.internships.index') }}" class="btn btn-brass btn-sm d-flex align-items-center gap-1">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
        Browse More Internships
      </a>
    </div>
  </div>

  {{-- Status Filter Tabs --}}
  <div class="card-feature mb-4 p-2">
    <div class="d-flex flex-wrap gap-1">
      <a href="{{ route('dashboard.internships.my-applications') }}" class="btn btn-sm {{ !request('status') ? 'btn-brass' : 'btn-outline-secondary' }}">
        All ({{ $user->jobApplications()->count() }})
      </a>
      <a href="{{ route('dashboard.internships.my-applications', ['status' => 'submitted']) }}" class="btn btn-sm {{ request('status') === 'submitted' ? 'btn-brass' : 'btn-outline-secondary' }}">
        Submitted ({{ $user->jobApplications()->where('status', 'submitted')->count() }})
      </a>
      <a href="{{ route('dashboard.internships.my-applications', ['status' => 'under_review']) }}" class="btn btn-sm {{ request('status') === 'under_review' ? 'btn-brass' : 'btn-outline-secondary' }}">
        Under Review ({{ $user->jobApplications()->where('status', 'under_review')->count() }})
      </a>
      <a href="{{ route('dashboard.internships.my-applications', ['status' => 'shortlisted']) }}" class="btn btn-sm {{ request('status') === 'shortlisted' ? 'btn-brass' : 'btn-outline-secondary' }}">
        Shortlisted ({{ $user->jobApplications()->where('status', 'shortlisted')->count() }})
      </a>
      <a href="{{ route('dashboard.internships.my-applications', ['status' => 'interview']) }}" class="btn btn-sm {{ request('status') === 'interview' ? 'btn-brass' : 'btn-outline-secondary' }}">
        Interview ({{ $user->jobApplications()->where('status', 'interview')->count() }})
      </a>
      <a href="{{ route('dashboard.internships.my-applications', ['status' => 'accepted']) }}" class="btn btn-sm {{ request('status') === 'accepted' ? 'btn-brass' : 'btn-outline-secondary' }}">
        Accepted ({{ $user->jobApplications()->where('status', 'accepted')->count() }})
      </a>
      <a href="{{ route('dashboard.internships.my-applications', ['status' => 'rejected']) }}" class="btn btn-sm {{ request('status') === 'rejected' ? 'btn-brass' : 'btn-outline-secondary' }}">
        Rejected ({{ $user->jobApplications()->where('status', 'rejected')->count() }})
      </a>
    </div>
  </div>

  {{-- Applications List --}}
  @if ($applications->isEmpty())
    <div class="card-feature text-center py-5">
      <div class="mb-3">
        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="none" stroke="currentColor" stroke-width="1.5" class="text-muted-slate" viewBox="0 0 24 24">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
          <polyline points="14 2 14 8 20 8"></polyline>
          <line x1="16" y1="13" x2="8" y2="13"></line>
          <line x1="16" y1="17" x2="8" y2="17"></line>
          <polyline points="10 9 9 9 8 9"></polyline>
        </svg>
      </div>
      <h3 class="h6 text-ink-900 mb-1">No applications found</h3>
      <p class="small text-muted-slate mb-3">
        @if (request('status'))
          You do not have any applications with the status "{{ ucfirst(str_replace('_', ' ', request('status'))) }}".
        @else
          You haven't submitted any internship applications yet. Explore open postings to get started.
        @endif
      </p>
      <a href="{{ route('dashboard.internships.index') }}" class="btn btn-outline-ink btn-sm">Explore Internship Openings</a>
    </div>
  @else
    <div class="card-feature p-0 overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light small text-muted-slate">
            <tr>
              <th scope="col" class="ps-3 py-3">Internship Position</th>
              <th scope="col" class="py-3">Applied Date</th>
              <th scope="col" class="py-3">Status</th>
              <th scope="col" class="py-3">Reviewer Notes</th>
              <th scope="col" class="text-end pe-3 py-3">Actions</th>
            </tr>
          </thead>
          <tbody class="small">
            @foreach ($applications as $app)
              <tr>
                <td class="ps-3 py-3">
                  <div class="d-flex align-items-center gap-3">
                    <div class="rounded-2 bg-light d-flex align-items-center justify-content-center text-secondary fw-bold flex-shrink-0" style="width: 40px; height: 40px; border: 1px solid rgba(0,0,0,0.08); font-size: 14px;">
                      @if ($app->job->company_logo)
                        <img src="{{ asset('storage/' . $app->job->company_logo) }}" alt="{{ $app->job->company }}" class="w-100 h-100 object-fit-cover rounded-2">
                      @else
                        {{ strtoupper(substr($app->job->company, 0, 2)) }}
                      @endif
                    </div>
                    <div>
                      <div class="fw-semibold text-ink-900">
                        <a href="{{ route('dashboard.internships.applications.show', $app->id) }}" class="text-reset text-decoration-none hover-brass">
                          {{ $app->job->title }}
                        </a>
                      </div>
                      <div class="text-muted-slate" style="font-size: 12px;">
                        {{ $app->job->company }} &bull; {{ $app->job->work_mode_label }}
                      </div>
                    </div>
                  </div>
                </td>
                <td class="py-3 text-muted-slate">
                  {{ $app->created_at->format('M d, Y') }}
                </td>
                <td class="py-3">
                  <span class="badge bg-{{ $app->status_badge_class }}">
                    {{ $app->status_label }}
                  </span>
                </td>
                <td class="py-3 text-muted-slate" style="max-width: 250px;">
                  @if ($app->notes)
                    <span class="text-truncate d-inline-block w-100" title="{{ $app->notes }}">
                      {{ $app->notes }}
                    </span>
                  @else
                    <span class="text-muted opacity-50">&mdash;</span>
                  @endif
                </td>
                <td class="text-end pe-3 py-3">
                  <div class="d-inline-flex gap-2">
                    <a href="{{ route('dashboard.internships.applications.show', $app->id) }}" class="btn btn-outline-ink btn-sm">
                      Details
                    </a>
                    @if (in_array($app->status, ['submitted', 'under_review', 'shortlisted', 'interview']))
                      <form method="POST" action="{{ route('dashboard.internships.applications.withdraw', $app->id) }}" onsubmit="return confirm('Are you sure you want to withdraw this application?');">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                          Withdraw
                        </button>
                      </form>
                    @endif
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-4 d-flex justify-content-center">
      {{ $applications->links() }}
    </div>
  @endif
@endsection

