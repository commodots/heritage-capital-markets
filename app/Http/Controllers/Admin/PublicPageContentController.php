
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\PublicPageContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PublicPageContentController extends Controller
{
    private const COMPONENTS = [
        'about' => 'Generic',
        'investment-solutions' => 'Generic',
        'investment-details' => 'Generic',
        'investor-login' => 'Generic',
        'board' => 'BoardManagement',
        'governance' => 'CorporateGovernance',
        'fees' => 'FeesCharges',
        'resources' => 'Resources',
        'privacy' => 'PrivacyPolicy',
        'terms' => 'TermsOfUse',
        'risk' => 'RiskDisclosure',
    ];

    /**
     * Display the public page content editor.
     */
    public function edit(string $group)
    {
        $pageGroup = PublicPageContent::group($group);

        abort_unless(isset(self::COMPONENTS[$group]), 404);

        return Inertia::render(
            'Admin/PublicPageContent/' . self::COMPONENTS[$group],
            [
                'groupKey' => $group,
                'group' => $pageGroup,
                'settings' => PublicPageContent::groupValues($group),
            ]
        );
    }

    /**
     * Update public page content, including image uploads and deletions.
     */
    public function update(Request $request, string $group)
    {
        abort_unless(isset(self::COMPONENTS[$group]), 404);

        $pageGroup = PublicPageContent::group($group);

        $incomingKeys = array_keys($request->all());

        $allRules = PublicPageContent::validationRules($group);

        // Validate only fields submitted in this request.
        $rules = collect($allRules)
            ->only($incomingKeys)
            ->toArray();

        $validated = $request->validate($rules);

        $currentValues = PublicPageContent::groupValues($group);

        $replacedImages = [];

        /*
        |--------------------------------------------------------------------------
        | Process image fields
        |--------------------------------------------------------------------------
        */

        foreach ($pageGroup['fields'] as $key => $field) {

            if (($field[3] ?? null) !== 'image') {
                continue;
            }

            /*
             * CASE 1: Explicitly clear the image.
             */
            if ($request->boolean($key . '_clear')) {

                if (!empty($currentValues[$key])) {
                    $replacedImages[] = $currentValues[$key];
                }

                // Empty value removes the saved image reference.
                $validated[$key] = '';

                continue;
            }

            /*
             * CASE 2: Upload a replacement image.
             */
            if ($request->hasFile($key)) {

                $image = $request->file($key);

                $directory = public_path(
                    "storage/public-page-content/{$group}"
                );

                if (!is_dir($directory)) {
                    mkdir($directory, 0755, true);
                }

                $filename = Str::uuid() . '.' .
                    $image->getClientOriginalExtension();

                $image->move($directory, $filename);

                // Save the direct public URL in the database.
                $validated[$key] =
                    "/storage/public-page-content/{$group}/{$filename}";

                if (!empty($currentValues[$key])) {
                    $replacedImages[] = $currentValues[$key];
                }

                continue;
            }

            /*
             * CASE 3: No new image and no clear instruction.
             * Preserve the existing image.
             */
            if (!array_key_exists($key, $validated)) {
                // Do not update an image field that was not submitted.
                continue;
            }

            $validated[$key] = $currentValues[$key] ?? '';
        }

        /*
        |--------------------------------------------------------------------------
        | Save submitted content
        |--------------------------------------------------------------------------
        */

        foreach ($validated as $key => $value) {

            if (!array_key_exists($key, $pageGroup['fields'])) {
                continue;
            }

            SiteSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value ?? '']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Delete old or cleared image files
        |--------------------------------------------------------------------------
        */

        foreach (array_unique($replacedImages) as $image) {

            if (empty($image)) {
                continue;
            }

            // New physical public/storage location.
            if (str_starts_with($image, '/storage/')) {

                $oldFile = public_path(ltrim($image, '/'));

                if (is_file($oldFile)) {
                    unlink($oldFile);
                }

                // Also check the previous Laravel public disk.
                $legacyPath = substr($image, strlen('/storage/'));

                if (Storage::disk('public')->exists($legacyPath)) {
                    Storage::disk('public')->delete($legacyPath);
                }

                continue;
            }

            // Legacy database paths.
            $legacyPath = ltrim(
                str_replace('/storage/', '', $image),
                '/'
            );

            if (Storage::disk('public')->exists($legacyPath)) {
                Storage::disk('public')->delete($legacyPath);
            }
        }

        return back()->with(
            'success',
            'Public page content updated successfully.'
        );
    }
}
