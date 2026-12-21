{{-- Print page and PDF of one class's exam routine. Same navy/gold sheet as the All Classes routine
     (partials/_all_class_css), with the palette as literals because DomPDF has no var() support. --}}
@php
    $itemClass = \App\Models\classManage::find($routine->assignClass);
    $itemDepartment = \App\Models\Department::find($routine->assignDepartment);
    $itemSession = \App\Models\sessionManage::find($routine->assignSession);
    $attachment = $routine->attachment ?? '';
    $school = \App\Models\ServerConfig::query()->latest('id')->first();

    // One row per date and time; subjects sat together (e.g. the two religions) share the row.
    $rows = ($entries ?? collect())
        ->sortBy(fn ($e) => $e->exam_date.' '.$e->start_time)
        ->groupBy(fn ($e) => $e->exam_date.'|'.$e->start_time.'|'.$e->end_time)
        ->map(fn ($group) => (object) [
            'date' => $group->first()->exam_date ? \Carbon\Carbon::parse($group->first()->exam_date) : null,
            'start' => $group->first()->start_time, 'end' => $group->first()->end_time,
            'subjects' => $group->map(fn ($e) => $e->subject_name ?: ($e->subject_id ?: '-'))->unique()->implode(' / '),
        ])->values();

    // Up to 15 rows fit an A4 page at full size; longer routines are scaled down to stay on one page.
    $s = max(0.6, min(1, 15 / max(1, $rows->count())));
    $sizes = ['font' => 13, 'head_font' => 13.5, 'sub_font' => 11, 'cell_pad_y' => 7, 'cell_pad_x' => 12, 'head_pad' => 8, 'school_font' => 24,
        'addr_font' => 12, 'title_font' => 15, 'note_font' => 11, 'sign_font' => 11.5, 'gap' => 14, 'sign_gap' => 48];
    $sheetFit = array_map(fn ($v) => round($v * $s, 2), $sizes);
    $time = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('h:i A') : '';
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $routine->title ?: 'Exam Routine' }}{{ $itemClass ? ' - '.$itemClass->className : '' }}</title>
    <style>@page{size:A4 portrait;margin:10mm}body{margin:0;font-family:DejaVu Sans,Arial,Helvetica,sans-serif}</style>
    @include('frontend.academic.partials._all_class_css', ['isPdf' => true, 'orientation' => 'portrait', 'fit' => $sheetFit])
    <style>
        table.p-meta{width:100%;border-collapse:collapse;margin-bottom:{{ $sheetFit['gap'] }}px;font-size:{{ $sheetFit['font'] }}px}
        table.p-meta td{width:33.33%;padding:{{ $sheetFit['cell_pad_y'] }}px;border:1px solid #D9D2C0;background:#FAF8F2;text-align:center;color:#5C564A}
        table.p-meta b{color:#12263D}
        table.routine tbody td.subject-cell{text-align:left;font-weight:700;color:#12263D}
        table.routine thead th.subject-cell{text-align:left;padding-left:{{ $sheetFit['cell_pad_x'] }}px}
        table.routine tbody td.date-cell .day{font-weight:400}
        .attachment{width:100%}
    </style>
</head>
<body>
<div class="acr-page acr-sheet">
    <div class="p-header">
        @if(!empty($school?->instituteName))<div class="p-school">{{ $school->instituteName }}</div>@endif
        @if(!empty($school?->address))<div class="p-addr">{{ $school->address }}</div>@endif
        <div class="p-examtitle">{{ $routine->title ?: 'Exam Routine' }}</div>
    </div>
    <table class="p-meta"><tr>
        <td>Class: <b>{{ $itemClass->className ?? '-' }}</b></td>
        <td>Session: <b>{{ $itemSession->session ?? '-' }}</b></td>
        <td>Group: <b>{{ $itemDepartment->departmentName ?? 'All' }}</b></td>
    </tr></table>

    @if($rows->isNotEmpty())
        <table class="routine">
            <thead>
                <tr class="grp">
                    <th style="width:22%">Date</th>
                    <th style="width:26%">Time</th>
                    <th class="subject-cell">Subject</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    <tr>
                        <td class="date-cell">{{ $row->date ? $row->date->format('j M Y') : '-' }}@if($row->date)<span class="day">{{ $row->date->format('l') }}</span>@endif</td>
                        <td>{{ $row->start && $row->end ? $time($row->start).' - '.$time($row->end) : ($time($row->start) ?: '-') }}</td>
                        <td class="subject-cell">{{ $row->subjects }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="p-footer">
            <b>Notice:</b>
            <ul>
                <li>Students must be present at the exam hall 15 minutes before the exam starts.</li>
                <li>Mobile phones, smart watches, or any other electronic device are not allowed.</li>
            </ul>
        </div>
        <table class="p-sign"><tr>
            <td><div class="line"></div>Class Teacher</td>
            <td><div class="line"></div>Exam Controller</td>
            <td><div class="line"></div>Head Teacher</td>
        </tr></table>
    @elseif($attachment && file_exists(public_path('upload/image/cultivation/examRoutine/'.$attachment)))
        @if(strtolower(pathinfo($attachment, PATHINFO_EXTENSION)) === 'pdf')
            <p>PDF attachment will be downloaded when using the Download action.</p>
        @else
            <img src="{{ url('/public/upload/image/cultivation/examRoutine/'.rawurlencode($attachment)) }}" class="attachment" alt="Exam Routine">
        @endif
    @else
        <p style="padding:30px;border:1px dashed #D9D2C0">No preview available. Please use the Download button to get the attached file.</p>
    @endif
</div>
@if(!empty($printMode))
<script>
    window.addEventListener('load', function(){
        setTimeout(function(){ window.print(); }, 400);
    });
</script>
@endif
</body>
</html>
