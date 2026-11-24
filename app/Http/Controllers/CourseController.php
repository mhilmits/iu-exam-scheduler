<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'course_code' => 'required|string|max:30|unique:courses,course_code',
            'course_name' => 'required|string|max:255',
        ]);

        $data['course_code'] = strtoupper(trim($data['course_code']));
        Course::create($data);

        return back()->with('success', "Course {$data['course_code']} added.");
    }

    public function update(Request $request, Course $course)
    {
        $data = $request->validate([
            'course_code'  => 'required|string|max:30|unique:courses,course_code,' . $course->id,
            'course_name'  => 'required|string|max:255',
            'exam_date'    => 'nullable|string|max:50',
            'period'       => 'nullable|integer',
            'session_desc' => 'nullable|string|max:50',
        ]);

        $data['course_code'] = strtoupper(trim($data['course_code']));
        $course->update($data);

        return back()->with('success', "Course {$course->course_code} updated.");
    }

    public function destroy(Course $course)
    {
        $code = $course->course_code;
        $course->delete();

        return back()->with('success', "Course {$code} deleted.");
    }
}