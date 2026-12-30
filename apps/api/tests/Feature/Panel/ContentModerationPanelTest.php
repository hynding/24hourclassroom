<?php

use App\Enums\Role;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Filament\Resources\Materials\Pages\ListMaterials;
use App\Filament\Resources\Tests\Pages\ListTests;
use App\Models\Course;
use App\Models\Material;
use App\Models\MaterialShare;
use App\Models\Test;
use App\Models\User;
use App\Notifications\CourseModerated;
use App\Notifications\MaterialModerated;
use App\Notifications\TestModerated;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * The panel's twin of tests/Feature/Admin/TestAdminTest.php,
 * AdminMaterialsTest.php and CourseAdminTest.php.
 */

beforeEach(function () {
    Storage::fake(config('materials.disk'));
    Filament::setCurrentPanel('panel');
    $this->actingAs(User::factory()->create(['role' => Role::Admin]));
});

it('lists private tests too, filters by visibility, searches them, unpublishes with a notice and deletes', function () {
    $author = aTeacher();
    $public = aTestWithQuestions($author, 2, ['visibility' => 'public', 'published_at' => now(), 'title' => 'Volcanoes']);
    $private = aTestWithQuestions($author, 1, ['title' => 'Private draft']);

    Livewire::test(ListTests::class)
        // Unlike the old admin's public-only lists: a reported private entry can be removed here.
        ->assertCanSeeTableRecords([$public, $private])
        ->filterTable('visibility', 'public')->assertCanSeeTableRecords([$public])->assertCanNotSeeTableRecords([$private])
        ->filterTable('visibility', 'private')->assertCanSeeTableRecords([$private])->assertCanNotSeeTableRecords([$public])
        ->resetTableFilters()
        ->assertSee($author->name)
        ->searchTable('volc')->assertCanSeeTableRecords([$public])
        ->searchTable('zzz')->assertCountTableRecords(0);

    Livewire::test(ListTests::class)->callTableAction('unpublish', $public)->assertNotified('Test unpublished.');
    expect($public->fresh()->visibility->value)->toBe('private')
        ->and($author->notifications()->first()->type)->toBe(TestModerated::class)
        ->and($author->notifications()->first()->data['test_title'])->toBe('Volcanoes');

    $again = aTestWithQuestions($author, 1, ['visibility' => 'public', 'published_at' => now()]);
    Livewire::test(ListTests::class)->callTableAction('remove', $again);
    expect(Test::find($again->id))->toBeNull();
});

it('counts a test\'s questions and a course\'s items', function () {
    $author = aTeacher();
    $quiz = aTestWithQuestions($author, 3, ['visibility' => 'public', 'published_at' => now()]);
    $course = aCourse($author, [$quiz], ['visibility' => 'public', 'published_at' => now()]);

    Livewire::test(ListTests::class)->assertTableColumnStateSet('questions_count', 3, $quiz);
    Livewire::test(ListCourses::class)->assertTableColumnStateSet('items_count', 1, $course);
});

it('lists private materials too, filters by visibility, unpublishes with the moderation notice', function () {
    $author = aTeacher();
    $public = aMaterial($author, ['visibility' => 'public', 'published_at' => now(), 'title' => 'Volcano handout', 'size_bytes' => 4096]);
    $private = aMaterial($author, ['title' => 'Private draft']);

    Livewire::test(ListMaterials::class)
        // Unlike the old admin's public-only lists: a reported private entry can be removed here.
        ->assertCanSeeTableRecords([$public, $private])
        ->filterTable('visibility', 'public')->assertCanSeeTableRecords([$public])->assertCanNotSeeTableRecords([$private])
        ->filterTable('visibility', 'private')->assertCanSeeTableRecords([$private])->assertCanNotSeeTableRecords([$public])
        ->resetTableFilters()
        ->searchTable('volc')->assertCanSeeTableRecords([$public])
        ->searchTable('zzz')->assertCountTableRecords(0);

    Livewire::test(ListMaterials::class)->callTableAction('unpublish', $public);
    $notice = $author->notifications()->first();
    expect($public->fresh()->visibility->value)->toBe('private')
        ->and($author->notifications()->count())->toBe(1)
        ->and($notice->type)->toBe(MaterialModerated::class)
        ->and($notice->data['material_id'])->toBe($public->id)
        ->and($notice->data['message'])->toBe('An administrator removed "Volcano handout" from the public library.')
        ->and($notice->data)->not->toHaveKey('user');
});

