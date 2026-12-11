<?php

namespace App\Http\Controllers;

use App\Services\ClientAccessService;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request, ClientAccessService $access)
    {
        return response()->json([
            'data' => $access->authorizedClients($request->user()),
        ]);
    }
}
