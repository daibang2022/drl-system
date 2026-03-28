@php
    $crit = $fItem->criteria;
    $it = $assessments[$crit->id] ?? null;

    if ($it) {
        $status = $it->status; // submitted, reviewed, approved...

        // 1. Chi Doan Score Logic
        // Status 'submitted' => Chi Doan hasn't approved yet.
        // We assume 0 is the default "ungraded" value if status is still 'submitted'.
        if ($status === 'submitted' && ($it->chi_doan_score === null || $it->chi_doan_score == 0)) {
            $cdScore = $it->self_score;
        } else {
            $cdScore = $it->chi_doan_score;
        }

        $selfScore = $it->self_score;
        $lcScore = $it->lien_chi_score;
        $dtScore = $it->doan_truong_score;
        $evidence = $it->evidence_file;
        $note = $it->note;
        $itemId = $it->id;
    } else {
        // ... (unchanged)
        $cdScore = 0;
        $selfScore = 0;
        $lcScore = null;
        $dtScore = null;
        $evidence = null;
        $note = null;
        $itemId = null;
    }
@endphp

<tr>
    <td style="padding:10px;border-bottom:1px solid #f3f4f6">
        <div style="font-weight:600">{{ $crit->name ?? 'Tiêu chí #' . $fItem->criteria_id }}</div>
        @if(!empty($crit->code))
            <div style="font-size:12px;color:#6b7280;margin-top:2px">Mã: {{ $crit->code }}</div>
        @endif
    </td>
    <td style="padding:10px;border-bottom:1px solid #f3f4f6;text-align:center">
        {{ $fItem->max_points }}
        <input type="hidden" class="max-point" value="{{ $fItem->max_points ?? 0 }}">
    </td>
    <td style="padding:10px;border-bottom:1px solid #f3f4f6;text-align:center;font-weight:700;color:#6b7280">
        {{ $selfScore }}
    </td>
    <td style="padding:10px;border-bottom:1px solid #f3f4f6;text-align:center">
        @if($canApproveHere && $itemId)
            <input type="number" step="0.1" name="items[{{ $itemId }}][chi_doan_score]" value="{{ $cdScore }}"
                class="cd-score-input" max="{{ $fItem->max_points }}"
                style="width:60px;padding:4px;text-align:center;border:1px solid #d1d5db;border-radius:4px;font-weight:700">
        @else
            <span style="font-weight:700;color:#166534">
                {{ $it ? ($it->chi_doan_score ?? '-') : '-' }}
            </span>
        @endif
    </td>
    <td style="padding:10px;border-bottom:1px solid #f3f4f6;text-align:center;font-weight:700;color:#1d4ed8">
        {{ $lcScore ?? '-' }}
    </td>
    <td style="padding:10px;border-bottom:1px solid #f3f4f6;text-align:center;font-weight:700;color:#166534">
        {{ $dtScore ?? '-' }}
    </td>
    <td style="padding:10px;border-bottom:1px solid #f3f4f6">
        @if($evidence)
            <a href="{{ route('evidence.file', ['filename' => str_replace('evidence/', '', $evidence)]) }}" target="_blank"
                style="color:#2563eb;text-decoration:underline">
                Xem minh chứng
            </a>
        @endif
        @if($note)
            <div style="margin-top:4px;font-style:italic;color:#4b5563">
                "{{ $note }}"
            </div>
        @endif
    </td>
</tr>