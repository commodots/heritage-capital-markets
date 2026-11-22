<?php

namespace App\Http\Controllers;

use App\Mail\AccountApplicationSubmitted;
use App\Models\AccountApplication;
use App\Models\User;
use App\Support\AccountOpeningFormSchema;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use RuntimeException;

class AccountApplicationController extends Controller
{
    private const TYPES = AccountOpeningFormSchema::TYPES;

    public function start(string $type)
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        $application = $this->currentDraft($type);

        return Inertia::render('AccountOpening/Start', [
            'accountType' => $type,
            'accountTypes' => self::TYPES,
            'formSchema' => AccountOpeningFormSchema::forType($type),
            'accountApplication' => $application ? [
                'id' => $application->id,
                'reference' => $application->reference,
                'current_step' => $application->current_step,
                'form_data' => $application->form_data ?? [],
            ] : null,
        ]);
    }

    /** Save one step at a time. Documents are stored on Laravel's private local disk. */
    public function saveStep(Request $request, string $type)
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        $stepCount = count(AccountOpeningFormSchema::forType($type)['stepTitles']);
        $step = (int) $request->input('step', 1);
        if ($step < 1 || $step > $stepCount) {
            throw ValidationException::withMessages(['step' => 'Invalid application step.']);
        }

        $request->merge([
            'form_data' => is_string($request->input('form_data'))
                ? json_decode($request->input('form_data'), true)
                : $request->input('form_data'),
        ]);

        $data = $request->validate([
            'application_id' => ['nullable', 'integer', 'exists:account_applications,id'],
            'step' => ['required', 'integer', "between:1,{$stepCount}"],
            'form_data' => ['required', 'array'],
            'form_data.*' => ['nullable'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $formData = $data['form_data'];
        $this->validateFormData($formData, $type, $step);

        $app = null;
        if (! empty($data['application_id'])) {
            $app = AccountApplication::whereKey($data['application_id'])
                ->where('account_type', $type)
                ->where('status', 'draft')
                ->firstOrFail();
            abort_unless(session()->get('account_application_'.$app->id) === $app->reference, 403);
        }

        if (! $app) {
            $app = new AccountApplication;
            $app->reference = 'HCML-'.strtoupper(Str::random(8));
            $app->account_type = $type;
            $app->status = 'draft';
            $app->form_data = [];
            $app->documents = [];
        }

        $existingData = $app->form_data ?? [];
        $mergedFormData = array_replace_recursive($existingData, $formData);
        foreach (['directors', 'administrators', 'joint_applicants'] as $peopleList) {
            if (array_key_exists($peopleList, $formData)) {
                $mergedFormData[$peopleList] = $formData[$peopleList];
            }
        }
        $mergedFormData = $this->removeFieldsNotInJointPdf($mergedFormData, $type);
        $app->form_data = $mergedFormData;
        $storedDocuments = $app->documents ?? [];

        foreach ($request->file('documents', []) as $key => $file) {
            if ($file) {
                $storedDocuments[$key] = $file->store('account-applications/'.$app->reference, 'local');
            }
        }
        $app->documents = $storedDocuments;
        $app->current_step = max($app->current_step, min($stepCount, $step + 1));

        $form = $app->form_data;
        $individualName = trim(implode(' ', array_filter([
            $form['surname'] ?? '', $form['first_name'] ?? '', $form['other_names'] ?? '',
        ])));
        $app->applicant_name = match ($type) {
            'minor' => $form['minor_name'] ?? ($individualName ?: null),
            'corporate' => $form['company_name'] ?? null,
            'estate' => $form['estate_name'] ?? null,
            'joint' => $form['joint_account_name'] ?? null,
            default => $individualName ?: null,
        };
        $primaryPerson = $form['joint_applicants'][0] ?? $form['administrators'][0] ?? $form['directors'][0] ?? [];
        $app->email = $form['email'] ?? ($primaryPerson['email'] ?? null);
        $app->phone = $form['telephone'] ?? $form['joint_contact_number'] ?? ($primaryPerson['telephone'] ?? null);
        $app->save();

        session()->put('account_application_'.$app->id, $app->reference);
        session()->put('account_application_current_'.$type, $app->id);

        return back()
            ->with('success', 'Your progress has been saved securely.')
            ->with('accountApplication', [
                'id' => $app->id,
                'reference' => $app->reference,
                'current_step' => $app->current_step,
            ]);
    }

    public function submit(Request $request, string $type)
    {
        abort_unless(in_array($type, self::TYPES, true), 404);
        $request->merge([
            'legal_signatories' => is_string($request->input('legal_signatories'))
                ? json_decode($request->input('legal_signatories'), true)
                : $request->input('legal_signatories'),
            'declaration_acknowledgements' => is_string($request->input('declaration_acknowledgements'))
                ? json_decode($request->input('declaration_acknowledgements'), true)
                : $request->input('declaration_acknowledgements'),
        ]);
        $rules = [
            'application_id' => ['required', 'integer', 'exists:account_applications,id'],
            'declaration_accepted' => ['accepted'],
            'declaration_acknowledgements' => ['required', 'array'],
            'declaration_acknowledgements.termsConditions' => ['accepted'],
            'declaration_acknowledgements.antiMoneyLaundering' => ['accepted'],
            'declaration_acknowledgements.eIndemnity' => ['accepted'],
            'declaration_acknowledgements.riskDisclosure' => ['accepted'],
            'legal_signatories' => ['required', 'array', 'min:1'],
            'legal_signatories.*.terms_name' => ['required', 'string', 'max:150'],
            'legal_signatories.*.terms_signature' => ['required', 'string', 'max:150'],
            'legal_signatories.*.terms_date' => ['required', 'date'],
            'legal_signatories.*.aml_name' => ['required', 'string', 'max:150'],
            'legal_signatories.*.aml_signature' => ['required', 'string', 'max:150'],
            'legal_signatories.*.aml_date' => ['required', 'date'],
            'legal_signatories.*.indemnity_name' => ['required', 'string', 'max:150'],
            'legal_signatories.*.indemnity_signature' => ['required', 'string', 'max:150'],
            'indemnity_date' => ['required', 'date'],
            'indemnity_witness_name' => ['nullable', 'string', 'max:150'],
            'indemnity_witness_signature' => ['nullable', 'string', 'max:150'],
            'indemnity_witness_date' => ['nullable', 'date'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
        if (in_array($type, ['individual', 'joint'], true)) {
            $rules = array_merge($rules, [
                'indemnity_witness_name' => ['required', 'string', 'max:150'],
                'indemnity_witness_signature' => ['required', 'string', 'max:150'],
                'indemnity_witness_date' => ['required', 'date'],
            ]);
        }
        $data = $request->validate($rules);

        $app = AccountApplication::whereKey($data['application_id'])
            ->where('account_type', $type)
            ->where('status', 'draft')
            ->firstOrFail();
        abort_unless(session()->get('account_application_'.$app->id) === $app->reference, 403);

        // Type-specific required-field validation (per HCML-approved KYC requirements).
        $formData = $app->form_data ?? [];
        $formData = $this->removeFieldsNotInJointPdf($formData, $type);
        $missing = [];
        foreach ($this->requiredFields($type) as $field) {
            if (blank($formData[$field] ?? null)) {
                $missing[] = $field;
            }
        }
        if (! empty($missing)) {
            throw ValidationException::withMessages([
                'form_data' => 'Please complete the required fields: '.implode(', ', $missing),
            ]);
        }
        $this->validateFormData($formData, $type);
        $schema = AccountOpeningFormSchema::forType($type);
        if ($schema['documentUploads'] !== []) {
            $uploadedKeys = array_keys($request->file('documents', []));
            foreach ($schema['documentUploads'] as $document) {
                $hasUpload = collect($uploadedKeys)->contains(
                    fn ($key) => $key === $document['key'] || Str::startsWith($key, $document['key'].'_'),
                );
                if (! $hasUpload) {
                    throw ValidationException::withMessages([
                        'documents.'.$document['key'] => $document['label'].' is required.',
                    ]);
                }
            }
        }
        $signatoryCount = $schema['peopleField'] === null
            ? 1
            : count($formData[$schema['peopleField']] ?? []);
        if (count($data['legal_signatories']) !== $signatoryCount) {
            throw ValidationException::withMessages([
                'legal_signatories' => 'Provide a complete set of legal signatures for each account holder or signatory.',
            ]);
        }

        $formData['declaration_accepted'] = (bool) $data['declaration_accepted'];
        $formData['declaration_acknowledgements'] = $data['declaration_acknowledgements'];
        $formData['legal_signatories'] = $data['legal_signatories'];
        $formData['indemnity_date'] = $data['indemnity_date'];
        foreach ([
            'indemnity_witness_name',
            'indemnity_witness_signature',
            'indemnity_witness_date',
        ] as $field) {
            $formData[$field] = $data[$field] ?? null;
        }
        $app->form_data = $formData;

        $superAdminEmails = User::query()
            ->where('is_admin', true)
            ->where('is_super_admin', true)
            ->where('is_admin', true)
            ->whereNotNull('email')
            ->pluck('email')
            ->all();

        if ($superAdminEmails === []) {
            throw ValidationException::withMessages([
                'application_id' => 'This application cannot be submitted until a super administrator email is configured.',
            ]);
        }

        $documents = $app->documents ?? [];
        foreach ($request->file('documents', []) as $key => $file) {
            if ($file) {
                $documents[$key] = $file->store('account-applications/'.$app->reference, 'local');
            }
        }

        $app->documents = $documents;
        $app->status = 'submitted';
        $app->submitted_at = now();

        $pdfContent = $this->renderApplicationPdf($app);

        $pdfPath = $this->privatePdfPath($app);
        $this->storePrivatePdf($pdfPath, $pdfContent);
        $app->pdf_path = $pdfPath;
        $app->save();

        $notification = new AccountApplicationSubmitted(
            $app,
            $pdfContent,
            route('admin.account-applications.pdf', $app),
        );
        $notification->onConnection('failover');
        Mail::to($superAdminEmails)->queue($notification);

        session()->forget([
            'account_application_'.$app->id,
            'account_application_current_'.$type,
        ]);

        return redirect()->route('open-account.success', [
            'type' => $type,
            'reference' => $app->reference,
        ]);
    }

    public function downloadPdf(AccountApplication $application)
    {
        abort_unless(auth()->user()?->hasFeature('account_applications'), 403);
        abort_if($application->status === 'draft', 404);

        $pdfContent = $this->renderApplicationPdf($application);
        $path = $this->privatePdfPath($application);
        $this->storePrivatePdf($path, $pdfContent);
        $application->forceFill([
            'form_data' => $application->form_data,
            'pdf_path' => $path,
        ])->save();

        return Storage::disk('local')->download(
            $path,
            $application->reference.'-account-application.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function downloadBlankForm(string $type)
    {
        $forms = [
            'individual' => 'HCML KYC Individual.pdf',
            'corporate' => 'HCML kyc corporate.pdf',
            'joint' => 'HCML kyc Joint account.pdf',
            'minor' => 'HCML kyc Minor Account.pdf',
            'estate' => 'HCML kyc ESTATE ACCOUNT.pdf',
        ];

        abort_unless(isset($forms[$type]), 404);

        $path = public_path($forms[$type]);
        abort_unless(is_file($path), 404);

        return response()->download(
            $path,
            $type.'-account-opening-form.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    /**
     * Required text fields per account type. Document upload requirements are
     * enforced separately at the KYC document-review stage.
     */
    private function requiredFields(string $type): array
    {
        return AccountOpeningFormSchema::forType($type)['requiredFields'];
    }

    private function removeFieldsNotInJointPdf(array $formData, string $type): array
    {
        if ($type === 'joint') {
            foreach ([
                'bank_name',
                'bank_branch',
                'bank_account_name',
                'bank_account_number',
                'account_opened_at',
                'bvn',
                'account_type',
                'file_number',
            ] as $field) {
                unset($formData[$field]);
            }
        }

        return $formData;
    }

    private function currentDraft(string $type): ?AccountApplication
    {
        $id = session()->get('account_application_current_'.$type);
        if (! $id) {
            return null;
        }

        $application = AccountApplication::query()
            ->whereKey($id)
            ->where('account_type', $type)
            ->where('status', 'draft')
            ->first();

        if (! $application || session()->get('account_application_'.$application->id) !== $application->reference) {
            return null;
        }

        return $application;
    }

    private function validateFormData(array $formData, string $type, int $step = 4): void
    {
        $optionalRules = [
            'email' => ['email', 'max:190'],
            'nationality' => ['string', 'max:80'],
            'next_of_kin_email' => ['email', 'max:190'],
            'date_of_birth' => ['date'],
            'deceased_date_of_birth' => ['date'],
            'date_of_registration' => ['date'],
            'account_opened_at' => ['date'],
            'id_expiry' => ['date'],
            'id_number' => ['string', 'max:100'],
            'nin' => ['digits:11'],
            'bvn' => ['digits:11'],
            'bank_account_number' => ['digits:10'],
            'account_type' => ['in:Savings,Current'],
            'rc_number' => ['regex:/^(?:RC)?\d{1,8}$/i'],
        ];
        $rules = [];

        foreach ($optionalRules as $field => $fieldRules) {
            if (filled($formData[$field] ?? null)) {
                $rules[$field] = $fieldRules;
            }
        }

        if (in_array($type, ['individual', 'minor'], true)
            && ($formData['id_type'] ?? null) === 'NIN'
            && filled($formData['id_number'] ?? null)) {
            $rules['id_number'] = ['digits:11'];
        }

        $schema = AccountOpeningFormSchema::forType($type);
        if ($type === 'individual') {
            $rules['id_type'] = [
                'in:'.implode(',', array_values(array_diff($schema['identificationTypes'], ['NIN']))),
            ];
        } elseif (filled($formData['id_type'] ?? null)) {
            $rules['id_type'] = ['in:'.implode(',', $schema['identificationTypes'])];
        }

        $personList = $schema['peopleField'];
        $personStep = null;
        if ($personList !== null) {
            foreach ($schema['fieldsByStep'] as $index => $fields) {
                if (in_array($personList, $fields, true)) {
                    $personStep = $index + 1;
                    break;
                }
            }
        }
        $validatePeople = $personList !== null && $step >= $personStep;
        if ($validatePeople) {
            $rules[$personList] = ['required', 'array', 'min:'.$schema['peopleMinimum'], 'max:'.$schema['peopleMaximum']];
            $nestedFieldRules = [
                'name' => ['string', 'max:150'],
                'telephone' => ['string', 'max:40'],
                'email' => ['email', 'max:190'],
                'date_of_birth' => ['date'],
                'nationality' => ['string', 'max:80'],
                'residential_address' => ['string', 'max:1000'],
            ];
            foreach ($schema['requiredPersonFields'] as $field) {
                $rules[$personList.'.*.'.$field] = [
                    'required',
                    ...$nestedFieldRules[$field],
                ];
            }
            $rules[$personList.'.*.next_of_kin_email'] = ['nullable', 'email', 'max:190'];
        }

        if ($rules) {
            validator($formData, $rules)->validate();
        }

        foreach ([
            'telephone', 'next_of_kin_telephone', 'guardian_telephone', 'joint_contact_number',
        ] as $field) {
            if (filled($formData[$field] ?? null) && ! $this->validTelephone($formData[$field])) {
                throw ValidationException::withMessages([
                    $field => 'Enter a valid telephone number, such as 08012345678 or +2348012345678.',
                ]);
            }
        }

        if ($validatePeople) {
            foreach ($formData[$personList] as $index => $person) {
                foreach (['telephone', 'next_of_kin_telephone'] as $field) {
                    if (filled($person[$field] ?? null) && ! $this->validTelephone($person[$field])) {
                        throw ValidationException::withMessages([
                            "{$personList}.{$index}.{$field}" => 'Enter a valid telephone number.',
                        ]);
                    }
                }
            }
        }
    }

    private function renderApplicationPdf(AccountApplication $application): string
    {
        $formData = $application->form_data ?? [];
        if ($application->status === 'submitted') {
            $formData['declaration_accepted'] = true;
            $application->form_data = $formData;
        }

        $schema = AccountOpeningFormSchema::forType($application->account_type);

        return Pdf::loadView('pdf.account-application', [
            'application' => $application,
            'fieldLabels' => $schema['fieldLabels'],
            'personFieldLabels' => $schema['personFieldLabels'],
            'legalDisclosure' => $schema['legalDisclosure'],
            'documentUploads' => $schema['documentUploads'],
            'staffFields' => $schema['staffFields'],
        ])->setPaper('a4')->output();
    }

    private function validTelephone(mixed $telephone): bool
    {
        if (! is_string($telephone)) {
            return false;
        }

        $normalized = preg_replace('/[\s()-]/', '', $telephone);

        return is_string($normalized)
            && preg_match('/^(?:0[789]\d{9}|\+234[789]\d{9}|\+[1-9]\d{7,14})$/', $normalized) === 1;
    }

    private function privatePdfPath(AccountApplication $application): string
    {
        return 'account-applications/'.$application->reference.'/completed-application.pdf';
    }

    private function storePrivatePdf(string $path, string $contents): void
    {
        if (! Storage::disk('local')->put($path, $contents)) {
            throw new RuntimeException('Unable to securely store the completed account application PDF.');
        }
    }

    public function success(Request $request, string $type)
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        return Inertia::render('AccountOpening/Submitted', [
            'reference' => $request->query('reference'),
            'accountType' => $type,
        ]);
    }
}
