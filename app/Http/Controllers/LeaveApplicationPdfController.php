<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;

class LeaveApplicationPdfController extends Controller
{
    /** Browser commands tried, in order, when LEAVE_FORM_PDF_BROWSER is not set. */
    private const BROWSER_COMMANDS = ['google-chrome', 'google-chrome-stable', 'chromium', 'chromium-browser'];

    /**
     * Download the employee's reviewed CS Form No. 6 as a PDF file. Headless Chrome draws it from
     * the same HTML and CSS as the on-screen form, so the file matches the form exactly.
     */
    public function __invoke(Request $request, LeaveRequest $leaveRequest): Response
    {
        abort_unless($leaveRequest->user_id === $request->user()->id, 404);
        abort_if($leaveRequest->status === 'Pending', 403, 'The leave form can be downloaded once the application has been reviewed.');

        $browser = $this->browserCommand();
        abort_if($browser === null, 503, 'The leave form PDF cannot be created because Google Chrome or Chromium is not installed on the server.');

        $workDirectory = storage_path('framework/leave-form-pdf/'.Str::uuid());
        File::ensureDirectoryExists($workDirectory);

        try {
            $htmlPath = $workDirectory.'/form.html';
            $pdfPath = $workDirectory.'/form.pdf';
            File::put($htmlPath, $this->formHtml($leaveRequest, $request->user()));

            $result = Process::timeout(60)->run([
                $browser,
                '--headless=new',
                '--disable-gpu',
                '--no-first-run',
                '--no-pdf-header-footer',
                '--user-data-dir='.$workDirectory.'/browser-profile',
                '--print-to-pdf='.$pdfPath,
                $this->fileUrl($htmlPath),
            ]);

            if ($result->failed() || ! File::exists($pdfPath)) {
                report(new RuntimeException('Chrome could not create the leave form PDF: '.$result->errorOutput()));
                abort(500, 'The leave form PDF could not be created. Please try again.');
            }

            $pdf = File::get($pdfPath);
        } finally {
            File::deleteDirectory($workDirectory);
        }

        $fileName = 'LV-'.str_pad((string) $leaveRequest->id, 5, '0', STR_PAD_LEFT).'-Application-for-Leave.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function browserCommand(): ?string
    {
        $configuredBrowser = config('leave_form.pdf_browser');
        if (filled($configuredBrowser)) {
            return $configuredBrowser;
        }

        $executableFinder = new ExecutableFinder;
        foreach (self::BROWSER_COMMANDS as $command) {
            $browserPath = $executableFinder->find($command);
            if ($browserPath !== null) {
                return $browserPath;
            }
        }

        return null;
    }

    /**
     * Render the form page with its images pointed at the files in public/, so Chrome reads
     * everything from disk instead of requesting it from this web server.
     */
    private function formHtml(LeaveRequest $leaveRequest, User $employee): string
    {
        $html = view('employee.application-pdf', ['application' => $leaveRequest, 'user' => $employee])->render();

        return str_replace(
            'src="'.rtrim(asset(''), '/').'/',
            'src="'.$this->fileUrl(public_path()).'/',
            $html,
        );
    }

    /**
     * Turn a Linux path (/home/...) or Windows path (C:\xampp\...) into a file:// URL.
     */
    private function fileUrl(string $path): string
    {
        $encodedPath = collect(explode('/', str_replace('\\', '/', $path)))
            ->map(fn (string $segment): string => preg_match('/^[A-Za-z]:$/', $segment) === 1 ? $segment : rawurlencode($segment))
            ->implode('/');

        return 'file://'.(str_starts_with($encodedPath, '/') ? '' : '/').$encodedPath;
    }
}
