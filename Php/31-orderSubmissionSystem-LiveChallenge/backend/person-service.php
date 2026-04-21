<?php

declare(strict_types=1);

function fetchPerson(PDO $db, int $id): array|false {
    $stmt = $db->prepare("SELECT * FROM persons p WHERE p.id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}