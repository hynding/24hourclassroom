<?php

namespace Database\Seeders\Curriculum;

use App\Enums\QuestionType;
use App\Support\MathText;
use App\Support\QuestionRules;
use App\Support\SafeSvg;
use App\Support\TestDraftValidator;
use Database\Seeders\ApLiterature\Lint;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * The content lint for a seeded course. Every rule here is one the seeder's
 * validator does NOT enforce: provenance, rationale quality, spiral review,
 * duplicates, attribution. Each rule returns its failures as readable lines
 * (empty = clean) so the Pest suite and an author checking a draft unit see
 * the same messages.
 */
final class ContentLint
{
    public function __construct(private readonly Course $course) {}

    /** Every rule, keyed by name. @return array<string, list<string>> */
    public function all(): array
    {
        $out = [];
        foreach (self::RULES as $rule) {
            $out[$rule] = $this->{$rule}();
        }

        return $out;
    }

    public const RULES = ['weeks', 'items', 'spiralReview', 'typeMix', 'stimulusSets', 'unitExams', 'attribution', 'flashcards', 'figures', 'texts'];

    /** A `[min, max]` setting from course.yaml's `lint:` block. @param array{int, int} $default @return array{int, int} */
    private function range(string $key, array $default): array
    {
        $value = $this->course->lintSetting($key, $default);

        return is_array($value) && count($value) === 2 ? [(int) $value[0], (int) $value[1]] : $default;
    }

    /**
     * A course that quotes public-domain texts (`texts: true` in its lint
     * block, as the elementary reading courses do): every week lists the
     * texts it quotes (author, title, year, an https link to an allowed
     * host; an empty list when the week is all original writing), and every
     * item's `source` is one of `original_sources` or names its work with
     * the publication year in parentheses, never after
     * Lint::PUBLIC_DOMAIN_THROUGH. The words themselves are checked against
     * the full texts outside the suite (the build's quote checker).
     *
     * @return list<string>
     */
    public function texts(): array
    {
        if ($this->course->lintSetting('texts', false) !== true) {
            return [];
        }
        $hosts = [...Lint::TEXT_HOSTS, ...(array) $this->course->lintSetting('text_hosts', [])];
        $errors = [];
        foreach ($this->course->ownWeeks() as ['file' => $file, 'data' => $data]) {
            $where = $this->where($file);
            if (! array_key_exists('texts', $data) || ! is_array($data['texts'])) {
                $errors[] = "{$where}: missing `texts` (a list; empty when the week quotes nothing)";

                continue;
            }
            foreach (array_values($data['texts']) as $i => $text) {
                $at = "{$where} text #".($i + 1);
                foreach (['author', 'title', 'year', 'url'] as $key) {
                    if (empty($text[$key])) {
                        $errors[] = "{$at}: missing `{$key}`";

                        continue 2;
                    }
                }
                if ((int) $text['year'] > Lint::PUBLIC_DOMAIN_THROUGH) {
                    $errors[] = "{$at}: {$text['title']} ({$text['year']}) is too recent to be in the public domain";
                }
                if (! str_starts_with((string) $text['url'], 'https://') || ! in_array(parse_url((string) $text['url'], PHP_URL_HOST), $hosts, true)) {
                    $errors[] = "{$at}: url {$text['url']} is not an https link to an allowed host";
                }
            }
        }
        $original = array_map(fn ($s) => mb_strtolower(trim((string) $s)), (array) $this->course->lintSetting('original_sources', []));
        foreach ($this->tests() as ['file' => $file, 'questions' => $questions]) {
            foreach ($questions as $i => $q) {
                $source = trim((string) ($q['source'] ?? ''));
                $at = $this->where($file).' #'.($i + 1);
                if ($source === '' || in_array(mb_strtolower($source), $original, true)) {
                    continue; // items() reports an empty source
                }
                if (! preg_match_all('/\([^()]*?\b(1[0-9]{3})\)/', $source, $m)) {
                    $errors[] = "{$at}: source `{$source}` needs the work's year in parentheses, or one of original_sources";

                    continue;
                }
                foreach ($m[1] as $year) {
                    if ((int) $year > Lint::PUBLIC_DOMAIN_THROUGH) {
                        $errors[] = "{$at}: source `{$source}` is too recent to be in the public domain";
                    }
                }
            }
        }

        return $errors;
    }

