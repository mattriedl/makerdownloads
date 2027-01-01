<?php

namespace App\Http\Controllers;

use App\Support\Tools;
use Illuminate\View\View;

/** Free maker tools (file converters, stencil maker). The work itself runs in the browser. */
class ToolController extends Controller
{
    public function index(): View
    {
        return view('tools.index', ['tools' => Tools::all()]);
    }

    public function show(string $tool): View
    {
        $found = Tools::find($tool);
        abort_unless($found, 404);

        $related = collect(Tools::all())->except($tool)
            ->sortByDesc(fn ($t) => $t['group'] === $found['group'])
            ->take(4)->all();

        return view('tools.show', ['tool' => $found, 'related' => $related]);
    }
}
