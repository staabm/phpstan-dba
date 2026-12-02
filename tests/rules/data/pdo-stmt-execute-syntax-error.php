<?php

namespace PdoStatementExecuteSyntaxErrorTest;

use PDO;

class Foo
{
    public function unknownTable(PDO $pdo, int $adaid)
    {
        $stmt = $pdo->prepare('SELECT email FROM adasd WHERE adaid = :adaid');
        $stmt->execute(['adaid' => $adaid]);
    }

    public function unknownColumn(PDO $pdo, int $adaid)
    {
        $stmt = $pdo->prepare('SELECT emial FROM ada WHERE adaid = ?');
        $stmt->execute([$adaid]);
    }

    public function boundValue(PDO $pdo, int $adaid)
    {
        $stmt = $pdo->prepare('SELECT emial FROM ada WHERE adaid = :adaid');
        $stmt->bindValue(':adaid', $adaid);
        $stmt->execute();
    }

    public function withoutValues(PDO $pdo)
    {
        // reported by the prepare() rule
        $stmt = $pdo->prepare('SELECT emial FROM ada');
        $stmt->execute();
    }

    public function valid(PDO $pdo, int $adaid)
    {
        $stmt = $pdo->prepare('SELECT email FROM ada WHERE adaid = :adaid');
        $stmt->execute(['adaid' => $adaid]);
    }
}
