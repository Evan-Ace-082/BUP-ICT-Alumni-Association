@extends('layouts.dashboard')
@section('title', "Applications for {$job->title} — Admin")
@section('page_title', 'Internship Applications')

@section('content')
  @if (session('status'))
    <div class="alert alert-success small mb-4">{{ session('status') }}</div>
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

  <div class="mb-3">
    <a href="{{ route('admin.jobs.index') }}" class="btn btn-sm btn-outline-ink d-inline-flex align-items-center gap-1">
      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
        <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8z"/>
      </svg>
      Back to Job Listings
    </a>
  </div>

  <div class="card-feature mb-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
      <div>
        <span class="small text-muted-slate fw-semibold d-block">{{ $job->company }}</span>
        <h1 class="h5 mb-1 text-ink-900">{{ $job->title }}</h1>
        <div class="d-flex flex-wrap gap-2 small text-muted-slate">
          <span>Type: {{ $job->employment_type }}</span>
          <span>&bull;</span>
          <span>Category: {{ $job->category ?? 'General' }}</span>
          <span>&bull;</span>
          <span>Total Applicants: <strong>{{ $applications->total() }}</strong></span>
        </div>
      </div>
      <div>
        <a href="{{ route('admin.jobs.edit', $job) }}" class="btn btn-sm btn-outline-ink">Edit Job</a>
      </div>
    </div>
  </div>

  <div class="card-feature p-0 overflow-hidden">
    @if ($applications->isEmpty())
      <div class="text-center py-5">
        <h3 class="h6 text-ink-900 mb-1">No applications yet</h3>
        <p class="small text-muted-slate mb-0">No student has applied for this internship position yet.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light text-muted-slate">
            <tr>
              <th scope="col" class="ps-3 py-3">Applicant</th>
              <th scope="col" class="py-3">Academic Info</th>
              <th scope="col" class="py-3">Contact</th>
              <th scope="col" class="py-3">Resume &amp; Links</th>
              <th scope="col" class="py-3">Current Status</th>
              <th scope="col" class="py-3" style="min-width: 260px;">Update Status &amp; Notes</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($applications as $app)
              <tr>
                <td class="ps-3 py-3">
                  <div class="fw-semibold text-ink-900">{{ $app->full_name }}</div>
                  <div class="text-muted-slate" style="font-size: 11px;">
                    Applied {{ $app->created_at->format('M d, Y h:i A') }}
                  </div>
                </td>
                <td class="py-3">
                  <div><strong>ID:</strong> {{ $app->student?->student_id ?? 'N/A' }}</div>
                  <div class="text-muted-slate" style="font-size: 11px;">
                    Batch: {{ $app->student?->batch?->name ?? 'N/A' }}
                    @if ($app->student?->session)
                      ({{ $app->student->session }})
                    @endif
                  </div>
                </td>
                <td class="py-3">
                  <div><a href="mailto:{{ $app->email }}" class="text-reset text-decoration-none">{{ $app->email }}</a></div>
                  <div class="text-muted-slate">{{ $app->phone }}</div>
                </td>
                <td class="py-3">
                  <div class="d-flex flex-column gap-1">
                    <a href="{{ asset('storage/' . $app->resume_path) }}" target="_blank" class="btn btn-sm btn-outline-ink py-0 px-2" style="font-size: 11px;">
                      📄 View Resume
                    </a>
                    @if ($app->portfolio_url)
                      <a href="{{ $app->portfolio_url }}" target="_blank" class="text-decoration-none" style="font-size: 11px;">🌐 Portfolio</a>
                    @endif
                    @if ($app->linkedin_url)
                      <a href="{{ $app->linkedin_url }}" target="_blank" class="text-decoration-none" style="font-size: 11px;">💼 LinkedIn</a>
                    @endif
                  </div>
                </td>
                <td class="py-3">
                  <span class="badge bg-{{ $app->status_badge_class }}">
                    {{ $app->status_label }}
                  </span>
                  @if ($app->notes)
                    <div class="mt-1 text-muted-slate" style="font-size: 11px; max-width: 180px;">
                      <em>"{{ Str::limit($app->notes, 60) }}"</em>
                    </div>
                  @endif
                </td>
                <td class="py-3">
                  <form method="POST" action="{{ route('admin.jobs.applications.status', $app->id) }}" class="d-flex flex-column gap-1">
                    @csrf
                    @method('PATCH')
                    <div class="d-flex gap-1">
                      <select name="status" class="form-select form-select-sm" style="font-size: 12px;">
                        <option value="submitted" {{ $app->status === 'submitted' ? 'selected' : '' }}>Submitted</option>
                        <option value="under_review" {{ $app->status === 'under_review' ? 'selected' : '' }}>Under Review</option>
                        <option value="shortlisted" {{ $app->status === 'shortlisted' ? 'selected' : '' }}>Shortlisted</option>
                        <option value="interview" {{ $app->status === 'interview' ? 'selected' : '' }}>Interview</option>
                        <option value="accepted" {{ $app->status === 'accepted' ? 'selected' : '' }}>Accepted</option>
                        <option value="rejected" {{ $app->status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                      </select>
                      <button type="submit" class="btn btn-sm btn-brass" style="font-size: 11px; white-space: nowrap;">
                        Update
                      </button>
                    </div>
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Reviewer notes / feedback..." value="{{ $app->notes }}" style="font-size: 11px;">
                  </form>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div class="p-3 border-top d-flex justify-content-center">
        {{ $applications->links() }}
      </div>
    @endif
  </div>
@endsection

