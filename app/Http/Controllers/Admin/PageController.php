<?php

namespace App\Http\Controllers\Admin;

use App\Models\Page;
use Illuminate\Http\Request;

class PageController extends AdminController
{
    /**
     * Editable home page text (key => [label, default shown when blank]). The Go Euro Golf home page copies the
     * goeurogolf.com text in its views (home.blade.php, partials/geg/*), so there are no extra fields here today.
     */
    public const HOME_TEXT = [];

    public function index()
    {
        return view('admin.pages.index', ['pages' => Page::whereNot('key', 'thank-you')->orderBy('id')->get()]);
    }

    public function edit(Page $page)
    {
        return view('admin.pages.edit', ['page' => $page, 'homeText' => self::HOME_TEXT]);
    }

    public function update(Request $request, Page $page)
    {
        $this->versioned($page, fn () => $this->save($request, $page));

        return redirect()->route('admin.pages.edit', $page)->with('status', 'Page saved.');
    }

    /** Validates, sanitises and saves the form. Also used by History "Restore". */
    public function save(Request $request, Page $page): void
    {
        $this->stripBrandFromSeoTitle($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'content' => ['nullable', 'string', 'max:100000'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'text' => ['nullable', 'array'],
            'text.*' => ['nullable', 'string', 'max:500'],
        ] + $this->imageRules('hero'));

        $pageData = $page->data ?? [];
        if ($page->key === 'home') {
            foreach (array_keys(self::HOME_TEXT) as $k) {
                $pageData[$k] = $data['text'][$k] ?? '';
            }
            $pageData['hero_image'] = $this->handleImage($request, 'hero', $pageData['hero_image'] ?? null);
        }

        $page->update([
            'title' => $data['title'],
            'content' => $page->key === 'home' ? null : $this->clean($data['content'] ?? null),
            'data' => $pageData,
            'seo_title' => $data['seo_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'noindex' => $request->boolean('noindex'),
        ]);
    }
}
