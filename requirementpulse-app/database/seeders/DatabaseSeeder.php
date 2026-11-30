<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Demo data. Every account's password is "password" - change before any real use. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $make = fn (string $idn, string $name, string $role) => User::create([
            'id_number' => $idn, 'full_name' => $name, 'email' => strtolower($idn) . '@example.test',
            'password_hash' => 'password', 'role' => $role,
        ]);

        $make('ADMIN001', 'System Administrator', User::ADMIN);
        $make('COORD001', 'Department Coordinator', User::COORDINATOR);
        $inst1 = $make('INST001', 'Instructor One', User::INSTRUCTOR);
        $inst2 = $make('INST002', 'Instructor Two', User::INSTRUCTOR);

        $sections = [
            Section::create(['instructor_id' => $inst1->user_id, 'section_code' => 'BSCS-3A', 'subject_title' => 'Web Systems and Technologies 2', 'term' => '1st Sem 2026-2027']),
            Section::create(['instructor_id' => $inst2->user_id, 'section_code' => 'BSCS-3B', 'subject_title' => 'Web Systems and Technologies 2', 'term' => '1st Sem 2026-2027']),
        ];

        $n = 1;
        foreach ($sections as $si => $section) {
            $students = collect();
            for ($i = 1; $i <= 15; $i++, $n++) {
                $role = $i === 1 ? User::CLASS_REP : User::STUDENT;
                $students->push($make(sprintf('STU%03d', $n), "Student $n", $role));
            }
            $section->students()->attach($students->pluck('user_id')->all());

            // Three project groups of five per section.
            foreach ([1, 2, 3] as $g) {
                $group = Group::create(['section_id' => $section->section_id, 'group_name' => "Group $g"]);
                $group->students()->attach($students->slice(($g - 1) * 5, 5)->pluck('user_id')->all());
            }
        }
    }
}
