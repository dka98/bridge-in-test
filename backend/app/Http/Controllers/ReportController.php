<?php

namespace App\Http\Controllers;

use App\Models\MagicLink;
use App\Models\Report;
use App\Services\ResendService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Public: submit a report via magic link token (no auth).
     * Accepts JSON or multipart/form-data (with optional file attachment).
     */
    public function submit(Request $request): JsonResponse
    {
        $rules = [
            'token' => 'required|string',
            'subject' => 'required|string|max:500',
            'body' => 'required|string',
            'is_anonymous' => 'boolean',
            'reporter_email' => 'nullable|email',
            'attachment' => 'nullable|file|max:5120|mimes:pdf,jpg,jpeg,png,doc,docx',
        ];
        $this->validate($request, $rules);

        $token = $request->input('token');
        $link = MagicLink::where('token', $token)->first();

        if (!$link) {
            return response()->json(['message' => 'Invalid or expired link'], 404);
        }

        $isAnonymous = $request->boolean('is_anonymous', true);
        $report = Report::create([
            'magic_link_id' => $link->id,
            'subject' => $request->input('subject'),
            'body' => $request->input('body'),
            'is_anonymous' => $isAnonymous,
            'reporter_email' => $isAnonymous ? null : $request->input('reporter_email'),
        ]);

        if ($request->hasFile('attachment')) {
            $dir = storage_path('app/report-attachments');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $file = $request->file('attachment');
            $safeName = $report->id . '_' . bin2hex(random_bytes(8)) . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $safeName);
            $report->update([
                'attachment_path' => 'report-attachments/' . $safeName,
                'attachment_original_name' => $file->getClientOriginalName(),
            ]);
        }

        $this->notifyNewReport($report);

        return response()->json([
            'message' => 'Report submitted successfully. Thank you.',
            'id' => $report->id,
        ], 201);
    }

    /**
     * Get magic link info by token (public, for showing the form).
     */
    public function linkInfo(string $token): JsonResponse
    {
        $link = MagicLink::with('company')->where('token', $token)->first();

        if (!$link) {
            return response()->json(['message' => 'Invalid or expired link'], 404);
        }

        return response()->json([
            'data' => [
                'company_name' => $link->company->name,
                'link_name' => $link->name,
            ],
        ]);
    }

    /**
     * List reports for the authenticated user's company (data segregation).
     */
    public function index(Request $request): JsonResponse
    {
        $companyId = $request->user()->company_id;

        $reports = Report::query()
            ->whereHas('magicLink', fn ($q) => $q->where('company_id', $companyId))
            ->with('magicLink:id,name,token')
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => $reports]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $report = Report::query()
            ->whereHas('magicLink', fn ($q) => $q->where('company_id', $request->user()->company_id))
            ->with('magicLink')
            ->findOrFail($id);

        return response()->json(['data' => $report]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $this->validate($request, [
            'status' => 'required|in:pending,read,closed',
        ]);

        $report = Report::query()
            ->whereHas('magicLink', fn ($q) => $q->where('company_id', $request->user()->company_id))
            ->findOrFail($id);

        $report->update(['status' => $request->status]);

        return response()->json(['data' => $report->fresh()]);
    }

    /**
     * Download report attachment (manager only, company-scoped).
     */
    public function downloadAttachment(Request $request, int $id): StreamedResponse|JsonResponse
    {
        $report = Report::query()
            ->whereHas('magicLink', fn ($q) => $q->where('company_id', $request->user()->company_id))
            ->findOrFail($id);

        if (!$report->attachment_path || !$report->attachment_original_name) {
            return response()->json(['message' => 'No attachment'], 404);
        }

        $fullPath = storage_path('app/' . $report->attachment_path);
        if (!is_file($fullPath)) {
            return response()->json(['message' => 'Attachment file not found'], 404);
        }

        return response()->streamDownload(
            fn () => readfile($fullPath),
            $report->attachment_original_name,
            [
                'Content-Type' => 'application/octet-stream',
            ]
        );
    }

    private function notifyNewReport(Report $report): void
    {
        Log::info('New report submitted', [
            'report_id' => $report->id,
            'magic_link_id' => $report->magic_link_id,
            'subject' => $report->subject,
        ]);

        $report->load('magicLink.company.users');
        $company = $report->magicLink->company ?? null;
        if (!$company || $company->users->isEmpty()) {
            return;
        }

        $dashboardUrl = rtrim(env('FRONTEND_URL', 'http://localhost:5173'), '/') . '/dashboard';
        $subject = '[Bridge In] New report: ' . \Illuminate\Support\Str::limit($report->subject, 50);
        $html = $this->newReportEmailHtml($report, $dashboardUrl);

        $resend = new ResendService();
        foreach ($company->users as $user) {
            if (!empty($user->email)) {
                $resend->send($user->email, $subject, $html);
            }
        }
    }

    private function newReportEmailHtml(Report $report, string $dashboardUrl): string
    {
        $subject = htmlspecialchars($report->subject);
        $preview = htmlspecialchars(\Illuminate\Support\Str::limit($report->body, 200));
        $linkName = $report->magicLink->name ?? 'Reporting channel';

        return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>New report</title></head>
<body style="font-family: system-ui, sans-serif; line-height: 1.5; color: #333; max-width: 560px; margin: 0 auto; padding: 24px;">
  <h2 style="color: #1a1a1a;">New confidential report</h2>
  <p>A new report has been submitted to your Bridge In channel.</p>
  <p><strong>Subject:</strong> {$subject}</p>
  <p><strong>Channel:</strong> {$linkName}</p>
  <p><strong>Preview:</strong></p>
  <p style="background: #f5f5f5; padding: 12px; border-radius: 8px;">{$preview}</p>
  <p><a href="{$dashboardUrl}" style="display: inline-block; background: #6366f1; color: #fff; padding: 10px 20px; text-decoration: none; border-radius: 8px;">View in dashboard</a></p>
  <p style="color: #666; font-size: 14px;">Bridge In – Confidential reporting</p>
</body>
</html>
HTML;
    }
}