    /** Each quiz and unit exam shows at least `figures_per_test` pictures (0, the default, turns this off). @return list<string> */
    public function figures(): array
    {
        $min = (int) $this->course->lintSetting('figures_per_test', 0);
        if ($min < 1) {
            return [];
        }
        $errors = [];
        foreach ($this->tests() as ['file' => $file, 'label' => $label, 'questions' => $questions]) {
            $n = count(array_filter($questions, fn ($q) => is_array($q) && filled($q['figure'] ?? null)));
            if ($n < $min) {
                $errors[] = $this->where($file).": {$label} has {$n} pictures (want {$min}+)";
            }
        }

        return $errors;
    }

    /** Every test in the course: quizzes, unit exams, the practice exam. @return list<array{file: string, label: string, questions: list<array<string, mixed>>}> */
    public function tests(): array
    {
        $out = [];
        foreach ($this->course->ownWeeks() as $week => ['file' => $file, 'data' => $data]) {
            if (isset($data['quiz'])) {
                $out[] = ['file' => $file, 'label' => "week {$week} quiz", 'questions' => array_values((array) ($data['quiz']['questions'] ?? []))];
            }
        }
        foreach ($this->course->unitExams() as $unit => ['file' => $file, 'data' => $data]) {
            $out[] = ['file' => $file, 'label' => "unit {$unit} exam", 'questions' => array_values((array) ($data['questions'] ?? []))];
        }
        if ($exam = $this->course->practiceExam()) {
            $out[] = ['file' => $exam['file'], 'label' => 'practice exam', 'questions' => array_values((array) ($exam['data']['questions'] ?? []))];
        }

        return $out;
    }

    /** Every week file has a guide, 25-40 cards and a 20-25 question quiz; weeks are contiguous from week 1. @return list<string> */
    public function weeks(): array
    {
        $c = $this->course;
        $weeks = $c->weeks();
        $errors = [];
        if ($weeks === []) {
            return ['no week files yet'];
        }
        if (array_keys($weeks) !== range(1, count($weeks))) {
            $errors[] = 'weeks are not contiguous from week 1: '.implode(', ', array_keys($weeks));
        }

        foreach ($weeks as $week => ['file' => $file, 'data' => $data]) {
            $where = $this->where($file);
            if (Course::isReuse($data)) {
                $errors = [...$errors, ...$this->reuseWeek($week, $where, $data)];

                continue;
            }
            foreach (['title', 'topics', 'guide', 'flashcards', 'quiz'] as $key) {
                if (! array_key_exists($key, $data)) {
                    $errors[] = "{$where}: missing `{$key}`";
                }
            }
            if (isset($data['guide']) && ! is_file("{$c->dir}/{$data['guide']}")) {
                $errors[] = "{$where}: guide {$data['guide']} is missing";
            }
            [$cardMin, $cardMax] = $this->range('cards', [25, 40]);
            $cards = count((array) ($data['flashcards'] ?? []));
            if ($cards < $cardMin || $cards > $cardMax) {
                $errors[] = "{$where}: {$cards} cards (want {$cardMin}-{$cardMax})";
            }
            [$quizMin, $quizMax] = $this->range('quiz_items', [20, 25]);
            $n = count((array) ($data['quiz']['questions'] ?? []));
            if ($n < $quizMin || $n > $quizMax) {
                $errors[] = "{$where}: {$n} quiz questions (want {$quizMin}-{$quizMax})";
            }
            if ($c->unitForWeek($week) === null) {
                $errors[] = "{$where}: week {$week} is not in any unit";
            }
            foreach ((array) ($data['topics'] ?? []) as $code) {
                if (! array_key_exists((string) $code, $c->topics())) {
                    $errors[] = "{$where}: topic {$code} is not in course.yaml";
                }
            }
        }

        return [...$errors, ...$this->reuseCoverage()];
    }

