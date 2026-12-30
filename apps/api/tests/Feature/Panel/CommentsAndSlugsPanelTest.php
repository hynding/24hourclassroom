<?php

use App\Enums\CommentStatus;
use App\Enums\Role;
use App\Enums\SlugKind;
use App\Enums\SlugStatus;
use App\Filament\Pages\CourseAddresses;
use App\Filament\Resources\Comments\Pages\ListComments;
use App\Filament\Resources\UrlSlugs\Pages\ListUrlSlugs;
use App\Filament\Widgets\SiteCourseAddresses;
use App\Models\Comment;
use App\Models\UrlSlug;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

/*
 * The panel's twin of tests/Feature/Admin/CommentAdminTest.php and the
 * admin half of the slug tests (/admin/comments, /admin/slugs).
 */

beforeEach(function () {
    Filament::setCurrentPanel('panel');
    $this->admin = User::factory()->create(['role' => Role::Admin]);
    $this->actingAs($this->admin);
});

function panelComment(array $attrs): Comment
{
    return Comment::forceCreate(array_merge([
        'user_id' => aStudent()->id,
        'body' => 'A comment',
        'status' => CommentStatus::Approved,
    ], $attrs));
}

it('lists every comment, deleted ones too, and searches body and commenter', function () {
    $teacher = aTeacher();
    $test = aTestWithQuestions($teacher, 1, ['visibility' => 'public', 'published_at' => now(), 'title' => 'Volcanoes']);
    $writer = aStudent(['name' => 'Zed Writer']);
    $live = panelComment(['test_id' => $test->id, 'body' => 'Lava is hot', 'user_id' => $writer->id]);
    $gone = panelComment(['test_id' => $test->id, 'body' => 'Spam here']);
    $gone->delete();

    Livewire::test(ListComments::class)
        ->assertCanSeeTableRecords([$live])
        ->assertCanNotSeeTableRecords([$gone])
        ->filterTable('trashed', true)->assertCanSeeTableRecords([$live, $gone])
        ->filterTable('trashed', false)->assertCanSeeTableRecords([$gone])->assertCanNotSeeTableRecords([$live]);

    Livewire::test(ListComments::class)->searchTable('lava')->assertCanSeeTableRecords([$live])->assertCountTableRecords(1);
    Livewire::test(ListComments::class)->searchTable('Zed')->assertCanSeeTableRecords([$live])->assertCountTableRecords(1);
});

it('filters by status and by the kind of target', function () {
    $teacher = aTeacher();
    $test = aTestWithQuestions($teacher, 1, ['visibility' => 'public', 'published_at' => now()]);
    $course = aCourse($teacher, [], ['visibility' => 'public', 'published_at' => now()]);
    $onTest = panelComment(['test_id' => $test->id]);
    $pending = panelComment(['course_id' => $course->id, 'status' => CommentStatus::Pending]);

    Livewire::test(ListComments::class)->filterTable('status', 'pending')
        ->assertCanSeeTableRecords([$pending])->assertCanNotSeeTableRecords([$onTest]);
    Livewire::test(ListComments::class)->filterTable('target', 'test')
        ->assertCanSeeTableRecords([$onTest])->assertCanNotSeeTableRecords([$pending]);
    Livewire::test(ListComments::class)->filterTable('target', 'course')
        ->assertCanSeeTableRecords([$pending])->assertCanNotSeeTableRecords([$onTest]);
});

it('approves and denies on a course discussion only, and an approved reply sends its held-back notice', function () {
    $teacher = aTeacher();
    $course = aCourse($teacher, [], ['visibility' => 'public', 'published_at' => now()]);
    $asker = aStudent();
    $question = panelComment(['course_id' => $course->id, 'user_id' => $asker->id]);
    $reply = panelComment(['course_id' => $course->id, 'parent_id' => $question->id, 'status' => CommentStatus::Pending]);
    $test = aTestWithQuestions($teacher, 1, ['visibility' => 'public', 'published_at' => now()]);
    $elsewhere = panelComment(['test_id' => $test->id]);

    Livewire::test(ListComments::class)->callTableAction('approve', $reply);
    expect($reply->fresh()->status)->toBe(CommentStatus::Approved)
        ->and($asker->notifications()->count())->toBe(1);

    Livewire::test(ListComments::class)->callTableAction('deny', $reply);
    expect($reply->fresh()->status)->toBe(CommentStatus::Denied);

    expect(Gate::allows('approveAction', $elsewhere))->toBeFalse()
        ->and(Gate::allows('denyAction', $elsewhere))->toBeFalse();
    Livewire::test(ListComments::class)->assertTableActionHidden('approve', $elsewhere);
});

