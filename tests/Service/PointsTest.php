<?php

namespace App\Tests\Service;

use App\Entity\RoomTask;
use App\Entity\Task;
use App\Service\PointBook;
use PHPUnit\Framework\TestCase;

final class PointsTest extends TestCase
{
    public function testPointsStayBetweenOneAndThree(): void
    {
        self::assertSame(1, PointBook::clamp(0));
        self::assertSame(3, PointBook::clamp(9));
    }

    public function testNewRoomTaskTakesCatalogueDefault(): void
    {
        $task = new Task();
        (new \ReflectionProperty(Task::class, 'defaultPoints'))->setValue($task, 3);

        self::assertSame(3, (new RoomTask())->setTask($task)->getPoints());
    }

    public function testChosenPointsSurviveSetTask(): void
    {
        self::assertSame(2, (new RoomTask())->setPoints(2)->setTask(new Task())->getPoints());
    }
}
