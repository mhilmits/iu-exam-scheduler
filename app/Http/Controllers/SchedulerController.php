<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Shuchkin\SimpleXLSX;
use Mpdf\Mpdf;

class SchedulerController extends Controller
{
    private function getCurrentHijriDate(): string
    {
        if (class_exists(\IntlDateFormatter::class)) {
            $formatter = new \IntlDateFormatter(
                'en_US@calendar=islamic-umalqura',
                \IntlDateFormatter::SHORT,
                \IntlDateFormatter::NONE,
                'Asia/Riyadh',
                \IntlDateFormatter::TRADITIONAL,
                'yyyy-MM-dd'
            );
            $formatted = $formatter->format(new \DateTime('now', new \DateTimeZone('Asia/Riyadh')));
            if ($formatted) {
                return $formatted;
            }
        }

        $jd = gregoriantojd((int)date('m'), (int)date('d'), (int)date('Y'));
        $l = $jd - 1948440 + 10632;
        $n = (int)(($l - 1) / 10631);
        $l = $l - 10631 * $n + 354;
        $j = ((int)((10985 - $l) / 5316)) * ((int)((50 * $l) / 17719)) + ((int)($l / 5670)) * ((int)((43 * $l) / 15238));
        $l = $l - ((int)((30 - $j) / 15)) * ((int)((17719 * $j) / 50)) - ((int)($j / 16)) * ((int)((15238 * $j) / 43)) + 29;
        $m = (int)((24 * $l) / 709);
        $d = $l - (int)((709 * $m) / 24);
        $y = 30 * $n + $j - 30;

        return sprintf('%04d-%02d-%02d', $y, $m, $d);
    }

    private function getCurrentAcademicYear(): string
    {
        $year = (int)date('Y');
        $month = (int)date('n');
        return $month >= 8 ? "{$year}/" . ($year + 1) : ($year - 1) . "/{$year}";
    }

    private function sortCourses($courses, string $sortBy = 'date')
    {
        if ($sortBy === 'degree') {
            return $courses->sort(function ($a, $b) {
                if ($a->degree !== $b->degree) {
                    return $b->degree <=> $a->degree;
                }
                if ($a->students_count !== $b->students_count) {
                    return $b->students_count <=> $a->students_count;
                }
                return strcmp($a->course_code, $b->course_code);
            })->values();
        }

        return $courses->sortBy(function ($course) {
            if (empty($course->exam_date)) {
                $inverseDegree = str_pad(9999 - $course->degree, 4, '0', STR_PAD_LEFT);
                return "99999999-99-{$inverseDegree}-{$course->course_code}";
            }

            $parts = explode('-', trim($course->exam_date));
            $sortableDate = (count($parts) === 3)
                ? sprintf('%04d%02d%02d', (int)$parts[2], (int)$parts[1], (int)$parts[0])
                : $course->exam_date;

            $period = str_pad((int)($course->period ?? 99), 2, '0', STR_PAD_LEFT);

            return "{$sortableDate}-{$period}-{$course->course_code}";
        })->values();
    }

    private function hydrateUserData(array $data): array
    {
        $rawCourses = $data['courses'] ?? [];
        $rawStudents = $data['students'] ?? [];

        // Count enrolled students per course code
        $enrollmentCounts = [];
        foreach ($rawStudents as $st) {
            foreach ($st['course_codes'] ?? [] as $code) {
                $enrollmentCounts[$code] = ($enrollmentCounts[$code] ?? 0) + 1;
            }
        }

        $coursesByCode = [];
        $courses = collect();
        foreach ($rawCourses as $idx => $c) {
            $code = $c['course_code'] ?? '';
            $obj = (object)[
                'id'             => $c['id'] ?? ($idx + 1),
                'course_code'    => $code,
                'course_name'    => $c['course_name'] ?? $code,
                'degree'         => (int)($c['degree'] ?? 0),
                'color_slot'     => $c['color_slot'] ?? null,
                'exam_date'      => $c['exam_date'] ?? null,
                'period'         => $c['period'] ?? null,
                'session_desc'   => $c['session_desc'] ?? null,
                'students_count' => $enrollmentCounts[$code] ?? 0,
            ];
            $courses->push($obj);
            $coursesByCode[$code] = $obj;
        }

        $courses = $courses->sortBy('course_code')->values();

        $students = collect();
        foreach ($rawStudents as $idx => $st) {
            $enrolledObjs = collect();
            foreach ($st['course_codes'] ?? [] as $code) {
                if (isset($coursesByCode[$code])) {
                    $enrolledObjs->push($coursesByCode[$code]);
                }
            }

            $students->push((object)[
                'id'             => $st['id'] ?? ($idx + 1),
                'student_number' => $st['student_number'] ?? '',
                'name'           => $st['name'] ?? '',
                'course_codes'   => $st['course_codes'] ?? [],
                'courses'        => $enrolledObjs,
            ]);
        }

        $students = $students->sortBy('student_number')->values();

        return [$courses, $students];
    }

