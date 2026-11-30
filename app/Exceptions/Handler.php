<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // The whole form was bigger than PHP's post_max_size, so PHP threw the
        // data away. Send the user back with a clear message instead of a 413 page.
        $this->renderable(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, $request) {
            $limit = ini_get('post_max_size');
            $message = "Those photos are too large to upload together (the server limit is {$limit} per save). Try fewer or smaller photos at a time.";
            if ($request->expectsJson()) {
                return response()->json(['message' => $message, 'errors' => ['file' => [$message]]], 413);
            }
            return redirect()->back()->with('error', $message)->withErrors(['upload' => $message]);
        });
    }
}
