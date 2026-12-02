<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TimeSlot;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TimeSlotController extends Controller
{
    public function index(): View
    {
        return view('admin.time-slots.index', [
            'slots' => TimeSlot::withCount('registrations')->ordered()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['sort_order'] = (int) TimeSlot::max('sort_order') + 1;
        $data['is_active'] = true;
        $slot = TimeSlot::create($data);

        return back()->with('toast', "Time slot \"{$slot->label}\" added.");
    }

    public function update(Request $request, TimeSlot $timeSlot): RedirectResponse
    {
        $timeSlot->update($this->validated($request));

        return back()->with('toast', 'Time slot updated. Existing registrations keep the label they chose.');
    }

    public function toggle(TimeSlot $timeSlot): RedirectResponse
    {
        $timeSlot->update(['is_active' => ! $timeSlot->is_active]);

        return back()->with('toast', "\"{$timeSlot->label}\" is now ".($timeSlot->is_active ? 'active' : 'hidden from the form').'.');
    }

    public function move(TimeSlot $timeSlot, string $direction): RedirectResponse
    {
        DB::transaction(function () use ($timeSlot, $direction) {
            $slots = TimeSlot::ordered()->get()->values();
            $index = $slots->search(fn ($s) => $s->id === $timeSlot->id);
            $swap = $direction === 'up' ? $index - 1 : $index + 1;
            if ($swap < 0 || $swap >= $slots->count()) {
                return;
            }
            $ordered = $slots->all();
            [$ordered[$index], $ordered[$swap]] = [$ordered[$swap], $ordered[$index]];
            foreach ($ordered as $i => $slot) {
                $slot->update(['sort_order' => $i + 1]);
            }
        });

        return back();
    }

    public function destroy(TimeSlot $timeSlot): RedirectResponse
    {
        $label = $timeSlot->label;
        $timeSlot->delete(); // registrations keep their saved label (FK is set to null)

        return back()->with('toast', "Time slot \"{$label}\" deleted.");
    }

    public function updateNotVisiting(Request $request, SettingsService $settings): RedirectResponse
    {
        $data = $request->validate(['not_visiting_label' => ['required', 'string', 'max:100']]);
        $settings->set([
            'not_visiting_label' => $data['not_visiting_label'],
            'not_visiting_enabled' => $request->boolean('not_visiting_enabled'),
        ]);

        return back()->with('toast', '"Might not visit" option saved.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'label' => ['nullable', 'string', 'max:100'],
        ], ['end_time.after' => 'The end time must be after the start time.']);

        return [
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'label' => trim((string) ($data['label'] ?? '')) ?: TimeSlot::makeLabel($data['start_time'], $data['end_time']),
        ];
    }
}