    /**
     * A course built on another reuses each of the base's weeks exactly
     * once, and a unit reuses the base's exam only where it has none of its
     * own and the base has one.
     *
     * @return list<string>
     */
    private function reuseCoverage(): array
    {
        $c = $this->course;
        $errors = [];
        $exams = $c->unitExams();
        foreach ($c->config['units'] as $unit) {
            if (empty($unit['reuse_unit_exam'])) {
                continue;
            }
            if ($c->base === null) {
                $errors[] = "unit {$unit['number']}: `reuse_unit_exam` but course.yaml has no `builds_on`";
            } elseif (isset($exams[(int) $unit['number']])) {
                $errors[] = "unit {$unit['number']}: reuses the base exam and has its own unit-exam.yaml";
            } elseif (! isset($c->base->unitExams()[(int) $unit['number']])) {
                $errors[] = "unit {$unit['number']}: {$c->base->prefix} has no unit {$unit['number']} exam to reuse";
            }
        }
        if ($c->base === null) {
            return $errors;
        }

        $usedBy = [];
        foreach ($c->weeks() as $week => ['data' => $data]) {
            if (! Course::isReuse($data)) {
                continue;
            }
            foreach ($c->reusedWeeks($data) as $w) {
                if (isset($usedBy[$w])) {
                    $errors[] = "week {$week} reuses {$c->base->prefix} week {$w}, already reused by week {$usedBy[$w]}";
                }
                $usedBy[$w] ??= $week;
            }
        }
        foreach (array_keys($c->base->ownWeeks()) as $w) {
            if (! isset($usedBy[$w])) {
                $errors[] = "{$c->base->prefix} week {$w} is reused by no week";
            }
        }

        return $errors;
    }

