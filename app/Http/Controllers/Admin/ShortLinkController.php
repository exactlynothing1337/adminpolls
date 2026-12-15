<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShortLinkRequest;
use App\Models\Poll;
use App\Models\ShortLink;
use App\Services\ShortLinkService;

class ShortLinkController extends Controller
{
    public function index(Poll $poll)
    {
        return view('admin.links.index', [
            'poll' => $poll,
            'links' => $poll->links()->withCount('responses')->latest('id')->get(),
        ]);
    }

    public function store(ShortLinkRequest $request, Poll $poll, ShortLinkService $service)
    {
        $link = $service->create($poll, $request->payload());

        // flash живёт один запрос: после обновления страницы уведомление исчезает.
        return redirect()->route('admin.links.index', $poll)->with('created_link', $link->url());
    }

    public function toggle(Poll $poll, ShortLink $link)
    {
        $link->is_active = ! $link->is_active;
        $link->save();

        return back()->with('success', $link->is_active ? 'Ссылка активирована.' : 'Ссылка деактивирована.');
    }

    public function destroy(Poll $poll, ShortLink $link)
    {
        $link->delete();

        return back()->with('success', 'Ссылка удалена.');
    }
}