    public function index(Request $request)
    {
        $sortBy = $request->input('sort', 'date') === 'degree' ? 'degree' : 'date';

        $data = $this->loadUserData();
        [$catalogCourses, $allStudents] = $this->hydrateUserData($data);

        $rawScheduled = $catalogCourses->filter(fn($c) => !empty($c->exam_date))->values();
        $scheduledCourses = $this->sortCourses($rawScheduled, $sortBy);

        $chronoCourses = $this->sortCourses($rawScheduled, 'date');
        $scheduledDates = $chronoCourses->pluck('exam_date')->filter()->unique()->values();

        $dayDistribution = $chronoCourses
            ->groupBy('exam_date')
            ->map(fn($items, $date) => [
                'date'  => $date,
                'short' => substr($date, 0, 5),
                'count' => $items->count(),
            ])
            ->values();

        $perPage = 25;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $currentItems = $allStudents->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $students = new LengthAwarePaginator(
            $currentItems,
            $allStudents->count(),
            $perPage,
            $currentPage,
            [
                'path'  => $request->url(),
                'query' => $request->query(),
            ]
        );

        $totalStudents = $allStudents->count();
        $totalColorsUsed = $catalogCourses
            ->pluck('color_slot')
            ->filter(fn($v) => $v !== null)
            ->unique()
            ->count();

        $clashCount = 0;
        if ($totalColorsUsed > 0) {
            foreach ($allStudents as $st) {
                $slots = $st->courses->pluck('color_slot')
                    ->filter(fn($v) => $v !== null)
                    ->toArray();

                if (count($slots) !== count(array_unique($slots))) {
                    $clashCount++;
                }
            }
        }

        $defaultHijriDate = $this->getCurrentHijriDate();
        $defaultAcademicYear = $this->getCurrentAcademicYear();

        return view('scheduler.index', compact(
            'catalogCourses',
            'scheduledCourses',
            'students',
            'totalStudents',
            'totalColorsUsed',
            'clashCount',
            'scheduledDates',
            'dayDistribution',
            'sortBy',
            'defaultHijriDate',
            'defaultAcademicYear'
        ));
    }

    public function generateSchedule(Request $request)
    {
        $request->validate([
            'exam_dates'        => 'required|string',
            'sessions'          => 'required|array|min:1',
            'sessions.*.period' => 'required|integer|min:1',
            'sessions.*.desc'   => 'required|string|max:50',
        ]);

        $hijriDays = array_values(array_filter(
            array_map('trim', preg_split('/[\r\n,]+/', $request->input('exam_dates')))
        ));

        if (empty($hijriDays)) {
            return back()->with('error', 'Please enter at least one Hijri exam date.');
        }

        $sessions = array_values($request->input('sessions'));
        $data = $this->loadUserData();

        if (empty($data['courses'])) {
            return back()->with('error', 'Please import courses and students first.');
        }

        $conflicts = [];
        foreach ($data['courses'] as $course) {
            $conflicts[$course['course_code']] = [];
        }

        foreach ($data['students'] as $student) {
            $enrolledCodes = array_values(array_filter(
                $student['course_codes'] ?? [],
                fn($code) => isset($conflicts[$code])
            ));

            foreach ($enrolledCodes as $courseA) {
                foreach ($enrolledCodes as $courseB) {
                    if ($courseA !== $courseB && !in_array($courseB, $conflicts[$courseA], true)) {
                        $conflicts[$courseA][] = $courseB;
                    }
                }
            }
        }

        $degreeCount = [];
        foreach ($conflicts as $courseCode => $enemyCourses) {
            $degreeCount[$courseCode] = count($enemyCourses);
        }
        arsort($degreeCount);

        $courseColor = [];
        foreach ($degreeCount as $courseCode => $degree) {
            $takenColors = [];
            foreach ($conflicts[$courseCode] as $enemyCode) {
                if (isset($courseColor[$enemyCode])) {
                    $takenColors[] = $courseColor[$enemyCode];
                }
            }

            $chosenColor = 0;
            while (in_array($chosenColor, $takenColors, true)) {
                $chosenColor++;
            }

            $courseColor[$courseCode] = $chosenColor;
        }

        $chromaticNumber = count(array_unique($courseColor));
        $sessionsPerDay = count($sessions);
        $totalAvailableSlots = count($hijriDays) * $sessionsPerDay;

        if ($chromaticNumber > $totalAvailableSlots) {
            foreach ($data['courses'] as &$course) {
                $course['degree']       = 0;
                $course['color_slot']   = null;
                $course['exam_date']    = null;
                $course['period']       = null;
                $course['session_desc'] = null;
            }
            unset($course);
            $this->saveUserData($data);

            return back()
                ->withInput()
                ->with('error', "Not enough exam slots: graph requires {$chromaticNumber} slots (χ(G) = {$chromaticNumber}), but only {$totalAvailableSlots} slots are configured.");
        }

        foreach ($data['courses'] as &$course) {
            $code = $course['course_code'];
            $color = $courseColor[$code];
            $dayIndex = intdiv($color, $sessionsPerDay);
            $sessionIndex = $color % $sessionsPerDay;

            $course['degree']       = $degreeCount[$code];
            $course['color_slot']   = $color;
            $course['exam_date']    = $hijriDays[$dayIndex];
            $course['period']       = $sessions[$sessionIndex]['period'];
            $course['session_desc'] = $sessions[$sessionIndex]['desc'];
        }
        unset($course);

        $this->saveUserData($data);
        $count = count($data['courses']);

        return back()->with('success', "Timetable generated: {$count} courses scheduled across {$chromaticNumber} conflict-free slots (χ(G) = {$chromaticNumber}).");
    }