    /**
     * A reuse week names base-course weeks that exist and belong to the same
     * unit number, and carries no content of its own.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function reuseWeek(int $week, string $where, array $data): array
    {
        $c = $this->course;
        if ($c->base === null) {
            return ["{$where}: reuses weeks but course.yaml has no `builds_on`"];
        }
        $errors = [];
        foreach (['topics', 'guide', 'flashcards', 'quiz'] as $key) {
            if (array_key_exists($key, $data)) {
                $errors[] = "{$where}: a reuse week carries no `{$key}` of its own";
            }
        }
        $reused = $c->reusedWeeks($data);
        if ($reused === []) {
            $errors[] = "{$where}: `reuse` lists no weeks";
        }
        $baseWeeks = $c->base->weeks();
        $unit = $c->unitForWeek($week);
        foreach ($reused as $w) {
            if (! isset($baseWeeks[$w])) {
                $errors[] = "{$where}: {$c->base->prefix} has no week {$w}";
            } elseif ((int) ($c->base->unitForWeek($w)['number'] ?? 0) !== (int) ($unit['number'] ?? -1)) {
                $errors[] = "{$where}: {$c->base->prefix} week {$w} is not in unit ".($unit['number'] ?? '?');
            }
        }

        return $errors;
    }

    /** Every item parses, has provenance, a valid shape and the required rationales; no duplicate slugs or prompts. @return list<string> */
    public function items(): array
    {
        $topics = $this->course->topics();
        $slugs = [];
        $prompts = [];
        $errors = [];

        // A course built on another may not repeat its prompts either.
        if ($this->course->base !== null) {
            foreach ((new self($this->course->base))->tests() as ['label' => $label, 'questions' => $questions]) {
                foreach ($questions as $i => $q) {
                    $key = mb_strtolower(preg_replace('/\s+/', ' ', trim(rtrim((string) ($q['stimulus'] ?? ''))."\n".rtrim((string) ($q['prompt'] ?? '')))));
                    $prompts[$key] = $this->course->base->prefix." {$label} #".($i + 1);
                }
            }
        }

        foreach ($this->tests() as ['file' => $file, 'label' => $label, 'questions' => $questions]) {
            if (count($questions) > 100) {
                $errors[] = "{$label} has more than 100 questions";
            }
            $bodies = [];
            foreach ($questions as $i => $raw) {
                $at = $this->where($file).' #'.($i + 1);
                try {
                    $shaped = Course::shapeQuestion((array) $raw, $file, $i + 1);
                } catch (RuntimeException $e) {
                    $errors[] = $e->getMessage();

                    continue;
                }
                $q = $shaped['question'];
                $where = "{$at} ({$shaped['slug']})";

                if (! preg_match('/^[a-z0-9-]+$/', $shaped['slug'])) {
                    $errors[] = "{$where}: slug must be lowercase letters, digits and hyphens";
                }
                if (isset($slugs[$shaped['slug']])) {
                    $errors[] = "{$where}: duplicate slug (also {$slugs[$shaped['slug']]})";
                }
                $slugs[$shaped['slug']] = $at;
                if (trim($shaped['source']) === '') {
                    $errors[] = "{$where}: empty source";
                }
                if (! array_key_exists($shaped['topic_code'], $topics)) {
                    $errors[] = "{$where}: topic_code {$shaped['topic_code']} is not in course.yaml";
                }

                // A stem like "Which conclusion is best supported by the data?"
                // legitimately recurs under different stimuli; the pair must not.
                $key = mb_strtolower(preg_replace('/\s+/', ' ', trim(($q['stimulus'] ?? '')."\n".$q['prompt'])));
                if (isset($prompts[$key])) {
                    $errors[] = "{$where}: duplicate prompt (also {$prompts[$key]})";
                }
                $prompts[$key] = $at;

                if (array_key_exists('figure', $q)) {
                    $errors = [...$errors, ...$this->figure($where, (string) $q['figure'], (string) ($q['figure_alt'] ?? ''))];
                    unset($q['figure'], $q['figure_alt']);
                } elseif (array_key_exists('figure_alt', $q)) {
                    $errors[] = "{$where}: figure_alt without a figure";
                    unset($q['figure_alt']);
                }

                $written = [$q['stimulus'] ?? '', $q['prompt'] ?? '', $q['explanation'] ?? '', ...($q['options'] ?? []), ...($q['option_explanations'] ?? [])];
                foreach (array_unique(array_merge(...array_map(fn ($t) => MathText::unclosed(is_string($t) ? $t : ''), $written))) as $problem) {
                    $errors[] = "{$where}: {$problem}";
                }

                if ($shape = QuestionRules::shapeError($q)) {
                    $errors[] = "{$where}: {$shape}";

                    continue;
                }

                $type = QuestionType::from($q['type']);
                // A two-column proof's options are its reason bank: nothing to explain per option.
                if ($type->hasOptions() && $type !== QuestionType::ProofTable) {
                    if (! isset($q['option_explanations'])) {
                        $errors[] = "{$where}: option_explanations missing";
                    } elseif (count($q['option_explanations']) !== count($q['options'])) {
                        $errors[] = "{$where}: one rationale per option";
                    } else {
                        foreach ($q['option_explanations'] as $k => $r) {
                            $r = trim((string) $r);
                            if (mb_strlen($r) < 40) {
                                $errors[] = "{$where}: rationale {$k} is under 40 chars";
                            }
                            if (preg_match('/^(correct|incorrect)\.?$/i', $r)) {
                                $errors[] = "{$where}: rationale {$k} is boilerplate";
                            }
                        }
                    }
                    if (preg_match('/\b(all|none) of the above\b/i', implode(' ', $q['options']))) {
                        $errors[] = "{$where}: all/none of the above";
                    }
                    // Students see the options shuffled (the SPA's option-order.ts),
                    // so no text may point at an option by its letter.
                    $said = implode(' ', [...array_map('strval', $q['option_explanations'] ?? []), (string) ($q['explanation'] ?? '')]);
                    if (preg_match('/\b(?:choice|option|answer)s?\s+\(?[A-E]\)?(?=[\s,.;:\'’]|$)/', $said)) {
                        $errors[] = "{$where}: names an option by letter (options are shuffled)";
                    }
                }
                if (in_array($type, [QuestionType::FillBlank, QuestionType::ShortAnswer, QuestionType::LongAnswer, QuestionType::TrueFalse, QuestionType::Numeric, QuestionType::Expression, QuestionType::ProofOrder, QuestionType::ProofTable, QuestionType::Graph], true)
                    && trim((string) ($q['explanation'] ?? '')) === '') {
                    $errors[] = "{$where}: explanation missing";
                }
                if ($type === QuestionType::MultiSelect && ! ($q['partial_credit'] ?? false)) {
                    $errors[] = "{$where}: multi_select without partial_credit";
                }
                $bodies[] = $q;
            }

            // The whole body, through the same validator the seeder uses.
            try {
                TestDraftValidator::validate([
                    'title' => $label,
                    'subject' => $this->course->config['subject'],
                    'grade_level' => $this->course->config['grade_level'],
                    'questions' => $bodies,
                ]);
            } catch (ValidationException $e) {
                foreach ($e->errors() as $field => $messages) {
                    $errors[] = $this->where($file).": {$field}: ".implode(' ', $messages);
                }
            }
        }

        return $errors;
    }

