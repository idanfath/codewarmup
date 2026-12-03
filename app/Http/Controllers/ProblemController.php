<?php

namespace App\Http\Controllers;

use Inertia\Response;

class ProblemController extends Controller
{
    public function index(): Response
    {
        return inertia('app/problems/index');
    }
}
