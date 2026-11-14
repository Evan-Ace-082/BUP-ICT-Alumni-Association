@extends('layouts.dashboard')

@section('title', 'Batch Management — BUP ICT Alumni Association')
@section('page_title', 'Batch Management')

@section('content')
  @if (session('status'))
    <div class="alert alert-success small mb-3">{{ session('status') }}</div>
  @endif

  <div class="card-feature">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
      <div>
        <h2 class="h6 mb-0">Academic Batches &amp; Cohort Years</h2>
        <p class="small text-muted-slate mb-0">Official 4-year ICE academic duration: Graduation Year = Admission Year + 3</p>
      </div>
      <a href="{{ route('admin.batches.create') }}" class="btn btn-brass">Add New Batch</a>
    </div>

    @if ($batches->isEmpty())
      <div class="placeholder-panel">
        <h3 class="h6 mb-2">No batches yet</h3>
        <p class="mb-0">Add the department's batches here before importing the master alumni Excel.</p>
      </div>
    @else
      <div class="table-responsive">
        <table class="table table-sm small align-middle">
          <thead>
            <tr>
              <th>Batch Name</th>
              <th>Batch Code</th>
              <th>Admission Year</th>
              <th>Graduation Year</th>
              <th>Academic Duration</th>
              <th>Status</th>
              <th>Alumni Count</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($batches as $batch)
              <tr>
                <td class="fw-semibold">{{ $batch->batch_name }}</td>
                <td><code>{{ $batch->batch_code }}</code></td>
                <td>{{ $batch->admission_year ?? '—' }}</td>
                <td>
                  @if ($batch->graduation_year)
                    <span class="badge bg-light border text-ink-900">{{ $batch->graduation_year }}</span>
                  @else
                    <span class="text-danger small">Missing</span>
                  @endif
                </td>
                <td>
                  @if ($batch->academic_duration)
                    @if ($batch->isStandardDuration())
                      <span class="badge bg-success-subtle text-success border border-success-subtle">
                        {{ $batch->academic_duration_label }} (Standard)
                      </span>
                    @else
                      <span class="badge bg-warning-subtle text-warning-emphasis border border-warning" title="{{ $batch->duration_exception_reason }}">
                        {{ $batch->academic_duration_label }} (Exception)
                      </span>
                    @endif
                  @else
                    <span class="text-muted-slate">—</span>
                  @endif
                </td>
                <td>
                  <span class="badge {{ $batch->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
                    {{ ucfirst($batch->status) }}
                  </span>
                </td>
                <td>
                  <span class="fw-semibold">{{ $batch->alumni_count }}</span>
                </td>
                <td>
                  <div class="d-flex gap-2 justify-content-end">
                    <a href="{{ route('admin.batches.edit', $batch) }}" class="btn btn-sm btn-outline-ink">Edit</a>
                    <form method="POST" action="{{ route('admin.batches.toggle-status', $batch) }}">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="btn btn-sm btn-outline-ink">
                        {{ $batch->status === 'active' ? 'Deactivate' : 'Activate' }}
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
@endsection