    /**
     * A question picture: a safe file inside the course and alt text a
     * screen reader can use instead (15+ characters, and not "image of").
     *
     * @return list<string>
     */
    private function figure(string $where, string $path, string $alt): array
    {
        $errors = [];
        try {
            $file = Course::figureFile($this->course->dir, $path);
            $mime = Course::figureMime($path);
            if ($mime === 'image/svg+xml' && ($why = SafeSvg::problem((string) file_get_contents($file))) !== null) {
                $errors[] = "{$where}: figure {$path} {$why}";
            }
        } catch (RuntimeException $e) {
            $errors[] = "{$where}: ".$e->getMessage();
        }
        $alt = trim($alt);
        if (mb_strlen($alt) < 15) {
            $errors[] = "{$where}: figure_alt must describe the picture (15+ characters)";
        } elseif (preg_match('/^(an? )?(image|picture|figure|diagram) of\b/i', $alt)) {
            $errors[] = "{$where}: figure_alt should describe the picture, not start with \"image of\"";
        } elseif (mb_strlen($alt) > QuestionRules::FIGURE_ALT_MAX) {
            $errors[] = "{$where}: figure_alt is over ".QuestionRules::FIGURE_ALT_MAX.' characters';
        }

        return $errors;
    }

    /** From week 2 on, at least a quarter of each quiz is spiral review from an earlier week. @return list<string> */
    public function spiralReview(): array
    {
        $firstWeek = $this->course->topicFirstWeek();
        $errors = [];
        foreach ($this->course->ownWeeks() as $week => ['file' => $file, 'data' => $data]) {
            if ($week < 2) {
                continue;
            }
            $questions = array_values((array) ($data['quiz']['questions'] ?? []));
            $review = 0;
            foreach ($questions as $q) {
                if (($firstWeek[(string) ($q['topic_code'] ?? '')] ?? $week) < $week) {
                    $review++;
                }
            }
            $share = $review / max(1, count($questions));
            $want = (float) $this->course->lintSetting('spiral_share', 0.25);
            if ($share < $want) {
                $errors[] = sprintf('%s: %d of %d items (%.0f%%) are spiral review (want %.0f%%+)', $this->where($file), $review, count($questions), $share * 100, $want * 100);
            }
        }

        return $errors;
    }

    /** Every quiz mixes the item types the course calls for. @return list<string> */
    public function typeMix(): array
    {
        $want = (array) $this->course->lintSetting('type_mix', ['multiple_choice' => 10, 'multi_select' => 2, 'true_false' => 2, 'fill_blank' => 2, 'short_answer' => 2, 'long_answer' => 1]);
        $errors = [];
        foreach ($this->course->ownWeeks() as ['file' => $file, 'data' => $data]) {
            $types = array_count_values(array_map(fn ($q) => (string) ($q['type'] ?? ''), array_values((array) ($data['quiz']['questions'] ?? []))));
            foreach ($want as $type => $min) {
                if (($types[$type] ?? 0) < $min) {
                    $errors[] = sprintf('%s: %d %s (want %d+)', $this->where($file), $types[$type] ?? 0, $type, $min);
                }
            }
        }

        return $errors;
    }

