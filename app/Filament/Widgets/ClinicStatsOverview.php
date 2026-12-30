<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Owners\OwnerResource;
use App\Filament\Resources\Pets\PetResource;
use App\Filament\Resources\Visits\VisitResource;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\Visit;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ClinicStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected ?string $heading = 'Clinic at a glance';

    protected ?string $description = 'A snapshot of visits and records.';

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $todayVisits = Visit::query()
            ->whereDate('visit_date', today())
            ->count();

        $trendStart = today()->subDays(6);

        $visitCountsByDay = Visit::query()
            ->whereDate('visit_date', '>=', $trendStart)
            ->whereDate('visit_date', '<=', today())
            ->get(['visit_date'])
            ->countBy(fn (Visit $visit): string => $visit->visit_date->toDateString());

        $chart = collect(range(6, 0))
            ->map(fn (int $daysAgo): int => $visitCountsByDay[today()->subDays($daysAgo)->toDateString()] ?? 0)
            ->all();

        $followUpsDue = Visit::query()
            ->whereNotNull('next_visit_date')
            ->whereDate('next_visit_date', '<=', today()->addDays(14))
            ->count();

        return [
            Stat::make("Today's visits", $todayVisits)
                ->description('Last 7 days trend')
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->color('primary')
                ->chart($chart)
                ->url(VisitResource::getUrl('index', [
                    'filters' => ['today' => ['isActive' => true]],
                ])),

            Stat::make('Follow-ups due', $followUpsDue)
                ->description('Overdue or due in the next 14 days')
                ->icon(Heroicon::OutlinedCalendar)
                ->color($followUpsDue > 0 ? 'warning' : 'gray')
                ->url(VisitResource::getUrl('index', [
                    'filters' => ['follow_up_due' => ['isActive' => true]],
                ])),

            Stat::make('Pets', Pet::query()->count())
                ->description('Registered patients')
                ->icon(Heroicon::OutlinedHeart)
                ->color('success')
                ->url(PetResource::getUrl('index')),

            Stat::make('Owners', Owner::query()->count())
                ->description('Contact records')
                ->icon(Heroicon::OutlinedUserGroup)
                ->color('info')
                ->url(OwnerResource::getUrl('index')),
        ];
    }
}
