<?php

namespace App\Http\Controllers;

use App\Models\CampaignMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TrackingController extends Controller
{
    /** 1x1 transparent GIF returned by the open-tracking pixel. */
    private const PIXEL = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    public function openings(CampaignMail $mail): Response
    {
        if ($mail->campaign->track_open) {
            $mail->increment('openings');
        }

        return response(base64_decode(self::PIXEL), 200, [
            'Content-Type' => 'image/gif',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    public function clicks(Request $request, CampaignMail $mail): RedirectResponse
    {
        if ($mail->campaign->track_click) {
            $mail->increment('clicks');
        }

        // The destination is part of the signed URL, so it cannot be tampered with.
        return redirect()->away($request->query('f'));
    }
}