it('deletes softly with the replies, and restores them together', function () {
    $teacher = aTeacher();
    $test = aTestWithQuestions($teacher, 1, ['visibility' => 'public', 'published_at' => now()]);
    $parent = panelComment(['test_id' => $test->id]);
    $reply = panelComment(['test_id' => $test->id, 'parent_id' => $parent->id]);

    Livewire::test(ListComments::class)->callTableAction('remove', $parent);
    expect($parent->fresh()->trashed())->toBeTrue()->and($reply->fresh()->trashed())->toBeTrue();

    Livewire::test(ListComments::class)->filterTable('trashed', false)->callTableAction('restore', $reply)
        ->assertNotified('Restore the comment it replies to first.');
    expect($reply->fresh()->trashed())->toBeTrue();

    Livewire::test(ListComments::class)->filterTable('trashed', false)->callTableAction('restore', $parent);
    expect($parent->fresh()->trashed())->toBeFalse()->and($reply->fresh()->trashed())->toBeFalse();
});

it('approves and declines a pending teacher handle', function () {
    $teacher = aTeacher();
    $pending = UrlSlug::forceCreate(['kind' => SlugKind::Teacher, 'scope_id' => 0, 'slug' => 'ms-frizzle', 'user_id' => $teacher->id, 'status' => SlugStatus::Pending]);
    $other = UrlSlug::forceCreate(['kind' => SlugKind::Teacher, 'scope_id' => 0, 'slug' => 'bad-name', 'user_id' => aTeacher()->id, 'status' => SlugStatus::Pending]);

    Livewire::test(ListUrlSlugs::class)->assertCanSeeTableRecords([$pending, $other])
        ->callTableAction('approve', $pending)
        ->callTableAction('reject', $other);

    expect($pending->fresh()->status)->toBe(SlugStatus::Approved)
        ->and($pending->fresh()->reviewed_by)->toBe($this->admin->id)
        ->and($other->fresh()->status)->toBe(SlugStatus::Rejected);
    Livewire::test(ListUrlSlugs::class)->assertTableActionHidden('approve', $pending->fresh());
});

it('sets and retires a course\'s site address, and refuses a bad one', function () {
    $course = aCourse(aTeacher(), [], ['title' => 'Volcanology']);

    Livewire::test(CourseAddresses::class)
        ->callAction('setSiteAddress', ['courseId' => $course->id, 'slug' => 'Volcanology'])
        ->assertNotified('Volcanology is at /courses/volcanology.');
    expect(\App\Support\Slugs::siteSlug($course))->toBe('volcanology');

    Livewire::test(CourseAddresses::class)
        ->callAction('setSiteAddress', ['courseId' => $course->id, 'slug' => 'no spaces!'])
        ->assertNotified();
    expect(\App\Support\Slugs::siteSlug($course))->toBe('volcanology');

    Livewire::test(CourseAddresses::class)->callAction('setSiteAddress', ['courseId' => $course->id, 'slug' => '']);
    expect(\App\Support\Slugs::siteSlug($course))->toBeNull();

    // A retired address keeps resolving, so the page's table still lists it.
    Livewire::test(SiteCourseAddresses::class)->assertSee('/courses/volcanology')->assertSee('retired');
});

it('refuses comment and slug actions to every other role', function () {
    $comment = panelComment(['course_id' => aCourse(aTeacher(), [], ['visibility' => 'public'])->id, 'status' => CommentStatus::Pending]);
    $slug = UrlSlug::forceCreate(['kind' => SlugKind::Teacher, 'scope_id' => 0, 'slug' => 'ms-frizzle', 'user_id' => aTeacher()->id, 'status' => SlugStatus::Pending]);
    foreach (Role::cases() as $role) {
        if ($role === Role::Admin) {
            continue;
        }
        $user = User::factory()->create(['role' => $role]);
        foreach (['approveAction', 'denyAction', 'removeAction', 'restoreAction'] as $ability) {
            expect(Gate::forUser($user)->allows($ability, $comment))->toBeFalse();
        }
        foreach (['approveAction', 'rejectAction'] as $ability) {
            expect(Gate::forUser($user)->allows($ability, $slug))->toBeFalse();
        }
        $this->actingAs($user)->get(CourseAddresses::getUrl(panel: 'panel'))->assertForbidden();
    }
});
