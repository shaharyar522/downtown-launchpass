<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Registration;
use App\Models\TimeSlot;
use App\Services\EmailService;
use App\Services\ExportService;
use App\Services\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class RegistrationController extends Controller
{
    private const FILTERS = ['search', 'status', 'slot', 'date_from', 'date_to'];

    public function index(Request $request): View
    {
        $filters = $request->only(self::FILTERS);

        $registrations = Registration::with('voucher')
            ->filter($filters)
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.registrations.index', [
            'registrations' => $registrations,
            'filters' => $filters,
            'slots' => TimeSlot::ordered()->get(),
        ]);
    }

    public function show(Registration $registration): View
    {
        $registration->load(['voucher', 'emailLogs', 'timeSlot']);

        return view('admin.registrations.show', ['registration' => $registration]);
    }

    public function updateStatus(Request $request, Registration $registration): RedirectResponse
    {
        $data = $request->validate(['registration_status' => ['required', Rule::in(array_keys(config('launchpass.statuses')))]]);
        $registration->update($data);

        return back()->with('toast', 'Registration status updated to '.$registration->status_label.'.');
    }

    /** Re-sends the ORIGINAL voucher – a new code is never generated here. */
    public function resend(Registration $registration, EmailService $emails): RedirectResponse
    {
        $ok = $emails->sendCustomerConfirmation($registration);

        return back()->with($ok ? 'toast' : 'toast_error', $ok
            ? 'Voucher email re-sent to '.$registration->email.'.'
            : 'The email could not be sent. Check Email Settings and the email log below.');
    }

    public function notifyAdmin(Registration $registration, EmailService $emails): RedirectResponse
    {
        if ($emails->adminRecipients() === []) {
            return back()->with('toast_error', 'No admin notification email is configured. Add one in Email Settings.');
        }
        $ok = $emails->sendAdminNotification($registration, force: true);

        return back()->with($ok ? 'toast' : 'toast_error', $ok ? 'Admin notification sent.' : 'Admin notification failed. See the email log.');
    }

    /** Issue a voucher (if none) or explicitly replace the existing one. */
    public function issueOrReplaceVoucher(Request $request, Registration $registration, VoucherService $vouchers, EmailService $emails): RedirectResponse
    {
        if (! $registration->voucher) {
            $voucher = $registration->voucher()->create(array_merge($vouchers->currentTerms(), [
                'voucher_code' => $vouchers->generateCode(),
                'issued_at' => now(),
                'status' => 'generated',
            ]));
            $message = 'Voucher '.$voucher->voucher_code.' issued.';
        } else {
            $newCode = $request->boolean('new_code');
            $applyTerms = $request->boolean('apply_current_terms');
            if (! $newCode && ! $applyTerms) {
                return back()->with('toast_error', 'Choose at least one option to replace the voucher.');
            }
            $voucher = $vouchers->replace($registration->voucher, $newCode, $applyTerms);
            $message = 'Voucher updated'.($newCode ? ' – new code '.$voucher->voucher_code : '').'.';
        }

        if ($request->boolean('send_email')) {
            $registration->unsetRelation('voucher');
            $ok = $emails->sendCustomerConfirmation($registration);
            $message .= $ok ? ' Email sent to customer.' : ' However, the email failed to send.';
        }

        return back()->with('toast', $message);
    }

    public function destroy(Registration $registration): RedirectResponse
    {
        $name = $registration->full_name;
        $registration->delete(); // voucher and email logs are removed by cascading foreign keys

        return redirect()->route('admin.registrations.index')->with('toast', "Registration for {$name} has been permanently deleted.");
    }

    public function export(Request $request, ExportService $export): Response
    {
        $format = $request->query('format') === 'xlsx' ? 'xlsx' : 'csv';

        return $export->registrations($request->only(self::FILTERS), $format);
    }
}
