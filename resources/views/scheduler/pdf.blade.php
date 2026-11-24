<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <style>
        @page {
            header: page-header;
            footer: page-footer;
        }

        body {
            font-family: 'dejavusans', sans-serif;
            font-size: 9pt;
            color: #000;
        }

        .header-table {
            width: 100%;
            border-bottom: 2px solid #000;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }

        .header-table td {
            vertical-align: top;
        }

        .bismillah {
            text-align: center;
            font-size: 11pt;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .uni-en {
            font-size: 11pt;
            font-weight: bold;
            text-align: left;
        }

        .uni-ar {
            font-size: 11pt;
            font-weight: bold;
            text-align: right;
            direction: rtl;
        }

        .sub-title {
            text-align: center;
            font-size: 10pt;
            font-weight: bold;
            margin: 8px 0 12px 0;
        }

        .meta-table {
            width: 70%;
            margin: 0 auto 10px auto;
            font-size: 9pt;
        }

        .schedule-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }

        .schedule-table th {
            background-color: #d9d9d9;
            border: 1px solid #000;
            padding: 5px 4px;
            font-weight: bold;
            text-align: center;
        }

        .schedule-table td {
            border: 1px solid #000;
            padding: 4px 5px;
        }

        .row-alt {
            background-color: #f4f4f4;
        }

        .text-center {
            text-align: center;
        }

        .text-left {
            text-align: left;
        }

        .footer-line {
            border-top: 2px solid #000;
            padding-top: 4px;
            font-size: 7.5pt;
            text-align: center;
            color: #444;
        }
    </style>
</head>

<body>

    <htmlpageheader name="page-header">
        <div class="bismillah">بسم الله الرحمن الرحيم</div>
        <table class="header-table">
            <tr>
                <td width="35%" class="uni-en">
                    Islamic University<br>
                    <span style="font-size: 8.5pt; font-weight: normal;">
                        Date : {{ $meta['gregorian'] }}<br>
                        Page : {PAGENO}/{nbpg}
                    </span>
                </td>
                <td width="30%" style="text-align: center; vertical-align: middle;">
                    <div style="font-size: 8pt; font-weight: bold; color: #065f46;">
                        ISLAMIC UNIVERSITY OF MADINAH<br>
                        الجامعة الإسلامية بالمدينة المنورة
                    </div>
                </td>
                <td width="35%" class="uni-ar">
                    الجامعة الاسلامية<br>
                    <span style="font-size: 8.5pt; font-weight: normal;">
                        التاريخ : {{ $meta['hijri'] }}<br>
                        الصفحة : {nbpg}/{PAGENO}
                    </span>
                </td>
            </tr>
        </table>
    </htmlpageheader>

    <htmlpagefooter name="page-footer">
        <div class="footer-line">
            Ordered by {{ $meta['sort_by'] === 'degree' ? 'Conflict Degree (Highest First)' : 'Exam Date & Period
            (Chronological)' }} &bull; Verified 0 Student Conflicts
        </div>
    </htmlpagefooter>

    <div class="sub-title">
        Final exam schedule - First Semester of Academic year {{ $meta['academic_year'] }}
    </div>

    <table class="meta-table">
        <tr>
            <td><strong>Campus :</strong> {{ $meta['campus'] }}</td>
            <td><strong>Semester :</strong> {{ $meta['semester'] }}</td>
        </tr>
    </table>

    <table class="schedule-table">
        <thead>
            <tr>
                <th width="13%">Course code</th>
                <th width="39%">course name</th>
                <th width="13%">Exam date</th>
                <th width="8%">Period</th>
                <th width="17%">Session Desc</th>
                <th width="10%">students<br>count</th>
            </tr>
        </thead>
        <tbody>
            @php
            $prevDate = null;
            $isAlt = false;
            @endphp
            @foreach($courses as $index => $course)
            @php
            if ($meta['sort_by'] === 'degree') {
            $isAlt = ($index % 2 === 1);
            } else {
            if ($prevDate !== null && $prevDate !== $course->exam_date) {
            $isAlt = !$isAlt;
            }
            $prevDate = $course->exam_date;
            }
            @endphp
            <tr class="{{ $isAlt ? 'row-alt' : '' }}">
                <td class="text-center"><strong>{{ $course->course_code }}</strong></td>
                <td class="text-left">{{ strtoupper($course->course_name) }}</td>
                <td class="text-center"><strong>{{ $course->exam_date }}</strong></td>
                <td class="text-center">{{ $course->period }}</td>
                <td class="text-center">{{ $course->session_desc }}</td>
                <td class="text-center">{{ $course->students_count }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

</body>

</html>