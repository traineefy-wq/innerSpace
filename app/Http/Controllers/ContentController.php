<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/** Public content pages: topics, free exercises and helplines. Copy lives in config/innerspace.php. */
class ContentController extends Controller
{
    /** URL slug for a category key: work_stress -> work-stress. */
    public static function slugFor(string $key): string
    {
        return str_replace('_', '-', $key);
    }

    /** @return array<string, array<string, mixed>> keyed by slug */
    public static function topics(): array
    {
        $pages = config('innerspace.topic_pages', []);
        $topics = [];
        foreach (config('innerspace.categories', []) as $category) {
            if (! isset($pages[$category['key']])) {
                continue;
            }
            $slug = self::slugFor($category['key']);
            $topics[$slug] = $category + $pages[$category['key']] + ['slug' => $slug];
        }

        return $topics;
    }

    public function topicIndex(): View
    {
        return view('pages.topics', ['topics' => self::topics()]);
    }

    public function topic(string $slug): View
    {
        $topic = self::topics()[$slug] ?? null;
        abort_if($topic === null, 404);

        return view('pages.topic', [
            'topic' => $topic,
            'related' => collect(self::topics())->except($slug)->take(3),
        ]);
    }

    public function exerciseIndex(): View
    {
        return view('pages.exercises', ['exercises' => config('innerspace.exercises')]);
    }

    public function exercise(string $slug): View
    {
        $exercise = config('innerspace.exercises')[$slug] ?? null;
        abort_if($exercise === null, 404);

        return view('pages.exercise', [
            'slug' => $slug,
            'exercise' => $exercise,
            'others' => collect(config('innerspace.exercises'))->except($slug),
        ]);
    }

    public function helplines(): View
    {
        return view('pages.helplines', ['lines' => config('innerspace.helplines')]);
    }
}
