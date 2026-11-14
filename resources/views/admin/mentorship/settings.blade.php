@extends('layouts.dashboard')
@section('title', 'Cohort & Eligibility Settings — Admin Panel')
@section('page_title', 'Cohort Detection & Eligibility Settings')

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

  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
      <h1 class="h5 mb-0">Cohort Detection &amp; Eligibility Configuration</h1>
      <p class="small text-muted-slate mb-0">Manage how the system identifies the newest graduating cohort and seniors eligible to mentor.</p>
    </div>
    <a href="{{ route('admin.mentorship.index') }}" class="btn btn-outline-ink btn-sm">&larr; Back to Overview</a>
  </div>

  <div class="row g-4 mb-4">
    {{-- Settings Form --}}
    <div class="col-lg-6">
      <div class="card-feature mb-0 h-100">
        <h2 class="h6 mb-3">System Configuration Settings</h2>
        <form method="POST" action="{{ route('admin.mentorship.settings.update') }}">
          @csrf
          @method('PUT')

          {{-- Cohort Mode Selection --}}
          <div class="mb-4">
            <label class="form-label small fw-semibold d-block mb-2">Cohort Detection Mode <span class="text-danger">*</span></label>
            <div class="row g-2">
              <div class="col-md-6">
                <div class="border rounded p-3 h-100 bg-white">
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="cohort_mode" id="mode_manual" value="manual" {{ old('cohort_mode', $settings->cohort_mode) === 'manual' ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold" for="mode_manual">
                      Manual Cohort Selection (Recommended)
                    </label>
                  </div>
                  <p class="small text-muted-slate mt-2 mb-0" style="font-size: 11px;">
                    Super Admin explicitly configures the latest completed graduation year.
                  </p>
                </div>
              </div>
              <div class="col-md-6">
                <div class="border rounded p-3 h-100 bg-white">
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="cohort_mode" id="mode_automatic" value="automatic" {{ old('cohort_mode', $settings->cohort_mode) === 'automatic' ? 'checked' : '' }}>
                    <label class="form-check-label small fw-semibold" for="mode_automatic">
                      Automatic Cohort Detection
                    </label>
                  </div>
                  <p class="small text-muted-slate mt-2 mb-0" style="font-size: 11px;">
                    Dynamically determines the newest graduating cohort using verified batch records (<= current year).
                  </p>
                </div>
              </div>
            </div>
          </div>

          {{-- Latest Completed Graduation Year --}}
          <div class="mb-3">
            <label class="form-label small fw-semibold" for="latest_graduation_year">
              Latest Completed Graduation Year (Manual Setting) <span class="text-danger">*</span>
            </label>
            <input type="number" name="latest_graduation_year" id="latest_graduation_year" class="form-control" value="{{ old('latest_graduation_year', $settings->latest_graduation_year) }}" min="2010" max="{{ date('Y') }}" required>
            <div class="form-text">
              Alumni from this graduation year (or later) are classified as the <strong>Newest Graduating Cohort</strong> (eligible as Mentees). Verified alumni graduating in earlier years are eligible to become <strong>Mentors</strong>.
            </div>
          </div>

          {{-- Max Pending Requests per Mentee --}}
          <div class="mb-3">
            <label class="form-label small fw-semibold" for="max_active_requests_per_mentee">
              Maximum Concurrent Pending Requests per Mentee
            </label>
            <input type="number" name="max_active_requests_per_mentee" id="max_active_requests_per_mentee" class="form-control" value="{{ old('max_active_requests_per_mentee', $settings->max_active_requests_per_mentee) }}" min="1" max="10" required>
            <div class="form-text">Prevents spamming multiple mentors simultaneously.</div>
          </div>

          {{-- Global Mentorship Toggle --}}
          <div class="mb-4">
            <div class="form-check form-switch p-2 border rounded bg-paper-subtle">
              <input class="form-check-input ms-1" type="checkbox" role="switch" name="mentorship_enabled" id="mentorship_enabled" value="1" {{ old('mentorship_enabled', $settings->mentorship_enabled) ? 'checked' : '' }}>
              <label class="form-check-label ps-2 small fw-semibold" for="mentorship_enabled">
                Mentorship System Is Globally Active
                <span class="d-block text-muted-slate fw-normal" style="font-size: 11px;">
                  Uncheck to temporarily pause new mentorship requests across the entire application.
                </span>
              </label>
            </div>
          </div>

          <button type="submit" class="btn btn-brass">Save Settings</button>
        </form>
      </div>
    </div>

    {{-- Data Completeness Audit Summary --}}
    <div class="col-lg-6">
      <div class="card-feature mb-0 border-brass h-100">
        <h2 class="h6 mb-2">Cohort Database Audit Summary</h2>
        <p class="small text-muted-slate mb-3">Overall assessment of graduation years and cohort completeness in PostgreSQL.</p>

        <div class="border rounded p-3 mb-3 bg-white small">
          <div class="d-flex justify-content-between py-1 border-bottom">
            <span class="text-muted-slate">Total Registered Batches:</span>
            <span class="fw-semibold">{{ $auditData['total_batches'] }}</span>
          </div>
          <div class="d-flex justify-content-between py-1 border-bottom">
            <span class="text-muted-slate">Batches with Graduation Year:</span>
            <span class="fw-semibold text-success">{{ $auditData['batches_with_year'] }}</span>
          </div>
          <div class="d-flex justify-content-between py-1 border-bottom">
            <span class="text-muted-slate">Batches Missing Year (NULL):</span>
            <span class="fw-semibold {{ $auditData['batches_without_year'] > 0 ? 'text-danger' : 'text-success' }}">
              {{ $auditData['batches_without_year'] }}
            </span>
          </div>
          <div class="d-flex justify-content-between py-1 border-bottom">
            <span class="text-muted-slate">Total Verified Alumni:</span>
            <span class="fw-semibold">{{ $auditData['verified_alumni'] }}</span>
          </div>
          <div class="d-flex justify-content-between py-1 border-bottom">
            <span class="text-muted-slate">Alumni with Missing Graduation Year:</span>
            <span class="fw-semibold {{ ($auditData['total_missing_alumni_years'] ?? 0) > 0 ? 'text-warning' : 'text-success' }}">
              {{ $auditData['total_missing_alumni_years'] ?? 0 }} (Inherits official batch year)
            </span>
          </div>
          <div class="d-flex justify-content-between py-1 border-bottom">
            <span class="text-muted-slate">Alumni with Graduation Year Mismatch:</span>
            <span class="fw-semibold {{ ($auditData['total_mismatches'] ?? 0) > 0 ? 'text-warning' : 'text-success' }}">
              {{ $auditData['total_mismatches'] ?? 0 }} (Personal vs Official Batch)
            </span>
          </div>
          <div class="d-flex justify-content-between py-1">
            <span class="text-muted-slate">Effective Latest Cohort:</span>
            <span class="badge bg-brass text-white">Class of {{ $auditData['effective_latest_year'] }}</span>
          </div>
        </div>

        @if (($auditData['batches_with_issues'] ?? 0) > 0)
          <div class="alert alert-warning small mb-0">
            <strong>Audit Notice:</strong> {{ $auditData['batches_with_issues'] }} batch(es) have missing data or personal alumni graduation year mismatches. Official batch graduation years are used as the primary cohort reference for mentorship eligibility.
          </div>
        @else
          <div class="alert alert-success small mb-0">
            <strong>Database Clean:</strong> All official batches have verified graduation years, and alumni cohort resolution is operating consistently.
          </div>
        @endif
      </div>
    </div>
  </div>

  {{-- Section 6: Cohort Data Completeness Audit Table --}}
  <div class="card-feature p-0">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div>
        <h3 class="h6 mb-0">Cohort Data Completeness Audit by Batch</h3>
        <p class="small text-muted-slate mb-0">Detailed breakdown of academic duration, associated alumni count, missing graduation years, and cohort mismatches.</p>
      </div>
      <a href="{{ route('admin.batches.index') }}" class="btn btn-outline-ink btn-sm">Manage Batches &rarr;</a>
    </div>

    @if (isset($auditData['batch_audits']) && count($auditData['batch_audits']) > 0)
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Batch Code</th>
              <th>Batch Name</th>
              <th>Admission Year</th>
              <th>Graduation Year</th>
              <th>Academic Duration</th>
              <th>Associated Alumni Count</th>
              <th>Missing Graduation Year</th>
              <th>Graduation Year Mismatch</th>
              <th>Status &amp; Integrity</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($auditData['batch_audits'] as $audit)
              <tr class="{{ $audit['has_issues'] ? 'table-warning-subtle' : '' }}">
                <td class="fw-semibold"><code>{{ $audit['batch_code'] }}</code></td>
                <td>{{ $audit['batch_name'] }}</td>
                <td>{{ $audit['admission_year'] ?? '—' }}</td>
                <td>
                  @if ($audit['graduation_year'])
                    <span class="badge bg-light border text-ink-900">{{ $audit['graduation_year'] }}</span>
                  @else
                    <span class="badge bg-danger">Missing</span>
                  @endif
                </td>
                <td>
                  @if ($audit['academic_duration'])
                    @if ($audit['is_standard'])
                      <span class="badge bg-success-subtle text-success border border-success-subtle">
                        {{ $audit['duration_label'] }} (Standard)
                      </span>
                    @else
                      <span class="badge bg-warning-subtle text-warning-emphasis border border-warning" title="{{ $audit['exception_reason'] }}">
                        {{ $audit['duration_label'] }} (Exceptional)
                      </span>
                    @endif
                  @else
                    <span class="text-muted-slate">—</span>
                  @endif
                </td>
                <td>
                  <span class="fw-semibold">{{ $audit['alumni_count'] }}</span>
                </td>
                <td>
                  @if ($audit['missing_grad_year_count'] > 0)
                    <span class="text-warning-emphasis fw-semibold">
                      {{ $audit['missing_grad_year_count'] }} (resolved via batch)
                    </span>
                  @else
                    <span class="text-success">0</span>
                  @endif
                </td>
                <td>
                  @if ($audit['mismatch_count'] > 0)
                    <span class="text-danger fw-semibold">
                      {{ $audit['mismatch_count'] }} mismatch(es)
                    </span>
                  @else
                    <span class="text-success">0</span>
                  @endif
                </td>
                <td>
                  @if (!$audit['graduation_year'])
                    <span class="badge bg-danger">Incomplete Batch</span>
                  @elseif ($audit['mismatch_count'] > 0)
                    <span class="badge bg-warning text-dark" title="{{ implode('; ', $audit['issues']) }}">
                      {{ $audit['mismatch_count'] }} Mismatch(es)
                    </span>
                  @elseif ($audit['missing_grad_year_count'] > 0)
                    <span class="badge bg-info text-dark">
                      Resolved via Batch
                    </span>
                  @else
                    <span class="badge bg-success">Verified Complete</span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <div class="p-3 text-muted-slate small">No batch audit records available.</div>
    @endif
  </div>
@endsection
