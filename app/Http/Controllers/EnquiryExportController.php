<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Support\AdminAudit;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnquiryExportController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        Gate::authorize('export', Enquiry::class);
        abort_unless(now()->timestamp - (int) session('enquiry_export_confirmed_at', 0) < 300, 403);
        AdminAudit::record('enquiry.exported', auth()->user());

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Name', 'Email', 'Phone', 'Type', 'Topic', 'Message', 'Status', 'Submitted'], escape: '');
            foreach (Enquiry::orderBy('id')->cursor() as $row) {
                $cells = [$row->id, $row->name, $row->email, $row->phone, $row->type, $row->topic, $row->message, $row->status, $row->created_at];
                fputcsv($out, array_map(fn ($value) => self::safeCell((string) $value), $cells), escape: '');
            }fclose($out);
        }, 'grei-enquiries-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store, private']);
    }

    public static function safeCell(string $value): string
    {
        return preg_match('/^[\s]*[=+\-@]/u', $value) ? "'".$value : $value;
    }
}
