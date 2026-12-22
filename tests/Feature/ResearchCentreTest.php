<?php

namespace Tests\Feature;

use App\Models\ResearchReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ResearchCentreTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_report_detail_includes_its_uploaded_pdf(): void
    {
        Storage::fake('public');
        $pdfPath = 'research-reports/market-outlook.pdf';
        Storage::disk('public')->put($pdfPath, '%PDF-1.4 test report');

        $report = ResearchReport::create([
            'title' => 'Market Outlook',
            'slug' => 'market-outlook',
            'excerpt' => 'A market outlook report.',
            'pdf_file' => $pdfPath,
            'is_published' => true,
        ]);

        $this->get("/research-centre/reports/{$report->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ResearchReportDetail')
                ->where('report.pdf_file', $pdfPath)
                ->where('report.title', 'Market Outlook'));
    }
}
