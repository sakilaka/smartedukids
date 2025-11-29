<!DOCTYPE html>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Marksheet</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css"
        integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
        <style type="text/css">
            body {
                position: relative;
                width: 100%;
                height: 100%;
                font-size: 18px;
            }

            .marksheet-body img {
                height: auto;
                width: 100%;
                display: block;
            }

            .exam_name {
                position: absolute;
                top: 114px;
                left: 10px;
                font-size: 20px;
                font-weight: bold;
                width: 98%;
                text-align: center;
            }

            .profile {
                position: absolute;
                top: 30px;
                right: 30.2px;
            }

            .profile img {
                height: 90px;
                width: 90px;
            }

            .marksheet-body .student_info {
                position: absolute;
                left: 167px;
                top: 145px;
                width: 84%;
                font-size: 15px;
            }

            .marksheet-body .student_info td {
                height: 25px;
            }

            .marksheet-body .student_info td.left {
                width: 43%;
            }

            .marksheet-body .student_info td.center {
                width: 21.5%;
            }

             .marksheet-body .marks_info {
                position: absolute;
                left: 65px;
                top: 398px;
                width: 86.5%;
            }

            .marksheet-body .fourth_marks_info {
                position: absolute;
                left: 77px;
                bottom: 424px;
                width: 85.5%;
            }

            .marksheet-body .marks_info td,
            .marksheet-body .fourth_marks_info td {
                height: 26.2px;
                font-size: 14px;
            }

            .marksheet-body .merit_info {
                position: absolute;
                left: 150px;
                bottom: 355px;
                width: 77%;
            }

            .marksheet-body .merit_info td {
                font-size: 13px;
                text-align: center;
                font-weight: bold
            }

            .marksheet-body .published_date {
                position: absolute;
                left: 110px;
                bottom: 37px;
                font-size: 14px;
                font-weight: bold;
            }

            @page {
                size: A4;
                margin: 10px;
            }
        </style>

</head>

