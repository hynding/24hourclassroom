import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

import HeadingSmall from '@/components/heading-small';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Admin', href: '/admin/seeded-courses' }];

/** How often the page asks for news while a seed runs. */
const POLL_MS = 30_000;

type Run = {
    id: number;
    course: string;
    title: string;
    teacher: string | null;
    status: 'queued' | 'running' | 'succeeded' | 'failed';
    message: string | null;
    created_at: string | null;
    started_at: string | null;
    finished_at: string | null;
    log: string | null;
    shell: string | null;
};

type SeededCourse = {
    key: string;
    title: string;
    command: string;
    course: { id: number; owner: string | null; items: number; public: boolean } | null;
    last_run: Run | null;
};

type Props = {
    courses: SeededCourse[];
    live: Run | null;
    latest: Run | null;
    teacher: string | null;
    quota: { cap: number; used: number } | null;
    launcher: { available: boolean; php: string };
    notice: string | null;
    errors?: { teacher?: string; course?: string };
};

const STATUS: Record<Run['status'], string> = {
    queued: 'Starting',
    running: 'Running',
    succeeded: 'Done',
    failed: 'Failed',
};

function when(iso: string | null): string {
    return iso ? new Date(iso).toLocaleString() : '';
}

function RunPanel({ run, heading }: { run: Run; heading: string }) {
    return (
        <section className="space-y-2 rounded-md border p-4" aria-live="polite">
            <h3 className="font-medium">
                {heading}: {run.title} ({STATUS[run.status]})
            </h3>
            <p className="text-muted-foreground text-sm">
                For {run.teacher ?? 'a deleted account'}. Started {when(run.started_at ?? run.created_at)}
                {run.finished_at && `, finished ${when(run.finished_at)}`}.
            </p>
            {run.message && <p className="text-sm">{run.message}</p>}
            {run.log && run.log.trim() !== run.message?.trim() && (
                <pre className="bg-muted max-h-72 overflow-auto rounded p-2 text-xs whitespace-pre-wrap">{run.log}</pre>
            )}
            {run.status === 'failed' && run.shell && (
                <p className="text-sm">
                    Shell command: <code className="text-xs break-all">{run.shell}</code>
                </p>
            )}
        </section>
    );
}

export default function AdminSeededCourses({ courses, live, latest, teacher, quota, launcher, notice, errors }: Props) {
    const [email, setEmail] = useState(teacher ?? '');
    const [checked, setChecked] = useState(() => new Date());

    const liveId = live?.id;

    useEffect(() => {
        if (liveId === undefined) {
            return;
        }
        const timer = window.setInterval(() => {
            router.reload({ only: ['courses', 'live', 'latest', 'quota', 'notice'], onSuccess: () => setChecked(new Date()) });
        }, POLL_MS);

        return () => window.clearInterval(timer);
    }, [liveId]);

    const seed = (course: SeededCourse) => {
        const owner = course.course?.owner;
        const moving = owner && owner !== email ? ` It is now owned by ${owner}: its tests and materials move to ${email}.` : '';
        if (confirm(`Seed ${course.title} for ${email}?${moving} The course is created private.`)) {
            router.post('/admin/seeded-courses', { course: course.key, teacher: email }, { preserveScroll: true });
        }
    };

    const blocked = live !== null || !launcher.available || email.trim() === '';

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Admin: seeded courses" />
            <div className="space-y-6 px-4 py-6">
                <HeadingSmall
                    title="Seeded courses"
                    description="Seed one course at a time for a teacher. It runs in the background; this page checks every 30 seconds. Running a course again updates it in place."
                />
                {notice && <p className="text-sm">{notice}</p>}
                {!launcher.available && (
                    <p className="text-sm">
                        This server does not let PHP start background processes, so seeding from here is off. Run each row's shell command over SSH
                        instead, from the API folder.
                    </p>
                )}

                <div className="grid max-w-md gap-2">
                    <Label htmlFor="teacher">Teacher who will own the courses</Label>
                    <Input id="teacher" type="email" value={email} onChange={(e) => setEmail(e.target.value)} placeholder="teacher@example.com" />
                    <InputError message={errors?.teacher} />
                    {quota && (
                        <p className="text-muted-foreground text-sm">
                            That account has {quota.used} of {quota.cap} material files. A course needs about 70–75 (AP Calculus BC about 30 more on
                            top of AB). Raise the cap under Materials in{' '}
                            <a className="underline" href="/admin/site">
                                Site settings
                            </a>
                            .
                        </p>
                    )}
                    <p className="text-muted-foreground text-xs">
                        Command-line PHP: <code>{launcher.php}</code>
                    </p>
                </div>

                {live && <RunPanel run={live} heading="Now seeding" />}
                {live && <p className="text-muted-foreground text-xs">Last checked {checked.toLocaleTimeString()}.</p>}
                {!live && latest && <RunPanel run={latest} heading="Last seed" />}

                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead>
                            <tr className="border-b">
                                <th className="py-2 pr-4">Course</th>
                                <th className="py-2 pr-4">Owner</th>
                                <th className="py-2 pr-4">Items</th>
                                <th className="py-2 pr-4">Visibility</th>
                                <th className="py-2 pr-4">Last seed</th>
                                <th className="py-2">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            {courses.map((course) => (
                                <tr key={course.key} className="border-b">
                                    <td className="py-2 pr-4">{course.title}</td>
                                    <td className="py-2 pr-4">{course.course ? (course.course.owner ?? '') : 'Not seeded'}</td>
                                    <td className="py-2 pr-4">{course.course?.items ?? ''}</td>
                                    <td className="py-2 pr-4">{course.course ? (course.course.public ? 'Public' : 'Private') : ''}</td>
                                    <td className="py-2 pr-4">
                                        {course.last_run && (
                                            <span title={course.last_run.message ?? undefined}>
                                                {STATUS[course.last_run.status]} {when(course.last_run.finished_at ?? course.last_run.created_at)}
                                            </span>
                                        )}
                                    </td>
                                    <td className="py-2">
                                        {launcher.available ? (
                                            <Button size="sm" variant="outline" disabled={blocked} onClick={() => seed(course)}>
                                                {course.course ? 'Seed again' : 'Seed'}
                                            </Button>
                                        ) : (
                                            <code className="text-xs break-all">{`${launcher.php} artisan ${course.command} --teacher=${email || 'EMAIL'} --no-student --force`}</code>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <p className="text-muted-foreground text-sm">
                    Seeded courses start private. To publish one, sign in to the site as its owner, open the course and press Publish course.
                </p>
            </div>
        </AppLayout>
    );
}