    /** From week 4 on every quiz has a stimulus set of at least three consecutive items. @return list<string> */
    public function stimulusSets(): array
    {
        $errors = [];
        foreach ($this->course->ownWeeks() as $week => ['file' => $file, 'data' => $data]) {
            $min = (int) $this->course->lintSetting('stimulus_set', 3);
            if ($week < 4 || $min < 2) {
                continue;
            }
            $best = $this->longestStimulusRun(array_values((array) ($data['quiz']['questions'] ?? [])));
            if ($best < $min) {
                $errors[] = $this->where($file).": longest stimulus set is {$best} (want {$min}+)";
            }
        }

        return $errors;
    }

    /** Unit exams carry 40-50 items with two stimulus sets of three and both kinds of free response. @return list<string> */
    public function unitExams(): array
    {
        $errors = [];
        foreach ($this->course->unitExams() as $unit => ['file' => $file, 'data' => $data]) {
            $questions = array_values((array) ($data['questions'] ?? []));
            $n = count($questions);
            [$min, $max] = $this->range('unit_exam_items', [40, 50]);
            if ($n < $min || $n > $max) {
                $errors[] = "unit {$unit} exam: {$n} items (want {$min}-{$max})";
            }
            $types = array_count_values(array_map(fn ($q) => (string) ($q['type'] ?? ''), $questions));
            $needs = (array) $this->course->lintSetting('unit_exam_needs', ['short_answer', 'long_answer']);
            foreach ($needs as $type) {
                if (($types[$type] ?? 0) < 1) {
                    $errors[] = 'unit '.$unit.' exam: needs a '.implode(' and a ', $needs);

                    break;
                }
            }
            $wantSets = (int) $this->course->lintSetting('unit_exam_stimulus_sets', 2);
            $setSize = (int) $this->course->lintSetting('unit_exam_set_size', 3);

            $sets = 0;
            $previous = null;
            $run = 0;
            foreach ($questions as $q) {
                $s = trim((string) ($q['stimulus'] ?? ''));
                if ($s !== '' && $s === $previous) {
                    $run++;
                    if ($run === $setSize) {
                        $sets++;
                    }
                } else {
                    $run = $s !== '' ? 1 : 0;
                }
                $previous = $s;
            }
            if ($sets < $wantSets) {
                $errors[] = "unit {$unit} exam: {$sets} stimulus sets of {$setSize} (want {$wantSets}+)";
            }
        }

        return $errors;
    }

    /** Every guide and summary is 600+ words and ends with the attribution block; ATTRIBUTION.md exists. @return list<string> */
    public function attribution(): array
    {
        $c = $this->course;
        $files = [];
        foreach ($c->ownWeeks() as ['data' => $data]) {
            if (isset($data['guide'])) {
                $files[] = "{$c->dir}/{$data['guide']}";
            }
        }
        $files = [...$files, ...array_values($c->unitSummaries())];
        if ($guide = $c->examPrepGuide()) {
            $files[] = $guide;
        }

        $errors = [];
        foreach ($files as $file) {
            if (! is_file($file)) {
                continue; // weeks() reports a missing guide
            }
            $body = (string) file_get_contents($file);
            if (! $c->endsWithAttribution($body)) {
                $errors[] = basename($file).' lacks the attribution block ('.implode(' + ', $c->attributionMarkers()).' in its last 1,200 characters)';
            }
            $errors = [...$errors, ...self::tableRows(basename($file), $body)];
            foreach (MathText::unclosed($body) as $problem) {
                $errors[] = basename($file).": {$problem}";
            }
            $words = str_word_count(strip_tags($body));
            $minWords = (int) $this->course->lintSetting('guide_min_words', 600);
            if ($words < $minWords) {
                $errors[] = basename($file)." is only {$words} words (want {$minWords}+)";
            }
        }
        if (! is_file("{$c->dir}/ATTRIBUTION.md")) {
            $errors[] = 'ATTRIBUTION.md is missing';
        } else {
            $errors = [...$errors, ...self::licence($c->dir, (string) ($c->config['description'] ?? ''))];
        }

        return $errors;
    }

