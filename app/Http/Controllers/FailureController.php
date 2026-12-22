<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use RuntimeException;

class FailureController extends Controller
{
    /**
     * Fails on purpose with a 500, so the error shows in the Site's logs and requests.
     */
    public function store(): RedirectResponse
    {
        throw new RuntimeException('The demo failed this request on purpose.');
    }
}
