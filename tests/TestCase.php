<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Response;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    /** @var list<string> HTML of each leave form the fake browser was asked to turn into a PDF. */
    protected array $leaveFormPdfHtml = [];

    /**
     * Stand in for the headless browser that draws leave form PDFs: record the HTML it is given
     * and write a small placeholder PDF where the browser would save the real one.
     */
    protected function fakeLeaveFormPdfBrowser(): void
    {
        config()->set('leave_form.pdf_browser', '/opt/test-browser/chrome');
        Process::preventStrayProcesses();
        Process::fake(function (PendingProcess $process) {
            $pdfArgument = Arr::first($process->command, fn (string $argument): bool => str_starts_with($argument, '--print-to-pdf='));
            $this->leaveFormPdfHtml[] = file_get_contents(rawurldecode(Str::after(Arr::last($process->command), 'file://')));
            file_put_contents(Str::after($pdfArgument, '--print-to-pdf='), '%PDF-1.7 placeholder leave form');

            return Process::result();
        });
    }

    /**
     * The HTML of the latest leave form PDF, wrapped so it can be checked with the response assertions.
     */
    protected function latestLeaveFormPdfHtml(): TestResponse
    {
        $this->assertNotEmpty($this->leaveFormPdfHtml, 'No leave form PDF was drawn.');

        return TestResponse::fromBaseResponse(new Response(Arr::last($this->leaveFormPdfHtml)));
    }
}
