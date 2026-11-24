<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'student_number' => 'required|string|max:50|unique:students,student_number',
            'name'           => 'required|string|max:255',
            'course_ids'     => 'nullable|array',
            'course_ids.*'   => 'exists:courses,id',
        ]);

        $student = Student::create([
            'student_number' => trim($data['student_number']),
            'name'           => trim($data['name']),
        ]);

        $student->courses()->sync($data['course_ids'] ?? []);

        return back()->with('success', "Student {$student->student_number} added.");
    }

    public function update(Request $request, Student $student)
    {
        $data = $request->validate([
            'student_number' => 'required|string|max:50|unique:students,student_number,' . $student->id,
            'name'           => 'required|string|max:255',
            'course_ids'     => 'nullable|array',
            'course_ids.*'   => 'exists:courses,id',
        ]);

        $student->update([
            'student_number' => trim($data['student_number']),
            'name'           => trim($data['name']),
        ]);

        $student->courses()->sync($data['course_ids'] ?? []);

        return back()->with('success', "Student {$student->student_number} updated.");
    }

    public function destroy(Student $student)
    {
        $num = $student->student_number;
        $student->delete();

        return back()->with('success', "Student {$num} deleted.");
    }
}