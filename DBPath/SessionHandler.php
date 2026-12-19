<?php

date_default_timezone_set("Asia/Colombo");

class DatabaseSessionHandler implements SessionHandlerInterface {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function open($savePath, $sessionName): bool {
        return true;
    }

    public function close(): bool {
        return true;
    }


    // Session දත්ත කියවීම
    public function read($id): string|false {
        $stmt = $this->pdo->prepare("SELECT data FROM sessions WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $row ? $row['data'] : '';
    }

    // Session දත්ත Database එකේ ලියවීම (Save / Update)
    public function write($id, $data): bool {
	$currentTime = date('Y-m-d H:i:s');
	$stmt = $this->pdo->prepare("REPLACE INTO sessions (id, data, last_accessed) VALUES (:id, :data, :last_accessed)");
        return $stmt->execute([
            ':id'            => $id,
            ':data'          => $data,
            ':last_accessed' => $currentTime
        ]);
    }

    // Session එක Destroy කිරීම (Log out වන විට)
    public function destroy($id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM sessions WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    // පරණ/කල්ඉකුත් වූ Sessions ඉවත් කිරීම (Garbage Collection)
    public function gc($maxlifetime): int|false {
        $stmt = $this->pdo->prepare("DELETE FROM sessions WHERE last_accessed < NOW() - INTERVAL :maxlifetime SECOND");
        $stmt->execute([':maxlifetime' => $maxlifetime]);
        return $stmt->rowCount();
    }
}
?>