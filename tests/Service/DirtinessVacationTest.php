<?php

namespace App\Tests\Service;

use App\Entity\Foyer;
use App\Entity\Room;
use App\Entity\RoomTask;
use App\Entity\VacationPeriod;
use App\Service\Dirtiness;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/** Les vacances du foyer ne comptent pas dans le temps écoulé. Fréquence par défaut : 7 jours. */
final class DirtinessVacationTest extends TestCase
{
    private DateTimeImmutable $now;

    private function now(): DateTimeImmutable
    {
        return $this->now ??= new DateTimeImmutable('2026-06-30 12:00:00');
    }

    private function daysAgo(int $days): DateTimeImmutable
    {
        return $this->now()->modify(sprintf('-%d days', $days));
    }

    /** @param list<array{int, ?int}> $periods [début il y a N jours, fin il y a N jours ou null] */
    private function task(int $doneDaysAgo, array $periods = [], ?Foyer $foyer = null): RoomTask
    {
        $foyer ??= new Foyer();
        foreach ($periods as [$start, $end]) {
            $foyer->startVacation($this->daysAgo($start));
            if ($end !== null) {
                $foyer->endVacation($this->daysAgo($end));
            }
        }

        return (new RoomTask())->setRoom((new Room())->setFoyer($foyer))->setLastDoneAt($this->daysAgo($doneDaysAgo));
    }

    private function days(RoomTask $task): int
    {
        return Dirtiness::daysSinceReference($task, $this->now());
    }

    public function testWithoutVacationNothingChanges(): void
    {
        self::assertSame(4, $this->days($this->task(4)));
    }

    public function testPeriodInsideIsDeducted(): void
    {
        $task = $this->task(10, [[8, 1]]);

        self::assertSame(3, $this->days($task));
        self::assertSame('Dans 4 jours', Dirtiness::dueLabel($task, $this->now()));
    }

    public function testOngoingPeriodFreezes(): void
    {
        $task = $this->task(10, [[7, null]]);

        self::assertSame(3, $this->days($task));
        self::assertSame(3, Dirtiness::daysSinceReference($task, $this->now()->modify('+5 days')));
    }

    public function testPeriodOverlappingReference(): void
    {
        self::assertSame(2, $this->days($this->task(5, [[9, 2]])));
    }

    public function testDoneDuringOngoingVacation(): void
    {
        $task = $this->task(2, [[6, null]]);

        self::assertSame(0, $this->days($task));
        self::assertSame(0, Dirtiness::progressPercent($task, $this->now()));
    }

    public function testPeriodBeforeReferenceIgnored(): void
    {
        self::assertSame(3, $this->days($this->task(3, [[20, 10]])));
    }

    public function testSeveralPeriodsAdd(): void
    {
        self::assertSame(13, $this->days($this->task(20, [[18, 15], [8, 4]])));
    }

    public function testOverlappingPeriodsCountOnce(): void
    {
        $foyer = new Foyer();
        $task = $this->task(20, [], $foyer);
        // Deux départs simultanés : deux lignes en base pour la même absence.
        foreach ([[10, 3], [9, 2]] as [$start, $end]) {
            $period = new VacationPeriod($foyer, $this->daysAgo($start));
            $period->end($this->daysAgo($end));
            $foyer->getVacationPeriods()->add($period);
        }

        self::assertSame(12, $this->days($task));
    }

    public function testSameDayStartAndEnd(): void
    {
        self::assertSame(3, $this->days($this->task(3, [[0, 0]])));
    }

    public function testStartTwiceThenEndOnce(): void
    {
        $foyer = new Foyer();
        $foyer->startVacation($this->daysAgo(3));
        $foyer->startVacation($this->daysAgo(2));
        $foyer->endVacation($this->daysAgo(1));

        self::assertCount(1, $foyer->getVacationPeriods());
        self::assertNull($foyer->getCurrentVacation());
    }

    public function testOtherFoyerStillAges(): void
    {
        $this->task(10, [[7, null]]);

        self::assertSame(10, $this->days($this->task(10)));
    }

    public function testNewTaskDuringVacation(): void
    {
        $foyer = new Foyer();
        $foyer->startVacation(new DateTimeImmutable('-2 days'));
        $task = (new RoomTask())->setRoom((new Room())->setFoyer($foyer));

        self::assertSame(0, Dirtiness::daysSinceReference($task));
    }
}
