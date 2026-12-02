<?php

namespace App\Services;

use App\Models\Registration;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportService
{
    public const HEADINGS = [
        'Registration ID', 'Customer Name', 'Email', 'Phone', 'Visiting Time',
        'Voucher Code', 'Voucher Discount', 'Registration Status', 'Registration Date',
    ];

    public function __construct(private XlsxWriter $xlsx) {}

    public function registrations(array $filters, string $format): Response
    {
        $filename = 'registrations-'.now(setting('timezone'))->format('Y-m-d-His').'.'.$format;
        $query = Registration::with('voucher')->filter($filters)->orderBy('id');

        if ($format === 'xlsx') {
            $rows = [self::HEADINGS];
            $query->chunk(500, function ($chunk) use (&$rows) {
                foreach ($chunk as $registration) {
                    $rows[] = $this->row($registration);
                }
            });

            return response($this->xlsx->build($rows), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                'Cache-Control' => 'no-store',
            ]);
        }

        return new StreamedResponse(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows £ and accents correctly
            fputcsv($out, self::HEADINGS, escape: '');
            $query->chunk(500, function ($chunk) use ($out) {
                foreach ($chunk as $registration) {
                    fputcsv($out, array_map([$this, 'csvSafe'], $this->row($registration)), escape: '');
                }
            });
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function row(Registration $r): array
    {
        return [
            $r->id,
            $r->full_name,
            $r->email,
            $r->full_phone,
            $r->visiting_time_label,
            $r->voucher?->voucher_code ?? '',
            $r->voucher?->discount_label ?? '',
            $r->status_label,
            local_time($r->created_at)->format('Y-m-d H:i'),
        ];
    }

    /** Neutralise spreadsheet formula injection (=, +, -, @) in customer-entered values. */
    public function csvSafe($value)
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) && ! preg_match('/^\+?\d[\d\s]*$/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
