# IU Exam Scheduler

A Laravel web app that builds a **conflict-free final exam timetable** for hundreds of students, using **Welsh-Powell graph coloring**.

> Built to solve a real problem at the Islamic University of Madinah: arranging exams by hand is slow, and one overlooked clash means a student has two exams at the same time.

![Dashboard screenshot](docs/screenshots/dashboard.png)

## How it works

The timetable is modeled as a graph coloring problem:

- Each **course** is a vertex.
- Two courses are connected by an **edge** if at least one student is registered in both.
- **Welsh-Powell** colors the vertices (highest degree first), so connected courses never share a color.
- Each **color** is an exam slot (a date and a daily session), which guarantees **zero student conflicts** by construction.

Welsh-Powell is a heuristic. It produces an efficient timetable with few time slots, but it does not guarantee the absolute minimum.

## Features

- **Automatic clash-free scheduling** across Hijri dates and daily sessions
- **Bulk Excel import** of a multi-sheet `.xlsx` (course catalog and student registrations), saved with bulk upsert
- **Flexible sorting** by exam date or by conflict degree
- **Bilingual PDF export**, ready to print
- **Interactive dashboard** with quick search, a chart of exams per day, and light/dark mode

## Results on the sample data

| Courses | Students | Student conflicts |
|---------|----------|-------------------|
| 83      | 700      | 0                 |

The course catalog comes from real courses. Student registrations are **synthetic dummy data**, so no real student information is included in this repository.

## Tech stack

Laravel (PHP) · PostgreSQL · JavaScript (Vite) · Docker

## Getting started

```bash
git clone https://github.com/mhilmits/iu-exam-scheduler.git
cd iu-exam-scheduler

composer install
npm install

cp .env.example .env
php artisan key:generate
# set your PostgreSQL credentials in .env (DB_*)

php artisan migrate
npm run dev        # or: npm run build
php artisan serve
```

Then open `http://localhost:8000`, import your Excel file, and generate the schedule.

<!-- TODO (Hilmi): check these steps against your project, and add the exact Excel sheet names and column headers the importer expects. -->

## Screenshots

| Schedule | PDF export |
|----------|------------|
| ![Schedule](docs/screenshots/schedule.png) | ![PDF](docs/screenshots/pdf.png) |

## Author

**Muhammad Hilmi Tri Syahputra** · [LinkedIn](https://www.linkedin.com/in/muhammadhilmitrisyahputra/) · [GitHub](https://github.com/mhilmits)
