<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Inertia\Inertia;

class BusinessProcessController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/BusinessProcess/Index');
    }
}
