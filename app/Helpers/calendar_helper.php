<?php

if (! function_exists('google_calendar_url')) {
    /**
     * Build a Google Calendar "Add event" URL (opens in a new tab for the guest).
     */
    function google_calendar_url(
        string $title,
        string $date,
        ?string $startTime = null,
        ?string $endTime = null,
        string $details = '',
        string $location = ''
    ): string {
        $day = date('Ymd', strtotime($date));

        if ($startTime !== null && $startTime !== '') {
            $start = $day . 'T' . preg_replace('/\D/', '', substr($startTime . '00', 0, 8));
            if ($endTime !== null && $endTime !== '') {
                $end = $day . 'T' . preg_replace('/\D/', '', substr($endTime . '00', 0, 8));
            } else {
                // Default 2-hour block if end time missing
                $endTs = strtotime($date . ' ' . $startTime) + 2 * 3600;
                $end   = date('Ymd\THis', $endTs);
            }
            $dates = $start . '/' . $end;
        } else {
            // All-day event (Google end date is exclusive)
            $next  = date('Ymd', strtotime($date . ' +1 day'));
            $dates = $day . '/' . $next;
        }

        $query = http_build_query([
            'action'   => 'TEMPLATE',
            'text'     => $title,
            'dates'    => $dates,
            'details'  => $details,
            'location' => $location,
        ]);

        // dates must not be URL-encoded the same way — http_build_query encodes / which Google still accepts
        return 'https://calendar.google.com/calendar/render?' . $query;
    }
}
