<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class StudentController extends Controller
{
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

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_number' => 'required|string|max:50',
            'name'           => 'required|string|max:255',
            'course_ids'     => 'nullable|array',
            'course_codes'   => 'nullable|array',
        ]);

        $userData = $this->loadUserData();

        if (empty($userData['courses'])) {
            return back()->with('error', 'Please add at least one course before adding a student.');
        }

        $studentNumber = trim($validated['student_number']);

        foreach ($userData['students'] as $existing) {
            if (($existing['student_number'] ?? '') === $studentNumber) {
                return back()->with('error', "Student {$studentNumber} already exists.");
            }
        }

        $selectedCodes = $this->resolveCourseCodes($userData['courses'], $validated['course_codes'] ?? $validated['course_ids'] ?? []);

        $userData['students'][] = [
            'id'             => count($userData['students']) + 1,
            'student_number' => $studentNumber,
            'name'           => trim($validated['name']),
            'course_codes'   => $selectedCodes,
        ];

        $this->saveUserData($userData);

        return back()->with('success', "Student {$studentNumber} added.");
    }

    public function update(Request $request, $student)
    {
        $validated = $request->validate([
            'student_number' => 'required|string|max:50',
            'name'           => 'required|string|max:255',
            'course_ids'     => 'nullable|array',
            'course_codes'   => 'nullable|array',
        ]);

        $userData = $this->loadUserData();
        $newNumber = trim($validated['student_number']);
        $foundIndex = null;

        foreach ($userData['students'] as $idx => $existing) {
            if ((string)($existing['id'] ?? '') === (string)$student || ($existing['student_number'] ?? '') === (string)$student) {
                $foundIndex = $idx;
                break;
            }
        }

        if ($foundIndex === null) {
            return back()->with('error', 'Student not found.');
        }

        foreach ($userData['students'] as $idx => $existing) {
            if ($idx !== $foundIndex && ($existing['student_number'] ?? '') === $newNumber) {
                return back()->with('error', "Student {$newNumber} already exists.");
            }
        }

        $selectedCodes = $this->resolveCourseCodes($userData['courses'], $validated['course_codes'] ?? $validated['course_ids'] ?? []);

        $userData['students'][$foundIndex]['student_number'] = $newNumber;
        $userData['students'][$foundIndex]['name']           = trim($validated['name']);
        $userData['students'][$foundIndex]['course_codes']   = $selectedCodes;

        $this->saveUserData($userData);

        return back()->with('success', "Student {$newNumber} updated.");
    }

    public function destroy($student)
    {
        $userData = $this->loadUserData();
        $deletedNum = null;

        $userData['students'] = array_values(array_filter($userData['students'], function ($existing) use ($student, &$deletedNum) {
            $match = (string)($existing['id'] ?? '') === (string)$student || ($existing['student_number'] ?? '') === (string)$student;
            if ($match) {
                $deletedNum = $existing['student_number'] ?? $student;
                return false;
            }
            return true;
        }));

        if ($deletedNum === null) {
            return back()->with('error', 'Student not found.');
        }

        $this->saveUserData($userData);

        return back()->with('success', "Student {$deletedNum} deleted.");
    }

    private function resolveCourseCodes(array $courses, array $inputs): array
    {
        $validCodes = array_column($courses, 'course_code');
        $resolved = [];

        foreach ($inputs as $item) {
            if (in_array($item, $validCodes, true)) {
                $resolved[] = $item;
                continue;
            }
            foreach ($courses as $c) {
                if ((string)($c['id'] ?? '') === (string)$item) {
                    $resolved[] = $c['course_code'];
                    break;
                }
            }
        }

        return array_values(array_unique($resolved));
    }
}