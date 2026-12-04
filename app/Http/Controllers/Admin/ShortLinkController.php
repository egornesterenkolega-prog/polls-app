<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShortLinkRequest;
use App\Models\Poll;
use App\Models\ShortLink;
use App\Services\ShortLinkService;

class ShortLinkController extends Controller
{
    public function index(Poll $poll)
    {
        $this->authorize('viewAny', ShortLink::class);

        // completions = withCount: без N+1.
        $links = $poll->shortLinks()->withCount('responses')->orderByDesc('id')->get();

        return view('admin.links.index', ['poll' => $poll, 'links' => $links, 'now' => now()]);
    }

    public function store(ShortLinkRequest $request, Poll $poll, ShortLinkService $service)
    {
        $link = $service->create($poll, $request->payload());

        // flash: уведомление исчезает после обновления страницы.
        return redirect()->route('admin.polls.links.index', $poll)
            ->with('success', 'Короткая ссылка создана.')
            ->with('created_link', $link->url());
    }

    public function toggle(Poll $poll, ShortLink $shortLink)
    {
        $this->authorize('update', $shortLink);
        $shortLink->update(['is_active' => ! $shortLink->is_active]);

        return back()->with('success', $shortLink->is_active ? 'Ссылка активирована.' : 'Ссылка деактивирована.');
    }

    public function destroy(Poll $poll, ShortLink $shortLink)
    {
        $this->authorize('delete', $shortLink);
        $shortLink->delete(); // мягкое удаление: ответы сохраняются, код не переиспользуется

        return back()->with('success', 'Ссылка удалена.');
    }
}