    /**
     * Every table row has as many cells as its divider row. rich-text splits
     * cells on a bare `|`, so an absolute value inside a cell must be written
     * `\\|x\\|`, or the row grows a column.
     *
     * @return list<string>
     */
    public static function tableRows(string $name, string $body): array
    {
        $cells = function (string $row): int {
            $r = trim($row);
            $r = str_starts_with($r, '|') ? substr($r, 1) : $r;
            $r = (str_ends_with($r, '|') && ! str_ends_with($r, '\\|')) ? substr($r, 0, -1) : $r;

            return count(preg_split('/(?<!\\\\)\\|/', $r));
        };
        $errors = [];
        $lines = explode("\n", $body);
        $want = null;
        foreach ($lines as $i => $line) {
            if (! str_starts_with($line, '|')) {
                $want = null;

                continue;
            }
            if ($want === null && isset($lines[$i + 1]) && preg_match('/^\\|[\\s:|-]+$/', rtrim($lines[$i + 1]))) {
                $want = $cells($lines[$i + 1]);
            }
            if ($want !== null && $cells($line) !== $want) {
                $errors[] = sprintf('%s line %d: a table row with %d cells, not %d (escape a bar inside a cell as \\|)', $name, $i + 1, $cells($line), $want);
            }
        }

        return $errors;
    }

    /**
     * The courses' own writing is CC BY 4.0 (owner's decision, 2026-10-19):
     * ATTRIBUTION.md states it under `## Licence` and the course page says
     * so in its description. Shared with the AP Literature lint.
     *
     * @return list<string>
     */
    public static function licence(string $dir, string $description): array
    {
        $errors = [];
        $attribution = (string) @file_get_contents("{$dir}/ATTRIBUTION.md");
        if (! preg_match('/^## Licence\n(?:(?!^## ).)*CC BY 4\.0/ms', $attribution)) {
            $errors[] = 'ATTRIBUTION.md lacks a `## Licence` section naming CC BY 4.0';
        }
        if (! str_contains($description, 'CC BY 4.0')) {
            $errors[] = 'course.yaml `description` does not say the course is CC BY 4.0';
        }

        return $errors;
    }

    /** No card repeats an earlier front; every card has a back. @return list<string> */
    public function flashcards(): array
    {
        // A course built on another may not repeat its cards either.
        $seen = [];
        foreach ($this->course->base?->ownWeeks() ?? [] as $week => ['data' => $data]) {
            foreach ((array) ($data['flashcards'] ?? []) as $card) {
                $seen[mb_strtolower(trim((string) ($card['front'] ?? '')))] = $this->course->base->prefix." week {$week}";
            }
        }
        $errors = [];
        foreach ($this->course->ownWeeks() as $week => ['file' => $file, 'data' => $data]) {
            foreach ((array) ($data['flashcards'] ?? []) as $i => $card) {
                $front = mb_strtolower(trim((string) ($card['front'] ?? '')));
                $where = $this->where($file).' card #'.($i + 1);
                if (isset($seen[$front])) {
                    $errors[] = "{$where} repeats week {$seen[$front]}'s '{$front}'";
                }
                $seen[$front] = $week;
                if (trim((string) ($card['back'] ?? '')) === '') {
                    $errors[] = "{$where} has no back";
                }
            }
        }

        return $errors;
    }

    /** @param list<array<string, mixed>> $questions */
    private function longestStimulusRun(array $questions): int
    {
        $run = 0;
        $best = 0;
        $previous = null;
        foreach ($questions as $q) {
            $s = trim((string) ($q['stimulus'] ?? ''));
            $run = ($s !== '' && $s === $previous) ? $run + 1 : ($s !== '' ? 1 : 0);
            $best = max($best, $run);
            $previous = $s;
        }

        return $best;
    }

    private function where(string $file): string
    {
        return basename(dirname($file)).'/'.basename($file);
    }
}
