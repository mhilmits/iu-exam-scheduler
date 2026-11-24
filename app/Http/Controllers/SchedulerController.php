<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Shuchkin\SimpleXLSX;
use Mpdf\Mpdf;

class SchedulerController extends Controller
{
    /**
     * Automatically compute today's Hijri date (YYYY-MM-DD) in Makkah/Madinah timezone.
     */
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

    /**
     * Automatically compute the current Academic Year (e.g., 2026/2027).
     */
    private function getCurrentAcademicYear(): string
    {
        $year = (int)date('Y');
        $month = (int)date('n');
        return $month >= 8 ? "{$year}/" . ($year + 1) : ($year - 1) . "/{$year}";
    }

    /**
     * Sort courses either chronologically by Hijri Exam Date ('date')
     * or by Welsh-Powell Conflict Degree descending ('degree').
     */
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

    public function index(Request $request)
    {
        $sortBy = $request->input('sort', 'date') === 'degree' ? 'degree' : 'date';

        $catalogCourses = Course::withCount('students')
            ->orderBy('course_code')
            ->get();

        $rawScheduled = Course::withCount('students')
            ->whereNotNull('exam_date')
            ->get();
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

        $students = Student::with('courses')
            ->orderBy('student_number')
            ->paginate(25)
            ->withQueryString();

        $totalStudents = Student::count();
        $totalColorsUsed = Course::whereNotNull('color_slot')
            ->distinct('color_slot')
            ->count('color_slot');

        $clashCount = 0;
        if ($totalColorsUsed > 0) {
            $allStudents = Student::with('courses:id,color_slot')->get();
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

        $courses = Course::all();
        if ($courses->isEmpty()) {
            return back()->with('error', 'Please import courses and students first.');
        }

        $conflicts = [];
        foreach ($courses as $course) {
            $conflicts[$course->id] = [];
        }

        $students = Student::with('courses:id')->get();
        foreach ($students as $student) {
            $enrolledIds = $student->courses->pluck('id')->toArray();

            foreach ($enrolledIds as $courseA) {
                foreach ($enrolledIds as $courseB) {
                    if ($courseA !== $courseB && !in_array($courseB, $conflicts[$courseA])) {
                        $conflicts[$courseA][] = $courseB;
                    }
                }
            }
        }

        $degreeCount = [];
        foreach ($conflicts as $courseId => $enemyCourses) {
            $degreeCount[$courseId] = count($enemyCourses);
        }
        arsort($degreeCount);

        $courseColor = [];
        foreach ($degreeCount as $courseId => $degree) {
            $takenColors = [];
            foreach ($conflicts[$courseId] as $enemyId) {
                if (isset($courseColor[$enemyId])) {
                    $takenColors[] = $courseColor[$enemyId];
                }
            }

            $chosenColor = 0;
            while (in_array($chosenColor, $takenColors)) {
                $chosenColor++;
            }

            $courseColor[$courseId] = $chosenColor;
        }

        $chromaticNumber = count(array_unique($courseColor));
        $sessionsPerDay = count($sessions);
        $totalAvailableSlots = count($hijriDays) * $sessionsPerDay;

        if ($chromaticNumber > $totalAvailableSlots) {
            Course::query()->update([
                'degree'       => 0,
                'color_slot'   => null,
                'exam_date'    => null,
                'period'       => null,
                'session_desc' => null,
            ]);

            return back()
                ->withInput()
                ->with('error', "Not enough exam slots: graph requires {$chromaticNumber} slots (χ(G) = {$chromaticNumber}), but only {$totalAvailableSlots} slots are configured.");
        }

        DB::transaction(function () use ($courses, $degreeCount, $courseColor, $hijriDays, $sessions, $sessionsPerDay) {
            foreach ($courses as $course) {
                $color = $courseColor[$course->id];
                $dayIndex = intdiv($color, $sessionsPerDay);
                $sessionIndex = $color % $sessionsPerDay;

                $course->update([
                    'degree'       => $degreeCount[$course->id],
                    'color_slot'   => $color,
                    'exam_date'    => $hijriDays[$dayIndex],
                    'period'       => $sessions[$sessionIndex]['period'],
                    'session_desc' => $sessions[$sessionIndex]['desc'],
                ]);
            }
        });

        return back()->with('success', "Timetable generated: {$courses->count()} courses scheduled across {$chromaticNumber} conflict-free slots (χ(G) = {$chromaticNumber}).");
    }

    public function exportPdf(Request $request)
    {
        $sortBy = $request->input('sort', 'date') === 'degree' ? 'degree' : 'date';

        $rawCourses = Course::withCount('students')
            ->whereNotNull('exam_date')
            ->get();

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

        DB::transaction(function () use ($xlsx) {
            $now = now();

            $coursesToUpsert = [];
            foreach ($xlsx->rows(1) as $rowIndex => $row) {
                if ($rowIndex === 0) continue;
                $code = trim($row[0] ?? '');
                $name = trim($row[1] ?? '');
                if ($code !== '') {
                    $coursesToUpsert[$code] = [
                        'course_code' => $code,
                        'course_name' => $name !== '' ? $name : $code,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ];
                }
            }

            $studentsToUpsert = [];
            $studentCourseCodes = [];

            foreach ($xlsx->rows(0) as $rowIndex => $row) {
                if ($rowIndex === 0) continue;
                $studentNumber = trim($row[0] ?? '');
                $studentName   = trim($row[1] ?? 'Student ' . $rowIndex);
                if ($studentNumber === '') continue;

                $studentsToUpsert[$studentNumber] = [
                    'student_number' => $studentNumber,
                    'name'           => $studentName,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ];

                $codes = [];
                for ($col = 6; $col <= 14; $col++) {
                    $code = trim($row[$col] ?? '');
                    if ($code === '') continue;

                    $codes[] = $code;
                    if (!isset($coursesToUpsert[$code])) {
                        $coursesToUpsert[$code] = [
                            'course_code' => $code,
                            'course_name' => $code,
                            'created_at'  => $now,
                            'updated_at'  => $now,
                        ];
                    }
                }
                $studentCourseCodes[$studentNumber] = array_unique($codes);
            }

            if (!empty($coursesToUpsert)) {
                Course::upsert(array_values($coursesToUpsert), ['course_code'], ['course_name', 'updated_at']);
            }
            if (!empty($studentsToUpsert)) {
                Student::upsert(array_values($studentsToUpsert), ['student_number'], ['name', 'updated_at']);
            }

            $courseMap  = Course::pluck('id', 'course_code')->toArray();
            $studentMap = Student::whereIn('student_number', array_keys($studentsToUpsert))
                ->pluck('id', 'student_number')
                ->toArray();

            $targetStudentIds = array_values($studentMap);
            if (!empty($targetStudentIds)) {
                DB::table('course_student')->whereIn('student_id', $targetStudentIds)->delete();
            }

            $pivotRows = [];
            foreach ($studentCourseCodes as $studentNum => $codes) {
                $sId = $studentMap[$studentNum] ?? null;
                if (!$sId) continue;

                foreach ($codes as $code) {
                    if (isset($courseMap[$code])) {
                        $pivotRows[] = [
                            'student_id' => $sId,
                            'course_id'  => $courseMap[$code],
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
            }

            foreach (array_chunk($pivotRows, 500) as $chunk) {
                DB::table('course_student')->insert($chunk);
            }
        });

        return back()->with('success', 'Excel workbook imported successfully.');
    }

    public function clearAll()
    {
        DB::table('course_student')->delete();
        Student::query()->delete();
        Course::query()->delete();

        return back()->with('success', 'All courses and student records have been cleared.');
    }
}
