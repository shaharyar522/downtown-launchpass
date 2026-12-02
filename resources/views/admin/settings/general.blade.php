@extends('layouts.admin')

@section('title', 'General Settings')

@section('content')
<form method="POST" action="{{ route('admin.settings.general.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card">
                <div class="card-body">
                    <div class="settings-section-title">Restaurant</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="restaurant_name">Restaurant name</label>
                            <input type="text" id="restaurant_name" name="restaurant_name" value="{{ old('restaurant_name', setting('restaurant_name')) }}" maxlength="100" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="restaurant_tagline">Tagline</label>
                            <input type="text" id="restaurant_tagline" name="restaurant_tagline" value="{{ old('restaurant_tagline', setting('restaurant_tagline')) }}" maxlength="100" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="restaurant_address">New location address</label>
                            <input type="text" id="restaurant_address" name="restaurant_address" value="{{ old('restaurant_address', setting('restaurant_address')) }}" maxlength="500" class="form-control">
                        </div>
                    </div>

                    <div class="settings-section-title">Contact details</div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="contact_phone">Phone</label><input type="text" id="contact_phone" name="contact_phone" value="{{ old('contact_phone', setting('contact_phone')) }}" maxlength="50" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label" for="contact_email">Email</label><input type="email" id="contact_email" name="contact_email" value="{{ old('contact_email', setting('contact_email')) }}" maxlength="255" class="form-control"><div class="form-text">Also used as the "reply-to" address on customer emails.</div></div>
                        <div class="col-md-6"><label class="form-label" for="website_url">Website</label><input type="url" id="website_url" name="website_url" value="{{ old('website_url', setting('website_url')) }}" class="form-control" placeholder="https://"></div>
                        <div class="col-md-6"><label class="form-label" for="instagram_url">Instagram</label><input type="url" id="instagram_url" name="instagram_url" value="{{ old('instagram_url', setting('instagram_url')) }}" class="form-control" placeholder="https://instagram.com/…"></div>
                    </div>

                    <div class="settings-section-title">Region</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="timezone">Timezone</label>
                            <select id="timezone" name="timezone" class="form-select">
                                @foreach ($timezones as $tz)
                                    <option value="{{ $tz }}" @selected(old('timezone', setting('timezone')) === $tz)>{{ $tz }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="currency">Currency</label>
                            <select id="currency" name="currency" class="form-select">
                                @foreach (config('launchpass.currencies') as $code => $symbol)
                                    <option value="{{ $code }}" @selected(old('currency', setting('currency')) === $code)>{{ $code }} ({{ $symbol }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="settings-section-title">Data retention</div>
                    <label class="form-label" for="data_retention_days">Automatically delete registrations after</label>
                    <div class="input-group" style="max-width:280px">
                        <input type="number" id="data_retention_days" name="data_retention_days" min="0" max="3650" value="{{ old('data_retention_days', setting('data_retention_days')) }}" class="form-control">
                        <span class="input-group-text">days</span>
                    </div>
                    <div class="form-text">0 = keep until deleted manually. Automatic deletion runs daily when the cron job is configured (see deployment guide).</div>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card">
                <div class="card-body">
                    <div class="settings-section-title">Branding</div>
                    <div class="mb-4">
                        <label class="form-label" for="logo">Logo</label>
                        <div class="p-3 bg-light rounded mb-2 text-center"><img src="{{ brand_asset('logo_path') }}" alt="Current logo" style="max-height:70px;max-width:100%"></div>
                        <input type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp" class="form-control">
                        <div class="form-text">PNG, JPG or WebP, max 2 MB. A wide logo on a transparent or white background works best.</div>
                        <div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="reset_logo_path" value="1" id="reset_logo"><label class="form-check-label small" for="reset_logo">Restore default logo</label></div>
                    </div>
                    <div>
                        <label class="form-label" for="hero_image">Hero food photo</label>
                        <div class="mb-2"><img src="{{ brand_asset('hero_image_path') }}" alt="Current hero image" class="img-fluid rounded" style="max-height:180px"></div>
                        <input type="file" id="hero_image" name="hero_image" accept="image/png,image/jpeg,image/webp" class="form-control">
                        <div class="form-text">Shown on the registration page. PNG, JPG or WebP, max 4 MB.</div>
                        <div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="reset_hero_image_path" value="1" id="reset_hero"><label class="form-check-label small" for="reset_hero">Restore default photo</label></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="mt-3"><button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg"></i> Save general settings</button></div>
</form>
@endsection
