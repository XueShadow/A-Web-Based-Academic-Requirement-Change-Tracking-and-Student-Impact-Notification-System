<?php

namespace Tests\Support;

use App\Models\Group;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Collection;

trait MakesFixtures
{
    protected function makeUser(string $role = 'student', array $overrides = []): User
    {
        $u = uniqid();

        return User::create(array_merge([
            'id_number' => "ID$u", 'full_name' => "User $u", 'email' => "$u@test.local",
            'password_hash' => 'secret123', 'role' => $role, 'is_active' => true,
        ], $overrides));
    }

    /** @return array{0: Section, 1: Collection} */
    protected function makeSection(User $instructor, int $students = 4): array
    {
        $section = Section::create([
            'instructor_id' => $instructor->user_id, 'section_code' => 'S' . uniqid(),
            'subject_title' => 'Test Subject', 'term' => 'T1',
        ]);
        $studs = collect(range(1, $students))->map(fn () => $this->makeUser());
        $section->students()->attach($studs->pluck('user_id')->all());

        return [$section, $studs];
    }

    protected function makeGroup(Section $section, Collection $members, string $name = 'Group 1'): Group
    {
        $g = Group::create(['section_id' => $section->section_id, 'group_name' => $name]);
        $g->students()->attach($members->pluck('user_id')->all());

        return $g;
    }

    protected function requirementPayload(Section $section, array $over = []): array
    {
        return array_merge([
            'section_id' => $section->section_id,
            'title' => 'Case Study 2',
            'instructions' => 'Write a 3-page case study.',
            'deadline' => '2026-12-15 17:00:00',
            'submission_format' => 'PDF',
            'submission_method' => 'Email',
        ], $over);
    }
}
