<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $status = (string) $request->query('status');
        $today = now(setting('timezone'))->toDateString();

        $vouchers = Voucher::with('registration')
            ->when($search !== '', fn (Builder $q) => $q->where(function (Builder $q) use ($search) {
                $q->where('voucher_code', 'like', "%{$search}%")
                    ->orWhereHas('registration', fn (Builder $r) => $r->where('full_name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            }))
            ->when($status === 'expired', fn (Builder $q) => $q->where(fn (Builder $q) => $q->where('status', 'expired')
                ->orWhere(fn (Builder $q) => $q->whereIn('status', ['generated', 'sent'])->whereDate('expires_at', '<', $today))))
            ->when(in_array($status, ['generated', 'sent'], true), fn (Builder $q) => $q->where('status', $status)
                ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', $today)))
            ->when(in_array($status, ['redeemed', 'cancelled'], true), fn (Builder $q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.vouchers.index', compact('vouchers', 'search', 'status'));
    }

    /** Manual redemption tracking – there is no POS integration. */
    public function updateStatus(Request $request, Voucher $voucher): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['generated', 'sent', 'redeemed', 'cancelled'])]]);

        $voucher->update([
            'status' => $data['status'],
            'redeemed_at' => $data['status'] === 'redeemed' ? ($voucher->redeemed_at ?? now()) : null,
        ]);

        return back()->with('toast', "Voucher {$voucher->voucher_code} marked as ".config('launchpass.voucher_statuses')[$data['status']].'.');
    }
}
