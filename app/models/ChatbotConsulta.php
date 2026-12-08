<?php

/** Preguntas que el bot no supo responder. */
class ChatbotConsulta extends Model
{
    public function registrar(string $pregunta): void
    {
        $stmt = $this->db->prepare('INSERT INTO chatbot_consultas (pregunta) VALUES (:p)');
        $stmt->execute(['p' => mb_substr($pregunta, 0, 255)]);
    }

    // Agrupadas por texto, las más repetidas primero.
    public function agrupadas(int $limite = 100): array
    {
        $stmt = $this->db->prepare(
            'SELECT pregunta, COUNT(*) AS veces, MAX(creado_en) AS ultima
             FROM chatbot_consultas
             GROUP BY pregunta
             ORDER BY veces DESC, ultima DESC
             LIMIT :limite'
        );
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function contar(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM chatbot_consultas')->fetchColumn();
    }

    public function eliminarPregunta(string $pregunta): bool
    {
        $stmt = $this->db->prepare('DELETE FROM chatbot_consultas WHERE pregunta = :p');
        return $stmt->execute(['p' => $pregunta]);
    }

    public function vaciar(): bool
    {
        return $this->db->exec('DELETE FROM chatbot_consultas') !== false;
    }
}
