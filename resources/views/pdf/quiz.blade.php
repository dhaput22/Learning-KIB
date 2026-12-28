@php use App\Enums\QuestionType; @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $quiz->title }}</title>
    <style>
        @page { margin: 18mm 18mm 20mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5pt; line-height: 1.45; color: #1e1f3d; }
        .header { border-bottom: 2px solid #3e4095; padding-bottom: 8px; margin-bottom: 12px; }
        .header td { vertical-align: middle; }
        .brand { font-size: 9pt; color: #3e4095; font-weight: bold; }
        h1 { font-size: 15pt; margin: 0; }
        .meta { color: #5b5d7a; font-size: 9pt; margin: 0 0 12px; }
        .student { width: 100%; margin-bottom: 14px; font-size: 10pt; }
        .question { margin-bottom: 14px; page-break-inside: avoid; }
        .number { width: 24px; font-weight: bold; vertical-align: top; }
        .prompt { font-weight: bold; }
        .choice { margin: 3px 0 0; }
        .note { color: #5b5d7a; font-size: 9pt; font-style: italic; }
        .line { border-bottom: 1px solid #9a9bb5; height: 20px; width: 60%; }
        .match { width: 100%; margin-top: 4px; }
        .match td { width: 50%; padding: 2px 0; vertical-align: top; }
        .answer { margin-top: 6px; padding: 6px 10px; background: #eef0fb; border-left: 3px solid #3e4095; }
        .answer p { margin: 0; }
        .answer .explain { margin-top: 4px; }
    </style>
</head>
<body>
    <table class="header" width="100%">
        <tr>
            <td width="52"><img src="{{ public_path('images/kib-logo.png') }}" height="40" alt=""></td>
            <td>
                <div class="brand">KIB English{{ $withKey ? ' · Kunci Jawaban & Pembahasan' : ' · Lembar Soal' }}</div>
                <h1>{{ $quiz->title }}</h1>
            </td>
        </tr>
    </table>

    <p class="meta">
        {{ $questions->count() }} soal · Nilai lulus {{ $quiz->passing_score }}@if ($quiz->time_limit) · Waktu {{ $quiz->time_limit }} menit @endif
    </p>

    @unless ($withKey)
        <table class="student">
            <tr>
                <td width="60%">Nama: ______________________________</td>
                <td>Tanggal: ________________</td>
            </tr>
        </table>
    @endunless

    @foreach ($questions as $q)
        <table class="question" width="100%">
            <tr>
                <td class="number">{{ $loop->iteration }}.</td>
                <td>
                    <div class="prompt">{!! nl2br(e($q['prompt'])) !!}</div>

                    @if ($q['type'] === QuestionType::Listening)
                        <div class="note">Dengarkan audionya di aplikasi KIB English.</div>
                    @endif

                    @switch($q['type'])
                        @case(QuestionType::MultipleChoice)
                        @case(QuestionType::Listening)
                            @foreach ($q['options']['choices'] ?? [] as $choice)
                                <div class="choice">{{ chr(65 + $loop->index) }}. {{ $choice }}</div>
                            @endforeach
                            @break
                        @case(QuestionType::TrueFalse)
                            <div class="choice">( &nbsp; ) Benar &nbsp;&nbsp;&nbsp; ( &nbsp; ) Salah</div>
                            @break
                        @case(QuestionType::FillBlank)
                            @unless ($withKey)
                                <div class="line"></div>
                            @endunless
                            @break
                        @case(QuestionType::Matching)
                            <table class="match">
                                @foreach ($q['options']['left'] ?? [] as $left)
                                    <tr>
                                        <td>{{ $loop->iteration }}) {{ $left }} &nbsp; ____</td>
                                        <td>{{ chr(97 + $loop->index) }}) {{ $q['options']['right'][$loop->index] ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </table>
                            @break
                    @endswitch

                    @if ($withKey)
                        <div class="answer">
                            <p><strong>Jawaban:</strong> {{ $q['answer'] }}</p>
                            @if (filled($q['explanation']))
                                <p class="explain"><strong>Pembahasan:</strong> {!! nl2br(e($q['explanation'])) !!}</p>
                            @endif
                        </div>
                    @endif
                </td>
            </tr>
        </table>
    @endforeach
</body>
</html>
