@php
    $rescheduleFormId = (string) $appt->id;
    $restoreReschedule = old('appointment_form_id') === $rescheduleFormId && $errors->any();
    $currentSchedule = $appt->appointment_date?->copy()->timezone(config('appointments.timezone', 'Asia/Manila'));
@endphp
<details class="ca-reschedule" @if($restoreReschedule) open @endif>
    <summary>Change schedule</summary>
    <form action="{{ route('counselor.appointments.reschedule', $appt->id) }}" method="POST" class="ca-reschedule-form">
        @csrf
        <input type="hidden" name="appointment_form_id" value="{{ $appt->id }}">
        <input type="hidden" name="appointment_tab" value="{{ $rescheduleTab }}">
        <p>Choose a new future time. The student will receive an in-app update; email depends on their settings and delivery.</p>
        <label class="ca-form-label" for="reschedule-date-{{ $appt->id }}">New date and time ({{ config('appointments.timezone', 'Asia/Manila') }})</label>
        <input id="reschedule-date-{{ $appt->id }}" class="ca-input" type="datetime-local" name="appointment_date" required min="{{ now()->timezone(config('appointments.timezone', 'Asia/Manila'))->format('Y-m-d\TH:i') }}" value="{{ $restoreReschedule ? old('appointment_date') : ($currentSchedule?->isFuture() ? $currentSchedule->format('Y-m-d\TH:i') : '') }}" @if($restoreReschedule && $errors->has('appointment_date')) aria-invalid="true" aria-describedby="reschedule-date-error-{{ $appt->id }}" @endif>
        @if($restoreReschedule && $errors->has('appointment_date'))
            <p class="ca-field-error" id="reschedule-date-error-{{ $appt->id }}">{{ $errors->first('appointment_date') }}</p>
        @endif
        <label class="ca-form-label" for="reschedule-reason-{{ $appt->id }}">Reason (optional, for internal record)</label>
        <input id="reschedule-reason-{{ $appt->id }}" class="ca-input" type="text" name="reason" maxlength="500" value="{{ $restoreReschedule ? old('reason') : '' }}" placeholder="Optional scheduling note">
        <button type="submit" class="ca-action confirm">Save new schedule</button>
    </form>
</details>
