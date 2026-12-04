<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePreferencesRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class PreferencesController extends Controller
{
    public function update(UpdatePreferencesRequest $request): RedirectResponse|Response
    {
        $request->user()->update($request->validated());

        // The background time zone sync needs no page reload.
        return $request->expectsJson() ? response()->noContent() : back();
    }
}
