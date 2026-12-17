<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\PageResource;
use App\Models\Banner;
use App\Models\Page;
use App\Settings\SiteSettings;
use App\Support\Currency;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContentController extends Controller
{
    public function pages()
    {
        return PageResource::collection(Page::latest('updated_at')->paginate(30));
    }

    /** Create a page. `blocks` is the block builder array: [{"type": "text", "data": {"text": "..."}}]. */
    public function storePage(Request $request)
    {
        $page = Page::create($this->pageData($request));

        return (new PageResource($page))->response()->setStatusCode(201);
    }

    public function updatePage(Request $request, Page $page)
    {
        $page->update($this->pageData($request, $page));

        return new PageResource($page->fresh());
    }

    public function destroyPage(Page $page)
    {
        $page->delete();

        return response()->noContent();
    }

    public function banners()
    {
        return response()->json(['data' => Banner::latest()->get()]);
    }

    public function storeBanner(Request $request)
    {
        return response()->json(['data' => Banner::create($this->bannerData($request))], 201);
    }

    public function updateBanner(Request $request, Banner $banner)
    {
        $banner->update($this->bannerData($request, true));

        return response()->json(['data' => $banner->fresh()]);
    }

    public function destroyBanner(Banner $banner)
    {
        $banner->delete();

        return response()->noContent();
    }

    /** All site settings (admin view). */
    public function settings(SiteSettings $s)
    {
        return response()->json(['data' => $s->toArray()]);
    }

    /** Update any subset of settings. */
    public function updateSettings(Request $request, SiteSettings $s)
    {
        $data = $request->validate([
            'site_name' => 'sometimes|string|max:80', 'logo' => 'nullable|string|max:255', 'favicon' => 'nullable|string|max:255', 'hero_video' => 'nullable|url|max:255',
            'color_navy' => 'sometimes|regex:/^#[0-9A-Fa-f]{6}$/', 'color_teal' => 'sometimes|regex:/^#[0-9A-Fa-f]{6}$/',
            'color_sand' => 'sometimes|regex:/^#[0-9A-Fa-f]{6}$/', 'color_gold' => 'sometimes|regex:/^#[0-9A-Fa-f]{6}$/',
            'contact_email' => 'nullable|email', 'whatsapp' => 'nullable|string|max:30', 'default_currency' => ['sometimes', Rule::in(Currency::SUPPORTED)],
            'fx_rates' => 'sometimes|array', 'fx_rates.*' => 'numeric|gt:0', 'home_sections' => 'sometimes|array', 'footer_text' => 'nullable|string|max:500', 'cookie_text' => 'nullable|string|max:500',
        ]);
        foreach ($data as $key => $value) {
            $s->{$key} = $value;
        }
        $s->save();

        return response()->json(['data' => $s->toArray()]);
    }

    /** @return array<string, mixed> */
    private function pageData(Request $request, ?Page $page = null): array
    {
        $d = $request->validate([
            'slug' => [$page ? 'sometimes' : 'required', 'alpha_dash', Rule::unique('pages', 'slug')->ignore($page?->id)],
            'title' => [$page ? 'sometimes' : 'required', 'string', 'max:160'], 'kind' => ['sometimes', Rule::in(['page', 'guide'])],
            'is_published' => 'sometimes|boolean', 'meta_title' => 'nullable|string|max:70', 'meta_description' => 'nullable|string|max:170',
            'blocks' => 'sometimes|array', 'blocks.*.type' => 'required_with:blocks|string|max:30', 'blocks.*.data' => 'required_with:blocks|array',
        ]);
        if (isset($d['title'])) {
            $d['title'] = ['en' => $d['title']];
        }

        return $d;
    }

    /** @return array<string, mixed> */
    private function bannerData(Request $request, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'title' => [$req, 'string', 'max:120'], 'body' => 'nullable|string|max:500', 'link_url' => 'nullable|string|max:255',
            'position' => ['sometimes', Rule::in(['top', 'popup'])], 'style' => ['sometimes', Rule::in(['info', 'promo', 'warning'])],
            'is_active' => 'sometimes|boolean', 'starts_at' => 'nullable|date', 'ends_at' => 'nullable|date|after:starts_at',
            'target_paths' => 'nullable|array', 'target_paths.*' => 'string|max:255',
        ]);
    }
}