    public function exportPdf(Request $request)
    {
        $sortBy = $request->input('sort', 'date') === 'degree' ? 'degree' : 'date';

        $data = $this->loadUserData();
        [$catalogCourses] = $this->hydrateUserData($data);

        $rawCourses = $catalogCourses->filter(fn($c) => !empty($c->exam_date))->values();

        if ($rawCourses->isEmpty()) {
            return back()->with('error', 'Generate the timetable first before exporting to PDF.');
        }

        $courses = $this->sortCourses($rawCourses, $sortBy);

        $meta = [
            'campus'        => $request->input('campus', 'Main'),
            'semester'      => $request->input('semester', '481'),
            'academic_year' => $request->input('academic_year', $this->getCurrentAcademicYear()),
            'gregorian'     => $request->input('gregorian_date', now()->format('d-m-Y')),
            'hijri'         => $request->input('hijri_date', $this->getCurrentHijriDate()),
            'sort_by'       => $sortBy,
        ];

        $html = view('scheduler.pdf', compact('courses', 'meta'))->render();

        $tempDir = storage_path('app/mpdf');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode'             => 'utf-8',
            'format'           => 'A4',
            'tempDir'          => $tempDir,
            'margin_top'       => 38,
            'margin_bottom'    => 15,
            'margin_left'      => 12,
            'margin_right'     => 12,
            'autoScriptToLang' => true,
            'autoLangToFont'   => true,
        ]);

        $mpdf->WriteHTML($html);

        $fileName = $sortBy === 'degree'
            ? 'Final_Exam_Schedule_IUM_By_Degree.pdf'
            : 'Final_Exam_Schedule_IUM_By_Date.pdf';

        return response($mpdf->Output($fileName, 'S'), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx|max:10240',
        ]);

        $filePath = $request->file('excel_file')->getRealPath();
        $xlsx = SimpleXLSX::parse($filePath);

        if (!$xlsx) {
            return back()->with('error', 'Failed to read Excel file: ' . SimpleXLSX::parseError());
        }

        $courses = [];
        $nextCourseId = 1;
        foreach ($xlsx->rows(1) as $rowIndex => $row) {
            if ($rowIndex === 0) continue;
            $code = trim($row[0] ?? '');
            $name = trim($row[1] ?? '');
            if ($code !== '') {
                $courses[$code] = [
                    'id'           => $nextCourseId++,
                    'course_code'  => $code,
                    'course_name'  => $name !== '' ? $name : $code,
                    'degree'       => 0,
                    'color_slot'   => null,
                    'exam_date'    => null,
                    'period'       => null,
                    'session_desc' => null,
                ];
            }
        }

        $students = [];
        $nextStudentId = 1;
        foreach ($xlsx->rows(0) as $rowIndex => $row) {
            if ($rowIndex === 0) continue;
            $studentNumber = trim($row[0] ?? '');
            $studentName   = trim($row[1] ?? 'Student ' . $rowIndex);
            if ($studentNumber === '') continue;

            $codes = [];
            for ($col = 6; $col <= 14; $col++) {
                $code = trim($row[$col] ?? '');
                if ($code === '') continue;

                $codes[] = $code;

                if (!isset($courses[$code])) {
                    $courses[$code] = [
                        'id'           => $nextCourseId++,
                        'course_code'  => $code,
                        'course_name'  => $code,
                        'degree'       => 0,
                        'color_slot'   => null,
                        'exam_date'    => null,
                        'period'       => null,
                        'session_desc' => null,
                    ];
                }
            }

            $students[] = [
                'id'             => $nextStudentId++,
                'student_number' => $studentNumber,
                'name'           => $studentName,
                'course_codes'   => array_values(array_unique($codes)),
            ];
        }

        $this->saveUserData([
            'courses'  => array_values($courses),
            'students' => $students,
            'schedule' => [],
        ]);

        return back()->with('success', 'Excel workbook imported successfully.');
    }

    public function clearAll()
    {
        $path = $this->getUserDataPath();
        if (file_exists($path)) {
            unlink($path);
        }

        return back()->with('success', 'All courses and student records have been cleared.');
    }

    private function getUserDataPath(): string
    {
        $dir = storage_path('app/sessions/' . session()->getId());
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        return $dir . '/exam_data.json';
    }

    private function loadUserData(): array
    {
        $path = $this->getUserDataPath();
        if (!file_exists($path)) {
            return ['courses' => [], 'students' => [], 'schedule' => []];
        }
        return json_decode(file_get_contents($path), true) ?? ['courses' => [], 'students' => [], 'schedule' => []];
    }

    private function saveUserData(array $data): void
    {
        file_put_contents($this->getUserDataPath(), json_encode($data));
    }
}