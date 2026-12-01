<?php

namespace App\Http\Controllers;

use App\Models\ContentVersion;
use App\Models\SiteSection;
use App\Services\SiteContent;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WebsiteController extends Controller
{
    public function __construct(private SiteContent $content) {}

    public function index()
    {
        return view('website.index', ['edited' => SiteSection::with('editor')->get()->keyBy('key')]);
    }

    private function section(string $key): array
    {
        return config("site.sections.{$key}") ?? abort(404);
    }

    public function edit(string $key)
    {
        return view('website.edit', [
            'key' => $key,
            'section' => $this->section($key),
            'data' => old('data', $this->content->get($key)),
            'versions' => ContentVersion::with('user')->where('key', $key)->latest('id')->limit(10)->get(),
        ]);
    }

    public function update(Request $request, string $key)
    {
        $this->section($key);

        // PHP silently drops fields past max_input_vars; refuse a cut-off form.
        if (! $request->boolean('_complete')) {
            throw ValidationException::withMessages(['data' => 'The form arrived incomplete, so nothing was saved. Ask your developer to raise max_input_vars.']);
        }

        $this->content->save($key, (array) $request->input('data', []));

        return redirect()->route('website.edit', $key)->with('status', 'Published. The website shows the change when it is next loaded.');
    }

    public function restore(string $key, ContentVersion $version)
    {
        $this->section($key);
        abort_unless($version->key === $key, 404);
        $this->content->save($key, $version->data, 'Restored an earlier version');

        return redirect()->route('website.edit', $key)->with('status', 'Earlier version published.');
    }

    public function reset(string $key)
    {
        $this->section($key);
        $this->content->save($key, $this->content->defaults()[$key], 'Reset to the original');

        return redirect()->route('website.edit', $key)->with('status', 'The original content is published again.');
    }

    /** Stores a picture and returns its address. SVG is refused: it can carry scripts. */
    public function upload(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'extensions:png,jpg,jpeg,webp', 'max:3072', 'dimensions:max_width=6000,max_height=6000']]);

        $file = $request->file('file');
        $name = Str::lower(Str::random(24)).'.'.($file->guessExtension() ?: 'jpg');
        $file->move(config('site.upload_dir'), $name);
        Audit::log('website.picture_uploaded', null, ['file' => $name]);

        return response()->json(['url' => "/uploads/{$name}"], 201);
    }
}
