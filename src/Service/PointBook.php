<?php

namespace App\Service;

use App\Entity\Foyer;
use App\Entity\RoomTask;
use App\Entity\SpecialTask;
use App\Entity\User;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;

/** Barème et classement des points d'un foyer. */
final class PointBook
{
    public const MIN = 1;
    public const MAX = 3;

    public function __construct(private readonly Connection $connection)
    {
    }

    public static function clamp(int $points): int
    {
        return max(self::MIN, min(self::MAX, $points));
    }

    /** Sans effet si la tâche a déjà rapporté des points ce jour-là (double clic, revalidation). */
    public function award(User $user, RoomTask|SpecialTask $task, DateTimeImmutable $at): void
    {
        $foyer = $task instanceof RoomTask ? $task->getRoom()->getFoyer() : $task->getFoyer();

        $this->connection->executeStatement(
            'INSERT INTO point_entry (user_id, foyer_id, task_key, earned_on, points) VALUES (?, ?, ?, ?, ?)
             ON CONFLICT (task_key, earned_on) DO NOTHING',
            [$user->getId(), $foyer->getId(), $this->key($task), $at->format('Y-m-d'), $task->getPoints()],
        );
    }

    /** Annulation : à appeler une fois le passage retiré. Garde les points s'il reste un passage ce jour-là. */
    public function revoke(RoomTask $task, DateTimeImmutable $at): void
    {
        foreach ($task->getLogs() as $log) {
            if ($log->getDoneAt()->format('Y-m-d') === $at->format('Y-m-d')) {
                return;
            }
        }

        $this->connection->executeStatement(
            'DELETE FROM point_entry WHERE task_key = ? AND earned_on = ?',
            [$this->key($task), $at->format('Y-m-d')],
        );
    }

    /**
     * Membres actuels du foyer, semaine en cours (depuis lundi) puis total.
     *
     * @return list<array{id: int, pseudo: string, week: int, total: int}>
     */
    public function ranking(Foyer $foyer): array
    {
        return $this->connection->fetchAllAssociative(
            'SELECT u.id, u.pseudo,
                    COALESCE(SUM(p.points) FILTER (WHERE p.earned_on >= ?), 0) AS week,
                    COALESCE(SUM(p.points), 0) AS total
             FROM user_foyer uf
             JOIN "user" u ON u.id = uf.user_id
             LEFT JOIN point_entry p ON p.user_id = u.id AND p.foyer_id = uf.foyer_id
             WHERE uf.foyer_id = ?
             GROUP BY u.id, u.pseudo
             ORDER BY week DESC, total DESC, u.pseudo',
            [(new DateTimeImmutable('monday this week'))->format('Y-m-d'), $foyer->getId()],
        );
    }

    private function key(RoomTask|SpecialTask $task): string
    {
        return ($task instanceof RoomTask ? 'r' : 's').$task->getId();
    }
}
