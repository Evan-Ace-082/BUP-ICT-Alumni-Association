@if ($errors->any())
  <div class="alert alert-danger small mb-3">
    @foreach ($errors->all() as $error)
      <div>{{ $error }}</div>
    @endforeach
  </div>
@endif

<div class="row g-3">
  <div class="col-md-6">
    <label class="form-label small fw-semibold" for="batch_name">Batch Name <span class="text-danger">*</span></label>
    <input
      type="text"
      name="batch_name"
      id="batch_name"
      class="form-control"
      value="{{ old('batch_name', $batch->batch_name) }}"
      placeholder="e.g. Batch 09"
      required
    >
  </div>

  <div class="col-md-6">
    <label class="form-label small fw-semibold" for="batch_code">Batch Code <span class="text-danger">*</span></label>
    <input
      type="text"
      name="batch_code"
      id="batch_code"
      class="form-control"
      value="{{ old('batch_code', $batch->batch_code) }}"
      placeholder="e.g. B09 or BICE-2023"
      required
    >
  </div>

  <div class="col-md-6">
    <label class="form-label small fw-semibold" for="admission_year">Admission Year <span class="text-danger">*</span></label>
    <input
      type="number"
      name="admission_year"
      id="admission_year"
      class="form-control"
      value="{{ old('admission_year', $batch->admission_year) }}"
      placeholder="e.g. 2015"
      min="1900"
      max="2100"
      required
    >
    <div class="form-text small text-muted">First calendar year of enrollment (e.g. 2015).</div>
  </div>

  <div class="col-md-6">
    <div class="d-flex justify-content-between align-items-center mb-1">
      <label class="form-label small fw-semibold mb-0" for="graduation_year">Graduation Year <span class="text-danger">*</span></label>
      <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none small" id="btn-suggest-grad-year" style="font-size: 11px;">
        &circlearrowright; Auto-suggest (Admission + 3)
      </button>
    </div>
    <input
      type="number"
      name="graduation_year"
      id="graduation_year"
      class="form-control"
      value="{{ old('graduation_year', $batch->graduation_year) }}"
      placeholder="e.g. 2018"
      min="1900"
      max="2100"
      required
    >
    <div class="form-text small" id="duration-feedback">
      Standard 4-year ICE program: Graduation Year = Admission Year + 3.
    </div>
  </div>

  {{-- Academic Duration Feedback Alert --}}
  <div class="col-12" id="duration-alert-container" style="display: none;">
    <div class="p-2 px-3 rounded small d-flex align-items-center justify-content-between" id="duration-badge-box">
      <span id="duration-badge-text"></span>
      <span class="badge" id="duration-badge-pill"></span>
    </div>
  </div>

  {{-- Exceptional Duration Reason (Administrative Override) --}}
  <div class="col-12" id="exception-reason-wrapper" style="{{ old('duration_exception_reason', $batch->duration_exception_reason) || ($batch->admission_year && $batch->graduation_year && $batch->graduation_year !== $batch->admission_year + 3) ? '' : 'display: none;' }}">
    <div class="border border-warning bg-warning bg-opacity-10 p-3 rounded">
      <label class="form-label small fw-semibold text-warning-emphasis" for="duration_exception_reason">
        Administrative Exception Reason <span class="text-danger">* (Required for non-4-year duration)</span>
      </label>
      <input
        type="text"
        name="duration_exception_reason"
        id="duration_exception_reason"
        class="form-control"
        value="{{ old('duration_exception_reason', $batch->duration_exception_reason) }}"
        placeholder="e.g. Official 5-year curriculum extension / session delay"
      >
      <div class="form-text small text-muted">
        Explain why this batch deviates from the official 4-year ICE academic duration formula (e.g. B08 session 2022 to 2026).
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <label class="form-label small fw-semibold" for="session">Session (Optional)</label>
    <input
      type="text"
      name="session"
      id="session"
      class="form-control"
      value="{{ old('session', $batch->session) }}"
      placeholder="e.g. 2015-2016"
    >
  </div>

  <div class="col-md-6">
    <label class="form-label small fw-semibold" for="status">Status <span class="text-danger">*</span></label>
    <select name="status" id="status" class="form-select">
      <option value="active" @selected(old('status', $batch->status) === 'active')>Active</option>
      <option value="inactive" @selected(old('status', $batch->status) === 'inactive')>Inactive</option>
    </select>
  </div>

  <div class="col-12">
    <label class="form-label small fw-semibold" for="description">Description (Optional)</label>
    <textarea name="description" id="description" class="form-control" rows="3">{{ old('description', $batch->description) }}</textarea>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const admissionInput = document.getElementById('admission_year');
  const graduationInput = document.getElementById('graduation_year');
  const suggestBtn = document.getElementById('btn-suggest-grad-year');
  const durationAlert = document.getElementById('duration-alert-container');
  const durationBox = document.getElementById('duration-badge-box');
  const durationText = document.getElementById('duration-badge-text');
  const durationPill = document.getElementById('duration-badge-pill');
  const exceptionWrapper = document.getElementById('exception-reason-wrapper');
  const exceptionInput = document.getElementById('duration_exception_reason');

  function calculateAndSuggest(force = false) {
    const adm = parseInt(admissionInput.value, 10);
    if (!isNaN(adm) && adm >= 1900 && adm <= 2100) {
      const suggestedGrad = adm + 3;
      if (force || !graduationInput.value || graduationInput.dataset.autoSuggested === 'true') {
        graduationInput.value = suggestedGrad;
        graduationInput.dataset.autoSuggested = 'true';
      }
    }
    updateDurationState();
  }

  function updateDurationState() {
    const adm = parseInt(admissionInput.value, 10);
    const grad = parseInt(graduationInput.value, 10);

    if (!isNaN(adm) && !isNaN(grad) && adm > 0 && grad >= adm) {
      const duration = (grad - adm) + 1;
      const isStandard = (grad === adm + 3);

      durationAlert.style.display = 'block';
      if (isStandard) {
        durationBox.className = 'p-2 px-3 rounded small d-flex align-items-center justify-content-between bg-success bg-opacity-10 border border-success';
        durationText.innerHTML = `<strong>Calculated Academic Duration:</strong> ${duration} Years (Standard 4-Year ICE Curriculum)`;
        durationPill.className = 'badge bg-success';
        durationPill.textContent = 'Standard 4-Year Duration';
        exceptionWrapper.style.display = 'none';
        exceptionInput.required = false;
      } else {
        durationBox.className = 'p-2 px-3 rounded small d-flex align-items-center justify-content-between bg-warning bg-opacity-10 border border-warning';
        durationText.innerHTML = `<strong>Calculated Academic Duration:</strong> ${duration} Years &bull; Deviates from standard 4-year formula (${adm + 3})`;
        durationPill.className = 'badge bg-warning text-dark';
        durationPill.textContent = 'Exceptional Duration';
        exceptionWrapper.style.display = 'block';
        exceptionInput.required = true;
      }
    } else {
      durationAlert.style.display = 'none';
      exceptionWrapper.style.display = 'none';
      exceptionInput.required = false;
    }
  }

  if (admissionInput && graduationInput) {
    admissionInput.addEventListener('input', function () {
      if (this.value.length === 4) {
        calculateAndSuggest(false);
      } else {
        updateDurationState();
      }
    });

    graduationInput.addEventListener('input', function () {
      this.dataset.autoSuggested = 'false';
      updateDurationState();
    });

    if (suggestBtn) {
      suggestBtn.addEventListener('click', function () {
        calculateAndSuggest(true);
      });
    }

    // Initial run
    updateDurationState();
  }
});
</script>
