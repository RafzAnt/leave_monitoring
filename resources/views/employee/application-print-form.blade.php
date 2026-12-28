{{--
    CS Form No. 6 (Revised 2020) Application for Leave, copied from
    DTI_CS-Form-No.-6-Revised-2020-Application-for-Leave-Fillable_blank-1.xlsx.
    The sheet grid uses the workbook's column widths and row heights (in points),
    so "grid-area" values below are the Excel rows / columns (A = 1 ... I = 9).
    Filled-in values sit where the workbook's text boxes are.
--}}
@php
    $nameParts = $user->leaveFormNameParts();
    $signatories = config('leave_form.signatories');

    $leaveTypeOptions = [
        ['row' => 11, 'label' => 'Vacation Leave', 'citation' => ' (Sec. 51, Rule XVI, Omnibus Rules Implementing E.O. No. 292)', 'types' => ['Vacation Leave']],
        ['row' => 13, 'label' => 'Mandatory/Forced Leave', 'citation' => '(Sec. 25, Rule XVI, Omnibus Rules Implementing E.O. No. 292)', 'types' => ['Mandatory/Forced Leave', 'Mandatory Leave']],
        ['row' => 15, 'label' => 'Sick Leave ', 'citation' => ' (Sec. 43, Rule XVI, Omnibus Rules Implementing E.O. No. 292)', 'types' => ['Sick Leave']],
        ['row' => 17, 'label' => 'Maternity Leave ', 'citation' => '(R.A. No. 11210 / IRR issued by CSC, DOLE and SSS)', 'types' => ['Maternity Leave']],
        ['row' => 19, 'label' => 'Paternity Leave ', 'citation' => '(R.A. No. 8187 / CSC MC No. 71, s. 1998, as amended)', 'types' => ['Paternity Leave']],
        ['row' => 21, 'label' => 'Special Privilege Leave', 'citation' => ' (Sec. 21, Rule XVI, Omnibus Rules Implementing E.O. No. 292)', 'types' => ['Special Privilege Leave']],
        ['row' => 23, 'label' => 'Solo Parent Leave', 'citation' => ' (RA No. 8972 / CSC MC No. 8, s. 2004)', 'types' => ['Solo Parent Leave']],
        ['row' => 25, 'label' => 'Study Leave ', 'citation' => '(Sec. 68, Rule XVI, Omnibus Rules Implementing E.O. No. 292)', 'types' => ['Study Leave']],
        ['row' => 27, 'label' => '10-Day VAWC Leave ', 'citation' => '(RA No. 9262 / CSC MC No. 15, s. 2005)', 'types' => ['10-Day VAWC Leave']],
        ['row' => 29, 'label' => 'Rehabilitation Privilege ', 'citation' => '(Sec. 55, Rule XVI, Omnibus Rules Implementing E.O. No. 292)', 'types' => ['Rehabilitation Privilege Leave', 'Rehabilitation Privilege']],
        ['row' => 31, 'label' => 'Special Leave Benefits for Women ', 'citation' => '(RA No. 9710 / CSC MC No. 25, s. 2010)', 'types' => ['Special Leave Benefits for Women']],
        ['row' => 33, 'label' => 'Special Emergency (Calamity) Leave ', 'citation' => '(CSC MC No. 2, s. 2012, as amended)', 'types' => ['Special Emergency (Calamity) Leave']],
        ['row' => 35, 'label' => 'Adoption Leave', 'citation' => ' (R.A. No. 8552)', 'types' => ['Adoption Leave']],
    ];
    $isListedLeaveType = collect($leaveTypeOptions)->contains(fn (array $option): bool => in_array($application->leave_type, $option['types'], true));
    $othersLeaveText = match (true) {
        $isListedLeaveType => '',
        $application->leave_type === 'Other Leave' => $application->leave_detail ? '' : $application->reason,
        default => $application->leave_type,
    };

    $leaveDetailOptions = [
        ['row' => 13, 'label' => 'Within the Philippines __________________________', 'detail' => 'Within the Philippines'],
        ['row' => 15, 'label' => 'Abroad (Specify) _____________________________', 'detail' => 'Abroad (specify)'],
        ['row' => 19, 'label' => 'In Hospital (Specify Illness) _____________________', 'detail' => 'In hospital (specify illness)'],
        ['row' => 21, 'label' => 'Out Patient (Specify Illness)  ____________________', 'detail' => 'Out patient (specify illness)'],
        ['row' => 33, 'label' => "Completion of Master's Degree", 'detail' => "Completion of Master's Degree"],
        ['row' => 35, 'label' => 'BAR/Board Examination Review', 'detail' => 'BAR/Board Exam Review'],
        ['row' => 39, 'label' => 'Monetization of Leave Credits', 'detail' => 'Monetization of Leave Credits'],
        ['row' => 41, 'label' => 'Terminal Leave ', 'detail' => 'Terminal Leave'],
    ];

    /** Text box (left, top, width in points) that holds the specification written for each leave detail. */
    $specificationBoxes = [
        'Within the Philippines' => [449.1, 258.2, 140.6],
        'Abroad (specify)' => [429.8, 276.75, 160.0],
        'In hospital (specify illness)' => [472.2, 313.85, 116.3],
        'Out patient (specify illness)' => [474.8, 333.6, 113.7],
        'Specify illness' => [409.1, 389.25, 176.9],
    ];
    $leaveCredits = $application->leaveCreditsCertification($user);
    $leaveCreditRows = ['earned' => 'Total Earned', 'less' => 'Less this application', 'balance' => 'Balance'];

    $specificationBox = $application->leave_detail_specification
        ? ($specificationBoxes[$application->leave_detail] ?? null)
        : null;

    /**
     * Shrink a filled-in value so it stays inside its text box, wrapping only when it is very long.
     */
    $fitText = static function (?string $text, float $availableWidth, float $preferredSize = 11.0): string {
        $characterCount = mb_strlen(trim((string) $text));
        if ($characterCount === 0) {
            return '';
        }

        $widthPerPoint = $characterCount * 0.56;
        $fontSize = max(7.0, min($preferredSize, $availableWidth / $widthPerPoint));
        $style = 'font-size:'.round($fontSize, 1).'pt;';

        return $widthPerPoint * $fontSize > $availableWidth ? $style.'white-space:normal;line-height:1.05;' : $style;
    };
