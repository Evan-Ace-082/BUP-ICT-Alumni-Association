@extends('layouts.dashboard')

@section('title', 'My Profile — BUP ICT Alumni Association')
@section('page_title', 'My Profile')

@section('content')
  @if (session('status'))
    <div class="alert alert-success small mb-4">{{ session('status') }}</div>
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

  {{-- Verification Status Banner --}}
  @if ($student?->isVerified())
    <div class="alert alert-success d-flex align-items-center mb-4 py-2" role="alert">
      <i class="bi bi-patch-check-fill fs-5 me-2 text-success"></i>
      <div>
        <strong class="small">Verified Student Account:</strong>
        <span class="small ms-1">Your academic standing is verified. You have full access to search and request guidance from BUP ICT mentors and apply for exclusive internship opportunities.</span>
      </div>
    </div>
  @elseif ($student?->isPending())
    <div class="alert alert-warning d-flex align-items-center mb-4 py-2" role="alert">
      <i class="bi bi-clock-history fs-5 me-2 text-warning"></i>
      <div>
        <strong class="small">Verification Pending:</strong>
        <span class="small ms-1">Your student registration is awaiting administrative verification. Once verified, you will be able to submit mentorship requests and internship applications.</span>
      </div>
    </div>
  @else
    <div class="alert alert-danger d-flex align-items-center mb-4 py-2" role="alert">
      <i class="bi bi-exclamation-triangle-fill fs-5 me-2 text-danger"></i>
      <div>
        <strong class="small">Verification Rejected / Inactive:</strong>
        <span class="small ms-1">{{ $student?->rejection_reason ?? 'Your student verification is not active. Please contact the department administrator.' }}</span>
      </div>
    </div>
  @endif

  {{-- Academic Information Card (Read-only official record) --}}
  <div class="card-feature mb-4">
    <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
      <h2 class="h6 mb-0 fw-bold text-navy">
        <i class="bi bi-mortarboard me-2 text-gold"></i>Academic Information
      </h2>
      <span class="badge {{ $student?->isVerified() ? 'bg-success' : ($student?->isPending() ? 'bg-warning text-dark' : 'bg-danger') }}">
        {{ ucfirst($student?->verification_status ?? 'Pending') }}
      </span>
    </div>

    <div class="row g-3 small">
      <div class="col-md-4">
        <span class="text-muted-slate d-block">Full Name</span>
        <div class="fw-semibold text-dark">{{ $student?->full_name ?? $user->name }}</div>
      </div>
      <div class="col-md-4">
        <span class="text-muted-slate d-block">Student ID</span>
        <div class="fw-semibold text-dark">{{ $student?->student_id ?? '—' }}</div>
      </div>
      <div class="col-md-4">
        <span class="text-muted-slate d-block">Batch</span>
        <div class="fw-semibold text-dark">{{ $student?->batch?->batch_name ?? '—' }}</div>
      </div>
      <div class="col-md-4">
        <span class="text-muted-slate d-block">Session</span>
        <div class="fw-semibold text-dark">{{ $student?->session ?? '—' }}</div>
      </div>
      <div class="col-md-8">
        <span class="text-muted-slate d-block">Department</span>
        <div class="fw-semibold text-dark">{{ $student?->department ?? 'Department of Information and Communication Technology' }}</div>
      </div>
      <div class="col-md-4">
        <span class="text-muted-slate d-block">Enrollment Year</span>
        <div class="fw-semibold text-dark">{{ $student?->enrollment_year ?? '—' }}</div>
      </div>
      <div class="col-md-4">
        <span class="text-muted-slate d-block">Expected Graduation Year</span>
        <div class="fw-semibold text-dark">{{ $student?->expected_graduation_year ?? '—' }}</div>
      </div>
      <div class="col-md-4">
        <span class="text-muted-slate d-block">Institution</span>
        <div class="fw-semibold text-dark">Bangladesh University of Professionals (BUP)</div>
      </div>
    </div>

    <p class="small text-muted-slate mb-0 mt-3 pt-2 border-top">
      <i class="bi bi-info-circle me-1"></i>Official academic details are verified and read-only. Contact an administrator if any official record needs to be corrected.
    </p>
  </div>

  {{-- Account & Editable Information Form --}}
  <div class="card-feature">
    <h2 class="h6 mb-3 fw-bold text-navy border-bottom pb-2">
      <i class="bi bi-person-gear me-2 text-gold"></i>Account Information
    </h2>

    <form method="POST" action="{{ route('dashboard.profile.update') }}" enctype="multipart/form-data">
      @csrf
      @method('PUT')

      <div class="row g-3 mb-4">
        {{-- Profile Photo --}}
        <div class="col-12">
          <label class="form-label small fw-semibold d-block">Profile Photo</label>
          <div class="d-flex align-items-center gap-3">
            @if ($student?->profile_photo)
              <img src="{{ asset('storage/' . $student->profile_photo) }}" alt="Current profile photo" class="rounded-circle border" style="width:84px;height:84px;object-fit:cover;">
            @else
              <div class="rounded-circle bg-light d-flex align-items-center justify-content-center border" style="width:84px;height:84px;">
                <i class="bi bi-person fs-1 text-muted"></i>
              </div>
            @endif
            <div class="flex-grow-1">
              <input type="file" name="photo" id="photo" class="form-control" accept="image/png,image/jpeg,image/webp">
              <div class="form-text small">Upload JPEG, PNG, or WebP. Maximum size: 2MB.</div>
            </div>
          </div>
        </div>

        {{-- Email (Read-only) --}}
        <div class="col-md-6">
          <label class="form-label small fw-semibold" for="student_email">Institutional / Login Email</label>
          <input type="email" id="student_email" class="form-control bg-light" value="{{ $student?->email ?? $user->email }}" readonly>
          <div class="form-text small">Your registered university account email address (read-only).</div>
        </div>

        {{-- Phone Number (Editable) --}}
        <div class="col-md-6">
          <label class="form-label small fw-semibold" for="phone">Current Phone Number</label>
          <input type="text" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $student?->phone ?? $user->phone) }}" placeholder="+8801XXXXXXXXX">
          @error('phone')
            <div class="invalid-feedback">{{ $message }}</div>
          @else
            <div class="form-text small">Used for private communication and mentorship updates.</div>
          @enderror
        </div>
      </div>

      <div class="d-flex justify-content-end">
        <button type="submit" class="btn btn-primary px-4">
          <i class="bi bi-check2-circle me-1"></i> Save Changes
        </button>
      </div>
    </form>
  </div>
@endsection