it('deletes a material with its file and shares, and tells nobody', function () {
    $author = aTeacher();
    $material = aMaterial($author, ['visibility' => 'public', 'published_at' => now()]);
    shareWith($material, aStudent());
    $path = $material->path;

    Livewire::test(ListMaterials::class)->callTableAction('remove', $material);

    expect(Material::find($material->id))->toBeNull()
        ->and(MaterialShare::count())->toBe(0)
        ->and($author->notifications()->count())->toBe(0);
    Storage::disk(config('materials.disk'))->assertMissing($path);
});

it('lists private courses too, unpublishes a course with a notice and leaves its tests be, and deletes the course alone', function () {
    $author = aTeacher();
    $quiz = aTestWithQuestions($author, 1, ['visibility' => 'public', 'published_at' => now()]);
    $public = aCourse($author, [$quiz], ['visibility' => 'public', 'published_at' => now(), 'title' => 'Volcanology']);
    $private = aCourse($author, [], ['title' => 'Private draft']);

    Livewire::test(ListCourses::class)
        // Unlike the old admin's public-only lists: a reported private entry can be removed here.
        ->assertCanSeeTableRecords([$public, $private])
        ->filterTable('visibility', 'public')->assertCanSeeTableRecords([$public])->assertCanNotSeeTableRecords([$private])
        ->filterTable('visibility', 'private')->assertCanSeeTableRecords([$private])->assertCanNotSeeTableRecords([$public])
        ->resetTableFilters()
        ->searchTable('volc')->assertCanSeeTableRecords([$public]);

    Livewire::test(ListCourses::class)->callTableAction('unpublish', $public);
    expect($public->fresh()->visibility->value)->toBe('private')
        ->and($author->notifications()->first()->type)->toBe(CourseModerated::class)
        ->and($author->notifications()->first()->data['course_title'])->toBe('Volcanology')
        ->and($quiz->fresh()->visibility->value)->toBe('public');

    $again = aCourse($author, [$quiz], ['visibility' => 'public', 'published_at' => now()]);
    Livewire::test(ListCourses::class)->callTableAction('remove', $again);
    expect(Course::find($again->id))->toBeNull()
        ->and(Test::find($quiz->id))->not->toBeNull();
});

it('offers unpublish only while the entry is public, and refuses it on the server otherwise', function () {
    $author = aTeacher();
    $private = aTestWithQuestions($author, 1, ['title' => 'Private draft']);

    expect(Gate::allows('unpublishAction', $private))->toBeFalse()
        ->and(Gate::allows('removeAction', $private))->toBeTrue();
});

it('refuses every moderation action to every other role', function () {
    $author = aTeacher();
    $test = aTestWithQuestions($author, 1, ['visibility' => 'public', 'published_at' => now()]);
    $material = aMaterial($author, ['visibility' => 'public', 'published_at' => now()]);
    $course = aCourse($author, [], ['visibility' => 'public', 'published_at' => now()]);

    foreach (Role::cases() as $role) {
        if ($role === Role::Admin) {
            continue;
        }
        $user = User::factory()->create(['role' => $role]);
        foreach ([$test, $material, $course] as $record) {
            foreach (['unpublishAction', 'removeAction'] as $ability) {
                expect(Gate::forUser($user)->allows($ability, $record))->toBeFalse("{$role->value} {$ability}");
            }
        }
    }
});
