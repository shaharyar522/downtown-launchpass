@extends('layouts.admin')

@section('title', 'Launch Settings')

@section('content')
<form method="POST" action="{{ route('admin.settings.launch.update') }}">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card">
                <div class="card-body">
                    <div class="settings-section-title">Opening</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="opening_date">Restaurant opening date</label>
                            <input type="date" id="opening_date" name="opening_date" value="{{ old('opening_date', setting('opening_date')) }}" class="form-control" required>
                            <div class="form-text">Shown on the public page, countdown, emails and vouchers.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label d-block">Registration status</label>
                            <div class="form-check form-switch mt-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="registration_open" name="registration_open" value="1" @checked(old('registration_open', setting_bool('registration_open')))>
                                <label class="form-check-label" for="registration_open">Registrations are <strong>open</strong></label>
                            </div>
                            <div class="form-text">Turn off to close the form and show the "closed" message.</div>
                        </div>
                    </div>

                    <div class="settings-section-title">Public registration page</div>
                    <div class="mb-3">
                        <label class="form-label" for="form_heading">Heading</label>
                        <input type="text" id="form_heading" name="form_heading" value="{{ old('form_heading', setting('form_heading')) }}" maxlength="120" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="form_description">Description</label>
                        <textarea id="form_description" name="form_description" rows="3" maxlength="500" class="form-control" required>{{ old('form_description', setting('form_description')) }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="announcement_text">Announcement bar</label>
                        <input type="text" id="announcement_text" name="announcement_text" value="{{ old('announcement_text', setting('announcement_text')) }}" maxlength="255" class="form-control">
                        <div class="form-text">Shown at the very top of the public pages. Leave blank to hide. You can use <code>{opening_date}</code> and <code>{restaurant}</code>.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="success_message">Success page message</label>
                        <textarea id="success_message" name="success_message" rows="2" maxlength="1000" class="form-control" required>{{ old('success_message', setting('success_message')) }}</textarea>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="registration_closed_message">Message when registrations are closed</label>
                        <textarea id="registration_closed_message" name="registration_closed_message" rows="2" maxlength="1000" class="form-control" required>{{ old('registration_closed_message', setting('registration_closed_message')) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card">
                <div class="card-body">
                    <div class="settings-section-title">Privacy &amp; consent</div>
                    <div class="alert alert-warning small py-2"><i class="bi bi-exclamation-triangle"></i> Please have these texts reviewed for your business. The application does not guarantee legal compliance.</div>
                    <div class="mb-3">
                        <label class="form-label" for="consent_text">Consent checkbox text</label>
                        <textarea id="consent_text" name="consent_text" rows="3" maxlength="500" class="form-control" required>{{ old('consent_text', setting('consent_text')) }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="privacy_policy">Privacy policy</label>
                        <textarea id="privacy_policy" name="privacy_policy" rows="8" class="form-control" required>{{ old('privacy_policy', setting('privacy_policy')) }}</textarea>
                        <div class="form-text"><a href="{{ route('privacy') }}" target="_blank">View public page</a></div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="terms_conditions">Terms &amp; conditions</label>
                        <textarea id="terms_conditions" name="terms_conditions" rows="6" class="form-control" required>{{ old('terms_conditions', setting('terms_conditions')) }}</textarea>
                        <div class="form-text"><a href="{{ route('terms') }}" target="_blank">View public page</a></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="mt-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg"></i> Save launch settings</button>
        <a href="{{ route('register') }}" target="_blank" class="btn btn-light"><i class="bi bi-box-arrow-up-right"></i> Preview public page</a>
    </div>
</form>
@endsection
