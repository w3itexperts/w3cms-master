<?php

namespace Modules\AppManager\App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportDateRange
{
    /**
     * @return array{from: ?Carbon, to: ?Carbon, sort_by: string, from_date: ?string, to_date: ?string}
     */
    public static function resolve(Request $request): array
    {
        $sortBy = (string) $request->input('sort_by', 'all_time');
        $from = null;
        $to = null;

        switch ($sortBy) {
            case 'last_24_hours':
                $from = now()->subDay();
                $to = now();
                break;
            case 'last_7_days':
                $from = now()->copy()->subDays(6)->startOfDay();
                $to = now()->copy()->endOfDay();
                break;
            case 'this_week':
                $from = now()->copy()->startOfWeek();
                $to = now()->copy()->endOfWeek();
                break;
            case 'this_month':
                $from = now()->copy()->startOfMonth();
                $to = now()->copy()->endOfMonth();
                break;
            case 'this_year':
                $from = now()->copy()->startOfYear();
                $to = now()->copy()->endOfYear();
                break;
            case 'range':
                if ($request->filled('from') && $request->filled('to')) {
                    $from = Carbon::parse($request->input('from'))->startOfDay();
                    $to = Carbon::parse($request->input('to'))->endOfDay();
                } elseif ($request->filled('daterange')) {
                    $parts = preg_split('/\s+-\s+/', trim((string) $request->input('daterange')), 2);
                    if (count($parts) === 2) {
                        $from = Carbon::parse($parts[0])->startOfDay();
                        $to = Carbon::parse($parts[1])->endOfDay();
                    }
                }
                if ($from === null || $to === null) {
                    $from = now()->copy()->subDays(6)->startOfDay();
                    $to = now()->copy()->endOfDay();
                }
                break;
            default:
                break;
        }

        return [
            'from' => $from,
            'to' => $to,
            'sort_by' => $sortBy,
            'from_date' => $from?->toDateString(),
            'to_date' => $to?->toDateString(),
        ];
    }
}