<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 30px 34px; }
        body { color: #17283f; font-family: DejaVu Sans, sans-serif; font-size: 9px; line-height: 1.4; }
        header { background: #102b4e; color: #fff; margin: -30px -34px 18px; padding: 18px 34px 14px; }
        header h1 { color: #d6ad55; font-size: 16px; margin: 0 0 4px; }
        header p { margin: 2px 0; }
        h2 { border-bottom: 1px solid #d6ad55; color: #102b4e; font-size: 11px; margin: 16px 0 7px; padding-bottom: 3px; }
        h3 { color: #102b4e; font-size: 9px; margin: 10px 0 4px; }
        table { border-collapse: collapse; width: 100%; }
        td { padding: 5px 5px 7px; vertical-align: bottom; }
        td.label { color: #42536a; width: 22%; }
        td.answer { border-bottom: 1px solid #9aa8b8; width: 28%; }
        .note { color: #627186; font-size: 8px; }
        .declaration { border: 1px solid #dfe5ec; margin-top: 8px; padding: 8px; }
        .line { border-bottom: 1px solid #9aa8b8; display: inline-block; height: 14px; width: 210px; }
        .footer { border-top: 1px solid #dfe5ec; color: #627186; font-size: 8px; margin-top: 18px; padding-top: 6px; }
    </style>
</head>
<body>
    <header>
        <h1>Heritage Capital Markets Limited</h1>
        <p>{{ $schema['accountLabel'] }} — Account Opening Form</p>
        <p>Blank printable form · Fields marked * are required for online submission.</p>
    </header>

    <p class="note">
        This printable form mirrors the current online application fields. Use the online form for validation and to enter additional applicants.
    </p>

    @if ($schema['staffFields'] !== [])
        <h2>HCML staff use only</h2>
        <table>
            @foreach ($schema['staffFields'] as $field)
                <tr>
                    <td class="label">{{ $field['label'] }} <span class="note">To be filled by HCML staff.</span></td>
                    <td class="answer">{{ $field['type'] === 'yes_no' ? '[ ] Yes &nbsp;&nbsp; [ ] No' : '' }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    @foreach ($schema['fieldsByStep'] as $stepIndex => $stepFields)
        @php
            $fields = array_values(array_filter(
                $stepFields,
                fn ($field) => $field !== $schema['peopleField'],
            ));
            $requiredFields = $schema['requiredFieldsByStep'][$stepIndex] ?? [];
        @endphp

        @if ($fields)
            <h2>{{ $schema['stepTitles'][$stepIndex] }}</h2>
            <table>
                @foreach (array_chunk($fields, 2) as $row)
                    <tr>
                        @foreach ($row as $field)
                            <td class="label">
                                {{ $schema['type'] === 'individual' && $field === 'id_type' ? 'Other Means of Identification' : ($schema['type'] === 'individual' && $field === 'id_number' ? 'ID Number' : ($schema['fieldLabels'][$field] ?? ucfirst(str_replace('_', ' ', $field)))) }}
                                @if (in_array($field, $requiredFields, true))*@endif
                            </td>
                            <td class="answer"></td>
                        @endforeach
                        @if (count($row) === 1)
                            <td></td><td></td>
                        @endif
                    </tr>
                @endforeach
            </table>
        @endif

        @if ($schema['peopleField'] !== null && in_array($schema['peopleField'], $stepFields, true))
            <h2>{{ $schema['fieldLabels'][$schema['peopleField']] }}</h2>
            @for ($personIndex = 1; $personIndex <= $schema['peopleMinimum']; $personIndex++)
                <h3>
                    {{ $schema['peopleSingularLabel'] }} {{ $personIndex }}
                </h3>
                <table>
                    @foreach (array_chunk($schema['personFields'], 2) as $row)
                        <tr>
                            @foreach ($row as $field)
                                <td class="label">
                                    {{ $schema['personFieldLabels'][$field] }}
                                    @if (in_array($field, $schema['requiredPersonFields'], true))*@endif
                                </td>
                                <td class="answer"></td>
                            @endforeach
                            @if (count($row) === 1)
                                <td></td><td></td>
                            @endif
                        </tr>
                    @endforeach
                </table>
            @endfor
            <p class="note">Attach an additional sheet if there are more applicants, directors or administrators.</p>
        @endif
    @endforeach

    @if ($schema['documentUploads'] !== [])
        <h2>{{ $schema['accountLabel'] }} document requirements</h2>
        <ol>
            @foreach ($schema['documentUploads'] as $document)
                <li>{{ $document['label'] }}</li>
            @endforeach
        </ol>
    @elseif ($schema['type'] === 'individual')
        <h2>Please note</h2>
        <ul class="note">
            <li>Kindly attach two recent passport photographs, a copy of identification card (National ID, Drivers' License, Int'l Passport or Voters Card), and a current copy of utility bill.</li>
            <li>Clients can either choose to be settled directly by CSCS or paid by Heritage Capital Markets Limited after a transaction is consummated. Clients who choose to be settled directly should indicate by filling a direct settlement mandate form and submit it to us for processing.</li>
        </ul>
    @else
        <h2>Supporting documents (where applicable)</h2>
        <p>[ ] Passport photograph &nbsp;&nbsp; [ ] Means of identification &nbsp;&nbsp; [ ] Recent utility bill</p>
        <p>[ ] Birth certificate (minor account) &nbsp;&nbsp; [ ] Signature / mandate</p>
    @endif

    <div class="declaration">
        <strong>Declarations and acknowledgements</strong>
        @foreach ($schema['legalDisclosure'] as $section)
            @if (isset($section['acknowledgement']))
                <p>[ ] * {{ $section['acknowledgement'] }}</p>
            @endif
        @endforeach
        @if ($schema['type'] === 'joint')
            @for ($signatory = 1; $signatory <= 2; $signatory++)
                <p><strong>Joint Account Holder {{ $signatory }}</strong></p>
                <p>Name *: <span class="line"></span> &nbsp; Signature *: <span class="line"></span> &nbsp; Date *: <span class="line"></span></p>
            @endfor
        @else
            <p>Applicant / authorized signatory: <span class="line"></span> &nbsp; Date: <span class="line"></span></p>
        @endif
        @if (in_array($schema['type'], ['individual', 'joint'], true))
            <p><strong>Witness (required)</strong></p>
            <p>Name *: <span class="line"></span> &nbsp; Signature *: <span class="line"></span> &nbsp; Date *: <span class="line"></span></p>
        @endif
    </div>

    @if ($schema['type'] === 'joint')
        <div class="declaration">
            <strong>Official Use Only</strong>
            <p><strong>For HCML use only:</strong> Account Officer confirmation and Internal Control details are completed by Heritage Capital Markets.</p>
            <p><strong>Account Officer</strong></p>
            <p>I confirm that all documents submitted by the client for the purpose of opening both CSCS and HCML In-House accounts have been duly sighted and confirmed by me.</p>
            <table>
                <tr>
                    <td class="label">Name</td><td class="answer"></td>
                    <td class="label">Signature</td><td class="answer"></td>
                </tr>
                <tr>
                    <td class="label">Date</td><td class="answer"></td>
                    <td class="label">Internal Control</td><td class="answer"></td>
                </tr>
            </table>
        </div>
    @endif

    <p class="footer">For additional entries or to submit this application, complete the online form at the Heritage Capital Markets website.</p>
</body>
</html>