@endphp
<article class="leave-print-form" id="leave-form-{{ $application->id }}">
    <section class="csf6-page">
        <div class="csf6-sheet">
            {{-- Header (rows 1-3) --}}
            <div class="csf6-cell csf6-calibri is-top is-bold is-italic csf6-form-number" style="grid-area:1/1/2/9"><span>Civil Service Form No. 6<br>Revised 2020</span></div>
            <img class="csf6-logo" src="{{ asset('images/leave-form/dti-bagong-pilipinas-logo.png') }}" alt="DTI Philippines and Bagong Pilipinas logos">
            <div class="csf6-cell is-top is-center is-bold csf6-agency" style="grid-area:2/1/3/10"><span>Republic of the Philippines<br><i>DEPARTMENT OF TRADE AND INDUSTRY<br>361 Sen. Gil Puyat Avenue, Brgy. Bel-air, Makati City 1200</i></span></div>
            <div class="csf6-stamp">Stamp of Date of Receipt</div>
            <div class="csf6-cell is-middle is-center csf6-title" style="grid-area:3/1/4/10">APPLICATION FOR LEAVE</div>

            {{-- Borders --}}
            <div class="csf6-frame" style="grid-area:4/1/66/10"></div>
            <div class="csf6-line-bottom" style="grid-area:5/1/6/10"></div>
            <div class="csf6-band" style="grid-area:8/1/9/10"></div>
            <div class="csf6-line-right" style="grid-area:9/6/50/7"></div>
            <div class="csf6-line-bottom" style="grid-area:42/1/43/10"></div>
            <div class="csf6-line-bottom" style="grid-area:48/9/49/10"></div>
            <div class="csf6-band" style="grid-area:50/1/51/10"></div>
            <div class="csf6-line-right" style="grid-area:51/6/61/7"></div>
            <div class="csf6-line-top" style="grid-area:60/3/61/6"></div>
            <div class="csf6-line-top is-double" style="grid-area:61/1/62/10"></div>

            {{-- 1-5. Applicant --}}
            <div class="csf6-cell" style="grid-area:4/1/5/5">1.   OFFICE/DEPARTMENT</div>
            <div class="csf6-cell" style="grid-area:4/5/5/10">2.  NAME :            (Last)                               (First)                         (Middle)</div>
            <div class="csf6-cell" style="grid-area:6/1/7/5">3.   DATE OF FILING  ______________                         </div>
            <div class="csf6-cell" style="grid-area:6/5/7/10">4.   POSITION  _____________________________     5.  SALARY  _______________</div>

            {{-- 6. Details of application --}}
            <div class="csf6-cell is-middle is-center csf6-section-title" style="grid-area:8/2/9/10">6.  DETAILS OF APPLICATION</div>
            <div class="csf6-cell" style="grid-area:9/1/10/6">6.A  TYPE OF LEAVE TO BE AVAILED OF</div>
            <div class="csf6-cell" style="grid-area:9/7/10/10">6.B  DETAILS OF LEAVE </div>

            @foreach ($leaveTypeOptions as $option)
                <div class="csf6-option" style="grid-area:{{ $option['row'] }}/1/{{ $option['row'] + 1 }}/7"><span @class(['csf6-checkbox', 'is-checked' => in_array($application->leave_type, $option['types'], true)]) data-form-option="{{ trim($option['label']) }}"></span><span class="csf6-option-label">{{ $option['label'] }}<span class="csf6-citation">{{ $option['citation'] }}</span></span></div>
            @endforeach
            <div class="csf6-cell is-italic" style="grid-area:39/2/40/6">Others: </div>
            <div class="csf6-cell is-italic" style="grid-area:41/2/42/6">_____________________________________</div>

            <div class="csf6-cell is-italic" style="grid-area:11/8/12/10">In case of Vacation/Special Privilege Leave:</div>
            <div class="csf6-cell is-italic" style="grid-area:17/8/18/10">In case of Sick Leave:</div>
            <div class="csf6-cell" style="grid-area:23/8/24/10">_____________________________________________</div>
            <div class="csf6-cell is-italic" style="grid-area:25/8/26/10">In case of Special Leave Benefits for Women:</div>
            <div class="csf6-cell" style="grid-area:27/8/28/10">(Specify Illness) ________________________________</div>
            <div class="csf6-cell" style="grid-area:29/8/30/10">_____________________________________________</div>
            <div class="csf6-cell is-italic" style="grid-area:31/8/32/10">In case of Study Leave:</div>
            <div class="csf6-cell is-italic" style="grid-area:37/8/38/10">Other purpose:</div>
            @foreach ($leaveDetailOptions as $option)
                <div class="csf6-option is-right" style="grid-area:{{ $option['row'] }}/7/{{ $option['row'] + 1 }}/10"><span @class(['csf6-checkbox', 'is-checked' => $application->leave_detail === $option['detail']]) data-form-option="{{ $option['detail'] }}"></span><span class="csf6-option-label">{{ $option['label'] }}</span></div>
            @endforeach

            <div class="csf6-cell" style="grid-area:43/1/44/6">6.C  NUMBER OF WORKING DAYS APPLIED FOR</div>
            <div class="csf6-cell is-indent-1" style="grid-area:45/2/46/6">________________________________________</div>
            <div class="csf6-cell" style="grid-area:47/3/48/6">INCLUSIVE DATES</div>
            <div class="csf6-cell is-indent-1" style="grid-area:48/2/49/6">________________________________________</div>

            <div class="csf6-cell" style="grid-area:43/7/44/10">6.D  COMMUTATION </div>
            <div class="csf6-option is-right" style="grid-area:45/7/46/10"><span class="csf6-checkbox"></span><span class="csf6-option-label">Not Requested</span></div>
            <div class="csf6-option is-right" style="grid-area:47/7/48/10"><span class="csf6-checkbox"></span><span class="csf6-option-label">Requested</span></div>
            <div class="csf6-cell is-top is-center" style="grid-area:49/7/50/10">(Signature of Applicant)</div>

            {{-- 7. Details of action on application --}}
            <div class="csf6-cell is-middle is-center csf6-section-title" style="grid-area:50/2/51/10">7.  DETAILS OF ACTION ON APPLICATION</div>
            <div class="csf6-cell" style="grid-area:51/1/52/6">7.A  CERTIFICATION OF LEAVE CREDITS</div>
            <div class="csf6-cell is-indent-6" style="grid-area:53/3/54/6">As of _______________________</div>
            <table class="csf6-credits" style="grid-area:55/3/59/6">
                <tr><td></td><td>Vacation Leave</td><td>Sick Leave</td></tr>
                @foreach ($leaveCreditRows as $creditKey => $creditLabel)
                    <tr><td><i>{{ $creditLabel }}</i></td><td class="csf6-credit-value" data-leave-credit="vacation-{{ $creditKey }}">{{ number_format($leaveCredits['vacation'][$creditKey], 2) }}</td><td class="csf6-credit-value" data-leave-credit="sick-{{ $creditKey }}">{{ number_format($leaveCredits['sick'][$creditKey], 2) }}</td></tr>
                @endforeach
            </table>
            <div class="csf6-cell is-top is-center" style="grid-area:60/3/61/6">(Authorized Officer)</div>

            <div class="csf6-cell" style="grid-area:51/7/52/10">7.B  RECOMMENDATION</div>
            <div class="csf6-option is-right" style="grid-area:53/7/54/10"><span class="csf6-checkbox"></span><span class="csf6-option-label">For approval</span></div>
            <div class="csf6-option is-right" style="grid-area:55/7/56/10"><span class="csf6-checkbox"></span><span class="csf6-option-label">For disapproval due to ________________________</span></div>
            <div class="csf6-cell" style="grid-area:56/9/57/10">___________________________________________</div>
            <div class="csf6-cell" style="grid-area:57/9/58/10">___________________________________________</div>
            <div class="csf6-cell" style="grid-area:58/9/59/10">___________________________________________</div>
            <div class="csf6-cell" style="grid-area:59/9/60/10">___________________________________________</div>
            <div class="csf6-cell is-top is-center" style="grid-area:60/7/61/10">(Authorized Officer)</div>

            <div class="csf6-cell" style="grid-area:61/1/62/7">7.C  APPROVED FOR:</div>
            <div class="csf6-cell" style="grid-area:62/3/63/7">_______ days with pay</div>
            <div class="csf6-cell" style="grid-area:63/3/64/7">_______ days without pay</div>
            <div class="csf6-cell" style="grid-area:64/3/65/7">_______ others (Specify)</div>
            <div class="csf6-cell" style="grid-area:61/7/62/10">7.D   DISAPPROVED DUE TO:</div>
            <div class="csf6-cell csf6-size-11" style="grid-area:62/9/63/10">_______________________________________</div>
            <div class="csf6-cell" style="grid-area:63/9/64/10">___________________________________________</div>
            <div class="csf6-cell" style="grid-area:64/9/65/10">___________________________________________</div>
            <div class="csf6-cell is-middle is-center is-bold is-wrap" style="grid-area:65/1/66/10"><span><br><br><br>_________________________________<br>(Authorized Official)</span></div>

            {{-- Filled-in values --}}
            <div class="csf6-value is-middle is-center" style="left:21.65pt;top:141.05pt;width:166.1pt;height:21.2pt;{{ $fitText($user->office ?: 'DTI - Bohol Provincial Office', 151.7) }}">{{ $user->office ?: 'DTI - Bohol Provincial Office' }}</div>
            <div class="csf6-value is-middle is-center is-flush" style="left:250.2pt;top:142.25pt;width:110pt;height:17.5pt;{{ $fitText($nameParts['last'], 110) }}">{{ mb_strtoupper($nameParts['last']) }}</div>
            <div class="csf6-value is-middle is-center is-flush" style="left:362.2pt;top:142.25pt;width:110pt;height:17.5pt;{{ $fitText($nameParts['first'], 110) }}">{{ mb_strtoupper($nameParts['first']) }}</div>
            <div class="csf6-value is-middle is-center is-flush" style="left:473.7pt;top:142.25pt;width:88pt;height:17.5pt;{{ $fitText($nameParts['middle'], 88) }}">{{ mb_strtoupper($nameParts['middle']) }}</div>
            <div class="csf6-value is-top" style="left:98.25pt;top:167.75pt;width:106.4pt;height:15.6pt;">{{ $application->created_at->format('F j, Y') }}</div>
            <div class="csf6-value is-top is-center" style="left:273.65pt;top:166.55pt;width:166.75pt;height:15.6pt;{{ $fitText($user->position, 152.35) }}">{{ $user->position }}</div>
            @if ($specificationBox)
                <div class="csf6-value is-top" style="left:{{ $specificationBox[0] }}pt;top:{{ $specificationBox[1] }}pt;width:{{ $specificationBox[2] }}pt;height:15.7pt;{{ $fitText($application->leave_detail_specification, $specificationBox[2] - 14.4) }}">{{ $application->leave_detail_specification }}</div>
            @endif
            @if ($othersLeaveText !== '')
                <div class="csf6-value is-top" style="left:12.25pt;top:520.85pt;width:206.4pt;height:15.65pt;{{ $fitText($othersLeaveText, 192) }}">{{ $othersLeaveText }}</div>
            @endif
            <div class="csf6-value is-top" style="left:21.65pt;top:564.6pt;width:222pt;height:15.85pt;">{{ $application->workingDaysInWords() }}</div>
            <div class="csf6-value is-top" style="left:23.25pt;top:601.5pt;width:222pt;height:15.6pt;{{ $fitText($application->inclusiveDatesLabel(), 207.6) }}">{{ $application->inclusiveDatesLabel() }}</div>
            <div class="csf6-value is-top is-center" style="left:88.1pt;top:680pt;width:142.3pt;height:15.6pt;">{{ $leaveCredits['as_of']->format('F j, Y') }}</div>
            <div class="csf6-value is-middle is-center" style="left:43.65pt;top:775.55pt;width:236pt;height:16.8pt;{{ $fitText($signatories['leave_credits_certifier'], 221.6) }}">{{ $signatories['leave_credits_certifier'] }}</div>
            <div class="csf6-value is-middle is-center" style="left:351.6pt;top:773.95pt;width:235.6pt;height:16.9pt;{{ $fitText($signatories['recommending_officer'], 221.2) }}">{{ $signatories['recommending_officer'] }}</div>
            <div class="csf6-value is-middle is-center" style="left:177.15pt;top:915.45pt;width:235.75pt;height:16.9pt;{{ $fitText($signatories['approving_official'], 221.35) }}">{{ $signatories['approving_official'] }}</div>
        </div>
    </section>

    <section class="csf6-page csf6-instructions-page">
        <img class="csf6-instructions" src="{{ asset('images/leave-form/cs-form-6-instructions.svg') }}" alt="CS Form No. 6 instructions and requirements">
    </section>
</article>