<body>

    @foreach ($result->details as $key => $detail)
        <div class="marksheet-body">
            <img src="{{ $detail->result->institution->primary_term_marksheet ?? '' }}" alt="">
            <div class="exam_name">
                {{ $detail->result->exam->name ?? '' }}
            </div>
            <div class="profile">
                @php
                    $path = "{$storage_url}/{$detail->student->profile->profile}";
                    $headers = @get_headers($path);
                    $fileExists = $headers && strpos($headers[0], '200') !== false;
                @endphp
                <img src="{{ $fileExists ? $path : public_path('images/user.png') }}" alt="">
            </div>

            {{-- student info --}}
            @if (!empty($detail->student))
                <table class="student_info">
                    <tr>
                        <td class="left">{{ $detail->student->name_en ?? '' }}</td>
                    </tr>
                    <tr>
                        <td>{{ $detail->student->fathers_name_en ?? '' }}</td>
                    </tr>
                    <tr>
                        <td>{{ $detail->student->mothers_name_en ?? '' }}</td>
                        {{-- <td>{{ $detail->result->academic_session->name ?? '' }}</td> --}}
                    </tr>
                    <tr>
                        <td>{{ $detail->result->shift->name ?? '' }}</td>
                    </tr>
                    <tr>
                        <td class="center">{{ $detail->result->academic_class->name ?? '' }}</td>
                    </tr>
                    <tr>
                        <td>{{ $detail->result->section->name ?? '' }}</td>
                    </tr>
                    <tr>
                        <td>{{ $detail->student->roll_number ?? '' }}</td>
                    </tr>
                    <tr>
                        <td>{{ $detail->student->software_id ?? '' }}</td>
                    </tr>
                </table>
            @endif

         {{-- subject marks --}}
        @php
            $totalCt = 0;
            $totalCq = 0;
            $totalMcq = 0;
            $totalObtained = 0;
            $totalHighest = 0;
            $examTotalMark = 0;
        @endphp
        @if (!empty($detail->except_fourth_marks))


            <table class="marks_info">
                <tbody style="text-align:center">
                    @foreach ($detail->except_fourth_marks as $key => $mark)
                    @php
                        $examMark = $examMarks[$mark->subject_id] ?? 0;
                    @endphp
                        @php
                            $totalCt += $mark->ct_mark;
                            $totalCq += $mark->cq_mark;
                            $totalMcq += $mark->mcq_mark;
                            $totalObtained += $mark->obtained_mark;
                            $totalHighest += $highest_marks[$mark->subject_id] ?? 0;
                            $examTotalMark += $examMarks[$mark->subject_id] ?? 0;
                        @endphp

                        @if ($mark->fourth_subject == 1)
                            @php continue; @endphp
                        @endif


                        <tr>
                            <td style="width:220px; text-align:left;">
                                {{ $mark->subject->name_en ?? '' }}
                            </td>
                            <td style="text-align:center; width: 63px">
                                {{ number_format($highest_marks[$mark->subject_id] ?? 0, 0) }}
                            </td>
                            <td style="text-align:center; width: 63px">{{ number_format($examMark, 0) }}
                            </td>
                            <td style="text-align:center; width: 63px">{{ number_format($mark->cq_mark, 0) }}
                            </td>
                            <td style="text-align:center; width: 63px">{{ number_format($mark->ct_mark, 0) }}</td>
                            <td style=" text-align:center; width: 63px">{{ number_format($mark->total_mark, 0) }}

                            <td style=" text-align:center; width: 63px">{{ $mark->gpa }}</td>
                            <td style=" text-align:center; width: 63px">{{ $mark->letter_grade }}</td>
                        </tr>

                    @endforeach
                    {{-- add blank rows to complete 10 rows --}}
                    @php
                        $totalRecords = count($detail->except_fourth_marks);
                    @endphp
                    @if ($totalRecords < 10)
                        @for ($i = 0; $i < 10 - $totalRecords; $i++)
                            <tr>
                                <td style="width:210px; text-align:left; padding-left: 10px;"></td>
                                <td style="text-align:center;"></td>
                                <td style="text-align:center;"></td>
                                <td style="text-align:center;"></td>
                                <td style="text-align:center;"></td>
                                <td style=" text-align:center;"></td>
                                <td style=" text-align:center;"></td>
                                <td style=" text-align:center;"></td>
                            </tr>
                        @endfor
                    @endif

                    <tr class="fourth_marks_info" style="font-weight: bold;">

                        <td style="width:210px;"></td>

                        <td style="text-align:center; font-size: 16px;">
                            {{ number_format($totalHighest, 0) }}
                        </td>

                        <td style="text-align:center; font-size: 16px;">{{ number_format($examTotalMark, 0) }} </td>

                        <td style="text-align:center; font-size: 16px;">
                            {{ $totalCq > 0 ? number_format($totalCq, 0) : '' }}
                        </td>

                        <td style="text-align:center;font-size: 16px;">
                            {{ $totalCt > 0 ? number_format($totalCt, 0) : '' }}
                        </td>

                        <td style="text-align:center; font-size: 16px;">
                            {{ number_format($detail->total_mark, 0) }}
                        </td>

                        <td style="text-align:center; font-size: 16px;">
                            {{ $detail->gpa }}
                        </td>
                        <td style="text-align:center; font-size: 16px;">
                            {{ $detail->letter_grade }}
                        </td>
                    </tr>
                </tbody>
            </table>
        @endif

        {{-- fourth subject --}}
        {{-- <table class="fourth_marks_info">
            <tbody style="text-align:center">
                <tr style="font-weight: bold;">
                    <td style="width:210px;"></td>
                            <td style="width:55px; text-align:center; font-size: 16px;">
                        {{ number_format($totalHighest, 0) }}
                    </td>
                    <td style="text-align:center; font-size: 16px;">{{ number_format($examTotalMark, 0) }}
                            </td>
                     <td style="text-align:center; font-size: 16px;">
                        {{ $totalCq > 0 ? number_format($totalCq, 0) : '' }}
                    </td>

                    <td style="text-align:center;font-size: 16px;">
                        {{ $totalCt > 0 ? number_format($totalCt, 0) : '' }}
                    </td>

                    <td style="text-align:center; font-size: 16px;">
                        {{ number_format($detail->total_mark, 0) }}
                    </td>

                    <td style="text-align:center; font-size: 16px;">
                        {{ $detail->gpa }}
                    </td>
                    <td style="text-align:center; font-size: 16px;">
                        {{ $detail->letter_grade }}
                    </td>
                </tr>

                    @if ($detail->fourth_marks)
                        <tr>
                            <td style="width:155px; text-align:left; padding-left: 10px;">
                                {{ $detail->fourth_marks->subject->name_en ?? '' }}
                            </td>
                            <td style="width:55px; text-align:center;">
                                {{ number_format($detail->fourth_marks->ct_mark, 0) }}
                            </td>
                            <td style="width:55px; text-align:center;">
                                {{ number_format($detail->fourth_marks->cq_mark, 0) }}</td>
                            <td style="width:55px; text-align:center;">
                                {{ number_format($detail->fourth_marks->mcq_mark, 0) }}</td>
                            <td style="width:55px; text-align:center;">
                                {{ number_format($detail->fourth_marks->obtained_mark, 0) }}
                            </td>
                            <td style="width:55px; text-align:center;">
                                {{ number_format($highest_marks[$detail->fourth_marks->subject_id] ?? 0, 0) }}
                            </td>
                            <td style="width:55px; text-align:center;">{{ $detail->fourth_marks->gpa }}</td>
                            <td style="width:55px; text-align:center;">
                                {{ $detail->fourth_marks->letter_grade }}
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table> --}}



            @if (!empty($detail->result->published_date))
                <p class="published_date"> {{ date('d F, Y', strtotime($detail->result->published_date)) }}</p>
            @endif
        </div>
    @endforeach
</body>

</html>
