<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class BookWebController extends Controller
{
    public function index(Request $request)
    {
        // 1. Make an internal request to API endpoint
        $apiRequest = Request::create('/api/books', 'GET', [
            'page' => $request->get('page', 1)
        ]);

        // Teruskan host/skema asli agar asset() di BookResource menghasilkan
        // URL yang benar (mis. http://localhost:8000/storage/... bukan
        // http://localhost/storage/... yang kehilangan port).
        $apiRequest->headers->set('Host', $request->getHttpHost());
        $apiRequest->server->set('HTTPS', $request->isSecure() ? 'on' : 'off');
        $apiRequest->headers->set('Accept', 'application/json');

        // 2. Make an internal request using `app()->handle()`.
        $apiResponse = app()->handle($apiRequest);

        // 3. Retrieve the JSON data from the API Controller response.
        $data = json_decode($apiResponse->getContent(), true);

        // 4. Extract the data
        $books = $data['data'] ?? [];
        $meta  = $data['meta'] ?? null;
        $links = $data['links'] ?? null;

        return view('books.index', compact('books', 'meta', 'links'));
    }
}
