@extends('layouts.admin')

@section('title', 'Email Settings')

@section('content')
@if ($usingEnvMailer)
    <div class="alert alert-warning small">
        <i class="bi bi-exclamation-triangle"></i> No SMTP server is saved yet, so the fallback mailer from the server's <code>.env</code> file
        (<strong>{{ $envMailer }}</strong>) is used. @if ($envMailer === 'log') Emails are currently written to the log file and <strong>not delivered</strong>. @endif
        Enter your SMTP details below to send real emails.
    </div>
@endif

<div class="row g-3">
    <div class="col-xl-7">
        <form method="POST" action="{{ route('admin.settings.email.update') }}" autocomplete="off">
            @csrf @method('PUT')
            <div class="card">
                <div class="card-body">
                    <div class="settings-section-title">Notifications</div>
                    <div class="mb-3">
                        <label class="form-label" for="admin_notification_email">Admin notification email(s)</label>
                        <input type="text" id="admin_notification_email" name="admin_notification_email" value="{{ old('admin_notification_email', setting('admin_notification_email')) }}" class="form-control" placeholder="manager@downtownff.com">
                        <div class="form-text">Receives an email for every new registration. Separate multiple addresses with commas. Can be left blank and added later.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="admin_email_subject">Admin notification subject</label>
                        <input type="text" id="admin_email_subject" name="admin_email_subject" value="{{ old('admin_email_subject', setting('admin_email_subject')) }}" maxlength="150" class="form-control" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="mail_from_name">Sender name</label><input type="text" id="mail_from_name" name="mail_from_name" value="{{ old('mail_from_name', setting('mail_from_name')) }}" maxlength="100" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label" for="mail_from_address">Sender email address</label><input type="email" id="mail_from_address" name="mail_from_address" value="{{ old('mail_from_address', setting('mail_from_address')) }}" class="form-control" placeholder="no-reply@yourdomain.com"><div class="form-text">Usually must match the SMTP account's domain.</div></div>
                    </div>

                    <div class="settings-section-title">SMTP server</div>
                    <div class="row g-3">
                        <div class="col-md-8"><label class="form-label" for="smtp_host">SMTP host</label><input type="text" id="smtp_host" name="smtp_host" value="{{ old('smtp_host', setting('smtp_host')) }}" class="form-control" placeholder="mail.yourdomain.com"></div>
                        <div class="col-md-4"><label class="form-label" for="smtp_port">Port</label><input type="number" id="smtp_port" name="smtp_port" value="{{ old('smtp_port', setting('smtp_port')) }}" class="form-control" placeholder="587"></div>
                        <div class="col-md-4">
                            <label class="form-label" for="smtp_encryption">Encryption</label>
                            <select id="smtp_encryption" name="smtp_encryption" class="form-select">
                                @foreach (['tls' => 'TLS / STARTTLS (587)', 'ssl' => 'SSL (465)', 'none' => 'None'] as $k => $label)
                                    <option value="{{ $k }}" @selected(old('smtp_encryption', setting('smtp_encryption')) === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8"><label class="form-label" for="smtp_username">Username</label><input type="text" id="smtp_username" name="smtp_username" value="{{ old('smtp_username', setting('smtp_username')) }}" class="form-control" autocomplete="off"></div>
                        <div class="col-12">
                            <label class="form-label" for="smtp_password">Password</label>
                            <input type="password" id="smtp_password" name="smtp_password" class="form-control" autocomplete="new-password" placeholder="{{ $hasPassword ? '•••••••• (saved – leave blank to keep)' : 'Enter SMTP password' }}">
                            <div class="form-text"><i class="bi bi-shield-lock"></i> Stored encrypted and never displayed.</div>
                            @if ($hasPassword)
                                <div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="clear_smtp_password" value="1" id="clear_pw"><label class="form-check-label small" for="clear_pw">Remove saved password</label></div>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body border-top"><button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg"></i> Save email settings</button></div>
            </div>
        </form>
    </div>

    <div class="col-xl-5">
        <div class="card mb-3">
            <div class="card-header">Send a test email</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.settings.email.test') }}">
                    @csrf
                    <label class="form-label" for="test_recipient">Send to</label>
                    <div class="input-group">
                        <input type="email" id="test_recipient" name="test_recipient" value="{{ old('test_recipient', auth()->user()->email) }}" class="form-control" required>
                        <button class="btn btn-dark" type="submit"><i class="bi bi-send"></i> Send test</button>
                    </div>
                    <div class="form-text">Save your settings first. Errors are shown here and in the log below.</div>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Failed voucher emails</div>
            <div class="card-body">
                @if ($failedCount > 0)
                    <p class="mb-2"><strong class="text-danger">{{ $failedCount }}</strong> customer email(s) have failed. Retrying sends the <em>same</em> voucher codes.</p>
                    <form method="POST" action="{{ route('admin.settings.email.retry') }}">@csrf<button class="btn btn-outline-primary"><i class="bi bi-arrow-repeat"></i> Retry all failed emails</button></form>
                @else
                    <p class="mb-0 text-muted"><i class="bi bi-check-circle text-success"></i> No failed customer emails.</p>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header">Email delivery log</div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>When</th><th>Type</th><th>Recipient</th><th>Subject</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="small text-nowrap">{{ local_time($log->created_at)->format('j M Y, H:i') }}</td>
                    <td class="small">{{ $log->type_label }}@if ($log->registration)<div><a href="{{ route('admin.registrations.show', $log->registration) }}">{{ $log->registration->full_name }}</a></div>@endif</td>
                    <td class="small">{{ $log->recipient }}</td>
                    <td class="small">{{ \Illuminate\Support\Str::limit($log->subject, 50) }}</td>
                    <td><x-status-badge :status="$log->status" />@if ($log->error_message)<div class="small text-danger mt-1" style="max-width:360px">{{ \Illuminate\Support\Str::limit($log->error_message, 200) }}</div>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state"><i class="bi bi-envelope"></i>No emails sent yet.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($logs->hasPages())<div class="card-body border-top">{{ $logs->links() }}</div>@endif
</div>
@endsection
